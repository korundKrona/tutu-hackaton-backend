<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Persistence\Doctrine\Entity;

use App\Application\Events\Domain\Model\Booking;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'bookings')]
#[ORM\UniqueConstraint(name: 'uniq_bookings_booking_id', columns: ['booking_id'])]
#[ORM\Index(name: 'idx_bookings_session', columns: ['session_id'])]
class BookingEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'booking_id', type: 'string', length: 64)]
    private string $bookingId;

    #[ORM\Column(name: 'session_id', type: 'string', length: 36)]
    private string $sessionId;

    #[ORM\Column(name: 'event_id', type: 'string', length: 64)]
    private string $eventId;

    /** @var array<string, mixed> */
    #[ORM\Column(name: 'event_snapshot', type: 'json')]
    private array $eventSnapshot;

    /** @var array<string, mixed> */
    #[ORM\Column(name: 'plan_snapshot', type: 'json')]
    private array $planSnapshot;

    #[ORM\Column(type: 'integer', nullable: true)]
    private ?int $budget;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private \DateTimeImmutable $createdAt;

    /**
     * @param array<string, mixed> $eventSnapshot
     * @param array<string, mixed> $planSnapshot
     */
    public function __construct(
        string $bookingId,
        string $sessionId,
        string $eventId,
        array $eventSnapshot,
        array $planSnapshot,
        ?int $budget,
    ) {
        $this->bookingId = $bookingId;
        $this->sessionId = $sessionId;
        $this->eventId = $eventId;
        $this->eventSnapshot = $eventSnapshot;
        $this->planSnapshot = $planSnapshot;
        $this->budget = $budget;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function toDomain(): Booking
    {
        return new Booking(
            bookingId: $this->bookingId,
            sessionId: $this->sessionId,
            eventId: $this->eventId,
            eventSnapshot: $this->eventSnapshot,
            planSnapshot: $this->planSnapshot,
            budget: $this->budget,
        );
    }
}
