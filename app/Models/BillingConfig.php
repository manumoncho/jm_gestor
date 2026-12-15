<?php

namespace App\Models;

use App\Core\Model;

/**
 * Modelo de configuración única para la estructura de facturación (tb_config_facturacion).
 */
class BillingConfig extends Model
{
    public const CONFIG_ID = 1;

    protected string $table = 'tb_config_facturacion';
    protected string $primaryKey = 'id_config';

    /**
     * Valores por defecto si la tabla aún no tiene registro.
     *
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'id_config'             => self::CONFIG_ID,
            'razon_social'          => 'JyM Limpieza',
            'cuit_nit'              => '',
            'condicion_iva'         => '',
            'direccion'             => 'Sargento Cabral',
            'telefonos'             => '',
            'ciudad_pais'           => 'San Salvador de Jujuy - Argentina',
            'email'                 => '',
            'logo'                  => '',
            'titulo_documento'      => 'COMPROBANTE DE VENTA',
            'subtitulo_copia'       => 'ORIGINAL',
            'nro_autorizacion'      => '',
            'etiqueta_doc_cliente'  => 'DNI/CUIT',
            'leyenda_legal'         => 'Documento no válido como factura fiscal.',
            'mensaje_pie'           => 'Gracias por su preferencia',
            'mostrar_qr'            => 1,
            'mostrar_monto_literal' => 1,
        ];
    }

    /**
     * Retorna la configuración vigente combinada con los defaults.
     * Si la tabla no existe todavía (ej. antes de migrar) devuelve los defaults sin fallar.
     *
     * @return array<string, mixed>
     */
    public function getConfig(): array
    {
        $defaults = self::defaults();

        try {
            $row = $this->find(self::CONFIG_ID);
        } catch (\Throwable) {
            return $defaults;
        }

        if (!is_array($row)) {
            return $defaults;
        }

        $merged = array_merge($defaults, $row);
        $merged['mostrar_qr'] = !empty($merged['mostrar_qr']) ? 1 : 0;
        $merged['mostrar_monto_literal'] = !empty($merged['mostrar_monto_literal']) ? 1 : 0;

        foreach ([
            'razon_social',
            'cuit_nit',
            'condicion_iva',
            'direccion',
            'telefonos',
            'ciudad_pais',
            'email',
            'logo',
            'titulo_documento',
            'subtitulo_copia',
            'nro_autorizacion',
            'etiqueta_doc_cliente',
            'leyenda_legal',
            'mensaje_pie',
        ] as $field) {
            $merged[$field] = (string)($merged[$field] ?? '');
        }

        return $merged;
    }

    /**
     * Normaliza y guarda la configuración (actualiza la fila 1 o la crea si no existe).
     *
     * @param array<string, mixed> $data
     */
    public function saveConfig(array $data): bool
    {
        $payload = [
            'razon_social'          => trim((string)($data['razon_social'] ?? '')),
            'cuit_nit'              => self::nullableTrim($data['cuit_nit'] ?? null),
            'condicion_iva'         => self::nullableTrim($data['condicion_iva'] ?? null),
            'direccion'             => self::nullableTrim($data['direccion'] ?? null),
            'telefonos'             => self::nullableTrim($data['telefonos'] ?? null),
            'ciudad_pais'           => self::nullableTrim($data['ciudad_pais'] ?? null),
            'email'                 => self::nullableTrim($data['email'] ?? null),
            'logo'                  => trim((string)($data['logo'] ?? '')),
            'titulo_documento'      => trim((string)($data['titulo_documento'] ?? 'COMPROBANTE DE VENTA')),
            'subtitulo_copia'       => self::nullableTrim($data['subtitulo_copia'] ?? null),
            'nro_autorizacion'      => self::nullableTrim($data['nro_autorizacion'] ?? null),
            'etiqueta_doc_cliente'  => trim((string)($data['etiqueta_doc_cliente'] ?? 'DNI/CUIT')),
            'leyenda_legal'         => self::nullableTrim($data['leyenda_legal'] ?? null),
            'mensaje_pie'           => self::nullableTrim($data['mensaje_pie'] ?? null),
            'mostrar_qr'            => !empty($data['mostrar_qr']) ? 1 : 0,
            'mostrar_monto_literal' => !empty($data['mostrar_monto_literal']) ? 1 : 0,
        ];

        $existing = $this->find(self::CONFIG_ID);

        if ($existing) {
            return $this->update(self::CONFIG_ID, $payload);
        }

        $payload['id_config'] = self::CONFIG_ID;
        return $this->create($payload) !== false;
    }

    /**
     * Devuelve la ruta absoluta del logo a incrustar en TCPDF (con fallback a public/img/Logo.jpg).
     */
    public static function resolveLogoPath(?string $logoFilename): string
    {
        $basePath = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $safe = basename(trim((string)$logoFilename));

        if ($safe !== '' && $safe !== '.' && $safe !== '..') {
            $customPath = $basePath . '/public/uploads/company/' . $safe;
            if (is_file($customPath)) {
                return $customPath;
            }
        }

        return $basePath . '/public/img/Logo.jpg';
    }

    /**
     * Devuelve la URL pública del logo para mostrar en el panel de administración.
     */
    public static function resolveLogoUrl(?string $logoFilename): string
    {
        $baseUrl = defined('BASE_URL') ? BASE_URL : '';
        $basePath = defined('BASE_PATH') ? BASE_PATH : dirname(__DIR__, 2);
        $safe = basename(trim((string)$logoFilename));

        if ($safe !== '' && $safe !== '.' && $safe !== '..') {
            $customPath = $basePath . '/public/uploads/company/' . $safe;
            if (is_file($customPath)) {
                return $baseUrl . '/uploads/company/' . rawurlencode($safe);
            }
        }

        return $baseUrl . '/img/Logo.jpg';
    }

    private static function nullableTrim(mixed $value): ?string
    {
        $trimmed = trim((string)($value ?? ''));
        return $trimmed === '' ? null : $trimmed;
    }
}
