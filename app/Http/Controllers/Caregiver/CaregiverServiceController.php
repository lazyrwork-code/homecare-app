<?php

namespace App\Http\Controllers\Caregiver;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class CaregiverServiceController extends Controller
{
    // GET /api/caregiver/services
    public function index()
    {
        $services = Service::where('is_active', true)->get();
        $selectedIds = Auth::user()->services()->pluck('service_id')->toArray();

        return response()->json([
            'services'     => $services,
            'selected_ids' => $selectedIds,
        ]);
    }

    // PUT /api/caregiver/services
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