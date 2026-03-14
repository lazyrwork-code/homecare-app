<?php

namespace App\Http\Controllers;

use App\Http\Resources\CaregiverDocumentResource;
use App\Repositories\CaregiverDocumentRepository;
use App\Repositories\CaregiverRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CaregiverDocumentController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CaregiverRepository         $caregiverRepository,
        private readonly CaregiverDocumentRepository $documentRepository,
    ) {}

    /**
     * List semua dokumen milik caregiver.
     */
    public function index(int $caregiverId): JsonResponse
    {
        $profile = $this->caregiverRepository->find($caregiverId);

        if (!$profile) {
            return $this->error('Caregiver tidak ditemukan.', status: 404);
        }

        $documents = $this->documentRepository->getByCaregiver($profile);

        return $this->success('Dokumen berhasil diambil.', CaregiverDocumentResource::collection($documents));
    }

    /**
     * Upload dokumen baru.
     */
    public function store(Request $request, int $caregiverId): JsonResponse
    {
        $profile = $this->caregiverRepository->find($caregiverId);

        if (!$profile) {
            return $this->error('Caregiver tidak ditemukan.', status: 404);
        }

        $request->validate([
            'file' => 'required|file|mimes:pdf,doc,docx,jpg,jpeg,png|max:10240',
            'name' => 'nullable|string|max:255',
            'type' => 'nullable|string|in:STR,SIP,Sertifikat,Ijazah,Lainnya',
        ]);

        $document = $this->documentRepository->store(
            $profile,
            $request->file('file'),
            $request->only(['name', 'type'])
        );

        return $this->success('Dokumen berhasil diupload.', new CaregiverDocumentResource($document), 201);
    }

    /**
     * Hapus dokumen.
     */
    public function destroy(int $caregiverId, int $documentId): JsonResponse
    {
        $profile = $this->caregiverRepository->find($caregiverId);

        if (!$profile) {
            return $this->error('Caregiver tidak ditemukan.', status: 404);
        }

        $document = $profile->documents()->find($documentId);

        if (!$document) {
            return $this->error('Dokumen tidak ditemukan.', status: 404);
        }

        $this->documentRepository->delete($document);

        return $this->success('Dokumen berhasil dihapus.');
    }
}