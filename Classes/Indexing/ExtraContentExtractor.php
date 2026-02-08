<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Indexing;

use Doctrine\DBAL\Connection;
use Doctrine\DBAL\ParameterType;
use TYPO3\CMS\Core\Database\ConnectionPool;
use TYPO3\CMS\Core\Registry;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use Aistea\SiteChatbot\Utility\HtmlTextExtractor;

final class ExtraContentExtractor
{
    private const REGISTRY_KEY = 'site_chatbot';
    private const REGISTRY_SOURCES = 'index_sources';
    private const MAX_DEPTH = 5;

    public function __construct(
        private readonly Registry $registry,
        private readonly HtmlTextExtractor $htmlTextExtractor
    ) {
    }

    /**
     * @return string[]
     */
    public function extractForPage(int $pageId, int $languageId): array
    {
        $rules = $this->loadRules();
        if ($rules === []) {
            return [];
        }

        $byParent = $this->groupByParentTable($rules);
        $roots = $byParent[''] ?? [];
        if ($roots === []) {
            return [];
        }

        $segments = [];
        foreach ($roots as $rule) {
            $targets = $rule['targetPageIds'] ?? [];
            if (is_array($targets) && $targets !== [] && !in_array($pageId, $targets, true)) {
                continue;
            }
            $records = $this->fetchRecords($rule, $pageId, $languageId, null);
            foreach ($records as $record) {
                $segments = array_merge($segments, $this->extractRecordText($rule, $record));
                $segments = array_merge(
                    $segments,
                    $this->extractChildren($byParent, $rule['table'], (int)$record['uid'], $pageId, $languageId, 1)
                );
            }
        }

        return $segments;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function loadRules(): array
    {
        $raw = (string)$this->registry->get(self::REGISTRY_KEY, self::REGISTRY_SOURCES, '');
        if ($raw === '') {
            return [];
        }
        $data = json_decode($raw, true);
        if (!is_array($data)) {
            return [];
        }
        $rules = [];
        foreach ($data as $row) {
            if (!is_array($row)) {
                continue;
            }
            $table = trim((string)($row['table'] ?? ''));
            $fields = $this->normalizeFields((string)($row['fields'] ?? ''));
            if ($table === '' || $fields === []) {
                continue;
            }
            $rules[] = [
                'table' => $table,
                'fields' => $fields,
                'pidField' => trim((string)($row['pidField'] ?? 'pid')),
                'targetPageIds' => $this->normalizeIds((string)($row['targetPageIds'] ?? '')),
                'pidList' => $this->normalizeIds((string)($row['pidList'] ?? '')),
                'languageField' => trim((string)($row['languageField'] ?? 'sys_language_uid')),
                'contextLabel' => trim((string)($row['contextLabel'] ?? '')),
                'parentTable' => trim((string)($row['parentTable'] ?? '')),
                'parentField' => trim((string)($row['parentField'] ?? '')),
                'parentTableField' => trim((string)($row['parentTableField'] ?? '')),
            ];
        }
        return $rules;
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    private function groupByParentTable(array $rules): array
    {
        $grouped = [];
        foreach ($rules as $rule) {
            $parent = (string)($rule['parentTable'] ?? '');
            if (!isset($grouped[$parent])) {
                $grouped[$parent] = [];
            }
            $grouped[$parent][] = $rule;
        }
        return $grouped;
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchRecords(array $rule, int $pageId, int $languageId, ?int $parentUid): array
    {
        $table = (string)$rule['table'];
        $fields = $this->filterFieldsByTca($table, $rule['fields']);
        if ($fields === []) {
            return [];
        }

        $qb = $this->getConnection($table)->createQueryBuilder();
        $select = array_merge(['uid'], $fields);
        $qb->select(...$select)->from($table);

        $expr = $qb->expr();
        if ($parentUid !== null) {
            $parentField = (string)($rule['parentField'] ?? '');
            if ($parentField === '') {
                return [];
            }
            $qb->andWhere($expr->eq($parentField, $qb->createNamedParameter($parentUid, ParameterType::INTEGER)));
            $parentTableField = (string)($rule['parentTableField'] ?? '');
            if ($parentTableField !== '') {
                $qb->andWhere($expr->eq($parentTableField, $qb->createNamedParameter($rule['parentTable'] ?? '', ParameterType::STRING)));
            }
        } else {
            $pidField = (string)($rule['pidField'] ?? '');
            if ($pidField !== '') {
                $pidList = $rule['pidList'] ?? [];
                if (is_array($pidList) && $pidList !== []) {
                    $qb->andWhere($expr->in($pidField, $qb->createNamedParameter($pidList, \Doctrine\DBAL\ArrayParameterType::INTEGER)));
                } else {
                    $qb->andWhere($expr->eq($pidField, $qb->createNamedParameter($pageId, ParameterType::INTEGER)));
                }
            }
        }

        $languageField = (string)($rule['languageField'] ?? '');
        if ($languageField !== '') {
            $qb->andWhere($expr->eq($languageField, $qb->createNamedParameter($languageId, ParameterType::INTEGER)));
        }

        $this->applyEnableFields($qb, $table);

        try {
            return $qb->executeQuery()->fetchAllAssociative();
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return string[]
     */
    private function extractChildren(array $byParent, string $parentTable, int $parentUid, int $pageId, int $languageId, int $depth): array
    {
        if ($depth > self::MAX_DEPTH) {
            return [];
        }
        $rules = $byParent[$parentTable] ?? [];
        if ($rules === []) {
            return [];
        }

        $segments = [];
        foreach ($rules as $rule) {
            $records = $this->fetchRecords($rule, $pageId, $languageId, $parentUid);
            foreach ($records as $record) {
                $segments = array_merge($segments, $this->extractRecordText($rule, $record));
                $segments = array_merge(
                    $segments,
                    $this->extractChildren($byParent, $rule['table'], (int)$record['uid'], $pageId, $languageId, $depth + 1)
                );
            }
        }

        return $segments;
    }

    /**
     * @return string[]
     */
    private function extractRecordText(array $rule, array $record): array
    {
        $segments = [];
        $segments[] = '[Record Start]';
        $contextLabel = (string)($rule['contextLabel'] ?? '');
        if ($contextLabel !== '') {
            $segments[] = '## ' . $contextLabel;
        }

        $fields = $rule['fields'];
        if (in_array('title', $fields, true)) {
            $fields = array_values(array_unique(array_merge(['title'], $fields)));
        }

        foreach ($fields as $field) {
            $value = $record[$field] ?? null;
            if (!is_scalar($value)) {
                continue;
            }
            $text = trim((string)$value);
            if ($text === '') {
                continue;
            }
            $label = $field;
            $segments[] = $label . ': ' . $this->htmlTextExtractor->extract($text);
        }
        $segments[] = '[Record End]';
        return array_values(array_filter($segments, static fn($s) => $s !== ''));
    }

    /**
     * @return string[]
     */
    private function normalizeFields(string $raw): array
    {
        $parts = preg_split('/\s*,\s*/', $raw) ?: [];
        $parts = array_values(array_unique(array_filter(array_map('trim', $parts))));
        return $parts;
    }

    /**
     * @return int[]
     */
    private function normalizeIds(string $raw): array
    {
        if ($raw === '') {
            return [];
        }
        $parts = preg_split('/\s*,\s*/', $raw) ?: [];
        $parts = array_values(array_filter(array_map('intval', $parts)));
        return $parts;
    }

    /**
     * @return string[]
     */
    private function filterFieldsByTca(string $table, array $fields): array
    {
        $tca = $GLOBALS['TCA'][$table]['columns'] ?? null;
        if (!is_array($tca)) {
            return $fields;
        }
        $available = array_keys($tca);
        $filtered = array_values(array_filter($fields, static fn($f) => in_array($f, $available, true)));
        return $filtered;
    }

    private function applyEnableFields(\Doctrine\DBAL\Query\QueryBuilder $qb, string $table): void
    {
        $ctrl = $GLOBALS['TCA'][$table]['ctrl'] ?? [];
        $expr = $qb->expr();
        $deleteField = $ctrl['delete'] ?? null;
        if (is_string($deleteField) && $deleteField !== '') {
            $qb->andWhere($expr->eq($deleteField, $qb->createNamedParameter(0, ParameterType::INTEGER)));
        }
        $enable = $ctrl['enablecolumns']['disabled'] ?? null;
        if (is_string($enable) && $enable !== '') {
            $qb->andWhere($expr->eq($enable, $qb->createNamedParameter(0, ParameterType::INTEGER)));
        }
    }

    private function getConnection(string $table): Connection
    {
        return GeneralUtility::makeInstance(ConnectionPool::class)->getConnectionForTable($table);
    }
}
