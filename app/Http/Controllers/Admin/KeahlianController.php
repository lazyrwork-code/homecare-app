<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Keahlian;
use App\Traits\ApiResponse;

class KeahlianController extends Controller
{
    use ApiResponse;
    // GET /admin/keahlian — untuk dropdown (dengan search)
    public function index(Request $request)
    {
        $query = Keahlian::where('is_active', true)
            ->orderBy('name');

        if ($request->filled('keyword')) {
            $query->where('name', 'like', '%' . $request->keyword . '%');
        }

        return $this->success('Data keahlian berhasil diambil.', $query->limit($request->get('limit', 20))->get());
    }

    // POST /admin/keahlian — tambah keahlian baru dari input bebas
    public function store(Request $request)
    {
        $request->validate(['name' => 'required|string|max:100|unique:keahlian,name']);

        $keahlian = Keahlian::create(['name' => $request->name]);

        return $this->success('Data keahlian berhasil ditambahkan.',$keahlian);
    }
}
