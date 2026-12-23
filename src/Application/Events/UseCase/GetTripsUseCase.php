<?php

declare(strict_types=1);

namespace App\Application\Events\UseCase;

use App\Application\Events\Domain\Model\Booking;
use App\Application\Events\Domain\Model\CarrierService;
use App\Application\Events\Port\Outbound\BookingRepositoryInterface;
use App\Application\Events\Port\Outbound\CarrierServiceRepositoryInterface;
use App\Application\Events\Port\Outbound\EventCatalogRepositoryInterface;
use App\Application\Events\Port\Outbound\TransferRequestRepositoryInterface;

final readonly class GetTripsUseCase
{
    public function __construct(
        private BookingRepositoryInterface $bookingRepository,
        private TransferRequestRepositoryInterface $transferRequestRepository,
        private EventCatalogRepositoryInterface $catalogRepository,
        private CarrierServiceRepositoryInterface $carrierServiceRepository,
    ) {
    }

    /**
     * @return array{list: list<array<string, mixed>>, transferRequests: list<array<string, mixed>>}
     */
    public function execute(?string $sessionId): array
    {
        if ($sessionId === null || $sessionId === '') {
            return [
                'list' => [],
                'transferRequests' => [],
            ];
        }

        $bookings = $this->bookingRepository->findBySessionOrderedNewestFirst($sessionId);
        $list = array_map(
            static fn (Booking $booking): array => $booking->toTripItem(),
            $bookings,
        );

        $requests = $this->transferRequestRepository->findBySessionOrderedNewestFirst($sessionId);
        $transferRequests = [];
        foreach ($requests as $req) {
            $event = $this->catalogRepository->findEventById($req->eventId);
            if ($event === null || $event->date !== $req->eventDate) {
                continue;
            }

            $service = $this->carrierServiceRepository->findForEvent($event->id, $event->date);
            $transferRequests[] = [
                'event' => $event->toArray(),
                'city' => $req->city,
                'people' => $req->people,
                'status' => $service->status,
                'price' => $service->status === CarrierService::STATUS_CONFIRMED ? $service->price : null,
            ];
        }

        return [
            'list' => $list,
            'transferRequests' => $transferRequests,
        ];
    }
}
