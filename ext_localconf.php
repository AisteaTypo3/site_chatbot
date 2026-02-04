<?php

declare(strict_types=1);

use TYPO3\CMS\Extbase\Utility\ExtensionUtility;
use TYPO3\CMS\Core\Utility\ExtensionManagementUtility;
use TYPO3\CMS\Core\Imaging\IconRegistry;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\Imaging\IconProvider\SvgIconProvider;
use Aistea\SiteChatbot\Controller\ChatbotController;

defined('TYPO3') or die();

ExtensionUtility::configurePlugin(
    'SiteChatbot',
    'Chatbot',
    [
        ChatbotController::class => 'show',
    ],
    [
        ChatbotController::class => 'show',
    ]
);

ExtensionUtility::configurePlugin(
    'SiteChatbot',
    'Api',
    [
        ChatbotController::class => 'chat',
    ],
    [
        ChatbotController::class => 'chat',
    ]
);

ExtensionManagementUtility::addTypoScriptSetup(
    '@import "EXT:site_chatbot/Configuration/TypoScript/setup.typoscript"'
);

$iconRegistry = GeneralUtility::makeInstance(IconRegistry::class);
$iconRegistry->registerIcon(
    'sitechatbot-plugin-chatbot',
    SvgIconProvider::class,
    ['source' => 'EXT:site_chatbot/Resources/Public/Icons/plugin_chatbot.svg']
);
$iconRegistry->registerIcon(
    'sitechatbot-module',
    SvgIconProvider::class,
    ['source' => 'EXT:site_chatbot/Resources/Public/Icons/Extension.svg']
);

if (!isset($GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']['sitechatbot_ratelimit'])) {
    $GLOBALS['TYPO3_CONF_VARS']['SYS']['caching']['cacheConfigurations']['sitechatbot_ratelimit'] = [
        'frontend' => \TYPO3\CMS\Core\Cache\Frontend\VariableFrontend::class,
        'backend' => \TYPO3\CMS\Core\Cache\Backend\Typo3DatabaseBackend::class,
        'options' => [],
        'groups' => ['system'],
    ];
}
