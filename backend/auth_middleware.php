<?php
require_once 'jwt_utils.php';

// Allow preflight options request
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

function getBearerToken() {
    // 1. Standard Authorization header
    $authHeader = $_SERVER['HTTP_AUTHORIZATION']
        ?? $_SERVER['Authorization']
        ?? $_SERVER['REDIRECT_HTTP_AUTHORIZATION']
        ?? null;

    // 2. Apache fallback (some shared hosts strip the header)
    if (!$authHeader && function_exists('apache_request_headers')) {
        $all = array_change_key_case(apache_request_headers(), CASE_LOWER);
        $authHeader = $all['authorization'] ?? null;
    }

    if ($authHeader && preg_match('/Bearer\s(\S+)/i', $authHeader, $m)) {
        return $m[1];
    }

    // 3. Last resort: token passed as ?token= query param (for hosts that strip headers)
    if (!empty($_GET['token'])) {
        return $_GET['token'];
    }

    return null;
}

function authenticate() {
    $token = getBearerToken();
    if (!$token) {
        return null;
    }
    return verifyJWT($token);
}

function requireAuth() {
    $user = authenticate();
    if (!$user) {
        header('HTTP/1.0 401 Unauthorized');
        echo json_encode(['success' => false, 'message' => 'Unauthorized access. Invalid or missing token.']);
        exit;
    }
    return $user;
}

function requireRole($allowedRoles) {
    $user = requireAuth();
    $role = strtoupper($user['role'] ?? '');

    if (is_array($allowedRoles)) {
        $allowedRoles = array_map('strtoupper', $allowedRoles);
        if (!in_array($role, $allowedRoles)) {
            header('HTTP/1.0 403 Forbidden');
            echo json_encode(['success' => false, 'message' => 'Forbidden. Insufficient permissions.']);
            exit;
        }
    } else {
        if ($role !== strtoupper($allowedRoles)) {
            header('HTTP/1.0 403 Forbidden');
            echo json_encode(['success' => false, 'message' => 'Forbidden. Insufficient permissions.']);
            exit;
        }
    }
    return $user;
}

/**
 * VALIDATION: Ensures department_id was properly assigned and is valid.
 * Call this after enforceDepartmentOwnershipOnSave() in every save endpoint.
 * Prevents silent data corruption from NULL department_id values.
 */
function validateDepartmentOwnership($department_id, $submitted_by) {
    // Both must be valid positive integers
    $dept_id = intval($department_id);
    $user_id = intval($submitted_by);

    if ($dept_id <= 0) {
        header('HTTP/1.0 500 Internal Server Error');
        echo json_encode(['success' => false, 'message' => 'CRITICAL: Record not assigned to valid department. Aborting save.']);
        exit;
    }

    if ($user_id <= 0) {
        header('HTTP/1.0 500 Internal Server Error');
        echo json_encode(['success' => false, 'message' => 'CRITICAL: Record not attributed to valid user. Aborting save.']);
        exit;
    }

    return true;
}

/**
 * Resolves the department filtering query parameters securely.
 * For HOD/Faculty: isolates to their own department using department_id.
 * For Admin: resolves based on $_GET['department'] query string to department_id.
 * CRITICAL FIX: Uses department_id (INT FK) not department (VARCHAR)
 */
