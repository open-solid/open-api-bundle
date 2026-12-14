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

namespace OpenSolid\OpenApiBundle\Model;

use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\TypeInfo\Type;

/**
 * A controller result with the options of its response.
 *
 * Return it from a controller to set the status code, the headers or the cookies of the
 * response, and let the bundle serialize the result.
 */
final readonly class ResponseOptions
{
    /**
     * @param mixed                      $response   the controller result, null for an empty response
     * @param Type|null                  $type       the type of the result, for the JSON streamer; guessed when null
     * @param int|null                   $statusCode the status code; the one of the operation when null
     * @param array<string, string>|null $headers
     * @param list<Cookie>|null          $cookies
     */
    public function __construct(
        public mixed $response = null,
        public ?Type $type = null,
        public ?int $statusCode = null,
        public ?array $headers = null,
        public ?array $cookies = null,
    ) {
    }
}
