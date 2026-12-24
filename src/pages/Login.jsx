// src/pages/Login.jsx
import { useState } from 'react';
import { useNavigate } from 'react-router-dom';
import { useAuth } from '../context/useAuth';
import { Eye, EyeOff, LogIn, Users, Shield, AlertCircle } from 'lucide-react';
import styles from './Login.module.css';

export default function Login() {
  const { login } = useAuth();
  const navigate = useNavigate();

  // Form states
  const [email, setEmail] = useState('');
  const [password, setPassword] = useState('');
  const [showPass, setShowPass] = useState(false);
  const [error, setError] = useState('');
  const [loading, setLoading] = useState(false);
  const [selectedRole, setSelectedRole] = useState('hod');

  const selectRole = (role) => {
    setSelectedRole(role);
    setEmail('');
    setPassword('');
    setError('');
  };

  const useMockLogin = import.meta.env.VITE_ENABLE_MOCK_LOGIN === 'true';

  const mockUsers = [
    { id: '1', name: 'Padma', email: 'padma@mits.edu', username: 'padma', password: 'Surya@123', role: 'HOD', department: 'AIML', department_id: 1, designation: 'Professor & HOD', avatar: null },
    { id: '2', name: 'Admin', email: 'admin@mits.edu', username: 'admin', password: 'Surya@123', role: 'ADMIN', department: 'AIML', designation: 'Administrator', avatar: null },
    { id: '13', name: 'Humanities HoD', email: 'humanitieshod@mits.ac.in', username: 'humanitieshod', password: 'Surya@123', role: 'HOD', department: 'BSH', department_id: 13, designation: 'Humanities HoD', avatar: null },
    { id: '14', name: 'HoD-Physics Department', email: 'physicshod@mits.ac.in', username: 'physicshod', password: 'Surya@123', role: 'HOD', department: 'Physics', department_id: 14, designation: 'HoD-Physics Department', avatar: null },
    { id: '15', name: 'HoD-Mathematics Department', email: 'mathshod@mits.ac.in', username: 'mathshod', password: 'Surya@123', role: 'HOD', department: 'Mathematics', department_id: 15, designation: 'HoD-Mathematics Department', avatar: null },
    { id: '16', name: 'HoD-Chemistry Department', email: 'chemistryhod@mits.ac.in', username: 'chemistryhod', password: 'Surya@123', role: 'HOD', department: 'Chemistry', department_id: 16, designation: 'HoD-Chemistry Department', avatar: null },
    { id: '6', name: 'HoD-Computer Science & Technology', email: 'csthod@mits.ac.in', username: 'csthod', password: 'Surya@123', role: 'HOD', department: 'CST', department_id: 6, designation: 'HoD-Computer Science & Technology', avatar: null },
  ];

  const localMockLogin = (loginEmail, loginPassword) => {
    const q = String(loginEmail).toLowerCase().trim();
    const found = mockUsers.find(u => u.email.toLowerCase() === q || (u.username && u.username.toLowerCase() === q));
    if (!found || found.password !== loginPassword) {
      throw new Error('Invalid email/username or password (mock)');
    }
    const { id, name, role, department, department_id, designation, avatar, email } = found;
    return { id, name, email, role, department, department_id, designation, avatar };
  };

  // ── Static Password Login ─────────────────────────────────────────────────
  const handleApiLogin = async (loginEmail, loginPassword) => {
    setError('');
    setLoading(true);
    try {
      const role = selectedRole || 'hod';
      const apiBase = import.meta.env.VITE_API_BASE_URL || '/backend';
      const res = await fetch(`${apiBase}/login.php`, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ email: loginEmail.trim(), password: loginPassword, role }),
      });

      const rawText = await res.text();
      let data;
      try {
        data = rawText ? JSON.parse(rawText) : {};
      } catch {
        throw new Error('Backend returned an invalid response. Make sure the PHP backend is running.');
      }

      if (!res.ok || !data.success) {
        throw new Error(data.message || 'Login failed');
      }

      const userData = {
        ...data.user,
        role: role.toUpperCase(),
        name: data.user.faculty_name || data.user.username || 'User',
      };

      login(userData, data.token);
      navigate('/dashboard');
    } catch (err) {
      if (useMockLogin) {
        try {
          const data = localMockLogin(loginEmail, loginPassword);
          login(data);
          navigate('/dashboard');
          return;
        } catch (mockErr) {
          setError(mockErr.message || err.message || 'Login failed');
          setLoading(false);
          return;
        }
      }

      setError(err.message || 'Backend login failed. Please verify API URL and database connection.');
      setLoading(false);
    }
  };

  const handleSubmit = (e) => {
    e.preventDefault();
    handleApiLogin(email, password);
  };

  return (
    <div className={styles.root}>
      {/* HEADER */}
      <header className={styles.header}>
        <div className={styles.headerLeft}>
          <div className={styles.logoBox}>
            <div className={styles.logoCircle}>M</div>
          </div>
        </div>
        <div className={styles.headerCenter}>
          <h1 className={styles.collegeName}>Madanapalle Institute of Technology & Science</h1>
          <p className={styles.collegeSubtitle}>Department Content Management System</p>
        </div>
        <div className={styles.headerRight} />
      </header>

      {/* MAIN CONTENT */}
      <main className={styles.main}>
        <div className={styles.loginContainer}>
          {/* LEFT: Role Selection */}
          <div className={styles.roleSection}>
            <h2 className={styles.sectionTitle}>Select Login Type</h2>
            <p className={styles.sectionDesc}>Choose your role to access the portal</p>

            <div className={styles.roleButtons}>
              <button
                className={`${styles.roleBtn} ${selectedRole === 'hod' ? styles.roleBtnActive : ''}`}
                onClick={() => selectRole('hod')}
                disabled={loading}
              >
                <div className={styles.roleIcon}>
                  <Users size={24} />
                </div>
                <div className={styles.roleInfo}>
                  <div className={styles.roleName}>HOD Login</div>
                  <div className={styles.roleDesc}>Review and approve faculty submissions</div>
                </div>
              </button>

              <button
                className={`${styles.roleBtn} ${selectedRole === 'admin' ? styles.roleBtnActive : ''}`}
                onClick={() => selectRole('admin')}
                disabled={loading}
              >
                <div className={styles.roleIcon}>
                  <Shield size={24} />
                </div>
                <div className={styles.roleInfo}>
                  <div className={styles.roleName}>Admin Login</div>
                  <div className={styles.roleDesc}>Manage events, MoUs, and content</div>
                </div>
              </button>
            </div>
          </div>

          {/* RIGHT: Login Form */}
          <div className={styles.formSection}>
            <div className={styles.formBox}>
              <h2 className={styles.formTitle}>
                {selectedRole ? `${selectedRole.toUpperCase()} Sign In` : 'Sign In'}
              </h2>
              <p className={styles.formSubtitle}>Enter your credentials to access your account</p>

              {/* Email & Password Form */}
              <form onSubmit={handleSubmit} className={styles.form}>
                <div className={styles.field}>
                  <label className={styles.label}>Email Address / Username</label>
                  <input
                    type="text"
                    className={styles.input}
                    placeholder="you@mits.edu or username"
                    value={email}
                    onChange={(e) => setEmail(e.target.value)}
                    autoComplete="username"
                  />
                </div>

                <div className={styles.field}>
                  <label className={styles.label}>Password</label>
                  <div className={styles.inputWrap}>
                    <input
                      type={showPass ? 'text' : 'password'}
                      className={styles.input}
                      placeholder="Enter password"
                      value={password}
                      onChange={(e) => setPassword(e.target.value)}
                      autoComplete="current-password"
                    />
                    <button
                      type="button"
                      className={styles.eyeBtn}
                      onClick={() => setShowPass((s) => !s)}
                      aria-label="Toggle password visibility"
                    >
                      {showPass ? <EyeOff size={16} /> : <Eye size={16} />}
                    </button>
                  </div>
                </div>

                {error && (
                  <div className={styles.errorMsg}>
                    <AlertCircle size={16} style={{ flexShrink: 0 }} />
                    <span>{error}</span>
                  </div>
                )}

                <button type="submit" className={styles.loginBtn} disabled={loading}>
                  {loading ? <span className={styles.spinner} /> : <LogIn size={16} />}
                  {loading ? 'Signing in...' : 'Sign In'}
                </button>
              </form>
            </div>
          </div>
        </div>
      </main>

      {/* FOOTER */}
      <footer className={styles.footer}>
        <p>© 2024 Madanapalle Institute of Technology & Science. All rights reserved.</p>
      </footer>
    </div>
  );
}
