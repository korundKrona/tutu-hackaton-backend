<?php

declare(strict_types=1);

namespace App\Application\Events\UseCase;

use App\Application\Events\Domain\Service\TransferScheduleCalculator;
use App\Application\Events\Exception\BadRequestException;
use App\Application\Events\Exception\NotFoundException;
use App\Application\Events\Port\Outbound\CarrierServiceRepositoryInterface;
use App\Application\Events\Port\Outbound\EventCatalogRepositoryInterface;
use App\Application\Events\Port\Outbound\TransferRequestRepositoryInterface;

final readonly class DeleteTransferRequestUseCase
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
    public function execute(string $eventId, ?string $sessionId): array
    {
        $event = $this->catalogRepository->findEventById($eventId);
        if ($event === null) {
            throw new NotFoundException('Мероприятие не найдено.');
        }

        if ($sessionId !== null && $sessionId !== '') {
            $this->transferRequestRepository->delete($sessionId, $event->id, $event->date);
        }

        $stops = $this->catalogRepository->findTransferStops($event->id);
        $carrierService = $this->carrierServiceRepository->findForEvent($event->id, $event->date);
        $requestedByCity = $this->transferRequestRepository->sumPeopleByCityForEvent($event->id, $event->date);
        $cityRoute = $this->catalogRepository->findCityRoute($event->city);
        $offset = $cityRoute?->offset ?? 0;

        $groupTransfer = $this->transferScheduleCalculator->buildGroupTransfer(
            $event,
            $stops,
            $carrierService,
            $requestedByCity,
            null,
            $offset,
            null,
        );

        if ($groupTransfer === null) {
            throw BadRequestException::forField('eventId', 'Трансфер для этого мероприятия недоступен.');
        }

        return $groupTransfer;
    }
}
