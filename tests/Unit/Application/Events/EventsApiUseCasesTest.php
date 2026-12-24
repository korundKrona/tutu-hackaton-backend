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
        self::assertCount(10, $result['featuredEvents']);
        self::assertSame('dora', $result['featuredEvents'][0]['id']);
        self::assertSame('/api/images/dora.webp', $result['featuredEvents'][0]['imageUrl']);
        self::assertSame('tagil-fest', $result['featuredEvents'][1]['id']);
        self::assertSame('Екатеринбург', $result['featuredEvents'][1]['suggestedOrigin']);
        self::assertSame('Хоккей', $result['featuredEvents'][5]['sport']);
        self::assertSame('swan-lake', $result['featuredEvents'][9]['id']);
    }

    public function testSearchAllChronologicalAndFormats(): void
    {
        $all = $this->searchEvents->execute('Нижний Тагил', null, null, null, 1, null, null);
        self::assertCount(10, $all['list']);
        self::assertSame('dora', $all['list'][0]['id']);
        self::assertSame('swan-lake', $all['list'][9]['id']);

        $evening = $this->searchEvents->execute('Нижний Тагил', null, null, null, 1, null, null, false, 'evening');
        self::assertCount(7, $evening['list']);

        $overnight = $this->searchEvents->execute('Нижний Тагил', null, null, null, 1, null, null, false, 'overnight');
        self::assertCount(8, $overnight['list']);

        $weekend = $this->searchEvents->execute('Нижний Тагил', null, null, null, 1, null, null, false, 'weekend');
        self::assertCount(4, $weekend['list']);
        self::assertSame(
            ['dora', 'el-clasico', 'the-neighbourhood', 'tagil-fest'],
            array_column($weekend['list'], 'id'),
        );
    }

    public function testDoraExampleReturnOptionsAndHasTicket(): void
    {
        $dora = $this->searchEvents->execute('Нижний Тагил', 'Екатеринбург', '2026-12-26', '2026-12-27', 1, 3000, 'дора');
        self::assertCount(1, $dora['list']);
        $item = $dora['list'][0];
        self::assertSame(2770, $item['totalPrice']);
        self::assertFalse($item['hasTicket']);
        self::assertSame('22:40', $item['route']['options']['returnDeparture']);
        self::assertSame('2026-12-26T18:23', $item['route']['atVenue']);
        self::assertSame('2026-12-27T00:58', $item['route']['homeAt']);
        self::assertSame(30, $item['route']['eveningMargin']);
        self::assertSame(40, $item['route']['timing']['required']);
        self::assertSame(70, $item['route']['timing']['available']);
        self::assertSame('2026-12-26T22:10', $item['route']['timing']['earliest']);

        // Card without budget
        $card = $this->getEventDetails->execute('dora', null, null, 'Нижний Тагил', 1, null, null, null, null, null, null, null);
        self::assertSame(['11:00', '13:15', '15:45'], $card['choices']['departures']);
        self::assertSame(['22:20', '22:40'], $card['choices']['returns']);
        self::assertSame(2770, $card['plan']['totalPrice']);

        // Select 22:20 evening return
        $card2220 = $this->getEventDetails->execute('dora', null, null, 'Нижний Тагил', 1, null, null, null, null, '15:45', 0, 0, false, '22:20');
        self::assertSame(10, $card2220['plan']['route']['eveningMargin']);
        self::assertSame('2026-12-27T00:38', $card2220['plan']['route']['homeAt']);
        self::assertSame(2770, $card2220['plan']['totalPrice']);

        // Select 12:30 return departure with 1 night
        $card1230 = $this->getEventDetails->execute('dora', null, null, 'Нижний Тагил', 1, null, null, null, null, '15:45', 1, 0, false, '12:30');
        self::assertSame('12:30', $card1230['plan']['route']['options']['returnDeparture']);
        self::assertSame('2026-12-27T12:30', $card1230['plan']['route']['inbound']['departure']);
        self::assertSame('2026-12-27T14:48', $card1230['plan']['route']['homeAt']);
        self::assertSame(['08:00', '12:30'], $card1230['choices']['returns']);
        self::assertSame(4970, $card1230['plan']['totalPrice']);

        // hasTicket=true for 1 person (evening) = 1270, for 2 people = 5540 / 5539 boundary
        $oneHasTicket = $this->getEventDetails->execute('dora', null, null, 'Нижний Тагил', 1, null, null, null, null, null, null, null, true);
        self::assertSame(1270, $oneHasTicket['plan']['totalPrice']);

        $twoPeopleBudget = $this->searchEvents->execute('Нижний Тагил', null, null, null, 2, 5540, 'дора');
        self::assertCount(1, $twoPeopleBudget['list']);
        $twoPeopleTooLow = $this->searchEvents->execute('Нижний Тагил', null, null, null, 2, 5539, 'дора');
        self::assertCount(0, $twoPeopleTooLow['list']);

        $twoPeopleHasTicket = $this->searchEvents->execute('Нижний Тагил', null, null, null, 2, null, 'дора', true);
        self::assertSame(2540, $twoPeopleHasTicket['list'][0]['totalPrice']);
        self::assertTrue($twoPeopleHasTicket['list'][0]['hasTicket']);
    }

    public function testTagilFestFromEkbAndElClasico(): void
    {
        $fest = $this->getEventDetails->execute('tagil-fest', null, null, 'Екатеринбург', 1, null, null, null, null, null, null, null);
        self::assertSame(2470, $fest['plan']['totalPrice']);
        self::assertSame(['21:55', '22:40'], $fest['choices']['returns']);
        self::assertSame('22:40', $fest['plan']['route']['options']['returnDeparture']);
        self::assertSame('2027-01-03T00:58', $fest['plan']['route']['homeAt']);

        $elClasico = $this->getEventDetails->execute('el-clasico', null, null, 'Нижний Тагил', 1, null, null, null, null, null, null, null);
        self::assertSame(['07:20', '11:00'], $elClasico['choices']['departures']);
        self::assertSame(['11:50', '12:30'], $elClasico['choices']['returns']);
        self::assertSame('11:50', $elClasico['plan']['route']['options']['returnDeparture']);
        self::assertSame('2026-12-27T22:05', $elClasico['plan']['route']['homeAt']);
        self::assertSame(47700, $elClasico['plan']['totalPrice']);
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

    public function testDoraReturnByAndSameCity(): void
    {
        $search = $this->searchEvents->execute('Нижний Тагил', null, null, '2026-12-26', 1, null, 'дора');
        self::assertCount(0, $search['list']);

        $card = $this->getEventDetails->execute('dora', null, null, 'Нижний Тагил', 1, null, '2026-12-26', null, null, null, null, null);
        self::assertNull($card['plan']);
        self::assertSame('RETURN_TOO_LATE', $card['issue']['code']);

        $sameCity = $this->getEventDetails->execute('dora', null, null, 'Екатеринбург', 1, null, '2026-12-26', null, null, null, null, null);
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

    public function testDoraOverBudgetExcess(): void
    {
        $card = $this->getEventDetails->execute('dora', null, null, 'Нижний Тагил', 1, null, null, 2700, null, null, null, null);
        self::assertNull($card['plan']);
        self::assertSame('OVER_BUDGET', $card['issue']['code']);
        self::assertSame(70, $card['issue']['excess']);
    }

    public function testTransferRequestLifecycleAndSessionIsolation(): void
    {
        $card = $this->getEventDetails->execute('dora', null, null, null, null, null, null, null, null, null, null, null);
        self::assertSame(45, $card['groupTransfer']['minPassengers']);
        self::assertSame(1200, $card['groupTransfer']['estimatedPrice']);
        self::assertSame('2026-12-25T18:00', $card['groupTransfer']['decisionBy']);
        $totalInitial = array_sum(array_column($card['groupTransfer']['stops'], 'passengers'));
        self::assertSame(42, $totalInitial);

        $put1 = $this->upsertTransfer->execute('dora', 'sess-1', 'Нижний Тагил', 1);
        self::assertSame(19, $put1['stops'][0]['passengers']);
        self::assertSame(43, array_sum(array_column($put1['stops'], 'passengers')));
        self::assertSame(['city' => 'Нижний Тагил', 'people' => 1], $put1['myRequest']);

        $put2 = $this->upsertTransfer->execute('dora', 'sess-1', 'Нижний Тагил', 1);
        self::assertSame(19, $put2['stops'][0]['passengers']);

        $cardSess2 = $this->getEventDetails->execute('dora', 'sess-2', null, null, null, null, null, null, null, null, null, null);
        self::assertSame(19, $cardSess2['groupTransfer']['stops'][0]['passengers']);
        self::assertNull($cardSess2['groupTransfer']['myRequest']);
        self::assertSame(['list' => [], 'transferRequests' => []], $this->getTrips->execute('sess-2'));

        $del = $this->deleteTransfer->execute('dora', 'sess-1');
        self::assertSame(18, $del['stops'][0]['passengers']);
        self::assertSame(42, array_sum(array_column($del['stops'], 'passengers')));
        self::assertNull($del['myRequest']);
        self::assertCount(0, $this->getTrips->execute('sess-1')['transferRequests']);
    }

    public function testConfirmedTransferBookingAndDeclinedFallback(): void
    {
        $this->storage->save(new CarrierService('nba-all-star', '2026-12-30', 'confirmed', 900, 0));

        $search = $this->searchEvents->execute('Нижний Тагил', 'Екатеринбург', null, null, 1, 3000, 'Автомобилист');
        self::assertCount(1, $search['list']);
        self::assertSame('Трансфер', $search['list'][0]['route']['mode']);
        self::assertSame(2400, $search['list'][0]['totalPrice']);

        $iset = $this->getEventDetails->execute('nba-all-star', null, null, 'Исеть', 1, null, null, null, null, null, null, null);
        self::assertSame([], $iset['choices']['departures']);
        self::assertSame([], $iset['choices']['returns']);
        self::assertSame([], $iset['choices']['hotels']);
        self::assertCount(1, $iset['choices']['formats']);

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

        $this->storage->save(new CarrierService('nba-all-star', '2026-12-30', 'declined', null, 0));

        $staleGet = $this->getEventDetails->execute('nba-all-star', 'sess-1', null, 'Нижний Тагил', 1, null, null, null, 'transfer', '15:45', 0, 0);
        self::assertSame(4970, $staleGet['plan']['totalPrice']);

        $savedGet = $this->getEventDetails->execute('nba-all-star', 'sess-1', $booked['bookingId'], null, null, null, null, null, null, null, null, null);
        self::assertSame(2400, $savedGet['plan']['totalPrice']);
        self::assertNull($savedGet['choices']);

        $this->expectException(NotFoundException::class);
        $this->getEventDetails->execute('nba-all-star', 'sess-2', $booked['bookingId'], null, null, null, null, null, null, null, null, null);
    }

    public function testSameCityWithHasTicketThrowsBadRequest(): void
    {
        $this->expectException(BadRequestException::class);
        $this->createBooking->execute('sess-1', [
            'eventId' => 'dora',
            'origin' => 'Екатеринбург',
            'people' => 1,
            'budget' => null,
            'hasTicket' => true,
            'options' => null,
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
