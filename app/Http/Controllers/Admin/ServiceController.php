<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\Request;

class ServiceController extends Controller
{
    // GET /api/admin/services
    public function index()
    {
        $services = Service::all();
        return response()->json($services);
    }

    // GET /api/admin/services/{service}
    public function show(Service $service)
    {
        return response()->json($service);
    }

    // POST /api/admin/services
    public function store(Request $request)
    {
        $request->validate([
            'name'             => 'required|string|max:255',
            'description'      => 'nullable|string',
            'is_status_active' => 'boolean',
            'photo'            => 'nullable|image|max:2048',
            'is_active'        => 'boolean',
        ]);

        $data = $request->except('photo');

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('services', 'public');
        }

        $service = Service::create($data);

        return response()->json($service, 201);
    }

    // PUT /api/admin/services/{service}
    public function update(Request $request, Service $service)
    {
        $request->validate([
            'name'             => 'required|string|max:255',
            'description'      => 'nullable|string',
            'is_status_active' => 'boolean',
            'photo'            => 'nullable|image|max:2048',
            'is_active'        => 'boolean',
        ]);

        $data = $request->except('photo');

        if ($request->hasFile('photo')) {
            $data['photo'] = $request->file('photo')->store('services', 'public');
        }

        $service->update($data);

        return response()->json($service);
    }

    // DELETE /api/admin/services/{service}
    public function destroy(Service $service)
    {
        $service->delete();
        return response()->json(['message' => 'Layanan berhasil dihapus.']);
    }
}