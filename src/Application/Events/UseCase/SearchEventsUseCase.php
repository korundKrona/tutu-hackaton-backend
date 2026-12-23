<?php

declare(strict_types=1);

namespace App\Application\Events\UseCase;

use App\Application\Events\Domain\Service\ItineraryCalculator;
use App\Application\Events\Domain\Service\SearchQueryMatcher;
use App\Application\Events\Domain\Service\TransferScheduleCalculator;
use App\Application\Events\Exception\BadRequestException;
use App\Application\Events\Port\Outbound\CarrierServiceRepositoryInterface;
use App\Application\Events\Port\Outbound\EventCatalogRepositoryInterface;

final readonly class SearchEventsUseCase
{
    public function __construct(
        private EventCatalogRepositoryInterface $catalogRepository,
        private CarrierServiceRepositoryInterface $carrierServiceRepository,
        private ItineraryCalculator $itineraryCalculator,
        private TransferScheduleCalculator $transferScheduleCalculator,
        private SearchQueryMatcher $searchQueryMatcher,
    ) {
    }

    /**
     * @return array{list: list<array<string, mixed>>}
     */
    public function execute(
        ?string $origin,
        ?string $destination,
        ?string $departureFrom,
        ?string $returnBy,
        mixed $peopleRaw,
        mixed $budgetRaw,
        ?string $query,
        mixed $hasTicketRaw = null,
        ?string $format = null,
    ): array {
        if ($origin === null || trim($origin) === '') {
            throw BadRequestException::forField('origin', 'Укажите город отправления.');
        }
        $origin = trim($origin);
        if (!$this->catalogRepository->isKnownOrigin($origin)) {
            throw BadRequestException::forField('origin', 'Неизвестный город отправления.');
        }

        $people = $this->parsePeople($peopleRaw);
        $budget = $this->parseBudget($budgetRaw);
        $hasTicket = $this->parseBool($hasTicketRaw, 'hasTicket');
        $parsedFormat = $this->parseFormat($format);
        $departureFromDate = $this->parseDate($departureFrom, 'departureFrom');
        $returnByDate = $this->parseDate($returnBy, 'returnBy');

        if ($departureFromDate !== null && $returnByDate !== null && $departureFromDate > $returnByDate) {
            throw BadRequestException::forField('departureFrom', 'Дата выезда не может быть позже даты возвращения.');
        }

        if ($destination !== null && trim($destination) === '') {
            $destination = null;
        } elseif ($destination !== null) {
            $destination = trim($destination);
            if ($this->catalogRepository->findCityRoute($destination) === null) {
                throw BadRequestException::forField('destination', 'Неизвестный город назначения.');
            }
        }

        $events = $this->catalogRepository->findAllChronological();
        $list = [];

        foreach ($events as $event) {
            if ($destination !== null && $event->city !== $destination) {
                continue;
            }

            if (!$this->searchQueryMatcher->matches($event, $query)) {
                continue;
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

            $plan = $this->itineraryCalculator->calculateForSearch(
                $event,
                $origin,
                $people,
                $hasTicket,
                $parsedFormat,
                $departureFromDate,
                $returnByDate,
                $budget,
                $fare,
                $cityRoute,
                $connection,
                $nevyanskDuration,
                $venueTransfer,
                $carrierService,
                $groupTransfer,
            );

            if ($plan !== null) {
                $list[] = array_merge($event->toArray(), $plan);
            }
        }

        return ['list' => $list];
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
        if ($raw === null) {
            return null;
        }

        if (is_string($raw) && trim($raw) === '') {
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

    private function parseFormat(?string $raw): ?string
    {
        if ($raw === null || trim($raw) === '') {
            return null;
        }

        $v = trim($raw);
        if (!in_array($v, ['evening', 'overnight', 'weekend'], true)) {
            throw BadRequestException::forField('format', 'Неизвестный формат поездки.');
        }

        return $v;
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
