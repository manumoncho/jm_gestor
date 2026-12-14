import { Router } from 'express';
import pool from '../db.js';

const router = Router();

/**
 * GET /api/categories
 * Lista categorías con la cantidad de productos asociados.
 */
router.get('/', async (_req, res, next) => {
  try {
    const [rows] = await pool.query(
      `SELECT
         c.id_categoria AS id,
         c.nombre_categoria AS name,
         COUNT(p.id_producto) AS product_count
       FROM tb_categorias c
       LEFT JOIN tb_almacen p ON p.id_categoria = c.id_categoria
       GROUP BY c.id_categoria, c.nombre_categoria
       ORDER BY c.nombre_categoria ASC`
    );

    res.json({
      data: rows.map((row) => ({
        id: Number(row.id),
        name: row.name,
        productCount: Number(row.product_count),
      })),
    });
  } catch (error) {
    next(error);
  }
});

export default router;
