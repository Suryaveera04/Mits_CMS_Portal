// src/context/AuthContext.jsx
import { useState, useEffect, useRef, useCallback } from 'react';
import { AuthContext } from './useAuth';

const SESSION_TIMEOUT_MS = 30 * 60 * 1000;  // 30 minutes idle
const WARNING_BEFORE_MS  = 30 * 1000;        // show warning 30s before logout

export function AuthProvider({ children }) {
  const [user,        setUser]        = useState(null);
  const [loading,     setLoading]     = useState(true);
  const [showWarning, setShowWarning] = useState(false);
  const [countdown,   setCountdown]   = useState(30);

  const idleTimer    = useRef(null);
  const warnTimer    = useRef(null);
  const countdownRef = useRef(null);

  // ── logout ────────────────────────────────────────────────────────────────
  const logout = useCallback(() => {
    clearTimeout(idleTimer.current);
    clearTimeout(warnTimer.current);
    clearInterval(countdownRef.current);
    setShowWarning(false);
    setUser(null);
    localStorage.removeItem('user');
    localStorage.removeItem('token');
    localStorage.removeItem('lastActivity');
  }, []);

  // ── reset idle timer on any user activity ─────────────────────────────────
  const resetTimer = useCallback(() => {
    if (!localStorage.getItem('token')) return;

    clearTimeout(idleTimer.current);
    clearTimeout(warnTimer.current);
    clearInterval(countdownRef.current);
    setShowWarning(false);
    localStorage.setItem('lastActivity', Date.now().toString());

    // Show warning 30s before timeout
    warnTimer.current = setTimeout(() => {
      setShowWarning(true);
      setCountdown(30);
      countdownRef.current = setInterval(() => {
        setCountdown(prev => {
          if (prev <= 1) {
            clearInterval(countdownRef.current);
            return 0;
          }
          return prev - 1;
        });
      }, 1000);
    }, SESSION_TIMEOUT_MS - WARNING_BEFORE_MS);

    // Hard logout after full timeout
    idleTimer.current = setTimeout(() => {
      logout();
    }, SESSION_TIMEOUT_MS);
  }, [logout]);

  // ── continue session ──────────────────────────────────────────────────────
  const continueSession = useCallback(() => {
    setShowWarning(false);
    clearInterval(countdownRef.current);
    resetTimer();
  }, [resetTimer]);

  // ── mount: restore session, check if already expired ─────────────────────
  useEffect(() => {
    const storedUser     = localStorage.getItem('user');
    const lastActivity   = localStorage.getItem('lastActivity');
    const token          = localStorage.getItem('token');

    if (storedUser && token) {
      const elapsed = lastActivity ? Date.now() - parseInt(lastActivity, 10) : SESSION_TIMEOUT_MS + 1;
      if (elapsed >= SESSION_TIMEOUT_MS) {
        // Session already expired while tab was closed
        localStorage.removeItem('user');
        localStorage.removeItem('token');
        localStorage.removeItem('lastActivity');
      } else {
        setUser(JSON.parse(storedUser));
        // Restart timer with remaining time
        const remaining = SESSION_TIMEOUT_MS - elapsed;
        const warnAt    = remaining - WARNING_BEFORE_MS;

        if (warnAt > 0) {
          warnTimer.current = setTimeout(() => {
            setShowWarning(true);
            setCountdown(30);
            countdownRef.current = setInterval(() => {
              setCountdown(prev => {
                if (prev <= 1) { clearInterval(countdownRef.current); return 0; }
                return prev - 1;
              });
            }, 1000);
          }, warnAt);
        } else {
          // Already in warning window
          setShowWarning(true);
          const warnRemaining = Math.max(0, Math.floor(remaining / 1000));
          setCountdown(warnRemaining);
          countdownRef.current = setInterval(() => {
            setCountdown(prev => {
              if (prev <= 1) { clearInterval(countdownRef.current); return 0; }
              return prev - 1;
            });
          }, 1000);
        }

        idleTimer.current = setTimeout(logout, remaining);
      }
    }
    setLoading(false);
  }, [logout]);

  // ── attach activity listeners ─────────────────────────────────────────────
  useEffect(() => {
    if (!user) return;
    const events = ['mousemove', 'keydown', 'mousedown', 'touchstart', 'scroll', 'click'];
    events.forEach(e => window.addEventListener(e, resetTimer, { passive: true }));
    resetTimer();
    return () => {
      events.forEach(e => window.removeEventListener(e, resetTimer));
      clearTimeout(idleTimer.current);
      clearTimeout(warnTimer.current);
      clearInterval(countdownRef.current);
    };
  }, [user, resetTimer]);

  // ── login ─────────────────────────────────────────────────────────────────
  const login = (userData, token) => {
    const u = { ...userData, avatar: userData.avatar ?? null };
    setUser(u);
    localStorage.setItem('user', JSON.stringify(u));
    localStorage.setItem('lastActivity', Date.now().toString());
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
      padding: '12px 24px',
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
          width: 32px; height: 32px; border-radius: 50%;
          background: rgba(255,255,255,0.15);
          font-size: 0.95rem; font-weight: 800;
          border: 2px solid rgba(255,255,255,0.4);
          flex-shrink: 0;
          color: ${countdown <= 10 ? '#FCA5A5' : 'white'};
        }
      `}</style>

      <div style={{ display: 'flex', alignItems: 'center', gap: 12 }}>
        <span className="session-warn-countdown">{countdown}</span>
        <div>
          <div style={{ fontWeight: 700, fontSize: '0.9rem' }}>
            Your session is about to expire
          </div>
          <div style={{ fontSize: '0.78rem', opacity: 0.8, marginTop: 2 }}>
            You'll be logged out in {countdown} second{countdown !== 1 ? 's' : ''} due to inactivity.
          </div>
        </div>
      </div>

      <div style={{ display: 'flex', gap: 8, flexShrink: 0 }}>
        <button
          onClick={onLogout}
          style={{
            padding: '7px 16px', borderRadius: 8,
            background: 'rgba(255,255,255,0.12)',
            border: '1px solid rgba(255,255,255,0.25)',
            color: 'white', cursor: 'pointer',
            fontSize: '0.82rem', fontWeight: 600,
          }}
        >
          Logout now
        </button>
        <button
          onClick={onContinue}
          style={{
            padding: '7px 18px', borderRadius: 8,
            background: 'white', border: 'none',
            color: '#1E3A8A', cursor: 'pointer',
            fontSize: '0.82rem', fontWeight: 700,
            boxShadow: '0 2px 8px rgba(0,0,0,0.15)',
          }}
        >
          Stay logged in
        </button>
      </div>
    </div>
  );
}
