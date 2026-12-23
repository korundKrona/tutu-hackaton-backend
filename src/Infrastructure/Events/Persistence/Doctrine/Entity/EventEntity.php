<?php

declare(strict_types=1);

namespace App\Infrastructure\Events\Persistence\Doctrine\Entity;

use App\Application\Events\Domain\Model\Event;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'events')]
#[ORM\Index(name: 'idx_events_date_time', columns: ['event_date', 'time'])]
#[ORM\Index(name: 'idx_events_sort_order', columns: ['sort_order'])]
class EventEntity
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 64)]
    private string $id;

    #[ORM\Column(type: 'string', length: 255)]
    private string $title;

    #[ORM\Column(type: 'string', length: 32)]
    private string $category;

    #[ORM\Column(type: 'string', length: 100)]
    private string $city;

    #[ORM\Column(type: 'string', length: 255)]
    private string $venue;

    #[ORM\Column(name: 'event_date', type: 'string', length: 10)]
    private string $eventDate;

    #[ORM\Column(type: 'string', length: 5)]
    private string $time;

    #[ORM\Column(name: 'end_time', type: 'string', length: 5)]
    private string $endTime;

    #[ORM\Column(type: 'integer')]
    private int $price;

    #[ORM\Column(name: 'old_price', type: 'integer', nullable: true)]
    private ?int $oldPrice;

    #[ORM\Column(type: 'integer')]
    private int $cover;

    #[ORM\Column(type: 'string', length: 100, nullable: true)]
    private ?string $sport;

    #[ORM\Column(name: 'sort_order', type: 'integer')]
    private int $sortOrder;

    public function __construct(
        string $id,
        string $title,
        string $category,
        string $city,
        string $venue,
        string $eventDate,
        string $time,
        string $endTime,
        int $price,
        ?int $oldPrice,
        int $cover,
        ?string $sport,
        int $sortOrder,
    ) {
        $this->id = $id;
        $this->title = $title;
        $this->category = $category;
        $this->city = $city;
        $this->venue = $venue;
        $this->eventDate = $eventDate;
        $this->time = $time;
        $this->endTime = $endTime;
        $this->price = $price;
        $this->oldPrice = $oldPrice;
        $this->cover = $cover;
        $this->sport = $sport;
        $this->sortOrder = $sortOrder;
    }

    public function updateFromCatalog(
        string $title,
        string $category,
        string $city,
        string $venue,
        string $eventDate,
        string $time,
        string $endTime,
        int $price,
        ?int $oldPrice,
        int $cover,
        ?string $sport,
        int $sortOrder,
    ): void {
        $this->title = $title;
        $this->category = $category;
        $this->city = $city;
        $this->venue = $venue;
        $this->eventDate = $eventDate;
        $this->time = $time;
        $this->endTime = $endTime;
        $this->price = $price;
        $this->oldPrice = $oldPrice;
        $this->cover = $cover;
        $this->sport = $sport;
        $this->sortOrder = $sortOrder;
    }

    public function toDomain(): Event
    {
        return new Event(
            id: $this->id,
            title: $this->title,
            category: $this->category,
            city: $this->city,
            venue: $this->venue,
            date: $this->eventDate,
            time: $this->time,
            endTime: $this->endTime,
            price: $this->price,
            oldPrice: $this->oldPrice,
            cover: $this->cover,
            sport: $this->sport,
        );
    }
}
