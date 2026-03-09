<?php

namespace App\Services;

use App\Models\ChatConversation;
use App\Models\Order;
use Illuminate\Support\Carbon;

class ChatService
{
    public function ensureConversation(Order $order): ChatConversation
    {
        return ChatConversation::firstOrCreate([
            'order_id' => $order->id,
        ]);
    }

    public function canSendMessage(Order $order): bool
    {
        if ($order->status === Order::STATUS_ON_PROGRESS) {
            return true;
        }

        if ($order->status === Order::STATUS_COMPLETED && $order->completed_at) {
            $deadline = Carbon::parse($order->completed_at)->addDay();
            return now()->lessThanOrEqualTo($deadline);
        }

        return false;
    }

    public function isReadOnly(Order $order): bool
    {
        return !$this->canSendMessage($order);
    }
}

