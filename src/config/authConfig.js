// src/config/authConfig.js
import { PublicClientApplication, LogLevel } from '@azure/msal-browser';

const getOrigin = () =>
  typeof window !== 'undefined' && window.location ? window.location.origin : 'http://localhost:5173';

const getBaseUrl = () =>
  (typeof import.meta !== 'undefined' && import.meta.env?.BASE_URL) || '/';

const configuredClientId =
  (typeof import.meta !== 'undefined' && import.meta.env?.VITE_AZURE_CLIENT_ID) ||
  'd3693c3d-ecee-47b4-a358-13332c29e8d2';

const configuredTenantId =
  (typeof import.meta !== 'undefined' && import.meta.env?.VITE_AZURE_TENANT_ID) ||
  '327811e1-6065-4649-8040-167db4b8538b';

// Microsoft Entra ID (Azure AD) configuration
export const msalConfig = {
  auth: {
    clientId: configuredClientId,
    // 'common' allows both MITS organizational accounts and personal Microsoft accounts.
    authority: `https://login.microsoftonline.com/${configuredTenantId || 'common'}`,
    redirectUri: getOrigin() + getBaseUrl(),
    postLogoutRedirectUri: getOrigin() + getBaseUrl(),
    navigateToLoginRequestUrl: false,
  },
  cache: {
    cacheLocation: 'sessionStorage',
    storeAuthStateInCookie: false,
  },
  system: {
    loggerOptions: {
      loggerCallback: (level, message, containsPii) => {
        if (containsPii) return;
        if (level === LogLevel.Error) {
          console.error('[MSAL Error]', message);
        }
      },
      logLevel: LogLevel.Warning,
    },
  },
};

export const loginRequest = {
  scopes: ['openid', 'profile', 'email', 'User.Read'],
};

// Create MSAL instance and expose initialization promise for MSAL v3+
export const msalInstance = typeof window !== 'undefined' ? new PublicClientApplication(msalConfig) : null;
export const msalInitPromise = msalInstance
  ? msalInstance.initialize().catch((err) => {
      console.warn('MSAL initialization warning:', err);
    })
  : Promise.resolve();
