<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Service;

use Psr\Log\LoggerInterface;
use Aistea\SiteChatbot\Repository\ChunkRepository;
use Aistea\SiteChatbot\Retrieval\AnswerabilityGate;
use Aistea\SiteChatbot\Retrieval\ContextBuilder;
use Aistea\SiteChatbot\Retrieval\Retriever;
use Aistea\SiteChatbot\Utility\ExtensionConfig;
use Aistea\SiteChatbot\Utility\TextNormalizer;

class ChatService
{
    public function __construct(
        private readonly ExtensionConfig $config,
        private readonly Retriever $retriever,
        private readonly ContextBuilder $contextBuilder,
        private readonly OpenAiClientInterface $openAiClient,
        private readonly ChunkRepository $chunkRepository,
        private readonly TextNormalizer $textNormalizer,
        private readonly \Aistea\SiteChatbot\Repository\ChatLogRepository $chatLogRepository,
        private readonly LoggerInterface $logger
    ) {
    }

    public function ask(string $question, string $ipHash = ''): ChatResponse
    {
        if (!$this->config->isEnabled()) {
            return new ChatResponse('Der Chatbot ist derzeit deaktiviert.', [], $this->debugPayload('disabled', 'chatbot_disabled'));
        }

        $apiKey = $this->config->getOpenAiApiKey();

        $hits = $this->retriever->search($question, $this->config->getRetrievalTopK());
        $intent = $this->detectIntent($question);
        $filteredHits = $intent ? $this->filterHitsByIntent($hits, $intent) : [];
        $activeHits = $filteredHits !== [] ? $filteredHits : $hits;
        $gate = new AnswerabilityGate($this->config->getMinFulltextScore());
        $bestScore = $activeHits[0]->score ?? 0.0;

        if (!$gate->isAnswerable($activeHits)) {
            if ($this->config->isForceLlmOnHitsEnabled() && $activeHits !== []) {
                $context = $this->contextBuilder->build($activeHits, $this->config->getMaxContextChars());
                $sources = $this->buildSourcesFromHits($activeHits, $intent);
                $messages = $this->buildMessages($question, $context, $sources);
                try {
                    if ($apiKey === '') {
                        throw new \RuntimeException('OpenAI API key missing.');
                    }
                    $rawAnswer = $this->openAiClient->chat($messages, $this->config->getOpenAiModel(), $apiKey, 400);
                } catch (\Throwable $e) {
                    $this->logger->error('OpenAI call failed', ['error' => $e->getMessage()]);
                    if ($this->config->isExtractiveFallbackEnabled()) {
                        $response = $this->buildExtractiveResponse($question, $activeHits, $intent);
                        $this->logIfEnabled($question, $response, $ipHash);
                        return $this->withDebug($response, 'fallback', 'openai_failed', $bestScore);
                    }
                    return $this->withDebug(new ChatResponse('Es gab ein Problem beim Abrufen der Antwort.', $sources), 'error', 'openai_failed', $bestScore);
                }
                $answer = trim($rawAnswer);
                if ($answer === '') {
                    $answer = 'Ich kann das anhand der Website-Inhalte nicht sicher beantworten.';
                }
                $answer = $this->sanitizeAnswerLinks($answer, $sources);
                $answer .= "\n\nQuellen:" . $this->formatSourcesList($sources);
                $response = new ChatResponse($answer, $sources);
                $this->logIfEnabled($question, $response, $ipHash);
                return $this->withDebug($response, 'llm', 'forced_low_score', $bestScore);
            }
            if ($this->config->isExtractiveFallbackEnabled() && $activeHits !== []) {
                $response = $this->buildExtractiveResponse($question, $activeHits, $intent);
                $this->logIfEnabled($question, $response, $ipHash);
                return $this->withDebug($response, 'fallback', 'low_score', $bestScore);
            }
            $sources = $this->buildFallbackSources($question, $activeHits);
            $answer = "Ich kann das anhand der Website-Inhalte nicht sicher beantworten.";
            if ($sources !== []) {
                $answer .= "\n\nMögliche Seiten:" . $this->formatSourcesList($sources);
            }
            $response = new ChatResponse($answer, $sources);
            $this->logIfEnabled($question, $response, $ipHash);
            return $this->withDebug($response, 'blocked', 'low_score', $bestScore);
        }

        $context = $this->contextBuilder->build($activeHits, $this->config->getMaxContextChars());
        $sources = $this->buildSourcesFromHits($activeHits, $intent);
        $messages = $this->buildMessages($question, $context, $sources);

        try {
            if ($apiKey === '') {
                throw new \RuntimeException('OpenAI API key missing.');
            }
            $rawAnswer = $this->openAiClient->chat($messages, $this->config->getOpenAiModel(), $apiKey, 400);
        } catch (\Throwable $e) {
            $this->logger->error('OpenAI call failed', ['error' => $e->getMessage()]);
            if ($this->config->isExtractiveFallbackEnabled()) {
                $response = $this->buildExtractiveResponse($question, $activeHits, $intent);
                $this->logIfEnabled($question, $response, $ipHash);
                return $this->withDebug($response, 'fallback', 'openai_failed', $bestScore);
            }
            return $this->withDebug(new ChatResponse('Es gab ein Problem beim Abrufen der Antwort.', $sources), 'error', 'openai_failed', $bestScore);
        }

        $answer = trim($rawAnswer);
        if ($answer === '') {
            $answer = 'Ich kann das anhand der Website-Inhalte nicht sicher beantworten.';
        }

        $answer = $this->sanitizeAnswerLinks($answer, $sources);
        $answer .= "\n\nQuellen:" . $this->formatSourcesList($sources);

        $response = new ChatResponse($answer, $sources);
        $this->logIfEnabled($question, $response, $ipHash);
        return $this->withDebug($response, 'llm', 'ok', $bestScore);
    }

