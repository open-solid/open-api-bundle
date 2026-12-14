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

namespace OpenSolid\OpenApiBundle\OpenApi\Analyser;

use OpenApi\Analysers\AnalyserInterface;
use OpenApi\Analysis;
use OpenApi\Annotations as OA;
use OpenApi\Annotations\OpenApi;
use OpenApi\Context;
use OpenApi\Generator;
use OpenApi\Serializer;
use OpenApi\Undefined;

readonly class SerializedAnalyser implements AnalyserInterface
{
    public function __construct(private Serializer $serializer = new Serializer())
    {
    }

    public function setGenerator(Generator $generator): static
    {
        // no-op
        return $this;
    }

    /**
     * @throws \Exception
     */
    public function fromFile(string $filename, Context $context): Analysis
    {
        $format = pathinfo($filename, PATHINFO_EXTENSION);

        if (!in_array($format, ['json', 'yaml'], true)) {
            throw new \InvalidArgumentException('Only JSON or YAML files are supported.');
        }

        /** @var OpenApi $openapi */
        $openapi = $this->serializer->deserializeFile($filename, $format);

        if (!Undefined::isDefault($openapi->paths)) {
            throw new \InvalidArgumentException('Only OpenAPI files with no paths are supported.');
        }

        // Only the direct children of the document and of its components are top level
        // annotations. The serializer gives the same context to all of them, so the nested
        // ones get a nested context here, or they are merged into the components too.
        $annotations = [];
        foreach ($this->childrenOf($openapi) as $annotation) {
            foreach ($annotation instanceof OA\Components ? $this->childrenOf($annotation) : [$annotation] as $child) {
                $this->markChildrenAsNested($child);
                $annotations[] = $child;
            }
        }

        if (OpenApi::DEFAULT_VERSION !== $openapi->openapi) {
            $annotations[] = new OpenApi([
                'openapi' => $openapi->openapi,
                '_context' => $openapi->_context,
            ]);
        }

        return new Analysis($annotations, $context);
    }

    /**
     * @return list<OA\AbstractAnnotation>
     */
    private function childrenOf(OA\AbstractAnnotation $annotation): array
    {
        $children = [];
        foreach (get_object_vars($annotation) as $property => $value) {
            if (\in_array($property, $annotation::$_blacklist, true)) {
                continue;
            }

            foreach (\is_array($value) ? $value : [$value] as $item) {
                if ($item instanceof OA\AbstractAnnotation) {
                    $children[] = $item;
                }
            }
        }

        return $children;
    }

    private function markChildrenAsNested(OA\AbstractAnnotation $parent): void
    {
        foreach ($this->childrenOf($parent) as $child) {
            $child->_context = new Context(['nested' => $parent], $child->_context);
            $this->markChildrenAsNested($child);
        }
    }
}
