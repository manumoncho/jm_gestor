import { useEffect, useRef, useState } from 'react';
import { formatPrice } from './ProductCard.jsx';
import RecycleIcon from './RecycleIcon.jsx';

const FALLBACK_IMAGE = '/uploads/products/producto_default.png';

export default function ProductModal({
  code,
  product,
  loading,
  notFound,
  currency,
  onClose,
}) {
  const [expanded, setExpanded] = useState(false);
  const [canExpand, setCanExpand] = useState(false);
  const descriptionRef = useRef(null);

  const description = (product?.description || '').trim();

  useEffect(() => {
    const previousOverflow = document.body.style.overflow;
    document.body.style.overflow = 'hidden';

    const handleKeyDown = (event) => {
      if (event.key === 'Escape') onClose();
    };
    window.addEventListener('keydown', handleKeyDown);

    return () => {
      document.body.style.overflow = previousOverflow;
      window.removeEventListener('keydown', handleKeyDown);
    };
  }, [onClose]);

  // Reiniciar estado expandido al cambiar de producto
  useEffect(() => {
    setExpanded(false);
    setCanExpand(false);
  }, [product?.id, description]);

  // Detectar si la descripción truncada a 1 línea realmente desborda
  useEffect(() => {
    if (!description || expanded) return;

    const el = descriptionRef.current;
    if (!el) return;

    const checkOverflow = () => {
      const overflows =
        el.scrollHeight > el.clientHeight + 1 ||
        el.scrollWidth > el.clientWidth + 1;
      setCanExpand(overflows);
    };

    checkOverflow();

    if (typeof ResizeObserver !== 'undefined') {
      const observer = new ResizeObserver(checkOverflow);
      observer.observe(el);
      return () => observer.disconnect();
    }

    window.addEventListener('resize', checkOverflow);
    return () => window.removeEventListener('resize', checkOverflow);
  }, [description, expanded]);

  const handleImageError = (event) => {
    if (!event.currentTarget.dataset.fallbackApplied) {
      event.currentTarget.dataset.fallbackApplied = '1';
      event.currentTarget.src = FALLBACK_IMAGE;
    }
  };

  const handleBackdropClick = (event) => {
    if (event.target === event.currentTarget) onClose();
  };

  return (
    <div
      className="modal-backdrop"
      role="dialog"
      aria-modal="true"
      aria-label={product ? product.name : 'Producto'}
      onClick={handleBackdropClick}
    >
      <div className="modal-shell" onClick={handleBackdropClick}>
        <button
          type="button"
          className="modal-close"
          onClick={onClose}
          aria-label="Cerrar"
        >
          ×
        </button>

        <div className="modal-card">
          <div className="modal-handle" aria-hidden="true" />

          {loading && !product ? (
            <div className="modal-loading" role="status" aria-live="polite">
              <span className="modal-spinner" aria-hidden="true" />
              <p>Cargando producto...</p>
            </div>
          ) : notFound || !product ? (
            <div className="modal-empty">
              <h2>Producto no encontrado</h2>
              <p>
                No encontramos un producto con el código <strong>{code}</strong>.
              </p>
              <button
                type="button"
                className="btn-primary btn-full"
                onClick={onClose}
              >
                Ver todos los productos
              </button>
            </div>
          ) : (
            <div className="modal-grid">
              <div className="modal-media">
                <img
                  src={product.imageUrl}
                  alt={product.name}
                  onError={handleImageError}
                />
                {product.offer && (
                  <span className="offer-ribbon offer-ribbon--lg" aria-label="Producto en oferta">
                    Oferta
                  </span>
                )}
              </div>

              <div className="modal-content">
                <div className="modal-header-row">
                  <span className="modal-category">{product.categoryName}</span>

                  {product.refillable && (
                    <span
                      className="refillable-modal-tag"
                      aria-label="Producto recargable"
                    >
                      <RecycleIcon className="refillable-modal-tag__icon" />
                      <span className="refillable-modal-tag__label">Recargable</span>
                    </span>
                  )}
                </div>

                <h2>{product.name}</h2>
                <p className="modal-code">Código: {product.code}</p>

                {description && (
                  <div className="modal-description-box">
                    <p
                      ref={descriptionRef}
                      className={`modal-description${expanded ? ' is-expanded' : ''}`}
                    >
                      {description}
                    </p>
                    {(canExpand || expanded) && (
                      <button
                        type="button"
                        className="modal-description-toggle"
                        aria-expanded={expanded}
                        onClick={() => setExpanded((prev) => !prev)}
                      >
                        {expanded ? 'Ver menos' : 'Ver más'}
                      </button>
                    )}
                  </div>
                )}

                <p className="modal-price">{formatPrice(product.price, currency)}</p>

                <button
                  type="button"
                  className="btn-secondary btn-full modal-back-btn"
                  onClick={onClose}
                >
                  Seguir viendo productos
                </button>
              </div>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