function getDepartmentFilterForFetch($pdo, &$where, &$params, $tableAlias = '') {
    $user   = authenticate(); // null if not logged in
    $prefix = $tableAlias ? $tableAlias . '.' : '';
    $role   = strtoupper($user['role'] ?? '');

    if ($user && in_array($role, ['HOD', 'FACULTY'])) {
        $deptId   = intval($user['department_id'] ?? 0);
        $deptCode = trim($user['department'] ?? '');
        $deptName = '';

        // Resolve department details from database
        try {
            if ($deptId > 0) {
                $stmt = $pdo->prepare("SELECT id, code, name FROM departments WHERE id = ? LIMIT 1");
                $stmt->execute([$deptId]);
                $dRow = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($dRow) {
                    $deptCode = $dRow['code'];
                    $deptName = $dRow['name'];
                }
            } elseif ($deptCode !== '') {
                $stmt = $pdo->prepare("SELECT id, code, name FROM departments WHERE code = ? OR name = ? OR LOWER(code) = LOWER(?) OR LOWER(name) = LOWER(?) LIMIT 1");
                $stmt->execute([$deptCode, $deptCode, $deptCode, $deptCode]);
                $dRow = $stmt->fetch(PDO::FETCH_ASSOC);
                if ($dRow) {
                    $deptId   = (int)$dRow['id'];
                    $deptCode = $dRow['code'];
                    $deptName = $dRow['name'];
                }
            }
        } catch (\Exception $e) {}

        // Table 't' (trending) ONLY has 'department_id', NO 'department' column!
        if ($tableAlias === 't') {
            $userId = intval($user['id'] ?? 0);
            if ($deptId > 0 && $userId > 0) {
                $where[]  = "({$prefix}department_id = ? OR ({$prefix}department_id IS NULL AND {$prefix}submitted_by = ?))";
                $params[] = $deptId;
                $params[] = $userId;
            } elseif ($deptId > 0) {
                $where[]  = "{$prefix}department_id = ?";
                $params[] = $deptId;
            }
            return;
        }

        // For all other tables: match department_id OR code OR full name OR common aliases
        $clauses = [];
        if ($deptId > 0) {
            $clauses[] = "{$prefix}department_id = ?";
            $params[]  = $deptId;
        }
        if ($deptCode !== '') {
            $clauses[] = "{$prefix}department = ?";
            $params[]  = $deptCode;
            // Also check collaboration_dept if table is events (e)
            if ($tableAlias === 'e') {
                $clauses[] = "{$prefix}collaboration_dept = ?";
                $params[]  = $deptCode;
            }
        }
        if ($deptName !== '' && strcasecmp($deptName, $deptCode) !== 0) {
            $clauses[] = "{$prefix}department = ?";
            $params[]  = $deptName;
            if ($tableAlias === 'e') {
                $clauses[] = "{$prefix}collaboration_dept = ?";
                $params[]  = $deptName;
            }
        }

        // Common department aliases to match past database records
        $aliases = [
            'CSE'   => ['Computer Science', 'Computer Science & Engineering', 'CS & E', 'Computer Science and Engineering'],
            'CIVIL' => ['Civil', 'Civil Engineering', 'Civil and Environmental Engineering'],
            'MECH'  => ['Mechanical', 'Mechanical Engineering', 'ME'],
            'MCA'   => ['Master of Computer Applications', 'Computer Applications', 'MCA Department'],
            'MBA'   => ['Master of Business Administration', 'Management Studies', 'Management', 'MBA Department'],
            'ECE'   => ['Electronics & Communication Engineering', 'Electronics and Communication Engineering', 'ECE'],
            'EEE'   => ['Electrical & Electronics Engineering', 'Electrical and Electronics Engineering', 'EEE'],
            'AI'    => ['Computer Science & Engineering (AI)', 'Computer Science and Engineering (AI)', 'AI'],
            'AIML'  => ['Computer Science & Engineering (AIML)', 'Computer Science and Engineering (AIML)', 'AIML'],
            'DS'    => ['Computer Science & Engineering (Data Science)', 'Computer Science and Engineering (Data Science)', 'Data Science', 'DS'],
            'CS'    => ['Computer Science & Engineering (Cyber Security)', 'Computer Science and Engineering (Cyber Security)', 'Cyber Security', 'CS'],
            'BSH'       => ['Basic Sciences & Humanities', 'Basic Sciences and Humanities', 'Basic Science & Humanities', 'BS&H', 'BSH', 'Humanities', 'English', 'Department of Humanities', 'Department of English', 'Humanities HoD'],
            'CST'       => ['Computer Science & Technology', 'Computer Science and Technology', 'CST', 'HoD-Computer Science & Technology'],
            'PHYSICS'   => ['Physics', 'Department of Physics', 'HoD-Physics Department', 'PHYSICS'],
            'MATHS'     => ['Maths', 'Mathematics', 'Department of Mathematics', 'Department of Maths', 'HoD-Mathematics Department', 'MATHS'],
            'CHEMISTRY' => ['Chemistry', 'Department of Chemistry', 'HoD-Chemistry Department', 'CHEMISTRY'],
        ];
        $upperCode = strtoupper($deptCode);
        if (isset($aliases[$upperCode])) {
            foreach ($aliases[$upperCode] as $al) {
                if (strcasecmp($al, $deptName) !== 0 && strcasecmp($al, $deptCode) !== 0) {
                    $clauses[] = "{$prefix}department = ?";
                    $params[]  = $al;
                    if ($tableAlias === 'e') {
                        $clauses[] = "{$prefix}collaboration_dept = ?";
                        $params[]  = $al;
                    }
                }
            }
        }

        if (!empty($clauses)) {
            $where[] = '(' . implode(' OR ', $clauses) . ')';
        }
    } elseif ($user && $role === 'ADMIN') {
        // Admin: optionally filter by ?department= query param
        $dept = trim($_GET['department'] ?? '');
        if ($dept !== '') {
            if ($tableAlias === 't') {
                $where[]  = "{$prefix}department_id = (SELECT id FROM departments WHERE code = ? OR name = ? LIMIT 1)";
                $params[] = $dept;
                $params[] = $dept;
            } else {
                $where[]  = "({$prefix}department_id = (SELECT id FROM departments WHERE code = ? OR name = ? LIMIT 1) OR {$prefix}department = ?)";
                $params[] = $dept;
                $params[] = $dept;
                $params[] = $dept;
            }
        }
    }
    // No token (public visitor): no department filter applied — all content visible
}

