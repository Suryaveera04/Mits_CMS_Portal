// src/context/AuthContext.jsx
import { useState, useEffect, useRef, useCallback } from 'react';
import { AuthContext } from './useAuth';

// Configurable session timeout (defaults to 30 minutes idle, warning 30s before logout)
const SESSION_TIMEOUT_MS =
  (Number(import.meta.env.VITE_SESSION_TIMEOUT_MINUTES) || 30) * 60 * 1000;
const WARNING_BEFORE_MS = 30 * 1000; // 30 seconds

export function AuthProvider({ children }) {
  const [user, setUser] = useState(null);
  const [loading, setLoading] = useState(true);
  const [showWarning, setShowWarning] = useState(false);
  const [countdown, setCountdown] = useState(30);

  const lastActivityRef = useRef(Date.now());
  const showWarningRef = useRef(false);

  // Keep ref synchronized with state to avoid race conditions in event listeners
  useEffect(() => {
    showWarningRef.current = showWarning;
  }, [showWarning]);

  // ── logout ────────────────────────────────────────────────────────────────
  const logout = useCallback(() => {
    setShowWarning(false);
    showWarningRef.current = false;
    setUser(null);
    localStorage.removeItem('user');
    localStorage.removeItem('token');
    localStorage.removeItem('lastActivity');
  }, []);

  // ── continue session (explicitly user clicked "Stay logged in") ────────────
  const continueSession = useCallback(() => {
    setShowWarning(false);
    showWarningRef.current = false;
    const now = Date.now();
    lastActivityRef.current = now;
    localStorage.setItem('lastActivity', now.toString());
  }, []);

  // ── record user activity (throttled) ──────────────────────────────────────
  const recordActivity = useCallback(() => {
    // If the warning modal is active, passive events should NOT auto-dismiss it
    if (showWarningRef.current) return;

    const storedUser = localStorage.getItem('user');
    if (!storedUser) return;

    const now = Date.now();
    const storedLast = parseInt(localStorage.getItem('lastActivity') || '0', 10);

    // If session already expired, immediately logout
    if (storedLast && now - storedLast >= SESSION_TIMEOUT_MS) {
      logout();
      return;
    }

    // Throttle activity updates to once every 3 seconds to avoid CPU/storage thrashing
    if (now - lastActivityRef.current < 3000) return;

    lastActivityRef.current = now;
    localStorage.setItem('lastActivity', now.toString());
  }, [logout]);

  // ── mount: restore session, check if already expired ─────────────────────
  useEffect(() => {
    const storedUser = localStorage.getItem('user');
    const lastActivity = localStorage.getItem('lastActivity');

    if (storedUser) {
      const now = Date.now();
      const elapsed = lastActivity ? now - parseInt(lastActivity, 10) : SESSION_TIMEOUT_MS + 1;

      if (elapsed >= SESSION_TIMEOUT_MS) {
        // Session already expired while browser was closed
        localStorage.removeItem('user');
        localStorage.removeItem('token');
        localStorage.removeItem('lastActivity');
      } else {
        try {
          setUser(JSON.parse(storedUser));
          lastActivityRef.current = parseInt(lastActivity, 10) || now;
        } catch {
          localStorage.removeItem('user');
        }
      }
    }
    setLoading(false);
  }, []);

  // ── heartbeat ticker & background tab recovery (runs every 1 second) ──────
  useEffect(() => {
    if (!user) return;

    const interval = setInterval(() => {
      const storedLast = parseInt(localStorage.getItem('lastActivity') || '0', 10);
      if (!storedLast) return;

      const now = Date.now();
      const elapsed = now - storedLast;
      const remainingMs = SESSION_TIMEOUT_MS - elapsed;

      if (remainingMs <= 0) {
        // Session timed out!
        logout();
      } else if (remainingMs <= WARNING_BEFORE_MS) {
        // Warning window
        setShowWarning(true);
        setCountdown(Math.max(1, Math.ceil(remainingMs / 1000)));
      } else {
        if (showWarningRef.current) {
          setShowWarning(false);
        }
      }
    }, 1000);

    return () => clearInterval(interval);
  }, [user, logout]);

  // ── visibility change & window focus (instant check when user returns) ────
  useEffect(() => {
    if (!user) return;

    const handleVisibilityOrFocus = () => {
      const storedLast = parseInt(localStorage.getItem('lastActivity') || '0', 10);
      if (!storedLast) return;

      const now = Date.now();
      const elapsed = now - storedLast;
      if (elapsed >= SESSION_TIMEOUT_MS) {
        logout();
      }
    };

    document.addEventListener('visibilitychange', handleVisibilityOrFocus);
    window.addEventListener('focus', handleVisibilityOrFocus);

    return () => {
      document.removeEventListener('visibilitychange', handleVisibilityOrFocus);
      window.removeEventListener('focus', handleVisibilityOrFocus);
    };
  }, [user, logout]);

  // ── attach activity listeners to reset idle timer ─────────────────────────
  useEffect(() => {
    if (!user) return;

    const events = ['mousemove', 'keydown', 'mousedown', 'touchstart', 'scroll', 'click'];
    events.forEach(e => window.addEventListener(e, recordActivity, { passive: true }));

    // Listen for auth expired (e.g. from 401 response in api.js)
    const handleAuthExpired = () => logout();
    window.addEventListener('auth:expired', handleAuthExpired);

    // Multi-tab sync: if logged out in another tab, logout here too
    const handleStorageChange = (e) => {
      if (e.key === 'user' && !e.newValue) {
        logout();
      }
    };
    window.addEventListener('storage', handleStorageChange);

    return () => {
      events.forEach(e => window.removeEventListener(e, recordActivity));
      window.removeEventListener('auth:expired', handleAuthExpired);
      window.removeEventListener('storage', handleStorageChange);
    };
  }, [user, recordActivity, logout]);

  // ── login ─────────────────────────────────────────────────────────────────
  const login = (userData, token) => {
    const u = { ...userData, avatar: userData.avatar ?? null };
    const now = Date.now();
    lastActivityRef.current = now;
    setUser(u);
    localStorage.setItem('user', JSON.stringify(u));
    localStorage.setItem('lastActivity', now.toString());
    if (token) localStorage.setItem('token', token);
  };

  const updateUser = (userData) => {
    setUser(prev => {
      const updated = { ...prev, ...userData };
      localStorage.setItem('user', JSON.stringify(updated));
      return updated;
    });
  };

  const updateAvatar = (avatar) => updateUser({ avatar });

  if (loading) return <div>Loading...</div>;

  return (
    <AuthContext.Provider value={{ user, login, logout, updateUser, updateAvatar }}>
      {children}
      {showWarning && user && (
        <SessionWarning
          countdown={countdown}
          onContinue={continueSession}
          onLogout={logout}
        />
      )}
    </AuthContext.Provider>
  );
}

