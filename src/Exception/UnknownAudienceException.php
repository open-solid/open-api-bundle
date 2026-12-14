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

namespace OpenSolid\OpenApiBundle\Exception;

class UnknownAudienceException extends \InvalidArgumentException
{
    /**
     * @param list<string> $availableAudiences
     */
    public function __construct(
        public readonly string $audience,
        public readonly array $availableAudiences,
    ) {
        parent::__construct(\sprintf(
            'Unknown OpenAPI audience "%s". Declared audiences are: %s.',
            $audience,
            [] === $availableAudiences ? '(none)' : '"'.implode('", "', $availableAudiences).'"',
        ));
    }
}
