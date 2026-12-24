<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Events;

use App\Application\Events\Domain\Model\Booking;
use App\Application\Events\Domain\Model\CarrierService;
use App\Application\Events\Domain\Model\CityRoute;
use App\Application\Events\Domain\Model\Event;
use App\Application\Events\Domain\Model\TransferRequest;
use App\Application\Events\Domain\Model\TransferStop;
use App\Application\Events\Port\Outbound\BookingRepositoryInterface;
use App\Application\Events\Port\Outbound\CarrierServiceRepositoryInterface;
use App\Application\Events\Port\Outbound\EventCatalogRepositoryInterface;
use App\Application\Events\Port\Outbound\TransferRequestRepositoryInterface;

final class InMemoryEventsStorage implements
    EventCatalogRepositoryInterface,
    TransferRequestRepositoryInterface,
    CarrierServiceRepositoryInterface,
    BookingRepositoryInterface
{
    /** @var list<Event> */
    private array $events = [];

    /** @var array<string, array<string, int>> */
    private array $fares = [];

    /** @var array<string, CityRoute> */
    private array $cityRoutes = [];

    /** @var array<string, int> */
    private array $connections = ['Нижний Тагил' => 150, 'Невьянск' => 105, 'Екатеринбург' => 0];

    /** @var array<string, int> */
    private array $nevyanskBus = ['Екатеринбург' => 90, 'Нижний Тагил' => 50];

    /** @var array<string, int> */
    private array $venueTransfers = ['dora' => 20, 'nba-all-star' => 30];

    /** @var array<string, list<TransferStop>> */
    private array $transferStops = [];

    /** @var list<TransferRequest> */
    private array $transferRequests = [];

    /** @var array<string, CarrierService> */
    private array $carrierServices = [];

    /** @var list<Booking> */
    private array $bookings = [];

    public function __construct()
    {
        $rawEvents = [
            ['id' => 'dora', 'title' => 'Дора', 'category' => 'concerts', 'city' => 'Екатеринбург', 'venue' => 'МТС Live Холл', 'date' => '2026-12-26', 'time' => '19:00', 'price' => 1500, 'oldPrice' => 2000, 'imageUrl' => '/api/images/dora.webp', 'endTime' => '21:30', 'sport' => null, 'suggestedOrigin' => null],
            ['id' => 'tagil-fest', 'title' => 'Музыкальный фестиваль «Ритм Тагила»', 'category' => 'festivals', 'city' => 'Нижний Тагил', 'venue' => 'Площадь у Городского дворца молодёжи', 'date' => '2027-01-02', 'time' => '19:00', 'price' => 1200, 'oldPrice' => null, 'imageUrl' => '/api/images/tagil-fest.webp', 'endTime' => '21:00', 'sport' => null, 'suggestedOrigin' => 'Екатеринбург'],
            ['id' => 'el-clasico', 'title' => 'Реал Мадрид — Барселона', 'category' => 'sports', 'city' => 'Стамбул', 'venue' => 'Олимпийский стадион', 'date' => '2026-12-26', 'time' => '19:30', 'price' => 18000, 'oldPrice' => 20000, 'imageUrl' => '/api/images/el-clasico.webp', 'endTime' => '21:30', 'sport' => null, 'suggestedOrigin' => null],
            ['id' => 'formula-1', 'title' => 'Формула-1 в Баку', 'category' => 'sports', 'city' => 'Баку', 'venue' => 'Городская трасса', 'date' => '2027-01-05', 'time' => '15:00', 'price' => 24000, 'oldPrice' => 30000, 'imageUrl' => '/api/images/formula-1.webp', 'endTime' => '17:00', 'sport' => null, 'suggestedOrigin' => null],
            ['id' => 'onerepublic', 'title' => 'OneRepublic', 'category' => 'concerts', 'city' => 'Москва', 'venue' => 'ВТБ Арена', 'date' => '2026-12-29', 'time' => '20:00', 'price' => 1700, 'oldPrice' => 2000, 'imageUrl' => '/api/images/onerepublic.webp', 'endTime' => '22:30', 'sport' => null, 'suggestedOrigin' => null],
            ['id' => 'nba-all-star', 'title' => 'Автомобилист — Ак Барс', 'sport' => 'Хоккей', 'category' => 'sports', 'city' => 'Екатеринбург', 'venue' => 'УГМК Арена', 'date' => '2026-12-30', 'time' => '19:30', 'price' => 1500, 'oldPrice' => null, 'imageUrl' => '/api/images/hockey.webp', 'endTime' => '22:00', 'suggestedOrigin' => null],
            ['id' => 'phantom-of-the-opera', 'title' => 'Призрак Оперы', 'category' => 'theatre', 'city' => 'Москва', 'venue' => 'Театр МДМ', 'date' => '2026-12-31', 'time' => '19:00', 'price' => 6800, 'oldPrice' => 8000, 'imageUrl' => '/api/images/phantom-of-the-opera.webp', 'endTime' => '21:30', 'sport' => null, 'suggestedOrigin' => null],
            ['id' => 'the-neighbourhood', 'title' => 'The Neighbourhood', 'category' => 'concerts', 'city' => 'Алматы', 'venue' => 'Алматы Арена', 'date' => '2027-01-01', 'time' => '18:30', 'price' => 1600, 'oldPrice' => null, 'imageUrl' => '/api/images/live-concert.webp', 'endTime' => '20:30', 'sport' => null, 'suggestedOrigin' => null],
            ['id' => 'lion-king', 'title' => 'Мюзикл «Король Лев»', 'category' => 'theatre', 'city' => 'Казань', 'venue' => 'Казань Экспо', 'date' => '2026-12-28', 'time' => '18:00', 'price' => 9600, 'oldPrice' => 12000, 'imageUrl' => '/api/images/lion-king.webp', 'endTime' => '20:00', 'sport' => null, 'suggestedOrigin' => null],
            ['id' => 'swan-lake', 'title' => 'Лебединое озеро', 'category' => 'theatre', 'city' => 'Нижний Тагил', 'venue' => 'Драмтеатр', 'date' => '2027-01-07', 'time' => '19:00', 'price' => 8500, 'oldPrice' => null, 'imageUrl' => '/api/images/swan-lake.webp', 'endTime' => '21:30', 'sport' => null, 'suggestedOrigin' => null],
        ];
        foreach ($rawEvents as $row) {
            $this->events[] = new Event(
                id: $row['id'],
                title: $row['title'],
                category: $row['category'],
                city: $row['city'],
                venue: $row['venue'],
                date: $row['date'],
                time: $row['time'],
                endTime: $row['endTime'],
                price: $row['price'],
                oldPrice: $row['oldPrice'],
                imageUrl: $row['imageUrl'],
                sport: $row['sport'],
                suggestedOrigin: $row['suggestedOrigin'],
            );
        }

        $this->fares = [
            'Нижний Тагил' => ['Екатеринбург' => 1270, 'Нижний Тагил' => 0, 'Казань' => 6400, 'Москва' => 9200, 'Баку' => 21000, 'Алматы' => 17800, 'Стамбул' => 25800],
            'Невьянск' => ['Екатеринбург' => 780, 'Нижний Тагил' => 520, 'Казань' => 5900, 'Москва' => 8700, 'Баку' => 20500, 'Алматы' => 17300, 'Стамбул' => 25300],
            'Екатеринбург' => ['Екатеринбург' => 0, 'Нижний Тагил' => 1270, 'Казань' => 5100, 'Москва' => 7900, 'Баку' => 19700, 'Алматы' => 16500, 'Стамбул' => 24500],
        ];

        $this->cityRoutes = [
            'Екатеринбург' => new CityRoute('Екатеринбург', 'Автобус', 'Северный автовокзал', 138, 0, 20, 10, ['11:00', '13:15', '15:45'], [['22:20', '22:40'], ['08:00', '12:30'], ['16:00', '18:00']], [['name' => 'Уральский двор', 'rate' => 2200, 'walk' => 20], ['name' => 'Вид на Исеть', 'rate' => 3100, 'walk' => 10]]),
            'Нижний Тагил' => new CityRoute('Нижний Тагил', 'Автобус', 'Автовокзал', 138, 0, 20, 10, ['13:15', '15:45'], [['21:55', '22:40'], ['08:00', '12:30'], ['16:00', '18:00']], [['name' => 'У пруда', 'rate' => 1900, 'walk' => 20], ['name' => 'Демидовский', 'rate' => 2500, 'walk' => 10]]),
            'Казань' => new CityRoute('Казань', 'Самолёт', 'Аэропорт Казань', 95, -120, 35, 60, ['09:20', '13:00'], [['22:55'], ['09:30', '12:30'], ['16:10', '18:00']], [['name' => 'Казанский посад', 'rate' => 2600, 'walk' => 20], ['name' => 'У Кремля', 'rate' => 3400, 'walk' => 10]]),
            'Москва' => new CityRoute('Москва', 'Самолёт', 'Аэропорт Шереметьево', 160, -120, 60, 60, ['09:00', '13:20'], [['23:50'], ['10:00', '12:30'], ['16:15', '18:00']], [['name' => 'Петровский парк', 'rate' => 2900, 'walk' => 20], ['name' => 'Городской сад', 'rate' => 4100, 'walk' => 10]]),
            'Баку' => new CityRoute('Баку', 'Самолёт', 'Аэропорт Гейдар Алиев', 210, -60, 50, 90, ['07:00', '09:30'], [['22:10'], ['10:30', '12:30'], ['17:00', '18:00']], [['name' => 'Приморский бульвар', 'rate' => 3200, 'walk' => 20], ['name' => 'Каспий', 'rate' => 4500, 'walk' => 10]]),
            'Алматы' => new CityRoute('Алматы', 'Самолёт', 'Аэропорт Алматы', 180, 0, 55, 90, ['08:15', '12:00'], [['23:35'], ['11:00', '12:30'], ['16:30', '18:00']], [['name' => 'Алатау', 'rate' => 2500, 'walk' => 20], ['name' => 'Яблоневый сад', 'rate' => 3700, 'walk' => 10]]),
            'Стамбул' => new CityRoute('Стамбул', 'Самолёт', 'Аэропорт Стамбул', 315, -120, 70, 90, ['07:20', '11:00'], [['22:45'], ['11:50', '12:30'], ['17:40', '18:00']], [['name' => 'Золотой Рог', 'rate' => 3900, 'walk' => 20], ['name' => 'Босфор', 'rate' => 5200, 'walk' => 10]]),
        ];

        $this->transferStops = [
            'dora' => [
                new TransferStop('dora', 'Нижний Тагил', 180, 18),
                new TransferStop('dora', 'Невьянск', 120, 12),
                new TransferStop('dora', 'Верх-Нейвинский', 90, 5),
                new TransferStop('dora', 'Исеть', 45, 7),
            ],
            'nba-all-star' => [
                new TransferStop('nba-all-star', 'Нижний Тагил', 180, 18),
                new TransferStop('nba-all-star', 'Невьянск', 120, 12),
                new TransferStop('nba-all-star', 'Верх-Нейвинский', 90, 5),
                new TransferStop('nba-all-star', 'Исеть', 45, 7),
            ],
        ];

        $this->carrierServices['dora:2026-12-26'] = new CarrierService('dora', '2026-12-26', 'collecting', null, 0, 45, 1200, '2026-12-25T18:00');
        $this->carrierServices['nba-all-star:2026-12-30'] = new CarrierService('nba-all-star', '2026-12-30', 'collecting', null, 0, 45, 1200, '2026-12-29T18:00');
    }

    public function findAllFeaturedOrdered(): array
    {
        return $this->events;
    }

    public function findAllChronological(): array
    {
        $sorted = $this->events;
        usort($sorted, static fn (Event $a, Event $b): int => [$a->date, $a->time] <=> [$b->date, $b->time]);

        return $sorted;
    }

    public function findEventById(string $eventId): ?Event
    {
        foreach ($this->events as $event) {
            if ($event->id === $eventId) {
                return $event;
            }
        }

        return null;
    }

    public function findFare(string $origin, string $destination): ?int
    {
        return $this->fares[$origin][$destination] ?? null;
    }

    public function findCityRoute(string $city): ?CityRoute
    {
        return $this->cityRoutes[$city] ?? null;
    }

    public function findAirportConnection(string $origin): ?int
    {
        return $this->connections[$origin] ?? null;
    }

    public function findNevyanskBusDuration(string $destination): ?int
    {
        return $this->nevyanskBus[$destination] ?? null;
    }

    public function findVenueTransfer(string $eventId): ?int
    {
        return $this->venueTransfers[$eventId] ?? null;
    }

    public function findTransferStops(string $eventId): array
    {
        return $this->transferStops[$eventId] ?? [];
    }

    public function isKnownOrigin(string $origin): bool
    {
        if (isset($this->fares[$origin])) {
            return true;
        }
        foreach ($this->transferStops as $stops) {
            foreach ($stops as $stop) {
                if ($stop->city === $origin) {
                    return true;
                }
            }
        }

        return false;
    }

    public function upsert(string $sessionId, string $eventId, string $eventDate, string $city, int $people): TransferRequest
    {
        foreach ($this->transferRequests as $idx => $req) {
            if ($req->sessionId === $sessionId && $req->eventId === $eventId && $req->eventDate === $eventDate) {
                unset($this->transferRequests[$idx]);
            }
        }
        $this->transferRequests = array_values($this->transferRequests);
        $newReq = new TransferRequest($sessionId, $eventId, $eventDate, $city, $people);
        $this->transferRequests[] = $newReq;

        return $newReq;
    }

    public function delete(string $sessionId, string $eventId, string $eventDate): void
    {
        foreach ($this->transferRequests as $idx => $req) {
            if ($req->sessionId === $sessionId && $req->eventId === $eventId && $req->eventDate === $eventDate) {
                unset($this->transferRequests[$idx]);
            }
        }
        $this->transferRequests = array_values($this->transferRequests);
    }

    public function findBySessionAndEvent(string $sessionId, string $eventId, string $eventDate): ?TransferRequest
    {
        foreach ($this->transferRequests as $req) {
            if ($req->sessionId === $sessionId && $req->eventId === $eventId && $req->eventDate === $eventDate) {
                return $req;
            }
        }

        return null;
    }

    public function findBySessionOrderedNewestFirst(string $sessionId): array
    {
        $filtered = array_values(array_filter(
            $this->transferRequests,
            static fn (TransferRequest $req): bool => $req->sessionId === $sessionId,
        ));

        return array_reverse($filtered);
    }

    public function sumPeopleByCityForEvent(string $eventId, string $eventDate): array
    {
        $sums = [];
        foreach ($this->transferRequests as $req) {
            if ($req->eventId === $eventId && $req->eventDate === $eventDate) {
                $sums[$req->city] = ($sums[$req->city] ?? 0) + $req->people;
            }
        }

        return $sums;
    }

    public function findForEvent(string $eventId, string $eventDate): CarrierService
    {
        return $this->carrierServices["{$eventId}:{$eventDate}"] ?? new CarrierService($eventId, $eventDate);
    }

    public function save(CarrierService|Booking $entity): void
    {
        if ($entity instanceof CarrierService) {
            $this->carrierServices["{$entity->eventId}:{$entity->eventDate}"] = $entity;
        } else {
            $this->bookings[] = $entity;
        }
    }

    public function findBySessionOrderedNewestFirstBookings(string $sessionId): array
    {
        $filtered = array_values(array_filter(
            $this->bookings,
            static fn (Booking $b): bool => $b->sessionId === $sessionId,
        ));

        return array_reverse($filtered);
    }

    public function findByBookingIdAndSessionAndEvent(string $bookingId, string $sessionId, string $eventId): ?Booking
    {
        foreach ($this->bookings as $b) {
            if ($b->bookingId === $bookingId && $b->sessionId === $sessionId && $b->eventId === $eventId) {
                return $b;
            }
        }

        return null;
    }
}
