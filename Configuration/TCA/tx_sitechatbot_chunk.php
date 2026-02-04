<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_chunk',
        'label' => 'uid',
        'tstamp' => 'uid',
        'crdate' => 'uid',
        'hideTable' => true,
        'readOnly' => true,
        'iconfile' => 'EXT:site_chatbot/Resources/Public/Icons/Extension.svg',
    ],
    'columns' => [
        'doc_uid' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_chunk.doc_uid',
            'config' => ['type' => 'number'],
        ],
        'chunk_index' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_chunk.chunk_index',
            'config' => ['type' => 'number'],
        ],
        'content' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_chunk.content',
            'config' => ['type' => 'text'],
        ],
        'content_hash' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_chunk.content_hash',
            'config' => ['type' => 'input'],
        ],
        'tokens_estimate' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_chunk.tokens_estimate',
            'config' => ['type' => 'number'],
        ],
        'meta' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_chunk.meta',
            'config' => ['type' => 'text'],
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => 'doc_uid, chunk_index, content, content_hash, tokens_estimate, meta',
        ],
    ],
];
