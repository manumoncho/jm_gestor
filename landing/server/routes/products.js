import path from 'node:path';
import { Router } from 'express';
import pool from '../db.js';

const router = Router();

function formatProductName(rawName) {
  const name = String(rawName || '').trim();
  const dashIndex = name.indexOf('-');
  if (dashIndex === -1) return name;
  const afterDash = name.slice(dashIndex + 1).trim();
  return afterDash || name;
}

function formatProduct(row) {
  const safeImage = path.basename(row.imagen || 'producto_default.png');
  const stock = Number(row.stock);

  return {
    id: Number(row.id_producto),
    code: row.codigo,
    name: formatProductName(row.nombre),
    description: row.descripcion || '',
    price: Number(row.precio_venta),
    stock,
    available: stock > 0,
    offer: Boolean(row.oferta),
    refillable: Boolean(row.recargable),
    image: safeImage,
    imageUrl: `/uploads/products/${encodeURIComponent(safeImage)}`,
    categoryId: Number(row.id_categoria),
    categoryName: row.nombre_categoria,
  };
}

/**
 * GET /api/products
 * Query params opcionales:
 *   - category: id_categoria (entero)
 *   - search: texto para filtrar por nombre, código o descripción
 *   - inStock: "true" para mostrar solo productos con stock > 0
 *   - limit: máximo de resultados (default 100, máx 200)
 */
router.get('/', async (req, res, next) => {
  try {
    const conditions = [];
    const params = [];

    if (req.query.category) {
      const categoryId = Number.parseInt(req.query.category, 10);
      if (Number.isInteger(categoryId) && categoryId > 0) {
        conditions.push('p.id_categoria = ?');
        params.push(categoryId);
      }
    }

    if (req.query.search && String(req.query.search).trim() !== '') {
      const term = `%${String(req.query.search).trim()}%`;
      conditions.push('(p.nombre LIKE ? OR p.codigo LIKE ? OR p.descripcion LIKE ?)');
      params.push(term, term, term);
    }

    if (req.query.inStock === 'true') {
      conditions.push('p.stock > 0');
    }

    const parsedLimit = Number.parseInt(req.query.limit, 10);
    const limit = Number.isInteger(parsedLimit) && parsedLimit > 0
      ? Math.min(parsedLimit, 200)
      : 100;

    const whereClause = conditions.length > 0 ? `WHERE ${conditions.join(' AND ')}` : '';

    const [rows] = await pool.query(
      `SELECT
         p.id_producto,
         p.codigo,
         p.nombre,
         p.descripcion,
         p.precio_venta,
         p.stock,
         p.imagen,
         p.oferta,
         p.recargable,
         p.id_categoria,
         c.nombre_categoria
       FROM tb_almacen p
       INNER JOIN tb_categorias c ON c.id_categoria = p.id_categoria
       ${whereClause}
       ORDER BY p.id_producto DESC
       LIMIT ?`,
      [...params, limit]
    );

    res.json({
      currency: process.env.APP_CURRENCY_SYMBOL || '$',
      total: rows.length,
      data: rows.map(formatProduct),
    });
  } catch (error) {
    next(error);
  }
});

/**
 * GET /api/products/code/:code
 * Detalle público de un producto buscado por su código (para rutas / QR).
 */
router.get('/code/:code', async (req, res, next) => {
  try {
    const code = String(req.params.code || '').trim();
    if (!code || code.length > 255) {
      return res.status(400).json({ error: 'Código de producto inválido' });
    }

    const [rows] = await pool.query(
      `SELECT
         p.id_producto,
         p.codigo,
         p.nombre,
         p.descripcion,
         p.precio_venta,
         p.stock,
         p.imagen,
         p.oferta,
         p.recargable,
         p.id_categoria,
         c.nombre_categoria
       FROM tb_almacen p
       INNER JOIN tb_categorias c ON c.id_categoria = p.id_categoria
       WHERE p.codigo = ?
       LIMIT 1`,
      [code]
    );

    if (rows.length === 0) {
      return res.status(404).json({ error: 'Producto no encontrado' });
    }

    res.json({
      currency: process.env.APP_CURRENCY_SYMBOL || '$',
      data: formatProduct(rows[0]),
    });
  } catch (error) {
    next(error);
  }
});

/**
 * GET /api/products/:id
 * Detalle público de un producto (sin exponer precio_compra ni datos internos).
 */
router.get('/:id', async (req, res, next) => {
  try {
    const productId = Number.parseInt(req.params.id, 10);
    if (!Number.isInteger(productId) || productId <= 0) {
      return res.status(400).json({ error: 'ID de producto inválido' });
    }

    const [rows] = await pool.query(
      `SELECT
         p.id_producto,
         p.codigo,
         p.nombre,
         p.descripcion,
         p.precio_venta,
         p.stock,
         p.imagen,
         p.oferta,
         p.recargable,
         p.id_categoria,
         c.nombre_categoria
       FROM tb_almacen p
       INNER JOIN tb_categorias c ON c.id_categoria = p.id_categoria
       WHERE p.id_producto = ?
       LIMIT 1`,
      [productId]
    );

    if (rows.length === 0) {
      return res.status(404).json({ error: 'Producto no encontrado' });
    }

    res.json({
      currency: process.env.APP_CURRENCY_SYMBOL || '$',
      data: formatProduct(rows[0]),
    });
  } catch (error) {
    next(error);
  }
});

export default router;