// ── Session Warning Banner ────────────────────────────────────────────────────
function SessionWarning({ countdown, onContinue, onLogout }) {
  return (
    <div style={{
      position: 'fixed', top: 0, left: 0, right: 0, zIndex: 99999,
      background: 'linear-gradient(135deg, #1E3A8A 0%, #1d4ed8 100%)',
      color: 'white',
      padding: '14px 24px',
      display: 'flex', alignItems: 'center', justifyContent: 'space-between',
      gap: 16,
      boxShadow: '0 4px 24px rgba(30,58,138,0.35)',
      animation: 'slideDown 0.3s ease',
    }}>
      <style>{`
        @keyframes slideDown {
          from { transform: translateY(-100%); opacity: 0; }
          to   { transform: translateY(0);     opacity: 1; }
        }
        .session-warn-countdown {
          display: inline-flex; align-items: center; justify-content: center;
          width: 34px; height: 34px; border-radius: 50%;
          background: rgba(255,255,255,0.18);
          font-size: 0.95rem; font-weight: 800;
          border: 2px solid rgba(255,255,255,0.45);
          flex-shrink: 0;
          color: ${countdown <= 10 ? '#FCA5A5' : 'white'};
        }
      `}</style>

      <div style={{ display: 'flex', alignItems: 'center', gap: 14 }}>
        <span className="session-warn-countdown">{countdown}</span>
        <div>
          <div style={{ fontWeight: 700, fontSize: '0.92rem' }}>
            Your session is about to expire
          </div>
          <div style={{ fontSize: '0.8rem', opacity: 0.85, marginTop: 2 }}>
            You'll be logged out in {countdown} second{countdown !== 1 ? 's' : ''} due to inactivity.
          </div>
        </div>
      </div>

      <div style={{ display: 'flex', gap: 10, flexShrink: 0 }}>
        <button
          onClick={onLogout}
          style={{
            padding: '8px 16px', borderRadius: 8,
            background: 'rgba(255,255,255,0.12)',
            border: '1px solid rgba(255,255,255,0.3)',
            color: 'white', cursor: 'pointer',
            fontSize: '0.84rem', fontWeight: 600,
          }}
        >
          Logout now
        </button>
        <button
          onClick={onContinue}
          style={{
            padding: '8px 20px', borderRadius: 8,
            background: 'white', border: 'none',
            color: '#1E3A8A', cursor: 'pointer',
            fontSize: '0.84rem', fontWeight: 700,
            boxShadow: '0 2px 8px rgba(0,0,0,0.18)',
          }}
        >
          Stay logged in
        </button>
      </div>
    </div>
  );
}
