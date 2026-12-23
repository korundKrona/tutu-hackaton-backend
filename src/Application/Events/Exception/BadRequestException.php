<?php

declare(strict_types=1);

namespace App\Application\Events\Exception;

final class BadRequestException extends \DomainException
{
    /**
     * @param list<array{field: string, level: string, text: string}> $errors
     */
    public function __construct(
        string $message,
        public readonly array $errors = [],
    ) {
        parent::__construct($message, 400);
    }

    public static function forField(string $field, string $message): self
    {
        return new self($message, [
            [
                'field' => $field,
                'level' => 'error',
                'text' => $message,
            ],
        ]);
    }
}
