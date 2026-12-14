import { useCallback, useEffect, useState } from 'react';
import {
  getCategories,
  getHealth,
  getProductByCode,
  getProducts,
} from './api/client.js';
import ConnectionError from './components/ConnectionError.jsx';
import ProductCard from './components/ProductCard.jsx';
import ProductModal from './components/ProductModal.jsx';
import {
  getProductCodeFromPath,
  pushHomeRoute,
  pushProductRoute,
} from './utils/router.js';

export default function App() {
  const [connectionError, setConnectionError] = useState(false);
  const [retrying, setRetrying] = useState(false);
  const [retryCount, setRetryCount] = useState(0);

  const [categories, setCategories] = useState([]);
  const [products, setProducts] = useState([]);
  const [currency, setCurrency] = useState('$');

  const [selectedCategory, setSelectedCategory] = useState('');
  const [search, setSearch] = useState('');

  const [loading, setLoading] = useState(true);
  const [error, setError] = useState('');

  // Ruta URL /producto/:code sincronizada con el modal (ideal para códigos QR)
  const [activeProductCode, setActiveProductCode] = useState(() =>
    getProductCodeFromPath()
  );
  const [selectedProduct, setSelectedProduct] = useState(null);
  const [modalLoading, setModalLoading] = useState(false);
  const [modalNotFound, setModalNotFound] = useState(false);

  // Escuchar botones atrás/adelante del navegador
  useEffect(() => {
    const handlePopState = () => {
      setActiveProductCode(getProductCodeFromPath());
    };
    window.addEventListener('popstate', handlePopState);
    return () => window.removeEventListener('popstate', handlePopState);
  }, []);

  // Carga inicial: comprobar conexión y categorías
  useEffect(() => {
    const controller = new AbortController();

    async function bootstrap() {
      try {
        const [healthRes, categoriesRes] = await Promise.all([
          getHealth(controller.signal),
          getCategories(controller.signal),
        ]);

        if (healthRes?.database !== 'connected') {
          setConnectionError(true);
          return;
        }

        setConnectionError(false);
        if (healthRes?.currency) setCurrency(healthRes.currency);
        setCategories(categoriesRes?.data || []);
      } catch (err) {
        if (err.name === 'AbortError') return;
        setConnectionError(true);
      } finally {
        if (!controller.signal.aborted) setRetrying(false);
      }
    }

    bootstrap();
    return () => controller.abort();
  }, [retryCount]);

  // Carga de productos según filtros
  useEffect(() => {
    if (connectionError) return;

    const controller = new AbortController();
    const timer = setTimeout(async () => {
      setLoading(true);
      setError('');
      try {
        const res = await getProducts(
          {
            category: selectedCategory || undefined,
            search,
          },
          controller.signal
        );
        setProducts(res.data || []);
        if (res.currency) setCurrency(res.currency);
      } catch (err) {
        if (err.name === 'AbortError') return;
        if (err.isConnectionError) {
          setConnectionError(true);
        } else {
          setError(err.message || 'No se pudieron cargar los productos.');
        }
      } finally {
        if (!controller.signal.aborted) setLoading(false);
      }
    }, 200);

    return () => {
      clearTimeout(timer);
      controller.abort();
    };
  }, [selectedCategory, search, connectionError, retryCount]);

  // Carga de producto por código cuando la URL es /producto/:code
  useEffect(() => {
    if (!activeProductCode) {
      setSelectedProduct(null);
      setModalNotFound(false);
      setModalLoading(false);
      return;
    }

    if (connectionError) return;

    const controller = new AbortController();
    setModalLoading(true);
    setModalNotFound(false);

    getProductByCode(activeProductCode, controller.signal)
      .then((res) => {
        setSelectedProduct(res.data || null);
        if (res.currency) setCurrency(res.currency);
      })
      .catch((err) => {
        if (err.name === 'AbortError') return;
        if (err.isConnectionError) {
          setConnectionError(true);
        } else {
          setSelectedProduct(null);
          setModalNotFound(true);
        }
      })
      .finally(() => {
        if (!controller.signal.aborted) setModalLoading(false);
      });

    return () => controller.abort();
  }, [activeProductCode, connectionError, retryCount]);

  // Título de la pestaña según el producto abierto
  useEffect(() => {
    document.title = selectedProduct
      ? `${selectedProduct.name} — JyM`
      : 'JyM — Limpieza';
  }, [selectedProduct]);

  const handleSelectProduct = useCallback((product) => {
    setSelectedProduct(product);
    setModalNotFound(false);
    setActiveProductCode(product.code);
    pushProductRoute(product.code);
  }, []);

  const handleCloseModal = useCallback(() => {
    setActiveProductCode(null);
    setSelectedProduct(null);
    setModalNotFound(false);
    pushHomeRoute();
  }, []);

  const handleRetry = useCallback(() => {
    setRetrying(true);
    setConnectionError(false);
    setRetryCount((prev) => prev + 1);
  }, []);

  if (connectionError) {
    return <ConnectionError onRetry={handleRetry} retrying={retrying} />;
  }

  return (
    <div className="page">
      <header className="navbar">
        <div className="container navbar__inner">
          <a
            href="/"
            className="brand"
            onClick={(event) => {
              if (activeProductCode) {
                event.preventDefault();
                handleCloseModal();
              }
            }}
          >
            JyM
          </a>
          <nav className="nav-links" aria-label="Navegación principal">
            <a href="#productos">Productos</a>
            <a href="#contacto">Contacto</a>
          </nav>
        </div>
      </header>

      <main>
        <section id="inicio" className="hero">
          <div className="container hero__inner">
            <p className="hero__eyebrow">JyM Limpieza</p>
            <h1>Productos de limpieza y precios actualizados</h1>
            <p className="hero__subtitle">
              Consultá nuestra lista de productos en un solo lugar.
            </p>
            <a href="#productos" className="btn-primary">
              Ver productos
            </a>
          </div>
        </section>

        <section id="productos" className="catalog">
          <div className="container">
            <div className="catalog__header">
              <div>
                <h2>Productos</h2>
                <p className="catalog__count">
                  {loading
                    ? 'Cargando...'
                    : `${products.length} producto${products.length === 1 ? '' : 's'}`}
                </p>
              </div>

              <div className="catalog__controls">
                <input
                  type="search"
                  className="search-input"
                  placeholder="Buscar por nombre o código..."
                  value={search}
                  onChange={(e) => setSearch(e.target.value)}
                  aria-label="Buscar productos"
                />
              </div>
            </div>

            {categories.length > 0 && (
              <div
                className="category-pills"
                role="tablist"
                aria-label="Filtrar por categoría"
              >
                <button
                  type="button"
                  className={`pill ${selectedCategory === '' ? 'is-active' : ''}`}
                  onClick={() => setSelectedCategory('')}
                >
                  Todas
                </button>
                {categories.map((cat) => (
                  <button
                    key={cat.id}
                    type="button"
                    className={`pill ${
                      String(selectedCategory) === String(cat.id) ? 'is-active' : ''
                    }`}
                    onClick={() => setSelectedCategory(String(cat.id))}
                  >
                    {cat.name}
                  </button>
                ))}
              </div>
            )}

            {error && <div className="alert-error">{error}</div>}

            {!error && loading && (
              <p className="state-message">Cargando productos...</p>
            )}

            {!error && !loading && products.length === 0 && (
              <p className="state-message">
                No se encontraron productos con los filtros seleccionados.
              </p>
            )}

            {!error && !loading && products.length > 0 && (
              <div className="product-grid">
                {products.map((product) => (
                  <ProductCard
                    key={product.id}
                    product={product}
                    currency={currency}
                    onSelect={handleSelectProduct}
                  />
                ))}
              </div>
            )}
          </div>
        </section>
      </main>

      <footer id="contacto" className="footer">
        <div className="container footer__inner">
          <p>JyM limpieza, 2027 - Sargento Cabral - San Salvador de Jujuy</p>
        </div>
      </footer>

      {activeProductCode && (
        <ProductModal
          code={activeProductCode}
          product={selectedProduct}
          loading={modalLoading}
          notFound={modalNotFound}
          currency={currency}
          onClose={handleCloseModal}
        />
      )}
    </div>
  );
}
