<?php

declare(strict_types=1);

namespace App\Tests\Validation;

use App\Validation\ValidationResult;
use PHPUnit\Framework\TestCase;

final class ValidationResultTest extends TestCase
{
    public function testAValidResultHasNoErrors(): void
    {
        $result = ValidationResult::valid();

        self::assertTrue($result->isValid());
        self::assertSame([], $result->getErrors());
    }

    public function testAnInvalidResultKeepsItsErrorsInOrder(): void
    {
        $result = ValidationResult::invalid('first', 'second');

        self::assertFalse($result->isValid());
        self::assertSame(['first', 'second'], $result->getErrors());
    }

    public function testMergeCombinesErrorsAndLeavesTheOriginalsUntouched(): void
    {
        $first = ValidationResult::invalid('first');
        $second = ValidationResult::invalid('second');

        $merged = $first->merge($second);

        self::assertSame(['first', 'second'], $merged->getErrors());
        self::assertSame(['first'], $first->getErrors());
        self::assertSame(['second'], $second->getErrors());
    }

    public function testMergingTwoValidResultsStaysValid(): void
    {
        self::assertTrue(ValidationResult::valid()->merge(ValidationResult::valid())->isValid());
    }

    public function testMergingAValidResultWithAnInvalidOneIsInvalid(): void
    {
        $merged = ValidationResult::valid()->merge(ValidationResult::invalid('broken'));

        self::assertFalse($merged->isValid());
        self::assertSame(['broken'], $merged->getErrors());
    }
}
