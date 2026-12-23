<?php

declare(strict_types=1);

namespace App\Presentation\Events\Http\Rest;

use App\Application\Events\UseCase\SearchEventsUseCase;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Events')]
final class SearchEventsController extends AbstractController
{
    public function __construct(
        private readonly SearchEventsUseCase $useCase,
    ) {
    }

    #[Route('/events', name: 'api_events_search', methods: ['GET'])]
    #[OA\Get(
        path: '/api/events',
        summary: 'Поиск мероприятий с расчётом маршрута и полной цены',
        parameters: [
            new OA\Parameter(name: 'origin', in: 'query', required: true, schema: new OA\Schema(type: 'string', example: 'Нижний Тагил')),
            new OA\Parameter(name: 'destination', in: 'query', required: false, schema: new OA\Schema(type: 'string', example: 'Екатеринбург')),
            new OA\Parameter(name: 'departureFrom', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date', example: '2026-12-26')),
            new OA\Parameter(name: 'returnBy', in: 'query', required: false, schema: new OA\Schema(type: 'string', format: 'date', example: '2026-12-27')),
            new OA\Parameter(name: 'people', in: 'query', required: true, schema: new OA\Schema(type: 'integer', minimum: 1, maximum: 12, example: 1)),
            new OA\Parameter(name: 'budget', in: 'query', required: false, schema: new OA\Schema(type: 'integer', minimum: 1, example: 3000)),
            new OA\Parameter(name: 'query', in: 'query', required: false, schema: new OA\Schema(type: 'string', example: 'мукка')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Найденные сеансы с рассчитанным маршрутом и ценой'),
            new OA\Response(response: 400, description: 'Некорректные параметры поиска'),
        ],
    )]
    public function __invoke(Request $request): JsonResponse
    {
        $query = $request->query;

        $result = $this->useCase->execute(
            origin: $query->has('origin') ? (string) $query->get('origin') : null,
            destination: $query->has('destination') ? (string) $query->get('destination') : null,
            departureFrom: $query->has('departureFrom') ? (string) $query->get('departureFrom') : null,
            returnBy: $query->has('returnBy') ? (string) $query->get('returnBy') : null,
            peopleRaw: $query->has('people') ? $query->all()['people'] : null,
            budgetRaw: $query->has('budget') ? $query->all()['budget'] : null,
            query: $query->has('query') ? (string) $query->get('query') : null,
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
