<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\User;
use App\Models\CaregiverProfile;
use App\Models\UserSession;
use App\Models\CaregiverSession;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AddressController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/addresses",
     *     tags={"Addresses"},
     *     summary="Daftar alamat milik user/caregiver yang login",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $result = $this->resolveOwnerFromToken($request);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$owner, $session] = $result;

        $addresses = Address::where('addressable_type', $owner::class)
            ->where('addressable_id', $owner->id)
            ->orderBy('is_primary', 'desc')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($address) {
                return $this->formatAddress($address);
            });

        $session->last_used_at = now();
        $session->save();

        return response()->json([
            'addresses' => $addresses,
            'total' => count($addresses),
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/addresses/{address}",
     *     tags={"Addresses"},
     *     summary="Detail alamat milik user/caregiver yang login",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="address", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function show(Request $request, Address $address): JsonResponse
    {
        $result = $this->resolveOwnerFromToken($request);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$owner, $session] = $result;

        // Check if address belongs to the current owner
        if ($address->addressable_type !== $owner::class || $address->addressable_id !== $owner->id) {
            return response()->json([
                'message' => 'Alamat tidak ditemukan atau Anda tidak memiliki akses',
            ], 403);
        }

        $session->last_used_at = now();
        $session->save();

        return response()->json([
            'address' => $this->formatAddress($address),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/addresses",
     *     tags={"Addresses"},
     *     summary="Tambah alamat baru",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"street_address","district","sub_district","city","province","postal_code"},
     *             @OA\Property(property="label", type="string"),
     *             @OA\Property(property="street_address", type="string"),
     *             @OA\Property(property="district", type="string"),
     *             @OA\Property(property="sub_district", type="string"),
     *             @OA\Property(property="city", type="string"),
     *             @OA\Property(property="province", type="string"),
     *             @OA\Property(property="postal_code", type="string"),
     *             @OA\Property(property="country", type="string"),
     *             @OA\Property(property="notes", type="string"),
     *             @OA\Property(property="is_primary", type="boolean")
     *         )
     *     ),
     *     @OA\Response(response=201, description="Created")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $result = $this->resolveOwnerFromToken($request);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$owner, $session] = $result;

        $validated = $request->validate([
            'label' => ['nullable', 'string', 'max:100'],
            'street_address' => ['required', 'string', 'max:255'],
            'district' => ['required', 'string', 'max:100'],
            'sub_district' => ['required', 'string', 'max:100'],
            'city' => ['required', 'string', 'max:100'],
            'province' => ['required', 'string', 'max:100'],
            'postal_code' => ['required', 'string', 'max:10'],
            'country' => ['sometimes', 'string', 'max:100'],
            'notes' => ['nullable', 'string', 'max:500'],
            'is_primary' => ['sometimes', 'boolean'],
        ], [
            'label.max' => 'Label alamat terlalu panjang. Maksimal 100 karakter.',
            'street_address.required' => 'Jalan/alamat harus diisi.',
            'street_address.max' => 'Jalan/alamat terlalu panjang. Maksimal 255 karakter.',
            'district.required' => 'Kelurahan/Kecamatan harus diisi.',
            'district.max' => 'Kelurahan/Kecamatan terlalu panjang. Maksimal 100 karakter.',
            'sub_district.required' => 'Desa/Sub-district harus diisi.',
            'sub_district.max' => 'Desa/Sub-district terlalu panjang. Maksimal 100 karakter.',
            'city.required' => 'Kota harus diisi.',
            'city.max' => 'Kota terlalu panjang. Maksimal 100 karakter.',
            'province.required' => 'Provinsi harus diisi.',
            'province.max' => 'Provinsi terlalu panjang. Maksimal 100 karakter.',
            'postal_code.required' => 'Kode pos harus diisi.',
            'postal_code.max' => 'Kode pos terlalu panjang. Maksimal 10 karakter.',
            'country.max' => 'Negara terlalu panjang. Maksimal 100 karakter.',
            'notes.max' => 'Catatan terlalu panjang. Maksimal 500 karakter.',
        ]);

        $validated['country'] = $validated['country'] ?? 'Indonesia';

        // If this is marked as primary, unset other primary addresses
        if (isset($validated['is_primary']) && $validated['is_primary']) {
            Address::where('addressable_type', $owner::class)
                ->where('addressable_id', $owner->id)
                ->update(['is_primary' => false]);
        }

        $address = $owner->addresses()->create($validated);

        $session->last_used_at = now();
        $session->save();

        return response()->json([
            'message' => 'Alamat berhasil ditambahkan',
            'address' => $this->formatAddress($address),
        ], 201);
    }

    /**
     * @OA\Put(
     *     path="/api/addresses/{address}",
     *     tags={"Addresses"},
     *     summary="Perbarui alamat",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="address", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="label", type="string"),
     *             @OA\Property(property="street_address", type="string"),
     *             @OA\Property(property="district", type="string"),
     *             @OA\Property(property="sub_district", type="string"),
     *             @OA\Property(property="city", type="string"),
     *             @OA\Property(property="province", type="string"),
     *             @OA\Property(property="postal_code", type="string"),
     *             @OA\Property(property="country", type="string"),
     *             @OA\Property(property="notes", type="string"),
     *             @OA\Property(property="is_primary", type="boolean")
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function update(Request $request, Address $address): JsonResponse
    {
        $result = $this->resolveOwnerFromToken($request);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$owner, $session] = $result;

        // Check if address belongs to the current owner
        if ($address->addressable_type !== $owner::class || $address->addressable_id !== $owner->id) {
            return response()->json([
                'message' => 'Alamat tidak ditemukan atau Anda tidak memiliki akses',
            ], 403);
        }

        $validated = $request->validate([
            'label' => ['sometimes', 'string', 'max:100'],
            'street_address' => ['sometimes', 'string', 'max:255'],
            'district' => ['sometimes', 'string', 'max:100'],
            'sub_district' => ['sometimes', 'string', 'max:100'],
            'city' => ['sometimes', 'string', 'max:100'],
            'province' => ['sometimes', 'string', 'max:100'],
            'postal_code' => ['sometimes', 'string', 'max:10'],
            'country' => ['sometimes', 'string', 'max:100'],
            'notes' => ['sometimes', 'string', 'max:500'],
            'is_primary' => ['sometimes', 'boolean'],
        ], [
            'label.max' => 'Label alamat terlalu panjang. Maksimal 100 karakter.',
            'street_address.max' => 'Jalan/alamat terlalu panjang. Maksimal 255 karakter.',
            'district.max' => 'Kelurahan/Kecamatan terlalu panjang. Maksimal 100 karakter.',
            'sub_district.max' => 'Desa/Sub-district terlalu panjang. Maksimal 100 karakter.',
            'city.max' => 'Kota terlalu panjang. Maksimal 100 karakter.',
            'province.max' => 'Provinsi terlalu panjang. Maksimal 100 karakter.',
            'postal_code.max' => 'Kode pos terlalu panjang. Maksimal 10 karakter.',
            'country.max' => 'Negara terlalu panjang. Maksimal 100 karakter.',
            'notes.max' => 'Catatan terlalu panjang. Maksimal 500 karakter.',
        ]);

        // If this is marked as primary, unset other primary addresses
        if (isset($validated['is_primary']) && $validated['is_primary']) {
            Address::where('addressable_type', $owner::class)
                ->where('addressable_id', $owner->id)
                ->where('id', '!=', $address->id)
                ->update(['is_primary' => false]);
        }

        $address->fill($validated);
        $address->save();

        $session->last_used_at = now();
        $session->save();

        return response()->json([
            'message' => 'Alamat berhasil diperbarui',
            'address' => $this->formatAddress($address),
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/addresses/{address}",
     *     tags={"Addresses"},
     *     summary="Hapus alamat",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="address", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function destroy(Request $request, Address $address): JsonResponse
    {
        $result = $this->resolveOwnerFromToken($request);

        if ($result instanceof JsonResponse) {
            return $result;
        }

        [$owner, $session] = $result;

        // Check if address belongs to the current owner
        if ($address->addressable_type !== $owner::class || $address->addressable_id !== $owner->id) {
            return response()->json([
                'message' => 'Alamat tidak ditemukan atau Anda tidak memiliki akses',
            ], 403);
        }

        DB::transaction(function () use ($address, $owner) {
            $address->delete();

            // If this was the primary address, set another as primary
            if ($address->is_primary) {
                $newPrimary = Address::where('addressable_type', $owner::class)
                    ->where('addressable_id', $owner->id)
                    ->orderBy('created_at', 'desc')
                    ->first();

                if ($newPrimary) {
                    $newPrimary->is_primary = true;
                    $newPrimary->save();
                }
            }
        });

        $session->last_used_at = now();
        $session->save();

        return response()->json([
            'message' => 'Alamat berhasil dihapus',
        ]);
    }

    /**
     * Resolve owner (User or CaregiverProfile) from authentication token.
     * Supports both user and caregiver authentication.
     */
    private function resolveOwnerFromToken(Request $request)
    {
        $authorization = $request->header('Authorization');

        if (! $authorization || ! str_starts_with($authorization, 'Bearer ')) {
            return response()->json([
                'message' => 'Token tidak ditemukan',
            ], 401);
        }

        $token = substr($authorization, 7);

        // Try user session first
        $userSession = UserSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if ($userSession && $userSession->user) {
            return [$userSession->user, $userSession];
        }

        // Try caregiver session
        $caregiverSession = CaregiverSession::where('id', $token)
            ->whereNull('revoked_at')
            ->where('expires_at', '>', now())
            ->first();

        if ($caregiverSession && $caregiverSession->caregiverProfile) {
            return [$caregiverSession->caregiverProfile, $caregiverSession];
        }

        return response()->json([
            'message' => 'Sesi tidak valid atau sudah kedaluwarsa',
        ], 401);
    }

    /**
     * Format address for JSON response.
     */
    private function formatAddress(Address $address): array
    {
        return [
            'id' => $address->id,
            'label' => $address->label,
            'street_address' => $address->street_address,
            'district' => $address->district,
            'sub_district' => $address->sub_district,
            'city' => $address->city,
            'province' => $address->province,
            'postal_code' => $address->postal_code,
            'country' => $address->country,
            'notes' => $address->notes,
            'is_primary' => $address->is_primary,
            'created_at' => $address->created_at,
            'updated_at' => $address->updated_at,
        ];
    }
}
