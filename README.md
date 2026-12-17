# OpenApiBundle

Provides a tight integration of the famous [`zircote/swagger-php`](https://github.com/zircote/swagger-php) library into the Symfony full-stack framework for generating 
OpenAPI spec and building Restful APIs quickly.

This bundle is especially created for API-First development.

## Installation

```bash
composer require open-solid/open-api-bundle
```

Import the bundle's routes in `config/routes.yaml` to show the Swagger API documentation:
```yaml
openapi:
    resource: '@OpenApiBundle/config/routes.php'
```

## Basic Sample

Define your OpenAPI spec and endpoint at the same time:

```php
<?php

namespace Api\Catalog\Controller\Post;

use Api\Catalog\Model\Product;
use OpenSolid\OpenApiBundle\Attribute\Payload;
use OpenSolid\OpenApiBundle\Routing\Attribute\Post;

class PostProductAction
{
    #[Post('/products')]
    public function __invoke(#[Payload] PostProductPayload $payload): Product
    {
        return new Product($payload->name, $payload->price);
    }
}
```

## Main Features

- [x] Generate OpenAPI spec from PHP attributes (based on `zircote/swagger-php` v6)
  - Automatic `Operation`, `Schema` and `Property` guessing from PHP classes and methods
- [x] Expose Swagger UI to explore the OpenAPI spec and test API endpoints
- [x] Export OpenAPI spec in JSON or YAML format (via HTTP and console command)
- [x] Import OpenAPI spec in JSON or YAML format (via config file)
- [x] Define Symfony routes and OpenAPI Paths using the same attributes:
  - `#[Get]`, `#[Post]`, `#[Put]`, `#[Patch]`, `#[Delete]`, `#[Head]`, `#[Options]`
  - One controller class can declare many of them
- [x] Conditional OpenAPI Path/Route definition:
  - Example: `#[Get('/me', when: 'service("toggle_me").isEnabled()')]`
- [x] Native Symfony mapping attributes:
  - `#[MapRequestPayload]` (including `type: Item::class` for arrays) becomes the request body
  - `#[MapQueryString]` (including `key: 'filter'`) and `#[MapQueryParameter]` become query parameters
- [x] Symfony attributes abbreviations:
  - `#[Payload]` instead of `#[MapRequestPayload]`
  - `#[Query]` instead of `#[MapQueryString]`
- [x] OpenAPI attributes abbreviations:
  - `#[Path]` instead of `#[PathParameter]`
  - `#[Param]` instead of `#[QueryParameter]`
- [x] Query and path parameter inference from PHP reflection:
  - `type`, `format`, `items`, `enum`, `default`, `required` and the array `style`
  - `description` from the property or method docblock
- [x] Schema inference from PHP reflection:
  - `required` from nullability, default values and the `NotNull` / `NotBlank` constraints
  - `type` and `enum` from backed and pure PHP enums
  - `default` from promoted constructor parameters
- [x] Symfony Validator constraints describe the spec:
  - `Length`, `Count`, `Range`, comparisons, `Regex`, `Choice`, `All`, formats (`Uuid`, `Email`, `Url`, ...) and more
- [x] OpenAPI attributes define Symfony Validator constraints:
  - Example: `#[Property(minLength: 3, maxLength: 255)]`
- [x] Response inference from the controller return type:
  - Item types of arrays from `@return list<View>` (or the `itemsType` option)
  - Declared `responses` are merged with the inferred success response
  - `401` and `403` responses for operations with `security`
  - A declared error response without a body gets a default one: the validation error with its
    `violations` for `422`, the RFC 7807 problem details for a status code without a component response
  - Custom success status code with `statusCode: 202`, for the spec and the response
  - `429` response for operations with the `#[RateLimit]` attribute of Symfony
  - Custom schema for a path parameter typed with a class, with a path parameter schema resolver
- [x] Automatic controller response serialization (JSON format by default)
- [x] Pagination with `#[GetCollection]`: a paginator result becomes a page with `items` and `totalItems`
- [x] Get-or-create operations: a `GetOrCreateResource` result sends `200` or `201`
- [x] Custom status code, headers and cookies with a `ResponseOptions` result
- [x] One OpenAPI document for each audience (for example `store` and `partner`)
- [x] Optional controller decorators that stream the JSON responses (based on `open-solid/callable-invoker`
  and `symfony/json-streamer`)
- [ ] Generate new endpoints from API spec (WIP) (based on `open-solid/open-api-assistant-bundle`)

## Pagination

Return a `PaginatorInterface` from a `#[GetCollection]` operation. Add the `PaginationParams` trait
to the query class for the `page` and `itemsPerPage` query parameters:

```php
use OpenSolid\OpenApiBundle\Model\PaginationParams;
use OpenSolid\OpenApiBundle\Model\PaginatorInterface;
use OpenSolid\OpenApiBundle\Routing\Attribute\GetCollection;
use Symfony\Component\HttpKernel\Attribute\MapQueryString;

class FindProductsQuery
{
    use PaginationParams;
}

class FindProductsAction
{
    /**
     * @return PaginatorInterface<ProductView>
     */
    #[GetCollection('/products')]
    public function __invoke(#[MapQueryString] ?FindProductsQuery $query = null): PaginatorInterface
    {
        // ...
    }
}
```

The response is a page, and the spec describes it:

```json
{"items": [{"name": "Chair"}, {"name": "Desk"}], "totalItems": 42}
```

The `PaginationParams` trait also validates the two parameters: `page` is 1 or more, and
`itemsPerPage` is from 1 to 100.

`PaginatorInterface` is a `Traversable` with one more method, `getTotalItems()`. Implement it for
your storage. The `@return` docblock gives the type of the items. With `pagination: false`, or with
another route attribute such as `#[Get]`, the response is the list of items only.

## Get or Create

Return a `GetOrCreateResource` when the operation returns a resource it found, or the resource it
created. The response status code is `200` or `201`, and the spec has the two responses:

```php
use OpenSolid\OpenApiBundle\Model\GetOrCreateResource;

/**
 * @return GetOrCreateResource<ProductView>
 */
#[Put('/products/{id}')]
public function __invoke(#[Path] string $id, #[Payload] ProductPayload $payload): GetOrCreateResource
{
    // return GetOrCreateResource::existing($view) or GetOrCreateResource::created($view)
}
```

## Response Options

Return a `ResponseOptions` to set the status code, the headers or the cookies of the response. The
bundle serializes the result as usual:

```php
use OpenSolid\OpenApiBundle\Model\ResponseOptions;

#[Post('/products/import', statusCode: 202)]
public function __invoke(): ResponseOptions
{
    return new ResponseOptions($view, statusCode: 202, headers: ['X-Import' => 'queued']);
}
```

The spec cannot know the body of a `ResponseOptions` result. Declare it with `responses`.

## Rate Limits

An operation with the `#[RateLimit]` attribute of Symfony (8.1 or higher) gets a `429` response in
the spec, with the `Retry-After` header. The attribute can be on the controller class or on the
method, and its `methods` option is respected. A declared `429` response is not replaced.

## Path Parameter Schema Resolvers

A path parameter typed with a class, such as a value object, needs a schema. Implement
`PathParameterSchemaResolverInterface` to describe it. The service is tagged automatically:

```php
use OpenApi\Attributes\PathParameter;
use OpenSolid\OpenApiBundle\OpenApi\Resolver\PathParameterSchemaResolverInterface;

final class ProductIdSchemaResolver implements PathParameterSchemaResolverInterface
{
    public function resolve(\ReflectionParameter $reflector, PathParameter $parameter): bool
    {
        $type = $reflector->getType();

        if (!$type instanceof \ReflectionNamedType || ProductId::class !== $type->getName()) {
            return false; // the next resolver tries
        }

        $parameter->description = 'The product identifier';
        $parameter->schema->type = 'string';
        $parameter->schema->format = 'uuid';

        return true; // the chain stops
    }
}
```

The resolver describes the parameter in the spec only. To get the value object in the controller,
add a value resolver of Symfony.

## Audiences

One application can build one standalone OpenAPI document for each audience:

```yaml
# config/packages/openapi.yaml
openapi:
    default_audience: store # default: the first audience
    audiences:
        store:
            paths:
                - '%kernel.project_dir%/src/Api/Store'
                - '%kernel.project_dir%/config/openapi/store.yaml'
        partner:
            paths:
                - '%kernel.project_dir%/src/Api/Partner'
                - '%kernel.project_dir%/config/openapi/partner.yaml'
```

- An audience scans only its own `paths`: directories and OpenAPI files. It gets nothing from
  another audience, so repeat the shared paths. The `default_path` option is not used.
- The root `paths` option cannot be set together with `audiences`.
- An audience name starts with a letter. Then it has letters, digits, `-` and `_` only.
- Without `audiences`, the bundle builds a single document, as before. Its audience name is `default`.

| Route | Path | Document |
|-------|------|----------|
| `openapi`, `openapi_json`, `openapi_yaml`, `openapi_json_schema` | `/`, `/openapi.json`, `/openapi.yaml`, `/schema/{name}` | The default audience |
| `openapi_audience` | `/openapi/{audience}` | Swagger UI of an audience |
| `openapi_audience_json`, `openapi_audience_yaml` | `/openapi/{audience}.json`, `/openapi/{audience}.yaml` | The spec of an audience |
| `openapi_audience_json_schema` | `/openapi/{audience}/schema/{name}` | One JSON schema of an audience |

An unknown audience returns `404`.

The bundle routes give the documents of all the audiences, and the Swagger UI shows a link to each
audience. The bundle does not hide an audience. To keep a document private, protect its paths, for
example `/openapi/internal`, with the `access_control` option of the security configuration.

```bash
php bin/console openapi:export                                      # the default audience
php bin/console openapi:export --audience=partner -o partner.yaml   # one audience
php bin/console openapi:export --all -o openapi.yaml                # openapi.yaml and openapi.partner.yaml
```

The `Generators` service holds one `Generator` for each audience. To autowire the generator of one
audience, name the argument after it: `Generator $partnerGenerator`. A `Generator` argument with
another name gets the default audience.

## Swagger UI

Swagger UI sends `Accept: */*` for a "Try it out" request when the selected media type of the
response is `application/json`. The API then does not know that the client wants JSON. Thus, the
page of the bundle replaces this header:

```yaml
# config/packages/openapi.yaml
openapi:
    swagger_ui:
        default_accept: 'application/json' # default
```

- The option applies only when a "Try it out" request asks for any media type (`*/*`). Another
  media type that the user selects in the page does not change.
- The page cannot tell a `*/*` media type that the response declares from the `*/*` that Swagger UI
  sends by default. The option replaces the two.
- The requests for the OpenAPI document and for OAuth 2.0 do not change.
- Use `null` to keep the header of Swagger UI.
- A custom template gets the value in the `$default_accept` variable. If you replace the definition
  of the `OpenApiController` service, give `'%openapi.swagger_ui.default_accept%'` as its
  `$defaultAccept` argument. If you do not, the controller uses `application/json`.

## Controller Decorators

By default, a kernel listener serializes the controller results with the Symfony Serializer. As an
option, the controller decorators can do this work. They stream the JSON response with the Symfony
JSON streamer, so a large collection is not held in memory:

```bash
composer require open-solid/callable-invoker symfony/json-streamer
```

```yaml
# config/packages/openapi.yaml
openapi:
    decorators: true # default: false
    cache_headers:
        vary: ['Content-Type', 'Authorization', 'Origin'] # default
```

Register `OpenSolid\CallableInvoker\CallableInvokerBundle` in `config/bundles.php`. The package
`open-solid/callable-invoker` requires PHP 8.4 or higher.

The decorators run for the controllers with a route attribute of this bundle, when the request wants
JSON. Any other request stays with the kernel listener. A higher priority is nearer to the controller:

| Priority | Decorator | Purpose |
|----------|-----------|---------|
| 100 | `ApiEarlyResponseDecorator` | Ends the chain for a `Response` or `void` result. Resolves the return type |
| 0 | `ApiGetOrCreateResourceDecorator` | Unwraps a `GetOrCreateResource` result |
| 0 | `ApiPaginationDecorator` | Makes the page of a `PaginatorInterface` result |
| -100 | `ApiResponseDecorator` | Streams the result as JSON |
| -200 | `ApiVaryHeaderDecorator` | Adds the `Vary` header |

Add your own step with a `callable_invoker.decorator` service in the `kernel.controller` group.

The JSON streamer does not use the Symfony Serializer. Serializer normalizers and groups, also the
`groups` option of `#[Property]`, have no effect on a streamed response. Add `#[JsonStreamable]` to
the response classes to prepare their stream writers during cache warm-up.

The JSON streamer writes the properties of the types it knows, not those of the values:

- For the result of the controller, the type is the class of the result when the return type is an
  interface or a parent class.
- For a value inside the result, such as an item of a collection or a property, the type is the
  declared one. Declare the class that you return, for example `@return PaginatorInterface<ProductView>`.
- Without the type of the items, each item goes through `json_encode()`.
- A `Traversable` result without a collection type, such as a generator in a `ResponseOptions`, is
  sent as a JSON array. To change this, set the `type` argument of `ResponseOptions`.

## Upgrade notes for audiences

- `OpenApiController` and `ExportOpenApiCommand` now get the `Generators` service in their
  constructor, not a `Generator`.
- The `openapi.generator` service and the `Generator` autowiring alias stay. They point to the
  default audience.

## Upgrade to swagger-php v6

- The bundle requires `zircote/swagger-php` ^6.12 and `symfony/type-info`.
- Docblock annotations (`@OA\...`) are not read anymore. Use PHP attributes.
- Custom processors implement `OpenSolid\OpenApiBundle\OpenApi\Processor\ProcessorInterface`.
  They are tagged `openapi.processor` automatically. The `OpenApi\Processors\ProcessorInterface`
  of swagger-php does not exist anymore.
- The `format` and `enum` options of `#[Path]` now go into the parameter `schema`.
- Object schemas now declare their `required` properties.
- Query parameters now declare their `schema`, with the `default` value instead of an `example`.
- An empty array result now returns `200` with `[]`, not `204`.

## License

This software is published under the [MIT License](LICENSE)
