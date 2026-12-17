<?php

declare(strict_types=1);

/*
 * This file is part of OpenSolid package.
 *
 * (c) Yonel Ceruto <open@yceruto.dev>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace OpenSolid\OpenApiBundle\Controller;

use OpenApi\Annotations as OA;
use OpenSolid\OpenApiBundle\Exception\UnknownAudienceException;
use OpenSolid\OpenApiBundle\Generators;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;

readonly class OpenApiController
{
    private string $template;

    /**
     * @param string|null $defaultAccept the "Accept" header of a "Try it out" request, when Swagger UI
     *                                   asks for any media type; null to keep the header of Swagger UI
     */
    public function __construct(
        private Generators $generators,
        ?string $template = null,
        private ?string $defaultAccept = 'application/json',
    ) {
        $this->template = $template ?? \dirname(__DIR__, 2).'/templates/openapi_ui.html.php';
    }

    public function index(UrlGeneratorInterface $urlGenerator, ?string $audience = null): Response
    {
        $openapi = $this->generate($audience);

        $validationErrors = implode("\n", $this->validate($openapi));

        // the links to the documents of the other audiences
        $audiences = [];
        if (\count($this->generators->getAudiences()) > 1) {
            foreach ($this->generators->getAudiences() as $name) {
                $audiences[$name] = $name === $this->generators->getDefaultAudience()
                    ? $urlGenerator->generate('openapi', [], UrlGeneratorInterface::RELATIVE_PATH)
                    : $urlGenerator->generate('openapi_audience', ['audience' => $name], UrlGeneratorInterface::RELATIVE_PATH);
            }
        }

        $content = $this->render($this->template, [
            'url' => null === $audience
                ? $urlGenerator->generate('openapi_json', [], UrlGeneratorInterface::RELATIVE_PATH)
                : $urlGenerator->generate('openapi_audience_json', ['audience' => $audience], UrlGeneratorInterface::RELATIVE_PATH),
            'validation_errors' => $validationErrors,
            'audience' => $audience ?? $this->generators->getDefaultAudience(),
            'audiences' => $audiences,
            'default_accept' => $this->defaultAccept,
        ]);

        return new Response($content);
    }

    public function yaml(?string $audience = null): Response
    {
        return new Response($this->generate($audience)->toYaml(), 200, [
            'Content-Type' => 'application/x-yaml',
        ]);
    }

    public function json(?string $audience = null): JsonResponse
    {
        return new JsonResponse($this->generate($audience)->toJson(), json: true);
    }

    public function jsonSchema(Request $request, string $name, ?string $audience = null): JsonResponse
    {
        $openapi = json_decode($this->generate($audience)->toJson(JSON_THROW_ON_ERROR), true, 512, JSON_THROW_ON_ERROR);
        $schema = $openapi['components']['schemas'][$name] ?? throw new NotFoundHttpException(sprintf('Schema "%s" not found.', $name));

        $data = [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            '$id' => $request->getUri(),
        ] + $schema;

        return new JsonResponse($data);
    }

    /**
     * @param string|null $audience null for the default audience
     */
    private function generate(?string $audience): OA\OpenApi
    {
        try {
            $generator = $this->generators->get($audience);
        } catch (UnknownAudienceException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }

        return $generator->generate() ?? throw new NotFoundHttpException('OpenAPI spec not found.');
    }

    /**
     * @return list<string>
     */
    private function validate(OA\OpenApi $openapi): array
    {
        $errors = [];
        set_error_handler(static function (int $level, string $message) use (&$errors): bool {
            $errors[] = $message;

            return true;
        }, \E_USER_WARNING | \E_USER_NOTICE);

        try {
            if (!$openapi->validate(null, $openapi->openapi) && [] === $errors) {
                $errors[] = 'OpenAPI spec is invalid.';
            }
        } finally {
            restore_error_handler();
        }

        return $errors;
    }

    private function render(string $name, array $context = []): string
    {
        extract($context, \EXTR_SKIP);
        ob_start();

        include is_file(\dirname(__DIR__).'/Resources/'.$name) ? \dirname(__DIR__).'/Resources/'.$name : $name;

        return trim(ob_get_clean());
    }
}
