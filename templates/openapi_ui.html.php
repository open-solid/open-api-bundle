<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8"/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swagger-ui-dist@latest/swagger-ui.min.css"/>
    <style>
        body {
            background-color: white;
        }
    </style>
    <title>Swagger API Doc</title>
</head>
<body>
<?php
if ($validation_errors) { ?>
    <div class="swagger-ui">
        <div class="wrapper">
            <div class="block col-12 block-desktop col-12-desktop">
                <section class="errors-wrapper" style="margin-left: 0; margin-right: 0">
                    <div class="error">
                        <h4 class="errors__title">Validation error</h4>
                    </div>
                    <div class="no-margin">
                        <div class="errors">
                            <div class="error-wrapper">
                                <pre class="message thrown"><?= $validation_errors ?></pre>
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
    <?php
} ?>
<?php
if ($audiences ?? []) { ?>
    <div class="swagger-ui">
        <div class="wrapper">
            <nav class="audiences" style="padding-top: 20px">
                <?php
                foreach ($audiences as $name => $link) { ?>
                    <a class="link" href="<?= htmlspecialchars($link, \ENT_QUOTES) ?>" style="margin-right: 16px;<?= $name === $audience ? ' font-weight: bold' : '' ?>"><?= htmlspecialchars($name, \ENT_QUOTES) ?></a>
                    <?php
                } ?>
            </nav>
        </div>
    </div>
    <?php
} ?>
<div id="swagger-ui"></div>
<script src="https://cdn.jsdelivr.net/npm/swagger-ui-dist@latest/swagger-ui-bundle.min.js"></script>
<script>
    window.onload = () => {
        window.ui = SwaggerUIBundle({
            url: '<?= $url ?>',
            dom_id: '#swagger-ui',
<?php
if (null !== ($default_accept ?? null)) { ?>
            requestInterceptor: (request) => {
                // Only the "Try it out" request has the lower-case "accept" key. Swagger UI sets it to "*/*"
                // when the selected media type is its default value. The requests for the OpenAPI document
                // and for OAuth 2.0 have an "Accept" key or no key, so they do not change.
                if (!request.loadSpec && '*/*' === request.headers.accept) {
                    request.headers.accept = <?= json_encode($default_accept, \JSON_HEX_TAG | \JSON_HEX_AMP | \JSON_HEX_APOS | \JSON_HEX_QUOT | \JSON_THROW_ON_ERROR) ?>;
                }

                return request;
            },
<?php
} ?>
        });
    };
</script>
</body>
</html>
