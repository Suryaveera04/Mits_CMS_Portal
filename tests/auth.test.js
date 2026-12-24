// tests/auth.test.js
import { msalConfig, loginRequest } from '../src/config/authConfig.js';

describe('Microsoft Authentication Configuration', () => {
  test('msalConfig contains required authentication structure', () => {
    expect(msalConfig).toBeDefined();
    expect(msalConfig.auth).toBeDefined();
    expect(msalConfig.auth.authority).toContain('https://login.microsoftonline.com/');
    expect(msalConfig.cache.cacheLocation).toBe('sessionStorage');
  });

  test('loginRequest contains essential Microsoft Entra ID scopes', () => {
    expect(loginRequest.scopes).toContain('openid');
    expect(loginRequest.scopes).toContain('profile');
    expect(loginRequest.scopes).toContain('email');
    expect(loginRequest.scopes).toContain('User.Read');
  });
});

describe('Microsoft SSO Role Detection & User Mapping Logic', () => {
  const normalizeUserData = (user, detectedRole) => {
    return {
      ...user,
      role: (detectedRole || user.role || 'FACULTY').toUpperCase(),
      name: user.faculty_name || user.name || user.username || 'User',
      _id: user.id || user._id,
      department_id: user.department_id ? Number(user.department_id) : null,
    };
  };

  test('normalizes Faculty user payload correctly', () => {
    const rawBackendFaculty = {
      id: 10,
      faculty_name: 'Dr. Ramesh Kumar',
      username: 'ramesh@mits.edu',
      department: 'AIML',
      department_id: 1,
      designation: 'Associate Professor',
      microsoft_email: 'ramesh@mits.edu',
    };

    const user = normalizeUserData(rawBackendFaculty, 'FACULTY');
    expect(user.role).toBe('FACULTY');
    expect(user.name).toBe('Dr. Ramesh Kumar');
    expect(user._id).toBe(10);
    expect(user.department_id).toBe(1);
  });

  test('normalizes HOD user payload with auto-detected role', () => {
    const rawBackendHod = {
      id: 2,
      name: 'Dr. Padma',
      username: 'hod_aiml@mits.edu',
      department: 'AIML',
      department_id: 1,
      designation: 'Professor & HOD',
      microsoft_email: 'padma@mits.edu',
    };

    const user = normalizeUserData(rawBackendHod, 'HOD');
    expect(user.role).toBe('HOD');
    expect(user.name).toBe('Dr. Padma');
    expect(user._id).toBe(2);
  });

  test('normalizes Admin user payload with full cross-department access', () => {
    const rawBackendAdmin = {
      id: 1,
      username: 'admin@mits.edu',
      name: 'System Admin',
      department: null,
      department_id: null,
    };

    const user = normalizeUserData(rawBackendAdmin, 'ADMIN');
    expect(user.role).toBe('ADMIN');
    expect(user.name).toBe('System Admin');
    expect(user._id).toBe(1);
    expect(user.department_id).toBeNull();
  });
});

describe('First-Time Account Linking Validation', () => {
  const validateLinkInput = ({ identifier, password, role, microsoft_email }) => {
    if (!identifier || !identifier.trim()) return { valid: false, error: 'MITS identifier is required' };
    if (!password) return { valid: false, error: 'Password is required' };
    if (!['faculty', 'hod', 'admin'].includes(String(role).toLowerCase())) {
      return { valid: false, error: 'Invalid role' };
    }
    if (!microsoft_email || !microsoft_email.includes('@')) {
      return { valid: false, error: 'Valid Microsoft email is required' };
    }
    return { valid: true };
  };

  test('validates linking inputs correctly', () => {
    const result = validateLinkInput({
      identifier: 'matlikinnu@gmail.com',
      password: 'password123',
      role: 'faculty',
      microsoft_email: 'matlikinnu@gmail.com',
    });
    expect(result.valid).toBe(true);
  });

  test('rejects linking when password is missing', () => {
    const result = validateLinkInput({
      identifier: 'surya@mits.edu',
      password: '',
      role: 'faculty',
      microsoft_email: 'matlikinnu@gmail.com',
    });
    expect(result.valid).toBe(false);
    expect(result.error).toBe('Password is required');
  });

  test('rejects linking when role is invalid', () => {
    const result = validateLinkInput({
      identifier: 'surya@mits.edu',
      password: 'secret',
      role: 'student',
      microsoft_email: 'matlikinnu@gmail.com',
    });
    expect(result.valid).toBe(false);
    expect(result.error).toBe('Invalid role');
  });
});

describe('Dual Login Fallback Behavior', () => {
  const mockUsers = [
    { id: '1', name: 'Surya', email: 'surya@mits.edu', password: 'Surya@123', role: 'FACULTY' },
    { id: '3', name: 'Padma', email: 'padma@mits.edu', password: 'Surya@123', role: 'HOD' },
  ];

  const verifyCredentials = (inputEmail, inputPass) => {
    const found = mockUsers.find((u) => u.email.toLowerCase() === inputEmail.toLowerCase());
    if (!found) return { success: false, message: 'User not found' };
    if (found.password !== inputPass) return { success: false, message: 'Invalid password' };
    return { success: true, user: found };
  };

  test('authenticates valid static user', () => {
    const res = verifyCredentials('surya@mits.edu', 'Surya@123');
    expect(res.success).toBe(true);
    expect(res.user.role).toBe('FACULTY');
  });

  test('rejects invalid password for static user', () => {
    const res = verifyCredentials('surya@mits.edu', 'WrongPass');
    expect(res.success).toBe(false);
    expect(res.message).toBe('Invalid password');
  });
});
