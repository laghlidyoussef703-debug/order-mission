<?php

namespace App\Console\Commands;

use App\Imports\EmployeesImport;
use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;

class ImportEmployees extends Command
{
    protected $signature = 'import:employees {file}';

    protected $description = 'Import employees from an Excel file';

    public function handle(): int
    {
        $filePath = $this->argument('file');

        if (!file_exists($filePath)) {
            $this->error("File not found: {$filePath}");
            return self::FAILURE;
        }

        $import = new EmployeesImport();

        $this->info('Starting import...');

        Excel::import($import, $filePath);

        $totalRows = $import->created + $import->updated + $import->skipped + $import->errors;

        $this->newLine();
        $this->info('Import summary:');
        $this->table(
            ['Metric', 'Count'],
            [
                ['Total rows read', $totalRows],
                ['Created', $import->created],
                ['Updated', $import->updated],
                ['Skipped', $import->skipped],
                ['Errors', $import->errors],
            ]
        );

        if (!empty($import->skippedRows)) {
            $this->newLine();
            $this->warn('Skipped rows:');
            $this->table(
                ['Excel Row', 'Reason'],
                collect($import->skippedRows)->map(fn ($r) => [$r['row'], $r['reason']])->toArray()
            );
        }

        $this->newLine();
        $this->info('Import completed.');

        return self::SUCCESS;
    }
}
