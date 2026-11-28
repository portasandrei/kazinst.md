<?php

/*
 * Copies content from a SQLite database (the local development DB) into the app's configured
 * database (MySQL on the server). Existing rows in the copied tables are replaced.
 *
 * Usage, from the application root:
 *   php deploy/import-sqlite.php storage/tmp-import.sqlite
 *
 * Runtime/visitor data (sessions, cache, jobs, leads, chats, contact messages, orders) is not copied.
 */

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$source = $argv[1] ?? null;
if (! $source || ! is_file($source)) {
    fwrite(STDERR, "Usage: php deploy/import-sqlite.php <file.sqlite>\n");
    exit(1);
}

require __DIR__.'/../vendor/autoload.php';
$app = require __DIR__.'/../bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

const SKIP = [
    'migrations', 'cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens',
    'leads', 'chat_sessions', 'chat_messages', 'contact_messages', 'orders', 'order_items', 'sqlite_sequence',
];

$sqlite = new PDO('sqlite:'.$source, options: [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
$tables = $sqlite->query("select name from sqlite_master where type = 'table' order by name")->fetchAll(PDO::FETCH_COLUMN);

$target = DB::connection();
$target->statement('SET FOREIGN_KEY_CHECKS=0');

try {
    foreach ($tables as $table) {
        if (in_array($table, SKIP, true)) {
            continue;
        }
        if (! Schema::hasTable($table)) {
            echo "skip {$table} (not in target)\n";

            continue;
        }

        // Only columns both sides know; the target schema comes from the migrations.
        $columns = array_values(array_intersect(
            array_column($sqlite->query("pragma table_info(\"{$table}\")")->fetchAll(PDO::FETCH_ASSOC), 'name'),
            Schema::getColumnListing($table),
        ));

        $target->table($table)->truncate();
        $select = $sqlite->query('select '.implode(', ', array_map(fn ($c) => "\"{$c}\"", $columns))." from \"{$table}\"");

        $count = 0;
        $batch = [];
        while ($row = $select->fetch(PDO::FETCH_ASSOC)) {
            // WordPress "zero" dates (0000-00-00, -0001-11-30) are invalid in MySQL strict mode.
            $batch[] = array_map(fn ($v) => is_string($v) && preg_match('/^(-0001-|0000-00-00)/', $v) ? null : $v, $row);
            if (count($batch) === 200) {
                $target->table($table)->insert($batch);
                $count += count($batch);
                $batch = [];
            }
        }
        if ($batch) {
            $target->table($table)->insert($batch);
            $count += count($batch);
        }
        echo str_pad($table, 28)." {$count}\n";
    }
} finally {
    $target->statement('SET FOREIGN_KEY_CHECKS=1');
}

// Cached menus, settings and pages were built from the old data.
Illuminate\Support\Facades\Cache::flush();
echo "done\n";
