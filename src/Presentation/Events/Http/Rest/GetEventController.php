<?php

declare(strict_types=1);

namespace App\Presentation\Events\Http\Rest;

use App\Application\Events\UseCase\GetEventDetailsUseCase;
use App\Presentation\Events\Http\SessionCookieHelper;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Events')]
final class GetEventController extends AbstractController
{
    public function __construct(
        private readonly GetEventDetailsUseCase $useCase,
        private readonly SessionCookieHelper $sessionHelper,
    ) {
    }

    #[Route('/events/{eventId}', name: 'api_events_details', methods: ['GET'])]
    #[OA\Get(
        path: '/api/events/{eventId}',
        summary: 'Карточка мероприятия, расчёт поездки, альтернативы или просмотр бронирования',
        parameters: [
            new OA\Parameter(name: 'eventId', in: 'path', required: true, schema: new OA\Schema(type: 'string', example: 'dora')),
            new OA\Parameter(name: 'bookingId', in: 'query', required: false, schema: new OA\Schema(type: 'string')),
            new OA\Parameter(name: 'origin', in: 'query', required: false, schema: new OA\Schema(type: 'string', example: 'Нижний Тагил')),
            new OA\Parameter(name: 'people', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 12, example: 2)),
            new OA\Parameter(name: 'departureFrom', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'returnBy', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date')),
            new OA\Parameter(name: 'budget', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, example: 10000)),
            new OA\Parameter(name: 'hasTicket', in: 'query', required: false, schema: new OA\Schema(type: 'boolean', example: false)),
            new OA\Parameter(name: 'service', in: 'query', required: false, schema: new OA\Schema(type: 'string', example: 'transfer')),
            new OA\Parameter(name: 'departure', in: 'query', required: false, schema: new OA\Schema(type: 'string', example: '15:45')),
            new OA\Parameter(name: 'returnDeparture', in: 'query', required: false, schema: new OA\Schema(type: 'string', example: '08:00')),
            new OA\Parameter(name: 'nights', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 0, maximum: 2, example: 1)),
            new OA\Parameter(name: 'hotel', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 0, example: 0)),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Данные карточки, расчёт, варианты выбора и трансфер'),
            new OA\Response(response: 400, description: 'Некорректные параметры расчёта'),
            new OA\Response(response: 404, description: 'Мероприятие или бронирование не найдено'),
        ],
    )]
    public function __invoke(string $eventId, Request $request): JsonResponse
    {
        $query = $request->query;
        $all = $query->all();

        $result = $this->useCase->execute(
            eventId: $eventId,
            sessionId: $this->sessionHelper->getSessionId($request),
            bookingId: $query->has('bookingId') ? (string) $query->get('bookingId') : null,
            origin: $query->has('origin') ? (string) $query->get('origin') : null,
            peopleRaw: $all['people'] ?? null,
            departureFrom: $query->has('departureFrom') ? (string) $query->get('departureFrom') : null,
            returnBy: $query->has('returnBy') ? (string) $query->get('returnBy') : null,
            budgetRaw: $all['budget'] ?? null,
            service: $query->has('service') ? (string) $query->get('service') : null,
            departure: $query->has('departure') ? (string) $query->get('departure') : null,
            nightsRaw: $all['nights'] ?? null,
            hotelRaw: $all['hotel'] ?? null,
            hasTicketRaw: $all['hasTicket'] ?? null,
            returnDeparture: $query->has('returnDeparture') ? (string) $query->get('returnDeparture') : null,
        );

        $response = $this->json([
            'status' => 'success',
            'message' => null,
            'result' => $result,
        ]);
        $response->setEncodingOptions(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $response;
    }
}
