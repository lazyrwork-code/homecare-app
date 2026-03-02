<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use App\Models\ServiceOption;
use Illuminate\Http\Request;

class ServiceOptionController extends Controller
{
    // GET /api/admin/services/{service}/options
    public function index(Service $service)
    {
        $options = $service->serviceOptions;
        return response()->json($options);
    }

    // GET /api/admin/services/{service}/options/{option}
    public function show(Service $service, ServiceOption $option)
    {
        return response()->json($option);
    }

    // POST /api/admin/services/{service}/options
    public function store(Request $request, Service $service)
    {
        $request->validate([
            'option_name'   => 'required|string|max:255',
            'type'          => 'required|in:flat,waktu',
            'duration'      => 'nullable|numeric',
            'duration_unit' => 'nullable|in:jam,hari',
            'base_price'    => 'required|numeric|min:0',
            'is_active'     => 'boolean',
        ]);

        $option = $service->serviceOptions()->create($request->all());

        return response()->json($option, 201);
    }

    // PUT /api/admin/services/{service}/options/{option}
    public function update(Request $request, Service $service, ServiceOption $option)
    {
        $request->validate([
            'option_name'   => 'required|string|max:255',
            'type'          => 'required|in:flat,waktu',
            'duration'      => 'nullable|numeric',
            'duration_unit' => 'nullable|in:jam,hari',
            'base_price'    => 'required|numeric|min:0',
            'is_active'     => 'boolean',
        ]);

        $option->update($request->all());

        return response()->json($option);
    }

    // DELETE /api/admin/services/{service}/options/{option}
    public function destroy(Service $service, ServiceOption $option)
    {
        $option->delete();
        return response()->json(['message' => 'Opsi berhasil dihapus.']);
    }
}