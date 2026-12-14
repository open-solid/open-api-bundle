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

namespace OpenSolid\OpenApiBundle\OpenApi\Analyser\Guesser\Operation;

use OpenApi\Annotations\AbstractAnnotation;
use OpenApi\Annotations as OAA;
use OpenApi\Annotations\Operation;
use OpenApi\Attributes as OA;
use OpenApi\Context;
use OpenApi\Undefined;
use OpenSolid\OpenApiBundle\Model\GetOrCreateResource;
use OpenSolid\OpenApiBundle\Model\PaginatorInterface;
use OpenSolid\OpenApiBundle\Model\ResponseOptions;
use OpenSolid\OpenApiBundle\OpenApi\Analyser\Guesser\AnalyserGuesserInterface;
use OpenSolid\OpenApiBundle\OpenApi\Analyser\Guesser\CollectionItemsTypeGuesser;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\RateLimit;

/**
 * Guesses the operation responses from the controller signature.
 *
 * The success response is inferred from the return type. A PaginatorInterface result of a
 * paginated operation is a page of items, and a GetOrCreateResource result has two success
 * responses: 200 and 201. When the operation declares no
 * responses, the common error responses are added too. When it declares some, the inferred
 * success response is merged into them: a declared status code is never replaced, but it
 * receives the inferred body when it declares none.
 *
 * A secured operation also documents the 401 and 403 responses, and a rate limited operation
 * the 429 response.
 */
class OperationResponseGuesser implements AnalyserGuesserInterface
{
    public function guess(\Reflector $reflector, AbstractAnnotation $annotation, Context $context): void
    {
        if (!$reflector instanceof \ReflectionMethod || !$annotation instanceof Operation) {
            return;
        }

        $declared = !Undefined::isDefault($annotation->responses);
        $candidates = $this->createSuccessResponses($reflector, $annotation, $context);

        if (!$declared) {
            $returnType = $reflector->getReturnType();
            $returnsCollection = $returnType instanceof \ReflectionNamedType && ('array' === $returnType->getName() || is_a($returnType->getName(), PaginatorInterface::class, true));
            $isResourceAware = !$returnsCollection && ($annotation instanceof OA\Get || $annotation instanceof OA\Head || $annotation instanceof OA\Put || $annotation instanceof OA\Patch || $annotation instanceof OA\Delete);
            $isMutable = $annotation instanceof OA\Post || $annotation instanceof OA\Put || $annotation instanceof OA\Patch;

            $candidates[] = $this->createRefResponse(400, $annotation, $context);
            if ($isResourceAware) {
                $candidates[] = $this->createRefResponse(404, $annotation, $context);
            }
            if ($isMutable) {
                $candidates[] = $this->createRefResponse(422, $annotation, $context);
            }
        }

        if (!Undefined::isDefault($annotation->security) && [] !== $annotation->security) {
            $candidates[] = $this->createRefResponse(401, $annotation, $context);
            $candidates[] = $this->createRefResponse(403, $annotation, $context);
        }

        if ($this->isRateLimited($reflector, $annotation)) {
            $candidates[] = $this->createRefResponse(429, $annotation, $context);
        }

        $annotation->responses = $this->merge($declared ? $annotation->responses : [], $candidates);
    }

    /**
     * @return list<OA\Response>
     */
    private function createSuccessResponses(\ReflectionMethod $reflector, Operation $operation, Context $context): array
    {
        $returnType = $reflector->getReturnType();

        // the resource was there (200) or it was created (201)
        if ($returnType instanceof \ReflectionNamedType && GetOrCreateResource::class === $returnType->getName()) {
            $type = CollectionItemsTypeGuesser::guessTypeArgument($reflector);
            $responses = [];

            foreach ([200 => 'Successful', 201 => 'Created'] as $statusCode => $description) {
                $responses[] = $response = $this->createResponse($statusCode, $description, $operation, $context);

                if (null !== $type) {
                    $this->addContent($response, new OA\JsonContent(type: $type), $context);
                }
            }

            return $responses;
        }

        return [$this->createSuccessResponse($reflector, $operation, $context)];
    }

