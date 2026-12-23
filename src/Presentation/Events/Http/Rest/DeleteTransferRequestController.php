<?php

declare(strict_types=1);

namespace App\Presentation\Events\Http\Rest;

use App\Application\Events\UseCase\DeleteTransferRequestUseCase;
use App\Presentation\Events\Http\SessionCookieHelper;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Transfer')]
final class DeleteTransferRequestController extends AbstractController
{
    public function __construct(
        private readonly DeleteTransferRequestUseCase $useCase,
        private readonly SessionCookieHelper $sessionHelper,
    ) {
    }

    #[Route('/events/{eventId}/transfer-request', name: 'api_events_transfer_request_delete', methods: ['DELETE'])]
    #[OA\Delete(
        path: '/api/events/{eventId}/transfer-request',
        summary: 'Отозвать заявку на групповой трансфер',
        parameters: [
            new OA\Parameter(name: 'eventId', in: 'path', required: true, schema: new OA\Schema(type: 'string', example: 'nba-all-star')),
        ],
        responses: [
            new OA\Response(response: 200, description: 'Обновлённый объект трансфера с myRequest: null'),
            new OA\Response(response: 404, description: 'Мероприятие не найдено'),
        ],
    )]
    public function __invoke(string $eventId, Request $request): JsonResponse
    {
        $result = $this->useCase->execute(
            eventId: $eventId,
            sessionId: $this->sessionHelper->getSessionId($request),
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
