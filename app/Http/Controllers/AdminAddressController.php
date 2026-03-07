<?php

namespace App\Http\Controllers;

use App\Models\Address;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class AdminAddressController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/admin/users/{id}/addresses",
     *     tags={"Admin - Addresses"},
     *     summary="Daftar alamat per user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function index(int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $addresses = Address::where('addressable_type', User::class)
            ->where('addressable_id', $user->id)
            ->orderBy('is_primary', 'desc')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(fn($address) => $this->formatAddress($address));

        return response()->json([
            'addresses' => $addresses,
            'total'     => count($addresses),
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/admin/addresses/{address}",
     *     tags={"Admin - Addresses"},
     *     summary="Detail alamat",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="address", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=404, description="Not found")
     * )
     */
    public function show(Address $address): JsonResponse
    {
        return response()->json([
            'address' => $this->formatAddress($address),
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/admin/users/{id}/addresses",
     *     tags={"Admin - Addresses"},
     *     summary="Tambah alamat untuk user",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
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
    public function store(Request $request, int $id): JsonResponse
    {
        $user = User::findOrFail($id);

        $validated = $request->validate([
            'label'          => ['nullable', 'string', 'max:100'],
            'street_address' => ['required', 'string', 'max:255'],
            'district'       => ['required', 'string', 'max:100'],
            'sub_district'   => ['required', 'string', 'max:100'],
            'city'           => ['required', 'string', 'max:100'],
            'province'       => ['required', 'string', 'max:100'],
            'postal_code'    => ['required', 'string', 'max:10'],
            'country'        => ['sometimes', 'string', 'max:100'],
            'notes'          => ['nullable', 'string', 'max:500'],
            'is_primary'     => ['sometimes', 'boolean'],
        ], [
            'street_address.required' => 'Jalan/alamat harus diisi.',
            'district.required'       => 'Kecamatan harus diisi.',
            'sub_district.required'   => 'Kelurahan/desa harus diisi.',
            'city.required'           => 'Kota harus diisi.',
            'province.required'       => 'Provinsi harus diisi.',
            'postal_code.required'    => 'Kode pos harus diisi.',
        ]);

        $validated['country'] = $validated['country'] ?? 'Indonesia';

        // Kalau is_primary true, unset primary lainnya
        if (!empty($validated['is_primary'])) {
            Address::where('addressable_type', User::class)
                ->where('addressable_id', $user->id)
                ->update(['is_primary' => false]);
        }

        $address = $user->addresses()->create($validated);

        return response()->json([
            'message' => 'Alamat berhasil ditambahkan',
            'address' => $this->formatAddress($address),
        ], 201);
    }

    /**
     * @OA\Put(
     *     path="/api/admin/addresses/{address}",
     *     tags={"Admin - Addresses"},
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
        $validated = $request->validate([
            'label'          => ['sometimes', 'string', 'max:100'],
            'street_address' => ['sometimes', 'string', 'max:255'],
            'district'       => ['sometimes', 'string', 'max:100'],
            'sub_district'   => ['sometimes', 'string', 'max:100'],
            'city'           => ['sometimes', 'string', 'max:100'],
            'province'       => ['sometimes', 'string', 'max:100'],
            'postal_code'    => ['sometimes', 'string', 'max:10'],
            'country'        => ['sometimes', 'string', 'max:100'],
            'notes'          => ['sometimes', 'nullable', 'string', 'max:500'],
            'is_primary'     => ['sometimes', 'boolean'],
        ]);

        // Kalau is_primary true, unset primary lainnya
        if (!empty($validated['is_primary'])) {
            Address::where('addressable_type', $address->addressable_type)
                ->where('addressable_id', $address->addressable_id)
                ->where('id', '!=', $address->id)
                ->update(['is_primary' => false]);
        }

        $address->fill($validated);
        $address->save();

        return response()->json([
            'message' => 'Alamat berhasil diperbarui',
            'address' => $this->formatAddress($address),
        ]);
    }

    /**
     * @OA\Delete(
     *     path="/api/admin/addresses/{address}",
     *     tags={"Admin - Addresses"},
     *     summary="Hapus alamat",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="address", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function destroy(Address $address): JsonResponse
    {
        DB::transaction(function () use ($address) {
            $wasPrimary      = $address->is_primary;
            $addressableType = $address->addressable_type;
            $addressableId   = $address->addressable_id;

            $address->delete();

            // Kalau yang dihapus adalah primary, set alamat terbaru jadi primary
            if ($wasPrimary) {
                $newPrimary = Address::where('addressable_type', $addressableType)
                    ->where('addressable_id', $addressableId)
                    ->orderBy('created_at', 'desc')
                    ->first();

                if ($newPrimary) {
                    $newPrimary->is_primary = true;
                    $newPrimary->save();
                }
            }
        });

        return response()->json([
            'message' => 'Alamat berhasil dihapus',
        ]);
    }

    private function formatAddress(Address $address): array
    {
        return [
            'id'             => $address->id,
            'label'          => $address->label,
            'street_address' => $address->street_address,
            'district'       => $address->district,
            'sub_district'   => $address->sub_district,
            'city'           => $address->city,
            'province'       => $address->province,
            'postal_code'    => $address->postal_code,
            'country'        => $address->country,
            'notes'          => $address->notes,
            'is_primary'     => $address->is_primary,
            'created_at'     => $address->created_at,
            'updated_at'     => $address->updated_at,
        ];
    }
}
