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

namespace OpenSolid\OpenApiBundle\Routing\Loader;

use OpenSolid\OpenApiBundle\HttpKernel\Controller\ControllerOperation;
use Symfony\Bundle\FrameworkBundle\Routing\AttributeRouteControllerLoader;
use Symfony\Component\Routing\Route;

class OpenApiRouteControllerLoader extends AttributeRouteControllerLoader
{
    private string $routeAttributeClass;

    public function supports(mixed $resource, ?string $type = null): bool
    {
        return parent::supports($resource, $type) && $this->isOpenApiController($resource);
    }

    public function setRouteAttributeClass(string $class): void
    {
        $this->routeAttributeClass = $class;

        parent::setRouteAttributeClass($class);
    }

    protected function configureRoute(Route $route, \ReflectionClass $class, \ReflectionMethod $method, object $attr): void
    {
        parent::configureRoute($route, $class, $method, $attr);

        // One controller with several operations: when they do not agree on the pagination,
        // each route tells which one it is.
        $paginations = [];
        foreach ($method->getAttributes($this->routeAttributeClass, \ReflectionAttribute::IS_INSTANCEOF) as $attribute) {
            $paginations[] = self::isPaginated($attribute->newInstance());
        }

        if (\count(array_unique($paginations)) > 1) {
            $route->setDefault(ControllerOperation::PAGINATION_ATTRIBUTE, self::isPaginated($attr));
        }
    }

    private static function isPaginated(object $attribute): bool
    {
        return property_exists($attribute, 'pagination') && $attribute->pagination;
    }

    private function isOpenApiController(mixed $resource): bool
    {
        $reflection = new \ReflectionClass($resource);

        foreach ($reflection->getMethods(\ReflectionMethod::IS_PUBLIC) as $reflectionMethod) {
            if ($reflectionMethod->getAttributes($this->routeAttributeClass, \ReflectionAttribute::IS_INSTANCEOF)) {
                return true;
            }
        }

        return false;
    }
}
