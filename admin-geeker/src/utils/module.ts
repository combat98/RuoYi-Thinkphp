const ModuleKey = "Admin-Module-Code";

export function getModuleCode(): string {
  return localStorage.getItem(ModuleKey) || "";
}

export function setModuleCode(code: string): void {
  if (code) localStorage.setItem(ModuleKey, code);
  else localStorage.removeItem(ModuleKey);
}

export function clearModuleCode(): void {
  localStorage.removeItem(ModuleKey);
}
