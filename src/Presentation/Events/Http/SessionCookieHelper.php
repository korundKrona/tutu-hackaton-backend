<?php

declare(strict_types=1);

namespace App\Presentation\Events\Http;

use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Uid\Uuid;

final class SessionCookieHelper
{
    public const string COOKIE_NAME = 'tutu_session';
    private const int COOKIE_TTL_SECONDS = 2592000; // 30 days

    public function getSessionId(Request $request): ?string
    {
        $val = $request->cookies->get(self::COOKIE_NAME);
        if (!is_string($val) || trim($val) === '') {
            return null;
        }

        return trim($val);
    }

    /**
     * @return array{sessionId: string, isNew: bool}
     */
    public function getOrCreateSessionId(Request $request): array
    {
        $existing = $this->getSessionId($request);
        if ($existing !== null) {
            return ['sessionId' => $existing, 'isNew' => false];
        }

        return ['sessionId' => Uuid::v4()->toRfc4122(), 'isNew' => true];
    }

    public function attachSessionCookie(Response $response, string $sessionId): void
    {
        $cookie = Cookie::create(self::COOKIE_NAME)
            ->withValue($sessionId)
            ->withExpires(time() + self::COOKIE_TTL_SECONDS)
            ->withPath('/api')
            ->withHttpOnly(true)
            ->withSameSite(Cookie::SAMESITE_LAX);

        $response->headers->setCookie($cookie);
    }
}
