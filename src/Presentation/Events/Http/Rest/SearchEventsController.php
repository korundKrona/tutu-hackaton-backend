<?php

declare(strict_types=1);

namespace App\Presentation\Events\Http\Rest;

use App\Application\Events\UseCase\SearchEventsUseCase;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class SearchEventsController extends AbstractController
{
    public function __construct(
        private readonly SearchEventsUseCase $useCase,
    ) {
    }

    #[Route('/events', name: 'api_events_search', methods: ['GET'])]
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
