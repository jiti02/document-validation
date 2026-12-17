<?php

declare(strict_types=1);

namespace App\Validation;

/**
 * The outcome of validating a document: valid, or invalid with one message per problem.
 */
final class ValidationResult
{
    /**
     * @param list<string> $errors
     */
    private function __construct(private readonly array $errors)
    {
    }

    public static function valid(): self
    {
        return new self([]);
    }

    public static function invalid(string $error, string ...$moreErrors): self
    {
        return new self([$error, ...array_values($moreErrors)]);
    }

    /**
     * Returns a new result that holds the errors of both results, in order.
     */
    public function merge(self $other): self
    {
        return new self([...$this->errors, ...$other->errors]);
    }

    public function isValid(): bool
    {
        return $this->errors === [];
    }

    /**
     * @return list<string>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }
}
