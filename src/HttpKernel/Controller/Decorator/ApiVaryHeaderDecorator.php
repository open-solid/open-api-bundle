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

namespace OpenSolid\OpenApiBundle\HttpKernel\Controller\Decorator;

use OpenSolid\CallableInvoker\CallableMetadata;
use OpenSolid\CallableInvoker\Decorator\CallableClosure;
use Symfony\Component\HttpFoundation\Response;

/**
 * Adds the "Vary" header to the response.
 */
final readonly class ApiVaryHeaderDecorator extends AbstractApiDecorator
{
    /**
     * @param list<string> $headers
     */
    public function __construct(
        private array $headers,
    ) {
    }

    public function decorate(CallableClosure $callable, CallableMetadata $metadata): mixed
    {
        $response = $callable->call();

        if ([] !== $this->headers && $response instanceof Response) {
            $response->setVary($this->headers, false);
        }

        return $response;
    }
}
