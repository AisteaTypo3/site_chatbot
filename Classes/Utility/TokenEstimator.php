<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Utility;

final class TokenEstimator
{
    public function estimate(string $text): int
    {
        if ($text === '') {
            return 0;
        }
        return (int)ceil(mb_strlen($text) / 4);
    }
}
