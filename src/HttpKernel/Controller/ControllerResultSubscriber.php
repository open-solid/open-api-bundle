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

use OpenSolid\OpenApiBundle\Model\GetOrCreateResource;
use OpenSolid\OpenApiBundle\Model\PageResponse;
use OpenSolid\OpenApiBundle\Model\PaginatorInterface;
use OpenSolid\OpenApiBundle\Model\ResponseOptions;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ViewEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Serializer\SerializerInterface;

readonly class ControllerResultSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private SerializerInterface $serializer,
    ) {
    }

    public function onKernelView(ViewEvent $event): void
    {
        if (!$event->isMainRequest()) {
            return;
        }

        $result = $event->getControllerResult();

        if ($result instanceof Response) {
            return;
        }

        // Symfony 8.1+ exposes "controllerMetadata", older versions the deprecated "controllerArgumentsEvent"
        $controllerMetadata = property_exists($event, 'controllerMetadata') ? $event->controllerMetadata : $event->controllerArgumentsEvent;
        $controllerAttributes = $controllerMetadata?->getAttributes() ?? [];

        $options = $result instanceof ResponseOptions ? $result : null;
        $result = null === $options ? $result : $options->response;
        $statusCode = $options?->statusCode;

        if ($result instanceof GetOrCreateResource) {
            $statusCode ??= $result->created ? 201 : 200;
            $result = $result->resource;
        } elseif ($result instanceof PaginatorInterface) {
            $items = iterator_to_array($result, false);
            $result = ControllerOperation::isPaginated($controllerAttributes, $event->getRequest()) ? new PageResponse($items, $result->getTotalItems()) : $items;
        }

        if (null === $result) {
            $response = new Response(status: $statusCode ?? $this->guessStatusCode($controllerAttributes, 204));
        } elseif (null === $controllerMetadata) {
            return;
        } else {
            $request = $event->getRequest();
            $content = $this->serializer->serialize($result, $request->getPreferredFormat('json'));
            $contentType = $request->getAcceptableContentTypes()[0] ?? $request->headers->get('CONTENT_TYPE', 'application/json');

            $response = new Response($content, $statusCode ?? $this->guessStatusCode($controllerAttributes), ['Content-Type' => $contentType]);
        }

        $response->headers->add($options?->headers ?? []);

        foreach ($options?->cookies ?? [] as $cookie) {
            $response->headers->setCookie($cookie);
        }

        $event->setResponse($response);
    }

    /**
     * @param array<class-string, list<object>> $controllerAttributes
     */
    protected function guessStatusCode(array $controllerAttributes, ?int $default = null): int
    {
        return ControllerOperation::guessStatusCode($controllerAttributes, $default);
    }

    public static function getSubscribedEvents(): array
    {
        return [KernelEvents::VIEW => 'onKernelView'];
    }
}
