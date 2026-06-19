<?php

namespace Database\Seeders;

use App\Models\PpobCategory;
use Illuminate\Database\Seeder;

class PpobCategorySeeder extends Seeder
{
    public function run(): void
    {
        $pembelian = [
            ['name' => 'Pulsa', 'icon' => 'phone_android', 'color' => '#E91E63', 'category' => 'Pulsa', 'cmd' => 'prepaid'],
            ['name' => 'Paket Data', 'icon' => 'signal_cellular_alt', 'color' => '#00BCD4', 'category' => 'Data', 'cmd' => 'prepaid'],
            ['name' => 'Token Listrik', 'icon' => 'electric_bolt', 'color' => '#FF9800', 'category' => 'PLN', 'cmd' => 'prepaid', 'inquiry_type' => 'pln'],
            ['name' => 'Pulsa Transfer', 'icon' => 'swap_horiz', 'color' => '#E53935', 'category' => 'Pulsa', 'cmd' => 'prepaid'],
            ['name' => 'Paket Telpon', 'icon' => 'phone_in_talk', 'color' => '#3F51B5', 'category' => 'Paket SMS & Telpon', 'cmd' => 'prepaid'],
            ['name' => 'Voucher Game', 'icon' => 'sports_esports', 'color' => '#9C27B0', 'category' => 'Games', 'cmd' => 'prepaid'],
            ['name' => 'Voucher TV', 'icon' => 'tv', 'color' => '#607D8B', 'category' => 'TV', 'cmd' => 'prepaid'],
            ['name' => 'Pulsa Internasional', 'icon' => 'language', 'color' => '#009688', 'category' => 'Pulsa', 'cmd' => 'prepaid'],
        ];

        $pembayaran = [
            ['name' => 'Tagihan Listrik', 'icon' => 'electrical_services', 'color' => '#FF7043', 'brand' => 'PLN PASCABAYAR', 'cmd' => 'pasca', 'is_postpaid' => true],
            ['name' => 'BPJS', 'icon' => 'health_and_safety', 'color' => '#5C6BC0', 'brand' => 'BPJS KESEHATAN', 'cmd' => 'pasca', 'is_postpaid' => true],
            ['name' => 'PDAM', 'icon' => 'water_drop', 'color' => '#00ACC1', 'brand' => 'PDAM', 'cmd' => 'pasca', 'is_postpaid' => true],
            ['name' => 'Angsuran Kredit', 'icon' => 'credit_card', 'color' => '#8D6E63', 'brand' => 'MULTIFINANCE', 'cmd' => 'pasca', 'is_postpaid' => true],
            ['name' => 'Tagihan Internet', 'icon' => 'wifi', 'color' => '#26A69A', 'brand' => 'INTERNET PASCABAYAR', 'cmd' => 'pasca', 'is_postpaid' => true],
            ['name' => 'PGN', 'icon' => 'local_gas_station', 'color' => '#FF5722', 'brand' => 'GAS NEGARA', 'cmd' => 'pasca', 'is_postpaid' => true],
            ['name' => 'Telepon Pascabayar', 'icon' => 'phone', 'color' => '#7E57C2', 'brand' => 'HP PASCABAYAR', 'cmd' => 'pasca', 'is_postpaid' => true],
            ['name' => 'TV Kabel', 'icon' => 'live_tv', 'color' => '#546E7A', 'brand' => 'TV PASCABAYAR', 'cmd' => 'pasca', 'is_postpaid' => true],
        ];

        $keuangan = [
            ['name' => 'Transfer Bank', 'icon' => 'account_balance', 'color' => '#1E88E5', 'category' => 'transfer_bank', 'cmd' => 'transfer'],
            ['name' => 'E-Money', 'icon' => 'account_balance_wallet', 'color' => '#4CAF50', 'category' => 'E-Money', 'cmd' => 'prepaid'],
            ['name' => 'Saldo Ojol', 'icon' => 'two_wheeler', 'color' => '#43A047', 'category' => 'E-Money', 'cmd' => 'prepaid', 'initial_brand' => 'GRAB'],
            ['name' => 'E-Toll', 'icon' => 'directions_car', 'color' => '#0097A7', 'category' => 'E-Money', 'cmd' => 'prepaid', 'initial_brand' => 'MANDIRI E-TOLL'],
        ];

        $topupGame = [
            ['name' => 'Mobile Legends', 'icon' => 'sports_esports', 'color' => '#9C27B0', 'category' => 'Games', 'cmd' => 'prepaid', 'initial_brand' => 'MOBILE LEGENDS'],
            ['name' => 'Free Fire', 'icon' => 'local_fire_department', 'color' => '#FF5722', 'category' => 'Games', 'cmd' => 'prepaid', 'initial_brand' => 'FREE FIRE'],
            ['name' => 'Hago Diamond', 'icon' => 'diamond', 'color' => '#00BCD4', 'category' => 'Games', 'cmd' => 'prepaid'],
            ['name' => 'Roblox', 'icon' => 'extension', 'color' => '#E53935', 'category' => 'Games', 'cmd' => 'prepaid'],
            ['name' => 'HoK', 'icon' => 'shield', 'color' => '#FF9800', 'category' => 'Games', 'cmd' => 'prepaid', 'initial_brand' => 'ARENA OF VALOR'],
            ['name' => 'EA Sports', 'icon' => 'sports_soccer', 'color' => '#1B5E20', 'category' => 'Games', 'cmd' => 'prepaid'],
            ['name' => 'PUBG', 'icon' => 'games', 'color' => '#FFC107', 'category' => 'Games', 'cmd' => 'prepaid'],
            ['name' => 'Lainnya', 'icon' => 'grid_view_rounded', 'color' => '#78909C', 'category' => 'Games', 'cmd' => 'prepaid'],
        ];

        $lainnya = [
            ['name' => 'WiFi ID', 'icon' => 'wifi', 'color' => '#E91E63', 'category' => 'Data', 'cmd' => 'prepaid'],
            ['name' => 'Google Play', 'icon' => 'play_circle', 'color' => '#4CAF50', 'category' => 'Voucher', 'cmd' => 'prepaid'],
            ['name' => 'Video', 'icon' => 'videocam', 'color' => '#E53935', 'category' => 'Voucher', 'cmd' => 'prepaid'],
            ['name' => 'Spotify', 'icon' => 'music_note', 'color' => '#1DB954', 'category' => 'Voucher', 'cmd' => 'prepaid'],
            ['name' => 'Netflix', 'icon' => 'movie', 'color' => '#E50914', 'category' => 'Voucher', 'cmd' => 'prepaid'],
            ['name' => 'Telegram', 'icon' => 'send', 'color' => '#0088CC', 'category' => 'Voucher', 'cmd' => 'prepaid'],
            ['name' => 'TikTok', 'icon' => 'music_video', 'color' => '#111111', 'category' => 'Voucher', 'cmd' => 'prepaid'],
            ['name' => 'Voucher Lainnya', 'icon' => 'card_giftcard', 'color' => '#FF5722', 'category' => 'Voucher', 'cmd' => 'prepaid'],
        ];

        $groups = [
            'pembelian' => $pembelian,
            'pembayaran' => $pembayaran,
            'keuangan' => $keuangan,
            'topup_game' => $topupGame,
            'lainnya' => $lainnya,
        ];

        foreach ($groups as $type => $items) {
            foreach ($items as $i => $item) {
                PpobCategory::updateOrCreate(
                    ['name' => $item['name'], 'type' => $type],
                    array_merge($item, ['type' => $type, 'sort_order' => $i + 1, 'is_active' => true])
                );
            }
        }
    }
}
