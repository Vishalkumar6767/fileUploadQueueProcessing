<?php

namespace App\Repositories;

use App\Models\Import;

class ImportRepository
{
    public function create(array $data): Import
    {
        return Import::create($data);
    }

    public function find(int $id): Import
    {
        return Import::findOrFail($id);
    }

    public function updateStatus(Import $import, string $status): void
    {
        $import->update(['status' => $status]);
    }

    public function incrementSuccess(Import $import): void
    {
        $import->increment('success_count');
    }

    public function incrementFailure(Import $import): void
    {
        $import->increment('failed_count');
    }

    public function incrementProcessed(Import $import): void
    {
        $import->increment('processed_rows');
    }
}
