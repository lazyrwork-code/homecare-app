<?php

namespace App\Http\Controllers;

use App\Models\VisitNote;
use App\Models\VisitNoteMedication;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class VisitNoteController extends Controller
{
    /**
     * CK002 - Endpoint Catatan Kunjungan untuk Pasien
     * Mengambil data catatan kunjungan pasien by order id
     */
    public function getByOrder(Request $request, $orderId)
    {
        $user = Auth::user();
        
        // Find order and verify ownership
        $order = Order::with(['patientData', 'caregiver', 'service'])
            ->where('id', $orderId)
            ->where('user_id', $user->id)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order tidak ditemukan atau Anda tidak memiliki akses'
            ], 404);
        }

        // Get visit notes for this order
        $visitNotes = VisitNote::with(['medications', 'caregiver'])
            ->where('order_id', $orderId)
            ->orderBy('visit_date', 'desc')
            ->get();

        // Format response
        $visitNotesData = $visitNotes->map(function ($note) {
            return [
                'id' => $note->id,
                'visit_date' => $note->visit_date,
                'visit_time' => $note->visit_time,
                'vital_signs' => $note->vital_signs,
                'vital_signs_formatted' => $note->getVitalSignsFormatted(),
                'assessment' => $note->assessment,
                'actions' => $note->actions,
                'conclusion' => $note->conclusion,
                'photo_url' => $note->photo_path ? asset('storage/' . $note->photo_path) : null,
                'medications' => $note->medications,
                'caregiver' => $note->caregiver ? [
                    'id' => $note->caregiver->id,
                    'name' => $note->caregiver->name,
                ] : null,
                'created_at' => $note->created_at,
            ];
        });

        return response()->json([
            'success' => true,
            'message' => 'Catatan kunjungan berhasil diambil',
            'data' => [
                'order' => [
                    'id' => $order->id,
                    'order_number' => $order->order_number,
                    'scheduled_date' => $order->scheduled_date,
                    'scheduled_time' => $order->scheduled_time,
                    'status' => $order->status,
                    'service' => $order->service ? $order->service->name : null,
                ],
                'patient' => $order->patientData ? [
                    'nama' => $order->patientData->nama,
                ] : null,
                'caregiver' => $order->caregiver ? [
                    'id' => $order->caregiver->id,
                    'name' => $order->caregiver->name,
                ] : null,
                'visit_notes' => $visitNotesData,
            ]
        ], 200);
    }

    // ============================================
    // CK003 - Endpoint Catatan Kunjungan untuk Caregiver
    // ============================================

    /**
     * GET - Mengambil data catatan kunjungan caregiver
     */
    public function caregiverIndex(Request $request)
    {
        $caregiver = Auth::user();
        
        $query = VisitNote::with(['order.patientData', 'order.service', 'medications'])
            ->where('caregiver_id', $caregiver->id);

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('visit_date', [$request->start_date, $request->end_date]);
        }

        // Filter by order ID
        if ($request->has('order_id')) {
            $query->where('order_id', $request->order_id);
        }

        $visitNotes = $query->orderBy('visit_date', 'desc')->paginate(20);

        return response()->json([
            'success' => true,
            'message' => 'Daftar catatan kunjungan',
            'data' => $visitNotes
        ], 200);
    }

    /**
     * GET - Detail catatan kunjungan
     */
    public function caregiverShow($id)
    {
        $caregiver = Auth::user();
        
        $visitNote = VisitNote::with(['order.patientData', 'order.service', 'medications'])
            ->where('id', $id)
            ->where('caregiver_id', $caregiver->id)
            ->first();

        if (!$visitNote) {
            return response()->json([
                'success' => false,
                'message' => 'Catatan kunjungan tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail catatan kunjungan',
            'data' => [
                'id' => $visitNote->id,
                'order_id' => $visitNote->order_id,
                'order_number' => $visitNote->order->order_number ?? null,
                'patient' => $visitNote->order->patientData ? [
                    'nama' => $visitNote->order->patientData->nama,
                ] : null,
                'service' => $visitNote->order->service ? $visitNote->order->service->name : null,
                'visit_date' => $visitNote->visit_date,
                'visit_time' => $visitNote->visit_time,
                'vital_signs' => $visitNote->vital_signs,
                'vital_signs_formatted' => $visitNote->getVitalSignsFormatted(),
                'assessment' => $visitNote->assessment,
                'actions' => $visitNote->actions,
                'conclusion' => $visitNote->conclusion,
                'photo_url' => $visitNote->photo_path ? asset('storage/' . $visitNote->photo_path) : null,
                'medications' => $visitNote->medications,
                'can_edit' => $visitNote->canEdit(),
                'created_at' => $visitNote->created_at,
                'updated_at' => $visitNote->updated_at,
            ]
        ], 200);
    }

    /**
     * POST - Menambah data catatan kunjungan
     * Catatan dapat ditambahkan maksimal 24 jam setelah order dibuat
     */
    public function caregiverStore(Request $request)
    {
        $caregiver = Auth::user();
        
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'visit_date' => 'required|date',
            'visit_time' => 'nullable',
            'vital_signs' => 'nullable|array',
            'vital_signs.blood_pressure_systolic' => 'nullable|numeric|min:0|max:300',
            'vital_signs.blood_pressure_diastolic' => 'nullable|numeric|min:0|max:200',
            'vital_signs.temperature' => 'nullable|numeric|min:30|max:45',
            'vital_signs.heart_rate' => 'nullable|numeric|min:0|max:250',
            'vital_signs.respiratory_rate' => 'nullable|numeric|min:0|max:60',
            'vital_signs.sp_o2' => 'nullable|numeric|min:0|max:100',
            'vital_signs.pain_scale' => 'nullable|integer|min:1|max:10',
            'assessment' => 'nullable|array',
            'assessment.keluhan_utama' => 'nullable|string|max:1000',
            'assessment.kesadaran' => 'nullable|string|in:Compos Mentis,Apatis,Somnolen,Stupor,Koma',
            'assessment.kondisi_fisik_umum' => 'nullable|string|max:1000',
            'actions' => 'nullable|array',
            'actions.routine_actions' => 'nullable|array',
            'actions.routine_actions.*' => 'nullable|string|max:255',
            'actions.detail_tindakan' => 'nullable|string|max:2000',
            'conclusion' => 'nullable|string|max:2000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'medications' => 'nullable|array',
            'medications.*.nama_obat' => 'nullable|string|max:255',
            'medications.*.dosis' => 'nullable|string|max:100',
            'medications.*.cara_pemberian' => 'nullable|string|max:100',
        ]);

        // Verify caregiver is assigned to this order
        $order = Order::find($validated['order_id']);
        
        if ($order->caregiver_id !== $caregiver->id) {
            return response()->json([
                'success' => false,
                'message' => 'Anda tidak memiliki akses untuk menambahkan catatan pada order ini'
            ], 403);
        }

        // Check 24-hour limit
        $orderCreatedAt = $order->created_at;
        $now = now();
        $hoursDiff = $orderCreatedAt->diffInHours($now);
        
        if ($hoursDiff > 24) {
            return response()->json([
                'success' => false,
                'message' => 'Catatan kunjungan hanya dapat ditambahkan maksimal 24 jam setelah order dibuat. Waktu yang tersisa: ' . (24 - $hoursDiff) . ' jam yang lalu.',
                'hours_ago' => $hoursDiff
            ], 422);
        }

        // Handle photo upload
        $photoPath = null;
        $photoOriginalName = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('visit_notes', 'public');
            $photoOriginalName = $request->file('photo')->getClientOriginalName();
        }

        // Create visit note
        $visitNote = VisitNote::create([
            'order_id' => $validated['order_id'],
            'caregiver_id' => $caregiver->id,
            'visit_date' => $validated['visit_date'],
            'visit_time' => $validated['visit_time'] ?? now()->format('H:i:s'),
            'vital_signs' => $validated['vital_signs'] ?? null,
            'assessment' => $validated['assessment'] ?? null,
            'actions' => $validated['actions'] ?? null,
            'conclusion' => $validated['conclusion'] ?? null,
            'photo_path' => $photoPath,
            'photo_original_name' => $photoOriginalName,
        ]);

        // Create medications if provided
        if (!empty($validated['medications'])) {
            foreach ($validated['medications'] as $medication) {
                VisitNoteMedication::create([
                    'visit_note_id' => $visitNote->id,
                    'nama_obat' => $medication['nama_obat'] ?? null,
                    'dosis' => $medication['dosis'] ?? null,
                    'cara_pemberian' => $medication['cara_pemberian'] ?? null,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Catatan kunjungan berhasil ditambahkan',
            'data' => $visitNote->load('medications')
        ], 201);
    }

    /**
     * PUT - Mengubah data catatan kunjungan (jika belum 24 jam)
     */
    public function caregiverUpdate(Request $request, $id)
    {
        $caregiver = Auth::user();
        
        $visitNote = VisitNote::where('id', $id)
            ->where('caregiver_id', $caregiver->id)
            ->first();

        if (!$visitNote) {
            return response()->json([
                'success' => false,
                'message' => 'Catatan kunjungan tidak ditemukan'
            ], 404);
        }

        // Check 24-hour limit
        if (!$visitNote->canEdit()) {
            return response()->json([
                'success' => false,
                'message' => 'Catatan kunjungan tidak dapat diubah setelah 24 jam'
            ], 422);
        }

        $validated = $request->validate([
            'visit_date' => 'sometimes|date',
            'visit_time' => 'nullable',
            'vital_signs' => 'nullable|array',
            'vital_signs.blood_pressure_systolic' => 'nullable|numeric|min:0|max:300',
            'vital_signs.blood_pressure_diastolic' => 'nullable|numeric|min:0|max:200',
            'vital_signs.temperature' => 'nullable|numeric|min:30|max:45',
            'vital_signs.heart_rate' => 'nullable|numeric|min:0|max:250',
            'vital_signs.respiratory_rate' => 'nullable|numeric|min:0|max:60',
            'vital_signs.sp_o2' => 'nullable|numeric|min:0|max:100',
            'vital_signs.pain_scale' => 'nullable|integer|min:1|max:10',
            'assessment' => 'nullable|array',
            'assessment.keluhan_utama' => 'nullable|string|max:1000',
            'assessment.kesadaran' => 'nullable|string|in:Compos Mentis,Apatis,Somnolen,Stupor,Koma',
            'assessment.kondisi_fisik_umum' => 'nullable|string|max:1000',
            'actions' => 'nullable|array',
            'actions.routine_actions' => 'nullable|array',
            'actions.routine_actions.*' => 'nullable|string|max:255',
            'actions.detail_tindakan' => 'nullable|string|max:2000',
            'conclusion' => 'nullable|string|max:2000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'medications' => 'nullable|array',
            'medications.*.nama_obat' => 'nullable|string|max:255',
            'medications.*.dosis' => 'nullable|string|max:100',
            'medications.*.cara_pemberian' => 'nullable|string|max:100',
        ]);

        // Handle photo upload (replace old one)
        if ($request->hasFile('photo')) {
            // Delete old photo
            if ($visitNote->photo_path) {
                Storage::disk('public')->delete($visitNote->photo_path);
            }
            
            $validated['photo_path'] = $request->file('photo')->store('visit_notes', 'public');
            $validated['photo_original_name'] = $request->file('photo')->getClientOriginalName();
        }

        // Update visit note
        $visitNote->update($validated);

        // Update medications if provided
        if ($request->has('medications')) {
            // Delete old medications
            $visitNote->medications()->delete();
            
            // Create new medications
            foreach ($validated['medications'] as $medication) {
                VisitNoteMedication::create([
                    'visit_note_id' => $visitNote->id,
                    'nama_obat' => $medication['nama_obat'] ?? null,
                    'dosis' => $medication['dosis'] ?? null,
                    'cara_pemberian' => $medication['cara_pemberian'] ?? null,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Catatan kunjungan berhasil diperbarui',
            'data' => $visitNote->load('medications')
        ], 200);
    }

    // ============================================
    // CK004 - Endpoint Admin untuk Manajemen Catatan Kunjungan
    // ============================================

    /**
     * Check if user is admin
     */
    private function isAdmin()
    {
        $user = Auth::user();
        return $user && ($user->role === 'admin' || $user->role === 'super_admin');
    }

    /**
     * GET - Semua catatan kunjungan (admin)
     */
    public function adminIndex(Request $request)
    {
        if (!$this->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Hanya admin yang dapat mengakses fitur ini.'
            ], 403);
        }
        $query = VisitNote::with(['order.patientData', 'order.service', 'caregiver', 'medications']);

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('visit_date', [$request->start_date, $request->end_date]);
        }

        // Filter by caregiver
        if ($request->has('caregiver_id')) {
            $query->where('caregiver_id', $request->caregiver_id);
        }

        // Filter by order
        if ($request->has('order_id')) {
            $query->where('order_id', $request->order_id);
        }

        // Filter by patient name (search)
        if ($request->has('search')) {
            $search = $request->search;
            $query->whereHas('order.patientData', function ($q) use ($search) {
                $q->where('nama', 'like', "%$search%");
            });
        }

        $visitNotes = $query->orderBy('visit_date', 'desc')->paginate(20);

        return response()->json([
            'success' => true,
            'message' => 'Daftar catatan kunjungan',
            'data' => $visitNotes
        ], 200);
    }

    /**
     * GET - Detail catatan kunjungan (admin)
     */
    public function adminShow($id)
    {
        if (!$this->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Hanya admin yang dapat mengakses fitur ini.'
            ], 403);
        }

        $visitNote = VisitNote::with(['order.patientData', 'order.service', 'order.user', 'caregiver', 'medications'])
            ->find($id);

        if (!$visitNote) {
            return response()->json([
                'success' => false,
                'message' => 'Catatan kunjungan tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Detail catatan kunjungan',
            'data' => [
                'id' => $visitNote->id,
                'order_id' => $visitNote->order_id,
                'order_number' => $visitNote->order->order_number ?? null,
                'order_status' => $visitNote->order->status ?? null,
                'patient' => $visitNote->order->patientData ? [
                    'nama' => $visitNote->order->patientData->nama,
                ] : null,
                'service' => $visitNote->order->service ? $visitNote->order->service->name : null,
                'patient_user' => $visitNote->order->user ? [
                    'id' => $visitNote->order->user->id,
                    'name' => $visitNote->order->user->name,
                ] : null,
                'caregiver' => $visitNote->caregiver ? [
                    'id' => $visitNote->caregiver->id,
                    'name' => $visitNote->caregiver->name,
                ] : null,
                'visit_date' => $visitNote->visit_date,
                'visit_time' => $visitNote->visit_time,
                'vital_signs' => $visitNote->vital_signs,
                'vital_signs_formatted' => $visitNote->getVitalSignsFormatted(),
                'assessment' => $visitNote->assessment,
                'actions' => $visitNote->actions,
                'conclusion' => $visitNote->conclusion,
                'photo_url' => $visitNote->photo_path ? asset('storage/' . $visitNote->photo_path) : null,
                'medications' => $visitNote->medications,
                'can_edit' => $visitNote->canEdit(),
                'created_at' => $visitNote->created_at,
                'updated_at' => $visitNote->updated_at,
            ]
        ], 200);
    }

    /**
     * POST - Tambah catatan kunjungan (admin)
     */
    public function adminStore(Request $request)
    {
        if (!$this->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Hanya admin yang dapat mengakses fitur ini.'
            ], 403);
        }

        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'caregiver_id' => 'required|exists:users,id',
            'visit_date' => 'required|date',
            'visit_time' => 'nullable',
            'vital_signs' => 'nullable|array',
            'vital_signs.blood_pressure_systolic' => 'nullable|numeric|min:0|max:300',
            'vital_signs.blood_pressure_diastolic' => 'nullable|numeric|min:0|max:200',
            'vital_signs.temperature' => 'nullable|numeric|min:30|max:45',
            'vital_signs.heart_rate' => 'nullable|numeric|min:0|max:250',
            'vital_signs.respiratory_rate' => 'nullable|numeric|min:0|max:60',
            'vital_signs.sp_o2' => 'nullable|numeric|min:0|max:100',
            'vital_signs.pain_scale' => 'nullable|integer|min:1|max:10',
            'assessment' => 'nullable|array',
            'assessment.keluhan_utama' => 'nullable|string|max:1000',
            'assessment.kesadaran' => 'nullable|string|in:Compos Mentis,Apatis,Somnolen,Stupor,Koma',
            'assessment.kondisi_fisik_umum' => 'nullable|string|max:1000',
            'actions' => 'nullable|array',
            'actions.routine_actions' => 'nullable|array',
            'actions.detail_tindakan' => 'nullable|string|max:2000',
            'conclusion' => 'nullable|string|max:2000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'medications' => 'nullable|array',
            'medications.*.nama_obat' => 'nullable|string|max:255',
            'medications.*.dosis' => 'nullable|string|max:100',
            'medications.*.cara_pemberian' => 'nullable|string|max:100',
        ]);

        // Handle photo upload
        $photoPath = null;
        $photoOriginalName = null;
        if ($request->hasFile('photo')) {
            $photoPath = $request->file('photo')->store('visit_notes', 'public');
            $photoOriginalName = $request->file('photo')->getClientOriginalName();
        }

        // Create visit note
        $visitNote = VisitNote::create([
            'order_id' => $validated['order_id'],
            'caregiver_id' => $validated['caregiver_id'],
            'visit_date' => $validated['visit_date'],
            'visit_time' => $validated['visit_time'] ?? now()->format('H:i:s'),
            'vital_signs' => $validated['vital_signs'] ?? null,
            'assessment' => $validated['assessment'] ?? null,
            'actions' => $validated['actions'] ?? null,
            'conclusion' => $validated['conclusion'] ?? null,
            'photo_path' => $photoPath,
            'photo_original_name' => $photoOriginalName,
        ]);

        // Create medications if provided
        if (!empty($validated['medications'])) {
            foreach ($validated['medications'] as $medication) {
                VisitNoteMedication::create([
                    'visit_note_id' => $visitNote->id,
                    'nama_obat' => $medication['nama_obat'] ?? null,
                    'dosis' => $medication['dosis'] ?? null,
                    'cara_pemberian' => $medication['cara_pemberian'] ?? null,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Catatan kunjungan berhasil ditambahkan',
            'data' => $visitNote->load('medications')
        ], 201);
    }

    /**
     * PUT - Ubah catatan kunjungan (admin)
     */
    public function adminUpdate(Request $request, $id)
    {
        if (!$this->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Hanya admin yang dapat mengakses fitur ini.'
            ], 403);
        }

        $visitNote = VisitNote::find($id);

        if (!$visitNote) {
            return response()->json([
                'success' => false,
                'message' => 'Catatan kunjungan tidak ditemukan'
            ], 404);
        }

        $validated = $request->validate([
            'caregiver_id' => 'sometimes|exists:users,id',
            'visit_date' => 'sometimes|date',
            'visit_time' => 'nullable',
            'vital_signs' => 'nullable|array',
            'vital_signs.blood_pressure_systolic' => 'nullable|numeric|min:0|max:300',
            'vital_signs.blood_pressure_diastolic' => 'nullable|numeric|min:0|max:200',
            'vital_signs.temperature' => 'nullable|numeric|min:30|max:45',
            'vital_signs.heart_rate' => 'nullable|numeric|min:0|max:250',
            'vital_signs.respiratory_rate' => 'nullable|numeric|min:0|max:60',
            'vital_signs.sp_o2' => 'nullable|numeric|min:0|max:100',
            'vital_signs.pain_scale' => 'nullable|integer|min:1|max:10',
            'assessment' => 'nullable|array',
            'assessment.keluhan_utama' => 'nullable|string|max:1000',
            'assessment.kesadaran' => 'nullable|string|in:Compos Mentis,Apatis,Somnolen,Stupor,Koma',
            'assessment.kondisi_fisik_umum' => 'nullable|string|max:1000',
            'actions' => 'nullable|array',
            'actions.routine_actions' => 'nullable|array',
            'actions.detail_tindakan' => 'nullable|string|max:2000',
            'conclusion' => 'nullable|string|max:2000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
            'medications' => 'nullable|array',
            'medications.*.nama_obat' => 'nullable|string|max:255',
            'medications.*.dosis' => 'nullable|string|max:100',
            'medications.*.cara_pemberian' => 'nullable|string|max:100',
        ]);

        // Handle photo upload (replace old one)
        if ($request->hasFile('photo')) {
            // Delete old photo
            if ($visitNote->photo_path) {
                Storage::disk('public')->delete($visitNote->photo_path);
            }
            
            $validated['photo_path'] = $request->file('photo')->store('visit_notes', 'public');
            $validated['photo_original_name'] = $request->file('photo')->getClientOriginalName();
        }

        // Update visit note
        $visitNote->update($validated);

        // Update medications if provided
        if ($request->has('medications')) {
            // Delete old medications
            $visitNote->medications()->delete();
            
            // Create new medications
            foreach ($validated['medications'] as $medication) {
                VisitNoteMedication::create([
                    'visit_note_id' => $visitNote->id,
                    'nama_obat' => $medication['nama_obat'] ?? null,
                    'dosis' => $medication['dosis'] ?? null,
                    'cara_pemberian' => $medication['cara_pemberian'] ?? null,
                ]);
            }
        }

        return response()->json([
            'success' => true,
            'message' => 'Catatan kunjungan berhasil diperbarui',
            'data' => $visitNote->load('medications')
        ], 200);
    }

    /**
     * DELETE - Hapus catatan kunjungan (admin)
     */
    public function adminDestroy($id)
    {
        if (!$this->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Hanya admin yang dapat mengakses fitur ini.'
            ], 403);
        }

        $visitNote = VisitNote::find($id);

        if (!$visitNote) {
            return response()->json([
                'success' => false,
                'message' => 'Catatan kunjungan tidak ditemukan'
            ], 404);
        }

        // Delete photo if exists
        if ($visitNote->photo_path) {
            Storage::disk('public')->delete($visitNote->photo_path);
        }

        // Delete medications (cascade should handle this, but explicitly delete for safety)
        $visitNote->medications()->delete();

        // Delete visit note
        $visitNote->delete();

        return response()->json([
            'success' => true,
            'message' => 'Catatan kunjungan berhasil dihapus'
        ], 200);
    }
}
