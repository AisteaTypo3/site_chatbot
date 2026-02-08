<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Indexing;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Aistea\SiteChatbot\Utility\HtmlTextExtractor;

final class PageContentExtractor
{
    private Connection $pagesConnection;
    private Connection $contentConnection;

    public function __construct(
        private readonly HtmlTextExtractor $htmlTextExtractor,
        private readonly SiteFinder $siteFinder,
        private readonly ExtraContentExtractor $extraContentExtractor
    ) {
        $this->pagesConnection = GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable('pages');
        $this->contentConnection = GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable('tt_content');
    }

    public function extract(int $pageId, int $languageId): ?array
    {
        $page = $this->fetchPageRecord($pageId, $languageId);
        if ($page === null) {
            return null;
        }

        $content = $this->fetchPageContent($pageId, $languageId);
        $text = [];
        $title = (string)($page['title'] ?? '');
        if ($title !== '') {
            $text[] = $title;
        }
        if (!empty($page['description'])) {
            $text[] = (string)$page['description'];
        }
        if (!empty($page['abstract'])) {
            $text[] = (string)$page['abstract'];
        }
        if ($content !== '') {
            $text[] = $content;
        }
        $extra = $this->extraContentExtractor->extractForPage($pageId, $languageId);
        if ($extra !== []) {
            $text = array_merge($text, $extra);
        }

        $body = trim(implode("\n\n", $text));
        if ($body === '') {
            return null;
        }

        return [
            'page_id' => (int)$pageId,
            'sys_language_uid' => (int)$languageId,
            'title' => $title,
            'slug' => (string)($page['slug'] ?? ''),
            'url' => $this->buildUrl($pageId, $languageId),
            'page_tstamp' => (int)($page['tstamp'] ?? 0),
            'body' => $body,
        ];
    }

    private function fetchPageRecord(int $pageId, int $languageId): ?array
    {
        $qb = $this->pagesConnection->createQueryBuilder();
        $qb->select('uid', 'title', 'slug', 'description', 'abstract', 'tstamp', 'doktype', 'hidden', 'deleted', 'no_index', 'fe_group', 'nav_hide', 'sys_language_uid', 'l10n_parent')
            ->from('pages')
            ->where(
                $qb->expr()->eq('uid', $qb->createNamedParameter($pageId, ParameterType::INTEGER))
            )
            ->setMaxResults(1);
        $defaultPage = $qb->executeQuery()->fetchAssociative();
        if (!$defaultPage || (int)$defaultPage['deleted'] === 1) {
            return null;
        }

        if ($languageId === 0) {
            return $defaultPage;
        }

        $qb = $this->pagesConnection->createQueryBuilder();
        $qb->select('uid', 'title', 'slug', 'description', 'abstract', 'tstamp', 'doktype', 'hidden', 'deleted', 'no_index', 'fe_group', 'nav_hide', 'sys_language_uid', 'l10n_parent')
            ->from('pages')
            ->where(
                $qb->expr()->eq('l10n_parent', $qb->createNamedParameter($pageId, ParameterType::INTEGER)),
                $qb->expr()->eq('sys_language_uid', $qb->createNamedParameter($languageId, ParameterType::INTEGER))
            )
            ->setMaxResults(1);
        $translation = $qb->executeQuery()->fetchAssociative();
        if (!$translation || (int)$translation['deleted'] === 1) {
            return null;
        }

        return $translation;
    }

    private function fetchPageContent(int $pageId, int $languageId): string
    {
        $qb = $this->contentConnection->createQueryBuilder();
        $rows = $qb->select('header', 'subheader', 'bodytext')
            ->from('tt_content')
            ->where(
                $qb->expr()->eq('pid', $qb->createNamedParameter($pageId, ParameterType::INTEGER)),
                $qb->expr()->eq('sys_language_uid', $qb->createNamedParameter($languageId, ParameterType::INTEGER)),
                $qb->expr()->eq('deleted', $qb->createNamedParameter(0, ParameterType::INTEGER)),
                $qb->expr()->eq('hidden', $qb->createNamedParameter(0, ParameterType::INTEGER)),
                $qb->expr()->or(
                    $qb->expr()->eq('fe_group', $qb->createNamedParameter('', ParameterType::STRING)),
                    $qb->expr()->eq('fe_group', $qb->createNamedParameter('0', ParameterType::STRING))
                )
            )
            ->orderBy('sorting', 'ASC')
            ->executeQuery()
            ->fetchAllAssociative();

        $parts = [];
        foreach ($rows as $row) {
            $segment = [];
            if (!empty($row['header'])) {
                $segment[] = '## ' . (string)$row['header'];
            }
            if (!empty($row['subheader'])) {
                $segment[] = '### ' . (string)$row['subheader'];
            }
            if (!empty($row['bodytext'])) {
                $segment[] = $this->htmlTextExtractor->extract((string)$row['bodytext']);
            }
            $segmentText = trim(implode("\n", array_filter($segment)));
            if ($segmentText !== '') {
                $parts[] = $segmentText;
            }
        }

        return trim(implode("\n\n", $parts));
    }


    private function buildUrl(int $pageId, int $languageId): string
    {
        try {
            $site = $this->siteFinder->getSiteByPageId($pageId);
            $language = $site->getLanguageById($languageId) ?? $site->getDefaultLanguage();
            return (string)$site->getRouter()->generateUri($pageId, ['_language' => $language]);
        } catch (\Throwable) {
            return '';
        }
    }
}
