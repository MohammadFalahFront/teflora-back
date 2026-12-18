<?php

namespace App\Console\Commands;

use App\Support\ActivityLogger;
use App\Services\MilestoneImportService;
use Illuminate\Console\Command;
use InvalidArgumentException;

/**
 * Loads the Milestone bank from Sawa:  php artisan milestone:import storage/app/milestone-export.json
 * The file holds the raw rows of Sawa's tables; see MilestoneImportService.
 */
class ImportMilestone extends Command
{
    protected $signature = 'milestone:import {file : Path to the JSON exported from Sawa}';

    protected $description = 'Import the Milestone bank (levels, domains, milestones) from a Sawa export';

    public function handle(MilestoneImportService $importer): int
    {
        $path = $this->argument('file');
        if (! is_file($path)) {
            $this->error("File not found: {$path}");

            return self::FAILURE;
        }

        $data = json_decode((string) file_get_contents($path), true);
        if (! is_array($data)) {
            $this->error('The file is not valid JSON.');

            return self::FAILURE;
        }

        try {
            // The bank import is one setup step, not thousands of log lines.
            $report = ActivityLogger::quietly(fn () => $importer->import($data));
        } catch (InvalidArgumentException $e) {
            $this->error($e->getMessage());

            return self::FAILURE;
        }

        $this->table(['Levels', 'Domains', 'Milestones created', 'Milestones updated', 'Skipped'], [array_values($report)]);

        return self::SUCCESS;
    }
}
