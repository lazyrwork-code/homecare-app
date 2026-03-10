<?php

namespace App\Http\Controllers;

use App\Models\ChatClearance;
use App\Models\ChatConversation;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminChatWebController extends Controller
{
    public function restore(Request $request, int $conversationId): JsonResponse
    {
        $userId = (int) $request->input('user_id');
        if (!$userId) {
            return response()->json(['message' => 'user_id wajib diisi'], 422);
        }

        $conversation = ChatConversation::find($conversationId);
        if (!$conversation) {
            return response()->json(['message' => 'Percakapan tidak ditemukan'], 404);
        }

        $clearance = ChatClearance::where('conversation_id', $conversationId)
            ->where('user_id', $userId)
            ->first();

        if (!$clearance) {
            return response()->json(['message' => 'Data tidak ditemukan'], 404);
        }

        $clearance->cleared_at = null;
        $clearance->save();

        return response()->json([
            'message' => 'Riwayat percakapan berhasil dipulihkan',
        ]);
    }
}

