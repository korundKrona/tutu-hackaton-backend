<?php

declare(strict_types=1);

namespace App\Presentation\Events\Console;

use App\Application\Events\Domain\Model\CarrierService;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\AirportConnectionEntity;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\CarrierServiceEntity;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\CityRouteEntity;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\EventEntity;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\FareEntity;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\NevyanskBusDurationEntity;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\TransferStopEntity;
use App\Infrastructure\Events\Persistence\Doctrine\Entity\VenueTransferEntity;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

#[AsCommand(
    name: 'app:seed',
    description: 'Seeds catalog mock data (2026-12-24 seed.json) into the database',
)]
final class SeedDatabaseCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $this->seedEvents();
        $this->seedFares();
        $this->seedCityRoutes();
        $this->seedAirportConnections();
        $this->seedNevyanskBusDurations();
        $this->seedVenueTransfers();
        $this->seedGroupTransfers();

        $this->em->flush();

        $output->writeln('<info>Catalog mock data (2026-12-24) seeded successfully.</info>');

        return Command::SUCCESS;
    }

    private function seedEvents(): void
    {
        $events = [
            ['id' => 'dora', 'title' => 'Дора', 'category' => 'concerts', 'city' => 'Екатеринбург', 'venue' => 'МТС Live Холл', 'date' => '2026-12-26', 'time' => '19:00', 'endTime' => '21:30', 'price' => 1500, 'oldPrice' => 2000, 'imageUrl' => '/api/images/dora.webp', 'sport' => null, 'suggestedOrigin' => null],
            ['id' => 'tagil-fest', 'title' => 'Музыкальный фестиваль «Ритм Тагила»', 'category' => 'festivals', 'city' => 'Нижний Тагил', 'venue' => 'Площадь у Городского дворца молодёжи', 'date' => '2027-01-02', 'time' => '19:00', 'endTime' => '21:00', 'price' => 1200, 'oldPrice' => null, 'imageUrl' => '/api/images/tagil-fest.webp', 'sport' => null, 'suggestedOrigin' => 'Екатеринбург'],
            ['id' => 'el-clasico', 'title' => 'Реал Мадрид — Барселона', 'category' => 'sports', 'city' => 'Стамбул', 'venue' => 'Олимпийский стадион', 'date' => '2026-12-26', 'time' => '19:30', 'endTime' => '21:30', 'price' => 18000, 'oldPrice' => 20000, 'imageUrl' => '/api/images/el-clasico.webp', 'sport' => null, 'suggestedOrigin' => null],
            ['id' => 'formula-1', 'title' => 'Формула-1 в Баку', 'category' => 'sports', 'city' => 'Баку', 'venue' => 'Городская трасса', 'date' => '2027-01-05', 'time' => '15:00', 'endTime' => '17:00', 'price' => 24000, 'oldPrice' => 30000, 'imageUrl' => '/api/images/formula-1.webp', 'sport' => null, 'suggestedOrigin' => null],
            ['id' => 'onerepublic', 'title' => 'OneRepublic', 'category' => 'concerts', 'city' => 'Москва', 'venue' => 'ВТБ Арена', 'date' => '2026-12-29', 'time' => '20:00', 'endTime' => '22:30', 'price' => 1700, 'oldPrice' => 2000, 'imageUrl' => '/api/images/onerepublic.webp', 'sport' => null, 'suggestedOrigin' => null],
            ['id' => 'nba-all-star', 'title' => 'Автомобилист — Ак Барс', 'category' => 'sports', 'city' => 'Екатеринбург', 'venue' => 'УГМК Арена', 'date' => '2026-12-30', 'time' => '19:30', 'endTime' => '22:00', 'price' => 1500, 'oldPrice' => null, 'imageUrl' => '/api/images/hockey.webp', 'sport' => 'Хоккей', 'suggestedOrigin' => null],
            ['id' => 'phantom-of-the-opera', 'title' => 'Призрак Оперы', 'category' => 'theatre', 'city' => 'Москва', 'venue' => 'Театр МДМ', 'date' => '2026-12-31', 'time' => '19:00', 'endTime' => '21:30', 'price' => 6800, 'oldPrice' => 8000, 'imageUrl' => '/api/images/phantom-of-the-opera.webp', 'sport' => null, 'suggestedOrigin' => null],
            ['id' => 'the-neighbourhood', 'title' => 'The Neighbourhood', 'category' => 'concerts', 'city' => 'Алматы', 'venue' => 'Алматы Арена', 'date' => '2027-01-01', 'time' => '18:30', 'endTime' => '20:30', 'price' => 1600, 'oldPrice' => null, 'imageUrl' => '/api/images/live-concert.webp', 'sport' => null, 'suggestedOrigin' => null],
            ['id' => 'lion-king', 'title' => 'Мюзикл «Король Лев»', 'category' => 'theatre', 'city' => 'Казань', 'venue' => 'Казань Экспо', 'date' => '2026-12-28', 'time' => '18:00', 'endTime' => '20:00', 'price' => 9600, 'oldPrice' => 12000, 'imageUrl' => '/api/images/lion-king.webp', 'sport' => null, 'suggestedOrigin' => null],
            ['id' => 'swan-lake', 'title' => 'Лебединое озеро', 'category' => 'theatre', 'city' => 'Нижний Тагил', 'venue' => 'Драмтеатр', 'date' => '2027-01-07', 'time' => '19:00', 'endTime' => '21:30', 'price' => 8500, 'oldPrice' => null, 'imageUrl' => '/api/images/swan-lake.webp', 'sport' => null, 'suggestedOrigin' => null],
        ];

        $activeIds = array_column($events, 'id');

        // Remove obsolete events (e.g. mukka) from active catalog while preserving bookings
        $allExisting = $this->em->getRepository(EventEntity::class)->findAll();
        foreach ($allExisting as $existing) {
            if (!in_array($existing->toDomain()->id, $activeIds, true)) {
                $this->em->remove($existing);
            }
        }

        foreach ($events as $order => $row) {
            $entity = $this->em->find(EventEntity::class, $row['id']);
            if ($entity === null) {
                $entity = new EventEntity(
                    id: $row['id'],
                    title: $row['title'],
                    category: $row['category'],
                    city: $row['city'],
                    venue: $row['venue'],
                    eventDate: $row['date'],
                    time: $row['time'],
                    endTime: $row['endTime'],
                    price: $row['price'],
                    oldPrice: $row['oldPrice'],
                    imageUrl: $row['imageUrl'],
                    sport: $row['sport'],
                    suggestedOrigin: $row['suggestedOrigin'],
                    sortOrder: $order,
                );
                $this->em->persist($entity);
            } else {
                $entity->updateFromCatalog(
                    title: $row['title'],
                    category: $row['category'],
                    city: $row['city'],
                    venue: $row['venue'],
                    eventDate: $row['date'],
                    time: $row['time'],
                    endTime: $row['endTime'],
                    price: $row['price'],
                    oldPrice: $row['oldPrice'],
                    imageUrl: $row['imageUrl'],
                    sport: $row['sport'],
                    suggestedOrigin: $row['suggestedOrigin'],
                    sortOrder: $order,
                );
            }
        }
    }

    private function seedFares(): void
    {
        $fares = [
            'Нижний Тагил' => [
                'Екатеринбург' => 1270,
                'Нижний Тагил' => 0,
                'Казань' => 6400,
                'Москва' => 9200,
                'Баку' => 21000,
                'Алматы' => 17800,
                'Стамбул' => 25800,
            ],
            'Невьянск' => [
                'Екатеринбург' => 780,
                'Нижний Тагил' => 520,
                'Казань' => 5900,
                'Москва' => 8700,
                'Баку' => 20500,
                'Алматы' => 17300,
                'Стамбул' => 25300,
            ],
            'Екатеринбург' => [
                'Екатеринбург' => 0,
                'Нижний Тагил' => 1270,
                'Казань' => 5100,
                'Москва' => 7900,
                'Баку' => 19700,
                'Алматы' => 16500,
                'Стамбул' => 24500,
            ],
        ];

        $repo = $this->em->getRepository(FareEntity::class);
        foreach ($fares as $origin => $destinations) {
            foreach ($destinations as $destination => $price) {
                $entity = $repo->findOneBy(['origin' => $origin, 'destination' => $destination]);
                if ($entity === null) {
                    $this->em->persist(new FareEntity($origin, $destination, $price));
                } else {
                    $entity->setPrice($price);
                }
            }
        }
    }

    private function seedCityRoutes(): void
    {
        $cities = [
            'Екатеринбург' => [
                'mode' => 'Автобус',
                'terminal' => 'Северный автовокзал',
                'duration' => 138,
                'offset' => 0,
                'transfer' => 20,
                'boarding' => 10,
                'departures' => ['11:00', '13:15', '15:45'],
                'returns' => [['22:20', '22:40'], ['08:00', '12:30'], ['16:00', '18:00']],
                'hotels' => [
                    ['name' => 'Уральский двор', 'rate' => 2200, 'walk' => 20],
                    ['name' => 'Вид на Исеть', 'rate' => 3100, 'walk' => 10],
                ],
            ],
            'Нижний Тагил' => [
                'mode' => 'Автобус',
                'terminal' => 'Автовокзал',
                'duration' => 138,
                'offset' => 0,
                'transfer' => 20,
                'boarding' => 10,
                'departures' => ['13:15', '15:45'],
                'returns' => [['21:55', '22:40'], ['08:00', '12:30'], ['16:00', '18:00']],
                'hotels' => [
                    ['name' => 'У пруда', 'rate' => 1900, 'walk' => 20],
                    ['name' => 'Демидовский', 'rate' => 2500, 'walk' => 10],
                ],
            ],
            'Казань' => [
                'mode' => 'Самолёт',
                'terminal' => 'Аэропорт Казань',
                'duration' => 95,
                'offset' => -120,
                'transfer' => 35,
                'boarding' => 60,
                'departures' => ['09:20', '13:00'],
                'returns' => [['22:55'], ['09:30', '12:30'], ['16:10', '18:00']],
                'hotels' => [
                    ['name' => 'Казанский посад', 'rate' => 2600, 'walk' => 20],
                    ['name' => 'У Кремля', 'rate' => 3400, 'walk' => 10],
                ],
            ],
            'Москва' => [
                'mode' => 'Самолёт',
                'terminal' => 'Аэропорт Шереметьево',
                'duration' => 160,
                'offset' => -120,
                'transfer' => 60,
                'boarding' => 60,
                'departures' => ['09:00', '13:20'],
                'returns' => [['23:50'], ['10:00', '12:30'], ['16:15', '18:00']],
                'hotels' => [
                    ['name' => 'Петровский парк', 'rate' => 2900, 'walk' => 20],
                    ['name' => 'Городской сад', 'rate' => 4100, 'walk' => 10],
                ],
            ],
            'Баку' => [
                'mode' => 'Самолёт',
                'terminal' => 'Аэропорт Гейдар Алиев',
                'duration' => 210,
                'offset' => -60,
                'transfer' => 50,
                'boarding' => 90,
                'departures' => ['07:00', '09:30'],
                'returns' => [['22:10'], ['10:30', '12:30'], ['17:00', '18:00']],
                'hotels' => [
                    ['name' => 'Приморский бульвар', 'rate' => 3200, 'walk' => 20],
                    ['name' => 'Каспий', 'rate' => 4500, 'walk' => 10],
                ],
            ],
            'Алматы' => [
                'mode' => 'Самолёт',
                'terminal' => 'Аэропорт Алматы',
                'duration' => 180,
                'offset' => 0,
                'transfer' => 55,
                'boarding' => 90,
                'departures' => ['08:15', '12:00'],
                'returns' => [['23:35'], ['11:00', '12:30'], ['16:30', '18:00']],
                'hotels' => [
                    ['name' => 'Алатау', 'rate' => 2500, 'walk' => 20],
                    ['name' => 'Яблоневый сад', 'rate' => 3700, 'walk' => 10],
                ],
            ],
            'Стамбул' => [
                'mode' => 'Самолёт',
                'terminal' => 'Аэропорт Стамбул',
                'duration' => 315,
                'offset' => -120,
                'transfer' => 70,
                'boarding' => 90,
                'departures' => ['07:20', '11:00'],
                'returns' => [['22:45'], ['11:50', '12:30'], ['17:40', '18:00']],
                'hotels' => [
                    ['name' => 'Золотой Рог', 'rate' => 3900, 'walk' => 20],
                    ['name' => 'Босфор', 'rate' => 5200, 'walk' => 10],
                ],
            ],
        ];

        foreach ($cities as $city => $data) {
            $entity = $this->em->find(CityRouteEntity::class, $city);
            if ($entity === null) {
                $this->em->persist(new CityRouteEntity(
                    city: $city,
                    mode: $data['mode'],
                    terminal: $data['terminal'],
                    duration: $data['duration'],
                    offsetMinutes: $data['offset'],
                    transfer: $data['transfer'],
                    boarding: $data['boarding'],
                    departures: $data['departures'],
                    returns: $data['returns'],
                    hotels: $data['hotels'],
                ));
            } else {
                $entity->updateFromCatalog(
                    mode: $data['mode'],
                    terminal: $data['terminal'],
                    duration: $data['duration'],
                    offsetMinutes: $data['offset'],
                    transfer: $data['transfer'],
                    boarding: $data['boarding'],
                    departures: $data['departures'],
                    returns: $data['returns'],
                    hotels: $data['hotels'],
                );
            }
        }
    }

    private function seedAirportConnections(): void
    {
        $connections = [
            'Нижний Тагил' => 150,
            'Невьянск' => 105,
            'Екатеринбург' => 0,
        ];

        foreach ($connections as $origin => $duration) {
            $entity = $this->em->find(AirportConnectionEntity::class, $origin);
            if ($entity === null) {
                $this->em->persist(new AirportConnectionEntity($origin, $duration));
            } else {
                $entity->setDuration($duration);
            }
        }
    }

    private function seedNevyanskBusDurations(): void
    {
        $durations = [
            'Екатеринбург' => 90,
            'Нижний Тагил' => 50,
        ];

        foreach ($durations as $destination => $duration) {
            $entity = $this->em->find(NevyanskBusDurationEntity::class, $destination);
            if ($entity === null) {
                $this->em->persist(new NevyanskBusDurationEntity($destination, $duration));
            } else {
                $entity->setDuration($duration);
            }
        }
    }

    private function seedVenueTransfers(): void
    {
        $transfers = [
            'dora' => 20,
            'nba-all-star' => 30,
        ];

        foreach ($transfers as $eventId => $duration) {
            $entity = $this->em->find(VenueTransferEntity::class, $eventId);
            if ($entity === null) {
                $this->em->persist(new VenueTransferEntity($eventId, $duration));
            } else {
                $entity->setDuration($duration);
            }
        }
    }

    private function seedGroupTransfers(): void
    {
        $groupTransfers = [
            'dora' => [
                'date' => '2026-12-26',
                'minPassengers' => 45,
                'estimatedPrice' => 1200,
                'decisionBy' => '2026-12-25T18:00',
                'stops' => [
                    ['city' => 'Нижний Тагил', 'duration' => 180, 'passengers' => 18],
                    ['city' => 'Невьянск', 'duration' => 120, 'passengers' => 12],
                    ['city' => 'Верх-Нейвинский', 'duration' => 90, 'passengers' => 5],
                    ['city' => 'Исеть', 'duration' => 45, 'passengers' => 7],
                ],
            ],
            'tagil-fest' => [
                'date' => '2027-01-02',
                'minPassengers' => 45,
                'estimatedPrice' => 1200,
                'decisionBy' => '2027-01-01T18:00',
                'stops' => [
                    ['city' => 'Екатеринбург', 'duration' => 180, 'passengers' => 16],
                    ['city' => 'Исеть', 'duration' => 135, 'passengers' => 4],
                    ['city' => 'Верх-Нейвинский', 'duration' => 90, 'passengers' => 6],
                    ['city' => 'Невьянск', 'duration' => 60, 'passengers' => 8],
                ],
            ],
            'onerepublic' => [
                'date' => '2026-12-29',
                'minPassengers' => 45,
                'estimatedPrice' => 9600,
                'decisionBy' => '2026-12-28T18:00',
                'stops' => [
                    ['city' => 'Екатеринбург', 'duration' => 1440, 'passengers' => 19],
                    ['city' => 'Первоуральск', 'duration' => 1380, 'passengers' => 6],
                    ['city' => 'Пермь', 'duration' => 1080, 'passengers' => 11],
                ],
            ],
            'nba-all-star' => [
                'date' => '2026-12-30',
                'minPassengers' => 45,
                'estimatedPrice' => 1200,
                'decisionBy' => '2026-12-29T18:00',
                'stops' => [
                    ['city' => 'Нижний Тагил', 'duration' => 180, 'passengers' => 18],
                    ['city' => 'Невьянск', 'duration' => 120, 'passengers' => 12],
                    ['city' => 'Верх-Нейвинский', 'duration' => 90, 'passengers' => 5],
                    ['city' => 'Исеть', 'duration' => 45, 'passengers' => 7],
                ],
            ],
            'phantom-of-the-opera' => [
                'date' => '2026-12-31',
                'minPassengers' => 45,
                'estimatedPrice' => 9600,
                'decisionBy' => '2026-12-30T18:00',
                'stops' => [
                    ['city' => 'Екатеринбург', 'duration' => 1440, 'passengers' => 10],
                    ['city' => 'Первоуральск', 'duration' => 1380, 'passengers' => 3],
                    ['city' => 'Пермь', 'duration' => 1080, 'passengers' => 8],
                ],
            ],
            'lion-king' => [
                'date' => '2026-12-28',
                'minPassengers' => 45,
                'estimatedPrice' => 7200,
                'decisionBy' => '2026-12-27T18:00',
                'stops' => [
                    ['city' => 'Нижний Тагил', 'duration' => 1080, 'passengers' => 7],
                    ['city' => 'Невьянск', 'duration' => 1020, 'passengers' => 3],
                    ['city' => 'Екатеринбург', 'duration' => 900, 'passengers' => 15],
                    ['city' => 'Первоуральск', 'duration' => 840, 'passengers' => 5],
                ],
            ],
            'swan-lake' => [
                'date' => '2027-01-07',
                'minPassengers' => 45,
                'estimatedPrice' => 1200,
                'decisionBy' => '2027-01-06T18:00',
                'stops' => [
                    ['city' => 'Екатеринбург', 'duration' => 180, 'passengers' => 16],
                    ['city' => 'Исеть', 'duration' => 135, 'passengers' => 4],
                    ['city' => 'Верх-Нейвинский', 'duration' => 90, 'passengers' => 6],
                    ['city' => 'Невьянск', 'duration' => 60, 'passengers' => 8],
                ],
            ],
        ];

        $stopRepo = $this->em->getRepository(TransferStopEntity::class);
        $serviceRepo = $this->em->getRepository(CarrierServiceEntity::class);

        // Remove stops for obsolete events like mukka
        foreach ($stopRepo->findAll() as $existingStop) {
            if (!isset($groupTransfers[$existingStop->toDomain()->eventId])) {
                $this->em->remove($existingStop);
            }
        }

        foreach ($groupTransfers as $eventId => $data) {
            foreach ($data['stops'] as $order => $stop) {
                $entity = $stopRepo->findOneBy(['eventId' => $eventId, 'city' => $stop['city']]);
                if ($entity === null) {
                    $this->em->persist(new TransferStopEntity(
                        eventId: $eventId,
                        city: $stop['city'],
                        duration: $stop['duration'],
                        initialPassengers: $stop['passengers'],
                        sortOrder: $order,
                    ));
                } else {
                    $entity->updateFromCatalog($stop['duration'], $stop['passengers'], $order);
                }
            }

            $service = $serviceRepo->findOneBy(['eventId' => $eventId, 'eventDate' => $data['date']]);
            if ($service === null) {
                $this->em->persist(new CarrierServiceEntity(
                    eventId: $eventId,
                    eventDate: $data['date'],
                    status: CarrierService::STATUS_COLLECTING,
                    price: null,
                    delay: 0,
                    minPassengers: $data['minPassengers'],
                    estimatedPrice: $data['estimatedPrice'],
                    decisionBy: $data['decisionBy'],
                ));
            } else {
                $service->updateCampaignMeta(
                    $data['minPassengers'],
                    $data['estimatedPrice'],
                    $data['decisionBy'],
                );
            }
        }
    }
}
