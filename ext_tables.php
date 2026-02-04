<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use Aistea\SiteChatbot\Scheduler\IndexTask;

defined('TYPO3') or die();

ExtensionUtility::registerPlugin(
    'SiteChatbot',
    'Chatbot',
    'Site Chatbot',
    'sitechatbot-plugin-chatbot'
);

ExtensionUtility::registerPlugin(
    'SiteChatbot',
    'Api',
    'Site Chatbot API'
);

$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['scheduler']['tasks'][IndexTask::class] = [
    'extension' => 'site_chatbot',
    'title' => 'Site Chatbot Indexing',
    'description' => 'Reindex or incremental index for Site Chatbot',
    'additionalFields' => \Aistea\SiteChatbot\Scheduler\IndexTaskAdditionalFieldProvider::class,
];
