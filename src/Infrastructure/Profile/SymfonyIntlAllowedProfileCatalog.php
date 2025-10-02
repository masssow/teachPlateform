<?php

namespace App\Infrastructure\Profile;

use App\Domain\Profile\AllowedProfileCatalogInterface;
use DateTimeImmutable;
use DateTimeZone;
use Symfony\Component\Intl\Languages;
use Symfony\Component\Intl\Timezones;

final class SymfonyIntlAllowedProfileCatalog implements AllowedProfileCatalogInterface
{
    public function __construct(private string $uiLocale = 'fr') {}

    public function languages(): array
    {
        $names = Languages::getNames($this->uiLocale);
        $whitelist = ['ar', 'fr', 'en', 'es', 'tr', 'ur', 'id', 'ms', 'fa', 'bn', 'de', 'it', 'nl', 'pt', 'ru'];
        $filtered = array_intersect_key($names, array_flip($whitelist));

        $out = [];
        foreach ($filtered as $code => $label) {
            $out[] = ['code' => (string) $code, 'label' => (string) $label];
        }
        usort($out, fn($a, $b) => strcasecmp($a['label'], $b['label']));
        return $out;
    }

    public function timezones(): array
    {
        $names = Timezones::getNames($this->uiLocale);
        $now = new DateTimeImmutable('now');

        $out = [];
        foreach (DateTimeZone::listIdentifiers(DateTimeZone::ALL) as $id) {
            $tz = new DateTimeZone($id);
            $offsetMin = (int) round($tz->getOffset($now) / 60);
            $label = $names[$id] ?? $id;
            $out[] = [
                'id' => $id,
                'label' => $this->formatTzLabel($id, $label, $offsetMin),
                'offsetMinutes' => $offsetMin,
            ];
        }
        usort($out, fn($a, $b) => [$a['offsetMinutes'], $a['id']] <=> [$b['offsetMinutes'], $b['id']]);
        return $out;
    }

    private function formatTzLabel(string $id, string $localizedName, int $offsetMin): string
    {
        $sign = $offsetMin >= 0 ? '+' : '-';
        $abs = abs($offsetMin);
        $hh = str_pad((string) floor($abs / 60), 2, '0', STR_PAD_LEFT);
        $mm = str_pad((string) ($abs % 60), 2, '0', STR_PAD_LEFT);
        return sprintf('(UTC%s%s:%s) %s — %s', $sign, $hh, $mm, $id, $localizedName);
    }
}
