<?php

declare(strict_types=1);

namespace App\Application\Events\Port\Outbound;

use App\Application\Events\Domain\Model\Booking;

interface BookingRepositoryInterface
{
    public function save(Booking $booking): void;

    /**
     * @return list<Booking>
     */
    public function findBySessionOrderedNewestFirst(string $sessionId): array;

    public function findByBookingIdAndSessionAndEvent(string $bookingId, string $sessionId, string $eventId): ?Booking;
}
