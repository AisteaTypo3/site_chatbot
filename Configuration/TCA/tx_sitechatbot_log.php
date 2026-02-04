<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_log',
        'label' => 'uid',
        'tstamp' => 'tstamp',
        'crdate' => 'tstamp',
        'hideTable' => true,
        'readOnly' => true,
        'iconfile' => 'EXT:site_chatbot/Resources/Public/Icons/Extension.svg',
    ],
    'columns' => [
        'tstamp' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_log.tstamp',
            'config' => ['type' => 'datetime'],
        ],
        'ip_hash' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_log.ip_hash',
            'config' => ['type' => 'input'],
        ],
        'question' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_log.question',
            'config' => ['type' => 'text'],
        ],
        'answer' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_log.answer',
            'config' => ['type' => 'text'],
        ],
        'sources' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_log.sources',
            'config' => ['type' => 'text'],
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => 'tstamp, ip_hash, question, answer, sources',
        ],
    ],
];
