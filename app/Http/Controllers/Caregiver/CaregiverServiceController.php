<?php

namespace App\Http\Controllers\Caregiver;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CaregiverServiceController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/api/caregiver/layanan",
     *     tags={"Caregiver - Layanan"},
     *     summary="Daftar layanan yang tersedia dan terpilih (caregiver)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function index()
    {
        $services = Service::where('is_active', true)->get();
        $selectedIds = Auth::user()->services()->pluck('service_id')->toArray();

        return response()->json([
            'services'     => $services,
            'selected_ids' => $selectedIds,
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/api/caregiver/layanan",
     *     tags={"Caregiver - Layanan"},
     *     summary="Perbarui layanan yang dipilih caregiver",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="service_ids", type="array", @OA\Items(type="integer"))
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function update(Request $request)
    {
        $request->validate([
            'service_ids'   => 'nullable|array',
            'service_ids.*' => 'exists:services,id',
        ]);

        $serviceIds = $request->service_ids ?? [];

        Auth::user()->services()->sync(
            collect($serviceIds)->mapWithKeys(fn($id) => [$id => ['is_active' => true]])
        );

        return response()->json(['message' => 'Layanan berhasil diupdate.']);
    }
}
