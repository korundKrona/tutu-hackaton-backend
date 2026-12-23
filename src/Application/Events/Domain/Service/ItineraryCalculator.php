<?php

declare(strict_types=1);

namespace App\Application\Events\Domain\Service;

use App\Application\Events\Domain\Model\CarrierService;
use App\Application\Events\Domain\Model\CityRoute;
use App\Application\Events\Domain\Model\Event;
use App\Application\Events\Exception\BadRequestException;

final class ItineraryCalculator
{
    private const int ENTRY_MINUTES = 15;
    private const int EXIT_MINUTES = 10;
    private const int AIRPORT_TRANSFER_RETURN_MINUTES = 30;
    private const int CHECKOUT_BUFFER_MINUTES = 30;

    public function __construct(
        private readonly TransferScheduleCalculator $transferScheduleCalculator,
    ) {
    }

    /**
     * @param array<string, mixed>|null $groupTransfer
     * @return array<string, mixed>|null
     */
    public function calculateForSearch(
        Event $event,
        string $origin,
        int $people,
        bool $hasTicket,
        ?string $format,
        ?string $departureFrom,
        ?string $returnBy,
        ?int $budget,
        ?int $fare,
        ?CityRoute $cityRoute,
        int $connection,
        ?int $nevyanskDuration,
        ?int $venueTransfer,
        CarrierService $carrierService,
        ?array $groupTransfer,
    ): ?array {
        if ($this->hasIncompleteEventData($event)) {
            return null;
        }

        if ($origin === $event->city) {
            if ($format === 'overnight') {
                return null;
            }

            $plan = $this->buildSameCityPlan($event, $origin, $people, $hasTicket);
            $issue = $this->checkPlanConstraints($event->date, $event->date, $plan['totalPrice'], $departureFrom, $returnBy, $budget);
            if ($issue !== null) {
                return null;
            }

            if ($format === 'weekend' && !$this->fitsWeekend($event->date, $event->date)) {
                return null;
            }

            return $plan;
        }

        $ordinaryPlan = null;
        if ($fare !== null && $cityRoute !== null) {
            $ctx = $this->buildOrdinaryContext($event, $origin, $fare, $cityRoute, $connection, $nevyanskDuration, $venueTransfer, $carrierService->delay);
            if ($ctx['validDepartures'] !== []) {
                $defaultDep = $ctx['validDepartures'][array_key_last($ctx['validDepartures'])];
                $nights = match ($format) {
                    'evening' => 0,
                    'overnight' => 1,
                    default => $ctx['eveningTiming']['margin'] >= 0 ? 0 : 1,
                };

                if ($nights === 0 && $ctx['eveningTiming']['margin'] < 0) {
                    $ordinaryPlan = null;
                } else {
                    $defaultRet = $this->defaultReturnDeparture($cityRoute, $nights);
                    $built = $this->buildOrdinaryPlan($event, $origin, $people, $hasTicket, $ctx, $defaultDep, $defaultRet, $nights, 0);
                    $startDate = substr($built['route']['startAt'], 0, 10);
                    $issue = $this->checkPlanConstraints(
                        $startDate,
                        $built['returnDate'],
                        $built['totalPrice'],
                        $departureFrom,
                        $returnBy,
                        $budget,
                    );
                    if ($issue === null && ($format !== 'weekend' || $this->fitsWeekend($startDate, $built['returnDate']))) {
                        $ordinaryPlan = $built;
                    }
                }
            }
        }

        $transferPlan = null;
        if ($format !== 'overnight' && $carrierService->status === CarrierService::STATUS_CONFIRMED && $carrierService->price !== null && $groupTransfer !== null) {
            $stop = $this->findStopInGroupTransfer($groupTransfer, $origin);
            if ($stop !== null) {
                $builtTransfer = $this->buildTransferPlan($event, $origin, $people, $hasTicket, $carrierService->price, $groupTransfer, $stop);
                $startDate = substr($builtTransfer['route']['startAt'], 0, 10);
                $issue = $this->checkPlanConstraints(
                    $startDate,
                    $builtTransfer['returnDate'],
                    $builtTransfer['totalPrice'],
                    $departureFrom,
                    $returnBy,
                    $budget,
                );
                if ($issue === null && ($format !== 'weekend' || $this->fitsWeekend($startDate, $builtTransfer['returnDate']))) {
                    $transferPlan = $builtTransfer;
                }
            }
        }

        if ($transferPlan !== null && ($ordinaryPlan === null || $transferPlan['totalPrice'] < $ordinaryPlan['totalPrice'])) {
            return $transferPlan;
        }

        return $ordinaryPlan;
    }