    private function createSuccessResponse(\ReflectionMethod $reflector, Operation $operation, Context $context): OA\Response
    {
        $returnType = $reflector->getReturnType();
        $isVoid = !$returnType instanceof \ReflectionNamedType || ($returnType->isBuiltin() && 'array' !== $returnType->getName());
        // the body of a Response or of a ResponseOptions result is not known
        $isResponse = !$isVoid && (is_a($returnType->getName(), Response::class, true) || ResponseOptions::class === $returnType->getName());

        $statusCode = property_exists($operation, 'statusCode') && null !== $operation->statusCode
            ? $operation->statusCode
            : ($isVoid ? 204 : ($this->declaredSuccessStatusCode($operation) ?? ($operation instanceof OA\Post ? 201 : 200)));

        $response = $this->createResponse($statusCode, 'Successful', $operation, $context);

        if ($isVoid || $isResponse || $operation instanceof OA\Head || 204 === $statusCode) {
            return $response;
        }

        $isPaginator = is_a($returnType->getName(), PaginatorInterface::class, true);

        if ('array' !== $returnType->getName() && !$isPaginator) {
            $this->addContent($response, new OA\JsonContent(type: $returnType->getName()), $context);

            return $response;
        }

        $itemsType = (property_exists($operation, 'itemsType') ? $operation->itemsType : null) ?? CollectionItemsTypeGuesser::guess($reflector);
        $items = null === $itemsType ? null : new OA\Items(type: $itemsType);

        if ($isPaginator && property_exists($operation, 'pagination') && $operation->pagination) {
            // the body of a PageResponse
            $jsonContent = new OA\JsonContent(
                required: ['items', 'totalItems'],
                properties: $properties = [
                    new OA\Property(property: 'items', description: 'The items of the page', type: 'array', items: $items),
                    new OA\Property(property: 'totalItems', description: 'The number of items in the whole collection', type: 'integer'),
                ],
                type: 'object',
            );

            // a property with a top level context is merged into the schema of the controller class
            foreach ($properties as $property) {
                $property->_context = new Context(['nested' => $jsonContent], $context);
            }
        } else {
            $jsonContent = new OA\JsonContent(type: 'array', items: $items);
        }

        $this->addContent($response, $jsonContent, $context);

        return $response;
    }

    private function createResponse(int $statusCode, string $description, Operation $operation, Context $context): OA\Response
    {
        $response = new OA\Response(response: $statusCode, description: $description);
        $response->_context = new Context(['nested' => $operation], $context);

        return $response;
    }

    private function addContent(OA\Response $response, OA\JsonContent $jsonContent, Context $context): void
    {
        $jsonContent->_context = new Context(['nested' => $response], $context);
        $response->merge([$jsonContent]);
    }

    /**
     * The first declared 2xx status code. ControllerResultSubscriber sends this one at runtime.
     */
    private function declaredSuccessStatusCode(Operation $operation): ?int
    {
        if (Undefined::isDefault($operation->responses)) {
            return null;
        }

        foreach ($operation->responses as $response) {
            if (is_numeric($response->response) && $response->response >= 200 && $response->response < 300) {
                return (int) $response->response;
            }
        }

        return null;
    }

    /**
     * Whether a #[RateLimit] attribute of the controller applies to the HTTP method of the operation.
     */
    private function isRateLimited(\ReflectionMethod $reflector, Operation $operation): bool
    {
        if (!class_exists(RateLimit::class)) {
            return false;
        }

        $method = strtoupper((string) $operation->method);
        $attributes = [...$reflector->getAttributes(RateLimit::class), ...$reflector->getDeclaringClass()->getAttributes(RateLimit::class)];

        foreach ($attributes as $attribute) {
            $methods = $attribute->newInstance()->methods;

            if ([] === $methods || \in_array($method, $methods, true)) {
                return true;
            }
        }

        return false;
    }

    private function createRefResponse(int $statusCode, Operation $operation, Context $context): OA\Response
    {
        $response = new OA\Response(ref: '#/components/responses/'.$statusCode, response: $statusCode);
        $response->_context = new Context(['nested' => $operation], $context);

        return $response;
    }

    /**
     * @param array<OAA\Response> $responses
     * @param array<OAA\Response> $candidates
     *
     * @return array<OAA\Response>
     */
    private function merge(array $responses, array $candidates): array
    {
        foreach ($candidates as $candidate) {
            foreach ($responses as $response) {
                if ((string) $response->response !== (string) $candidate->response) {
                    continue;
                }

                if (!$this->hasContent($response) && $this->hasContent($candidate)) {
                    foreach ($candidate->_unmerged as $content) {
                        $content->_context->nested = $response;
                    }
                    $response->merge($candidate->_unmerged);
                }

                continue 2;
            }

            $responses[] = $candidate;
        }

        usort($responses, static fn (OAA\Response $a, OAA\Response $b): int => (is_numeric($a->response) ? (int) $a->response : \PHP_INT_MAX) <=> (is_numeric($b->response) ? (int) $b->response : \PHP_INT_MAX));

        return $responses;
    }

    private function hasContent(OAA\Response $response): bool
    {
        if (!Undefined::isDefault($response->ref) || (!Undefined::isDefault($response->content) && [] !== $response->content)) {
            return true;
        }

        foreach ($response->_unmerged as $annotation) {
            if ($annotation instanceof OAA\MediaType || $annotation instanceof OAA\JsonContent || $annotation instanceof OAA\XmlContent) {
                return true;
            }
        }

        return false;
    }
}
