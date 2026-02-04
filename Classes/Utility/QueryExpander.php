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
        }
        $expanded = array_values(array_unique(array_filter($expanded)));
        return implode(' ', $expanded);
    }
}