/**
 * Enforces department ownership on save/update operations.
 * CRITICAL: Automatically binds record to authenticated user's department.
 * Does NOT trust frontend-provided department_id values.
 *
 * For HOD/Faculty: FORCES own department_id (cannot be overridden)
 * For Admin: Resolves department_id from input department code
 *
 * Validates that department_id is NEVER NULL for department-owned content.
 */
function enforceDepartmentOwnershipOnSave($pdo, &$department, &$department_id, &$submitted_by) {
    $user = requireAuth();

    if (in_array(strtoupper($user['role'] ?? ''), ['HOD', 'FACULTY'])) {
        $department = trim($user['department'] ?? '');
        $department_id = intval($user['department_id'] ?? 0);
        $submitted_by = intval($user['id']);

        // Auto-resolve department_id if missing or 0
        if ($department_id <= 0 && !empty($department)) {
            $stmt = $pdo->prepare("SELECT id, code FROM departments WHERE code = ? OR name = ? OR LOWER(code) = LOWER(?) OR LOWER(name) = LOWER(?) LIMIT 1");
            $stmt->execute([$department, $department, $department, $department]);
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($row) {
                $department_id = intval($row['id']);
                $department = $row['code'];
            } else {
                $upper = strtoupper($department);
                try {
                    $ins = $pdo->prepare("INSERT INTO departments (code, name) VALUES (?, ?)");
                    $ins->execute([$upper, $upper]);
                    $department_id = intval($pdo->lastInsertId());
                    $department = $upper;
                } catch (\Exception $e) {}
            }
        }

        // Auto-resolve department code if missing
        if (empty($department) && $department_id > 0) {
            $stmt = $pdo->prepare("SELECT code FROM departments WHERE id = ? LIMIT 1");
            $stmt->execute([$department_id]);
            $foundCode = $stmt->fetchColumn();
            if ($foundCode) {
                $department = $foundCode;
            }
        }

        // Validate user has valid department
        if ($department_id <= 0 || empty($department)) {
            header('HTTP/1.0 403 Forbidden');
            echo json_encode(['success' => false, 'message' => 'User account not properly configured with department. Contact administrator.']);
            exit;
        }
    } else {
        // Admin: Can create for any department (but must specify)
        if (empty($department)) {
            header('HTTP/1.0 400 Bad Request');
            echo json_encode(['success' => false, 'message' => 'Admin users must specify department code']);
            exit;
        }

        $stmt = $pdo->prepare("SELECT id, code FROM departments WHERE code = ? OR name = ? LIMIT 1");
        $stmt->execute([$department, $department]);
        $result = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$result) {
            $stmt = $pdo->prepare("SELECT id, code FROM departments WHERE name LIKE ? LIMIT 1");
            $stmt->execute(['%' . $department . '%']);
            $result = $stmt->fetch(PDO::FETCH_ASSOC);
        }

        if (!$result) {
            $upper = strtoupper($department);
            try {
                $ins = $pdo->prepare("INSERT INTO departments (code, name) VALUES (?, ?)");
                $ins->execute([$upper, $upper]);
                $department_id = intval($pdo->lastInsertId());
                $department = $upper;
            } catch (\Exception $e) {
                header('HTTP/1.0 400 Bad Request');
                echo json_encode(['success' => false, 'message' => "Invalid department: '$department'."]);
                exit;
            }
        } else {
            $department_id = intval($result['id']);
            $department = $result['code'];
        }

        $submitted_by = intval($user['id']);
    }

    // FINAL VALIDATION: department_id must be valid
    if ($department_id <= 0) {
        header('HTTP/1.0 500 Internal Server Error');
        echo json_encode(['success' => false, 'message' => 'Failed to assign valid department to record']);
        exit;
    }
}
?>
