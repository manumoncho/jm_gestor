export default function ConnectionError({ onRetry, retrying }) {
  return (
    <div className="page page--error">
      <header className="navbar">
        <div className="container navbar__inner">
          <a href="/" className="brand">
            JyM
          </a>
        </div>
      </header>

      <main className="error-view">
        <div className="container">
          <section className="error-card" role="alert">
            <div className="error-card__icon" aria-hidden="true">
              !
            </div>
            <h1>Sin conexión en este momento</h1>
            <p>
              No pudimos cargar los productos ahora mismo. Por favor, intentá
              nuevamente en unos instantes.
            </p>
            <button
              type="button"
              className="btn-primary btn-full"
              onClick={onRetry}
              disabled={retrying}
            >
              {retrying ? 'Reintentando...' : 'Reintentar'}
            </button>
          </section>
        </div>
      </main>

      <footer className="footer">
        <div className="container footer__inner">
          <p>JyM limpieza, 2027 - Sargento Cabral - San Salvador de Jujuy</p>
        </div>
      </footer>
    </div>
  );
}
