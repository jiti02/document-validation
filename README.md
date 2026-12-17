# Document validation

A small validation component for a multi-tenant document platform. Each tenant has its own set of
validation rules, and a new rule can be added without changing the validator.

Plain PHP (8.1+), no framework. PHPUnit is the only dependency, used for the tests.

## Run it

```bash
composer install
composer test    # unit tests
composer demo    # integration script: bin/demo.php
```

## Structure

```
bin/demo.php                              integration script
src/Document/Document.php                 the document (id, tenantId, content, metadata)
src/Validation/DocumentValidator.php      runs the tenant's rules on a document
src/Validation/ValidationResult.php       isValid() + getErrors()
src/Validation/Rule/                      ValidationRuleInterface and the rules
src/Tenant/                               TenantRuleProviderInterface and the in-memory provider
src/Exception/UnknownTenantException.php  the tenant was never configured
tests/                                    one test class per class
```

The rules included are `MaxDocumentSizeRule`, `RequiredMetadataFieldsRule`, `ProhibitedWordsRule` and, as an
extra example, `AllowedMetadataKeysRule`.

## Design reasoning

Each rule is a small class behind `ValidationRuleInterface` (Strategy pattern) and gets its settings through the
constructor. `DocumentValidator` only knows the interface: it asks a `TenantRuleProviderInterface` for the rules of
the document's tenant, runs all of them and merges their results. Adding a rule therefore means adding one class
and one test, with no change to the validator or to the existing rules. The provider is also an interface, so the
in-memory version used here can be replaced by one that reads the tenant configuration from a database or a file;
a factory that builds rules from that stored configuration would be the next step, and I left it out to keep the
code to what the task asks for.

`Document` and `ValidationResult` are immutable value objects. A document that breaks a rule is an expected
outcome, not an error, so rules return a `ValidationResult` and never throw for it. The validator runs every rule
instead of stopping at the first failure, so the caller sees all the problems of a document at once. Exceptions
are kept for mistakes in the setup: a rule built with invalid settings (a negative size limit, an empty word list)
fails in its constructor, and a document from a tenant that was never configured throws `UnknownTenantException`.
A tenant configured with zero rules is valid and accepts any document; an unknown tenant is not, because silently
accepting its documents would hide a configuration error.

Edge cases I handled on purpose: the size limit is measured in bytes, not characters; a required metadata field
counts as missing when it is absent, `null`, a blank string or an empty array, while `0` and `false` count as real
values; prohibited words are matched case-insensitively and as whole words, with Unicode support, so "class" does
not match "classic"; content that is not valid UTF-8 fails the word check with a clear message instead of passing
silently.
