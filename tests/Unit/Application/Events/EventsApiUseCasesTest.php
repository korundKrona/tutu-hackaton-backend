<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Events;

use App\Application\Events\Domain\Model\Booking;
use App\Application\Events\Domain\Model\CarrierService;
use App\Application\Events\Domain\Service\ItineraryCalculator;
use App\Application\Events\Domain\Service\SearchQueryMatcher;
use App\Application\Events\Domain\Service\TransferScheduleCalculator;
use App\Application\Events\Exception\BadRequestException;
use App\Application\Events\Exception\NotFoundException;
use App\Application\Events\Port\Outbound\BookingRepositoryInterface;
use App\Application\Events\UseCase\CreateBookingUseCase;
use App\Application\Events\UseCase\DeleteTransferRequestUseCase;
use App\Application\Events\UseCase\GetEventDetailsUseCase;
use App\Application\Events\UseCase\GetMainEventsUseCase;
use App\Application\Events\UseCase\GetTripsUseCase;
use App\Application\Events\UseCase\SearchEventsUseCase;
use App\Application\Events\UseCase\UpsertTransferRequestUseCase;
use PHPUnit\Framework\TestCase;

final class EventsApiUseCasesTest extends TestCase
{
    private InMemoryEventsStorage $storage;
    private BookingRepositoryInterface $bookingRepo;
    private GetMainEventsUseCase $getMain;
    private SearchEventsUseCase $searchEvents;
    private GetEventDetailsUseCase $getEventDetails;
    private UpsertTransferRequestUseCase $upsertTransfer;
    private DeleteTransferRequestUseCase $deleteTransfer;
    private GetTripsUseCase $getTrips;
    private CreateBookingUseCase $createBooking;

    protected function setUp(): void
    {
        $this->storage = new InMemoryEventsStorage();
        $this->bookingRepo = new class ($this->storage) implements BookingRepositoryInterface {
            public function __construct(private readonly InMemoryEventsStorage $storage)
            {
            }

            public function save(Booking $booking): void
            {
                $this->storage->save($booking);
            }

            public function findBySessionOrderedNewestFirst(string $sessionId): array
            {
                return $this->storage->findBySessionOrderedNewestFirstBookings($sessionId);
            }

            public function findByBookingIdAndSessionAndEvent(string $bookingId, string $sessionId, string $eventId): ?Booking
            {
                return $this->storage->findByBookingIdAndSessionAndEvent($bookingId, $sessionId, $eventId);
            }
        };

        $transferCalc = new TransferScheduleCalculator();
        $itineraryCalc = new ItineraryCalculator($transferCalc);
        $queryMatcher = new SearchQueryMatcher();

        $this->getMain = new GetMainEventsUseCase($this->storage);
        $this->searchEvents = new SearchEventsUseCase($this->storage, $this->storage, $itineraryCalc, $transferCalc, $queryMatcher);
        $this->getEventDetails = new GetEventDetailsUseCase($this->storage, $this->storage, $this->storage, $this->bookingRepo, $itineraryCalc, $transferCalc);
        $this->upsertTransfer = new UpsertTransferRequestUseCase($this->storage, $this->storage, $this->storage, $transferCalc);
        $this->deleteTransfer = new DeleteTransferRequestUseCase($this->storage, $this->storage, $this->storage, $transferCalc);
        $this->getTrips = new GetTripsUseCase($this->bookingRepo, $this->storage, $this->storage, $this->storage);
        $this->createBooking = new CreateBookingUseCase($this->storage, $this->storage, $this->bookingRepo, $itineraryCalc, $transferCalc);
    }

    public function testMainFeaturedEventsOrder(): void
    {
        $result = $this->getMain->execute();
        self::assertCount(9, $result['featuredEvents']);
        self::assertSame('mukka', $result['featuredEvents'][0]['id']);
        self::assertSame('2026-12-26', $result['featuredEvents'][0]['date']);
        self::assertSame('Хоккей', $result['featuredEvents'][4]['sport']);
        self::assertSame('swan-lake', $result['featuredEvents'][8]['id']);
    }

    public function testSearchAllChronologicalAndMukkaExample(): void
    {
        $all = $this->searchEvents->execute('Нижний Тагил', null, null, null, 1, null, null);
        self::assertCount(9, $all['list']);
        self::assertSame('mukka', $all['list'][0]['id']);
        self::assertSame('swan-lake', $all['list'][8]['id']);

        $mukka = $this->searchEvents->execute('Нижний Тагил', 'Екатеринбург', '2026-12-26', '2026-12-27', 1, 3000, 'мукка');
        self::assertCount(1, $mukka['list']);
        $item = $mukka['list'][0];
        self::assertSame(2770, $item['totalPrice']);
        self::assertSame('2026-12-27', $item['returnDate']);
        self::assertSame('2026-12-27T00:58', $item['route']['homeAt']);
        self::assertSame(30, $item['route']['eveningMargin']);
    }

