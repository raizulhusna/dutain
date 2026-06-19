<?php

namespace Database\Seeders;

use App\Models\Contact;
use App\Models\Notification;
use App\Models\Service;
use App\Models\Transaction;
use App\Models\User;
use Illuminate\Database\Seeder;

class GobankSeeder extends Seeder
{
    public function run(): void
    {
        // Create main user
        $user = User::create([
            'name' => 'Brooklyn Simmons',
            'email' => 'brooklyn@gobank.com',
            'password' => 'password',
            'phone' => '+62 812 3456 7890',
            'date_of_birth' => '1995-06-15',
            'gender' => 'male',
            'address' => 'Jakarta 12345',
            'balance' => 12000000,
            'pin' => '1234',
            'language' => 'id',
            'email_verified_at' => now(),
        ]);

        // Create other users for transfers
        $users = [];
        $names = ['Rebecca Putri', 'Tiana Saris', 'Susilo Bambang', 'Alex Wijaya', 'Niara Manisha', 'Mavin Pratama', 'Aby Helen', 'Ari Setiawan'];
        foreach ($names as $name) {
            $users[] = User::create([
                'name' => $name,
                'email' => strtolower(str_replace(' ', '.', $name)) . '@gobank.com',
                'password' => 'password',
                'balance' => rand(100000, 5000000),
                'pin' => '1234',
                'email_verified_at' => now(),
            ]);
        }

        // Contacts
        $categories = ['bank', 'ewallet', 'bank', 'ewallet', 'bank', 'bank', 'ewallet', 'bank'];
        foreach ($users as $i => $u) {
            Contact::create([
                'user_id' => $user->id,
                'name' => $u->name,
                'phone' => '+62 8' . rand(10, 99) . ' ' . rand(1000, 9999) . ' ' . rand(1000, 9999),
                'email' => $u->email,
                'category' => $categories[$i],
                'is_favorite' => $i < 3,
            ]);
        }

        // Transactions - PPOB style
        $transactions = [
            ['name' => 'Pulsa Telkomsel', 'amount' => 50000, 'type' => 'expense', 'category' => 'pulsa'],
            ['name' => 'Token Listrik PLN', 'amount' => 100000, 'type' => 'expense', 'category' => 'listrik'],
            ['name' => 'Paket Data XL 10GB', 'amount' => 65000, 'type' => 'expense', 'category' => 'paket_data'],
            ['name' => 'Gaji Bulanan', 'amount' => 5000000, 'type' => 'income', 'category' => 'gaji'],
            ['name' => 'Proyek Freelance', 'amount' => 1200000, 'type' => 'income', 'category' => 'freelance'],
            ['name' => 'Tagihan Listrik PLN', 'amount' => 185000, 'type' => 'expense', 'category' => 'listrik'],
            ['name' => 'Tagihan Internet IndiHome', 'amount' => 350000, 'type' => 'expense', 'category' => 'internet'],
            ['name' => 'Tagihan PDAM', 'amount' => 75000, 'type' => 'expense', 'category' => 'pdam'],
            ['name' => 'BPJS Kesehatan', 'amount' => 150000, 'type' => 'expense', 'category' => 'bpjs'],
            ['name' => 'Transfer dari Alex', 'amount' => 500000, 'type' => 'income', 'category' => 'transfer'],
            ['name' => 'Top Up GoPay', 'amount' => 200000, 'type' => 'expense', 'category' => 'ewallet'],
            ['name' => 'TV Kabel First Media', 'amount' => 275000, 'type' => 'expense', 'category' => 'tv_kabel'],
            ['name' => 'Voucher Game Mobile Legends', 'amount' => 30000, 'type' => 'expense', 'category' => 'game'],
            ['name' => 'Top Up OVO', 'amount' => 100000, 'type' => 'expense', 'category' => 'ewallet'],
        ];

        foreach ($transactions as $i => $t) {
            Transaction::create(array_merge($t, [
                'user_id' => $user->id,
                'order_id' => '***' . strtolower(substr(md5($i), 0, 5)),
                'created_at' => now()->subDays(rand(0, 30)),
            ]));
        }

        // Notifications
        $notifications = [
            ['title' => 'Transfer Berhasil', 'message' => 'Berhasil transfer Rp 500.000 ke Rebecca Putri', 'color' => 'green'],
            ['title' => 'Promo!', 'message' => 'Nikmati diskon 70% untuk semua transaksi akhir pekan ini', 'color' => 'blue'],
            ['title' => 'Isi Ulang Berhasil', 'message' => 'Isi ulang Rp 1.000.000 telah selesai', 'color' => 'green'],
            ['title' => 'Pembayaran Diterima', 'message' => 'Anda menerima Rp 27.000 dari Alex Wijaya', 'color' => 'orange'],
            ['title' => 'Promo Tahun Baru', 'message' => 'Dapatkan diskon Tahun Baru hingga 50%', 'color' => 'purple'],
            ['title' => 'Token Listrik', 'message' => 'Pembelian token listrik PLN Rp 100.000 berhasil', 'color' => 'green'],
            ['title' => 'Cashback!', 'message' => 'Selamat! Anda mendapat cashback Rp 5.000 dari pembayaran BPJS', 'color' => 'orange'],
        ];

        foreach ($notifications as $n) {
            Notification::create(array_merge($n, [
                'user_id' => $user->id,
                'created_at' => now()->subDays(rand(0, 60)),
            ]));
        }

        // Services - PPOB Categories
        $services = [
            ['name' => 'Pulsa', 'category' => 'ppob'],
            ['name' => 'Paket Data', 'category' => 'ppob'],
            ['name' => 'Token Listrik', 'category' => 'ppob'],
            ['name' => 'Tagihan Listrik', 'category' => 'ppob'],
            ['name' => 'PDAM', 'category' => 'ppob'],
            ['name' => 'BPJS', 'category' => 'ppob'],
            ['name' => 'Internet & WiFi', 'category' => 'ppob'],
            ['name' => 'TV Kabel', 'category' => 'ppob'],
            ['name' => 'E-Wallet', 'category' => 'ewallet'],
            ['name' => 'GoPay', 'category' => 'ewallet'],
            ['name' => 'OVO', 'category' => 'ewallet'],
            ['name' => 'DANA', 'category' => 'ewallet'],
            ['name' => 'ShopeePay', 'category' => 'ewallet'],
            ['name' => 'Voucher Game', 'category' => 'hiburan'],
            ['name' => 'Tiket & Travel', 'category' => 'hiburan'],
            ['name' => 'Asuransi', 'category' => 'lainnya'],
            ['name' => 'Cicilan', 'category' => 'lainnya'],
        ];

        foreach ($services as $s) {
            Service::create($s);
        }
    }
}
