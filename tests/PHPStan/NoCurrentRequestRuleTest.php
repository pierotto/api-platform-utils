<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\PHPStan;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Pierotto\ApiPlatformUtils\PHPStan\ApiLayer;
use Pierotto\ApiPlatformUtils\PHPStan\NoCurrentRequestRule;

/**
 * @extends RuleTestCase<NoCurrentRequestRule>
 */
final class NoCurrentRequestRuleTest extends RuleTestCase
{
    /** @var list<string> */
    private array $excludePaths = [];

    public function testTheApiLayer(): void
    {
        $this->analyse([__DIR__ . '/Fixture/Infrastructure/Api/Reader.php'], [
            ['Do not take the request from RequestStack, use ContextRequestParserFactory.', 22],
            ['Do not take the request from RequestStack, use ContextRequestParserFactory.', 23],
            ['Do not take the request from RequestStack, use ContextRequestParserFactory.', 67],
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
        return new NoCurrentRequestRule(new ApiLayer(['*/Infrastructure/Api/*'], $this->excludePaths));
    }
}