    /**
     * @param array<string, mixed>|null $groupTransfer
     * @return array{plan: array<string, mixed>|null, choices: array<string, mixed>|null, issue: array<string, mixed>|null, timing?: array<string, mixed>}
     */
    public function calculateForCard(
        Event $event,
        string $origin,
        int $people,
        bool $hasTicket,
        ?string $departureFrom,
        ?string $returnBy,
        ?int $budget,
        ?string $selectedService,
        ?string $selectedDeparture,
        ?string $selectedReturnDeparture,
        ?int $selectedNights,
        ?int $selectedHotel,
        ?int $fare,
        ?CityRoute $cityRoute,
        int $connection,
        ?int $nevyanskDuration,
        ?int $venueTransfer,
        CarrierService $carrierService,
        ?array $groupTransfer,
    ): array {
        if ($this->hasIncompleteEventData($event)) {
            $missing = [];
            if ($event->venue === '') {
                $missing[] = 'площадка';
            }
            if ($event->time === '') {
                $missing[] = 'время начала';
            }
            if ($event->endTime === '') {
                $missing[] = 'время окончания';
            }

            return [
                'plan' => null,
                'choices' => null,
                'issue' => [
                    'code' => 'INCOMPLETE',
                    'message' => 'Недостаточно данных о событии: ' . implode(', ', $missing) . '.',
                ],
            ];
        }

        if ($origin === $event->city) {
            if ($selectedService !== null || $selectedDeparture !== null || $selectedReturnDeparture !== null || ($selectedNights !== null && $selectedNights !== 0) || ($selectedHotel !== null && $selectedHotel !== 0)) {
                throw BadRequestException::forField('options', 'Для поездки в своём городе выбор рейса и отеля недоступен.');
            }

            $plan = $this->buildSameCityPlan($event, $origin, $people, $hasTicket);
            $issue = $this->checkPlanConstraints($event->date, $event->date, $plan['totalPrice'], $departureFrom, $returnBy, $budget);

            if ($issue !== null) {
                return [
                    'plan' => null,
                    'choices' => null,
                    'issue' => $issue,
                ];
            }

            return [
                'plan' => $plan,
                'choices' => null,
                'issue' => null,
            ];
        }

        $transferStop = ($carrierService->status === CarrierService::STATUS_CONFIRMED && $carrierService->price !== null && $groupTransfer !== null)
            ? $this->findStopInGroupTransfer($groupTransfer, $origin)
            : null;

        // Handle explicit service=transfer
        if ($selectedService === 'transfer') {
            if ($transferStop === null) {
                if ($selectedDeparture === null) {
                    throw BadRequestException::forField('service', 'Трансфер для этого города недоступен.');
                }
                // Stale link fallback
                $selectedService = null;
                $selectedDeparture = null;
                $selectedReturnDeparture = null;
                $selectedNights = null;
                $selectedHotel = null;
            } else {
                $expectedDep = substr((string) $transferStop['pickupAt'], 11, 5);
                if ($selectedDeparture !== null && $selectedDeparture !== $expectedDep) {
                    throw BadRequestException::forField('departure', 'Указано неверное время посадки на трансфер.');
                }
                if ($selectedNights !== null && $selectedNights !== 0) {
                    throw BadRequestException::forField('nights', 'Для трансфера ночёвка недоступна.');
                }
                if ($selectedHotel !== null && $selectedHotel !== 0) {
                    throw BadRequestException::forField('hotel', 'Для трансфера выбор отеля недоступен.');
                }

                $plan = $this->buildTransferPlan($event, $origin, $people, $hasTicket, (int) $carrierService->price, $groupTransfer, $transferStop);
                $issue = $this->checkPlanConstraints(
                    substr($plan['route']['startAt'], 0, 10),
                    $plan['returnDate'],
                    $plan['totalPrice'],
                    $departureFrom,
                    $returnBy,
                    $budget,
                );

                $ctx = ($fare !== null && $cityRoute !== null)
                    ? $this->buildOrdinaryContext($event, $origin, $fare, $cityRoute, $connection, $nevyanskDuration, $venueTransfer, $carrierService->delay)
                    : null;

                if ($issue !== null) {
                    return [
                        'plan' => null,
                        'choices' => null,
                        'issue' => $issue,
                        'timing' => $groupTransfer['timing'],
                    ];
                }

                $defaultDep = $ctx !== null && $ctx['validDepartures'] !== [] ? $ctx['validDepartures'][array_key_last($ctx['validDepartures'])] : null;
                $choices = $this->buildChoices(
                    $event,
                    $origin,
                    $people,
                    $hasTicket,
                    $departureFrom,
                    $returnBy,
                    $budget,
                    $ctx,
                    $defaultDep,
                    $ctx !== null ? $this->defaultReturnDeparture($ctx['cityRoute'], 0) : null,
                    0,
                    0,
                    true,
                    $carrierService,
                    $groupTransfer,
                    $transferStop,
                );

                return [
                    'plan' => $plan,
                    'choices' => $choices,
                    'issue' => null,
                ];
            }
        } elseif ($selectedService !== null) {
            throw BadRequestException::forField('service', 'Неизвестный тип перевозки.');
        }

        $ctx = ($fare !== null && $cityRoute !== null)
            ? $this->buildOrdinaryContext($event, $origin, $fare, $cityRoute, $connection, $nevyanskDuration, $venueTransfer, $carrierService->delay)
            : null;

        $hasExplicitOrdinary = $selectedDeparture !== null || $selectedReturnDeparture !== null || $selectedNights !== null || $selectedHotel !== null;

        if ($ctx === null || $ctx['validDepartures'] === []) {
            if ($hasExplicitOrdinary) {
                throw BadRequestException::forField('departure', 'Обычный рейс для этого маршрута недоступен.');
            }

            if ($transferStop !== null) {
                $plan = $this->buildTransferPlan($event, $origin, $people, $hasTicket, (int) $carrierService->price, $groupTransfer, $transferStop);
                $issue = $this->checkPlanConstraints(
                    substr($plan['route']['startAt'], 0, 10),
                    $plan['returnDate'],
                    $plan['totalPrice'],
                    $departureFrom,
                    $returnBy,
                    $budget,
                );

                if ($issue !== null) {
                    return [
                        'plan' => null,
                        'choices' => null,
                        'issue' => $issue,
                        'timing' => $groupTransfer['timing'],
                    ];
                }

                return [
                    'plan' => $plan,
                    'choices' => $this->buildChoices($event, $origin, $people, $hasTicket, $departureFrom, $returnBy, $budget, null, null, null, 0, 0, true, $carrierService, $groupTransfer, $transferStop),
                    'issue' => null,
                ];
            }

            return [
                'plan' => null,
                'choices' => null,
                'issue' => [
                    'code' => 'NO_ROUTE',
                    'message' => 'Нет подходящего маршрута.',
                ],
            ];
        }

        $chosenDeparture = $selectedDeparture ?? $ctx['validDepartures'][array_key_last($ctx['validDepartures'])];
        if (!in_array($chosenDeparture, $ctx['validDepartures'], true)) {
            throw BadRequestException::forField('departure', 'Указанный рейс недоступен.');
        }

        $chosenNights = $selectedNights ?? ($ctx['eveningTiming']['margin'] >= 0 ? 0 : 1);
        if ($chosenNights < 0 || $chosenNights > 2) {
            throw BadRequestException::forField('nights', 'Допустимо от 0 до 2 ночей.');
        }

        $availableReturnsForNights = $ctx['cityRoute']->returns[$chosenNights] ?? [];
        $chosenReturnDeparture = $selectedReturnDeparture ?? $this->defaultReturnDeparture($ctx['cityRoute'], $chosenNights);
        if (!in_array($chosenReturnDeparture, $availableReturnsForNights, true)) {
            throw BadRequestException::forField('returnDeparture', 'Указанный обратный рейс недоступен.');
        }

        $chosenHotel = $selectedHotel ?? 0;
        if ($chosenHotel < 0 || $chosenHotel >= count($ctx['cityRoute']->hotels)) {
            throw BadRequestException::forField('hotel', 'Указанный отель не найден.');
        }

        if ($hasExplicitOrdinary) {
            $eval = $this->evaluateOrdinaryOption($event, $origin, $people, $hasTicket, $ctx, $chosenDeparture, $chosenReturnDeparture, $chosenNights, $chosenHotel, $departureFrom, $returnBy, $budget);
            if ($eval['issue'] !== null) {
                return [
                    'plan' => null,
                    'choices' => null,
                    'issue' => $eval['issue'],
                    'timing' => $eval['timing'],
                ];
            }

            return [
                'plan' => $eval['plan'],
                'choices' => $this->buildChoices($event, $origin, $people, $hasTicket, $departureFrom, $returnBy, $budget, $ctx, $chosenDeparture, $chosenReturnDeparture, $chosenNights, $chosenHotel, false, $carrierService, $groupTransfer, $transferStop),
                'issue' => null,
            ];
        }

        // Automatic selection between ordinary and confirmed transfer
        $eval = $this->evaluateOrdinaryOption($event, $origin, $people, $hasTicket, $ctx, $chosenDeparture, $chosenReturnDeparture, $chosenNights, $chosenHotel, $departureFrom, $returnBy, $budget);
        $ordinaryPlan = $eval['issue'] === null ? $eval['plan'] : null;

        if ($transferStop !== null) {
            $transferPlan = $this->buildTransferPlan($event, $origin, $people, $hasTicket, (int) $carrierService->price, $groupTransfer, $transferStop);
            $transferIssue = $this->checkPlanConstraints(
                substr($transferPlan['route']['startAt'], 0, 10),
                $transferPlan['returnDate'],
                $transferPlan['totalPrice'],
                $departureFrom,
                $returnBy,
                $budget,
            );

            if ($transferIssue === null && ($ordinaryPlan === null || $transferPlan['totalPrice'] < $ordinaryPlan['totalPrice'])) {
                return [
                    'plan' => $transferPlan,
                    'choices' => $this->buildChoices($event, $origin, $people, $hasTicket, $departureFrom, $returnBy, $budget, $ctx, $chosenDeparture, $this->defaultReturnDeparture($ctx['cityRoute'], 0), 0, 0, true, $carrierService, $groupTransfer, $transferStop),
                    'issue' => null,
                ];
            }
        }

        if ($ordinaryPlan !== null) {
            return [
                'plan' => $ordinaryPlan,
                'choices' => $this->buildChoices($event, $origin, $people, $hasTicket, $departureFrom, $returnBy, $budget, $ctx, $chosenDeparture, $chosenReturnDeparture, $chosenNights, $chosenHotel, false, $carrierService, $groupTransfer, $transferStop),
                'issue' => null,
            ];
        }

        return [
            'plan' => null,
            'choices' => null,
            'issue' => $eval['issue'],
            'timing' => $eval['timing'],
        ];
    }

