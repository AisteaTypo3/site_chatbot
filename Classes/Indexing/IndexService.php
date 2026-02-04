<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Indexing;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Database\QueryGenerator;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Aistea\SiteChatbot\Repository\ChunkRepository;
use Aistea\SiteChatbot\Repository\DocRepository;
use Aistea\SiteChatbot\Utility\ExtensionConfig;
use Aistea\SiteChatbot\Utility\TokenEstimator;

final class IndexService
{
    private const REGISTRY_KEY = 'site_chatbot';

    public function __construct(
        private readonly DocRepository $docRepository,
        private readonly ChunkRepository $chunkRepository,
        private readonly PageContentExtractor $pageContentExtractor,
        private readonly Chunker $chunker,
        private readonly TokenEstimator $tokenEstimator,
        private readonly ExtensionConfig $config,
        private readonly Registry $registry,
        private readonly LoggerInterface $logger
    ) {
    }

    public function fullReindex(): void
    {
        $this->registry->set(self::REGISTRY_KEY, 'last_error', '');
        $this->chunkRepository->truncateAll();
        $this->docRepository->truncateAll();
        $this->indexAllPages();
        $this->chunkRepository->deleteOrphanChunks();
        $this->registry->set(self::REGISTRY_KEY, 'last_index', time());
    }

    public function incrementalReindex(): void
    {
        $this->registry->set(self::REGISTRY_KEY, 'last_error', '');
        $this->indexChangedPages();
        $this->cleanupRemovedPages();
        $this->chunkRepository->deleteOrphanChunks();
        $this->registry->set(self::REGISTRY_KEY, 'last_index', time());
    }

    private function indexAllPages(): void
    {
        $batchSize = $this->config->getIndexBatchSize();
        $offset = 0;
        do {
            $pageIds = $this->fetchPageIds($batchSize, $offset);
            foreach ($pageIds as $pageId) {
                $this->indexPage((int)$pageId);
            }
            $offset += $batchSize;
        } while ($pageIds !== []);
    }

    private function indexChangedPages(): void
    {
        $batchSize = $this->config->getIndexBatchSize();
        $offset = 0;
        do {
            $pageIds = $this->fetchChangedPageIds($batchSize, $offset);
            foreach ($pageIds as $pageId) {
                $this->indexPage((int)$pageId);
            }
            $offset += $batchSize;
        } while ($pageIds !== []);
    }

    private function indexPage(int $pageId): void
    {
        try {
            $languages = $this->getPageLanguages($pageId);
            foreach ($languages as $languageId) {
                $document = $this->pageContentExtractor->extract($pageId, $languageId);
                if ($document === null) {
                    continue;
                }
                $body = $document['body'];
                $contentHash = sha1($body);
                $existing = $this->docRepository->findByPageAndLanguage($pageId, $languageId);
                if ($existing && $existing['content_hash'] === $contentHash && (int)$existing['page_tstamp'] === (int)$document['page_tstamp']) {
                    continue;
                }

                $docUid = $this->docRepository->upsert([
                    'uid' => $existing['uid'] ?? null,
                    'page_id' => $pageId,
                    'sys_language_uid' => $languageId,
                    'title' => $document['title'],
                    'slug' => $document['slug'],
                    'url' => $document['url'],
                    'content_hash' => $contentHash,
                    'last_indexed' => time(),
                    'page_tstamp' => $document['page_tstamp'],
                ]);

                $this->chunkRepository->deleteByDocUid($docUid);
                $chunks = $this->chunker->chunk($body, $this->config->getChunkSize(), $this->config->getChunkOverlap());
                $chunkRows = [];
                foreach ($chunks as $index => $chunkText) {
                    $chunkRows[] = [
                        'doc_uid' => $docUid,
                        'chunk_index' => $index,
                        'content' => $chunkText,
                        'content_hash' => sha1($chunkText),
                        'tokens_estimate' => $this->tokenEstimator->estimate($chunkText),
                        'meta' => json_encode([
                            'page_id' => $pageId,
                            'language_id' => $languageId,
                            'title' => $document['title'],
                            'url' => $document['url'],
                        ], JSON_THROW_ON_ERROR),
                    ];
                }
                $this->chunkRepository->insertMany($chunkRows);
            }
        } catch (\Throwable $e) {
            $this->logger->error('Indexing failed', ['pageId' => $pageId, 'error' => $e->getMessage()]);
            $this->registry->set(self::REGISTRY_KEY, 'last_error', $e->getMessage());
        }
    }