    public function testSearchTwoPeopleBudgetBoundary(): void
    {
        $ok = $this->searchEvents->execute('Нижний Тагил', null, null, null, 2, 5540, 'мукка');
        self::assertCount(1, $ok['list']);
        self::assertSame(5540, $ok['list'][0]['totalPrice']);

        $tooLow = $this->searchEvents->execute('Нижний Тагил', null, null, null, 2, 5539, 'мукка');
        self::assertCount(0, $tooLow['list']);
    }

    public function testSearchSportQueryAndMissedReturnOnMatch(): void
    {
        $res = $this->searchEvents->execute('Нижний Тагил', null, null, null, 1, null, 'хоккей спорт УГМК');
        self::assertCount(1, $res['list']);
        $match = $res['list'][0];
        self::assertSame('nba-all-star', $match['id']);
        self::assertSame(-10, $match['route']['eveningMargin']);
        self::assertSame('2026-12-31T10:18', $match['route']['homeAt']);
        self::assertSame(4970, $match['totalPrice']);

        $card = $this->getEventDetails->execute('nba-all-star', null, null, 'Нижний Тагил', 1, null, null, null, null, '15:45', 0, 0);
        self::assertNull($card['plan']);
        self::assertSame('MISSED_RETURN', $card['issue']['code']);
        self::assertSame(-10, $card['timing']['margin']);
    }

    public function testMukkaReturnByAndSameCity(): void
    {
        $search = $this->searchEvents->execute('Нижний Тагил', null, null, '2026-12-26', 1, null, 'мукка');
        self::assertCount(0, $search['list']);

        $card = $this->getEventDetails->execute('mukka', null, null, 'Нижний Тагил', 1, null, '2026-12-26', null, null, null, null, null);
        self::assertNull($card['plan']);
        self::assertSame('RETURN_TOO_LATE', $card['issue']['code']);

        $sameCity = $this->getEventDetails->execute('mukka', null, null, 'Екатеринбург', 1, null, '2026-12-26', null, null, null, null, null);
        self::assertNotNull($sameCity['plan']);
        self::assertNull($sameCity['plan']['route']);
        self::assertSame(1500, $sameCity['plan']['totalPrice']);
    }

    public function testTheNeighbourhoodFlightAndConnection(): void
    {
        $res = $this->searchEvents->execute('Нижний Тагил', null, null, null, 1, null, 'The Neighbourhood');
        self::assertCount(1, $res['list']);
        $item = $res['list'][0];
        self::assertSame('2027-01-02T05:35', $item['route']['homeAt']);
        self::assertSame(19400, $item['totalPrice']);
    }

    public function testMukkaOverBudgetExcess(): void
    {
        $card = $this->getEventDetails->execute('mukka', null, null, 'Нижний Тагил', 1, null, null, 2700, null, null, null, null);
        self::assertNull($card['plan']);
        self::assertSame('OVER_BUDGET', $card['issue']['code']);
        self::assertSame(70, $card['issue']['excess']);
    }

    public function testTransferRequestLifecycleAndSessionIsolation(): void
    {
        $card = $this->getEventDetails->execute('nba-all-star', null, null, null, null, null, null, null, null, null, null, null);
        $totalInitial = array_sum(array_column($card['groupTransfer']['stops'], 'passengers'));
        self::assertSame(42, $totalInitial);

        $put1 = $this->upsertTransfer->execute('nba-all-star', 'sess-1', 'Нижний Тагил', 1);
        self::assertSame(19, $put1['stops'][0]['passengers']);
        self::assertSame(43, array_sum(array_column($put1['stops'], 'passengers')));
        self::assertSame(['city' => 'Нижний Тагил', 'people' => 1], $put1['myRequest']);

        // Idempotent repeat PUT
        $put2 = $this->upsertTransfer->execute('nba-all-star', 'sess-1', 'Нижний Тагил', 1);
        self::assertSame(19, $put2['stops'][0]['passengers']);

        // Second session sees total 43, myRequest null, empty trips
        $cardSess2 = $this->getEventDetails->execute('nba-all-star', 'sess-2', null, null, null, null, null, null, null, null, null, null);
        self::assertSame(19, $cardSess2['groupTransfer']['stops'][0]['passengers']);
        self::assertNull($cardSess2['groupTransfer']['myRequest']);
        self::assertSame(['list' => [], 'transferRequests' => []], $this->getTrips->execute('sess-2'));

        // First session sees transferRequest in trips
        $trips1 = $this->getTrips->execute('sess-1');
        self::assertCount(1, $trips1['transferRequests']);
        self::assertSame('collecting', $trips1['transferRequests'][0]['status']);

        // Delete restores 18 and 42
        $del = $this->deleteTransfer->execute('nba-all-star', 'sess-1');
        self::assertSame(18, $del['stops'][0]['passengers']);
        self::assertSame(42, array_sum(array_column($del['stops'], 'passengers')));
        self::assertNull($del['myRequest']);
        self::assertCount(0, $this->getTrips->execute('sess-1')['transferRequests']);
    }

