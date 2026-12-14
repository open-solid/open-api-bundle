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
use OpenSolid\OpenApiBundle\HttpKernel\Controller\ControllerOperation;
use OpenSolid\OpenApiBundle\Model\PageResponse;
use OpenSolid\OpenApiBundle\Model\PaginatorInterface;
use OpenSolid\OpenApiBundle\Model\ResponseOptions;
use Symfony\Component\TypeInfo\Type;
use Symfony\Component\TypeInfo\Type\CollectionType;

/**
 * Sends a PaginatorInterface result as a page, or as a list for an operation without pagination.
 */
final readonly class ApiPaginationDecorator extends AbstractApiDecorator
{
    public function decorate(CallableClosure $callable, CallableMetadata $metadata): mixed
    {
        $result = $callable->call();
        $options = $result instanceof ResponseOptions ? $result : null;
        $paginator = null === $options ? $result : $options->response;

        if (!$paginator instanceof PaginatorInterface) {
            return $result;
        }

        // "@return PaginatorInterface<ProductView>" gives the type of the items
        $returnType = $metadata->getAttribute('return_type');
        $itemType = $returnType instanceof CollectionType ? $returnType->getCollectionValueType() : Type::mixed();

        if (!ControllerOperation::isPaginated($this->controllerAttributes($metadata), $metadata->context['event']->getRequest())) {
            // an "iterable" type, not a "list" type: the JSON streamer must read the generator
            return $this->withOptions($options, $this->items($paginator), Type::iterable($itemType, Type::int()));
        }

        return $this->withOptions(
            $options,
            new PageResponse($this->items($paginator), $paginator->getTotalItems()),
            Type::generic(Type::object(PageResponse::class), $itemType),
        );
    }

    /**
     * The items are sent as a JSON array, so their keys are dropped. They are not loaded in memory.
     */
    private function items(PaginatorInterface $paginator): \Generator
    {
        foreach ($paginator as $item) {
            yield $item;
        }
    }
}
