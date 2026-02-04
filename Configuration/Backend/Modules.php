<?php

declare(strict_types=1);

return [
    'sitechatbot' => [
        'parent' => 'system',
        'position' => ['after' => 'system'],
        'access' => 'admin',
        'path' => '/module/system/sitechatbot',
        'iconIdentifier' => 'sitechatbot-module',
        'labels' => 'LLL:EXT:site_chatbot/Resources/Private/Language/locallang_be.xlf',
        'extensionName' => 'SiteChatbot',
        'controllerActions' => [
            \Aistea\SiteChatbot\Controller\Backend\IndexController::class => [
                'index',
                'reindex',
                'incremental',
                'preview',
                'search',
            ],
        ],
    ],
];
