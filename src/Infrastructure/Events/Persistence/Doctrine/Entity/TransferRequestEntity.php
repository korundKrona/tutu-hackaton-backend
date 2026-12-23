<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Persistence\Doctrine\Entity;

use App\Application\Events\Domain\Model\TransferRequest;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'transfer_requests')]
#[ORM\UniqueConstraint(name: 'uniq_transfer_req_session_event_date', columns: ['session_id', 'event_id', 'event_date'])]
#[ORM\Index(name: 'idx_transfer_req_event_date', columns: ['event_id', 'event_date'])]
#[ORM\Index(name: 'idx_transfer_req_session', columns: ['session_id'])]
class TransferRequestEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'session_id', type: 'string', length: 36)]
    private string $sessionId;

    #[ORM\Column(name: 'event_id', type: 'string', length: 64)]
    private string $eventId;

    #[ORM\Column(name: 'event_date', type: 'string', length: 10)]
    private string $eventDate;

    #[ORM\Column(type: 'string', length: 100)]
    private string $city;

    #[ORM\Column(type: 'integer')]
    private int $people;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $updatedAt;

    public function __construct(
        string $sessionId,
        string $eventId,
        string $eventDate,
        string $city,
        int $people,
    ) {
        $now = new \DateTimeImmutable();
        $this->sessionId = $sessionId;
        $this->eventId = $eventId;
        $this->eventDate = $eventDate;
        $this->city = $city;
        $this->people = $people;
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function update(string $city, int $people): void
    {
        $this->city = $city;
        $this->people = $people;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function toDomain(): TransferRequest
    {
        return new TransferRequest(
            sessionId: $this->sessionId,
            eventId: $this->eventId,
            eventDate: $this->eventDate,
            city: $this->city,
            people: $this->people,
        );
    }
}
