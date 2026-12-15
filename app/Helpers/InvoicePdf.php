<?php

namespace App\Helpers;

use App\Models\BillingConfig;

/**
 * Genera y emite directamente (inline) la factura PDF de una venta usando TCPDF.
 *
 * Lee la estructura del emisor, encabezado y pie desde tb_config_facturacion
 * (vía BillingConfig), manteniendo al controlador libre de lógica de presentación PDF.
 */
class InvoicePdf
{
    /**
     * Construye y emite el PDF de la factura directamente al navegador (inline).
     *
     * @param array      $sale     Datos de la venta (nro_venta, nombre_cliente, nit_ci_cliente,
     *                             fyh_creacion, items[]).
     * @param array      $totals   Totales calculados por Sale::computeInvoiceTotals():
     *                             precio_total, cantidad_total, total_unitarios.
     * @param string     $vendedor Nombre del vendedor en sesión.
     * @param int        $id       ID de la venta (usado en nombre de archivo y número de comprobante).
     * @param array|null $config   Configuración de facturación (opcional; si es null se consulta en BD).
     */
    public static function generate(
        array $sale,
        array $totals,
        string $vendedor,
        int $id,
        ?array $config = null
    ): void {
        $config = array_merge(
            BillingConfig::defaults(),
            $config ?? (new BillingConfig())->getConfig()
        );

        $nombreCliente = (string)($sale['nombre_cliente'] ?? '');
        $nitCiCliente = (string)($sale['nit_ci_cliente'] ?? '');
        $fecha = date('d/m/Y', strtotime((string)$sale['fyh_creacion']));
        $items = $sale['items'] ?? [];
        $precioTotal = (float)$totals['precio_total'];
        $cantidadTotal = (int)$totals['cantidad_total'];
        $totalUnitarios = (float)$totals['total_unitarios'];
        $montoLiteral = NumberToWords::convert($precioTotal);

        $razonSocial = trim((string)$config['razon_social']) !== ''
            ? (string)$config['razon_social']
            : 'JyM Limpieza';
        $tituloDocumento = trim((string)$config['titulo_documento']) !== ''
            ? (string)$config['titulo_documento']
            : 'COMPROBANTE DE VENTA';
        $etiquetaDocCliente = trim((string)$config['etiqueta_doc_cliente']) !== ''
            ? (string)$config['etiqueta_doc_cliente']
            : 'DNI/CUIT';

        $pdf = new \TCPDF(PDF_PAGE_ORIENTATION, PDF_UNIT, [215, 279], true, 'UTF-8', false);
        $pdf->setCreator(PDF_CREATOR);
        $pdf->setAuthor($razonSocial);
        $pdf->setTitle($tituloDocumento);
        $pdf->setSubject($tituloDocumento);
        $pdf->setKeywords($tituloDocumento);
        $pdf->setPrintHeader(false);
        $pdf->setPrintFooter(false);
        $pdf->setDefaultMonospacedFont(PDF_FONT_MONOSPACED);
        $pdf->setMargins(15, 15, 15);
        $pdf->setAutoPageBreak(true, 10);
        $pdf->setImageScale(PDF_IMAGE_SCALE_RATIO);
        $pdf->setFont('Helvetica', '', 11);
        $pdf->AddPage();

        $logoPath = BillingConfig::resolveLogoPath($config['logo'] ?? '');

        $html = self::buildHtml(
            $logoPath,
            $id,
            $fecha,
            $nombreCliente,
            $nitCiCliente,
            $items,
            $precioTotal,
            $cantidadTotal,
            $totalUnitarios,
            $montoLiteral,
            $vendedor,
            $config
        );

        $pdf->writeHTML($html, true, false, true, false, '');

        if (!empty($config['mostrar_qr'])) {
            $qrData = $tituloDocumento . ' - ' . $razonSocial
                . "\nNro: " . $id
                . "\nCliente: " . $nombreCliente
                . "\n" . $etiquetaDocCliente . ': ' . $nitCiCliente
                . "\nFecha: " . $fecha
                . "\nMonto: " . APP_CURRENCY_SYMBOL . ' ' . number_format($precioTotal, 2);

            $qrY = max($pdf->GetY() + 4, 222);
            if ($qrY > 232) {
                $pdf->AddPage();
                $qrY = 20;
            }

            $pdf->write2DBarcode($qrData, 'QRCODE,L', 160, $qrY, 38, 38, [
                'border'        => 0,
                'vpadding'      => '2',
                'hpadding'      => '2',
                'fgcolor'       => [0, 0, 0],
                'bgcolor'       => false,
                'module_width'  => 1,
                'module_height' => 1,
            ]);
        }

        $pdf->Output('comprobante_venta_' . $id . '.pdf', 'I');
    }

