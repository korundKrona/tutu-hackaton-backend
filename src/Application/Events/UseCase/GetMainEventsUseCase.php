<?php

declare(strict_types=1);

namespace App\Application\Events\UseCase;

use App\Application\Events\Domain\Model\Event;
use App\Application\Events\Port\Outbound\EventCatalogRepositoryInterface;

final readonly class GetMainEventsUseCase
{
    public function __construct(
        private EventCatalogRepositoryInterface $catalogRepository,
    ) {
    }

    /**
     * @return array{featuredEvents: list<array<string, mixed>>}
     */
    public function execute(): array
    {
        $events = $this->catalogRepository->findAllFeaturedOrdered();

        return [
            'featuredEvents' => array_map(
                static fn (Event $event): array => $event->toArray(),
                $events,
            ),
        ];
    }
}
