<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\PropertyFetch;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\TypeCombinator;
use Symfony\Component\HttpFoundation\Request;

/**
 * @implements Rule<PropertyFetch>
 */
final readonly class NoRawRequestQueryRule implements Rule
{
    public function __construct(
        private ApiLayer $apiLayer,
    ) {
    }

    public function getNodeType(): string
    {
        return PropertyFetch::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier || 'query' !== $node->name->toString() || !$this->apiLayer->contains($scope)) {
            return [];
        }

        $type = TypeCombinator::removeNull($scope->getType($node->var));
        if (!new ObjectType(Request::class)->isSuperTypeOf($type)->yes()) {
            return [];
        }

        return [
            RuleErrorBuilder::message('Do not read $request->query directly, use QueryParserFactory.')
                ->identifier('apiPlatformUtils.rawQuery')
                ->build(),
        ];
    }
}
