<?php

declare(strict_types=1);

namespace App\Presentation\Events\Http\Rest;

use App\Application\Events\UseCase\GetTripsUseCase;
use App\Presentation\Events\Http\SessionCookieHelper;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Trips')]
final class GetTripsController extends AbstractController
{
    public function __construct(
        private readonly GetTripsUseCase $useCase,
        private readonly SessionCookieHelper $sessionHelper,
    ) {
    }

    #[Route('/trips', name: 'api_events_trips_list', methods: ['GET'])]
    #[OA\Get(
        path: '/api/trips',
        summary: 'Мои поездки — оформленные бронирования и заявки на трансфер',
        responses: [
            new OA\Response(response: 200, description: 'Списки list и transferRequests для текущей сессии'),
        ],
    )]
    public function __invoke(Request $request): JsonResponse
    {
        $result = $this->useCase->execute($this->sessionHelper->getSessionId($request));

        $response = $this->json([
            'status' => 'success',
            'message' => null,
            'result' => $result,
        ]);
        $response->setEncodingOptions(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $response;
    }
}
