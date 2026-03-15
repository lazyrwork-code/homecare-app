<?php

namespace App\Repositories;

use App\Models\CaregiverProfile;
use App\Models\CaregiverSession;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

class CaregiverRepository
{
    public function all(): Collection
    {
        return CaregiverProfile::with('user')->get();
    }

    public function find(int $id): ?CaregiverProfile
    {
        return CaregiverProfile::with(['user', 'documents'])->where('user_id', $id)->first();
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
                'region_id'   => auth()->user()->region_id,
            ]);

            $profile = CaregiverProfile::create([
                'user_id'            => $user->id,
                'nik'                => $validated['nik'],
                'profession'         => $validated['profession'],
                'description'        => $validated['description'] ?? null,
                'home_address'       => $validated['home_address'],
                'work_address'       => $validated['work_address'],
                'profile_photo_path' => $files['photo_profile']->store('nurse-photos', 'public'),
                'ktp_photo_path'     => $files['ktp']->store('nurse-ktp', 'public'),
                'status'             => 'inactive',
            ]);

            return $profile->load(['user', 'documents']);
        });
    }

    public function update(CaregiverProfile $profile, array $validated, array $files = []): CaregiverProfile
    {
        $user = $profile->user;

        foreach (['name', 'birth_place', 'birth_date', 'gender', 'phone'] as $field) {
            if (array_key_exists($field, $validated)) {
                $user->$field = $validated[$field];
            }
        }

        if (!empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }

        $user->save();

        foreach (['nik', 'description', 'home_address', 'work_address', 'profession', 'status'] as $field) {
            if (array_key_exists($field, $validated)) {
                $profile->$field = $validated[$field];
            }
        }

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
            foreach (['profile_photo_path', 'ktp_photo_path'] as $field) {
                if ($profile->$field) {
                    Storage::disk('public')->delete($profile->$field);
                }
            }

            foreach ($profile->documents as $document) {
                Storage::disk('public')->delete($document->file_path);
            }

            CaregiverSession::where('user_id', $profile->user_id)->delete();
            $profile->user->delete();
            $profile->delete();
        });
    }
}