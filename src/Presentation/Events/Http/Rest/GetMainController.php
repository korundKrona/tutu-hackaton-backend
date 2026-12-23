<?php

declare(strict_types=1);

namespace App\Presentation\Events\Http\Rest;

use App\Application\Events\UseCase\GetMainEventsUseCase;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Events')]
final class GetMainController extends AbstractController
{
    public function __construct(
        private readonly GetMainEventsUseCase $useCase,
    ) {
    }

    #[Route('/main', name: 'api_events_main', methods: ['GET'])]
    #[OA\Get(
        path: '/api/main',
        summary: 'Главная — подборка «Яркие события»',
        responses: [
            new OA\Response(response: 200, description: 'Список будущих сеансов в порядке показа'),
        ],
    )]
    public function __invoke(): JsonResponse
    {
        $response = $this->json([
            'status' => 'success',
            'message' => null,
            'result' => $this->useCase->execute(),
        ]);
        $response->setEncodingOptions(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        return $response;
    }
}
