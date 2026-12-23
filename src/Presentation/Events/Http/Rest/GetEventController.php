<?php

declare(strict_types=1);

namespace App\Presentation\Events\Http\Rest;

use App\Application\Events\UseCase\GetEventDetailsUseCase;
use App\Presentation\Events\Http\SessionCookieHelper;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class GetEventController extends AbstractController
{
    public function __construct(
        private readonly GetEventDetailsUseCase $useCase,
        private readonly SessionCookieHelper $sessionHelper,
    ) {
    }

    #[Route('/events/{eventId}', name: 'api_events_details', methods: ['GET'])]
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
