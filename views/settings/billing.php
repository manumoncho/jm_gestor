<?php
$e = static fn($v): string => htmlspecialchars((string)($v ?? ''), ENT_QUOTES, 'UTF-8');
?>
<!-- Content Wrapper. Contains page content -->
<section class="content-wrapper">
    <!-- Content Header (Page header) -->
    <div class="content-header">
        <div class="container-fluid">
            <div class="row">
                <div class="col-sm-6">
                    <h1 class="m-0">Configuración de facturación</h1>
                </div>
                <div class="col-sm-6">
                    <ol class="breadcrumb float-sm-right">
                        <li class="breadcrumb-item">
                            <a href="<?= BASE_URL ?>"><i class="fas fa-home"></i> Inicio</a>
                        </li>
                        <li class="breadcrumb-item active">Facturación</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
    <!-- /.content-header -->

    <!-- Main content -->
    <div class="content">
        <div class="container-fluid">
            <form
                id="billingConfigForm"
                action="<?= BASE_URL ?>/billing-config/update"
                method="post"
                enctype="multipart/form-data"
            >
                <input type="hidden" name="csrf_token" value="<?= $e($csrf_token); ?>">

                <div class="row">
                    <!-- Columna izquierda: datos y estructura -->
                    <div class="col-lg-8">

                        <!-- Card: Datos del emisor -->
                        <div class="card card-outline card-primary">
                            <div class="card-header">
                                <h2 class="card-title"><i class="fas fa-store mr-1" aria-hidden="true"></i> Datos del emisor</h2>
                                <div class="card-tools">
                                    <button type="button" class="btn btn-tool" data-card-widget="collapse" aria-label="Colapsar sección">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-7">
                                        <div class="form-group">
                                            <label for="razon_social">Razón social / Nombre comercial <span class="text-danger">*</span></label>
                                            <input
                                                type="text"
                                                id="razon_social"
                                                name="razon_social"
                                                class="form-control"
                                                maxlength="150"
                                                value="<?= $e($config['razon_social'] ?? ''); ?>"
                                                required
                                            >
                                        </div>
                                    </div>
                                    <div class="col-md-5">
                                        <div class="form-group">
                                            <label for="cuit_nit">CUIT / NIT</label>
                                            <input
                                                type="text"
                                                id="cuit_nit"
                                                name="cuit_nit"
                                                class="form-control"
                                                maxlength="50"
                                                placeholder="Ej: 20-12345678-9"
                                                value="<?= $e($config['cuit_nit'] ?? ''); ?>"
                                            >
                                            <small class="text-muted">Opcional. Si se deja vacío no se imprime.</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="condicion_iva">Condición frente al IVA / Categoría</label>
                                            <input
                                                type="text"
                                                id="condicion_iva"
                                                name="condicion_iva"
                                                class="form-control"
                                                maxlength="100"
                                                placeholder="Ej: Responsable Monotributo"
                                                value="<?= $e($config['condicion_iva'] ?? ''); ?>"
                                            >
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="direccion">Dirección</label>
                                            <input
                                                type="text"
                                                id="direccion"
                                                name="direccion"
                                                class="form-control"
                                                maxlength="255"
                                                value="<?= $e($config['direccion'] ?? ''); ?>"
                                            >
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="telefonos">Teléfonos</label>
                                            <input
                                                type="text"
                                                id="telefonos"
                                                name="telefonos"
                                                class="form-control"
                                                maxlength="100"
                                                placeholder="Ej: 388-1234567"
                                                value="<?= $e($config['telefonos'] ?? ''); ?>"
                                            >
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group">
                                            <label for="ciudad_pais">Ciudad / Provincia / País</label>
                                            <input
                                                type="text"
                                                id="ciudad_pais"
                                                name="ciudad_pais"
                                                class="form-control"
                                                maxlength="120"
                                                value="<?= $e($config['ciudad_pais'] ?? ''); ?>"
                                            >
                                        </div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="form-group mb-md-0">
                                            <label for="email">Correo electrónico</label>
                                            <input
                                                type="email"
                                                id="email"
                                                name="email"
                                                class="form-control"
                                                maxlength="150"
                                                placeholder="contacto@ejemplo.com"
                                                value="<?= $e($config['email'] ?? ''); ?>"
                                            >
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card: Estructura del comprobante -->
                        <div class="card card-outline card-primary">
                            <div class="card-header">
                                <h2 class="card-title"><i class="fas fa-file-invoice mr-1" aria-hidden="true"></i> Estructura del comprobante</h2>
                                <div class="card-tools">
                                    <button type="button" class="btn btn-tool" data-card-widget="collapse" aria-label="Colapsar sección">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="titulo_documento">Título del documento <span class="text-danger">*</span></label>
                                            <input
                                                type="text"
                                                id="titulo_documento"
                                                name="titulo_documento"
                                                class="form-control"
                                                maxlength="80"
                                                placeholder="Ej: COMPROBANTE DE VENTA / FACTURA"
                                                value="<?= $e($config['titulo_documento'] ?? ''); ?>"
                                                required
                                            >
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="subtitulo_copia">Subtítulo / Leyenda de copia</label>
                                            <input
                                                type="text"
                                                id="subtitulo_copia"
                                                name="subtitulo_copia"
                                                class="form-control"
                                                maxlength="100"
                                                placeholder="Ej: ORIGINAL"
                                                value="<?= $e($config['subtitulo_copia'] ?? ''); ?>"
                                            >
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="etiqueta_doc_cliente">Etiqueta documento del cliente <span class="text-danger">*</span></label>
                                            <input
                                                type="text"
                                                id="etiqueta_doc_cliente"
                                                name="etiqueta_doc_cliente"
                                                class="form-control"
                                                maxlength="30"
                                                placeholder="Ej: DNI/CUIT"
                                                value="<?= $e($config['etiqueta_doc_cliente'] ?? ''); ?>"
                                                required
                                            >
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group">
                                            <label for="nro_autorizacion">Nro. de autorización / Punto de venta</label>
                                            <input
                                                type="text"
                                                id="nro_autorizacion"
                                                name="nro_autorizacion"
                                                class="form-control"
                                                maxlength="80"
                                                placeholder="Opcional"
                                                value="<?= $e($config['nro_autorizacion'] ?? ''); ?>"
                                            >
                                            <small class="text-muted">Opcional. Si se deja vacío se oculta del PDF.</small>
                                        </div>
                                    </div>
                                </div>

                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-group mb-md-0">
                                            <div class="custom-control custom-switch">
                                                <input
                                                    type="checkbox"
                                                    class="custom-control-input"
                                                    id="mostrar_qr"
                                                    name="mostrar_qr"
                                                    value="1"
                                                    <?= !empty($config['mostrar_qr']) ? 'checked' : ''; ?>
                                                >
                                                <label class="custom-control-label" for="mostrar_qr">Incluir código QR en el comprobante</label>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-group mb-0">
                                            <div class="custom-control custom-switch">
                                                <input
                                                    type="checkbox"
                                                    class="custom-control-input"
                                                    id="mostrar_monto_literal"
                                                    name="mostrar_monto_literal"
                                                    value="1"
                                                    <?= !empty($config['mostrar_monto_literal']) ? 'checked' : ''; ?>
                                                >
                                                <label class="custom-control-label" for="mostrar_monto_literal">Mostrar monto en letras ("Son: ...")</label>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Card: Pie de página -->
                        <div class="card card-outline card-primary">
                            <div class="card-header">
                                <h2 class="card-title"><i class="fas fa-align-center mr-1" aria-hidden="true"></i> Pie de página</h2>
                                <div class="card-tools">
                                    <button type="button" class="btn btn-tool" data-card-widget="collapse" aria-label="Colapsar sección">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="card-body">
                                <div class="form-group">
                                    <label for="leyenda_legal">Leyenda legal / Aclaración</label>
                                    <textarea
                                        id="leyenda_legal"
                                        name="leyenda_legal"
                                        rows="2"
                                        class="form-control"
                                        placeholder="Ej: Documento no válido como factura fiscal."
                                    ><?= $e($config['leyenda_legal'] ?? ''); ?></textarea>
                                </div>

                                <div class="form-group mb-0">
                                    <label for="mensaje_pie">Mensaje de agradecimiento</label>
                                    <input
                                        type="text"
                                        id="mensaje_pie"
                                        name="mensaje_pie"
                                        class="form-control"
                                        maxlength="255"
                                        placeholder="Ej: Gracias por su preferencia"
                                        value="<?= $e($config['mensaje_pie'] ?? ''); ?>"
                                    >
                                </div>
                            </div>
                            <div class="card-footer">
                                <button type="submit" id="btnSaveBillingConfig" class="btn btn-primary">
                                    <i class="fas fa-save mr-1" aria-hidden="true"></i> Guardar configuración
                                </button>
                            </div>
                        </div>

                    </div><!-- /.col-lg-8 -->

                    <!-- Columna derecha: logo y vista previa PDF -->
                    <div class="col-lg-4">

                        <!-- Card: Logo -->
                        <div class="card card-outline card-info">
                            <div class="card-header">
                                <h2 class="card-title"><i class="fas fa-image mr-1" aria-hidden="true"></i> Logo del comprobante</h2>
                            </div>
                            <div class="card-body text-center">
                                <img
                                    id="billingLogoPreview"
                                    src="<?= $e($logo_url); ?>"
                                    alt="Logo de facturación"
                                    class="img-thumbnail mb-3"
                                    style="max-height: 150px; object-fit: contain;"
                                >

                                <div class="form-group text-left">
                                    <div class="custom-file">
                                        <input
                                            type="file"
                                            class="custom-file-input"
                                            id="billingLogoInput"
                                            name="logo"
                                            accept=".jpg,.jpeg,.png,.webp"
                                        >
                                        <label class="custom-file-label" for="billingLogoInput">Cambiar logo...</label>
                                    </div>
                                    <small class="text-muted d-block mt-1">JPG, PNG o WEBP — máx. 2MB.</small>
                                </div>

                                <?php if (!empty($has_custom_logo)) : ?>
                                    <div class="form-group text-left mb-0">
                                        <div class="custom-control custom-checkbox">
                                            <input
                                                type="checkbox"
                                                class="custom-control-input"
                                                id="removeLogo"
                                                name="remove_logo"
                                                value="1"
                                            >
                                            <label class="custom-control-label" for="removeLogo">Restaurar logo por defecto</label>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <!-- Card: Vista previa PDF -->
                        <div class="card card-outline card-secondary">
                            <div class="card-header">
                                <h2 class="card-title"><i class="fas fa-file-pdf mr-1" aria-hidden="true"></i> Vista previa</h2>
                            </div>
                            <div class="card-body">
                                <p class="text-muted small">
                                    Genera un comprobante de ejemplo en PDF usando la configuración guardada actualmente, sin crear ninguna venta real.
                                </p>
                                <a
                                    href="<?= BASE_URL ?>/billing-config/preview"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="btn btn-info btn-block"
                                >
                                    <i class="fas fa-external-link-alt mr-1" aria-hidden="true"></i> Ver PDF de prueba
                                </a>
                            </div>
                        </div>

                    </div><!-- /.col-lg-4 -->
                </div><!-- /.row -->
            </form>
        </div><!-- /.container-fluid -->
    </div>
    <!-- /.content -->
</section>
<!-- /.content-wrapper -->
