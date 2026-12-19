<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar\String_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * @implements Rule<ArrayDimFetch>
 */
final readonly class NoRawContextAccessRule implements Rule
{
    private const array HELPERS = [
        'filters' => 'QueryParserFactory',
        'request' => 'ContextRequestParserFactory',
        'uri_variables' => 'UriVariableParserFactory',
    ];

    public function __construct(
        private ApiLayer $apiLayer,
    ) {
    }

    public function getNodeType(): string
    {
        return ArrayDimFetch::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->var instanceof Variable || !\is_string($node->var->name)) {
            return [];
        }

        $read = match ($node->var->name) {
            'uriVariables' => ['$uriVariables[...]', self::HELPERS['uri_variables']],
            'context' => $node->dim instanceof String_ && isset(self::HELPERS[$node->dim->value])
                ? [\sprintf('$context[\'%s\']', $node->dim->value), self::HELPERS[$node->dim->value]]
                : null,
            default => null,
        };

        if (null === $read || !$this->apiLayer->contains($scope)) {
            return [];
        }

        return [
            RuleErrorBuilder::message(\sprintf('Do not read %s directly, use %s.', $read[0], $read[1]))
                ->identifier('apiPlatformUtils.rawContext')
                ->build(),
        ];
    }
}
