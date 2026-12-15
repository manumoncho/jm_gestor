/**
 * Configuración de facturación — Validación y previsualización de logo.
 */
$(document).ready(function () {
    const $form = $('#billingConfigForm');
    const $logoInput = $('#billingLogoInput');
    const $logoPreview = $('#billingLogoPreview');
    const $removeLogo = $('#removeLogo');

    if ($.fn.validate && $form.length) {
        $form.validate({
            rules: {
                razon_social: { required: true, maxlength: 150 },
                titulo_documento: { required: true, maxlength: 80 },
                etiqueta_doc_cliente: { required: true, maxlength: 30 },
                email: { email: true, maxlength: 150 }
            },
            messages: {
                razon_social: { required: 'La razón social es obligatoria.' },
                titulo_documento: { required: 'El título del documento es obligatorio.' },
                etiqueta_doc_cliente: { required: 'La etiqueta del documento del cliente es obligatoria.' },
                email: { email: 'Ingresá un correo electrónico válido.' }
            },
            errorElement: 'span',
            errorPlacement: function (error, element) {
                error.addClass('invalid-feedback');
                element.closest('.form-group').append(error);
            },
            highlight: function (element) {
                $(element).addClass('is-invalid');
            },
            unhighlight: function (element) {
                $(element).removeClass('is-invalid');
            }
        });
    }

    $logoInput.on('change', function () {
        const file = this.files && this.files[0];
        const $label = $(this).next('.custom-file-label');

        if (!file) {
            $label.text('Cambiar logo...');
            return;
        }

        $label.text(file.name);

        if ($removeLogo.length) {
            $removeLogo.prop('checked', false);
        }

        if (typeof FileReader !== 'undefined') {
            const reader = new FileReader();
            reader.onload = function (event) {
                if (event.target && event.target.result) {
                    $logoPreview.attr('src', event.target.result);
                }
            };
            reader.readAsDataURL(file);
        }
    });
});
