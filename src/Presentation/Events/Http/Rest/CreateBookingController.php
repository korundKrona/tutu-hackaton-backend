<?php

declare(strict_types=1);

namespace App\Presentation\Events\Http\Rest;

use App\Application\Events\Exception\BadRequestException;
use App\Application\Events\UseCase\CreateBookingUseCase;
use App\Presentation\Events\Http\SessionCookieHelper;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class CreateBookingController extends AbstractController
{
    public function __construct(
        private readonly CreateBookingUseCase $useCase,
        private readonly SessionCookieHelper $sessionHelper,
    ) {
    }

    #[Route('/trips', name: 'api_events_trips_create', methods: ['POST'])]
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
