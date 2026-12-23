<?php

declare(strict_types=1);

namespace App\Application\Events\Domain\Model;

final readonly class Event
{
    public function __construct(
        public string $id,
        public string $title,
        public string $category,
        public string $city,
        public string $venue,
        public string $date,
        public string $time,
        public string $endTime,
        public int $price,
        public ?int $oldPrice,
        public string $imageUrl,
        public ?string $sport = null,
        public ?string $suggestedOrigin = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $data = [
            'id' => $this->id,
            'title' => $this->title,
        ];

        if ($this->suggestedOrigin !== null) {
            $data['suggestedOrigin'] = $this->suggestedOrigin;
        }

        if ($this->sport !== null) {
            $data['sport'] = $this->sport;
        }

        $data['category'] = $this->category;
        $data['city'] = $this->city;
        $data['venue'] = $this->venue;
        $data['time'] = $this->time;
        $data['price'] = $this->price;

        if ($this->oldPrice !== null) {
            $data['oldPrice'] = $this->oldPrice;
        }

        $data['imageUrl'] = $this->imageUrl;
        $data['endTime'] = $this->endTime;
        $data['date'] = $this->date;

        return $data;
    }
}
