<?php

declare(strict_types=1);

namespace App\Presentation\Events\Http\Rest;

use App\Application\Events\Exception\BadRequestException;
use App\Application\Events\UseCase\CreateBookingUseCase;
use App\Presentation\Events\Http\SessionCookieHelper;
use OpenApi\Attributes as OA;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

#[OA\Tag(name: 'Trips')]
final class CreateBookingController extends AbstractController
{
    public function __construct(
        private readonly CreateBookingUseCase $useCase,
        private readonly SessionCookieHelper $sessionHelper,
    ) {
    }

    #[Route('/trips', name: 'api_events_trips_create', methods: ['POST'])]
    #[OA\Post(
        path: '/api/trips',
        summary: 'Забронировать поездку',
        requestBody: new OA\RequestBody(
            required: true,
            content: new OA\JsonContent(
                required: ['eventId', 'origin', 'people', 'budget', 'options'],
                properties: [
                    new OA\Property(property: 'eventId', type: 'string', example: 'nba-all-star'),
                    new OA\Property(property: 'origin', type: 'string', example: 'Нижний Тагил'),
                    new OA\Property(property: 'people', type: 'integer', minimum: 1, maximum: 12, example: 1),
                    new OA\Property(property: 'budget', type: 'integer', nullable: true, example: 5000),
                    new OA\Property(property: 'hasTicket', type: 'boolean', example: false),
                    new OA\Property(
                        property: 'options',
                        type: 'object',
                        nullable: true,
                        properties: [
                            new OA\Property(property: 'service', type: 'string', nullable: true, example: 'transfer'),
                            new OA\Property(property: 'departure', type: 'string', example: '15:45'),
                            new OA\Property(property: 'returnDeparture', type: 'string', nullable: true, example: '08:00'),
                            new OA\Property(property: 'nights', type: 'integer', minimum: 0, maximum: 2, example: 1),
                            new OA\Property(property: 'hotel', type: 'integer', minimum: 0, example: 0),
                        ],
                    ),
                ],
            ),
        ),
        responses: [
            new OA\Response(response: 200, description: 'Созданное бронирование { bookingId, trip, budget }'),
            new OA\Response(response: 400, description: 'Вариант недоступен или превышен бюджет'),
            new OA\Response(response: 404, description: 'Мероприятие не найдено'),
        ],
    )]
    public function __invoke(Request $request): JsonResponse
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
        $result = $this->useCase->execute($session['sessionId'], $payload);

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
