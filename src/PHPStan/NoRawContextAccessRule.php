<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr;
use PhpParser\Node\Expr\Array_;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Expr\Assign;
use PhpParser\Node\Expr\List_;
use PhpParser\Node\Expr\Variable;
use PhpParser\Node\Scalar\String_;
use PhpParser\Node\Stmt\Foreach_;
use PHPStan\Analyser\Scope;
use PHPStan\Rules\IdentifierRuleError;
use PHPStan\Rules\Rule;
use PHPStan\Rules\RuleErrorBuilder;

/**
 * Finds the variables by the names that API Platform gives them in its interfaces.
 *
 * @implements Rule<Node>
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
        return Node::class;
    }

    public function processNode(Node $node, Scope $scope): array
    {
        $errors = match (true) {
            $node instanceof ArrayDimFetch => $node->hasAttribute(UnsetVisitor::ATTRIBUTE) || $scope->isInExpressionAssign($node) ? [] : self::read($node->var, [$node->dim]),
            $node instanceof Assign && ($node->var instanceof List_ || $node->var instanceof Array_) => self::read($node->expr, self::keys($node->var)),
            $node instanceof Foreach_ => self::iterated($node->expr),
            default => [],
        };

        return [] !== $errors && $this->apiLayer->contains($scope) ? $errors : [];
    }

    /**
     * @param list<Expr|null> $keys
     *
     * @return list<IdentifierRuleError>
     */
    private static function read(Expr $from, array $keys): array
    {
        if (!$from instanceof Variable) {
            return [];
        }

        if ('uriVariables' === $from->name) {
            return [self::error('$uriVariables[...]', self::HELPERS['uri_variables'], $from)];
        }

        $errors = [];
        foreach ('context' === $from->name ? $keys : [] as $key) {
            if ($key instanceof String_ && isset(self::HELPERS[$key->value])) {
                $errors[] = self::error(\sprintf('$context[\'%s\']', $key->value), self::HELPERS[$key->value], $from);
            }
        }

        return $errors;
    }

    /**
     * @return list<IdentifierRuleError>
     */
    private static function iterated(Expr $from): array
    {
        return match ($from instanceof Variable ? $from->name : null) {
            'uriVariables' => [self::error('$uriVariables in a loop', self::HELPERS['uri_variables'], $from)],
            'context' => [self::error('$context in a loop', 'the parser factories', $from)],
            default => [],
        };
    }

    /**
     * @return list<Expr|null>
     */
    private static function keys(List_|Array_ $pattern): array
    {
        return \array_map(static fn (?Node\ArrayItem $item): ?Expr => $item?->key, \array_values($pattern->items));
    }

    private static function error(string $read, string $helper, Expr $at): IdentifierRuleError
    {
        return RuleErrorBuilder::message(\sprintf('Do not read %s directly, use %s.', $read, $helper))
            ->identifier('apiPlatformUtils.rawContext')
            ->line($at->getStartLine())
            ->build();
    }
}
