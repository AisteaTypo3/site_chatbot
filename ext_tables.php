<?php

declare(strict_types=1);

use Aistea\SiteChatbot\Scheduler\IndexTask;

defined('TYPO3') or die();

$GLOBALS['TYPO3_CONF_VARS']['SC_OPTIONS']['scheduler']['tasks'][IndexTask::class] = [
    'extension' => 'site_chatbot',
    'title' => 'Site Chatbot Indexing',
    'description' => 'Reindex or incremental index for Site Chatbot',
    'additionalFields' => \Aistea\SiteChatbot\Scheduler\IndexTaskAdditionalFieldProvider::class,
];
