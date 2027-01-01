<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class DatabaseBackupController extends Controller
{
    public function download(Request $request): StreamedResponse
    {
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $database = (string) $connection->getDatabaseName();

        $file = tempnam(sys_get_temp_dir(), 'algharbia-db-');
        if ($file === false) {
            abort(500, 'تعذر إنشاء ملف النسخة الاحتياطية.');
        }

        try {
            $handle = fopen($file, 'wb');
            if ($handle === false) {
                throw new \RuntimeException('تعذر فتح ملف النسخة الاحتياطية.');
            }

            fwrite($handle, "-- Algeria Poultry database backup\n");
            fwrite($handle, "-- Database: {$database}\n");
            fwrite($handle, '-- Created: '.now()->format('Y-m-d H:i:s')."\n\n");
            fwrite($handle, "SET FOREIGN_KEY_CHECKS=0;\n");
            fwrite($handle, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n");
            fwrite($handle, "SET NAMES utf8mb4;\n\n");

            $tables = $this->baseTables($pdo);

            foreach ($tables as $table) {
                $table = (string) $table;

                $quotedTable = $this->quoteIdentifier($table);
                fwrite($handle, "-- --------------------------------------------------------\n");
                fwrite($handle, "-- Table structure for table `{$table}`\n");
                fwrite($handle, "DROP TABLE IF EXISTS {$quotedTable};\n");

                $createStatement = $this->createTableStatement($pdo, $table);
                fwrite($handle, $createStatement.";\n\n");

                $count = (int) $pdo->query("SELECT COUNT(*) FROM {$quotedTable}")->fetchColumn();
                if ($count === 0) {
                    continue;
                }

                fwrite($handle, "-- Data for table `{$table}`\n");
                $offset = 0;
                $batchSize = 500;

                while ($offset < $count) {
                    $statement = $pdo->prepare("SELECT * FROM {$quotedTable} LIMIT :limit OFFSET :offset");
                    $statement->bindValue(':limit', $batchSize, \PDO::PARAM_INT);
                    $statement->bindValue(':offset', $offset, \PDO::PARAM_INT);
                    $statement->execute();

                    $rows = $statement->fetchAll(\PDO::FETCH_ASSOC);
                    if ($rows === []) {
                        break;
                    }

                    $columns = array_keys($rows[0]);
                    $quotedColumns = implode(', ', array_map($this->quoteIdentifier(...), $columns));

                    foreach ($rows as $row) {
                        $values = [];
                        foreach ($columns as $column) {
                            $value = $row[$column];
                            $values[] = $value === null
                                ? 'NULL'
                                : $pdo->quote((string) $value);
                        }
                        fwrite($handle, "INSERT INTO {$quotedTable} ({$quotedColumns}) VALUES (" . implode(', ', $values) . ");\n");
                    }

                    $offset += count($rows);
                }

                fwrite($handle, "\n");
            }

            fwrite($handle, "SET FOREIGN_KEY_CHECKS=1;\n");
            fclose($handle);
        } catch (Throwable $exception) {
            if (isset($handle) && is_resource($handle)) {
                fclose($handle);
            }
            @unlink($file);
            Log::error('Database backup failed', [
                'message' => $exception->getMessage(),
            ]);
            abort(500, 'تعذر إنشاء النسخة الاحتياطية من قاعدة البيانات.');
        }

        $filename = 'algharbia-' . now()->format('Y-m-d_His') . '.sql';

        return response()->streamDownload(static function () use ($file): void {
            $handle = fopen($file, 'rb');
            if ($handle === false) {
                return;
            }
            fpassthru($handle);
            fclose($handle);
            @unlink($file);
        }, $filename, [
            'Content-Type' => 'application/sql',
            'Cache-Control' => 'no-store, no-cache, must-revalidate',
        ]);
    }

    private function quoteIdentifier(string $identifier): string
    {
        return '`' . str_replace('`', '``', $identifier) . '`';
    }

    private function baseTables(\PDO $pdo): array
    {
        $driver = (string) $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);

        if ($driver === 'sqlite') {
            $rows = $pdo->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(\PDO::FETCH_COLUMN);
            return array_map('strval', $rows);
        }

        $rows = $pdo->query('SHOW FULL TABLES')->fetchAll(\PDO::FETCH_NUM);
        $tables = [];
        foreach ($rows as $row) {
            if (strtoupper((string) ($row[1] ?? '')) === 'BASE TABLE') {
                $tables[] = (string) $row[0];
            }
        }
        return $tables;
    }

    private function createTableStatement(\PDO $pdo, string $table): string
    {
        $driver = (string) $pdo->getAttribute(\PDO::ATTR_DRIVER_NAME);
        if ($driver === 'sqlite') {
            $statement = $pdo->prepare("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = :table");
            $statement->execute(['table' => $table]);
            $sql = $statement->fetchColumn();
            if (! is_string($sql) || trim($sql) === '') {
                throw new \RuntimeException("تعذر قراءة بنية الجدول {$table}.");
            }
            return rtrim(trim($sql), ';');
        }

        $createRow = $pdo->query("SHOW CREATE TABLE ".$this->quoteIdentifier($table))->fetch(\PDO::FETCH_NUM);
        if (! $createRow) {
            throw new \RuntimeException("تعذر قراءة بنية الجدول {$table}.");
        }
        return rtrim((string) $createRow[1], ';');
    }
}
