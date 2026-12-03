/**
 * Remember a page's UI state (search, filters, pagination) in sessionStorage,
 * so it survives the page being re-created: its tab closed and reopened, the
 * tab bar's "Refresh", a browser reload. sessionStorage belongs to the browser
 * tab and is cleared when that tab is closed.
 */

/**
 * Saved state for `key`, merged over `defaults`. Only keys that exist in
 * `defaults` are restored, and only when the saved value has the same shape
 * (array vs. same primitive type; a `null` default accepts anything, so check
 * those yourself), so a stale or hand-edited entry can't break the page.
 */
export function loadSessionState(key, defaults) {
  const state = { ...defaults }
  try {
    const saved = JSON.parse(sessionStorage.getItem(key) || 'null')
    if (!saved || typeof saved !== 'object') {
      return state
    }
    for (const k of Object.keys(defaults)) {
      if (!(k in saved)) {
        continue
      }
      const d = defaults[k]
      const v = saved[k]
      const sameShape = Array.isArray(d) ? Array.isArray(v) : d === null || typeof v === typeof d
      if (sameShape) {
        state[k] = v
      }
    }
  } catch (e) {
    // unreadable entry or storage disabled: use the defaults
  }
  return state
}

export function saveSessionState(key, state) {
  try {
    sessionStorage.setItem(key, JSON.stringify(state))
  } catch (e) {
    // storage full or disabled: remembering the state is best-effort
  }
}
