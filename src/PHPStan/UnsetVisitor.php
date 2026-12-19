<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\PHPStan;

use PhpParser\Node;
use PhpParser\Node\Expr\ArrayDimFetch;
use PhpParser\Node\Stmt\Unset_;
use PhpParser\NodeVisitorAbstract;

/**
 * Marks what an `unset()` removes, because a rule cannot see the statement around an expression.
 */
final class UnsetVisitor extends NodeVisitorAbstract
{
    public const string ATTRIBUTE = 'apiPlatformUtils.unset';

    public function enterNode(Node $node): null
    {
        if ($node instanceof Unset_) {
            foreach ($node->vars as $var) {
                while ($var instanceof ArrayDimFetch) {
                    $var->setAttribute(self::ATTRIBUTE, true);
                    $var = $var->var;
                }
            }
        }

        return null;
    }
}
