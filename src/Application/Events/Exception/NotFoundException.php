<?php

declare(strict_types=1);

namespace App\Application\Events\Exception;

final class NotFoundException extends \DomainException
{
    public function __construct(string $message = 'Не найдено.')
    {
        parent::__construct($message, 404);
    }
}
