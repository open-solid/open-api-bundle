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

namespace OpenSolid\OpenApiBundle\HttpKernel\Controller;

use OpenApi\Annotations\Operation;
use OpenApi\Attributes as OA;
use OpenApi\Undefined;
use Symfony\Component\HttpFoundation\Request;

/**
 * Reads the response options from the OpenAPI operation attributes of a controller.
 */
final class ControllerOperation
{
    /**
     * @param array<class-string, list<object>> $controllerAttributes
     */
    public static function isApi(array $controllerAttributes): bool
    {
        foreach (self::operations($controllerAttributes) as $operation) {
            return true;
        }

        return false;
    }

    /**
     * Guesses the status code of a successful response.
     *
     * @param array<class-string, list<object>> $controllerAttributes
     * @param int|null                          $default              the status code when the operation does not set one
     */
    public static function guessStatusCode(array $controllerAttributes, ?int $default = null): int
    {
        foreach (self::operations($controllerAttributes) as $operation) {
            if (property_exists($operation, 'statusCode') && null !== $operation->statusCode) {
                return $operation->statusCode;
            }

            if (null !== $default) {
                return $default;
            }

            if (!Undefined::isDefault($operation->responses)) {
                foreach ($operation->responses as $response) {
                    if (is_numeric($response->response) && $response->response >= 200 && $response->response < 300) {
                        return (int) $response->response;
                    }
                }
            }

            if ($operation instanceof OA\Post) {
                return 201;
            }
        }

        return $default ?? 200;
    }

    /**
     * The route default that gives the pagination of the operation, when one controller has
     * operations with different values.
     */
    public const PAGINATION_ATTRIBUTE = '_openapi_pagination';

    /**
     * Whether a paginator result is sent as a page: the items and the total number of items.
     *
     * @param array<class-string, list<object>> $controllerAttributes
     */
    public static function isPaginated(array $controllerAttributes, ?Request $request = null): bool
    {
        if (null !== $pagination = $request?->attributes->get(self::PAGINATION_ATTRIBUTE)) {
            return (bool) $pagination;
        }

        foreach (self::operations($controllerAttributes) as $operation) {
            if (property_exists($operation, 'pagination') && $operation->pagination) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param array<class-string, list<object>> $controllerAttributes
     *
     * @return iterable<Operation>
     */
    private static function operations(array $controllerAttributes): iterable
    {
        foreach ($controllerAttributes as $attributes) {
            foreach ($attributes as $attribute) {
                if ($attribute instanceof Operation) {
                    yield $attribute;
                }
            }
        }
    }
}
