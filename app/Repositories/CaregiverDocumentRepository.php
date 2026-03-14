<?php

namespace App\Repositories;

use App\Models\CaregiverDocument;
use App\Models\CaregiverProfile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class CaregiverDocumentRepository
{
    public function getByCaregiver(CaregiverProfile $profile)
    {
        return $profile->documents()->latest()->get();
    }

    public function store(CaregiverProfile $profile, UploadedFile $file, array $meta = []): CaregiverDocument
    {
        $path = $file->store('caregiver-documents', 'public');

        return $profile->documents()->create([
            'name'          => $meta['name'] ?? null,
            'type'          => $meta['type'] ?? null,
            'file_path'     => $path,
            'original_name' => $file->getClientOriginalName(),
            'mime_type'     => $file->getMimeType(),
            'file_size'     => $file->getSize(),
        ]);
    }

    public function delete(CaregiverDocument $document): void
    {
        Storage::disk('public')->delete($document->file_path);
        $document->delete();
    }
}