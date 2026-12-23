<?php

declare(strict_types=1);

namespace App\Application\Events\Domain\Service;

use App\Application\Events\Domain\Model\Event;

final class SearchQueryMatcher
{
    private const array CATEGORY_LABELS = [
        'concerts' => 'концерты',
        'sports' => 'спорт',
        'theatre' => 'театр',
        'festivals' => 'фестивали',
    ];

    public function matches(Event $event, ?string $query): bool
    {
        if ($query === null) {
            return true;
        }

        $normalizedQuery = $this->normalize($query);
        if ($normalizedQuery === '') {
            return true;
        }

        $words = preg_split('/\s+/u', $normalizedQuery, -1, PREG_SPLIT_NO_EMPTY);
        if ($words === false || $words === []) {
            return true;
        }

        $fields = [
            $this->normalize($event->title),
            $this->normalize($event->city),
            $this->normalize($event->venue),
            $this->normalize(self::CATEGORY_LABELS[$event->category] ?? $event->category),
        ];

        if ($event->sport !== null && $event->sport !== '') {
            $fields[] = $this->normalize($event->sport);
            $fields[] = 'матч';
        }

        $haystack = implode(' ', $fields);

        foreach ($words as $word) {
            if (!str_contains($haystack, $word)) {
                return false;
            }
        }

        return true;
    }

    private function normalize(string $text): string
    {
        $lower = mb_strtolower($text, 'UTF-8');
        $noYo = str_replace('ё', 'е', $lower);
        $clean = preg_replace('/[^\p{L}\p{N}]+/u', ' ', $noYo) ?? $noYo;

        return trim($clean);
    }
}
