<?php

declare(strict_types=1);

namespace App\Application\Events\Port\Outbound;

use App\Application\Events\Domain\Model\CarrierService;

interface CarrierServiceRepositoryInterface
{
    public function findForEvent(string $eventId, string $eventDate): CarrierService;

    public function save(CarrierService $service): void;
}
