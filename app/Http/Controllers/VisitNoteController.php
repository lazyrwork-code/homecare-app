<?php

namespace App\Http\Controllers;

use App\Models\VisitNote;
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
    /**
     * @OA\Get(
     *     path="/api/pengguna/orders/{orderId}/visit-notes",
     *     tags={"User - Visit Notes"},
     *     summary="Daftar catatan kunjungan untuk sebuah order (user)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="orderId", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=404, description="Not Found")
     * )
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
        $visitNotes = VisitNote::with(['caregiver'])
            ->where('order_id', $orderId)
            ->orderBy('visit_date', 'desc')
            ->get();

        // Format response
        $visitNotesData = $visitNotes->map(function ($note) {
            return [
                'id' => $note->id,
                'visit_date' => $note->visit_date,
                'visit_time' => $note->visit_time,
                'complaint' => $note->complaint,
                'examination_result' => $note->examination_result,
                'photo_url' => $note->photo_path ? asset('storage/' . $note->photo_path) : null,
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
    /**
     * @OA\Get(
     *     path="/api/caregiver/visit-notes",
     *     tags={"Caregiver - Visit Notes"},
     *     summary="Daftar catatan kunjungan (caregiver)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="start_date", in="query", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="end_date", in="query", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="order_id", in="query", @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    public function caregiverIndex(Request $request)
    {
        $caregiver = Auth::user();
        
        $query = VisitNote::with(['order.patientData', 'order.service'])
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
    /**
     * @OA\Get(
     *     path="/api/caregiver/visit-notes/{id}",
     *     tags={"Caregiver - Visit Notes"},
     *     summary="Detail catatan kunjungan (caregiver)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function caregiverShow($id)
    {
        $caregiver = Auth::user();
        
        $visitNote = VisitNote::with(['order.patientData', 'order.service'])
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
                'complaint' => $visitNote->complaint,
                'examination_result' => $visitNote->examination_result,
                'photo_url' => $visitNote->photo_path ? asset('storage/' . $visitNote->photo_path) : null,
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
    /**
     * @OA\Post(
     *     path="/api/caregiver/visit-notes",
     *     tags={"Caregiver - Visit Notes"},
     *     summary="Tambah catatan kunjungan (caregiver)",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"order_id","visit_date"},
     *                 @OA\Property(property="order_id", type="integer"),
     *                 @OA\Property(property="visit_date", type="string", format="date"),
     *                 @OA\Property(property="visit_time", type="string"),
     *                 @OA\Property(property="complaint", type="string"),
     *                 @OA\Property(property="examination_result", type="string"),
     *                 @OA\Property(property="photo", type="string", format="binary")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=201, description="Created"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=422, description="Unprocessable Entity")
     * )
     */
    public function caregiverStore(Request $request)
    {
        $caregiver = Auth::user();
        
        $validated = $request->validate([
            'order_id' => 'required|exists:orders,id',
            'visit_date' => 'required|date',
            'visit_time' => 'nullable',
            'complaint' => 'nullable|string|max:5000',
            'examination_result' => 'nullable|string|max:5000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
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
                'message' => 'Catatan kunjungan hanya dapat ditambahkan maksimal 24 jam setelah order dibuat.',
                'hours_ago' => $hoursDiff
            ], 422);
        }

        // Handle photo upload (opsional)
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
            'complaint' => $validated['complaint'] ?? null,
            'examination_result' => $validated['examination_result'] ?? null,
            'photo_path' => $photoPath,
            'photo_original_name' => $photoOriginalName,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Catatan kunjungan berhasil ditambahkan',
            'data' => $visitNote
        ], 201);
    }

    /**
     * PUT - Mengubah data catatan kunjungan (jika belum 24 jam)
     */
    /**
     * @OA\Put(
     *     path="/api/caregiver/visit-notes/{id}",
     *     tags={"Caregiver - Visit Notes"},
     *     summary="Ubah catatan kunjungan (caregiver)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="visit_date", type="string", format="date"),
     *                 @OA\Property(property="visit_time", type="string"),
     *                 @OA\Property(property="complaint", type="string"),
     *                 @OA\Property(property="examination_result", type="string"),
     *                 @OA\Property(property="photo", type="string", format="binary")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Unprocessable Entity")
     * )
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
            'complaint' => 'nullable|string|max:5000',
            'examination_result' => 'nullable|string|max:5000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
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

        return response()->json([
            'success' => true,
            'message' => 'Catatan kunjungan berhasil diperbarui',
            'data' => $visitNote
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
    /**
     * @OA\Get(
     *     path="/api/admin/visit-notes",
     *     tags={"Admin - Visit Notes"},
     *     summary="Daftar catatan kunjungan (admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="start_date", in="query", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="end_date", in="query", @OA\Schema(type="string", format="date")),
     *     @OA\Parameter(name="caregiver_id", in="query", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="order_id", in="query", @OA\Schema(type="integer")),
     *     @OA\Parameter(name="search", in="query", @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=403, description="Forbidden")
     * )
     */
    public function adminIndex(Request $request)
    {
        if (!$this->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Hanya admin yang dapat mengakses fitur ini.'
            ], 403);
        }

        $query = VisitNote::with(['order.patientData', 'order.service', 'order.user', 'caregiver']);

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
    /**
     * @OA\Get(
     *     path="/api/admin/visit-notes/{id}",
     *     tags={"Admin - Visit Notes"},
     *     summary="Detail catatan kunjungan (admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    public function adminShow($id)
    {
        if (!$this->isAdmin()) {
            return response()->json([
                'success' => false,
                'message' => 'Unauthorized. Hanya admin yang dapat mengakses fitur ini.'
            ], 403);
        }

        $visitNote = VisitNote::with(['order.patientData', 'order.service', 'order.user', 'caregiver'])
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
                'complaint' => $visitNote->complaint,
                'examination_result' => $visitNote->examination_result,
                'photo_url' => $visitNote->photo_path ? asset('storage/' . $visitNote->photo_path) : null,
                'can_edit' => $visitNote->canEdit(),
                'created_at' => $visitNote->created_at,
                'updated_at' => $visitNote->updated_at,
            ]
        ], 200);
    }

    /**
     * POST - Tambah catatan kunjungan (admin)
     */
    /**
     * @OA\Post(
     *     path="/api/admin/visit-notes",
     *     tags={"Admin - Visit Notes"},
     *     summary="Tambah catatan kunjungan (admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 required={"order_id","caregiver_id","visit_date"},
     *                 @OA\Property(property="order_id", type="integer"),
     *                 @OA\Property(property="caregiver_id", type="integer"),
     *                 @OA\Property(property="visit_date", type="string", format="date"),
     *                 @OA\Property(property="visit_time", type="string"),
     *                 @OA\Property(property="complaint", type="string"),
     *                 @OA\Property(property="examination_result", type="string"),
     *                 @OA\Property(property="photo", type="string", format="binary")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=201, description="Created"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=422, description="Unprocessable Entity")
     * )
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
            'complaint' => 'nullable|string|max:5000',
            'examination_result' => 'nullable|string|max:5000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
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
            'complaint' => $validated['complaint'] ?? null,
            'examination_result' => $validated['examination_result'] ?? null,
            'photo_path' => $photoPath,
            'photo_original_name' => $photoOriginalName,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Catatan kunjungan berhasil ditambahkan',
            'data' => $visitNote
        ], 201);
    }

    /**
     * PUT - Ubah catatan kunjungan (admin)
     */
    /**
     * @OA\Put(
     *     path="/api/admin/visit-notes/{id}",
     *     tags={"Admin - Visit Notes"},
     *     summary="Ubah catatan kunjungan (admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         @OA\MediaType(
     *             mediaType="multipart/form-data",
     *             @OA\Schema(
     *                 @OA\Property(property="caregiver_id", type="integer"),
     *                 @OA\Property(property="visit_date", type="string", format="date"),
     *                 @OA\Property(property="visit_time", type="string"),
     *                 @OA\Property(property="complaint", type="string"),
     *                 @OA\Property(property="examination_result", type="string"),
     *                 @OA\Property(property="photo", type="string", format="binary")
     *             )
     *         )
     *     ),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found"),
     *     @OA\Response(response=422, description="Unprocessable Entity")
     * )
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
            'complaint' => 'nullable|string|max:5000',
            'examination_result' => 'nullable|string|max:5000',
            'photo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:3072',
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

        return response()->json([
            'success' => true,
            'message' => 'Catatan kunjungan berhasil diperbarui',
            'data' => $visitNote
        ], 200);
    }

    /**
     * DELETE - Hapus catatan kunjungan (admin)
     */
    /**
     * @OA\Delete(
     *     path="/api/admin/visit-notes/{id}",
     *     tags={"Admin - Visit Notes"},
     *     summary="Hapus catatan kunjungan (admin)",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=403, description="Forbidden"),
     *     @OA\Response(response=404, description="Not Found")
     * )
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

        // Delete visit note
        $visitNote->delete();

        return response()->json([
            'success' => true,
            'message' => 'Catatan kunjungan berhasil dihapus'
        ], 200);
    }
}