    /**
     * Construye el HTML de la factura para ser renderizado por TCPDF.
     */
    private static function buildHtml(
        string $logoPath,
        int    $id,
        string $fecha,
        string $nombreCliente,
        string $nitCiCliente,
        array  $items,
        float  $precioTotal,
        int    $cantidadTotal,
        float  $totalUnitarios,
        string $montoLiteral,
        string $vendedor,
        array  $config
    ): string {
        $e = static fn(string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');

        $razonSocial        = $e((string)$config['razon_social']);
        $cuitNit            = trim((string)($config['cuit_nit'] ?? ''));
        $condicionIva       = trim((string)($config['condicion_iva'] ?? ''));
        $direccion          = trim((string)($config['direccion'] ?? ''));
        $telefonos          = trim((string)($config['telefonos'] ?? ''));
        $ciudadPais         = trim((string)($config['ciudad_pais'] ?? ''));
        $email              = trim((string)($config['email'] ?? ''));
        $tituloDocumento    = $e((string)$config['titulo_documento']);
        $subtituloCopia     = trim((string)($config['subtitulo_copia'] ?? ''));
        $nroAutorizacion    = trim((string)($config['nro_autorizacion'] ?? ''));
        $etiquetaDocCliente = $e((string)$config['etiqueta_doc_cliente']);
        $leyendaLegal       = trim((string)($config['leyenda_legal'] ?? ''));
        $mensajePie         = trim((string)($config['mensaje_pie'] ?? ''));

        $emitterLines = ['<b>' . $razonSocial . '</b>'];
        if ($cuitNit !== '') {
            $emitterLines[] = 'CUIT/NIT: ' . $e($cuitNit);
        }
        if ($condicionIva !== '') {
            $emitterLines[] = $e($condicionIva);
        }
        if ($direccion !== '') {
            $emitterLines[] = $e($direccion);
        }
        if ($telefonos !== '') {
            $emitterLines[] = $e($telefonos);
        }
        if ($ciudadPais !== '') {
            $emitterLines[] = $e($ciudadPais);
        }
        if ($email !== '') {
            $emitterLines[] = $e($email);
        }

        $logoBlock = is_file($logoPath)
            ? '<img src="' . $logoPath . '" alt="Logo" width="70px"><br><br>'
            : '';

        $rightBlock = '<b>Número: </b>' . $id;
        if ($nroAutorizacion !== '') {
            $rightBlock .= '<br><b>Nro. autorización: </b>' . $e($nroAutorizacion);
        }
        if ($subtituloCopia !== '') {
            $rightBlock .= '<p style="text-align: center"><b>' . $e($subtituloCopia) . '</b></p>';
        }

        $html = '
<table border="0" style="font-size: 10px">
    <tr>
        <td style="text-align: center; width: 210px">
            ' . $logoBlock . implode('<br>', $emitterLines) . '
        </td>
        <td style="width: 149px"></td>
        <td style="font-size: 14px; width: 300px"><br><br>
            ' . $rightBlock . '
        </td>
    </tr>
</table>

<p style="text-align: center; font-size: 22px"><b>' . $tituloDocumento . '</b></p>

<table border="1" cellpadding="6" style="font-size: 11px; border-color: #333333">
    <tr>
        <td style="width: 55%"><b>Señor(a): </b>' . $e($nombreCliente) . '</td>
        <td style="width: 45%"><b>Fecha: </b>' . $e($fecha) . '</td>
    </tr>
    <tr>
        <td colspan="2"><b>' . $etiquetaDocCliente . ': </b>' . $e($nitCiCliente) . '</td>
    </tr>
</table>

<br><br>

<table border="1" cellpadding="5" style="font-size: 11px">
    <tr style="text-align: center; background-color: #d6d6d6">
        <th style="width: 40px"><b>Nro</b></th>
        <th style="width: 130px"><b>Producto</b></th>
        <th style="width: 245px"><b>Descripción</b></th>
        <th style="width: 65px"><b>Cantidad</b></th>
        <th style="width: 95px"><b>Precio Unitario</b></th>
        <th style="width: 84px"><b>Sub Total</b></th>
    </tr>
';

        $contador = 0;
        foreach ($items as $item) {
            $contador++;
            $cantidad = (int)$item['cantidad'];
            $precioUnitario = (float)$item['precio_venta'];
            $subTotal = $cantidad * $precioUnitario;

            $html .= '
    <tr>
        <td style="text-align: center">' . $contador . '</td>
        <td>' . $e((string)($item['nombre'] ?? '')) . '</td>
        <td>' . $e((string)($item['descripcion'] ?? '')) . '</td>
        <td style="text-align: center">' . $cantidad . '</td>
        <td style="text-align: center">' . APP_CURRENCY_SYMBOL . ' ' . number_format($precioUnitario, 2) . '</td>
        <td style="text-align: center">' . APP_CURRENCY_SYMBOL . ' ' . number_format($subTotal, 2) . '</td>
    </tr>';
        }

        $html .= '
    <tr style="background-color: #d6d6d6">
        <td colspan="3" style="text-align: right"><b>Total</b></td>
        <td style="text-align: center">' . $cantidadTotal . '</td>
        <td style="text-align: center">' . APP_CURRENCY_SYMBOL . ' ' . number_format($totalUnitarios, 2) . '</td>
        <td style="text-align: center">' . APP_CURRENCY_SYMBOL . ' ' . number_format($precioTotal, 2) . '</td>
    </tr>
</table>

<p style="text-align: right"><b>Monto Total: </b>' . APP_CURRENCY_SYMBOL . ' ' . number_format($precioTotal, 2) . '</p>';

        if (!empty($config['mostrar_monto_literal'])) {
            $html .= '<p><b>Son: </b>' . $e($montoLiteral) . '</p>';
        }

        $html .= '
<br>
======================================<br>
<b>Usuario: </b>' . $e($vendedor);

        if ($leyendaLegal !== '') {
            $html .= '<p style="text-align: center; font-size: 9px">' . nl2br($e($leyendaLegal)) . '</p>';
        }
        if ($mensajePie !== '') {
            $html .= '<p style="text-align: center">' . $e($mensajePie) . '</p>';
        }

        return $html;
    }
}
