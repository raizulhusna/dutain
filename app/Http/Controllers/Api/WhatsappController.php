<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\WhapifyService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WhatsappController extends Controller
{
    public function send(Request $request, WhapifyService $whapify): JsonResponse
    {
        $request->validate([
            'recipient' => 'required|string|min:8|max:30',
            'message' => 'required|string|min:1|max:5000',
        ]);

        $result = $whapify->sendText(
            recipient: (string) $request->input('recipient'),
            message: (string) $request->input('message')
        );

        $statusCode = (int) ($result['status_code'] ?? 500);
        if (($result['ok'] ?? false) !== true) {
            return response()->json([
                'status' => 'error',
                'message' => $result['message'] ?? 'Gagal mengirim WhatsApp',
                'provider' => $result['response'] ?? null,
            ], $statusCode >= 400 ? $statusCode : 422);
        }

        return response()->json([
            'status' => 'success',
            'message' => $result['message'] ?? 'WhatsApp terkirim',
            'provider' => $result['response'] ?? null,
        ]);
    }
}
