<?php

namespace App\Http\Controllers;

use App\Http\Requests\Caregiver\CaregiverRequest;
use App\Http\Resources\CaregiverResource;
use App\Models\Service;
use App\Repositories\CaregiverRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Cache;

class CaregiverWebProfileController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly CaregiverRepository $repository
    ) {}

    public function index(): JsonResponse
    {
        $profiles = $this->repository->all();

        return $this->success('Daftar caregiver berhasil diambil.', CaregiverResource::collection($profiles));
    }

    public function store(CaregiverRequest $request): JsonResponse
    {
        $profile = $this->repository->store(
            $request->validated(),
            $request->only(['photo_profile', 'ktp']) // hapus 'document'
        );

        return $this->success('Caregiver berhasil ditambahkan.', new CaregiverResource($profile), 201);
    }

    public function showById(int $id): JsonResponse
    {
        $profile = $this->repository->find($id);

        if (!$profile) {
            return $this->error('Caregiver tidak ditemukan.', status: 404);
        }

        return $this->success('Detail caregiver berhasil diambil.', new CaregiverResource($profile));
    }

    public function updateById(CaregiverRequest $request, int $id): JsonResponse
    {
        $profile = $this->repository->find($id);

        if (!$profile) {
            return $this->error('Caregiver tidak ditemukan.', status: 404);
        }

        $files = collect(['photo_profile', 'ktp']) // hapus 'document'
            ->filter(fn($key) => $request->hasFile($key))
            ->mapWithKeys(fn($key) => [$key => $request->file($key)])
            ->all();

        $updated = $this->repository->update($profile, $request->validated(), $files);

        Cache::forget('caregiver_profile_' . $id);

        return $this->success('Caregiver berhasil diperbarui.', new CaregiverResource($updated));
    }

    public function destroyById(int|string $id): JsonResponse
    {
        $profile = $this->repository->find((int) $id);

        if (!$profile) {
            return $this->error('Caregiver tidak ditemukan.', status: 404);
        }

        $this->repository->destroy($profile);

        Cache::forget('caregiver_profile_' . $id);
        
        return $this->success('Caregiver berhasil dihapus.');
    }

    public function getServices(int $id): JsonResponse
    {
        $profile = $this->repository->find($id);

        if (!$profile) {
            return $this->error('Caregiver tidak ditemukan.', status: 404);
        }

        return $this->success('Layanan caregiver berhasil diambil.', [
            'services'     => Service::where('is_active', true)->get(),
            'selected_ids' => $profile->user->services()->pluck('service_id'),
        ]);
    }

    public function updateServices(Request $request, int $id): JsonResponse
    {
        $profile = $this->repository->find($id);

        if (!$profile) {
            return $this->error('Caregiver tidak ditemukan.', status: 404);
        }

        $request->validate([
            'service_ids'   => 'nullable|array',
            'service_ids.*' => 'exists:services,id',
        ]);

        $profile->user->services()->sync(
            collect($request->service_ids ?? [])
                ->mapWithKeys(fn($serviceId) => [$serviceId => ['is_active' => true]])
        );

        return $this->success('Layanan caregiver berhasil diperbarui.');
    }

        public function resetPassword(Request $request, int $id): JsonResponse
    {
        $caregiver = $this->repository->find($id);

        if (!$caregiver) {
            return $this->error('Caregiver tidak ditemukan.', status: 404);
        }

        $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ]);

        $caregiver->user->password = Hash::make($request->password);
        $caregiver->user->save();

        return $this->success('Password caregiver berhasil direset.');
    }
}