<?php

declare(strict_types=1);

namespace App\Application\Events\Domain\Service;

use App\Application\Events\Domain\Model\CarrierService;
use App\Application\Events\Domain\Model\Event;
use App\Application\Events\Domain\Model\TransferRequest;
use App\Application\Events\Domain\Model\TransferStop;

final class TransferScheduleCalculator
{
    private const int MAX_STOP_DURATION_MINUTES = 1440;

    /**
     * @param list<TransferStop> $stops
     * @param array<string, int> $requestedByCity
     * @return array<string, mixed>|null
     */
    public function buildGroupTransfer(
        Event $event,
        array $stops,
        CarrierService $carrierService,
        array $requestedByCity,
        ?TransferRequest $myRequest,
        int $cityOffsetMinutes,
        ?string $filterOrigin = null,
    ): ?array {
        $validStops = array_values(array_filter(
            $stops,
            static fn (TransferStop $stop): bool => $stop->duration > 0 && $stop->duration <= self::MAX_STOP_DURATION_MINUTES,
        ));

        if ($validStops === []) {
            return null;
        }

        if ($filterOrigin !== null) {
            if ($filterOrigin === $event->city) {
                return null;
            }

            $originFound = false;
            foreach ($validStops as $stop) {
                if ($stop->city === $filterOrigin) {
                    $originFound = true;
                    break;
                }
            }

            if (!$originFound) {
                return null;
            }
        }

        $eventStart = new \DateTimeImmutable(sprintf('%s %s', $event->date, $event->time));
        $eventEnd = new \DateTimeImmutable(sprintf('%s %s', $event->date, $event->endTime));
        if ($event->endTime < $event->time) {
            $eventEnd = $eventEnd->modify('+1 day');
        }

        $delay = $carrierService->delay;
        $actualEnd = $eventEnd->modify(sprintf('+%d minutes', $delay));
        $atVenue = $eventStart->modify('-45 minutes');

        $exit = 10;
        $transfer = 5;
        $boarding = 5;
        $required = $exit + $transfer + $boarding;

        $earliest = $actualEnd->modify(sprintf('+%d minutes', $required));
        $plannedFromVenue = $eventEnd->modify('+30 minutes');
        $earliestPlusFive = $earliest->modify('+5 minutes');
        $fromVenue = $plannedFromVenue > $earliestPlusFive ? $plannedFromVenue : $earliestPlusFive;

        $available = (int) (($fromVenue->getTimestamp() - $actualEnd->getTimestamp()) / 60);
        $margin = $available - $required;

        $minusOffset = -$cityOffsetMinutes;
        $offsetModifier = $minusOffset >= 0 ? "+{$minusOffset} minutes" : "{$minusOffset} minutes";

        $stopsPayload = [];
        foreach ($validStops as $stop) {
            $pickupAt = $atVenue
                ->modify(sprintf('-%d minutes', $stop->duration))
                ->modify($offsetModifier);

            $homeAt = $fromVenue
                ->modify(sprintf('+%d minutes', $stop->duration))
                ->modify($offsetModifier);

            $stopsPayload[] = [
                'city' => $stop->city,
                'duration' => $stop->duration,
                'passengers' => $stop->initialPassengers + ($requestedByCity[$stop->city] ?? 0),
                'pickupAt' => $pickupAt->format('Y-m-d\TH:i'),
                'homeAt' => $homeAt->format('Y-m-d\TH:i'),
            ];
        }

        return [
            'status' => $carrierService->status,
            'price' => $carrierService->status === CarrierService::STATUS_CONFIRMED ? $carrierService->price : null,
            'minPassengers' => $carrierService->minPassengers,
            'estimatedPrice' => $carrierService->estimatedPrice,
            'decisionBy' => $carrierService->decisionBy,
            'timing' => [
                'endAt' => $actualEnd->format('Y-m-d\TH:i'),
                'delay' => $delay,
                'exit' => $exit,
                'transfer' => $transfer,
                'boarding' => $boarding,
                'required' => $required,
                'earliest' => $earliest->format('Y-m-d\TH:i'),
                'departure' => $fromVenue->format('Y-m-d\TH:i'),
                'available' => $available,
                'margin' => $margin,
            ],
            'atVenue' => $atVenue->format('Y-m-d\TH:i'),
            'fromVenue' => $fromVenue->format('Y-m-d\TH:i'),
            'stops' => $stopsPayload,
            'myRequest' => $myRequest !== null ? [
                'city' => $myRequest->city,
                'people' => $myRequest->people,
            ] : null,
        ];
    }
}
