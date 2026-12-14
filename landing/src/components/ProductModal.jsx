import { useEffect } from 'react';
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

  const handleImageError = (event) => {
    if (!event.currentTarget.dataset.fallbackApplied) {
      event.currentTarget.dataset.fallbackApplied = '1';
      event.currentTarget.src = FALLBACK_IMAGE;
    }
  };

  return (
    <div
      className="modal-backdrop"
      role="dialog"
      aria-modal="true"
      aria-label={product ? product.name : 'Producto'}
      onClick={(event) => {
        if (event.target === event.currentTarget) onClose();
      }}
    >
      <div className="modal-card">
        <div className="modal-handle" aria-hidden="true" />
        <button
          type="button"
          className="modal-close"
          onClick={onClose}
          aria-label="Cerrar"
        >
          ×
        </button>

        {loading && !product ? (
          <p className="state-message">Cargando producto...</p>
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
  );
}
