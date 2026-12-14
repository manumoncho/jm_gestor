import 'dotenv/config';
import fs from 'node:fs';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import express from 'express';
import { checkConnection } from './db.js';
import categoriesRouter from './routes/categories.js';
import productsRouter from './routes/products.js';

const __filename = fileURLToPath(import.meta.url);
const __dirname = path.dirname(__filename);

const app = express();
const PORT = Number(process.env.PORT || 3000);
const UPLOADS_DIR = process.env.UPLOADS_DIR
  ? path.resolve(process.env.UPLOADS_DIR)
  : path.resolve(__dirname, '../../public/uploads/products');
const DIST_DIR = path.resolve(__dirname, '../dist');

app.disable('x-powered-by');
app.use(express.json());

// Imágenes de productos compartidas con el sistema de gestión
app.use('/uploads/products', express.static(UPLOADS_DIR, { maxAge: '1d' }));

// Health check (incluye estado de conexión con MySQL)
app.get('/api/health', async (_req, res) => {
  try {
    const dbOk = await checkConnection();
    res.json({
      status: 'ok',
      database: dbOk ? 'connected' : 'error',
      currency: process.env.APP_CURRENCY_SYMBOL || '$',
    });
  } catch (error) {
    console.error('[health] Error de conexión con MySQL:', error.message);
    res.status(503).json({
      status: 'degraded',
      database: 'disconnected',
    });
  }
});

// Rutas públicas de catálogo
app.use('/api/categories', categoriesRouter);
app.use('/api/products', productsRouter);

// 404 para rutas /api no existentes
app.use('/api', (_req, res) => {
  res.status(404).json({ error: 'Endpoint no encontrado' });
});

// En producción (o tras `npm run build`), servir el bundle de React + Vite
if (fs.existsSync(DIST_DIR)) {
  app.use(express.static(DIST_DIR));
  app.get('*', (_req, res) => {
    res.sendFile(path.join(DIST_DIR, 'index.html'));
  });
}

const DB_ERROR_CODES = new Set([
  'ECONNREFUSED',
  'ETIMEDOUT',
  'ENOTFOUND',
  'EHOSTUNREACH',
  'PROTOCOL_CONNECTION_LOST',
  'ER_ACCESS_DENIED_ERROR',
  'ER_CON_COUNT_ERROR',
]);

// Manejador global de errores
app.use((err, _req, res, _next) => {
  console.error('[api] Error:', err);                                                                                                                                                                                                             
  if (DB_ERROR_CODES.has(err?.code)) {
    return res.status(503).json({
      error: 'No se pudo conectar con la base de datos',
      code: 'DB_UNAVAILABLE',
    });
  }
  if (DB_ERROR_CODES.has(err?.code)) {
    return res.status(503).json({
      error: 'No se pudo conectar con la base de datos',
      code: 'DB_UNAVAILABLE',
    });
  }
  res.status(500).json({
    error: '                                                                                                                                                                                                ',
    ...(process.env.NODE_ENV !== 'production' ? { detail: err.message } : {}),
  });
});

app.listen(PORT, '0.0.0.0', () => {
  console.log(`[landing] Express escuchando en http://0.0.0.0:${PORT}`);
});
