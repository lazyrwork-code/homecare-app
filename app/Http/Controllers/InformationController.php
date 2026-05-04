<?php

namespace App\Http\Controllers;

use App\Models\Service;
use App\Models\Article;
use App\Models\PrivacyPolicy;
use App\Models\Faq;
use App\Models\PaymentMethod;
use App\Models\TermsCondition;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * @OA\Tag(
 *     name="Information",
 *     description="Public endpoints for retrieving app information"
 * )
 */
class InformationController extends Controller
{
    public function services(Request $request): JsonResponse
    {
        $services = Service::where('is_active', true)
            ->orderBy('order')
            ->get(['id', 'name', 'thumbnail', 'type', 'order']);

        return response()->json([
            'success' => true,
            'data'    => $services,
        ]);
    }

    public function serviceDetail(Request $request, $id): JsonResponse
    {
        $service = Service::where('is_active', true)
            ->when($request->type !== 'Layanan Paket', function ($q) {
                // Layanan Langsung — tidak perlu load packages
            })
            ->find($id);

        if (!$service) {
            return response()->json(['success' => false, 'message' => 'Layanan tidak ditemukan.'], 404);
        }

        $data = $service->only([
            'id', 'name', 'type', 'thumbnail',
            'description', 'special_requirements',
            'caregivers',
        ]);

        if ($service->type === 'Layanan Langsung') {
            $data['duration']      = $service->duration;
            $data['duration_unit'] = $service->duration_unit;
            $data['price']         = $service->price;
            $data['price_unit']    = $service->price_unit;
        }

        if ($service->type === 'Layanan Paket') {
            $data['packages'] = $service->packages()
                ->where('is_active', true)
                ->get(['id', 'name', 'description', 'duration', 'duration_unit', 'price', 'price_unit'])
                ->values();
        }

        return response()->json([
            'success' => true,
            'data'    => $data,
        ]);
    }

    public function articles(Request $request): JsonResponse
    {
        $limit = $request->input('limit', 10);
        
        $articles = Article::published()
            ->when($request->category, function ($query) use ($request) {
                return $query->where('category', $request->category);
            })
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get();

        return response()->json([
            'success' => true,
            'data' => $articles
        ]);
    }

    public function privacyPolicy(): JsonResponse
    {
        $privacy = PrivacyPolicy::active()
            ->orderBy('effective_date', 'desc')
            ->first();

        if (!$privacy) {
            return response()->json([
                'success' => true,
                'data' => null,
                'message' => 'Tidak ada kebijakan privasi yang aktif'
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $privacy
        ]);
    }

    public function faqs(Request $request): JsonResponse
    {
        $faqs = Faq::active()
            ->when($request->category, function ($query) use ($request) {
                return $query->where('category', $request->category);
            })
            ->get();

        return response()->json([
            'success' => true,
            'data' => $faqs
        ]);
    }

    public function paymentMethods(): JsonResponse
    {
        $methods = PaymentMethod::active()->get();

        return response()->json([
            'success' => true,
            'data' => $methods
        ]);
    }

    public function termsConditions(): JsonResponse
    {
        $terms = TermsCondition::active()
            ->orderBy('effective_date', 'desc')
            ->first();

        if (!$terms) {
            // Fallback to cached version from PenggunaAuthController
            return response()->json([
                'success' => true,
                'data' => [
                    'title' => 'Syarat dan Ketentuan Layanan Homecare',
                    'content' => 'Dengan menggunakan aplikasi ini, pasien menyetujui bahwa data yang diberikan adalah benar dan dapat digunakan untuk keperluan layanan homecare, termasuk proses penjadwalan, komunikasi dengan tenaga kesehatan, serta peningkatan kualitas layanan. Penyimpanan dan pemrosesan data mengikuti kebijakan privasi yang berlaku, dan pasien dapat mengajukan permohonan penghapusan data sesuai ketentuan hukum yang berlaku.',
                    'version' => '1.0'
                ]
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => $terms
        ]);
    }
}
