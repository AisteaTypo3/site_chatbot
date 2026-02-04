<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Utility;

use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\CMS\Core\Log\LogManager;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Aistea\SiteChatbot\Indexing\Chunker;
use Aistea\SiteChatbot\Indexing\IndexService;
use Aistea\SiteChatbot\Indexing\PageContentExtractor;
use Aistea\SiteChatbot\Repository\ChunkRepository;
use Aistea\SiteChatbot\Repository\DocRepository;
use Aistea\SiteChatbot\Retrieval\FulltextQueryBuilder;
use Aistea\SiteChatbot\Utility\HtmlTextExtractor;
use Aistea\SiteChatbot\Utility\TokenEstimator;

final class IndexServiceFactory
{
    public static function create(): IndexService
    {
        $extensionConfig = new ExtensionConfig(GeneralUtility::makeInstance(ExtensionConfiguration::class));
        $htmlTextExtractor = new HtmlTextExtractor();
        $siteFinder = GeneralUtility::makeInstance(SiteFinder::class);
        $pageContentExtractor = new PageContentExtractor($htmlTextExtractor, $siteFinder);
        $chunker = new Chunker();
        $tokenEstimator = new TokenEstimator();
        $fulltextQueryBuilder = new FulltextQueryBuilder();
        $chunkRepository = new ChunkRepository($fulltextQueryBuilder);
        $docRepository = new DocRepository();
        $registry = GeneralUtility::makeInstance(Registry::class);
        $logger = GeneralUtility::makeInstance(LogManager::class)->getLogger(IndexService::class);

        return new IndexService(
            $docRepository,
            $chunkRepository,
            $pageContentExtractor,
            $chunker,
            $tokenEstimator,
            $extensionConfig,
            $registry,
            $logger
        );
    }
}
