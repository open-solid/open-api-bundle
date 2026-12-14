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

namespace OpenSolid\OpenApiBundle;

use OpenSolid\OpenApiBundle\Exception\UnknownAudienceException;
use Psr\Container\ContainerInterface;

/**
 * Holds one generator per audience. Each audience builds its own standalone OpenAPI document.
 */
readonly class Generators
{
    /**
     * @param ContainerInterface $generators service locator of Generator, indexed by audience
     * @param list<string>       $audiences  the declared audiences, in declaration order
     */
    public function __construct(
        private ContainerInterface $generators,
        private string $defaultAudience,
        private array $audiences,
    ) {
    }

    /**
     * @param string|null $audience null for the default audience
     *
     * @throws UnknownAudienceException when the audience is not declared
     */
    public function get(?string $audience = null): Generator
    {
        $audience ??= $this->defaultAudience;

        if (!$this->generators->has($audience)) {
            throw new UnknownAudienceException($audience, $this->audiences);
        }

        return $this->generators->get($audience);
    }

    public function has(string $audience): bool
    {
        return $this->generators->has($audience);
    }

    public function getDefaultAudience(): string
    {
        return $this->defaultAudience;
    }

    /**
     * @return list<string>
     */
    public function getAudiences(): array
    {
        return $this->audiences;
    }
}
