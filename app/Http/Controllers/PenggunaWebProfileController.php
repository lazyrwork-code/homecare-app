<?php

namespace App\Http\Controllers;

use App\Http\Requests\Pengguna\PenggunaRequest;
use App\Http\Resources\PenggunaResource;
use App\Repositories\PenggunaRepository;
use App\Interfaces\PenggunaRepositoryInterface;
use App\Traits\ApiResponse;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class PenggunaWebProfileController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly PenggunaRepositoryInterface $repository
    ) {}

    public function index(): JsonResponse
    {
        $pengguna = $this->repository->all();

        return $this->success('Daftar pengguna berhasil diambil.', PenggunaResource::collection($pengguna));
    }

    public function penggunaTerhapus(): JsonResponse
    {
        $pengguna = $this->repository->allTrashed();

        return $this->success('Daftar pengguna terhapus berhasil diambil.', PenggunaResource::collection($pengguna));
    }

    public function showTrashed(int $id): JsonResponse
    {
        $user = User::onlyTrashed()->find($id);

        if (!$user) {
            return $this->error('Pengguna tidak ditemukan.', status: 404);
        }

        return $this->success('Detail pengguna terhapus berhasil diambil.', new PenggunaResource($user));
    }

    public function restore(int $id): JsonResponse
    {
        $user = $this->repository->restore($id);

        if (!$user) {
            return $this->error('Pengguna tidak ditemukan.', status: 404);
        }

        return $this->success('Akun berhasil dipulihkan.', new PenggunaResource($user));
    }

    public function forceDelete(int $id): JsonResponse
    {
        $deleted = $this->repository->forceDelete($id);

        if (!$deleted) {
            return $this->error('Pengguna tidak ditemukan.', status: 404);
        }

        return $this->success('Akun berhasil dihapus secara permanen.');
    }

    public function store(PenggunaRequest $request): JsonResponse
    {
        $files = [];
        if ($request->hasFile('photo_profile')) {
            $files['photo_profile'] = $request->file('photo_profile');
        }

        $user = $this->repository->store($request->validated(), $files);

        return $this->success('Pengguna berhasil ditambahkan.', new PenggunaResource($user), 201);
    }

    public function showById(int $id): JsonResponse
    {
        $user = $this->repository->find($id);

        if (!$user) {
            return $this->error('Pengguna tidak ditemukan.', status: 404);
        }

        return $this->success('Detail pengguna berhasil diambil.', new PenggunaResource($user));
    }

    public function updateById(PenggunaRequest $request, int $id): JsonResponse
    {
        $user = $this->repository->find($id);

        if (!$user) {
            return $this->error('Pengguna tidak ditemukan.', status: 404);
        }

        $files = [];
        if ($request->hasFile('photo')) {
            $files['photo'] = $request->file('photo');
        }

        $updated = $this->repository->update($user, $request->validated(), $files);

        return $this->success('Profil pengguna berhasil diperbarui.', new PenggunaResource($updated));
    }

    public function updatePhotoById(Request $request, int $id): JsonResponse
    {
        $user = $this->repository->find($id);

        if (!$user) {
            return $this->error('Pengguna tidak ditemukan.', status: 404);
        }

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        try {
            $path = $request->file('photo')->store('profile-photos', 'public');
        } catch (\Exception $e) {
            return $this->error('Gagal mengupload foto.', status: 500);
        }

        $updated = $this->repository->updatePhoto($user, $path);

        return $this->success('Foto profil pengguna berhasil diperbarui.', new PenggunaResource($updated));
    }

    public function destroyById(int $id): JsonResponse
    {
        $user = $this->repository->find($id);

        if (!$user) {
            return $this->error('Pengguna tidak ditemukan.', status: 404);
        }

        $this->repository->destroy($user);

        return $this->success('Pengguna berhasil dihapus.');
    }

    public function resetPassword(Request $request, int $id): JsonResponse
    {
        $pengguna = $this->repository->find($id);

        if (!$pengguna) {
            return $this->error('Pengguna tidak ditemukan.', status: 404);
        }

        $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ]);

        $pengguna->password = Hash::make($request->password);
        $pengguna->save();

        return $this->success('Password pengguna berhasil direset.');
    }
}