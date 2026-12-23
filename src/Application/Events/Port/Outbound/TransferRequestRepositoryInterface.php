<?php

declare(strict_types=1);

namespace App\Application\Events\Port\Outbound;

use App\Application\Events\Domain\Model\TransferRequest;

interface TransferRequestRepositoryInterface
{
    public function upsert(string $sessionId, string $eventId, string $eventDate, string $city, int $people): TransferRequest;

    public function delete(string $sessionId, string $eventId, string $eventDate): void;

    public function findBySessionAndEvent(string $sessionId, string $eventId, string $eventDate): ?TransferRequest;

    /**
     * @return list<TransferRequest>
     */
    public function findBySessionOrderedNewestFirst(string $sessionId): array;

    /**
     * @return array<string, int> city => total requested people across all sessions
     */
    public function sumPeopleByCityForEvent(string $eventId, string $eventDate): array;
}
