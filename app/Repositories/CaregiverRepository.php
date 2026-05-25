<?php

namespace App\Repositories;

use App\Models\Address;
use App\Models\CaregiverProfile;
use App\Models\CaregiverSession;
use App\Models\User;
use App\Models\Role;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class CaregiverRepository
{
    private function regionId(): ?int
    {
        return auth()->user()?->region_id;
    }

    public function all(): Collection
    {
        return CaregiverProfile::with([
                'user'        => fn($q) => $q->with('region')->latest('updated_at'),
                'homeAddress',
                'workAddress',
                'documents',
            ])
            ->whereHas('user', function ($q) {
                if ($this->regionId()) {
                    $q->where('region_id', $this->regionId());
                }
            })
            ->latest('updated_at')
            ->get();
    }

    public function find(int $id): ?CaregiverProfile
    {
        return CaregiverProfile::with([
                'user'        => fn($q) => $q->withTrashed()->with('region'),
                'homeAddress',
                'workAddress',
                'documents',
            ])
            ->whereHas('user', function ($q) {
                $q->withTrashed();
                if ($this->regionId()) {
                    $q->where('region_id', $this->regionId());
                }
            })
            ->where('user_id', $id)
            ->first();
    }

    public function store(array $validated, array $files): CaregiverProfile
    {
        return DB::transaction(function () use ($validated, $files) {
            $user = User::create([
                'name'        => $validated['name'],
                'email'       => $validated['email'],
                'phone'       => $validated['phone'],
                'role'        => 'caregiver',
                'status'      => 'active',
                'password'    => Hash::make($validated['password']),
                'birth_place' => $validated['birth_place'],
                'birth_date'  => $validated['birth_date'],
                'gender'      => $validated['gender'],
                'role_id'     => 4,
                'region_id'   => $validated['region_id'] ?? $this->regionId(),
            ]);

            $homeAddress = Address::create([
                'addressable_type' => User::class,
                'addressable_id'   => $user->id,
                'street_address'   => $validated['home_street_address'],
                'district'         => $validated['home_district'],
                'sub_district'     => $validated['home_sub_district'],
                'city'             => $validated['home_city'],
                'province'         => $validated['home_province'],
                'postal_code'      => $validated['home_postal_code'],
                'country'          => 'Indonesia',
            ]);

            $workAddress = Address::create([
                'addressable_type' => User::class,
                'addressable_id'   => $user->id,
                'street_address'   => $validated['work_street_address'],
                'district'         => $validated['work_district'],
                'sub_district'     => $validated['work_sub_district'],
                'city'             => $validated['work_city'],
                'province'         => $validated['work_province'],
                'postal_code'      => $validated['work_postal_code'],
                'country'          => 'Indonesia',
            ]);

            $profile = CaregiverProfile::create([
                'user_id'            => $user->id,
                'nik'                => $validated['nik'],
                'no_str'             => $validated['no_str'],
                'start_working_date'   => $validated['start_working_date'] ?? null,
                'profession'         => $validated['profession'],
                'bidang_keahlian'    => $validated['bidang_keahlian'] ?? [],
                'description'        => $validated['description'] ?? null,
                'home_address'       => $homeAddress->id,
                'work_address'       => $workAddress->id,
                'profile_photo_path' => $files['photo_profile']->store('nurse-photos', 'public'),
                'ktp_photo_path'     => $files['ktp']->store('nurse-ktp', 'public'),
                'status'             => 'pending',
            ]);

            return $profile->load(['user', 'documents']);
        });
    }

    public function update(CaregiverProfile $profile, array $validated, array $files = []): CaregiverProfile
    {
        $user = $profile->user;

        // Update fields di tabel users
        foreach (['name', 'email', 'birth_place', 'birth_date', 'gender', 'phone'] as $field) {
            if (array_key_exists($field, $validated)) {
                $user->$field = $validated[$field];
            }
        }

        if (array_key_exists('region_id', $validated)) {
            $user->region_id = $validated['region_id'];
        }

        if (array_key_exists('status', $validated)) {
            $user->status = $validated['status'];
        }

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save(); // sekali saja

        // Update home address (tidak berubah)
        if ($profile->home_address) {
            $homeAddress = Address::find($profile->home_address);
            if ($homeAddress) {
                $homeAddress->update([
                    'street_address' => $validated['home_street_address'] ?? $homeAddress->street_address,
                    'district'       => $validated['home_district']       ?? $homeAddress->district,
                    'sub_district'   => $validated['home_sub_district']   ?? $homeAddress->sub_district,
                    'city'           => $validated['home_city']           ?? $homeAddress->city,
                    'province'       => $validated['home_province']       ?? $homeAddress->province,
                    'postal_code'    => $validated['home_postal_code']    ?? $homeAddress->postal_code,
                ]);
            }
        } else {
            $homeAddress = Address::create([
                'addressable_type' => User::class,
                'addressable_id'   => $user->id,
                'street_address'   => $validated['home_street_address'],
                'district'         => $validated['home_district'],
                'sub_district'     => $validated['home_sub_district'],
                'city'             => $validated['home_city'],
                'province'         => $validated['home_province'],
                'postal_code'      => $validated['home_postal_code'],
                'country'          => 'Indonesia',
            ]);
            $profile->home_address = $homeAddress->id;
        }

        // Update work address (tidak berubah)
        if ($profile->work_address) {
            $workAddress = Address::find($profile->work_address);
            if ($workAddress) {
                $workAddress->update([
                    'street_address' => $validated['work_street_address'] ?? $workAddress->street_address,
                    'district'       => $validated['work_district']       ?? $workAddress->district,
                    'sub_district'   => $validated['work_sub_district']   ?? $workAddress->sub_district,
                    'city'           => $validated['work_city']           ?? $workAddress->city,
                    'province'       => $validated['work_province']       ?? $workAddress->province,
                    'postal_code'    => $validated['work_postal_code']    ?? $workAddress->postal_code,
                ]);
            }
        } else {
            $workAddress = Address::create([
                'addressable_type' => User::class,
                'addressable_id'   => $user->id,
                'street_address'   => $validated['work_street_address'],
                'district'         => $validated['work_district'],
                'sub_district'     => $validated['work_sub_district'],
                'city'             => $validated['work_city'],
                'province'         => $validated['work_province'],
                'postal_code'      => $validated['work_postal_code'],
                'country'          => 'Indonesia',
            ]);
            $profile->work_address = $workAddress->id;
        }

        // Update fields di tabel caregiver_profiles
        foreach (['nik', 'profession', 'description', 'status', 'bidang_keahlian', 'no_str', 'start_working_date'] as $field) {
            if (array_key_exists($field, $validated)) {
                $profile->$field = $validated[$field];
            }
        }

        // Update file
        foreach (['photo_profile' => 'profile_photo_path', 'ktp' => 'ktp_photo_path'] as $input => $column) {
            if (isset($files[$input])) {
                if ($profile->$column) {
                    Storage::disk('public')->delete($profile->$column);
                }
                $folder = match ($input) {
                    'photo_profile' => 'nurse-photos',
                    'ktp'           => 'nurse-ktp',
                };
                $profile->$column = $files[$input]->store($folder, 'public');
            }
        }

        $profile->save();

        return $profile->fresh(['user', 'documents']);
    }

    public function destroy(CaregiverProfile $profile): void
    {
        DB::transaction(function () use ($profile) {
            $profile->status = 'deleted';
            $profile->save();

            $profile->user->status = 'deleted';
            $profile->user->save();

            CaregiverSession::where('user_id', $profile->user_id)->delete();

            $profile->user->delete();
        });
    }

    public function requestDelete(CaregiverProfile $profile, string $password): array
    {
        if (!Hash::check($password, $profile->user->password)) {
            return ['error' => 'Password yang kamu masukkan salah.', 'status' => 401];
        }

        DB::transaction(function () use ($profile) {
            $profile->user->update(['status' => 'request_delete']);
            $profile->update(['status' => 'request_delete']);

            // CaregiverSession::where('user_id', $profile->user_id)
            //     ->whereNull('revoked_at')
            //     ->update(['revoked_at' => now()]);
        });

        return ['message' => 'Pengajuan hapus akun berhasil dikirim. Akun Anda sedang menunggu konfirmasi admin.'];
    }
}