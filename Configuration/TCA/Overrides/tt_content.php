<?php

declare(strict_types=1);

use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;

defined('TYPO3') or die();

ExtensionManagementUtility::addPlugin(
    [
        'Site Chatbot',
        'sitechatbot_chatbot',
        'sitechatbot-plugin-chatbot'
    ],
    'CType',
    'site_chatbot'
);
