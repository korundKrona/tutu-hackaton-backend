<?php

declare(strict_types=1);

namespace App\Application\Events\Domain\Model;

final readonly class CarrierService
{
    public const string STATUS_COLLECTING = 'collecting';
    public const string STATUS_CONFIRMED = 'confirmed';
    public const string STATUS_DECLINED = 'declined';

    public function __construct(
        public string $eventId,
        public string $eventDate,
        public string $status = self::STATUS_COLLECTING,
        public ?int $price = null,
        public int $delay = 0,
        public int $minPassengers = 45,
        public ?int $estimatedPrice = null,
        public ?string $decisionBy = null,
    ) {
    }
}
