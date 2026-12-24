<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Deploy extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'app:deploy';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'One command deployment';

    /**
     * Execute the console command.
     */
    public function handle(): void
    {
        $this->info('Installing FungsionalPro ...');

        // 1. Migrate tables first so schema checks succeed on fresh DBs
        $this->call('migrate');

        // 2. Seed region reference SQL files if tables are empty
        $this->migrateRegionReference();

        $this->call('shield:install', [
            '--minimal' => true,
        ]);
        $this->call('db:seed');
    }

    public function migrateRegionReference(): void
    {
        if (! $this->isRegionDatabaseDoesntExists()) {
            return;
        }

        $sqlPath = database_path('sql');
        $allowedFiles = [
            '01_table_reg_provinces.sql',
            '02_table_reg_regencies.sql',
            '03_table_reg_districts.sql',
            '04_seed_reg_provinces.sql',
            '05_seed_reg_regencies.sql',
        ];

        $files = glob($sqlPath.DIRECTORY_SEPARATOR.'*.sql') ?: [];
        sort($files);

        foreach ($files as $sql) {
            $filename = basename($sql);
            if (! in_array($filename, $allowedFiles, true)) {
                $this->warn("Skipping unauthorized SQL file: {$filename}");

                continue;
            }

            $this->info("Migrating {$sql}");
            DB::unprepared(file_get_contents($sql));
        }
    }

    public function isRegionDatabaseDoesntExists(): bool
    {
        foreach (['reg_provinces', 'reg_regencies', 'reg_districts'] as $table) {
            if (Schema::hasTable($table) && DB::table($table)->exists()) {
                return false;
            }
        }

        return true;
    }
}
