<?php

namespace App\Exceptions;

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Exceptions\Handler as ExceptionHandler;
use Throwable;

class Handler extends ExceptionHandler
{
    protected $dontReport = [];

    protected $dontFlash = [
        'current_password',
        'password',
        'password_confirmation',
    ];

    public function register(): void
    {
        //
    }

    public function render($request, Throwable $exception)
    {
        if ($exception instanceof ModelNotFoundException) {
            $model = $exception->getModel();

            \Log::error('ModelNotFoundException: ' . $model . ' | ' . $exception->getMessage(), [
                'trace' => $exception->getTraceAsString()
            ]);

            $messages = [
                \App\Models\PatientData::class => 'Data pasien tidak ditemukan.',
                \App\Models\Address::class     => 'Alamat tidak ditemukan.',
            ];

            $message = $messages[$model] ?? 'Data tidak ditemukan.';

            return response()->json([
                'success' => false,
                'message' => $message,
                'debug_model' => $model,
                'debug_trace' => $exception->getTrace()[0], // ← tambah ini
            ], 404);
        }

        return parent::render($request, $exception);
    }
}