    private function buildExtractiveResponse(string $question, array $hits, ?string $intent = null): ChatResponse
    {
        $sources = $this->buildSourcesFromHits($hits, $intent);
        if ($intent !== null) {
            $intentAnswer = $this->buildIntentAnswer($intent, $hits, $sources);
            if ($intentAnswer !== null) {
                $intentAnswer .= "\n\nQuellen:" . $this->formatSourcesList($sources);
                return new ChatResponse($intentAnswer, $sources);
            }
        }

        $answer = $this->extractRelevantSentences($question, $hits);
        if ($answer === '') {
            $answer = 'Ich kann das anhand der Website-Inhalte nicht sicher beantworten.';
            if ($sources !== []) {
                $answer .= "\n\nMögliche Seiten:" . $this->formatSourcesList($sources);
            }
            return new ChatResponse($answer, $sources);
        }

        $answer .= "\n\nQuellen:" . $this->formatSourcesList($sources);
        return new ChatResponse($answer, $sources);
    }

    private function detectIntent(string $question): ?string
    {
        $q = mb_strtolower($question);
        $map = [
            'leistungen' => ['leistung', 'leistungen', 'services', 'service', 'angebot', 'angebote'],
            'portfolio' => ['portfolio', 'referenzen', 'arbeiten', 'projekte'],
            'kontakt' => ['kontakt', 'email', 'e-mail', 'telefon', 'anschrift', 'adresse', 'termin'],
            'about' => ['über mich', 'wer bist', 'wer ist', 'profil', 'about'],
            'impressum' => ['impressum', 'verantwortlich'],
            'datenschutz' => ['datenschutz', 'privacy', 'dsgvo'],
        ];
        foreach ($map as $intent => $keywords) {
            foreach ($keywords as $kw) {
                if (mb_strpos($q, $kw) !== false) {
                    return $intent;
                }
            }
        }
        return null;
    }

    private function buildIntentAnswer(string $intent, array $hits, array $sources): ?string
    {
        if ($hits === []) {
            return null;
        }

        $titleHints = [
            'leistungen' => ['leistung', 'leistungen', 'services', 'angebot'],
            'portfolio' => ['portfolio', 'arbeiten', 'projekte'],
            'kontakt' => ['kontakt', 'impressum'],
            'about' => ['über', 'about', 'profil'],
            'impressum' => ['impressum'],
            'datenschutz' => ['datenschutz'],
        ];
        $keywords = $titleHints[$intent] ?? [];
        $intentHits = $this->filterHitsByKeywords($hits, $keywords);
        if ($intentHits === []) {
            $intentHits = $hits;
        }

        $snippet = $this->extractRelevantSentences($intent, $intentHits, $keywords);
        if ($snippet !== '') {
            return $snippet;
        }

        if ($sources === []) {
            return null;
        }
        $preferred = $sources[0];
        return match ($intent) {
            'leistungen' => "Die Leistungen findest du auf der Seite „{$preferred['title']}“. Dort sind alle Services aufgelistet.",
            'portfolio' => "Das Portfolio findest du auf der Seite „{$preferred['title']}“. Schau dir die Projekte dort an.",
            'kontakt' => "Kontaktmöglichkeiten findest du auf der Seite „{$preferred['title']}“. Dort stehen E‑Mail und weitere Details.",
            'about' => "Mehr über die Person/den Hintergrund steht auf „{$preferred['title']}“.",
            'impressum' => "Das Impressum findest du auf „{$preferred['title']}“.",
            'datenschutz' => "Die Datenschutzerklärung findest du auf „{$preferred['title']}“.",
            default => null,
        };
    }

