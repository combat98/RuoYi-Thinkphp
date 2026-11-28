import test from "node:test";
import assert from "node:assert/strict";

import {
  encodePassword,
  decodePassword,
  getStoredAccount,
  saveStoredAccount,
  clearStoredAccount,
  REMEMBER_ACCOUNT_KEY,
  LEGACY_REMEMBER_USER_KEY
} from "../src/views/login/components/useRememberAccount.ts";

test("encodePassword and decodePassword correctly handle utf-8 string", () => {
  const original = "Admin@123_测试密码";
  const encoded = encodePassword(original);
  assert.notEqual(encoded, original);
  const decoded = decodePassword(encoded);
  assert.equal(decoded, original);
});

test("saveStoredAccount and getStoredAccount persist credentials when rememberMe is true", () => {
  const store = {};
  globalThis.window = {
    localStorage: {
      getItem(key) {
        return store[key] ?? null;
      },
      setItem(key, val) {
        store[key] = String(val);
      },
      removeItem(key) {
        delete store[key];
      }
    }
  };
  globalThis.localStorage = globalThis.window.localStorage;

  saveStoredAccount({ username: "admin", password: "password123", rememberMe: true });

  const retrieved = getStoredAccount();
  assert.equal(retrieved.username, "admin");
  assert.equal(retrieved.password, "password123");
  assert.equal(retrieved.rememberMe, true);

  // When rememberMe is false, storage should be cleaned
  saveStoredAccount({ username: "admin", password: "password123", rememberMe: false });
  const cleared = getStoredAccount();
  assert.equal(cleared.username, "");
  assert.equal(cleared.password, "");
  assert.equal(cleared.rememberMe, false);
});

test("getStoredAccount falls back to legacy username key if modern key missing", () => {
  const store = {
    [LEGACY_REMEMBER_USER_KEY]: "legacy_user"
  };
  globalThis.window = {
    localStorage: {
      getItem(key) {
        return store[key] ?? null;
      },
      setItem(key, val) {
        store[key] = String(val);
      },
      removeItem(key) {
        delete store[key];
      }
    }
  };
  globalThis.localStorage = globalThis.window.localStorage;

  const result = getStoredAccount();
  assert.equal(result.username, "legacy_user");
  assert.equal(result.password, "");
  assert.equal(result.rememberMe, true);
});
