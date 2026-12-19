<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\MethodCall;
use PhpParser\Node\Identifier;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;
use PHPStan\Type\ObjectType;
use PHPStan\Type\TypeCombinator;
use Symfony\Component\HttpFoundation\RequestStack;

/**
 * @implements Rule<MethodCall>
 */
final readonly class NoCurrentRequestRule implements Rule
{
    public function __construct(
        private ApiLayer $apiLayer,
    ) {
    }

    public function getNodeType(): string
    {
        return MethodCall::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        if (!$node->name instanceof Identifier || !\in_array($node->name->toLowerString(), ['getcurrentrequest', 'getmainrequest'], true) || !$this->apiLayer->contains($scope)) {
            return [];
        }

        $type = TypeCombinator::removeNull($scope->getType($node->var));
        if (!new ObjectType(RequestStack::class)->isSuperTypeOf($type)->yes()) {
            return [];
        }

        return [
            RuleErrorBuilder::message('Do not take the request from RequestStack, use ContextRequestParserFactory.')
                ->identifier('apiPlatformUtils.currentRequest')
                ->build(),
        ];
    }
}
