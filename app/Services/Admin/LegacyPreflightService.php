<?php

namespace App\Services\Admin;

use App\Repositories\Admin\LegacyPreflightRepository;
use RuntimeException;

class LegacyPreflightService
{
    public function __construct(private LegacyPreflightRepository $target) {}

    public function inspect(string $sourcePath): array
    {
        $path = realpath($sourcePath);
        if ($path === false || ! is_file($path) || ! is_readable($path) || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'sql') {
            throw new RuntimeException('Provide a readable local .sql export.');
        }
        $stream = fopen($path, 'rb');
        if ($stream === false) {
            throw new RuntimeException('Unable to read the SQL export.');
        }
        $definitions = [];
        $current = null;
        $hash = hash_init('sha256');
        try {
            while (($line = fgets($stream, 1048576)) !== false) {
                hash_update($hash, $line);
                if (preg_match('/^CREATE TABLE(?: IF NOT EXISTS)? `([a-zA-Z0-9_]+)`\s*\(/i', $line, $matches)) {
                    $current = $matches[1];
                    if (isset($definitions[$current])) {
                        throw new RuntimeException('The SQL export contains duplicate CREATE TABLE definitions.');
                    }
                    $definitions[$current] = [];
                } elseif ($current !== null && preg_match('/^\s*`([a-zA-Z0-9_]+)`\s+/', $line, $matches)) {
                    $definitions[$current][] = $matches[1];
                } elseif ($current !== null && preg_match('/^\)\s*(?:ENGINE|;)/i', $line)) {
                    $current = null;
                }
            }
        } finally {
            fclose($stream);
        }
        $issues = [];
        if ($current !== null) {
            $issues[] = 'An incomplete CREATE TABLE definition was found.';
        }
        foreach (array_diff(array_keys($definitions), LegacyPreflightRepository::TABLES) as $unknown) {
            $issues[] = 'Unexpected source table: '.$unknown;
        }
        $tables = [];
        foreach (LegacyPreflightRepository::TABLES as $name) {
            $columns = $definitions[$name] ?? [];
            if ($columns === []) {
                $issues[] = 'Missing source schema definition: '.$name;

                continue;
            }
            $target = $this->target->inspect($name);
            $missing = array_values(array_diff($columns, $target['columns']));
            if (! $target['exists'] || $missing !== []) {
                $issues[] = 'Target schema is incomplete: '.$name;
            }
            $tables[$name] = ['source_columns' => count($columns), 'target_exists' => $target['exists'], 'missing_target_columns' => $missing, 'target_rows' => $target['target_rows']];
        }

        return ['mode' => 'read-only', 'source_sha256' => hash_final($hash), 'target_database' => config('database.connections.'.config('database.default').'.database'), 'schema_column_check_passed' => $issues === [], 'tables' => $tables, 'issues' => $issues,
            'next_step' => 'Review record mapping, relationships, status and monetary reconciliation, private media mapping and password resets before separately approving any import. No SQL statements were executed and no records were imported.'];
    }
}
