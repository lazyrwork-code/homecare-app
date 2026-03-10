<?php

namespace App\Http\Controllers;

use App\Models\ChatClearance;
use App\Models\ChatConversation;
use App\Models\ChatMessage;
use App\Models\Order;
use App\Services\ChatService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ChatController extends Controller
{
    public function getConversationByOrder(Request $request, int $orderId, ChatService $chatService): JsonResponse
    {
        $actor = $this->resolveActor($request);
        if (!$actor) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $order = Order::find($orderId);
        if (!$order || !$this->isParticipant($order, $actor['user_id'], $actor['role'])) {
            return response()->json(['message' => 'Order tidak ditemukan atau akses ditolak'], 404);
        }

        $conversation = ChatConversation::where('order_id', $order->id)->first();
        if (!$conversation && ($order->status === Order::STATUS_ON_PROGRESS || $order->status === Order::STATUS_COMPLETED)) {
            $conversation = $chatService->ensureConversation($order);
        }

        if (!$conversation) {
            return response()->json(['message' => 'Chat belum aktif untuk pesanan ini'], 403);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'conversation' => [
                    'id' => $conversation->id,
                    'order_id' => $order->id,
                    'read_only' => $chatService->isReadOnly($order),
                    'created_at' => $conversation->created_at,
                ],
            ],
        ]);
    }

    public function listMessages(Request $request, ChatConversation $conversation): JsonResponse
    {
        $actor = $this->resolveActor($request);
        if (!$actor) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $order = $conversation->order;
        if (!$order || !$this->isParticipant($order, $actor['user_id'], $actor['role'])) {
            return response()->json(['message' => 'Akses ditolak'], 403);
        }

        $clearance = ChatClearance::where('conversation_id', $conversation->id)
            ->where('user_id', $actor['user_id'])
            ->first();

        $query = ChatMessage::where('conversation_id', $conversation->id)
            ->whereNull('deleted_at');

        if ($clearance && $clearance->cleared_at) {
            $query->where('created_at', '>', $clearance->cleared_at);
        }

        $perPage = (int) $request->query('per_page', 50);
        $messages = $query->orderBy('created_at', 'asc')->paginate($perPage);

        return response()->json([
            'success' => true,
            'data' => $messages,
        ]);
    }

    public function sendMessage(Request $request, ChatConversation $conversation, ChatService $chatService): JsonResponse
    {
        $actor = $this->resolveActor($request);
        if (!$actor) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $order = $conversation->order;
        if (!$order || !$this->isParticipant($order, $actor['user_id'], $actor['role'])) {
            return response()->json(['message' => 'Akses ditolak'], 403);
        }

        if (!$chatService->canSendMessage($order)) {
            return response()->json(['message' => 'Chat dalam mode read-only'], 403);
        }

        $validator = Validator::make($request->all(), [
            'body' => ['required', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $message = ChatMessage::create([
            'conversation_id' => $conversation->id,
            'sender_id' => $actor['user_id'],
            'sender_role' => $actor['role'] === 'caregiver' ? 'caregiver' : 'pengguna',
            'body' => $request->input('body'),
        ]);

        return response()->json([
            'success' => true,
            'message' => 'Pesan terkirim',
            'data' => $message,
        ], 201);
    }

    public function updateMessage(Request $request, ChatMessage $message): JsonResponse
    {
        $actor = $this->resolveActor($request);
        if (!$actor) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        if ($message->sender_id !== $actor['user_id']) {
            return response()->json(['message' => 'Tidak diizinkan mengedit pesan ini'], 403);
        }

        if ($message->deleted_at) {
            return response()->json(['message' => 'Pesan sudah dihapus'], 400);
        }

        $createdDiff = now()->diffInMinutes($message->created_at);
        if ($createdDiff > 180) {
            return response()->json(['message' => 'Batas waktu edit telah lewat'], 403);
        }

        $validator = Validator::make($request->all(), [
            'body' => ['required', 'string', 'max:2000'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Validasi gagal',
                'errors' => $validator->errors(),
            ], 422);
        }

        $message->body = $request->input('body');
        $message->edited_at = now();
        $message->save();

        return response()->json([
            'success' => true,
            'message' => 'Pesan diperbarui',
            'data' => $message,
        ]);
    }

    public function deleteMessage(Request $request, ChatMessage $message): JsonResponse
    {
        $actor = $this->resolveActor($request);
        if (!$actor) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        if ($message->sender_id !== $actor['user_id']) {
            return response()->json(['message' => 'Tidak diizinkan menghapus pesan ini'], 403);
        }

        if ($message->deleted_at) {
            return response()->json(['message' => 'Pesan sudah dihapus'], 400);
        }

        $createdDiff = now()->diffInMinutes($message->created_at);
        if ($createdDiff > 180) {
            return response()->json(['message' => 'Batas waktu hapus telah lewat'], 403);
        }

        $message->deleted_at = now();
        $message->save();

        return response()->json([
            'success' => true,
            'message' => 'Pesan dihapus',
        ]);
    }

    public function clearConversationForSelf(Request $request, ChatConversation $conversation): JsonResponse
    {
        $actor = $this->resolveActor($request);
        if (!$actor) {
            return response()->json(['message' => 'Unauthorized'], 401);
        }

        $order = $conversation->order;
        if (!$order || !$this->isParticipant($order, $actor['user_id'], $actor['role'])) {
            return response()->json(['message' => 'Akses ditolak'], 403);
        }

        $clearance = ChatClearance::updateOrCreate(
            ['conversation_id' => $conversation->id, 'user_id' => $actor['user_id']],
            ['cleared_at' => now()]
        );

        return response()->json([
            'success' => true,
            'message' => 'Riwayat percakapan dibersihkan',
            'data' => $clearance,
        ]);
    }

    protected function resolveActor(Request $request): ?array
    {
        $user = $request->get('_authenticated_user');
        if ($user) {
            return ['user_id' => $user->id, 'role' => $user->role ?? 'pengguna'];
        }

        $caregiver = $request->get('_authenticated_caregiver');
        if ($caregiver) {
            return ['user_id' => $caregiver->user_id, 'role' => 'caregiver'];
        }

        return null;
    }

    protected function isParticipant(Order $order, int $userId, string $role): bool
    {
        if ($role === 'caregiver') {
            return (int) $order->caregiver_id === (int) $userId;
        }

        return (int) $order->user_id === (int) $userId;
    }
}