    public function testConfirmedTransferBookingAndDeclinedFallback(): void
    {
        $this->storage->save(new CarrierService('nba-all-star', '2026-12-30', 'confirmed', 900, 0));

        // Search with 3000 budget now includes nba-all-star via transfer
        $search = $this->searchEvents->execute('Нижний Тагил', 'Екатеринбург', null, null, 1, 3000, 'Автомобилист');
        self::assertCount(1, $search['list']);
        self::assertSame('Трансфер', $search['list'][0]['route']['mode']);
        self::assertSame(2400, $search['list'][0]['totalPrice']);

        // Iset only has transfer
        $iset = $this->getEventDetails->execute('nba-all-star', null, null, 'Исеть', 1, null, null, null, null, null, null, null);
        self::assertSame([], $iset['choices']['departures']);
        self::assertSame([], $iset['choices']['hotels']);
        self::assertCount(1, $iset['choices']['formats']);

        // Book confirmed transfer
        $booked = $this->createBooking->execute('sess-1', [
            'eventId' => 'nba-all-star',
            'origin' => 'Нижний Тагил',
            'people' => 1,
            'budget' => 3000,
            'options' => [
                'service' => 'transfer',
                'departure' => '15:45',
                'nights' => 0,
                'hotel' => 0,
            ],
        ]);
        self::assertSame(2400, $booked['trip']['totalPrice']);

        // Carrier declines later
        $this->storage->save(new CarrierService('nba-all-star', '2026-12-30', 'declined', null, 0));

        // GET with stale service=transfer falls back to ordinary
        $staleGet = $this->getEventDetails->execute('nba-all-star', 'sess-1', null, 'Нижний Тагил', 1, null, null, null, 'transfer', '15:45', 0, 0);
        self::assertSame(4970, $staleGet['plan']['totalPrice']);

        // Saved booking still returns original 2400
        $savedGet = $this->getEventDetails->execute('nba-all-star', 'sess-1', $booked['bookingId'], null, null, null, null, null, null, null, null, null);
        self::assertSame(2400, $savedGet['plan']['totalPrice']);
        self::assertNull($savedGet['choices']);

        // Other session gets 404
        $this->expectException(NotFoundException::class);
        $this->getEventDetails->execute('nba-all-star', 'sess-2', $booked['bookingId'], null, null, null, null, null, null, null, null, null);
    }

    public function testPostWithDeclinedTransferThrowsBadRequest(): void
    {
        $this->storage->save(new CarrierService('nba-all-star', '2026-12-30', 'declined', null, 0));

        $this->expectException(BadRequestException::class);
        $this->createBooking->execute('sess-1', [
            'eventId' => 'nba-all-star',
            'origin' => 'Нижний Тагил',
            'people' => 1,
            'budget' => 3000,
            'options' => [
                'service' => 'transfer',
                'departure' => '15:45',
                'nights' => 0,
                'hotel' => 0,
            ],
        ]);
    }

    public function testDelay20MinutesShiftsTransferAndOrdinaryMargin(): void
    {
        $this->storage->save(new CarrierService('nba-all-star', '2026-12-30', 'confirmed', 900, 20));

        $card = $this->getEventDetails->execute('nba-all-star', null, null, 'Нижний Тагил', 1, null, null, null, null, null, null, null);
        self::assertSame('2026-12-30T22:20', $card['groupTransfer']['timing']['endAt']);
        self::assertSame('2026-12-30T22:45', $card['groupTransfer']['fromVenue']);
        self::assertSame(5, $card['groupTransfer']['timing']['margin']);
        self::assertSame('2026-12-31T01:45', $card['groupTransfer']['stops'][0]['homeAt']);
    }
}
