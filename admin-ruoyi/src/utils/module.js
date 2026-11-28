const ModuleKey = 'Admin-Module-Code'

export function getModuleCode() {
  return localStorage.getItem(ModuleKey) || ''
}

export function setModuleCode(code) {
  if (code) {
    localStorage.setItem(ModuleKey, code)
  } else {
    localStorage.removeItem(ModuleKey)
  }
}

export function clearModuleCode() {
  localStorage.removeItem(ModuleKey)
}
