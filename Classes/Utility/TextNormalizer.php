<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Utility;

final class TextNormalizer
{
    public function normalize(string $input): string
    {
        $text = mb_strtolower(trim($input));
        $text = preg_replace('/[\r\n\t]+/u', ' ', $text);
        $text = preg_replace('/\s{2,}/u', ' ', $text);
        return $text ?? '';
    }
}
