<?php

namespace App\Http\Controllers;

use App\Models\CustomerService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CustomerServiceController extends Controller
{
    /**
     * @OA\Get(
     *     path="/api/customer-service",
     *     tags={"Customer Service"},
     *     summary="Daftar customer service aktif",
     *     @OA\Parameter(name="custom_message", in="query", @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="OK")
     * )
     */
    /**
     * Get all active customer services.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        $customerServices = CustomerService::active()->get();

        $data = $customerServices->map(function ($cs) use ($request) {
            return $this->formatCustomerService($cs, $request->get('custom_message'));
        });

        return response()->json([
            'success' => true,
            'message' => 'Customer service list retrieved successfully',
            'data' => $data,
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/customer-service/active",
     *     tags={"Customer Service"},
     *     summary="Ambil satu customer service aktif",
     *     @OA\Parameter(name="custom_message", in="query", @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    /**
     * Get active customer service (single CS for direct contact).
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function active(Request $request): JsonResponse
    {
        $customerService = CustomerService::active()->first();

        if (!$customerService) {
            return response()->json([
                'success' => false,
                'message' => 'No customer service available',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Customer service retrieved successfully',
            'data' => $this->formatCustomerService($customerService, $request->get('custom_message')),
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/customer-service/{id}",
     *     tags={"Customer Service"},
     *     summary="Detail customer service berdasarkan ID",
     *     @OA\Parameter(name="id", in="path", required=true, @OA\Schema(type="integer")),
     *     @OA\Parameter(name="custom_message", in="query", @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    /**
     * Get CS by ID.
     *
     * @param int $id
     * @param Request $request
     * @return JsonResponse
     */
    public function show(int $id, Request $request): JsonResponse
    {
        $customerService = CustomerService::find($id);

        if (!$customerService) {
            return response()->json([
                'success' => false,
                'message' => 'Customer service not found',
                'data' => null,
            ], 404);
        }

        return response()->json([
            'success' => true,
            'message' => 'Customer service retrieved successfully',
            'data' => $this->formatCustomerService($customerService, $request->get('custom_message')),
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/customer-service/whatsapp",
     *     tags={"Customer Service"},
     *     summary="Generate URL redirect WhatsApp",
     *     @OA\Parameter(name="message", in="query", @OA\Schema(type="string")),
     *     @OA\Response(response=200, description="OK"),
     *     @OA\Response(response=404, description="Not Found")
     * )
     */
    /**
     * Generate WhatsApp redirect URL.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function whatsappRedirect(Request $request): JsonResponse
    {
        $customerService = CustomerService::active()->first();

        if (!$customerService) {
            return response()->json([
                'success' => false,
                'message' => 'No customer service available',
                'data' => null,
            ], 404);
        }

        $customMessage = $request->get('message');

        return response()->json([
            'success' => true,
            'message' => 'WhatsApp redirect URL generated successfully',
            'data' => [
                'redirect_url' => $customerService->getWhatsAppRedirectUrl($customMessage),
                'whatsapp_number' => $customerService->formatted_whatsapp,
                'cs_name' => $customerService->name,
            ],
        ]);
    }

    /**
     * Format customer service data for response.
     *
     * @param CustomerService $cs
     * @param string|null $customMessage
     * @return array
     */
    private function formatCustomerService(CustomerService $cs, ?string $customMessage = null): array
    {
        return [
            'id' => $cs->id,
            'name' => $cs->name,
            'whatsapp_number' => $cs->whatsapp_number,
            'formatted_whatsapp' => $cs->formatted_whatsapp,
            'email' => $cs->email,
            'is_active' => $cs->is_active,
            'whatsapp_redirect_url' => $cs->getWhatsAppRedirectUrl($customMessage),
        ];
    }
}
