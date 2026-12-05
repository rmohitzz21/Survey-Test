/**
 * Survey Pacific portal — shared client helpers (no PHP).
 * Loaded before Alpine. Page-specific logic stays in includes/portal/app-script.php.
 */
(function (w) {
  'use strict';

  w.spHeaders = function spHeaders(json) {
    if (json === undefined) json = true;
    var h = { 'X-CSRF-Token': w.__spCsrf || '' };
    if (json) h['Content-Type'] = 'application/json';
    return h;
  };

  /** Multi-page navigation: same-page no-ops (unless query), cross-page full navigation. */
  w.spGoPage = function spGoPage(name, query) {
    var href = (w.__spPageHrefs && w.__spPageHrefs[name]) || null;
    if (!href) return false;
    if (w.__spPage === name && !query) return true;
    var url = href;
    if (query && typeof query === 'object') {
      var qs = new URLSearchParams();
      Object.keys(query).forEach(function (k) {
        if (query[k] !== undefined && query[k] !== null && query[k] !== '') {
          qs.set(k, query[k]);
        }
      });
      var s = qs.toString();
      if (s) url += (url.indexOf('?') >= 0 ? '&' : '?') + s;
    }
    w.location.href = url;
    return true;
  };
})(window);
