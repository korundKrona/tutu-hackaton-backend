<?php

declare(strict_types=1);

namespace App\Presentation\Events\Http\Rest;

use App\Application\Events\UseCase\GetMainEventsUseCase;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class GetMainController extends AbstractController
{
    public function __construct(
        private readonly GetMainEventsUseCase $useCase,
    ) {
    }

    #[Route('/main', name: 'api_events_main', methods: ['GET'])]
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
