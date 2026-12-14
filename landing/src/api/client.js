async function request(path, options = {}) {
  let response;
  try {
    response = await fetch(path, {
      headers: { Accept: 'application/json' },
      ...options,
    });
  } catch (err) {
    if (err.name === 'AbortError') throw err;
    const networkError = new Error('No se pudo conectar con el servidor');
    networkError.isConnectionError = true;
    throw networkError;
  }

  if (!response.ok) {
    let message = `Error HTTP ${response.status}`;
    let code = null;
    try {
      const body = await response.json();
      if (body?.error) message = body.error;
      if (body?.code) code = body.code;
    } catch {
      // Respuesta sin JSON
    }
    const error = new Error(message);
    error.status = response.status;
    error.code = code;
    error.isConnectionError = response.status === 503 || code === 'DB_UNAVAILABLE';
    throw error;
  }

  return response.json();
}

export function getHealth(signal) {
  return request('/api/health', { signal });
}

export function getCategories(signal) {
  return request('/api/categories', { signal });
}

export function getProducts({ category, search } = {}, signal) {
  const params = new URLSearchParams();
  if (category) params.set('category', String(category));
  if (search && search.trim() !== '') params.set('search', search.trim());

  const query = params.toString();
  return request(`/api/products${query ? `?${query}` : ''}`, { signal });
}

export function getProductByCode(code, signal) {
  return request(`/api/products/code/${encodeURIComponent(code)}`, { signal });
}
