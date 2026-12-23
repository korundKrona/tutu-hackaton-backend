<?php

declare(strict_types=1);

namespace App\Application\Events\UseCase;

use App\Application\Events\Domain\Service\ItineraryCalculator;
use App\Application\Events\Domain\Service\TransferScheduleCalculator;
use App\Application\Events\Exception\BadRequestException;
use App\Application\Events\Exception\NotFoundException;
use App\Application\Events\Port\Outbound\BookingRepositoryInterface;
use App\Application\Events\Port\Outbound\CarrierServiceRepositoryInterface;
use App\Application\Events\Port\Outbound\EventCatalogRepositoryInterface;
use App\Application\Events\Port\Outbound\TransferRequestRepositoryInterface;

final readonly class GetEventDetailsUseCase
{
    public function __construct(
        private EventCatalogRepositoryInterface $catalogRepository,
        private CarrierServiceRepositoryInterface $carrierServiceRepository,
        private TransferRequestRepositoryInterface $transferRequestRepository,
        private BookingRepositoryInterface $bookingRepository,
        private ItineraryCalculator $itineraryCalculator,
        private TransferScheduleCalculator $transferScheduleCalculator,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(
        string $eventId,
        ?string $sessionId,
        ?string $bookingId,
        ?string $origin,
        mixed $peopleRaw,
        ?string $departureFrom,
        ?string $returnBy,
        mixed $budgetRaw,
        ?string $service,
        ?string $departure,
        mixed $nightsRaw,
        mixed $hotelRaw,
        mixed $hasTicketRaw = null,
        ?string $returnDeparture = null,
    ): array {
        $event = $this->catalogRepository->findEventById($eventId);
        if ($event === null) {
            throw new NotFoundException('Мероприятие не найдено.');
        }

        if ($bookingId !== null && trim($bookingId) !== '') {
            if ($sessionId === null || $sessionId === '') {
                throw new NotFoundException('Бронирование не найдено.');
            }

            $booking = $this->bookingRepository->findByBookingIdAndSessionAndEvent(trim($bookingId), $sessionId, $eventId);
            if ($booking === null) {
                throw new NotFoundException('Бронирование не найдено.');
            }

            return [
                'event' => $booking->eventSnapshot,
                'groupTransfer' => null,
                'budget' => $booking->budget,
                'plan' => $booking->planSnapshot,
                'choices' => null,
                'issue' => null,
            ];
        }

        $stops = $this->catalogRepository->findTransferStops($event->id);
        $carrierService = $this->carrierServiceRepository->findForEvent($event->id, $event->date);
        $requestedByCity = $this->transferRequestRepository->sumPeopleByCityForEvent($event->id, $event->date);
        $myRequest = ($sessionId !== null && $sessionId !== '')
            ? $this->transferRequestRepository->findBySessionAndEvent($sessionId, $event->id, $event->date)
            : null;

        $cityRoute = $this->catalogRepository->findCityRoute($event->city);
        $offset = $cityRoute?->offset ?? 0;

        $hasOrigin = $origin !== null && trim($origin) !== '';
        $hasPeople = $peopleRaw !== null && (!is_string($peopleRaw) || trim($peopleRaw) !== '');

        if (!$hasOrigin && !$hasPeople) {
            $groupTransfer = $this->transferScheduleCalculator->buildGroupTransfer(
                $event,
                $stops,
                $carrierService,
                $requestedByCity,
                $myRequest,
                $offset,
                null,
            );

            return [
                'event' => $event->toArray(),
                'groupTransfer' => $groupTransfer,
                'budget' => null,
                'plan' => null,
                'choices' => null,
                'issue' => null,
            ];
        }

        if (!$hasOrigin || !$hasPeople) {
            $missingField = !$hasOrigin ? 'origin' : 'people';
            throw BadRequestException::forField($missingField, 'Для расчёта поездки укажите город отправления и число участников.');
        }

        $origin = trim((string) $origin);
        if (!$this->catalogRepository->isKnownOrigin($origin)) {
            throw BadRequestException::forField('origin', 'Неизвестный город отправления.');
        }

        $people = $this->parsePeople($peopleRaw);
        $budget = $this->parseBudget($budgetRaw);
        $hasTicket = $this->parseBool($hasTicketRaw, 'hasTicket');
        $departureFromDate = $this->parseDate($departureFrom, 'departureFrom');
        $returnByDate = $this->parseDate($returnBy, 'returnBy');
        if ($departureFromDate !== null && $returnByDate !== null && $departureFromDate > $returnByDate) {
            throw BadRequestException::forField('departureFrom', 'Дата выезда не может быть позже даты возвращения.');
        }

        $nights = $this->parseOptionalNonNegativeInt($nightsRaw, 'nights');
        $hotel = $this->parseOptionalNonNegativeInt($hotelRaw, 'hotel');

        $groupTransfer = $this->transferScheduleCalculator->buildGroupTransfer(
            $event,
            $stops,
            $carrierService,
            $requestedByCity,
            $myRequest,
            $offset,
            $origin,
        );

        $fare = $this->catalogRepository->findFare($origin, $event->city);
        $connection = $this->catalogRepository->findAirportConnection($origin) ?? 0;
        $nevyanskDuration = $origin === 'Невьянск'
            ? $this->catalogRepository->findNevyanskBusDuration($event->city)
            : null;
        $venueTransfer = $this->catalogRepository->findVenueTransfer($event->id);

        $calc = $this->itineraryCalculator->calculateForCard(
            $event,
            $origin,
            $people,
            $hasTicket,
            $departureFromDate,
            $returnByDate,
            $budget,
            $service !== null && trim($service) !== '' ? trim($service) : null,
            $departure !== null && trim($departure) !== '' ? trim($departure) : null,
            $returnDeparture !== null && trim($returnDeparture) !== '' ? trim($returnDeparture) : null,
            $nights,
            $hotel,
            $fare,
            $cityRoute,
            $connection,
            $nevyanskDuration,
            $venueTransfer,
            $carrierService,
            $groupTransfer,
        );

        $result = [
            'event' => $event->toArray(),
            'groupTransfer' => $groupTransfer,
            'budget' => $budget,
            'plan' => $calc['plan'],
            'choices' => $calc['choices'],
            'issue' => $calc['issue'],
        ];

        if (isset($calc['timing'])) {
            $result['timing'] = $calc['timing'];
        }

        return $result;
    }

    private function parsePeople(mixed $raw): int
    {
        if (is_int($raw)) {
            $val = $raw;
        } elseif (is_string($raw) && preg_match('/^-?\d+$/', trim($raw)) === 1) {
            $val = (int) trim($raw);
        } else {
            throw BadRequestException::forField('people', 'Укажите от 1 до 12 человек.');
        }

        if ($val < 1 || $val > 12) {
            throw BadRequestException::forField('people', 'Укажите от 1 до 12 человек.');
        }

        return $val;
    }

    private function parseBudget(mixed $raw): ?int
    {
        if ($raw === null || (is_string($raw) && trim($raw) === '')) {
            return null;
        }

        if (is_int($raw)) {
            $val = $raw;
        } elseif (is_string($raw) && preg_match('/^\d+$/', trim($raw)) === 1) {
            $val = (int) trim($raw);
        } else {
            throw BadRequestException::forField('budget', 'Бюджет должен быть целым положительным числом.');
        }

        if ($val <= 0) {
            throw BadRequestException::forField('budget', 'Бюджет должен быть целым положительным числом.');
        }

        return $val;
    }

    private function parseBool(mixed $raw, string $field): bool
    {
        if ($raw === null || $raw === '') {
            return false;
        }
        if (is_bool($raw)) {
            return $raw;
        }
        if (is_string($raw)) {
            $v = strtolower(trim($raw));
            if ($v === 'true' || $v === '1') {
                return true;
            }
            if ($v === 'false' || $v === '0') {
                return false;
            }
        }

        throw BadRequestException::forField($field, 'Ожидается логическое значение true или false.');
    }

    private function parseOptionalNonNegativeInt(mixed $raw, string $field): ?int
    {
        if ($raw === null || (is_string($raw) && trim($raw) === '')) {
            return null;
        }

        if (is_int($raw)) {
            $val = $raw;
        } elseif (is_string($raw) && preg_match('/^-?\d+$/', trim($raw)) === 1) {
            $val = (int) trim($raw);
        } else {
            throw BadRequestException::forField($field, 'Ожидается целое неотрицательное число.');
        }

        if ($val < 0) {
            throw BadRequestException::forField($field, 'Ожидается целое неотрицательное число.');
        }

        return $val;
    }

    private function parseDate(?string $raw, string $field): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $raw = trim($raw);
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $raw) !== 1) {
            throw BadRequestException::forField($field, 'Неверный формат даты. Ожидается YYYY-MM-DD.');
        }

        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $raw);
        if ($dt === false || $dt->format('Y-m-d') !== $raw) {
            throw BadRequestException::forField($field, 'Некорректная дата.');
        }

        return $raw;
    }
}
