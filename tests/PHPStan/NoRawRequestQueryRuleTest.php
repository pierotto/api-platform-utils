<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\PHPStan;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Pierotto\ApiPlatformUtils\PHPStan\ApiLayer;
use Pierotto\ApiPlatformUtils\PHPStan\NoRawRequestQueryRule;

/**
 * @extends RuleTestCase<NoRawRequestQueryRule>
 */
final class NoRawRequestQueryRuleTest extends RuleTestCase
{
    /** @var list<string> */
    private array $excludePaths = [];

    public function testTheApiLayer(): void
    {
        $this->analyse([__DIR__ . '/Fixture/Infrastructure/Api/Reader.php'], [
            ['Do not read $request->query directly, use QueryParserFactory.', 20],
            ['Do not read $request->query directly, use QueryParserFactory.', 21],
        ]);
    }

    public function testOtherCodeMayReadIt(): void
    {
        $this->analyse([__DIR__ . '/Fixture/Elsewhere/PlainService.php'], []);
    }

    public function testAnExcludedPath(): void
    {
        $this->excludePaths = ['*/Api/Reader.php'];

        $this->analyse([__DIR__ . '/Fixture/Infrastructure/Api/Reader.php'], []);
    }

    protected function getRule(): Rule
    {
        return new NoRawRequestQueryRule(new ApiLayer(['*/Infrastructure/Api/*'], $this->excludePaths));
    }
}
