export const REMEMBER_ACCOUNT_KEY = "ruoyi-remember-account";
export const LEGACY_REMEMBER_USER_KEY = "ruoyi-remember-username";

export interface RememberedAccount {
  username: string;
  password: string;
  rememberMe: boolean;
}

export function encodePassword(password: string): string {
  try {
    if (typeof btoa === "function") {
      return btoa(encodeURIComponent(password));
    }
    if (typeof Buffer !== "undefined") {
      return Buffer.from(encodeURIComponent(password), "utf-8").toString("base64");
    }
  } catch {
    // ignore
  }
  return password;
}

export function decodePassword(encoded: string): string {
  try {
    if (typeof atob === "function") {
      return decodeURIComponent(atob(encoded));
    }
    if (typeof Buffer !== "undefined") {
      return decodeURIComponent(Buffer.from(encoded, "base64").toString("utf-8"));
    }
  } catch {
    // ignore
  }
  return encoded;
}

export function getStoredAccount(): RememberedAccount {
  if (typeof window === "undefined" || !window.localStorage) {
    return { username: "", password: "", rememberMe: false };
  }
  try {
    const raw = localStorage.getItem(REMEMBER_ACCOUNT_KEY);
    if (raw) {
      const parsed = JSON.parse(raw);
      if (parsed && typeof parsed === "object") {
        return {
          username: typeof parsed.username === "string" ? parsed.username : "",
          password: typeof parsed.password === "string" ? decodePassword(parsed.password) : "",
          rememberMe: Boolean(parsed.rememberMe)
        };
      }
    }
    const legacyUsername = localStorage.getItem(LEGACY_REMEMBER_USER_KEY);
    if (legacyUsername) {
      return {
        username: legacyUsername,
        password: "",
        rememberMe: true
      };
    }
  } catch {
    // ignore json or decode errors
  }
  return { username: "", password: "", rememberMe: false };
}

export function saveStoredAccount(account: { username: string; password?: string; rememberMe: boolean }): void {
  if (typeof window === "undefined" || !window.localStorage) return;
  if (account.rememberMe) {
    const payload = {
      username: account.username,
      password: account.password ? encodePassword(account.password) : "",
      rememberMe: true
    };
    localStorage.setItem(REMEMBER_ACCOUNT_KEY, JSON.stringify(payload));
    localStorage.setItem(LEGACY_REMEMBER_USER_KEY, account.username);
  } else {
    localStorage.removeItem(REMEMBER_ACCOUNT_KEY);
    localStorage.removeItem(LEGACY_REMEMBER_USER_KEY);
  }
}

export function clearStoredAccount(): void {
  if (typeof window === "undefined" || !window.localStorage) return;
  localStorage.removeItem(REMEMBER_ACCOUNT_KEY);
  localStorage.removeItem(LEGACY_REMEMBER_USER_KEY);
}
