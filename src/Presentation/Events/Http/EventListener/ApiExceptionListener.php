<?php

declare(strict_types=1);

namespace App\Presentation\Events\Http\EventListener;

use App\Application\Events\Exception\BadRequestException;
use App\Application\Events\Exception\NotFoundException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::EXCEPTION)]
final class ApiExceptionListener
{
    public function __invoke(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        $path = $request->getPathInfo();

        if (!str_starts_with($path, '/api/') || str_starts_with($path, '/api/v1/')) {
            return;
        }

        $throwable = $event->getThrowable();

        if ($throwable instanceof BadRequestException) {
            $response = new JsonResponse([
                'status' => 'bad-request',
                'message' => $throwable->getMessage(),
                'errors' => $throwable->errors,
                'result' => null,
            ], 400);
        } elseif ($throwable instanceof NotFoundException) {
            $response = new JsonResponse([
                'status' => 'not-found',
                'message' => $throwable->getMessage(),
                'errors' => [],
                'result' => null,
            ], 404);
        } elseif ($throwable instanceof HttpExceptionInterface) {
            $statusCode = $throwable->getStatusCode();
            $status = match ($statusCode) {
                400 => 'bad-request',
                404 => 'not-found',
                default => 'error',
            };
            $response = new JsonResponse([
                'status' => $status,
                'message' => $throwable->getMessage() !== '' ? $throwable->getMessage() : 'Ошибка запроса.',
                'errors' => [],
                'result' => null,
            ], $statusCode);
        } else {
            $response = new JsonResponse([
                'status' => 'error',
                'message' => 'Внутренняя ошибка сервиса.',
                'errors' => [$throwable->getMessage(),],
                'result' => null,
            ], 500);
        }

        $response->headers->set('Cache-Control', 'no-store');
        $response->setEncodingOptions(JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $event->setResponse($response);
    }
}
