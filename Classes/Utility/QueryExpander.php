<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Utility;

final class QueryExpander
{
    private array $synonyms = [
        'portfolio' => ['arbeiten', 'projekte', 'referenzen'],
        'arbeiten' => ['portfolio', 'projekte', 'referenzen'],
        'projekte' => ['portfolio', 'arbeiten', 'referenzen'],
        'referenzen' => ['portfolio', 'arbeiten', 'projekte'],
        'leistungen' => ['service', 'services', 'angebot', 'angebote'],
        'leistung' => ['service', 'services', 'angebot', 'angebote'],
        'service' => ['leistungen', 'angebote'],
        'services' => ['leistungen', 'angebote'],
        'kontakt' => ['email', 'e-mail', 'telefon', 'anschrift', 'adresse'],
        'über' => ['about', 'profil'],
        'about' => ['über', 'profil'],
        'impressum' => ['verantwortlich'],
        'datenschutz' => ['privacy', 'dsgvo'],
    ];

    public function expand(string $normalizedQuery): string
    {
        $tokens = preg_split('/\s+/', $normalizedQuery) ?: [];
        $expanded = $tokens;
        foreach ($tokens as $token) {
            $token = trim($token);
            if ($token === '') {
                continue;
            }
            if (isset($this->synonyms[$token])) {
                $expanded = array_merge($expanded, $this->synonyms[$token]);
            }
            $expanded = array_merge($expanded, $this->expandPluralSingular($token));
        }
        $expanded = array_values(array_unique(array_filter($expanded)));
        return implode(' ', $expanded);
    }

    /**
     * Basic singular/plural expansion for German/English.
     * Keeps it lightweight to avoid over-expanding.
     *
     * @return string[]
     */
    private function expandPluralSingular(string $token): array
    {
        $t = mb_strtolower($token);
        if (mb_strlen($t) < 3 || !preg_match('/^[a-zäöüß]+$/u', $t)) {
            return [];
        }
        $variants = [];
        // English plural
        if (!str_ends_with($t, 's')) {
            $variants[] = $t . 's';
        } else {
            $variants[] = mb_substr($t, 0, -1);
        }
        // German common plurals
        foreach (['e', 'en', 'n', 'er'] as $suffix) {
            if (!str_ends_with($t, $suffix)) {
                $variants[] = $t . $suffix;
            } else {
                $variants[] = mb_substr($t, 0, -mb_strlen($suffix));
            }
        }
        return array_values(array_unique(array_filter($variants, static fn($v) => $v !== $t && $v !== '')));
    }
}
