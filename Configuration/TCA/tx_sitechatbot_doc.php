<?php

declare(strict_types=1);

return [
    'ctrl' => [
        'title' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_doc',
        'label' => 'title',
        'tstamp' => 'last_indexed',
        'crdate' => 'last_indexed',
        'hideTable' => true,
        'readOnly' => true,
        'iconfile' => 'EXT:site_chatbot/Resources/Public/Icons/Extension.svg',
    ],
    'columns' => [
        'page_id' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_doc.page_id',
            'config' => ['type' => 'number'],
        ],
        'sys_language_uid' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_doc.sys_language_uid',
            'config' => ['type' => 'number'],
        ],
        'title' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_doc.title',
            'config' => ['type' => 'input'],
        ],
        'slug' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_doc.slug',
            'config' => ['type' => 'input'],
        ],
        'url' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_doc.url',
            'config' => ['type' => 'input'],
        ],
        'content_hash' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_doc.content_hash',
            'config' => ['type' => 'input'],
        ],
        'last_indexed' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_doc.last_indexed',
            'config' => ['type' => 'datetime'],
        ],
        'page_tstamp' => [
            'label' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_db.xlf:tx_sitechatbot_doc.page_tstamp',
            'config' => ['type' => 'datetime'],
        ],
    ],
    'types' => [
        '0' => [
            'showitem' => 'page_id, sys_language_uid, title, slug, url, content_hash, last_indexed, page_tstamp',
        ],
    ],
];
