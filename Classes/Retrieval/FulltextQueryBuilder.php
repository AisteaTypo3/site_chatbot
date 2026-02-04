<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Retrieval;

use Doctrine\DBAL\ParameterType;

final class FulltextQueryBuilder
{
    public function build(string $query, int $limit): array
    {
        $sql = 'SELECT c.uid, c.doc_uid, c.chunk_index, c.content, c.tokens_estimate, c.meta, '
            . 'd.title, d.url, d.page_id, d.sys_language_uid, '
            . 'MATCH(c.content) AGAINST (:q IN NATURAL LANGUAGE MODE) AS score '
            . 'FROM tx_sitechatbot_chunk c '
            . 'INNER JOIN tx_sitechatbot_doc d ON c.doc_uid = d.uid '
            . 'WHERE MATCH(c.content) AGAINST (:q IN NATURAL LANGUAGE MODE) '
            . 'ORDER BY score DESC '
            . 'LIMIT :limit';

        return [
            'sql' => $sql,
            'params' => [
                'q' => $query,
                'limit' => $limit,
            ],
            'types' => [
                'q' => ParameterType::STRING,
                'limit' => ParameterType::INTEGER,
            ],
        ];
    }
}
