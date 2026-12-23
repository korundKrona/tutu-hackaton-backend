<?php

declare(strict_types=1);

namespace App\Application\Events\UseCase;

use App\Application\Events\Domain\Model\Booking;
use App\Application\Events\Domain\Service\ItineraryCalculator;
use App\Application\Events\Domain\Service\TransferScheduleCalculator;
use App\Application\Events\Exception\BadRequestException;
use App\Application\Events\Exception\NotFoundException;
use App\Application\Events\Port\Outbound\BookingRepositoryInterface;
use App\Application\Events\Port\Outbound\CarrierServiceRepositoryInterface;
use App\Application\Events\Port\Outbound\EventCatalogRepositoryInterface;

final readonly class CreateBookingUseCase
{
    public function __construct(
        private EventCatalogRepositoryInterface $catalogRepository,
        private CarrierServiceRepositoryInterface $carrierServiceRepository,
        private BookingRepositoryInterface $bookingRepository,
        private ItineraryCalculator $itineraryCalculator,
        private TransferScheduleCalculator $transferScheduleCalculator,
    ) {
    }

    /**
     * @param array<string, mixed> $payload
     * @return array{bookingId: string, trip: array<string, mixed>, budget: int|null}
     */
    public function execute(string $sessionId, array $payload): array
    {
        $eventId = $payload['eventId'] ?? null;
        if (!is_string($eventId) || trim($eventId) === '') {
            throw BadRequestException::forField('eventId', 'Укажите идентификатор мероприятия.');
        }

        $event = $this->catalogRepository->findEventById(trim($eventId));
        if ($event === null) {
            throw new NotFoundException('Мероприятие не найдено.');
        }

        $origin = $payload['origin'] ?? null;
        if (!is_string($origin) || trim($origin) === '') {
            throw BadRequestException::forField('origin', 'Укажите город отправления.');
        }
        $origin = trim($origin);
        if (!$this->catalogRepository->isKnownOrigin($origin)) {
            throw BadRequestException::forField('origin', 'Неизвестный город отправления.');
        }

        $people = $payload['people'] ?? null;
        if (!is_int($people) || $people < 1 || $people > 12) {
            throw BadRequestException::forField('people', 'Укажите от 1 до 12 человек.');
        }

        if (!array_key_exists('budget', $payload)) {
            throw BadRequestException::forField('budget', 'Поле budget обязательно.');
        }
        $budget = $payload['budget'];
        if ($budget !== null && (!is_int($budget) || $budget <= 0)) {
            throw BadRequestException::forField('budget', 'Бюджет должен быть целым положительным числом или null.');
        }

        if (!array_key_exists('options', $payload)) {
            throw BadRequestException::forField('options', 'Поле options обязательно.');
        }
        $options = $payload['options'];
        if ($options !== null && !is_array($options)) {
            throw BadRequestException::forField('options', 'Некорректный формат options.');
        }

        $hasTicket = $payload['hasTicket'] ?? false;
        if (!is_bool($hasTicket)) {
            throw BadRequestException::forField('hasTicket', 'Поле hasTicket должно быть boolean.');
        }

        $cityRoute = $this->catalogRepository->findCityRoute($event->city);
        $fare = $this->catalogRepository->findFare($origin, $event->city);
        $connection = $this->catalogRepository->findAirportConnection($origin) ?? 0;
        $nevyanskDuration = $origin === 'Невьянск'
            ? $this->catalogRepository->findNevyanskBusDuration($event->city)
            : null;
        $venueTransfer = $this->catalogRepository->findVenueTransfer($event->id);
        $carrierService = $this->carrierServiceRepository->findForEvent($event->id, $event->date);
        $stops = $this->catalogRepository->findTransferStops($event->id);
        $offset = $cityRoute?->offset ?? 0;

        $groupTransfer = $this->transferScheduleCalculator->buildGroupTransfer(
            $event,
            $stops,
            $carrierService,
            [],
            null,
            $offset,
            $origin,
        );

        $plan = $this->itineraryCalculator->calculateForBooking(
            $event,
            $origin,
            $people,
            $hasTicket,
            $budget,
            $options,
            $fare,
            $cityRoute,
            $connection,
            $nevyanskDuration,
            $venueTransfer,
            $carrierService,
            $groupTransfer,
        );

        $bookingId = 'bk_' . bin2hex(random_bytes(8));
        $booking = new Booking(
            bookingId: $bookingId,
            sessionId: $sessionId,
            eventId: $event->id,
            eventSnapshot: $event->toArray(),
            planSnapshot: $plan,
            budget: $budget,
        );

        $this->bookingRepository->save($booking);

        return $booking->toTripItem();
    }
}
