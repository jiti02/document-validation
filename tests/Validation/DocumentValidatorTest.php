<?php

declare(strict_types=1);

namespace App\Tests\Validation;

use App\Document\Document;
use App\Exception\UnknownTenantException;
use App\Tenant\InMemoryTenantRuleProvider;
use App\Validation\DocumentValidator;
use App\Validation\Rule\MaxDocumentSizeRule;
use App\Validation\Rule\ProhibitedWordsRule;
use App\Validation\Rule\RequiredMetadataFieldsRule;
use App\Validation\Rule\ValidationRuleInterface;
use App\Validation\ValidationResult;
use PHPUnit\Framework\TestCase;

final class DocumentValidatorTest extends TestCase
{
    public function testADocumentThatMeetsEveryRuleIsValid(): void
    {
        $validator = $this->validatorFor([
            'acme' => [new MaxDocumentSizeRule(100), new RequiredMetadataFieldsRule(['author'])],
        ]);

        $result = $validator->validate(new Document('doc-1', 'acme', 'Quarterly report', ['author' => 'Ana']));

        self::assertTrue($result->isValid());
        self::assertSame([], $result->getErrors());
    }

    public function testItCollectsTheErrorsOfEveryFailingRuleInRuleOrder(): void
    {
        $validator = $this->validatorFor([
            'acme' => [
                new MaxDocumentSizeRule(5),
                new RequiredMetadataFieldsRule(['author']),
                new ProhibitedWordsRule(['spam']),
            ],
        ]);

        $result = $validator->validate(new Document('doc-1', 'acme', 'This is spam'));

        self::assertFalse($result->isValid());
        self::assertSame(
            [
                'Document size is 12 bytes; the maximum allowed is 5 bytes.',
                'Required metadata field "author" is missing or empty.',
                'Document content contains the prohibited word "spam".',
            ],
            $result->getErrors(),
        );
    }

    public function testItAppliesOnlyTheRulesOfTheDocumentsTenant(): void
    {
        $validator = $this->validatorFor([
            'strict' => [new MaxDocumentSizeRule(5)],
            'relaxed' => [new MaxDocumentSizeRule(1000)],
        ]);

        self::assertFalse($validator->validate(new Document('doc-1', 'strict', 'Long content'))->isValid());
        self::assertTrue($validator->validate(new Document('doc-2', 'relaxed', 'Long content'))->isValid());
    }

    public function testATenantWithoutRulesAcceptsAnyDocument(): void
    {
        $validator = $this->validatorFor(['acme' => []]);

        self::assertTrue($validator->validate(new Document('doc-1', 'acme', 'Anything'))->isValid());
    }

    public function testADocumentOfAnUnknownTenantIsNotSilentlyAccepted(): void
    {
        $validator = $this->validatorFor(['acme' => []]);

        $this->expectException(UnknownTenantException::class);

        $validator->validate(new Document('doc-1', 'globex', 'Anything'));
    }

    public function testANewRuleWorksWithoutChangingTheValidator(): void
    {
        $titleMustBeUppercase = new class () implements ValidationRuleInterface {
            public function validate(Document $document): ValidationResult
            {
                return $document->content === mb_strtoupper($document->content)
                    ? ValidationResult::valid()
                    : ValidationResult::invalid('Document content must be uppercase.');
            }
        };
        $validator = $this->validatorFor(['acme' => [$titleMustBeUppercase]]);

        self::assertTrue($validator->validate(new Document('doc-1', 'acme', 'LOUD'))->isValid());
        self::assertSame(
            ['Document content must be uppercase.'],
            $validator->validate(new Document('doc-2', 'acme', 'quiet'))->getErrors(),
        );
    }

    /**
     * @param array<string, list<ValidationRuleInterface>> $rulesByTenantId
     */
    private function validatorFor(array $rulesByTenantId): DocumentValidator
    {
        return new DocumentValidator(new InMemoryTenantRuleProvider($rulesByTenantId));
    }
}
