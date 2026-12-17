<?php

declare(strict_types=1);

use App\Document\Document;
use App\Exception\UnknownTenantException;
use App\Tenant\InMemoryTenantRuleProvider;
use App\Validation\DocumentValidator;
use App\Validation\Rule\AllowedMetadataKeysRule;
use App\Validation\Rule\MaxDocumentSizeRule;
use App\Validation\Rule\ProhibitedWordsRule;
use App\Validation\Rule\RequiredMetadataFieldsRule;

require dirname(__DIR__) . '/vendor/autoload.php';

// 1. Each tenant configures its own set of rules.
$ruleProvider = new InMemoryTenantRuleProvider([
    'acme' => [
        new MaxDocumentSizeRule(200),
        new RequiredMetadataFieldsRule(['author', 'language']),
        new ProhibitedWordsRule(['confidential', 'draft']),
        new AllowedMetadataKeysRule(['author', 'language', 'tags']),
    ],
    'globex' => [
        new MaxDocumentSizeRule(50),
    ],
]);

// 2. One validator serves every tenant.
$validator = new DocumentValidator($ruleProvider);

// 3. Which rules apply for a given tenant id?
foreach (['acme', 'globex'] as $tenantId) {
    $ruleNames = array_map(
        static fn (object $rule): string => (new ReflectionClass($rule))->getShortName(),
        $ruleProvider->getRulesFor($tenantId),
    );

    printf("Rules for tenant \"%s\": %s\n", $tenantId, implode(', ', $ruleNames));
}

// 4. Validate documents and handle both outcomes.
$documents = [
    new Document('doc-1', 'acme', 'Quarterly results for the board.', ['author' => 'Ana', 'language' => 'en']),
    new Document('doc-2', 'acme', 'DRAFT - confidential numbers.', ['author' => '', 'debug' => true]),
    new Document('doc-3', 'globex', str_repeat('Long content. ', 10)),
    new Document('doc-4', 'initech', 'A tenant nobody configured.'),
];

foreach ($documents as $document) {
    printf("\nDocument %s (tenant \"%s\"): ", $document->id, $document->tenantId);

    try {
        $result = $validator->validate($document);
    } catch (UnknownTenantException $exception) {
        printf("cannot be validated. %s\n", $exception->getMessage());

        continue;
    }

    if ($result->isValid()) {
        echo "valid\n";

        continue;
    }

    echo "invalid\n";

    foreach ($result->getErrors() as $error) {
        printf("  - %s\n", $error);
    }
}
