<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Service;
use App\Models\ServiceOption;
use App\Models\PatientData;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;

/**
 * @OA\Tag(
 *     name="Order - Pengguna",
 *     description="Order endpoints for patients"
 * )
 */
class OrderController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/pengguna/orders",
     *     tags={"Order - Pengguna"},
     *     summary="Lihat riwayat pesanan",
     *     @OA\Parameter(name="status", in="query", @OA\Schema(type="string"), description="Filter by status"),
     *     @OA\Parameter(name="page", in="query", @OA\Schema(type="integer"), description="Page number"),
     *     @OA\Parameter(name="per_page", in="query", @OA\Schema(type="integer"), description="Items per page"),
     *     security={{"bearerAuth":{}}},
     *     @OA\Response(response=200, description="Success")
     * )
     */
    public function index(Request $request): JsonResponse
    {
        $perPage = $request->input('per_page', 10);
        
        $orders = Order::with(['service', 'serviceOption', 'caregiver'])
            ->where('user_id', $request->user()->id)
            ->when($request->status, function ($query) use ($request) {
                return $query->where('status', $request->status);
            })
            ->orderBy('created_at', 'desc')
            ->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $orders
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/pengguna/orders",
     *     tags={"Order - Pengguna"},
     *     summary="Tambah pesanan baru",
     *     security={{"bearerAuth":{}}},
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"service_id", "scheduled_date", "scheduled_time", "address_id", "patient_data_id"},
     *             @OA\Property(property="service_id", type="integer"),
     *             @OA\Property(property="service_option_id", type="integer"),
     *             @OA\Property(property="caregiver_id", type="integer", nullable=true),
     *             @OA\Property(property="scheduled_date", type="string", format="date"),
     *             @OA\Property(property="scheduled_time", type="string", format="time"),
     *             @OA\Property(property="address_id", type="integer"),
     *             @OA\Property(property="patient_data_id", type="integer"),
     *             @OA\Property(property="notes", type="string", nullable=true),
     *             @OA\Property(property="payment_method", type="string", nullable=true)
     *         )
     *     ),
     *     @OA\Response(response=201, description="Created")
     * )
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'service_id' => 'required|exists:services,id',
            'service_option_id' => 'nullable|exists:service_options,id',
            'caregiver_id' => 'nullable|exists:users,id',
            'scheduled_date' => 'required|date|after_or_equal:today',
            'scheduled_time' => 'required',
            'address_id' => 'required|exists:addresses,id',
            'patient_data_id' => 'required|exists:patient_data,id',
            'notes' => 'nullable|string|max:1000',
            'payment_method' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        // Verify that the address belongs to the user
        $address = Address::find($request->address_id);
        if (!$address || $address->addressable_id != $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Alamat tidak valid'
            ], 422);
        }

        // Verify that the patient data belongs to the user
        $patientData = PatientData::find($request->patient_data_id);
        if (!$patientData || $patientData->user_id != $request->user()->id) {
            return response()->json([
                'success' => false,
                'message' => 'Data pasien tidak valid'
            ], 422);
        }

        // Calculate total price
        $totalPrice = 0;
        $service = Service::find($request->service_id);
        if ($service) {
            $totalPrice = (float) $service->price ?? 0;
            
            if ($request->service_option_id) {
                $option = ServiceOption::find($request->service_option_id);
                if ($option) {
                    $totalPrice += (float) $option->base_price ?? 0;
                }
            }
        }

        try {
            $order = DB::transaction(function () use ($request, $totalPrice) {
                return Order::create([
                    'user_id' => $request->user()->id,
                    'caregiver_id' => $request->caregiver_id,
                    'service_id' => $request->service_id,
                    'service_option_id' => $request->service_option_id,
                    'patient_data_id' => $request->patient_data_id,
                    'address_id' => $request->address_id,
                    'order_number' => Order::generateOrderNumber(),
                    'status' => Order::STATUS_PENDING,
                    'scheduled_date' => $request->scheduled_date,
                    'scheduled_time' => $request->scheduled_time,
                    'notes' => $request->notes,
                    'total_price' => $totalPrice,
                    'payment_method' => $request->payment_method,
                    'payment_status' => Order::PAYMENT_PENDING,
                ]);
            });

            return response()->json([
                'success' => true,
                'message' => 'Pesanan berhasil dibuat',
                'data' => $order->load(['service', 'serviceOption', 'caregiver', 'patientData', 'address'])
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat pesanan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * @OA\Get(
     *     path="/api/pengguna/orders/{id}",
     *     tags={"Order - Pengguna"},
     *     summary="Lihat detail pesanan",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Success")
     * )
     */
    public function show(Request $request, int $id): JsonResponse
    {
        $order = Order::with(['service', 'serviceOption', 'caregiver', 'patientData', 'address'])
            ->where('user_id', $request->user()->id)
            ->where('id', $id)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $order
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/pengguna/orders/{id}/status",
     *     tags={"Order - Pengguna"},
     *     summary="Lihat status pesanan",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Response(response=200, description="Success")
     * )
     */
    public function status(Request $request, int $id): JsonResponse
    {
        $order = Order::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $order->id,
                'order_number' => $order->order_number,
                'status' => $order->status,
                'status_label' => $this->getStatusLabel($order->status),
                'payment_status' => $order->payment_status,
                'payment_status_label' => $this->getPaymentStatusLabel($order->payment_status),
                'scheduled_date' => $order->scheduled_date,
                'scheduled_time' => $order->scheduled_time,
                'created_at' => $order->created_at,
            ]
        ]);
    }

    /**
     * @OA\Put(
     *     path="/api/pengguna/orders/{id}",
     *     tags={"Order - Pengguna"},
     *     summary="Ubah pesanan",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         @OA\JsonContent(
     *             @OA\Property(property="scheduled_date", type="string", format="date"),
     *             @OA\Property(property="scheduled_time", type="string", format="time"),
     *             @OA\Property(property="address_id", type="integer"),
     *             @OA\Property(property="patient_data_id", type="integer"),
     *             @OA\Property(property="notes", type="string", nullable=true),
     *             @OA\Property(property="payment_method", type="string", nullable=true)
     *         )
     *     ),
     *     @OA\Response(response=200, description="Success")
     * )
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $order = Order::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan'
            ], 404);
        }

        // Only allow updating pending orders
        if ($order->status !== Order::STATUS_PENDING) {
            return response()->json([
                'success' => false,
                'message' => 'Hanya pesanan dengan status pending yang dapat diubah'
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'scheduled_date' => 'sometimes|date|after_or_equal:today',
            'scheduled_time' => 'sometimes',
            'address_id' => 'sometimes|exists:addresses,id',
            'patient_data_id' => 'sometimes|exists:patient_data,id',
            'notes' => 'nullable|string|max:1000',
            'payment_method' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $order->update($request->only([
            'scheduled_date', 'scheduled_time', 'address_id', 
            'patient_data_id', 'notes', 'payment_method'
        ]));

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil diubah',
            'data' => $order->fresh(['service', 'serviceOption', 'caregiver', 'patientData', 'address'])
        ]);
    }

    /**
     * @OA\Post(
     *     path="/api/pengguna/orders/{id}/cancel",
     *     tags={"Order - Pengguna"},
     *     summary="Batalkan pesanan",
     *     security={{"bearerAuth":{}}},
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\RequestBody(
     *         required=true,
     *         @OA\JsonContent(
     *             required={"reason"},
     *             @OA\Property(property="reason", type="string")
     *         )
     *     ),
     *     @OA\Response(response=200, description="Success")
     * )
     */
    public function cancel(Request $request, int $id): JsonResponse
    {
        $order = Order::where('user_id', $request->user()->id)
            ->where('id', $id)
            ->first();

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak ditemukan'
            ], 404);
        }

        // Only allow cancelling pending or confirmed orders
        if (!in_array($order->status, [Order::STATUS_PENDING, Order::STATUS_CONFIRMED])) {
            return response()->json([
                'success' => false,
                'message' => 'Pesanan tidak dapat dibatalkan'
            ], 422);
        }

        $validator = Validator::make($request->all(), [
            'reason' => 'required|string|max:500',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $order->update([
            'status' => Order::STATUS_CANCELLED,
            'cancellation_reason' => $request->reason,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dibatalkan',
            'data' => $order->fresh()
        ]);
    }

    private function getStatusLabel(string $status): string
    {
        $labels = [
            Order::STATUS_PENDING => 'Menunggu',
            Order::STATUS_CONFIRMED => 'Dikonfirmasi',
            Order::STATUS_ON_PROGRESS => 'Sedang Berlangsung',
            Order::STATUS_COMPLETED => 'Selesai',
            Order::STATUS_CANCELLED => 'Dibatalkan',
        ];
        return $labels[$status] ?? $status;
    }

    private function getPaymentStatusLabel(string $status): string
    {
        $labels = [
            Order::PAYMENT_PENDING => 'Menunggu Pembayaran',
            Order::PAYMENT_PAID => 'Lunas',
            Order::PAYMENT_FAILED => 'Gagal',
            Order::PAYMENT_REFUNDED => 'Dikembalikan',
        ];
        return $labels[$status] ?? $status;
    }
}
