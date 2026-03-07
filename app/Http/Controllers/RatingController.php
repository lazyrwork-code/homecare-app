<?php

namespace App\Http\Controllers;

use App\Models\Rating;
use App\Models\Order;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class RatingController extends Controller
{
    /**
     * Store a rating from User to Caregiver.
     * Endpoint: POST /api/pengguna/orders/{orderId}/ratings
     *
     * @param int $orderId
     * @param Request $request
     * @return JsonResponse
     */
    public function storeUserToCaregiver(int $orderId, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Get authenticated user
        $user = $request->user();

        // Find the order
        $order = Order::find($orderId);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found',
                'data' => null,
            ], 404);
        }

        // Check if the order belongs to this user
        if ($order->user_id !== $user->id) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to rate this order',
                'data' => null,
            ], 403);
        }

        // Check if order is completed
        if ($order->status !== Order::STATUS_COMPLETED) {
            return response()->json([
                'success' => false,
                'message' => 'You can only rate completed orders',
                'data' => null,
            ], 400);
        }

        // Check if caregiver exists
        if (!$order->caregiver_id) {
            return response()->json([
                'success' => false,
                'message' => 'No caregiver assigned to this order',
                'data' => null,
            ], 400);
        }

        // Check if rating already exists
        $existingRating = Rating::where('order_id', $orderId)
            ->where('reviewer_id', $user->id)
            ->where('reviewee_id', $order->caregiver_id)
            ->first();

        if ($existingRating) {
            return response()->json([
                'success' => false,
                'message' => 'You have already rated this caregiver for this order',
                'data' => null,
            ], 400);
        }

        // Create rating
        $rating = Rating::create([
            'order_id' => $orderId,
            'reviewer_id' => $user->id,
            'reviewee_id' => $order->caregiver_id,
            'rating' => $request->rating,
            'review' => $request->review,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Rating submitted successfully',
            'data' => [
                'id' => $rating->id,
                'order_id' => $rating->order_id,
                'rating' => $rating->rating,
                'review' => $rating->review,
                'reviewee_name' => $order->caregiver->name,
                'created_at' => $rating->created_at,
            ],
        ], 201);
    }

    /**
     * Store a rating from Caregiver to User.
     * Endpoint: POST /api/caregiver/orders/{orderId}/ratings
     *
     * @param int $orderId
     * @param Request $request
     * @return JsonResponse
     */
    public function storeCaregiverToUser(int $orderId, Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'rating' => 'required|integer|min:1|max:5',
            'review' => 'nullable|string|max:1000',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Get authenticated caregiver
        $caregiver = $request->user();

        // Find the order
        $order = Order::find($orderId);

        if (!$order) {
            return response()->json([
                'success' => false,
                'message' => 'Order not found',
                'data' => null,
            ], 404);
        }

        // Check if the order belongs to this caregiver
        if ($order->caregiver_id !== $caregiver->id) {
            return response()->json([
                'success' => false,
                'message' => 'You are not authorized to rate this order',
                'data' => null,
            ], 403);
        }

        // Check if order is completed
        if ($order->status !== Order::STATUS_COMPLETED) {
            return response()->json([
                'success' => false,
                'message' => 'You can only rate completed orders',
                'data' => null,
            ], 400);
        }

        // Check if rating already exists
        $existingRating = Rating::where('order_id', $orderId)
            ->where('reviewer_id', $caregiver->id)
            ->where('reviewee_id', $order->user_id)
            ->first();

        if ($existingRating) {
            return response()->json([
                'success' => false,
                'message' => 'You have already rated this user for this order',
                'data' => null,
            ], 400);
        }

        // Create rating
        $rating = Rating::create([
            'order_id' => $orderId,
            'reviewer_id' => $caregiver->id,
            'reviewee_id' => $order->user_id,
            'rating' => $request->rating,
            'review' => $request->review,
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Rating submitted successfully',
            'data' => [
                'id' => $rating->id,
                'order_id' => $rating->order_id,
                'rating' => $rating->rating,
                'review' => $rating->review,
                'reviewee_name' => $order->user->name,
                'created_at' => $rating->created_at,
            ],
        ], 201);
    }

    /**
     * Get ratings received by a caregiver (from User perspective).
     * Endpoint: GET /api/caregiver/{caregiverId}/ratings
     *
     * @param int $caregiverId
     * @return JsonResponse
     */
    public function getCaregiverRatings(int $caregiverId): JsonResponse
    {
        $ratings = Rating::where('reviewee_id', $caregiverId)
            ->with(['reviewer', 'order'])
            ->orderBy('created_at', 'desc')
            ->get();

        $averageRating = Rating::getAverageRating($caregiverId);
        $totalRatings = Rating::getTotalRatings($caregiverId);

        return response()->json([
            'success' => true,
            'message' => 'Caregiver ratings retrieved successfully',
            'data' => [
                'average_rating' => round($averageRating, 1),
                'total_ratings' => $totalRatings,
                'ratings' => $ratings->map(function ($rating) {
                    return [
                        'id' => $rating->id,
                        'rating' => $rating->rating,
                        'review' => $rating->review,
                        'reviewer_name' => $rating->reviewer->name,
                        'order_id' => $rating->order_id,
                        'created_at' => $rating->created_at,
                    ];
                }),
            ],
        ]);
    }

    /**
     * Get ratings received by a user (from Caregiver perspective).
     * Endpoint: GET /api/pengguna/{userId}/ratings
     *
     * @param int $userId
     * @return JsonResponse
     */
    public function getUserRatings(int $userId): JsonResponse
    {
        $ratings = Rating::where('reviewee_id', $userId)
            ->with(['reviewer', 'order'])
            ->orderBy('created_at', 'desc')
            ->get();

        $averageRating = Rating::getAverageRating($userId);
        $totalRatings = Rating::getTotalRatings($userId);

        return response()->json([
            'success' => true,
            'message' => 'User ratings retrieved successfully',
            'data' => [
                'average_rating' => round($averageRating, 1),
                'total_ratings' => $totalRatings,
                'ratings' => $ratings->map(function ($rating) {
                    return [
                        'id' => $rating->id,
                        'rating' => $rating->rating,
                        'review' => $rating->review,
                        'reviewer_name' => $rating->reviewer->name,
                        'order_id' => $rating->order_id,
                        'created_at' => $rating->created_at,
                    ];
                }),
            ],
        ]);
    }
}