    /**
     * @param array{service?: mixed, departure?: mixed, returnDeparture?: mixed, nights?: mixed, hotel?: mixed}|null $options
     * @param array<string, mixed>|null $groupTransfer
     * @return array<string, mixed>
     */
    public function calculateForBooking(
        Event $event,
        string $origin,
        int $people,
        bool $hasTicket,
        ?int $budget,
        ?array $options,
        ?int $fare,
        ?CityRoute $cityRoute,
        int $connection,
        ?int $nevyanskDuration,
        ?int $venueTransfer,
        CarrierService $carrierService,
        ?array $groupTransfer,
    ): array {
        if ($this->hasIncompleteEventData($event)) {
            throw BadRequestException::forField('options', 'Недостаточно данных о событии для оформления.');
        }

        if ($origin === $event->city) {
            if ($hasTicket) {
                throw BadRequestException::forField('hasTicket', 'Нельзя оформить поездку в своём городе, если билет уже куплен.');
            }
            if ($options !== null) {
                throw BadRequestException::forField('options', 'Для поездки в своём городе options должен быть null.');
            }

            $plan = $this->buildSameCityPlan($event, $origin, $people, false);
            if ($budget !== null && $plan['totalPrice'] > $budget) {
                $excess = $plan['totalPrice'] - $budget;
                throw BadRequestException::forField('budget', 'Поездка выходит за рамки бюджета. Не хватает ' . $this->formatRubles($excess) . '.');
            }

            return $plan;
        }

        if ($options === null) {
            throw BadRequestException::forField('options', 'Не переданы параметры поездки.');
        }

        $service = $options['service'] ?? null;
        $departure = $options['departure'] ?? null;
        $returnDeparture = $options['returnDeparture'] ?? null;
        $nights = $options['nights'] ?? null;
        $hotel = $options['hotel'] ?? null;

        if ($service === 'transfer') {
            if ($carrierService->status !== CarrierService::STATUS_CONFIRMED || $carrierService->price === null || $groupTransfer === null) {
                throw BadRequestException::forField('service', 'Этот рейс недоступен. Обновите расчёт поездки.');
            }

            $stop = $this->findStopInGroupTransfer($groupTransfer, $origin);
            if ($stop === null) {
                throw BadRequestException::forField('service', 'Этот рейс недоступен. Обновите расчёт поездки.');
            }

            $expectedDep = substr((string) $stop['pickupAt'], 11, 5);
            if (!is_string($departure) || $departure !== $expectedDep) {
                throw BadRequestException::forField('departure', 'Указано неверное время посадки на трансфер.');
            }
            if (!is_int($nights) || $nights !== 0) {
                throw BadRequestException::forField('nights', 'Для трансфера ночёвка недоступна.');
            }
            if (!is_int($hotel) || $hotel !== 0) {
                throw BadRequestException::forField('hotel', 'Для трансфера выбор отеля недоступен.');
            }

            $plan = $this->buildTransferPlan($event, $origin, $people, $hasTicket, $carrierService->price, $groupTransfer, $stop);
            if ($budget !== null && $plan['totalPrice'] > $budget) {
                $excess = $plan['totalPrice'] - $budget;
                throw BadRequestException::forField('budget', 'Поездка выходит за рамки бюджета. Не хватает ' . $this->formatRubles($excess) . '.');
            }

            return $plan;
        }

        if ($service !== null) {
            throw BadRequestException::forField('service', 'Неизвестный тип перевозки.');
        }

        if ($fare === null || $cityRoute === null) {
            throw BadRequestException::forField('options', 'Нет подходящего маршрута.');
        }

        $ctx = $this->buildOrdinaryContext($event, $origin, $fare, $cityRoute, $connection, $nevyanskDuration, $venueTransfer, $carrierService->delay);
        if (!is_string($departure) || !in_array($departure, $ctx['validDepartures'], true)) {
            throw BadRequestException::forField('departure', 'Указанный рейс недоступен.');
        }
        if (!is_int($nights) || $nights < 0 || $nights > 2) {
            throw BadRequestException::forField('nights', 'Допустимо от 0 до 2 ночей.');
        }
        $availableReturns = $cityRoute->returns[$nights] ?? [];
        $resolvedReturnDeparture = $returnDeparture ?? $this->defaultReturnDeparture($cityRoute, $nights);
        if (!is_string($resolvedReturnDeparture) || !in_array($resolvedReturnDeparture, $availableReturns, true)) {
            throw BadRequestException::forField('returnDeparture', 'Указанный обратный рейс недоступен.');
        }
        if (!is_int($hotel) || $hotel < 0 || $hotel >= count($ctx['cityRoute']->hotels)) {
            throw BadRequestException::forField('hotel', 'Указанный отель не найден.');
        }

        $eval = $this->evaluateOrdinaryOption($event, $origin, $people, $hasTicket, $ctx, $departure, $resolvedReturnDeparture, $nights, $hotel, null, null, $budget);
        if ($eval['issue'] !== null) {
            $field = $eval['issue']['code'] === 'OVER_BUDGET' ? 'budget' : 'options';
            throw BadRequestException::forField($field, (string) $eval['issue']['message']);
        }

        return $eval['plan'];
    }

