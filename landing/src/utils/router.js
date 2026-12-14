const PRODUCT_PREFIX = '/producto/';

export function getProductCodeFromPath(pathname = window.location.pathname) {
  if (!pathname.startsWith(PRODUCT_PREFIX)) return null;
  const raw = pathname.slice(PRODUCT_PREFIX.length).replace(/\/+$/, '');
  if (!raw) return null;
  try {
    return decodeURIComponent(raw);
  } catch {
    return raw;
  }
}

export function getProductUrl(code) {
  return `${PRODUCT_PREFIX}${encodeURIComponent(code)}`;
}

export function pushProductRoute(code) {
  const target = getProductUrl(code);
  if (window.location.pathname !== target) {
    window.history.pushState({ productCode: code }, '', target);
  }
}

export function pushHomeRoute() {
  if (window.location.pathname !== '/') {
    window.history.pushState({}, '', '/');
  }
}
