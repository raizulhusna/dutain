<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Transaction;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Http\Request;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $query = User::query()->where(function ($q) {
            $q->where('is_admin', false)->orWhereNull('is_admin');
        });

        if ($search = $request->get('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($level = $request->get('level')) {
            $query->where('level', $level);
        }

        if ($request->get('kyc') === 'verified') {
            $query->where('kyc_verified', true);
        } elseif ($request->get('kyc') === 'unverified') {
            $query->where(function ($q) {
                $q->where('kyc_verified', false)->orWhereNull('kyc_verified');
            });
        }

        $users = $query->orderBy('created_at', 'desc')->get();

        return view('admin.users.index', compact('users'));
    }

    public function show(User $user)
    {
        if ($user->is_admin) {
            abort(404);
        }

        $user->load(['transactions' => fn($q) => $q->latest()]);
        $transactionCount = $user->transactions()->count();
        $totalIncome = $user->transactions()->where('type', 'income')->sum('amount');
        $totalExpense = $user->transactions()->where('type', 'expense')->sum('amount');

        return view('admin.users.show', compact('user', 'transactionCount', 'totalIncome', 'totalExpense'));
    }

    public function update(Request $request, User $user)
    {
        if ($user->is_admin) {
            abort(404);
        }

        $data = $request->validate([
            'name' => 'sometimes|string|max:255',
            'email' => 'sometimes|email|unique:users,email,' . $user->id,
            'phone' => 'sometimes|nullable|string',
            'balance' => 'sometimes|numeric|min:0',
            'coins' => 'sometimes|integer|min:0',
            'level' => 'sometimes|in:bronze,silver,gold,platinum',
            'kredit_verified' => 'sometimes|boolean',
            'kredit_limit' => 'sometimes|nullable|numeric|min:0',
            'transfer_verified' => 'sometimes|boolean',
        ]);

        $user->update($data);

        return redirect()->route('admin.users.show', $user)->with('success', 'Data pengguna berhasil diperbarui.');
    }
    public function adjustBalance(Request $request, User $user)
    {
        if ($user->is_admin) {
            return back()->with('error', 'Tidak dapat mengubah saldo admin.');
        }

        $validated = $request->validate([
            'action' => 'required|in:topup,withdraw',
            'amount' => 'required|numeric|min:1',
            'note'   => 'nullable|string|max:255',
        ]);

        $amount = (float) $validated['amount'];
        $action = $validated['action'];

        if ($action === 'withdraw' && (float) $user->balance < $amount) {
            return back()->with('error', "Saldo tidak mencukupi (saldo: Rp " . number_format($user->balance, 0, ',', '.') . ").");
        }

        DB::transaction(function () use ($user, $action, $amount, $validated, $request) {
            if ($action === 'topup') {
                $user->increment('balance', $amount);
            } else {
                $user->decrement('balance', $amount);
            }

            Transaction::create([
                'user_id'     => $user->id,
                'name'        => $action === 'topup' ? 'Top Up Admin' : 'Withdraw Admin',
                'description' => $validated['note'] ?? ($action === 'topup' ? 'Saldo ditambah oleh admin' : 'Saldo ditarik oleh admin'),
                'amount'      => $amount,
                'type'        => $action === 'topup' ? 'income' : 'expense',
                'category'    => 'admin_adjustment',
                'order_id'    => 'ADJ-' . Str::upper(Str::random(12)),
                'status'      => 'completed',
                'note'        => 'admin_id=' . optional($request->user())->id,
            ]);
        });

        $label = $action === 'topup' ? 'Top Up' : 'Withdraw';
        $displayAmount = 'Rp ' . number_format($amount, 0, ',', '.');
        return redirect()->route('admin.users.show', $user)
            ->with('success', "{$label} {$displayAmount} berhasil. Saldo baru: Rp " . number_format($user->fresh()->balance, 0, ',', '.'));
    }

    /**
     * Reset PIN user ke 4 digit baru (oleh admin).
     * Dipakai saat user lupa PIN — admin set PIN sementara, user disarankan
     * ganti dari aplikasi setelah login.
     */
    public function resetPin(Request $request, User $user)
    {
        if ($user->is_admin) {
            return back()->with('error', 'Tidak dapat mereset PIN admin.');
        }

        $validated = $request->validate([
            'pin' => 'required|digits:4',
        ]);

        $user->update(['pin' => $validated['pin']]);

        \Illuminate\Support\Facades\Log::info('Admin reset user PIN', [
            'admin_id'  => optional($request->user())->id,
            'user_id'   => $user->id,
        ]);

        return redirect()->route('admin.users.show', $user)
            ->with('success', 'PIN user berhasil direset. Sampaikan PIN baru kepada user.');
    }
}