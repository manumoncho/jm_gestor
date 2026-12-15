<?php

namespace Tests\Integration\Models;

use App\Models\BillingConfig;
use Tests\Concerns\RefreshDatabase;
use Tests\TestCase;

final class BillingConfigTest extends TestCase
{
    use RefreshDatabase {
        setUp as setUpDatabase;
    }

    private BillingConfig $billingConfig;

    protected function setUp(): void
    {
        $this->setUpDatabase();
        $this->billingConfig = new BillingConfig();
    }

    public function test_getConfig_returns_jym_defaults_when_table_is_empty(): void
    {
        $config = $this->billingConfig->getConfig();

        $this->assertSame('JyM Limpieza', $config['razon_social']);
        $this->assertSame('Sargento Cabral', $config['direccion']);
        $this->assertSame('San Salvador de Jujuy - Argentina', $config['ciudad_pais']);
        $this->assertSame('DNI/CUIT', $config['etiqueta_doc_cliente']);
        $this->assertSame(1, $config['mostrar_qr']);
        $this->assertSame(1, $config['mostrar_monto_literal']);
    }

    public function test_saveConfig_inserts_and_updates_single_row(): void
    {
        $saved = $this->billingConfig->saveConfig([
            'razon_social'          => 'JyM Limpieza SRL',
            'cuit_nit'              => '30-12345678-9',
            'condicion_iva'         => 'Responsable Monotributo',
            'direccion'             => 'Sargento Cabral 123',
            'telefonos'             => '388-5551234',
            'ciudad_pais'           => 'San Salvador de Jujuy - Argentina',
            'email'                 => 'ventas@jym.com',
            'logo'                  => 'logo_custom.png',
            'titulo_documento'      => 'FACTURA',
            'subtitulo_copia'       => 'ORIGINAL',
            'nro_autorizacion'      => '0001-000001',
            'etiqueta_doc_cliente'  => 'DNI/CUIT',
            'leyenda_legal'         => 'Comprobante interno',
            'mensaje_pie'           => '¡Muchas gracias!',
            'mostrar_qr'            => 0,
            'mostrar_monto_literal' => 1,
        ]);

        $this->assertTrue($saved);

        $row = $this->billingConfig->getConfig();
        $this->assertSame('JyM Limpieza SRL', $row['razon_social']);
        $this->assertSame('30-12345678-9', $row['cuit_nit']);
        $this->assertSame(0, $row['mostrar_qr']);
        $this->assertSame(1, $row['mostrar_monto_literal']);

        $updated = $this->billingConfig->saveConfig([
            'razon_social'          => 'JyM Limpieza',
            'titulo_documento'      => 'COMPROBANTE DE VENTA',
            'etiqueta_doc_cliente'  => 'DNI',
            'mostrar_qr'            => 1,
            'mostrar_monto_literal' => 0,
        ]);

        $this->assertTrue($updated);
        $this->assertSame(1, $this->billingConfig->count());

        $reloaded = $this->billingConfig->getConfig();
        $this->assertSame('JyM Limpieza', $reloaded['razon_social']);
        $this->assertSame('DNI', $reloaded['etiqueta_doc_cliente']);
        $this->assertSame('', $reloaded['cuit_nit']);
        $this->assertSame(1, $reloaded['mostrar_qr']);
        $this->assertSame(0, $reloaded['mostrar_monto_literal']);
    }

    public function test_resolveLogoPath_falls_back_to_default_and_blocks_traversal(): void
    {
        $fallback = BillingConfig::resolveLogoPath('');
        $this->assertStringEndsWith('/public/img/Logo.jpg', $fallback);

        $traversal = BillingConfig::resolveLogoPath('../../.env');
        $this->assertStringEndsWith('/public/img/Logo.jpg', $traversal);
    }
}
