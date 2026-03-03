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
    /**
     * @OA\Get(
     *     path="/api/information/layanan",
     *     tags={"Information"},
     *     summary="Ambil daftar layanan homecare",
     *     @OA\Response(response=200, description="Success", @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Service")))
     * )
     */
    public function services(Request $request): JsonResponse
    {
        $services = Service::with('serviceOptions')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        return response()->json([
            'success' => true,
            'data' => $services
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/information/berita",
     *     tags={"Information"},
     *     summary="Ambil daftar berita",
     *     @OA\Parameter(name="category", in="query", @OA\Schema(type="string"), description="Filter by category"),
     *     @OA\Parameter(name="limit", in="query", @OA\Schema(type="integer"), description="Limit number of results"),
     *     @OA\Response(response=200, description="Success", @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Article")))
     * )
     */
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

    /**
     * @OA\Get(
     *     path="/api/information/kebijakan-privasi",
     *     tags={"Information"},
     *     summary="Ambil kebijakan privasi",
     *     @OA\Response(response=200, description="Success", @OA\JsonContent(ref="#/components/schemas/PrivacyPolicy"))
     * )
     */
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

    /**
     * @OA\Get(
     *     path="/api/information/faq",
     *     tags={"Information"},
     *     summary="Ambil daftar FAQ",
     *     @OA\Parameter(name="category", in="query", @OA\Schema(type="string"), description="Filter by category"),
     *     @OA\Response(response=200, description="Success", @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/Faq")))
     * )
     */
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

    /**
     * @OA\Get(
     *     path="/api/information/metode-pembayaran",
     *     tags={"Information"},
     *     summary="Ambil metode pembayaran",
     *     @OA\Response(response=200, description="Success", @OA\JsonContent(type="array", @OA\Items(ref="#/components/schemas/PaymentMethod")))
     * )
     */
    public function paymentMethods(): JsonResponse
    {
        $methods = PaymentMethod::active()->get();

        return response()->json([
            'success' => true,
            'data' => $methods
        ]);
    }

    /**
     * @OA\Get(
     *     path="/api/information/syarat-ketentuan",
     *     tags={"Information"},
     *     summary="Ambil syarat dan ketentuan",
     *     @OA\Response(response=200, description="Success", @OA\JsonContent(ref="#/components/schemas/TermsCondition"))
     * )
     */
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
