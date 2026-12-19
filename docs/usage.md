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
| the URL id in a message handled by Messenger | nothing: declare a public property with the name of the URI variable, see [Messages](#messages) |
| the URL id in a DTO with your own processor | `UriVariableParserFactory` in that processor; only messages are filled |

Pass the `QueryParser` on to a class that builds a filter object, not an array of raw values.

## Getters

Every getter except `getSort` has an `OrNull` variant. A nested key is read by its name: `getDateOrNull('date[after]')`.

| `QueryParser` | Accepts |
|---|---|
| `getId`, `getInt` | whole number; an id must be at least 1 |
| `getIds`, `getStrings`, `getEnums` | comma-separated list, duplicates removed |
| `getStringArray` | only an array (`urls[]=a&urls[]=a`), in the order it was sent, repeated items kept; a comma is part of the item. For text that may hold a comma, such as a URL, or when the number of items matters |
| `getUuid`, `getUlid` | returns the `Uuid` or `Ulid` object |
| `getString` | any text, trimmed; invalid UTF-8 and a null byte are malformed, here and in `getStrings` |
| `getFloat`, `getDecimal` | `5.25`; a decimal stays a string and keeps its precision |
| `getBool` | `1/0`, `true/false`, `on/off`, `yes/no` |
| `getDate` | `YYYY-MM-DD`, midnight in the default time zone |
| `getMonth` | `YYYY-MM`, returned as a string |
| `getEnum` | value of a backed enum |
| `getSort` | `order[name]=asc`, resolved against the columns you allow; sorts by **one** column, the first one in the URL that you allow |

`UriVariableParser` has `getInt`, `getString`, `getUuid` and `getUlid`. Its `getInt` is for an id: unlike the one of `QueryParser` it refuses 0 and negative numbers with a 400. `getString` does not check the format of an id, so the repository can answer 404 for a malformed one.

## What happens

| Input | `getX()` | `getXOrNull()` |
|---|---|---|
| query parameter missing or empty | 400 | `null` |
| malformed value, an array instead of text, one bad item of a list | 400 | 400 |
| URI variable missing | 500, the operation is misconfigured | `null` |
| query parameter not declared (`createFromOperation`) | 500 | 500 |

- The 400 names the parameter only, needs no entry in `exception_to_status` and is English. Need a 404 or a translated 422 for a required parameter? Read it with `OrNull` and throw your own.
- `getSort` with an unknown column or an empty direction uses the default order. A malformed direction is a 400.
- With `createFromOperation` a list may also come as `ids[]=1&ids[]=2`, if the declared schema is an `array`. API Platform turns the schema into a 422 before your code runs, but only its main keywords (`minimum`, `maximum`, `pattern`, `enum`, `minItems`, `maxItems`…) and not `items`. For an operation configured in YAML it validates nothing at all without `validate_yaml_parameters`.

**Integer ids:** API Platform casts a URI variable linked to an `int` identifier itself, before any helper sees it: `/books/5abc` arrives as `5` and `/books/abc` as `0`, so a `DELETE` could remove another record than the URL names. Turn on `strict_integer_ids` and such a URL is a 404.

## Messages

Only an operation with `messenger` is filled. Anything else, an entity or a DTO with its own processor, is left to API Platform.

- The property named after a URI variable is written after the body was read, so the URL always wins.
- It must be public and writable, with a default value. A readonly property, `private(set)` or an id taken by the constructor is a 500 on the first call, even when the body is right.
- It may be an `int`, `string`, `float`, `bool`, `Uuid`, `Ulid`, a backed enum or a union of these. A malformed value is a 400, any other type a 500.
- A `DELETE` and an operation with `deserialize: false` have no body, so their message is created from the URL alone: the `input` class if the operation has one, otherwise the resource class. Its constructor must not require anything, and the message is not validated. A resource that the operation loaded is passed on only when there is no `input` class.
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
    strict_integer_ids: true
    validate_yaml_parameters: true
```

| Option | Effect | Watch out |
|---|---|---|
| `strip_body_identity` | drops `id`, `@id` and `@type` from the body of a write handled by Messenger; nested objects keep theirs | a client that chooses the id of a new record can no longer do so; without the option a PATCH with another `id` in the body is a 400 |
| `reject_scalar_body` | 400 for a body that is not an object or an array; API Platform reads a string as an IRI and loads that resource | relations inside the body may still be IRIs |
| `preserve_zero_fraction` | JSON-LD writes `5.0` instead of `5`; `totalItems` stays an integer | needs the `jsonld` format; strict clients and snapshot tests |
| `empty_body_as_object` | POST and PATCH with an empty body and no `Content-Type`, or a JSON one, are read as `{}`; required fields still give a 422. A PUT is left out, because it replaces the whole record and `{}` would erase it | a POST whose fields are all optional goes through: give a POST that replaces stored data a required field. See below |
| `strict_integer_ids` | 404 for anything but digits in a URI variable linked to an `int` property, also in an IRI in the body | `0` still passes; a variable that links to no typed property is not covered, and neither is a plain Symfony controller. Where `/books/{id}` could swallow `/books/export`, the route still needs its own `requirements` |
| `validate_yaml_parameters` | the `schema` and `required` of a query parameter declared in YAML are validated, a violation is a 422; without a `schema` of its own the parameter takes the one of its filter, such as `asc` or `desc` of `SortFilter`. Only a filter that implements `JsonSchemaFilterInterface` has one, not for example `BackedEnumFilter` | API Platform ignores them today, so every declared `enum`, `pattern` or `maximum` starts to apply, and an empty `order[name]=` is refused too: check them against what the clients send. Declare each `order[name]` separately: a single `order` parameter with `OrderFilter` refuses even a valid `order[name]=asc`. If you register a second `ParameterValidationResourceMetadataCollectionFactory` yourself, remove it |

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

Leave `includes` out if you use `phpstan/extension-installer`. The rules apply to `paths` (default `*/Infrastructure/Api/*`) and to every provider and processor wherever it is. `paths` adds to the default, `paths!` replaces it. 
Writing to `$context` is allowed. The rules recognise the variables by the names `$context` and `$uriVariables`, so they do not see a copy under another name. They do not see `Request::getQueryString()`, `$request->attributes->get('_api_uri_variables')` or a first-class callable such as `$requestStack->getCurrentRequest(...)` either: do not use those.

## Migration

1. Cover the endpoints you touch with tests of their current behaviour.
2. Install the package and delete your own copies of these classes **in the same commit**. Two denormalizers or two decorators of the Messenger processor would both run.
3. Look for a DTO that takes the URL id without `messenger`, next to its own processor. Read the id in the processor instead, otherwise it stays empty in silence.
4. Replace the raw reads. Optional parameters that used to be ignored when malformed now give a 400: check what the clients send, including old saved URLs.
5. Delete your own exception for invalid values and its `exception_to_status` entry.
6. Include the PHPStan extension and fix what it finds, without a baseline.
7. Decide on each option.