    private function cleanupRemovedPages(): void
    {
        $allowed = $this->fetchAllAllowedPageIds();
        $this->docRepository->deleteNotInPageIds($allowed);
    }

    private function getPageLanguages(int $pageId): array
    {
        try {
            $site = GeneralUtility::makeInstance(\TYPO3\CMS\Core\Site\SiteFinder::class)->getSiteByPageId($pageId);
            $languages = $site->getLanguages();
            $ids = [];
            foreach ($languages as $language) {
                $ids[] = (int)$language->getLanguageId();
            }
            return array_values(array_unique($ids));
        } catch (\Throwable) {
            return [0];
        }
    }

    private function fetchPageIds(int $limit, int $offset): array
    {
        $qb = $this->getPagesConnection()->createQueryBuilder();
        $qb->select('uid')
            ->from('pages')
            ->where($this->buildPageConstraints($qb))
            ->orderBy('uid', 'ASC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        return array_map('intval', $qb->executeQuery()->fetchFirstColumn());
    }

    private function fetchChangedPageIds(int $limit, int $offset): array
    {
        $qb = $this->getPagesConnection()->createQueryBuilder();
        $qb->select('p.uid')
            ->from('pages', 'p')
            ->leftJoin('p', 'tx_sitechatbot_doc', 'd', 'd.page_id = p.uid')
            ->where($this->buildPageConstraints($qb, 'p'))
            ->andWhere(
                $qb->expr()->or(
                    $qb->expr()->isNull('d.uid'),
                    $qb->expr()->gt('p.tstamp', 'd.page_tstamp')
                )
            )
            ->groupBy('p.uid')
            ->orderBy('p.uid', 'ASC')
            ->setFirstResult($offset)
            ->setMaxResults($limit);

        return array_map('intval', $qb->executeQuery()->fetchFirstColumn());
    }

    private function fetchAllAllowedPageIds(): array
    {
        $qb = $this->getPagesConnection()->createQueryBuilder();
        $qb->select('uid')
            ->from('pages')
            ->where($this->buildPageConstraints($qb))
            ->orderBy('uid', 'ASC');

        return array_map('intval', $qb->executeQuery()->fetchFirstColumn());
    }

    private function buildPageConstraints($qb, string $alias = '')
    {
        $prefix = $alias !== '' ? $alias . '.' : '';
        $expr = $qb->expr();
        $constraints = [
            $expr->eq($prefix . 'deleted', $qb->createNamedParameter(0, ParameterType::INTEGER)),
            $expr->eq($prefix . 'hidden', $qb->createNamedParameter(0, ParameterType::INTEGER)),
            $expr->eq($prefix . 'no_index', $qb->createNamedParameter(0, ParameterType::INTEGER)),
        ];

        $excludeDoktypes = $this->config->getExcludeDoktypes();
        if ($excludeDoktypes !== []) {
            $constraints[] = $expr->notIn($prefix . 'doktype', $qb->createNamedParameter($excludeDoktypes, \Doctrine\DBAL\ArrayParameterType::INTEGER));
        }

        $excludeIds = $this->getExcludedPageIds();
        if ($excludeIds !== []) {
            $constraints[] = $expr->notIn($prefix . 'uid', $qb->createNamedParameter($excludeIds, \Doctrine\DBAL\ArrayParameterType::INTEGER));
        }

        $constraints[] = $expr->or(
            $expr->eq($prefix . 'fe_group', $qb->createNamedParameter('', ParameterType::STRING)),
            $expr->eq($prefix . 'fe_group', $qb->createNamedParameter('0', ParameterType::STRING))
        );

        return $expr->and(...$constraints);
    }

    private function getPagesConnection(): Connection
    {
        return GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable('pages');
    }

    private function getExcludedPageIds(): array
    {
        $exclude = $this->config->getExcludePageIds();
        if ($exclude === []) {
            return [];
        }
        $queryGenerator = GeneralUtility::makeInstance(QueryGenerator::class);
        $ids = [];
        foreach ($exclude as $pageId) {
            $ids[] = $pageId;
            $treeList = $queryGenerator->getTreeList($pageId, 999, 0, 1);
            if ($treeList !== '') {
                $ids = array_merge($ids, array_map('intval', explode(',', $treeList)));
            }
        }
        $ids = array_values(array_unique(array_filter($ids)));
        return $ids;
    }
}
