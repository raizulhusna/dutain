<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class LoketbayarService
{
    private string $username;
    private string $password;
    private string $baseUrl;

    public function __construct()
    {
        $this->username = config('services.loketbayar.username');
        $this->password = config('services.loketbayar.password');
        $this->baseUrl  = rtrim(config('services.loketbayar.base_url'), '/');
    }

    /**
     * Topup / prepaid (pulsa, DANA, GoPay, OVO, token listrik, dll)
     * POST /topup
     */
    public function placeOrder(string $productCode, string $customerNo, string $refId, ?int $nominal = null): array
    {
        $body = [
            'kode_produk' => $productCode,
            'idpel'       => $customerNo,
            'ref_id'      => $refId,
        ];

        if ($nominal !== null) {
            $body['nominal'] = $nominal;
        }

        return $this->post('/topup', $body);
    }

    /**
     * Inquiry tagihan pascabayar (PDAM, PLN pasca, dll)
     * POST /ppob/inquiry
     */
    public function inquiry(string $productCode, string $customerNo, string $refId, ?int $nominal = null): array
    {
        $body = [
            'kode_produk' => $productCode,
            'idpel'       => $customerNo,
            'ref_id'      => $refId,
        ];

        if ($nominal !== null) {
            $body['nominal'] = $nominal;
        }

        return $this->post('/ppob/inquiry', $body);
    }

    /**
     * Bayar tagihan pascabayar setelah inquiry
     * POST /ppob/payment
     */
    public function payBill(string $productCode, string $refId, int $nominal, ?string $idpel = null): array
    {
        $body = [
            'kode_produk' => $productCode,
            'ref_id'      => $refId,
            'nominal'     => $nominal,
        ];
        if ($idpel !== null && $idpel !== '') {
            $body['idpel'] = $idpel;
        }
        return $this->post('/ppob/payment', $body);
    }

    /**
     * Parse response payment PLN prabayar (sudah include token, kwh, dll)
     */
    public function parsePaymentResponse(array $data): array
    {
        $statusCode = (string) ($data['status'] ?? '');
        $isSuccess  = $statusCode === '00';
        $isPending  = in_array($statusCode, ['01', '02', '28', 'pending'], true);

        if (!$isSuccess && !$isPending) {
            return [
                'error'       => $data['keterangan'] ?? 'Pembayaran gagal',
                'status_code' => $statusCode,
                'raw'         => $data,
            ];
        }

        return [
            'status'         => $isSuccess ? 'Sukses' : 'Pending',
            'status_code'    => $statusCode,
            'ref_id'         => $data['refID']        ?? $data['ref_id'] ?? null,
            'serial_number'  => $data['sn'] ?? $data['serial_number'] ?? $data['token'] ?? $data['reff'] ?? null,
            'token'          => $data['token']        ?? null,
            'kwh'            => $data['kwh']          ?? null,
            'customer_name'  => $data['nama']         ?? null,
            'subscriber_id'  => $data['subscriberID'] ?? null,
            'meter_no'       => $data['msn']          ?? null,
            'tariff_daya'    => $data['tarifDaya']    ?? null,
            'nominal'        => isset($data['nominal']) ? (float) $data['nominal'] : null,
            'admin'          => isset($data['admin'])   ? (float) $data['admin']   : null,
            'total'          => isset($data['total'])   ? (float) $data['total']   : null,
            'ppj'            => isset($data['ppj'])     ? (float) $data['ppj']     : null,
            'ppn'            => isset($data['ppn'])     ? (float) $data['ppn']     : null,
            'materai'        => isset($data['materai']) ? (float) $data['materai'] : null,
            'rp_token'       => isset($data['rpToken']) ? (float) $data['rpToken'] : null,
            'info'           => $data['info']          ?? null,
            'message'        => $data['keterangan']    ?? null,
            'merchant_balance' => isset($data['saldo']) ? (int) $data['saldo'] : null,
            'raw'            => $data,
        ];
    }

    /**
     * Parse incoming webhook/callback dari Loket Bayar
     */
    public function parseWebhook(array $payload): array
    {
        $status = (string) ($payload['status'] ?? '');

        return [
            'ref_id'        => $payload['ref_id'] ?? $payload['reff'] ?? null,
            'is_success'    => $status === '00',
            'serial_number' => $payload['sn'] ?? $payload['token'] ?? $payload['reff'] ?? null,
            'customer_name' => $payload['nama'] ?? null,
            'message'       => $payload['keterangan'] ?? null,
            'raw'           => $payload,
        ];
    }


    /**
     * Disbursement inquiry (transfer bank) - tanpa ref_id

     * Check transaction status (advice) for pending topup transactions.
     * POST /ppob/advice
     */
    public function advice(string $productCode, int $nominal, string $refId): array
    {
        $body = [
            'kode_produk' => $productCode,
            'nominal'     => $nominal,
            'ref_id'      => $refId,
        ];

        return $this->post('/ppob/advice', $body);
    }
    /**
     * Disbursement inquiry (transfer bank) - tanpa ref_id
     * POST /ppob/inquiry
     */
    public function disbursementInquiry(string $productCode, string $customerNo, int $nominal): array
    {
        $body = [
            'kode_produk' => $productCode,
            'idpel'       => $customerNo,
            'nominal'     => $nominal,
        ];

        return $this->post('/ppob/inquiry', $body);
    }
    public function getBalance(): array
    {
        return $this->post('/saldo', []);
    }

    // ─── Internal ────────────────────────────────────────────────────────────

    private function post(string $path, array $body): array
    {
        try {
            $response = Http::timeout(30)
                ->withBasicAuth(sha1($this->username), $this->password)
                ->post("{$this->baseUrl}{$path}", $body);

            Log::info('LoketBayar request', [
                'path'   => $path,
                'body'   => $body,
                'status' => $response->status(),
            ]);

            if ($response->failed()) {
                Log::error('LoketBayar HTTP error', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                $errorJson = $response->json();
                if (is_array($errorJson) && !empty($errorJson['keterangan'])) {
                    return [
                        'error'       => (string) $errorJson['keterangan'],
                        'status_code' => (string) ($errorJson['status'] ?? $response->status()),
                        'raw'         => $errorJson,
                    ];
                }
                return ['error' => 'Gagal menghubungi Loket Bayar (HTTP ' . $response->status() . ')'];
            }

            $data = $response->json();

            if ($data === null) {
                Log::error('LoketBayar non-JSON response', ['body' => $response->body()]);
                return ['error' => 'Response tidak valid dari Loket Bayar'];
            }

            Log::debug('LoketBayar response', $data);

            return $this->parseResponse($data);

        } catch (\Throwable $e) {
            Log::error('LoketBayar exception', ['message' => $e->getMessage()]);
            return ['error' => 'Koneksi ke Loket Bayar gagal: ' . $e->getMessage()];
        }
    }

    private function parseResponse(array $data): array
    {
        $statusCode = (string) ($data['status'] ?? '');
        $isSuccess  = $statusCode === '00';
        $isPending  = in_array($statusCode, ['01', '02', '28', 'pending'], true);

        // Loket Bayar mengirim sebagian field dengan dua varian penamaan
        // (snake_case dan camelCase). Ambil yang manapun ada.
        $refId         = $data['refID']        ?? $data['ref_id']       ?? $data['reff']         ?? null;
        $serialNumber  = $data['sn'] ?? $data['serialNumber'] ?? $data['serial_number'] ?? $data['token'] ?? $data['reff'] ?? null;
        $customerName  = $data['nama'] ?? $data['customer_name'] ?? $data['nama_penerima'] ?? null;
        $subscriberId  = $data['subscriberID'] ?? $data['subscriber_id'] ?? $data['idpel']        ?? null;
        $meterNo       = $data['msn']          ?? $data['meter_no']      ?? $data['noMeter']      ?? null;
        $tariff        = $data['tarifDaya']    ?? $data['tarif_daya']    ?? $data['segmentPower'] ?? null;
        $productCode   = $data['kodeProduk']   ?? $data['kode_produk']   ?? null;
        $nominal       = isset($data['nominal']) ? (float) $data['nominal'] : null;
        $admin         = isset($data['admin'])   ? (float) $data['admin']   : null;
        $total         = isset($data['total'])   ? (float) $data['total']   : null;
        $price         = isset($data['harga'])   ? (float) $data['harga']   : null;

        if (!$isSuccess && !$isPending) {
            return [
                'error'            => $data['keterangan'] ?? 'Transaksi gagal',
                'status_code'      => $statusCode,
                'merchant_balance' => isset($data['saldo']) ? (int) $data['saldo'] : null,
                'raw'              => $data,
            ];
        }

        return [
            'status'           => $isSuccess ? 'Sukses' : 'Pending',
            'status_code'      => $statusCode,
            'ref_id'           => $refId,
            'serial_number'    => $serialNumber,
            'message'          => $data['keterangan'] ?? null,
            'customer_name'    => $customerName,
            'subscriber_id'    => $subscriberId,
            'meter_no'         => $meterNo,
            'tariff_daya'      => $tariff,
            'product_code'     => $productCode,
            'selling_price'    => $price ?? $total,
            'total'            => $total,
            'nominal'          => $nominal,
            'admin'            => $admin,
            // Detail tagihan pasca (PLN, PDAM, dll). Loket Bayar mengirim
            // array `tagihan` berisi rincian per periode lengkap dengan
            // meterAwal/meterAkhir/periode/nominal/denda/admin.
            'tagihan'          => isset($data['tagihan']) && is_array($data['tagihan']) ? $data['tagihan'] : null,
            'lembar_tagihan'   => $data['lembarTagihan'] ?? $data['lembar_tagihan'] ?? null,
            'lembar_total'     => $data['lembarTotal']   ?? $data['lembar_total']   ?? null,
            'merchant_balance' => isset($data['saldo']) ? (int) $data['saldo'] : null,
            'raw'              => $data,
        ];
    }
}