    private function extractRelevantSentences(string $question, array $hits, array $keywords = []): string
    {
        $tokens = preg_split('/\\s+/', mb_strtolower($question)) ?: [];
        $tokens = array_values(array_filter($tokens, static fn($t) => mb_strlen($t) >= 3));
        if ($keywords !== []) {
            foreach ($keywords as $kw) {
                $tokens[] = mb_strtolower($kw);
            }
        }
        $tokens = array_values(array_unique($tokens));
        $sentences = [];

        foreach ($hits as $hit) {
            $parts = preg_split('/(?<=[\\.\\!\\?])\\s+/u', $hit->content) ?: [];
            foreach ($parts as $part) {
                $part = trim($part);
                if ($part === '') {
                    continue;
                }
                $score = 0;
                $lower = mb_strtolower($part);
                foreach ($tokens as $token) {
                    if (mb_strpos($lower, $token) !== false) {
                        $score++;
                    }
                }
                if ($score > 0) {
                    $sentences[] = ['text' => $part, 'score' => $score];
                }
            }
        }

        if ($sentences === []) {
            return '';
        }

        usort($sentences, static fn($a, $b) => $b['score'] <=> $a['score']);
        $top = array_slice($sentences, 0, 3);
        $texts = array_map(static fn($s) => $s['text'], $top);
        return implode("\n", $texts);
    }

    private function buildMessages(string $question, string $context, array $sources): array
    {
        $sourceList = $this->formatSourcesList($sources, false);

        return [
            [
                'role' => 'system',
                'content' => 'Du bist ein freundlicher, professioneller AI‑Butler für diese Website. Du hilfst Nutzern, Inhalte zu finden und Fragen zu beantworten. Antworte ausschließlich anhand des bereitgestellten Kontexts. Keine externen Fakten, keine Spekulation. Wenn der Kontext nicht ausreicht, sage klar, dass es nicht eindeutig ist.'
            ],
            [
                'role' => 'developer',
                'content' => 'Regeln: 1) Antworte auf Deutsch, freundlich und klar. 2) Verwende nur Fakten aus dem Kontext. 3) Wenn nicht eindeutig: sage "Nicht eindeutig" und nenne die Quellen. 4) Keine Halluzinationen. 5) Verwende die Quellenliste genau wie gegeben. 6) Wenn passend, nenne die relevanteste Seite oder stelle eine kurze Rückfrage. 7) Wenn mehrere Einträge im Kontext sind, gib sie als übersichtliche HTML-Liste aus (<ul><li>...). 8) Achte auf Record-Grenzen (z. B. "[Record End]" oder Überschriften) und trenne Einträge sauber. 9) Kein Markdown und keine **Sternchen**.'
            ],
            [
                'role' => 'user',
                'content' => "Frage: {$question}\n\nKontext:\n{$context}\n\nQuellenliste:\n{$sourceList}"
            ],
        ];
    }

    private function buildSourcesFromHits(array $hits, ?string $intent = null): array
    {
        $sources = [];
        foreach ($hits as $hit) {
            $key = $hit->url . '|' . $hit->title;
            if (isset($sources[$key])) {
                continue;
            }
            $sources[$key] = [
                'title' => $hit->title,
                'url' => $hit->url,
                'score' => $hit->score,
            ];
            if (count($sources) >= $this->config->getMaxSources()) {
                break;
            }
        }
        $list = array_values($sources);
        return $intent ? $this->filterSourcesByIntent($list, $intent) : $list;
    }

