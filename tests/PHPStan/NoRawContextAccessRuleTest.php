<?php

declare(strict_types=1);

namespace Pierotto\ApiPlatformUtils\Tests\PHPStan;

use PHPStan\Rules\Rule;
use PHPStan\Testing\RuleTestCase;
use Pierotto\ApiPlatformUtils\PHPStan\ApiLayer;
use Pierotto\ApiPlatformUtils\PHPStan\NoRawContextAccessRule;

/**
 * @extends RuleTestCase<NoRawContextAccessRule>
 */
final class NoRawContextAccessRuleTest extends RuleTestCase
{
    /** @var list<string> */
    private array $excludePaths = [];

    public function testTheApiLayer(): void
    {
        $this->analyse([__DIR__ . '/Fixture/Infrastructure/Api/Reader.php'], [
            ['Do not read $uriVariables[...] directly, use UriVariableParserFactory.', 15],
            ['Do not read $context[\'filters\'] directly, use QueryParserFactory.', 16],
            ['Do not read $context[\'filters\'] directly, use QueryParserFactory.', 17],
            ['Do not read $context[\'uri_variables\'] directly, use UriVariableParserFactory.', 18],
            ['Do not read $context[\'request\'] directly, use ContextRequestParserFactory.', 19],
            ['Do not read $uriVariables[...] directly, use UriVariableParserFactory.', 42],
            ['Do not read $context[\'filters\'] directly, use QueryParserFactory.', 43],
            ['Do not read $context[\'request\'] directly, use ContextRequestParserFactory.', 44],
            ['Do not read $uriVariables in a loop directly, use UriVariableParserFactory.', 47],
            ['Do not read $context in a loop directly, use the parser factories.', 49],
        ]);
    }

    public function testAProviderOutsideTheConfiguredPaths(): void
    {
        $this->analyse([__DIR__ . '/Fixture/Elsewhere/Provider.php'], [
            ['Do not read $uriVariables[...] directly, use UriVariableParserFactory.', 14],
            ['Do not read $context[\'request\'] directly, use ContextRequestParserFactory.', 16],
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

    public static function getAdditionalConfigFiles(): array
    {
        return [...parent::getAdditionalConfigFiles(), __DIR__ . '/../../extension.neon'];
    }

    protected function getRule(): Rule
    {
        return new NoRawContextAccessRule(new ApiLayer(['*/Infrastructure/Api/*'], $this->excludePaths));
    }
}
