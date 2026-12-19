<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\Functional\App\Resource;

use ApiPlatform\Metadata\Get;
use ApiPlatform\Metadata\Post;
use ApiPlatform\Metadata\QueryParameter;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\BrokenUriVariableProvider;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\DeclaredQueryProvider;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\QueryProcessor;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\QueryProvider;
use Pierotto\ApiPlatformUtils\Tests\Functional\App\Service\UndeclaredQueryProvider;

/**
 * Shows a client what the parsers read.
 */
#[Get(uriTemplate: '/query', provider: QueryProvider::class)]
#[Get(uriTemplate: '/broken-uri-variable', provider: BrokenUriVariableProvider::class)]
#[Get(uriTemplate: '/declared', provider: DeclaredQueryProvider::class, parameters: [
    'limit' => new QueryParameter(schema: ['type' => 'integer', 'default' => 10, 'maximum' => 50]),
    'status' => new QueryParameter(),
    'ids' => new QueryParameter(schema: ['type' => 'array', 'items' => ['type' => 'integer']]),
])]
#[Get(uriTemplate: '/undeclared', provider: UndeclaredQueryProvider::class, parameters: ['limit' => new QueryParameter()])]
#[Post(uriTemplate: '/query', status: 200, deserialize: false, processor: QueryProcessor::class)]
final class Probe
{
    /**
     * @param array<string, mixed> $values
     */
    public function __construct(
        public array $values = [],
    ) {
    }
}
