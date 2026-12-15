<?php

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Helpers\InvoicePdf;
use App\Models\ActivityLog;
use App\Models\BillingConfig;

class BillingConfigController extends Controller
{
    /**
     * Muestra el formulario de configuración de la estructura de facturación.
     */
    public function index(): void
    {
        $model = new BillingConfig();
        $config = $model->getConfig();

        $this->renderWithLayout('views/settings/billing.php', array_merge(
            $this->sessionData(),
            [
                'config'      => $config,
                'logo_url'    => BillingConfig::resolveLogoUrl($config['logo'] ?? ''),
                'has_custom_logo' => ($config['logo'] ?? '') !== '',
                'csrf_token'  => Auth::generateCsrfToken(),
                'pageScripts' => ['/js/modules/settings/billing-config.js'],
            ]
        ), true, ['validation']);
    }

    /**
     * Valida y guarda la configuración de facturación (incluyendo logo opcional).
     */
    public function update(): void
    {
        $this->validateCsrfOrFail();

        $razonSocial = trim($_POST['razon_social'] ?? '');
        $tituloDocumento = trim($_POST['titulo_documento'] ?? '');
        $etiquetaDocCliente = trim($_POST['etiqueta_doc_cliente'] ?? '');
        $email = trim($_POST['email'] ?? '');

        if ($razonSocial === '' || $tituloDocumento === '' || $etiquetaDocCliente === '') {
            $this->flash('Los campos Razón social, Título del documento y Etiqueta de documento del cliente son obligatorios.', 'error');
            $this->redirect(BASE_URL . '/billing-config');
            return;
        }

        if ($email !== '' && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $this->flash('El correo electrónico ingresado no tiene un formato válido.', 'error');
            $this->redirect(BASE_URL . '/billing-config');
            return;
        }

        $model = new BillingConfig();
        $previous = $model->getConfig();
        $logoFilename = (string)($previous['logo'] ?? '');
        $oldCustomLogo = $logoFilename;
        $shouldDeleteOldLogo = false;

        if (!empty($_POST['remove_logo']) && $logoFilename !== '') {
            $logoFilename = '';
            $shouldDeleteOldLogo = true;
        }

        if (isset($_FILES['logo']) && $_FILES['logo']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = $this->handleLogoUpload($_FILES['logo']);
            if ($uploadResult['error'] !== null) {
                $this->flash($uploadResult['error'], 'error');
                $this->redirect(BASE_URL . '/billing-config');
                return;
            }
            $logoFilename = (string)$uploadResult['filename'];
            $shouldDeleteOldLogo = $oldCustomLogo !== '' && $oldCustomLogo !== $logoFilename;
        }

        $newData = [
            'razon_social'          => $razonSocial,
            'cuit_nit'              => trim($_POST['cuit_nit'] ?? ''),
            'condicion_iva'         => trim($_POST['condicion_iva'] ?? ''),
            'direccion'             => trim($_POST['direccion'] ?? ''),
            'telefonos'             => trim($_POST['telefonos'] ?? ''),
            'ciudad_pais'           => trim($_POST['ciudad_pais'] ?? ''),
            'email'                 => $email,
            'logo'                  => $logoFilename,
            'titulo_documento'      => $tituloDocumento,
            'subtitulo_copia'       => trim($_POST['subtitulo_copia'] ?? ''),
            'nro_autorizacion'      => trim($_POST['nro_autorizacion'] ?? ''),
            'etiqueta_doc_cliente'  => $etiquetaDocCliente,
            'leyenda_legal'         => trim($_POST['leyenda_legal'] ?? ''),
            'mensaje_pie'           => trim($_POST['mensaje_pie'] ?? ''),
            'mostrar_qr'            => !empty($_POST['mostrar_qr']) ? 1 : 0,
            'mostrar_monto_literal' => !empty($_POST['mostrar_monto_literal']) ? 1 : 0,
        ];

        if ($model->saveConfig($newData)) {
            if ($shouldDeleteOldLogo) {
                $this->deleteLogoFile($oldCustomLogo);
            }

            ActivityLog::record(
                'update',
                'billing_config',
                BillingConfig::CONFIG_ID,
                'Configuración de facturación actualizada',
                $this->auditSnapshot($previous),
                $this->auditSnapshot($newData)
            );

            $this->flash('La configuración de facturación se guardó exitosamente.', 'success');
            $this->redirect(BASE_URL . '/billing-config');
            return;
        }

        $this->flash('Error al guardar la configuración de facturación.', 'error');
        $this->redirect(BASE_URL . '/billing-config');
    }

