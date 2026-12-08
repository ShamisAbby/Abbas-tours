<?php

namespace App\Services;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Database backup into storage/app/backups (never web-accessible). Each statement is
 * followed by a "-- @@END" marker line so a restore can split statements safely.
 * Uploaded images (public/uploads) are backed up separately — see docs/BACKUP.md.
 */
final class Backup
{
    private const MARK = ";\n-- @@END\n";

    public static function dir(): string
    {
        return storage_path('app/backups');
    }

    /** @return list<string> */
    public static function tables(): array
    {
        $conn = DB::connection();
        // Only this application's database (MySQL can list tables of other schemas too).
        $schema = in_array($conn->getDriverName(), ['mysql', 'mariadb'], true) ? $conn->getDatabaseName() : null;
        $tables = array_map(fn ($t) => $t['name'], Schema::getTables($schema));
        sort($tables);

        return array_values(array_filter($tables, fn ($t) => ! str_starts_with($t, 'sqlite_')));
    }

    public static function create(bool $includeEnv = false): string
    {
        @mkdir(self::dir(), 0770, true);
        $pdo = DB::connection()->getPdo();
        $driver = DB::connection()->getDriverName();
        $q = fn (string $n) => $driver === 'mysql' || $driver === 'mariadb' ? '`'.str_replace('`', '``', $n).'`' : '"'.str_replace('"', '""', $n).'"';
        $isMysql = in_array($driver, ['mysql', 'mariadb'], true);
        $tables = self::tables();

        $sql = '-- Backup '.now()->toIso8601String().' ('.$driver.")\n";
        $sql .= ($isMysql ? 'SET FOREIGN_KEY_CHECKS=0' : 'PRAGMA foreign_keys=OFF').self::MARK;
        foreach ($tables as $table) {
            $sql .= 'DROP TABLE IF EXISTS '.$q($table).self::MARK;
            if ($isMysql) {
                $create = (array) DB::selectOne('SHOW CREATE TABLE '.$q($table));
                $sql .= array_values($create)[1].self::MARK;
            } else {
                $sql .= DB::selectOne("SELECT sql FROM sqlite_master WHERE type='table' AND name = ?", [$table])->sql.self::MARK;
                foreach (DB::select("SELECT sql FROM sqlite_master WHERE type='index' AND tbl_name = ? AND sql IS NOT NULL", [$table]) as $ix) {
                    $sql .= $ix->sql.self::MARK;
                }
            }
            $stmt = $pdo->query('SELECT * FROM '.$q($table));
            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                $values = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values($row));
                $sql .= 'INSERT INTO '.$q($table).' ('.implode(', ', array_map($q, array_keys($row))).') VALUES ('.implode(', ', $values).')'.self::MARK;
            }
        }
        $sql .= ($isMysql ? 'SET FOREIGN_KEY_CHECKS=1' : 'PRAGMA foreign_keys=ON').self::MARK;

        $name = 'backup-'.now()->format('Y-m-d-His').'.zip';
        $zip = new \ZipArchive;
        if ($zip->open(self::dir().'/'.$name, \ZipArchive::CREATE) !== true) {
            throw new \RuntimeException('Could not create backup archive.');
        }
        $zip->addFromString('database.sql', $sql);
        $zip->addFromString('manifest.json', (string) json_encode([
            'created_at' => now()->toIso8601String(), 'driver' => $driver, 'app_url' => config('app.url'),
            'tables' => $tables, 'includes_env' => $includeEnv,
            'note' => 'Uploaded images live in public/uploads and are backed up separately (see docs/BACKUP.md).',
        ], JSON_PRETTY_PRINT));
        if ($includeEnv && is_file(base_path('.env'))) {
            $zip->addFromString('env.txt', (string) file_get_contents(base_path('.env')));
        }
        $zip->close();

        return $name;
    }

    public static function restore(string $zipFile): int
    {
        $zip = new \ZipArchive;
        if ($zip->open($zipFile) !== true) {
            throw new \RuntimeException('Cannot open backup '.$zipFile);
        }
        $sql = (string) $zip->getFromName('database.sql');
        $manifest = json_decode((string) $zip->getFromName('manifest.json'), true) ?: [];
        $zip->close();
        if ($sql === '') {
            throw new \RuntimeException('The backup contains no database dump.');
        }
        // Tables created after the backup (e.g. by a newer migration) are removed, so the
        // database matches the backup exactly and later migrations can run again.
        if (! empty($manifest['tables'])) {
            Schema::disableForeignKeyConstraints();
            foreach (array_diff(self::tables(), $manifest['tables']) as $extra) {
                Schema::dropIfExists($extra);
            }
            Schema::enableForeignKeyConstraints();
        }
        $count = 0;
        foreach (explode(self::MARK, $sql) as $statement) {
            $statement = trim((string) preg_replace('/^--.*$/m', '', $statement));
            if ($statement !== '') {
                DB::unprepared($statement);
                $count++;
            }
        }
        Cache::flush();

        return $count;
    }

    /** @return list<array{name:string, size:int, date:string}> */
    public static function list(): array
    {
        $files = glob(self::dir().'/backup-*.zip') ?: [];
        rsort($files);

        return array_map(fn ($f) => ['name' => basename($f), 'size' => (int) filesize($f), 'date' => date('Y-m-d H:i:s', (int) filemtime($f))], $files);
    }

    public static function path(string $name): ?string
    {
        if (! preg_match('/^backup-[0-9\-]+\.zip$/', $name)) {
            return null;
        }
        $file = self::dir().'/'.$name;

        return is_file($file) ? $file : null;
    }
}
