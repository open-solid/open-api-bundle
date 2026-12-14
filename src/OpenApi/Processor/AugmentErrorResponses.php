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

namespace OpenSolid\OpenApiBundle\OpenApi\Processor;

use OpenApi\Analysis;
use OpenApi\Annotations as OA;
use OpenApi\Context;
use OpenApi\Undefined;

/**
 * Gives a default body to each declared error response (status code >= 400) that has none.
 *
 * The body comes from the component response of the same status code, so a 422 response
 * gets the validation error with its violations. A status code without a component response
 * gets the body of the "default" component response: the RFC 7807 problem details.
 *
 * The declared response keeps its own description. Only a body that refers to a schema
 * is reused.
 */
readonly class AugmentErrorResponses implements ProcessorInterface
{
    /**
     * Responses with a status code at or above this value are errors.
     */
    private const ERROR_STATUS_THRESHOLD = 400;

    /**
     * The component response that gives its body to a status code without one of its own.
     */
    private const DEFAULT_RESPONSE = 'default';

    public function __invoke(Analysis $analysis): void
    {
        $templates = $this->componentResponses($analysis);

        if ([] === $templates) {
            return;
        }

        /** @var OA\Operation[] $operations */
        $operations = $analysis->getAnnotationsOfType(OA\Operation::class);

        foreach ($operations as $operation) {
            // a HEAD response never has a body
            if ($operation instanceof OA\Head || Undefined::isDefault($operation->responses)) {
                continue;
            }

            foreach ($operation->responses as $response) {
                if (!is_numeric($response->response) || (int) $response->response < self::ERROR_STATUS_THRESHOLD) {
                    continue;
                }

                if (!Undefined::isDefault($response->ref) || !Undefined::isDefault($response->content)) {
                    continue;
                }

                $template = $templates[(string) $response->response] ?? $templates[self::DEFAULT_RESPONSE] ?? null;

                if (null !== $template) {
                    $this->applyContent($response, $template, $analysis);
                }
            }
        }
    }

    /**
     * @return array<string, OA\Response> the component responses, indexed by name; the first one wins
     */
    private function componentResponses(Analysis $analysis): array
    {
        $components = $analysis->openapi?->components;

        if (!$components instanceof OA\Components || Undefined::isDefault($components->responses)) {
            return [];
        }

        $responses = [];
        foreach ($components->responses as $response) {
            $responses[(string) $response->response] ??= $response;
        }

        return $responses;
    }

    private function applyContent(OA\Response $response, OA\Response $template, Analysis $analysis): void
    {
        if (Undefined::isDefault($template->content)) {
            return;
        }

        $content = [];
        foreach ($template->content as $mediaType) {
            if (!$mediaType->schema instanceof OA\Schema || Undefined::isDefault($mediaType->schema->ref)) {
                continue;
            }

            $context = new Context(['nested' => $response, 'generated' => true], $response->_context);
            $content[] = new OA\MediaType([
                'mediaType' => $mediaType->mediaType,
                'schema' => new OA\Schema(['ref' => $mediaType->schema->ref, '_context' => $context]),
                '_context' => $context,
            ]);
        }

        if ([] === $content) {
            return;
        }

        $response->content = $content;

        foreach ($content as $mediaType) {
            $analysis->addAnnotation($mediaType, $mediaType->_context);
        }
    }
}
