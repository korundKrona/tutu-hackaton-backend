<?php

declare(strict_types=1);

namespace App\Presentation\Events\Http\Rest;

use App\Application\Events\Exception\BadRequestException;
use App\Application\Events\UseCase\UpsertTransferRequestUseCase;
use App\Presentation\Events\Http\SessionCookieHelper;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Transfer')]
final class PutTransferRequestController extends AbstractController
{
    public function __construct(
        private readonly UpsertTransferRequestUseCase $useCase,
        private readonly SessionCookieHelper $sessionHelper,
    ) {
    }

    #[Route('/events/{eventId}/transfer-request', name: 'api_events_transfer_request_put', methods: ['PUT'])]
    #[OA\Put(
        path: '/api/events/{eventId}/transfer-request',
        summary: 'Создать или заменить заявку на групповой трансфер',
        parameters: [
            new OA\Parameter(name: 'eventId', in: 'path', required: true, schema: new OA\Schema(type: 'string', example: 'nba-all-star')),
        ],
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['city', 'people'],
                properties: [
                    new OA\Property(property: 'city', type: 'string', example: 'Нижний Тагил'),
                    new OA\Property(property: 'people', type: 'integer', minimum: 1, example: 1),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Обновлённый объект трансфера с остановками и myRequest'),
            new OA\Response(response: 400, description: 'Некорректная остановка, количество мест или сбор закрыт'),
            new OA\Response(response: 404, description: 'Мероприятие не найдено'),
        ],
    )]
    public function __invoke(string $eventId, Request $request): JsonResponse
    {
        try {
            $payload = json_decode($request->getContent(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new BadRequestException('Некорректный JSON в теле запроса.');
        }

        if (!is_array($payload)) {
            throw new BadRequestException('Некорректное тело запроса.');
        }

        $session = $this->sessionHelper->getOrCreateSessionId($request);
        $result = $this->useCase->execute(
            eventId: $eventId,
            sessionId: $session['sessionId'],
            cityRaw: $payload['city'] ?? null,
            peopleRaw: $payload['people'] ?? null,
        );

        $response = $this->json([
            'status' => 'success',
            'message' => null,
            'result' => $result,
        ]);
        $response->setEncodingOptions(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        if ($session['isNew']) {
            $this->sessionHelper->attachSessionCookie($response, $session['sessionId']);
        }

        return $response;
    }
}
