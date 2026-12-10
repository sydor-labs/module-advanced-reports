define(['jquery', 'mage/translate'], function ($, $t) {
    'use strict';

    return function (config, element) {
        var provider = $(document.getElementById(config.providerId)),
            model = $(element).find('select'),
            refresh = $(element).find('[data-role="refresh-models"]'),
            status = $(element).find('[data-role="model-status"]'),
            selections = Object.create(null),
            requests = Object.create(null),
            errors = Object.create(null);

        selections[provider.val()] = model.val();

        function render() {
            var code = provider.val(),
                catalog = config.catalogs[code],
                selected = selections[code] || '',
                message = '';

            model.empty().append(new Option($t('-- Please Select --'), ''));
            refresh.prop('disabled', !catalog || !catalog.configured || !!requests[code]);

            if (catalog) {
                catalog.options.forEach(function (option) {
                    model.append(new Option(option.label, option.value));
                });

                if (selected && !catalog.options.some(function (option) {
                    return option.value === selected;
                })) {
                    model.append(new Option(selected, selected));
                    if (catalog.loaded) {
                        message = $t('The selected model is missing from the last list. Refresh or select another model.');
                    }
                }

                if (!catalog.configured) {
                    message = $t('Save an API key for this provider in Sydor > AI Providers first.');
                } else if (requests[code]) {
                    message = $t('Fetching models from the provider…');
                } else if (errors[code]) {
                    message = errors[code];
                } else if (catalog.stale) {
                    message = $t('The saved model list is over 12 hours old. Refresh it to see current models.');
                } else if (!catalog.loaded) {
                    message = $t('Refresh models to get the list for this provider.');
                } else if (!catalog.options.length) {
                    message = $t('The provider returned no compatible models. Check its API settings or try again.');
                }
            }

            model.val(selected);
            status.text(message);
        }

        provider.on('change', render);
        model.on('change', function () {
            selections[provider.val()] = model.val();
            render();
        });
        refresh.on('click', function () {
            var code = provider.val();

            delete errors[code];
            requests[code] = $.ajax({
                url: config.url,
                type: 'POST',
                dataType: 'json',
                data: {provider: code, form_key: window.FORM_KEY}
            }).done(function (catalog) {
                if (catalog && catalog.loaded && Array.isArray(catalog.options)) {
                    config.catalogs[code] = catalog;
                } else {
                    errors[code] = $t('The model list could not be refreshed. Reload the page and try again.');
                }
            }).fail(function (xhr) {
                errors[code] = xhr.responseJSON && xhr.responseJSON.message ||
                    $t('The model list could not be refreshed. Reload the page and try again.');
            }).always(function () {
                delete requests[code];
                render();
            });
            render();
        });

        render();
    };
});
