<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Utility;

final class HtmlTextExtractor
{
    public function extract(string $html): string
    {
        if ($html === '') {
            return '';
        }

        $replacements = [
            '</h1>' => "\n\n",
            '</h2>' => "\n\n",
            '</h3>' => "\n\n",
            '</h4>' => "\n\n",
            '</h5>' => "\n\n",
            '</h6>' => "\n\n",
            '</p>' => "\n\n",
            '</li>' => "\n",
            '</ul>' => "\n\n",
            '</ol>' => "\n\n",
            '<br>' => "\n",
            '<br/>' => "\n",
            '<br />' => "\n",
        ];

        $text = str_ireplace(array_keys($replacements), array_values($replacements), $html);
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/[\r\t]+/u', ' ', $text);
        $text = preg_replace('/\n{3,}/u', "\n\n", $text);
        $text = preg_replace('/\s{2,}/u', ' ', $text);
        return trim($text ?? '');
    }
}
