<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CaregiverServicePrice;
use App\Models\ServiceOption;
use App\Models\User;
use Illuminate\Http\Request;

class CaregiverServicePriceController extends Controller
{
    // GET /api/admin/caregivers/{caregiver}/prices
    public function index(User $caregiver)
    {
        $prices = $caregiver->caregiverPrices()->with('serviceOption')->get();
        return response()->json($prices);
    }

    // POST /api/admin/caregivers/{caregiver}/prices
    public function store(Request $request, User $caregiver)
    {
        $option = ServiceOption::findOrFail($request->service_option_id);

        $request->validate([
            'service_option_id' => 'required|exists:service_options,id',
            'custom_price'      => "required|numeric|min:{$option->base_price}",
        ]);

        $price = CaregiverServicePrice::updateOrCreate(
            [
                'caregiver_id'      => $caregiver->id,
                'service_option_id' => $request->service_option_id,
            ],
            [
                'custom_price' => $request->custom_price,
            ]
        )->load('serviceOption.service');

        return response()->json($price, 201);
    }

    // PUT /api/admin/caregivers/{caregiver}/prices/{price}
    public function update(Request $request, User $caregiver, CaregiverServicePrice $price)
    {
        $option = ServiceOption::findOrFail($price->service_option_id);

        $request->validate([
            'custom_price' => "required|numeric|min:{$option->base_price}",
        ]);

        $price->update(['custom_price' => $request->custom_price]);

        return response()->json($price);
    }

    // DELETE /api/admin/caregivers/{caregiver}/prices/{price}
    public function destroy(User $caregiver, CaregiverServicePrice $price)
    {
        $price->delete();
        return response()->json(['message' => 'Harga khusus berhasil dihapus.']);
    }
}