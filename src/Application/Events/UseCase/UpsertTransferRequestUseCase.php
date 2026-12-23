<?php

declare(strict_types=1);

namespace App\Application\Events\UseCase;

use App\Application\Events\Domain\Model\CarrierService;
use App\Application\Events\Domain\Service\TransferScheduleCalculator;
use App\Application\Events\Exception\BadRequestException;
use App\Application\Events\Exception\NotFoundException;
use App\Application\Events\Port\Outbound\CarrierServiceRepositoryInterface;
use App\Application\Events\Port\Outbound\EventCatalogRepositoryInterface;
use App\Application\Events\Port\Outbound\TransferRequestRepositoryInterface;

final readonly class UpsertTransferRequestUseCase
{
    public function __construct(
        private EventCatalogRepositoryInterface $catalogRepository,
        private CarrierServiceRepositoryInterface $carrierServiceRepository,
        private TransferRequestRepositoryInterface $transferRequestRepository,
        private TransferScheduleCalculator $transferScheduleCalculator,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function execute(string $eventId, string $sessionId, mixed $cityRaw, mixed $peopleRaw): array
    {
        $event = $this->catalogRepository->findEventById($eventId);
        if ($event === null) {
            throw new NotFoundException('Мероприятие не найдено.');
        }

        $carrierService = $this->carrierServiceRepository->findForEvent($event->id, $event->date);
        if ($carrierService->status !== CarrierService::STATUS_COLLECTING) {
            throw BadRequestException::forField('eventId', 'Сбор заявок на трансфер уже закрыт.');
        }

        if (!is_string($cityRaw) || trim($cityRaw) === '') {
            throw BadRequestException::forField('city', 'Укажите остановку.');
        }
        $city = trim($cityRaw);

        if (!is_int($peopleRaw) || $peopleRaw < 1) {
            throw BadRequestException::forField('people', 'Укажите целое положительное число пассажиров.');
        }

        $stops = $this->catalogRepository->findTransferStops($event->id);
        $validStop = false;
        foreach ($stops as $stop) {
            if ($stop->city === $city && $stop->duration > 0 && $stop->duration <= 1440) {
                $validStop = true;
                break;
            }
        }

        if (!$validStop) {
            throw BadRequestException::forField('city', 'Неизвестная остановка для этого мероприятия.');
        }

        $myRequest = $this->transferRequestRepository->upsert(
            $sessionId,
            $event->id,
            $event->date,
            $city,
            $peopleRaw,
        );

        $requestedByCity = $this->transferRequestRepository->sumPeopleByCityForEvent($event->id, $event->date);
        $cityRoute = $this->catalogRepository->findCityRoute($event->city);
        $offset = $cityRoute?->offset ?? 0;

        $groupTransfer = $this->transferScheduleCalculator->buildGroupTransfer(
            $event,
            $stops,
            $carrierService,
            $requestedByCity,
            $myRequest,
            $offset,
            null,
        );

        if ($groupTransfer === null) {
            throw BadRequestException::forField('eventId', 'Трансфер для этого мероприятия недоступен.');
        }

        return $groupTransfer;
    }
}
