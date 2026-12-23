<?php

/**
 * Public interactive documentation for the read-only API.
 *
 * Uses a local Swagger UI distribution and the OpenAPI definition.
 * All application URLs are resolved relative to the installation.
 */

declare(strict_types=1);

require_once __DIR__ . '/app/layout.php';

// Use a translated definition when available; otherwise use English.
$documentation_language = current_interface_language();
$openapi_filename = 'openapi.json';

if ($documentation_language !== 'en') {
    $translated_filename = 'openapi.'
        . $documentation_language
        . '.json';

    $translated_path = __DIR__
        . '/docs/api/'
        . $translated_filename;

    if (
        is_file($translated_path)
        && is_readable($translated_path)
    ) {
        $openapi_filename = $translated_filename;
    }
}

$openapi_path = __DIR__ . '/docs/api/' . $openapi_filename;

$openapi_url = app_url(
    'docs/api/' . $openapi_filename,
    ['v' => filemtime($openapi_path)]
);

$swagger_css_url = app_url(
    'assets/vendor/swagger-ui/swagger-ui.css',
    [
        'v' => filemtime(
            __DIR__ . '/assets/vendor/swagger-ui/swagger-ui.css'
        )
    ]
);

$swagger_js_url = app_url(
    'assets/vendor/swagger-ui/swagger-ui-bundle.js',
    [
        'v' => filemtime(
            __DIR__ . '/assets/vendor/swagger-ui/swagger-ui-bundle.js'
        )
    ]
);

?>
<!doctype html>
<html lang="<?= htmlspecialchars(current_interface_language(), ENT_QUOTES, 'UTF-8') ?>">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= e('api_documentation') ?> - <?= e('app_name') ?></title>

    <?php render_vendor_styles(false); ?>

    <link
        rel="stylesheet"
        href="<?= htmlspecialchars($swagger_css_url, ENT_QUOTES, 'UTF-8') ?>"
    >
</head>

<body>
    <div class="container-fluid py-3">

        <header class="d-flex flex-column flex-md-row justify-content-between align-items-md-start gap-3 mb-4">
            <div>
                <?php render_app_logo(); ?>
            </div>

            <?php render_header_user_area(); ?>
        </header>

        <nav class="d-flex flex-wrap gap-2 mb-4">
            <a
                href="<?= app_url_html() ?>"
                class="btn btn-primary"
            >
                <?= e('back_to_dashboard') ?>
            </a>

            <a
                href="<?= htmlspecialchars($openapi_url, ENT_QUOTES, 'UTF-8') ?>"
                class="btn btn-outline-secondary"
            >
                <?= e('api_openapi_definition') ?>
            </a>
        </nav>

        <main>
            <h2><?= e('api_documentation') ?></h2>

            <p class="text-muted">
                <?= e('api_documentation_intro') ?>
            </p>

            <div
                id="api-documentation-error"
                class="alert alert-danger"
                role="alert"
                hidden
            >
                <?= e('api_documentation_load_error') ?>
            </div>

            <div id="swagger-ui"></div>
        </main>
    </div>

    <?php render_vendor_scripts(false, false); ?>

    <script src="<?= htmlspecialchars($swagger_js_url, ENT_QUOTES, 'UTF-8') ?>"></script>

    <script>
        (() => {
            'use strict';

            const errorMessage = document.getElementById(
                'api-documentation-error'
            );

            if (typeof SwaggerUIBundle !== 'function') {
                errorMessage.hidden = false;
                return;
            }

            try {
                SwaggerUIBundle({
                    url: <?= json_encode(
                        $openapi_url,
                        JSON_HEX_TAG
                        | JSON_HEX_AMP
                        | JSON_HEX_APOS
                        | JSON_HEX_QUOT
                        | JSON_THROW_ON_ERROR
                    ) ?>,
                    dom_id: '#swagger-ui',
                    layout: 'BaseLayout',
                    deepLinking: true,
                    filter: true,
                    docExpansion: 'list',
                    displayRequestDuration: true,
                    defaultModelsExpandDepth: 1,

                    // Enable interactive requests only for read operations.
                    supportedSubmitMethods: ['get'],

                    // Keep the definition local without an external validator.
                    validatorUrl: null,
                    queryConfigEnabled: false
                });
            } catch (error) {
                errorMessage.hidden = false;
                console.error(
                    'VocLab API documentation initialization failed.',
                    error
                );
            }
        })();
    </script>
</body>
</html>