    private function buildFallbackSources(string $question, array $hits): array
    {
        if ($hits !== []) {
            return $this->buildSourcesFromHits($hits);
        }
        $normalized = $this->textNormalizer->normalize($question);
        if ($normalized === '') {
            return [];
        }
        $rows = $this->chunkRepository->findTopDocsLike($normalized, $this->config->getMaxSources());
        $sources = [];
        foreach ($rows as $row) {
            $sources[] = [
                'title' => (string)$row['title'],
                'url' => (string)$row['url'],
                'score' => 0.0,
            ];
        }
        return $sources;
    }

    private function formatSourcesList(array $sources, bool $leadingNewline = true): string
    {
        if ($sources === []) {
            return '';
        }
        $lines = [];
        foreach ($sources as $source) {
            $lines[] = sprintf("- %s (%s)", $source['title'] ?: 'Unbenannte Seite', $source['url']);
        }
        return ($leadingNewline ? "\n" : '') . implode("\n", $lines);
    }

    private function filterHitsByIntent(array $hits, string $intent): array
    {
        $keywordsMap = [
            'leistungen' => ['leistung', 'leistungen', 'service', 'services', 'angebot'],
            'portfolio' => ['portfolio', 'arbeiten', 'projekte', 'referenzen'],
            'kontakt' => ['kontakt', 'email', 'e-mail', 'formular', 'anschrift'],
        ];
        $keywords = $keywordsMap[$intent] ?? [];
        if ($keywords === []) {
            return [];
        }
        return $this->filterHitsByKeywords($hits, $keywords);
    }

    private function filterHitsByKeywords(array $hits, array $keywords): array
    {
        $filtered = [];
        foreach ($hits as $hit) {
            $haystack = mb_strtolower($hit->title . "\n" . $hit->content);
            foreach ($keywords as $kw) {
                if (mb_strpos($haystack, mb_strtolower($kw)) !== false) {
                    $filtered[] = $hit;
                    break;
                }
            }
        }
        return $filtered;
    }

    private function filterSourcesByIntent(array $sources, string $intent): array
    {
        $blocklist = ['datenschutz', 'impressum', 'login'];
        $filtered = [];
        foreach ($sources as $source) {
            $title = mb_strtolower((string)($source['title'] ?? ''));
            $url = mb_strtolower((string)($source['url'] ?? ''));
            $isBlocked = false;
            foreach ($blocklist as $b) {
                if (str_contains($title, $b) || str_contains($url, $b)) {
                    $isBlocked = true;
                    break;
                }
            }
            if ($isBlocked && in_array($intent, ['leistungen', 'portfolio', 'kontakt'], true)) {
                continue;
            }
            $filtered[] = $source;
        }
        return $filtered !== [] ? $filtered : $sources;
    }

    private function sanitizeAnswerLinks(string $answer, array $sources): string
    {
        if ($answer === '' || $sources === []) {
            return $answer;
        }
        $allowed = [];
        foreach ($sources as $source) {
            if (!empty($source['url'])) {
                $allowed[] = (string)$source['url'];
            }
        }
        if ($allowed === []) {
            return $answer;
        }

        return preg_replace_callback(
            '/https?:\\/\\/[^\\s\\)\\]]+/i',
            static function ($m) use ($allowed) {
                $url = $m[0];
                foreach ($allowed as $ok) {
                    if (str_starts_with($url, $ok)) {
                        return $url;
                    }
                }
                return $allowed[0];
            },
            $answer
        ) ?? $answer;
    }


    private function logIfEnabled(string $question, ChatResponse $response, string $ipHash): void
    {
        if (!$this->config->isChatLogEnabled()) {
            return;
        }
        try {
            $this->chatLogRepository->insert([
                'tstamp' => time(),
                'ip_hash' => $ipHash,
                'question' => $question,
                'answer' => $response->answer,
                'sources' => json_encode($response->sources, JSON_THROW_ON_ERROR),
            ]);
        } catch (\Throwable $e) {
            $this->logger->warning('Chat log insert failed', ['error' => $e->getMessage()]);
        }
    }

    private function withDebug(ChatResponse $response, string $mode, string $reason, float $score): ChatResponse
    {
        if (!$this->config->isDebugEnabled()) {
            return $response;
        }
        return new ChatResponse($response->answer, $response->sources, [
            'mode' => $mode,
            'reason' => $reason,
            'score' => $score,
        ]);
    }

    private function debugPayload(string $mode, string $reason): array
    {
        if (!$this->config->isDebugEnabled()) {
            return [];
        }
        return [
            'mode' => $mode,
            'reason' => $reason,
            'score' => 0,
        ];
    }
}
