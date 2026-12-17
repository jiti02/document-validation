<?php

declare(strict_types=1);

namespace App\Tests\Tenant;

use App\Exception\UnknownTenantException;
use App\Tenant\InMemoryTenantRuleProvider;
use App\Validation\Rule\MaxDocumentSizeRule;
use App\Validation\Rule\ProhibitedWordsRule;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use stdClass;

final class InMemoryTenantRuleProviderTest extends TestCase
{
    public function testItReturnsTheRulesOfTheGivenTenantOnly(): void
    {
        $acmeRules = [new MaxDocumentSizeRule(100), new ProhibitedWordsRule(['spam'])];
        $globexRules = [new MaxDocumentSizeRule(10)];
        $provider = new InMemoryTenantRuleProvider(['acme' => $acmeRules, 'globex' => $globexRules]);

        self::assertSame($acmeRules, $provider->getRulesFor('acme'));
        self::assertSame($globexRules, $provider->getRulesFor('globex'));
    }

    public function testATenantConfiguredWithoutRulesHasAnEmptyList(): void
    {
        self::assertSame([], (new InMemoryTenantRuleProvider(['acme' => []]))->getRulesFor('acme'));
    }

    public function testAnUnknownTenantThrows(): void
    {
        $provider = new InMemoryTenantRuleProvider(['acme' => []]);

        $this->expectException(UnknownTenantException::class);
        $this->expectExceptionMessage('No validation rules are configured for tenant "globex".');

        $provider->getRulesFor('globex');
    }

    public function testItRejectsSomethingThatIsNotARule(): void
    {
        $this->expectException(InvalidArgumentException::class);

        new InMemoryTenantRuleProvider(['acme' => [new stdClass()]]);
    }
}
