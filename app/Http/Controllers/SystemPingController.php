<?php

namespace App\Http\Controllers;

use App\Services\AppMetricsService;
use App\Services\DigiflazzService;
use App\Services\LoketbayarService;
use Illuminate\Http\Request;

class SystemPingController extends Controller
{
    public function handle(Request $request)
    {
        $body    = $request->json()->all();
        $message = $body['message'] ?? $body['edited_message'] ?? null;

        if (!$message) return response('ok');

        $chatId = (string) ($message['chat']['id'] ?? '');
        $text   = trim($message['text'] ?? '');

        if ($chatId !== AppMetricsService::authorizedChatId()) {
            return response('ok');
        }

        $command = strtolower(explode(' ', $text)[0] ?? '');

        match ($command) {
            '/saldo'  => $this->handleSaldo(),
            '/help'   => AppMetricsService::sendMessage("*Perintah tersedia:*\n/saldo — Cek saldo Digiflazz \& Loketbayar"),
            default   => AppMetricsService::sendMessage("Perintah tidak dikenal. Ketik /help untuk bantuan."),
        };

        return response('ok');
    }

    private function handleSaldo(): void
    {
        $digi = app(DigiflazzService::class)->getBalance();
        $lb   = app(LoketbayarService::class)->getBalance();

        $digiSaldo = isset($digi['deposit'])
            ? 'Rp ' . number_format($digi['deposit'], 0, ',', '.')
            : ($digi['error'] ?? 'Tidak tersedia');

        $lbSaldo = isset($lb['saldo'])
            ? 'Rp ' . number_format($lb['saldo'], 0, ',', '.')
            : (isset($lb['balance'])
                ? 'Rp ' . number_format($lb['balance'], 0, ',', '.')
                : ($lb['error'] ?? 'Tidak tersedia'));

        $msg = "*Cek Saldo Provider*\n\n"
            . "*Digiflazz:* {$digiSaldo}\n"
            . "*Loketbayar:* {$lbSaldo}\n\n"
            . '_' . now()->format('d-m-Y H:i:s') . '_';

        AppMetricsService::sendMessage($msg);
    }
}
