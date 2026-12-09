<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class Backup extends Command
{
    protected $signature = 'casa:backup {--keep=14 : Quantas cópias guardar}';

    protected $description = 'Cópia de segurança: base de dados + fotografias, logótipos e ícones (storage/backups)';

    /** Tabelas cuja estrutura guardamos mas cujo conteúdo é temporário. */
    private const SKIP_DATA = ['sessions', 'cache', 'cache_locks', 'password_reset_tokens'];

    public function handle(): int
    {
        $dir = storage_path('backups');
        File::ensureDirectoryExists($dir);

        $stamp   = now()->format('Ymd-His');
        $sqlFile = "{$dir}/db-{$stamp}.sql";

        try {
            $this->dumpDatabase($sqlFile);
        } catch (\Throwable $e) {
            $this->error('Falhou a cópia da base de dados: ' . $e->getMessage());

            return self::FAILURE;
        }

        if (class_exists(\ZipArchive::class)) {
            $zipPath = "{$dir}/casa-{$stamp}.zip";
            $zip     = new \ZipArchive();

            if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
                $this->error('Não consegui criar o ficheiro zip.');

                return self::FAILURE;
            }

            $zip->addFile($sqlFile, 'database.sql');
            foreach (['uploads', 'icons'] as $folder) {
                $this->addFolder($zip, public_path($folder), $folder);
            }
            $zip->close();
            unlink($sqlFile);
            $final = $zipPath;
        } else {
            $final = $sqlFile;
            $this->warn('A extensão zip não está instalada: só a base de dados foi guardada, sem as fotografias.');
        }

        $this->prune($dir, max(1, (int) $this->option('keep')));

        $size = round(filesize($final) / 1024 / 1024, 2);
        $this->info("Cópia criada: {$final} ({$size} MB)");
        $this->line('Guarda também uma cópia FORA do servidor (o computador, ou outro serviço): se o servidor se perder, as cópias perdem-se com ele.');

        return self::SUCCESS;
    }

    private function dumpDatabase(string $file): void
    {
        $pdo = DB::connection()->getPdo();
        $out = fopen($file, 'w');

        fwrite($out, '-- Casa do Game · cópia de segurança ' . now()->toIso8601String() . "\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");

        $tables = collect(DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"'))
            ->map(fn ($row) => array_values((array) $row)[0]);

        foreach ($tables as $table) {
            $create = array_values((array) DB::selectOne("SHOW CREATE TABLE `{$table}`"));
            fwrite($out, "DROP TABLE IF EXISTS `{$table}`;\n{$create[1]};\n\n");

            if (in_array($table, self::SKIP_DATA, true)) {
                continue;
            }

            foreach (DB::table($table)->cursor() as $row) {
                $values = array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), array_values((array) $row));
                fwrite($out, "INSERT INTO `{$table}` VALUES (" . implode(',', $values) . ");\n");
            }
            fwrite($out, "\n");
        }

        fwrite($out, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($out);
    }

    private function addFolder(\ZipArchive $zip, string $path, string $zipName): void
    {
        if (! is_dir($path)) {
            return;
        }

        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($path, \FilesystemIterator::SKIP_DOTS));

        foreach ($iterator as $file) {
            if ($file->isFile()) {
                $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($path) + 1));
                $zip->addFile($file->getPathname(), "{$zipName}/{$relative}");
            }
        }
    }

    private function prune(string $dir, int $keep): void
    {
        foreach (['casa-*.zip', 'db-*.sql'] as $pattern) {
            $files = glob("{$dir}/{$pattern}") ?: [];
            rsort($files);

            foreach (array_slice($files, $keep) as $old) {
                @unlink($old);
            }
        }
    }
}
