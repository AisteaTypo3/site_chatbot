<?php

declare(strict_types=1);

namespace Aistea\SiteChatbot\Utility;

final class MaskSourceSuggester
{
    /**
     * @return array<int, array{table: string, fields: string, parentField: string, parentTableField: string}>
     */
    public function suggest(): array
    {
        $suggestions = [];
        foreach ($GLOBALS['TCA'] ?? [] as $table => $config) {
            if (!is_string($table) || !str_starts_with($table, 'tx_mask_')) {
                continue;
            }
            $columns = $config['columns'] ?? [];
            if (!is_array($columns)) {
                continue;
            }
            $fields = [];
            foreach ($columns as $name => $col) {
                if ($this->isIgnoredField($name)) {
                    continue;
                }
                $type = $col['config']['type'] ?? '';
                if (in_array($type, ['text', 'input'], true)) {
                    $fields[] = $name;
                }
            }
            if ($fields === []) {
                continue;
            }
            $parentField = isset($columns['parentid']) ? 'parentid' : '';
            $parentTableField = isset($columns['parenttable']) ? 'parenttable' : '';
            $suggestions[] = [
                'table' => $table,
                'fields' => implode(',', $fields),
                'parentField' => $parentField,
                'parentTableField' => $parentTableField,
            ];
        }

        return $suggestions;
    }

    private function isIgnoredField(string $field): bool
    {
        $ignore = [
            'uid',
            'pid',
            'tstamp',
            'crdate',
            'cruser_id',
            'deleted',
            'hidden',
            'sorting',
            'sys_language_uid',
            'l10n_parent',
            'l10n_source',
            't3ver_label',
            't3ver_wsid',
            't3ver_oid',
            't3ver_state',
            't3ver_stage',
            't3ver_tstamp',
            't3_origuid',
            'parentid',
            'parenttable',
        ];
        return in_array($field, $ignore, true);
    }
}
