<?php

namespace App\Http\Controllers;

use App\Jobs\ProcessUserImportJob;
use App\Repositories\ImportRepository;
use Illuminate\Http\Request;

class ImportController extends Controller
{
    private  $importRepo;
     public function __construct( ImportRepository $importRepo ) {
        $this->importRepo = $importRepo;
     }

    public function upload(Request $request)
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:10240'
        ]);
        $path = $request->file('file')->store('uploads');
        $fullPath = storage_path('app/' . $path);
        $handle = fopen($fullPath, 'r');
        $header = fgetcsv($handle);
        fclose($handle);
        if (!$header || count($header) < 2) {
            return response()->json([
                'message' => 'Invalid CSV format. Expected headers: name, email',
                'error' => 'Invalid CSV structure'
            ], 422);
        }

        $import = $this->importRepo->create([
            'file_path' => $path,
            'status' => 'pending'
        ]);

        ProcessUserImportJob::dispatch($import->id);

        return response()->json([
            'message' => 'Import started successfully',
            'import_id' => $import->id,
            'status_url' => url("/api/import/status/{$import->id}")
        ]);
    }

    public function status($id)
    {
        $import = $this->importRepo->find($id);

        $progress = $import->total_rows > 0
            ? round(($import->processed_rows / $import->total_rows) * 100, 2)
            : 0;

        return response()->json([
            'id' => $import->id,
            'status' => $import->status,
            'total_rows' => $import->total_rows,
            'processed_rows' => $import->processed_rows,
            'success_count' => $import->success_count,
            'failed_count' => $import->failed_count,
            'progress_percentage' => $progress,
            'created_at' => $import->created_at,
            'updated_at' => $import->updated_at,
        ]);
    }

    public function showUploadForm()
    {
        return view('import.upload');
    }
}