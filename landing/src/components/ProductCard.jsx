import { getProductUrl } from '../utils/router.js';
import RecycleIcon from './RecycleIcon.jsx';

const FALLBACK_IMAGE = '/uploads/products/producto_default.png';

export function formatPrice(value, currency = '$') {
  const formatted = Number(value || 0).toLocaleString('es-AR', {
    minimumFractionDigits: 2,
    maximumFractionDigits: 2,
  });
  return `${currency} ${formatted}`;
}

export default function ProductCard({ product, currency, onSelect }) {
  const handleImageError = (event) => {
    if (!event.currentTarget.dataset.fallbackApplied) {
      event.currentTarget.dataset.fallbackApplied = '1';
      event.currentTarget.src = FALLBACK_IMAGE;
    }
  };

  const handleClick = (event) => {
    // Permitir abrir en nueva pestaña con Ctrl/Cmd/Shift/click medio
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.button !== 0) {
      return;
    }
    event.preventDefault();
    onSelect(product);
  };

  return (
    <article className="product-card">
      <a
        href={getProductUrl(product.code)}
        className="product-card__link"
        onClick={handleClick}
      >
        <div className="product-card__media">
          <img
            src={product.imageUrl}
            alt={product.name}
            loading="lazy"
            onError={handleImageError}
          />
          <span className="product-card__category">{product.categoryName}</span>

          {product.offer && (
            <span className="offer-ribbon" aria-label="Producto en oferta">
              Oferta
            </span>
          )}

          {product.refillable && (
            <span
              className="refillable-badge"
              title="Recargable"
              aria-label="Producto recargable"
            >
              <RecycleIcon className="refillable-badge__icon" />
            </span>
          )}
        </div>

        <div className="product-card__body">
          <span className="product-card__code">{product.code}</span>
          <h3 className="product-card__title">{product.name}</h3>

          <div className="product-card__footer">
            <span className="product-card__price">
              {formatPrice(product.price, currency)}
            </span>
            <span className="product-card__cta" aria-hidden="true">
              Ver →
            </span>
          </div>
        </div>
      </a>
    </article>
  );
}
