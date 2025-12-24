<?php

namespace App\Jobs;

use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use App\Repositories\ImportRepository;
use App\Repositories\UserRepository;
use Illuminate\Support\Facades\Log;

class ProcessUserImportJob implements ShouldQueue
{
    use Queueable;

    /**
     * Create a new job instance.
     */
   public function __construct(
        private int $importId
    ) {

    }


    /**
     * Execute the job.
     */
    public function handle(
        ImportRepository $importRepo,
        UserRepository $userRepo
    ) {
        $import = $importRepo->find($this->importId);

        try {
            $importRepo->updateStatus($import, 'processing');

            $file = storage_path('app/' . $import->file_path);

            if (!file_exists($file)) {
                throw new \Exception('File not found: ' . $file);
            }

            $handle = fopen($file, 'r');

            // Count total rows (excluding header)
            $totalRows = 0;
            fgetcsv($handle); // Skip header
            while (fgetcsv($handle) !== false) {
                $totalRows++;
            }

            // Update total rows
            $import->update(['total_rows' => $totalRows]);

            // Reset file pointer to beginning
            rewind($handle);
            fgetcsv($handle); // Skip header again

            $batchSize = 500;
            $rows = [];

            while (($data = fgetcsv($handle)) !== false) {
                $rows[] = $data;

                if (count($rows) === $batchSize) {
                    $this->processBatch($rows, $import, $importRepo, $userRepo);
                    $rows = [];
                }
            }

            if (!empty($rows)) {
                $this->processBatch($rows, $import, $importRepo, $userRepo);
            }

            fclose($handle);

            $importRepo->updateStatus($import, 'completed');

            Log::info('CSV Import Completed', [
                'import_id' => $import->id,
                'total_rows' => $import->total_rows,
                'processed' => $import->processed_rows,
                'success' => $import->success_count,
                'failed' => $import->failed_count
            ]);
        } catch (\Exception $e) {
            $importRepo->updateStatus($import, 'failed');

            Log::error('CSV Import Failed', [
                'import_id' => $import->id,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    private function processBatch(
        array $rows,
        $import,
        ImportRepository $importRepo,
        UserRepository $userRepo
    ) {
        foreach ($rows as $row) {
            try {
                $userRepo->create([
                    'name' => $row[0],
                    'email' => $row[1],
                    'password' => bcrypt('password')
                ]);

                $importRepo->incrementSuccess($import);
            } catch (\Exception $e) {
                $importRepo->incrementFailure($import);
            }

            $importRepo->incrementProcessed($import);
        }
    }
}

