<?php

namespace Beike\Ai\Support;

use Illuminate\Support\Collection;

class AiAdminLocale
{
    public static function resolve(?string $preferred = null): string
    {
        foreach (self::fallbackChain($preferred) as $code) {
            if (self::isEnabled($code)) {
                return $code;
            }
        }

        return 'en';
    }

    /**
     * @return list<string>
     */
    public static function fallbackChain(?string $preferred = null): array
    {
        $chain = [];

        $push = function (string $code) use (&$chain): void {
            $code = self::normalize($code);
            if ($code !== '' && ! in_array($code, $chain, true)) {
                $chain[] = $code;
            }
        };

        if ($preferred !== null && $preferred !== '') {
            $push($preferred);
        }

        if (function_exists('locale')) {
            $push((string) locale());
        }

        if (function_exists('system_setting')) {
            $push((string) system_setting('base.locale', 'en'));
        }

        if (function_exists('locales')) {
            foreach (locales() as $language) {
                $push((string) (is_array($language) ? ($language['code'] ?? '') : ($language->code ?? '')));
            }
        }

        $push('en');

        return $chain;
    }

    /**
     * @param Collection<int, object>|array<string|int, object|array<string, mixed>> $descriptions
     */
    public static function pickLocalizedRow(Collection|array $descriptions, ?string $locale = null, string $field = 'name'): string
    {
        $indexed = self::indexDescriptions($descriptions);

        foreach (self::fallbackChain($locale) as $code) {
            $row = $indexed[$code] ?? null;
            if ($row === null) {
                continue;
            }

            $value = self::readField($row, $field);
            if ($value !== '') {
                return $value;
            }
        }

        foreach ($indexed as $row) {
            $value = self::readField($row, $field);
            if ($value !== '') {
                return $value;
            }
        }

        return '';
    }

    /**
     * @param Collection<int, object>|array<string|int, object|array<string, mixed>> $descriptions
     */
    public static function indexDescriptions(Collection|array $descriptions): array
    {
        if ($descriptions instanceof Collection) {
            $descriptions = $descriptions->all();
        }

        $indexed = [];
        foreach ($descriptions as $key => $row) {
            if (is_string($key) && ! is_numeric($key)) {
                $indexed[self::normalize($key)] = $row;

                continue;
            }

            $locale = is_array($row) ? ($row['locale'] ?? '') : ($row->locale ?? '');
            $locale = self::normalize((string) $locale);
            if ($locale !== '') {
                $indexed[$locale] = $row;
            }
        }

        return $indexed;
    }

    public static function normalize(string $locale): string
    {
        return str_replace('-', '_', strtolower(trim($locale)));
    }

    private static function readField(object|array $row, string $field): string
    {
        return trim((string) (is_array($row) ? ($row[$field] ?? '') : ($row->{$field} ?? '')));
    }

    private static function isEnabled(string $locale): bool
    {
        if (! function_exists('locales')) {
            return true;
        }

        $available = collect(locales())
            ->pluck('code')
            ->map(fn ($code) => self::normalize((string) $code))
            ->filter()
            ->values();

        return $available->isEmpty() || $available->contains($locale);
    }
}
