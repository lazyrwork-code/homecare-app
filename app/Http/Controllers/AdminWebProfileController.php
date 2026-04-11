<?php

namespace App\Http\Controllers;

use App\Http\Requests\Admin\AdminRequest;
use App\Http\Resources\AdminResource;
use App\Repositories\AdminRepository;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Interfaces\AdminRepositoryInterface;
use Illuminate\Support\Facades\Hash;

class AdminWebProfileController extends Controller
{
    use ApiResponse;

    public function __construct(
        private readonly AdminRepositoryInterface $repository
    ) {}

    public function index(): JsonResponse
    {
        $admins = $this->repository->all();

        return $this->success('Daftar admin berhasil diambil.', AdminResource::collection($admins));
    }

    public function store(AdminRequest $request): JsonResponse
    {
        $files = [];
        if ($request->hasFile('photo_profile')) {
            $files['photo_profile'] = $request->file('photo_profile');
        }

        $admin = $this->repository->store($request->validated(), $files);

        return $this->success('Admin berhasil ditambahkan.', new AdminResource($admin), 201);
    }

    public function show(int $id): JsonResponse
    {
        // Ganti find biasa dengan load relasi
        $admin = $this->repository->findWithRegions($id);

        if (!$admin) {
            return $this->error('Admin tidak ditemukan.', status: 404);
        }

        return $this->success('Detail admin berhasil diambil.', new AdminResource($admin));
    }

    public function update(AdminRequest $request, int $id): JsonResponse
    {
        $admin = $this->repository->find($id);

        if (!$admin) {
            return $this->error('Admin tidak ditemukan.', status: 404);
        }

        $files = [];
        if ($request->hasFile('photo')) {
            $files['photo'] = $request->file('photo');
        }

        $updated = $this->repository->update($admin, $request->validated(), $files);

        return $this->success('Profil admin berhasil diperbarui.', new AdminResource($updated));
    }

    public function updatePhoto(Request $request, int $id): JsonResponse
    {
        $admin = $this->repository->find($id);

        if (!$admin) {
            return $this->error('Admin tidak ditemukan.', status: 404);
        }

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
        ]);

        try {
            $path = $request->file('photo')->store('profile-photos', 'public');
        } catch (\Exception $e) {
            return $this->error('Gagal mengupload foto.', status: 500);
        }

        $updated = $this->repository->updatePhoto($admin, $path);

        return $this->success('Foto profil admin berhasil diperbarui.', new AdminResource($updated));
    }

    public function destroy(int $id): JsonResponse
    {
        $admin = $this->repository->find($id);

        if (!$admin) {
            return $this->error('Admin tidak ditemukan.', status: 404);
        }

        $this->repository->destroy($admin);

        return $this->success('Admin berhasil dihapus.');
    }

    public function updatePassword(Request $request, int $id): JsonResponse
    {
        $admin = $this->repository->find($id);

        if (!$admin) {
            return $this->error('Admin tidak ditemukan.', status: 404);
        }

        $request->validate([
            'current_password'          => ['required', 'string'],
            'new_password'              => ['required', 'string', 'min:8', 'confirmed'],
            'new_password_confirmation' => ['required', 'string'],
        ]);

        if (!Hash::check($request->current_password, $admin->password)) {
            return $this->error('Password lama tidak sesuai.', status: 422);
        }

        $admin->password = Hash::make($request->new_password);
        $admin->save(); // updated_at otomatis terupdate di sini

        return $this->success('Password berhasil diubah.');
    }

    public function resetPassword(Request $request, int $id): JsonResponse
    {
        $admin = $this->repository->find($id);

        if (!$admin) {
            return $this->error('Admin tidak ditemukan.', status: 404);
        }

        $request->validate([
            'password' => ['required', 'string', 'min:8'],
        ]);

        $admin->password = Hash::make($request->password);
        $admin->save();

        return $this->success('Password admin berhasil direset.');
    }
}