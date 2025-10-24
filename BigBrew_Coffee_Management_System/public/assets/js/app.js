// Placeholder for public/assets/js/app.js
/**
 * assets/js/app.js
 * Small helper utilities used across pages
 */

async function apiFetch(path, opts = {}) {
  // wrapper to include cookies (session)
  const res = await fetch(path, Object.assign({ credentials: 'same-origin' }, opts));
  // try parse json
  try {
    const j = await res.json();
    return j;
  } catch (e) {
    return { error: 'Invalid JSON response' };
  }
}