    private function hasIncompleteEventData(Event $event): bool
    {
        return trim($event->venue) === '' || trim($event->time) === '' || trim($event->endTime) === '';
    }

    private function fitsWeekend(string $startDate, string $returnDate): bool
    {
        $startDt = new \DateTimeImmutable($startDate);
        $dow = (int) $startDt->format('N');
        if ($dow < 5) {
            return false;
        }
        $sunday = $startDt->modify(sprintf('+%d days', 7 - $dow))->format('Y-m-d');

        return $returnDate <= $sunday;
    }

    private function defaultReturnDeparture(CityRoute $cityRoute, int $nights): string
    {
        $list = $cityRoute->returns[$nights] ?? [];
        if ($list === []) {
            return '00:00';
        }

        return $nights === 0 ? $list[array_key_last($list)] : $list[0];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildSameCityPlan(Event $event, string $origin, int $people, bool $hasTicket): array
    {
        return [
            'origin' => $origin,
            'people' => $people,
            'hasTicket' => $hasTicket,
            'route' => null,
            'transportPrice' => 0,
            'accommodationPrice' => 0,
            'returnDate' => $event->date,
            'totalPrice' => ($hasTicket ? 0 : $event->price) * $people,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function buildOrdinaryContext(
        Event $event,
        string $origin,
        int $fare,
        CityRoute $cityRoute,
        int $connection,
        ?int $nevyanskDuration,
        ?int $venueTransfer,
        int $delay,
    ): array {
        $duration = ($origin === 'Невьянск' && $nevyanskDuration !== null) ? $nevyanskDuration : $cityRoute->duration;
        $transfer = $venueTransfer ?? $cityRoute->transfer;
        $boarding = $cityRoute->boarding;
        $effectiveConnection = $cityRoute->mode === 'Самолёт' ? $connection : 0;

        $eventStart = new \DateTimeImmutable(sprintf('%s %s', $event->date, $event->time));
        $eventEnd = new \DateTimeImmutable(sprintf('%s %s', $event->date, $event->endTime));
        if ($event->endTime < $event->time) {
            $eventEnd = $eventEnd->modify('+1 day');
        }
        $actualEventEnd = $eventEnd->modify(sprintf('+%d minutes', $delay));

        $offsetMod = $cityRoute->offset >= 0 ? "+{$cityRoute->offset} minutes" : "{$cityRoute->offset} minutes";
        $latestEntry = $eventStart->modify(sprintf('-%d minutes', self::ENTRY_MINUTES));

        $validDepartures = [];
        foreach ($cityRoute->departures as $depTime) {
            $depAt = new \DateTimeImmutable(sprintf('%s %s', $event->date, $depTime));
            $arrivalAt = $depAt->modify(sprintf('+%d minutes', $duration))->modify($offsetMod);
            $atVenue = $arrivalAt->modify(sprintf('+%d minutes', $transfer));
            if ($atVenue <= $latestEntry) {
                $validDepartures[] = $depTime;
            }
        }

        $eveningTime = $this->defaultReturnDeparture($cityRoute, 0);
        $eveningTiming = $this->computeEveningTiming($event->date, $eveningTime, $actualEventEnd, $delay, $transfer, $boarding);

        return [
            'fare' => $fare,
            'cityRoute' => $cityRoute,
            'duration' => $duration,
            'transfer' => $transfer,
            'boarding' => $boarding,
            'connection' => $effectiveConnection,
            'actualEventEnd' => $actualEventEnd,
            'delay' => $delay,
            'validDepartures' => $validDepartures,
            'eveningTime' => $eveningTime,
            'eveningTiming' => $eveningTiming,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function computeEveningTiming(
        string $eventDate,
        string $eveningTime,
        \DateTimeImmutable $actualEventEnd,
        int $delay,
        int $transfer,
        int $boarding,
    ): array {
        $eveningDep = new \DateTimeImmutable(sprintf('%s %s', $eventDate, $eveningTime));
        $required = self::EXIT_MINUTES + $transfer + $boarding;
        $earliest = $actualEventEnd->modify(sprintf('+%d minutes', $required));
        $available = (int) (($eveningDep->getTimestamp() - $actualEventEnd->getTimestamp()) / 60);
        $margin = $available - $required;

        return [
            'endAt' => $actualEventEnd->format('Y-m-d\TH:i'),
            'delay' => $delay,
            'exit' => self::EXIT_MINUTES,
            'transfer' => $transfer,
            'boarding' => $boarding,
            'required' => $required,
            'earliest' => $earliest->format('Y-m-d\TH:i'),
            'departure' => $eveningDep->format('Y-m-d\TH:i'),
            'available' => $available,
            'margin' => $margin,
        ];
    }

    /**
     * @param array<string, mixed> $ctx
     * @return array{plan: array<string, mixed>|null, issue: array<string, mixed>|null, timing: array<string, mixed>}
     */
    private function evaluateOrdinaryOption(
        Event $event,
        string $origin,
        int $people,
        bool $hasTicket,
        array $ctx,
        string $departure,
        string $returnDeparture,
        int $nights,
        int $hotel,
        ?string $departureFrom,
        ?string $returnBy,
        ?int $budget,
    ): array {
        $timing = $nights === 0
            ? $this->computeEveningTiming($event->date, $returnDeparture, $ctx['actualEventEnd'], (int) $ctx['delay'], (int) $ctx['transfer'], (int) $ctx['boarding'])
            : $ctx['eveningTiming'];

        if ($nights === 0 && $timing['margin'] < 0) {
            return [
                'plan' => null,
                'issue' => [
                    'code' => 'MISSED_RETURN',
                    'message' => sprintf('Не хватает %d мин до рейса в %s', abs((int) $timing['margin']), $returnDeparture),
                ],
                'timing' => $timing,
            ];
        }

        $plan = $this->buildOrdinaryPlan($event, $origin, $people, $hasTicket, $ctx, $departure, $returnDeparture, $nights, $hotel);
        $issue = $this->checkPlanConstraints(
            substr($plan['route']['startAt'], 0, 10),
            $plan['returnDate'],
            $plan['totalPrice'],
            $departureFrom,
            $returnBy,
            $budget,
        );

        return [
            'plan' => $issue === null ? $plan : null,
            'issue' => $issue,
            'timing' => $timing,
        ];
    }

    /**
     * @param array<string, mixed> $ctx
     * @return array<string, mixed>
     */
    private function buildOrdinaryPlan(
        Event $event,
        string $origin,
        int $people,
        bool $hasTicket,
        array $ctx,
        string $departure,
        string $returnDeparture,
        int $nights,
        int $hotelIndex,
    ): array {
        /** @var CityRoute $cityRoute */
        $cityRoute = $ctx['cityRoute'];
        $fare = (int) $ctx['fare'];
        $duration = (int) $ctx['duration'];
        $transfer = (int) $ctx['transfer'];
        $boarding = (int) $ctx['boarding'];
        $connection = (int) $ctx['connection'];
        /** @var \DateTimeImmutable $actualEventEnd */
        $actualEventEnd = $ctx['actualEventEnd'];

        $offsetMod = $cityRoute->offset >= 0 ? "+{$cityRoute->offset} minutes" : "{$cityRoute->offset} minutes";
        $minusOffset = -$cityRoute->offset;
        $minusOffsetMod = $minusOffset >= 0 ? "+{$minusOffset} minutes" : "{$minusOffset} minutes";

        $outboundDep = new \DateTimeImmutable(sprintf('%s %s', $event->date, $departure));
        $outboundArr = $outboundDep->modify(sprintf('+%d minutes', $duration))->modify($offsetMod);
        $atVenue = $outboundArr->modify(sprintf('+%d minutes', $transfer));
        $startAt = $connection > 0
            ? $outboundDep->modify(sprintf('-%d minutes', $connection + $boarding))
            : $outboundDep;

        $returnDateObj = (new \DateTimeImmutable($event->date))->modify(sprintf('+%d days', $nights));
        $inboundDep = new \DateTimeImmutable(sprintf('%s %s', $returnDateObj->format('Y-m-d'), $returnDeparture));
        $inboundArr = $inboundDep->modify(sprintf('+%d minutes', $duration))->modify($minusOffsetMod);
        $homeAt = $connection > 0
            ? $inboundArr->modify(sprintf('+%d minutes', self::AIRPORT_TRANSFER_RETURN_MINUTES + $connection))
            : $inboundArr;

        $outboundPrice = (int) (ceil($fare / 20) * 10);
        $inboundPrice = $fare - $outboundPrice;

        $stay = null;
        $accommodationPrice = 0;
        if ($nights > 0) {
            $hotelObj = $cityRoute->hotels[$hotelIndex];
            $checkIn = $actualEventEnd->modify(sprintf('+%d minutes', self::EXIT_MINUTES + $hotelObj['walk']));
            $checkOutCandidate = $inboundDep->modify(sprintf('-%d minutes', $transfer + $boarding + self::CHECKOUT_BUFFER_MINUTES));
            $noon = new \DateTimeImmutable(sprintf('%s 12:00', $returnDateObj->format('Y-m-d')));
            $checkOut = $checkOutCandidate < $noon ? $checkOutCandidate : $noon;

            $stay = [
                'name' => $hotelObj['name'],
                'rate' => $hotelObj['rate'],
                'walk' => $hotelObj['walk'],
                'checkIn' => $checkIn->format('Y-m-d\TH:i'),
                'checkOut' => $checkOut->format('Y-m-d\TH:i'),
            ];
            $accommodationPrice = $hotelObj['rate'] * $nights;
        }

        $ticketPrice = $hasTicket ? 0 : $event->price;
        $totalPrice = ($ticketPrice + $fare + $accommodationPrice) * $people;

        $timing = $nights === 0
            ? $this->computeEveningTiming($event->date, $returnDeparture, $actualEventEnd, (int) $ctx['delay'], $transfer, $boarding)
            : $ctx['eveningTiming'];

        return [
            'origin' => $origin,
            'people' => $people,
            'hasTicket' => $hasTicket,
            'route' => [
                'options' => [
                    'departure' => $departure,
                    'returnDeparture' => $returnDeparture,
                    'nights' => $nights,
                    'hotel' => $hotelIndex,
                ],
                'mode' => $cityRoute->mode,
                'terminal' => $cityRoute->terminal,
                'originTerminal' => $this->resolveOriginTerminal($origin, $cityRoute->mode),
                'duration' => $duration,
                'connection' => $connection,
                'transfer' => $transfer,
                'boarding' => $boarding,
                'startAt' => $startAt->format('Y-m-d\TH:i'),
                'outbound' => [
                    'departure' => $outboundDep->format('Y-m-d\TH:i'),
                    'arrival' => $outboundArr->format('Y-m-d\TH:i'),
                    'price' => $outboundPrice,
                ],
                'atVenue' => $atVenue->format('Y-m-d\TH:i'),
                'inbound' => [
                    'departure' => $inboundDep->format('Y-m-d\TH:i'),
                    'arrival' => $inboundArr->format('Y-m-d\TH:i'),
                    'price' => $inboundPrice,
                ],
                'homeAt' => $homeAt->format('Y-m-d\TH:i'),
                'eveningDeparture' => $nights === 0 ? $returnDeparture : $ctx['eveningTime'],
                'eveningMargin' => $timing['margin'],
                'timing' => $timing,
                'entry' => self::ENTRY_MINUTES,
                'stay' => $stay,
            ],
            'transportPrice' => $fare,
            'accommodationPrice' => $accommodationPrice,
            'returnDate' => $homeAt->format('Y-m-d'),
            'totalPrice' => $totalPrice,
        ];
    }

    /**
     * @param array<string, mixed> $groupTransfer
     * @param array<string, mixed> $stop
     * @return array<string, mixed>
     */
    private function buildTransferPlan(
        Event $event,
        string $origin,
        int $people,
        bool $hasTicket,
        int $transferPrice,
        array $groupTransfer,
        array $stop,
    ): array {
        $pickupAt = (string) $stop['pickupAt'];
        $homeAt = (string) $stop['homeAt'];
        $atVenue = (string) $groupTransfer['atVenue'];
        $fromVenue = (string) $groupTransfer['fromVenue'];
        $timing = $groupTransfer['timing'];
        $departureTime = substr($pickupAt, 11, 5);

        $outboundPrice = (int) ceil($transferPrice / 2);
        $inboundPrice = $transferPrice - $outboundPrice;
        $ticketPrice = $hasTicket ? 0 : $event->price;
        $totalPrice = ($ticketPrice + $transferPrice) * $people;

        return [
            'origin' => $origin,
            'people' => $people,
            'hasTicket' => $hasTicket,
            'route' => [
                'options' => [
                    'service' => 'transfer',
                    'departure' => $departureTime,
                    'nights' => 0,
                    'hotel' => 0,
                ],
                'mode' => 'Трансфер',
                'terminal' => $event->venue,
                'originTerminal' => $origin,
                'duration' => (int) $stop['duration'],
                'connection' => 0,
                'transfer' => 0,
                'boarding' => 5,
                'startAt' => $pickupAt,
                'outbound' => [
                    'departure' => $pickupAt,
                    'arrival' => $atVenue,
                    'price' => $outboundPrice,
                ],
                'atVenue' => $atVenue,
                'inbound' => [
                    'departure' => $fromVenue,
                    'arrival' => $homeAt,
                    'price' => $inboundPrice,
                ],
                'homeAt' => $homeAt,
                'eveningDeparture' => substr($fromVenue, 11, 5),
                'eveningMargin' => $timing['margin'],
                'timing' => $timing,
                'entry' => self::ENTRY_MINUTES,
                'stay' => null,
            ],
            'transportPrice' => $transferPrice,
            'accommodationPrice' => 0,
            'returnDate' => substr($homeAt, 0, 10),
            'totalPrice' => $totalPrice,
        ];
    }

    /**
     * @param array<string, mixed>|null $ctx
     * @param array<string, mixed>|null $groupTransfer
     * @param array<string, mixed>|null $transferStop
     * @return array{departures: list<string>, returns: list<string>, formats: list<array<string, mixed>>, hotels: list<array<string, mixed>>}
     */
    private function buildChoices(
        Event $event,
        string $origin,
        int $people,
        bool $hasTicket,
        ?string $departureFrom,
        ?string $returnBy,
        ?int $budget,
        ?array $ctx,
        ?string $chosenDeparture,
        ?string $chosenReturnDeparture,
        int $chosenNights,
        int $chosenHotel,
        bool $isTransferSelected,
        CarrierService $carrierService,
        ?array $groupTransfer,
        ?array $transferStop,
    ): array {
        $departures = $ctx !== null ? $ctx['validDepartures'] : [];
        $returns = [];
        $formats = [];

        if ($ctx !== null && $chosenDeparture !== null) {
            /** @var CityRoute $cityRoute */
            $cityRoute = $ctx['cityRoute'];
            if (!$isTransferSelected) {
                foreach ($cityRoute->returns[$chosenNights] ?? [] as $retTime) {
                    $evalRet = $this->evaluateOrdinaryOption($event, $origin, $people, $hasTicket, $ctx, $chosenDeparture, $retTime, $chosenNights, $chosenHotel, $departureFrom, $returnBy, $budget);
                    if ($evalRet['issue'] === null) {
                        $returns[] = $retTime;
                    }
                }
            }

            for ($n = 0; $n <= 2; $n++) {
                $retForFormat = ($n === $chosenNights && $chosenReturnDeparture !== null)
                    ? $chosenReturnDeparture
                    : $this->defaultReturnDeparture($cityRoute, $n);
                $eval = $this->evaluateOrdinaryOption($event, $origin, $people, $hasTicket, $ctx, $chosenDeparture, $retForFormat, $n, $chosenHotel, $departureFrom, $returnBy, $budget);
                $formats[] = [
                    'nights' => $n,
                    'options' => [
                        'departure' => $chosenDeparture,
                        'returnDeparture' => $retForFormat,
                        'nights' => $n,
                        'hotel' => $chosenHotel,
                    ],
                    'issue' => $eval['issue'],
                    'homeAt' => $eval['plan'] !== null ? $eval['plan']['route']['homeAt'] : null,
                    'totalPrice' => $eval['plan'] !== null ? $eval['plan']['totalPrice'] : null,
                ];
            }
        }

        if ($transferStop !== null && $groupTransfer !== null && $carrierService->price !== null) {
            $transferPlan = $this->buildTransferPlan($event, $origin, $people, $hasTicket, $carrierService->price, $groupTransfer, $transferStop);
            $transferIssue = $this->checkPlanConstraints(
                substr($transferPlan['route']['startAt'], 0, 10),
                $transferPlan['returnDate'],
                $transferPlan['totalPrice'],
                $departureFrom,
                $returnBy,
                $budget,
            );

            $formats[] = [
                'nights' => 0,
                'options' => [
                    'service' => 'transfer',
                    'departure' => substr((string) $transferStop['pickupAt'], 11, 5),
                    'nights' => 0,
                    'hotel' => 0,
                ],
                'issue' => $transferIssue,
                'homeAt' => $transferIssue === null ? $transferPlan['route']['homeAt'] : null,
                'totalPrice' => $transferIssue === null ? $transferPlan['totalPrice'] : null,
            ];
        }

        $hotels = [];
        if ($ctx !== null && $chosenNights > 0 && $chosenDeparture !== null) {
            /** @var CityRoute $cityRoute */
            $cityRoute = $ctx['cityRoute'];
            $retForHotels = $chosenReturnDeparture ?? $this->defaultReturnDeparture($cityRoute, $chosenNights);
            foreach ($cityRoute->hotels as $idx => $hotelObj) {
                $eval = $this->evaluateOrdinaryOption($event, $origin, $people, $hasTicket, $ctx, $chosenDeparture, $retForHotels, $chosenNights, $idx, $departureFrom, $returnBy, $budget);
                $hotels[] = [
                    'name' => $hotelObj['name'],
                    'rate' => $hotelObj['rate'],
                    'walk' => $hotelObj['walk'],
                    'issue' => $eval['issue'],
                ];
            }
        }

        return [
            'departures' => $departures,
            'returns' => $returns,
            'formats' => $formats,
            'hotels' => $hotels,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function checkPlanConstraints(
        string $startDate,
        string $returnDate,
        int $totalPrice,
        ?string $departureFrom,
        ?string $returnBy,
        ?int $budget,
    ): ?array {
        if ($departureFrom !== null && $startDate < $departureFrom) {
            return [
                'code' => 'DEPARTURE_TOO_EARLY',
                'message' => 'Выезд раньше выбранной даты отправления.',
            ];
        }

        if ($returnBy !== null && $returnDate > $returnBy) {
            return [
                'code' => 'RETURN_TOO_LATE',
                'message' => 'Возвращение позже выбранной даты возврата.',
            ];
        }

        if ($budget !== null && $totalPrice > $budget) {
            $excess = $totalPrice - $budget;

            return [
                'code' => 'OVER_BUDGET',
                'excess' => $excess,
                'message' => 'Поездка выходит за рамки бюджета. Не хватает ' . $this->formatRubles($excess) . '.',
            ];
        }

        return null;
    }

    /**
     * @param array<string, mixed> $groupTransfer
     * @return array<string, mixed>|null
     */
    private function findStopInGroupTransfer(array $groupTransfer, string $origin): ?array
    {
        foreach ($groupTransfer['stops'] as $stop) {
            if ($stop['city'] === $origin) {
                return $stop;
            }
        }

        return null;
    }

    private function resolveOriginTerminal(string $origin, string $mode): string
    {
        if ($mode === 'Самолёт') {
            return 'Аэропорт Кольцово';
        }

        return match ($origin) {
            'Екатеринбург' => 'Северный автовокзал',
            'Нижний Тагил' => 'Нижний Тагил, автовокзал',
            'Невьянск' => 'Невьянск, автовокзал',
            default => $origin . ', автовокзал',
        };
    }

    private function formatRubles(int $amount): string
    {
        return number_format($amount, 0, '', "\u{00A0}") . ' ₽';
    }
}
