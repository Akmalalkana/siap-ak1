<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DatabaseBackupService
{
    private const TABLE_DESCRIPTIONS = [
        'pekerja' => 'Master biodata pencari kerja, registrasi AK/I, keterampilan, dan penempatan',
        'user' => 'Akun pengguna aplikasi dan hak akses (Administrator / Pegawai)',
        'pejabat' => 'Data pejabat berwenang penandatangan kartu AK/I',
        'kabupaten' => 'Daftar wilayah administrasi Kabupaten',
        'kecamatan' => 'Daftar wilayah administrasi Kecamatan',
        'desa' => 'Daftar wilayah administrasi Desa',
        'kelurahan' => 'Daftar wilayah administrasi Kelurahan',
        'jurusan' => 'Daftar master jurusan berdasarkan jenjang pendidikan',
        'audit_log' => 'Catatan riwayat aktivitas sistem',
        'login_attempts' => 'Catatan percobaan login pengguna',
    ];

    /**
     * @return array{db_name: string, driver: string, tables: array<int, array{name: string, rows: int, desc: string}>, total_tables: int, total_records: int}
     */
    public function getSummary(): array
    {
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $dbName = (string) $connection->getDatabaseName();
        $tableNames = $this->listTables($driver);

        $tables = [];
        $totalRecords = 0;

        foreach ($tableNames as $name) {
            $rows = (int) DB::table($name)->count();
            $totalRecords += $rows;
            $tables[] = [
                'name' => $name,
                'rows' => $rows,
                'desc' => self::TABLE_DESCRIPTIONS[$name] ?? 'Tabel sistem SIAP-AK1',
            ];
        }

        return [
            'db_name' => basename($dbName),
            'driver' => strtoupper($driver),
            'tables' => $tables,
            'total_tables' => count($tables),
            'total_records' => $totalRecords,
        ];
    }

    public function streamSqlDownload(): StreamedResponse
    {
        $filename = 'siap_ak1_backup_' . now()->format('Y-m-d_His') . '.sql';

        return response()->streamDownload(function (): void {
            $connection = DB::connection();
            $driver = $connection->getDriverName();
            $dbName = basename((string) $connection->getDatabaseName());
            $pdo = $connection->getPdo();

            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            fwrite($out, "-- ==============================================================================\n");
            fwrite($out, "-- SIAP-AK1 DATABASE BACKUP\n");
            fwrite($out, "-- Sistem Aplikasi Pelayanan Kartu AK/I\n");
            fwrite($out, "-- Dinas Ketenagakerjaan dan Transmigrasi Kabupaten Kotabaru\n");
            fwrite($out, "-- Database      : `{$dbName}`\n");
            fwrite($out, '-- Tanggal Unduh : ' . now()->format('Y-m-d H:i:s') . "\n");
            fwrite($out, "-- ==============================================================================\n\n");

            if ($driver === 'mysql' || $driver === 'mariadb') {
                fwrite($out, "SET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\nSTART TRANSACTION;\n\n");
            }

            foreach ($this->listTables($driver) as $table) {
                fwrite($out, "-- ------------------------------------------------------------\n");
                fwrite($out, "-- Tabel `{$table}`\n");
                fwrite($out, "-- ------------------------------------------------------------\n");

                if ($driver === 'mysql' || $driver === 'mariadb') {
                    $createRow = DB::selectOne("SHOW CREATE TABLE `{$table}`");
                    if ($createRow) {
                        $createArray = (array) $createRow;
                        $createSql = array_values($createArray)[1] ?? '';
                        fwrite($out, "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n");
                    }
                }

                $rows = DB::table($table)->cursor();
                $batch = [];
                $columnsSql = '';

                foreach ($rows as $row) {
                    $arr = (array) $row;
                    if ($columnsSql === '') {
                        $columnsSql = implode(', ', array_map(fn (string $col): string => "`{$col}`", array_keys($arr)));
                    }

                    $values = array_map(function (mixed $val) use ($pdo): string {
                        if ($val === null) {
                            return 'NULL';
                        }
                        if ((is_int($val) || is_float($val)) && ! preg_match('/^0[0-9]+/', (string) $val)) {
                            return (string) $val;
                        }

                        return $pdo->quote((string) $val);
                    }, array_values($arr));

                    $batch[] = '(' . implode(', ', $values) . ')';

                    if (count($batch) >= 100) {
                        fwrite($out, "INSERT INTO `{$table}` ({$columnsSql}) VALUES\n" . implode(",\n", $batch) . ";\n");
                        $batch = [];
                    }
                }

                if ($batch !== []) {
                    fwrite($out, "INSERT INTO `{$table}` ({$columnsSql}) VALUES\n" . implode(",\n", $batch) . ";\n");
                }

                fwrite($out, "\n");
            }

            if ($driver === 'mysql' || $driver === 'mariadb') {
                fwrite($out, "SET FOREIGN_KEY_CHECKS = 1;\nCOMMIT;\n");
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'application/sql; charset=utf-8',
        ]);
    }

    /**
     * @return array<int, string>
     */
    private function listTables(string $driver): array
    {
        if ($driver === 'sqlite') {
            return collect(DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name"))
                ->pluck('name')
                ->map(fn (mixed $name): string => (string) $name)
                ->all();
        }

        return collect(DB::select("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'"))
            ->map(fn (object $row): string => (string) (array_values((array) $row)[0] ?? ''))
            ->filter()
            ->values()
            ->all();
    }
}
