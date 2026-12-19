# Usage

Read input only through the helpers. Never write `$uriVariables['id']`, `$context['filters']['x'] ?? null`, `$context['request']`, `$context['uri_variables']`, `$request->query` or `RequestStack::getCurrentRequest()` in the API layer.

## Which helper

All factories are services, inject them by class from `Pierotto\ApiPlatformUtils\Parser`.

| You need | Use |
|---|---|
| a URI variable in a provider or processor | `UriVariableParserFactory::createFromUriVariables($uriVariables)` |
| a URI variable where there is only `$context` (a Doctrine extension) | `UriVariableParserFactory::createFromContext($context)` |
| the query in a provider or processor | `QueryParserFactory::createFromContext($context)` |
| the query in a controller, such as an export | `QueryParserFactory::createFromRequest($request)` |
| query parameters the operation declares under `parameters` | `QueryParserFactory::createFromOperation($operation)` |
| locale, cookies, client IP | `ContextRequestParserFactory::createFromContext($context)`, returns the `Request` |
| the URL id in a message | nothing: declare a public, non-readonly property with the name of the URI variable |

Pass the `QueryParser` on to a class that builds a filter object, not an array of raw values.

## Getters

Every getter has an `OrNull` variant.

| `QueryParser` | Accepts |
|---|---|
| `getId`, `getInt` | whole number; an id must be at least 1 |
| `getIds`, `getStrings`, `getEnums` | comma-separated list, duplicates removed |
| `getUuid`, `getUlid` | returns the `Uuid` or `Ulid` object |
| `getString` | any text, trimmed |
| `getFloat`, `getDecimal` | `5.25`; a decimal stays a string and keeps its precision |
| `getBool` | `1/0`, `true/false`, `on/off`, `yes/no` |
| `getDate` | `YYYY-MM-DD`, midnight in the default time zone |
| `getMonth` | `YYYY-MM`, returned as a string |
| `getEnum` | value of a backed enum |
| `getSort` | `order[name]=asc`, resolved against the columns you allow |

`UriVariableParser` has `getInt` (at least 1), `getString`, `getUuid` and `getUlid`. `getString` does not check the format of an id, so the repository can answer 404 for a malformed one.

## What happens

| Input | `getX()` | `getXOrNull()` |
|---|---|---|
| query parameter missing or empty | 400 | `null` |
| malformed value, an array instead of text, one bad item of a list | 400 | 400 |
| URI variable missing | 500, the operation is misconfigured | `null` |
| query parameter not declared (`createFromOperation`) | 500 | 500 |

- The 400 names the parameter only, needs no entry in `exception_to_status` and is English. Need a 404 or a translated 422 for a required parameter? Read it with `OrNull` and throw your own.
- `getSort` with an unknown column uses the default order. A malformed direction is a 400.
- With `createFromOperation` a list may also come as `ids[]=1&ids[]=2`, if the declared schema is an `array`. Whatever the schema forbids is a 422 from API Platform, before your code runs.

**Integer ids:** API Platform casts a URI variable linked to an `int` identifier itself, so `/books/5abc` arrives as `5` and no helper can tell. Add `requirements: ['id' => '\d+']` to the operation where it matters.

## Messages

- `UriVariablesDenormalizer` fills the public properties of the root object from the URL after the body, so the URL always wins. A property with `private(set)` is left alone, a readonly one throws.
- `UriVariableMessageProcessor` builds the message for a `DELETE` and for an operation with `deserialize: false`. It uses the `input` class when the operation has one, otherwise the resource class. The class must have no required constructor arguments. Such a message is not validated.
- **An action without input** (`POST /books/{id}/archive`) should have `deserialize: false`. Clients then send no body and no `Content-Type`, and no artificial `{}`.

## Options

All are off, because they change what the API accepts or returns. Check the clients first.

```yaml
# config/packages/api_platform_utils.yaml
api_platform_utils:
    strip_body_identity: true
    reject_scalar_body: true
    preserve_zero_fraction: true
    empty_body_as_object: true
```

| Option | Effect | Watch out |
|---|---|---|
| `strip_body_identity` | drops `id`, `@id` and `@type` from the body of a write handled by Messenger; nested objects keep theirs | a client that chooses the id of a new record can no longer do so; without the option a PATCH with another `id` in the body is a 400 |
| `reject_scalar_body` | 400 for a body that is not an object or an array; API Platform reads a string as an IRI and loads that resource | relations inside the body may still be IRIs |
| `preserve_zero_fraction` | JSON-LD writes `5.0` instead of `5`; `totalItems` stays an integer | strict clients and snapshot tests |
| `empty_body_as_object` | POST, PUT and PATCH with an empty body and no `Content-Type`, or a JSON one, are read as `{}`; required fields still give a 422 | see below |

**`empty_body_as_object` and CSRF:** a required `Content-Type` stops a foreign site from sending a simple cross-site request. Turn the option on only if the cookies that sign a user in are `SameSite=Lax` or `Strict`. The same holds for every operation with `deserialize: false`, with or without the option. A non-empty body without a `Content-Type` is still a 415.

## Other helpers

- `SerializationScope::isCollectionRequest($context)`: whether a normalizer runs for a listing.
- `UnscopedOperationException`: throw it from a query extension for an operation it does not know.

## PHPStan

```neon
includes:
    - vendor/pierotto/api-platform-utils/extension.neon

parameters:
    apiPlatformUtils:
        paths!:
            - '*/Infrastructure/Api/*'
        excludePaths:
            - '*/Infrastructure/Api/Legacy/*'
```

Leave `includes` out if you use `phpstan/extension-installer`. The rules apply to `paths` (default `*/Infrastructure/Api/*`) and to every provider and processor wherever it is. `paths` adds to the default, `paths!` replaces it. The variables are recognised by the names `$context` and `$uriVariables`.

## Migration

1. Cover the endpoints you touch with tests of their current behaviour.
2. Install the package and delete your own copies of these classes **in the same commit**. Two denormalizers or two decorators of the Messenger processor would both run.
3. Replace the raw reads. Optional parameters that used to be ignored when malformed now give a 400: check what the clients send, including old saved URLs.
4. Delete your own exception for invalid values and its `exception_to_status` entry.
5. Include the PHPStan extension and fix what it finds, without a baseline.
6. Decide on each option.
