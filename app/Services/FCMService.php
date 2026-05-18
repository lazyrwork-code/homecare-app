<?php

namespace App\Services;

use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Firebase\Messaging\AndroidConfig;

class FCMService
{
    protected $messaging;

    public function __construct()
    {
        $this->messaging = app('firebase.messaging');
    }

    // -----------------------------------------------
    // Kirim ke SATU token (single)
    // -----------------------------------------------
    public function sendToToken(string $token, string $title, string $body, array $data = [])
    {
        if (empty($token)) return;

        $message = CloudMessage::withTarget('token', $token)
            ->withNotification(Notification::create($title, $body))
            ->withData($data)
            ->withAndroidConfig(
                AndroidConfig::fromArray([
                    'priority' => 'high',
                ])
            );

        return $this->messaging->send($message);
    }

    // -----------------------------------------------
    // Silent notif ke SATU token (no title/body)
    // -----------------------------------------------
    public function sendSilentToToken(string $token, array $data = [])
    {
        if (empty($token)) return;

        $message = CloudMessage::withTarget('token', $token)
            ->withData($data)
            ->withAndroidConfig(
                AndroidConfig::fromArray([
                    'priority' => 'high',
                ])
            );

        return $this->messaging->send($message);
    }

    // -----------------------------------------------
    // Kirim ke BANYAK token (multicast)
    // -----------------------------------------------
    public function sendToMultipleTokens(array $tokens, string $title, string $body, array $data = [])
    {
        $tokens = array_filter($tokens); // buang yang null/empty
        if (empty($tokens)) return;

        $message = CloudMessage::new()
            ->withNotification(Notification::create($title, $body))
            ->withData($data)
            ->withAndroidConfig(
                AndroidConfig::fromArray([
                    'priority' => 'high',
                ])
            );

        return $this->messaging->sendMulticast($message, $tokens);
    }

    // -----------------------------------------------
    // Silent multicast
    // -----------------------------------------------
    public function sendSilentToMultipleTokens(array $tokens, array $data = [])
    {
        $tokens = array_filter($tokens);
        if (empty($tokens)) return;

        $message = CloudMessage::new()
            ->withData($data)
            ->withAndroidConfig(
                AndroidConfig::fromArray([
                    'priority' => 'high',
                ])
            );

        return $this->messaging->sendMulticast($message, $tokens);
    }

    // -----------------------------------------------
    // Kirim ke TOPIC
    // -----------------------------------------------
    public function sendToTopic(string $topic, string $title, string $body, array $data = [])
    {
        $message = CloudMessage::withTarget('topic', $topic)
            ->withNotification(Notification::create($title, $body))
            ->withData($data)
            ->withAndroidConfig(
                AndroidConfig::fromArray([
                    'priority' => 'high',
                ])
            );

        return $this->messaging->send($message);
    }

    // -----------------------------------------------
    // Silent topic
    // -----------------------------------------------
    public function sendSilentToTopic(string $topic, array $data = [])
    {
        $message = CloudMessage::withTarget('topic', $topic)
            ->withData($data)
            ->withAndroidConfig(
                AndroidConfig::fromArray([
                    'priority' => 'high',
                ])
            );

        return $this->messaging->send($message);
    }
}