    /**
     * Emite un PDF de ejemplo inline con la configuración guardada actualmente.
     */
    public function preview(): void
    {
        $config = (new BillingConfig())->getConfig();

        $sampleSale = [
            'nro_venta'      => 999,
            'nombre_cliente' => 'Cliente de Ejemplo',
            'nit_ci_cliente' => '20-12345678-9',
            'fyh_creacion'   => date('Y-m-d H:i:s'),
            'items'          => [
                [
                    'nombre'       => 'Lavandina Concentrada 5L',
                    'descripcion'  => 'Bidón recargable de 5 litros',
                    'cantidad'     => 2,
                    'precio_venta' => 2500.00,
                ],
                [
                    'nombre'       => 'Detergente Limón 1L',
                    'descripcion'  => 'Envase de 1 litro',
                    'cantidad'     => 1,
                    'precio_venta' => 1200.00,
                ],
            ],
        ];

        $sampleTotals = [
            'cantidad_total'  => 3,
            'total_unitarios' => 3700.00,
            'precio_total'    => 6200.00,
        ];

        $vendedor = Auth::user()['nombres'] ?? 'Administrador';

        InvoicePdf::generate($sampleSale, $sampleTotals, $vendedor, 999, $config);
    }

    /**
     * Valida y guarda un logo personalizado en public/uploads/company/.
     *
     * @param array $file Entrada de $_FILES['logo'].
     * @return array{error: string|null, filename: string|null}
     */
    private function handleLogoUpload(array $file): array
    {
        $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp'];
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        $extension = strtolower(pathinfo((string)$file['name'], PATHINFO_EXTENSION));
        $realMime = is_file((string)$file['tmp_name']) ? mime_content_type((string)$file['tmp_name']) : false;
        $maxSize = 2 * 1024 * 1024;

        if (
            !in_array($extension, $allowedExtensions, true) ||
            !in_array($realMime, $allowedMimes, true) ||
            (int)$file['size'] > $maxSize
        ) {
            return [
                'error'    => 'Logo no válido. Solo se permiten imágenes JPG, PNG o WEBP de hasta 2MB.',
                'filename' => null,
            ];
        }

        $uploadDir = dirname(__DIR__, 2) . '/public/uploads/company';
        if (!is_dir($uploadDir)) {
            mkdir($uploadDir, 0775, true);
        }

        $filename = 'logo_' . date('Y-m-d-H-i-s') . '_' . bin2hex(random_bytes(4)) . '.' . $extension;
        $destination = $uploadDir . '/' . $filename;

        if (!move_uploaded_file((string)$file['tmp_name'], $destination)) {
            return [
                'error'    => 'Error al guardar el logo en el servidor.',
                'filename' => null,
            ];
        }

        return ['error' => null, 'filename' => $filename];
    }

    private function deleteLogoFile(string $filename): void
    {
        $safe = basename(trim($filename));
        if ($safe === '' || $safe === '.' || $safe === '..') {
            return;
        }
        $path = dirname(__DIR__, 2) . '/public/uploads/company/' . $safe;
        if (is_file($path)) {
            @unlink($path);
        }
    }

    /**
     * Selecciona los campos relevantes para guardar en tb_activity_log.
     *
     * @param array<string, mixed> $config
     * @return array<string, mixed>
     */
    private function auditSnapshot(array $config): array
    {
        return [
            'razon_social'          => $config['razon_social'] ?? '',
            'cuit_nit'              => $config['cuit_nit'] ?? '',
            'condicion_iva'         => $config['condicion_iva'] ?? '',
            'direccion'             => $config['direccion'] ?? '',
            'telefonos'             => $config['telefonos'] ?? '',
            'ciudad_pais'           => $config['ciudad_pais'] ?? '',
            'email'                 => $config['email'] ?? '',
            'logo'                  => $config['logo'] ?? '',
            'titulo_documento'      => $config['titulo_documento'] ?? '',
            'subtitulo_copia'       => $config['subtitulo_copia'] ?? '',
            'nro_autorizacion'      => $config['nro_autorizacion'] ?? '',
            'etiqueta_doc_cliente'  => $config['etiqueta_doc_cliente'] ?? '',
            'leyenda_legal'         => $config['leyenda_legal'] ?? '',
            'mensaje_pie'           => $config['mensaje_pie'] ?? '',
            'mostrar_qr'            => !empty($config['mostrar_qr']) ? 'Sí' : 'No',
            'mostrar_monto_literal' => !empty($config['mostrar_monto_literal']) ? 'Sí' : 'No',
        ];
    }
}
