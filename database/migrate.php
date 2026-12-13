<?php
declare(strict_types=1);

/**
 * Database Migration & Seed Runner (CLI)
 * Usage: php database/migrate.php [--seed-only]
 */

require_once __DIR__ . '/../web/app/Core/Env.php';

use App\Core\Env;

$rootDir = dirname(__DIR__);
Env::load($rootDir . '/.env');

$host = Env::get('DB_HOST', '127.0.0.1');
$port = (int) Env::get('DB_PORT', '3306');
$dbName = Env::get('DB_DATABASE', 'plumbing_erp');
$user = Env::get('DB_USERNAME', 'root');
$pass = Env::get('DB_PASSWORD', '');
$charset = Env::get('DB_CHARSET', 'utf8mb4');

$options = [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES => false,
];

try {
    // 1. Connect without database to ensure database exists
    $serverDsn = sprintf('mysql:host=%s;port=%d;charset=%s', $host, $port, $charset);
    $pdoServer = new PDO($serverDsn, $user, $pass, $options);
    $pdoServer->exec(
        sprintf(
            'CREATE DATABASE IF NOT EXISTS `%s` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci',
            str_replace('`', '', $dbName)
        )
    );
    echo "[OK] Database `{$dbName}` verified.\n";

    // 2. Connect to target database
    $dbDsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=%s', $host, $port, $dbName, $charset);
    $pdo = new PDO($dbDsn, $user, $pass, $options);
    $pdo->exec("SET time_zone = '+05:30'");

    $seedOnly = in_array('--seed-only', $argv ?? [], true);

    if (!$seedOnly) {
        // Ensure migrations table exists before querying it
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS `migrations` (
                `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                `migration` VARCHAR(191) NOT NULL,
                `batch` INT UNSIGNED NOT NULL DEFAULT 1,
                `applied_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
                PRIMARY KEY (`id`),
                UNIQUE KEY `uq_migrations_migration` (`migration`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
        ");

        $applied = $pdo->query('SELECT migration FROM migrations')->fetchAll(PDO::FETCH_COLUMN);
        $batch = ((int) $pdo->query('SELECT COALESCE(MAX(batch), 0) FROM migrations')->fetchColumn()) + 1;

        $migrationFiles = glob(__DIR__ . '/migrations/*.sql') ?: [];
        sort($migrationFiles);

        foreach ($migrationFiles as $file) {
            $name = basename($file);
            if (in_array($name, $applied, true)) {
                echo "[SKIP] Migration already applied: {$name}\n";
                continue;
            }

            $sql = file_get_contents($file);
            if ($sql === false) {
                throw new RuntimeException("Unable to read migration file: {$file}");
            }

            executeSqlStatements($pdo, $sql);

            $stmt = $pdo->prepare('INSERT INTO migrations (migration, batch) VALUES (:migration, :batch)');
            $stmt->execute(['migration' => $name, 'batch' => $batch]);
            echo "[APPLIED] Migration: {$name}\n";
        }
    }

    // 3. Run seeds (idempotent)
    $seedFiles = glob(__DIR__ . '/seeds/*.sql') ?: [];
    sort($seedFiles);
    foreach ($seedFiles as $file) {
        $name = basename($file);
        $sql = file_get_contents($file);
        if ($sql === false) {
            throw new RuntimeException("Unable to read seed file: {$file}");
        }
        executeSqlStatements($pdo, $sql);
        echo "[SEEDED] {$name}\n";
    }

    echo "[SUCCESS] Database migration and seeding completed.\n";
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, '[ERROR] ' . $e->getMessage() . "\n");
    exit(1);
}

/**
 * Splits and executes multi-statement SQL files cleanly under PDO.
 */
function executeSqlStatements(PDO $pdo, string $sql): void
{
    $lines = preg_split("/\r\n|\n|\r/", $sql) ?: [];
    $buffer = '';
    $inSingleQuote = false;
    $inDoubleQuote = false;

    foreach ($lines as $line) {
        $trimmed = ltrim($line);
        if (!$inSingleQuote && !$inDoubleQuote && (str_starts_with($trimmed, '--') || str_starts_with($trimmed, '#') || $trimmed === '')) {
            continue;
        }

        $len = strlen($line);
        for ($i = 0; $i < $len; $i++) {
            $ch = $line[$i];
            $prev = $i > 0 ? $line[$i - 1] : '';

            if ($ch === "'" && !$inDoubleQuote && $prev !== '\\') {
                $inSingleQuote = !$inSingleQuote;
            } elseif ($ch === '"' && !$inSingleQuote && $prev !== '\\') {
                $inDoubleQuote = !$inDoubleQuote;
            } elseif ($ch === ';' && !$inSingleQuote && !$inDoubleQuote) {
                $statement = trim($buffer);
                if ($statement !== '') {
                    $pdo->exec($statement);
                }
                $buffer = '';
                continue;
            }
            $buffer .= $ch;
        }
        $buffer .= "\n";
    }

    $statement = trim($buffer);
    if ($statement !== '') {
        $pdo->exec($statement);
    }
}
