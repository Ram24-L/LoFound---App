<?php

namespace App\Http\Controllers\Api;

use App\Http\Middleware\ResolveTabToken;
use App\Models\AuditLog;
use App\Models\BarangTemuan;
use App\Models\KlaimVerifikasi;
use App\Models\User;
use App\Services\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class AuthController
{
    public function login(Request $request): JsonResponse
    {
        $request->validate([
            'contact'  => 'required|string',
            'password' => 'required|string',
        ]);

        $contact = trim((string) $request->input('contact'));
        $isEmail = (bool) filter_var($contact, FILTER_VALIDATE_EMAIL);

        $user = $isEmail
            ? User::where('email', strtolower($contact))->first()
            : User::whereIn('phone', OtpService::phoneVariants($contact))->first();

        if (! $user || ! Hash::check($request->input('password'), $user->password)) {
            throw ValidationException::withMessages([
                'contact' => ['Email/nomor atau kata sandi tidak sesuai.'],
            ]);
        }

        if ($user->role !== 'penumpang') {
            return response()->json([
                'message' => 'Akun petugas tidak dapat masuk melalui portal penumpang. Silakan gunakan portal petugas.',
            ], 403);
        }

        if ($user->active === false) {
            throw ValidationException::withMessages([
                'contact' => ['Akun ini telah dinonaktifkan.'],
            ]);
        }

        Auth::login($user, $request->boolean('remember', true));

        return response()->json([
            'token' => ResolveTabToken::createToken($user),
            'user'  => $this->mapUser($user),
        ]);
    }

    public function register(Request $request, OtpService $otpService): JsonResponse
    {
        $request->validate([
            'name'     => 'required|string|max:100',
            'contact'  => 'required|string',
            'password' => 'required|string|min:8',
            'otp'      => (app()->isProduction() ? 'required' : 'nullable') . '|string|size:6',
        ]);

        $contact = OtpService::normalizeContact((string) $request->input('contact'));
        $isEmail = (bool) filter_var($contact, FILTER_VALIDATE_EMAIL);

        if (($request->filled('otp') || app()->isProduction()) && ! $otpService->verify($contact, (string) $request->input('otp'))) {
            throw ValidationException::withMessages([
                'otp' => ['Kode OTP tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        // Check uniqueness (including +62 / 08 phone variants)
        $exists = $isEmail
            ? User::where('email', $contact)->exists()
            : User::whereIn('phone', OtpService::phoneVariants($contact))->exists();

        if ($exists) {
            throw ValidationException::withMessages([
                'contact' => ['Akun dengan ' . ($isEmail ? 'email' : 'nomor') . ' ini sudah terdaftar.'],
            ]);
        }

        $cleanPhone = preg_replace('/\D+/', '', $contact) ?: Str::random(8);
        $user = User::create([
            'name'     => $request->input('name'),
            'email'    => $isEmail ? $contact : "{$cleanPhone}@wa.lofound.local",
            'phone'    => $isEmail ? null : $contact,
            'password' => $request->input('password'),
            'role'     => 'penumpang',
        ]);

        Auth::login($user);

        return response()->json([
            'token' => ResolveTabToken::createToken($user),
            'user'  => $this->mapUser($user),
        ], 201);
    }

    public function logout(Request $request): JsonResponse
    {
        if ($request->hasHeader('X-Tab-Token')) {
            ResolveTabToken::revokeToken($request->header('X-Tab-Token'));
        }
        if (Auth::guard('web')->check()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['message' => 'Anda telah keluar.']);
    }

    public function user(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user || $user->role !== 'penumpang') {
            return response()->json(['user' => null]);
        }

        return response()->json([
            'token' => ResolveTabToken::createToken($user),
            'user'  => $this->mapUser($user),
        ]);
    }

    public function sendOtp(Request $request, OtpService $otpService): JsonResponse
    {
        $request->validate([
            'contact' => 'nullable|string',
            'phone'   => 'nullable|string',
            'purpose' => 'nullable|string|in:login,register,reset',
        ]);

        $rawContact = trim((string) ($request->input('contact') ?: $request->input('phone')));
        if (! $rawContact) {
            throw ValidationException::withMessages([
                'contact' => ['Nomor WhatsApp atau email wajib diisi.'],
            ]);
        }

        $contact = OtpService::normalizeContact($rawContact);
        $isEmail = (bool) filter_var($contact, FILTER_VALIDATE_EMAIL);

        if ($request->input('purpose') === 'register') {
            $exists = $isEmail
                ? User::where('email', $contact)->exists()
                : User::whereIn('phone', OtpService::phoneVariants($contact))->exists();
            if ($exists) {
                throw ValidationException::withMessages([
                    'contact' => ['Akun dengan ' . ($isEmail ? 'email' : 'nomor') . ' ini sudah terdaftar. Silakan masuk.'],
                ]);
            }
        }

        if ($request->input('purpose') === 'reset') {
            $user = $isEmail
                ? User::where('email', $contact)->first()
                : User::whereIn('phone', OtpService::phoneVariants($contact))->first();

            if (! $user) {
                throw ValidationException::withMessages([
                    'contact' => ['Akun dengan ' . ($isEmail ? 'email' : 'nomor') . ' ini tidak ditemukan.'],
                ]);
            }
            if ($user->role !== 'penumpang') {
                return response()->json([
                    'message' => 'Reset sandi portal ini hanya untuk akun penumpang.',
                ], 403);
            }
        }

        return response()->json($otpService->send($contact));
    }

    public function resetPassword(Request $request, OtpService $otpService): JsonResponse
    {
        $request->validate([
            'contact'  => 'required|string',
            'otp'      => 'required|string|size:6',
            'password' => 'required|string|min:8|confirmed',
        ]);

        $contact = OtpService::normalizeContact((string) $request->input('contact'));
        $isEmail = (bool) filter_var($contact, FILTER_VALIDATE_EMAIL);

        $user = $isEmail
            ? User::where('email', $contact)->first()
            : User::whereIn('phone', OtpService::phoneVariants($contact))->first();

        if (! $user) {
            throw ValidationException::withMessages([
                'contact' => ['Akun dengan ' . ($isEmail ? 'email' : 'nomor') . ' ini tidak ditemukan.'],
            ]);
        }

        if ($user->role !== 'penumpang') {
            return response()->json([
                'message' => 'Reset sandi portal ini hanya untuk akun penumpang.',
            ], 403);
        }

        if (! $otpService->verify($contact, (string) $request->input('otp'))) {
            throw ValidationException::withMessages([
                'otp' => ['Kode OTP tidak valid atau sudah kedaluwarsa.'],
            ]);
        }

        $user->password = $request->input('password');
        $user->save();

        return response()->json([
            'message' => 'Kata sandi berhasil diperbarui. Silakan masuk dengan kata sandi baru.',
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();

        $request->validate([
            'name'             => 'nullable|string|max:100',
            'address'          => 'nullable|array',
            'current_password' => 'nullable|string',
            'password'         => 'nullable|string|min:8',
        ]);

        if ($request->filled('name')) {
            $user->name = $request->input('name');
        }
        if ($request->has('address')) {
            $user->address = $request->input('address');
        }
        if ($request->filled('password')) {
            $currentPw = (string) $request->input('current_password', '');
            if ($currentPw === '' || ! Hash::check($currentPw, $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => ['Kata sandi lama tidak sesuai.'],
                ]);
            }
            $user->password = $request->input('password');
        }

        $user->save();

        return response()->json([
            'user' => $this->mapUser($user->fresh()),
        ]);
    }

    public function transactions(Request $request): JsonResponse
    {
        $user = $request->user();

        $basts = \App\Models\BastPengambilan::with(['klaim.laporan.items'])
            ->where('metode_ambil', 'ekspedisi')
            ->whereHas('klaim.laporan', fn ($q) => $q->where('user_id', $user->id))
            ->orderByDesc('created_at')
            ->get()
            ->map(function ($b) {
                $lap = $b->klaim?->laporan;
                $item = $lap?->items?->first();

                return [
                    'id'          => $b->id,
                    'bast_code'   => $b->kode,
                    'report_code' => $lap?->kode ?? '-',
                    'item'        => $item?->nama_barang ?? 'Barang Temuan',
                    'courier'     => $b->kurir ?? 'KAI Logistik Express',
                    'amount'      => $b->ongkir ?? 25500,
                    'status'      => $b->status_bayar ?? 'lunas',
                    'awb'         => $b->nomor_resi,
                    'address'     => $b->alamat_kirim,
                    'date'        => $b->created_at?->format('j M Y, H:i') ?? '',
                ];
            });

        return response()->json($basts);
    }

    public function deleteTransaction(Request $request, int $id): JsonResponse
    {
        $user = $request->user();

        $bast = \App\Models\BastPengambilan::whereHas('klaim.laporan', fn ($q) => $q->where('user_id', $user->id))
            ->findOrFail($id);

        $isLocked = ! in_array($bast->status_bayar ?? 'pending', ['pending', 'gagal'], true)
            || ! empty($bast->nomor_resi)
            || $bast->waktu_serah_terima !== null;

        if ($isLocked) {
            return response()->json([
                'message' => 'Transaksi yang sudah dibayar, memiliki resi, atau telah diserahterimakan tidak dapat dihapus.',
            ], 422);
        }

        $bast->delete();

        return response()->json(['ok' => true]);
    }

    /**
     * Permanently delete the authenticated passenger account and its personal data.
     * DELETE /api/auth/account
     */
    public function deleteAccount(Request $request): JsonResponse
    {
        $user = $request->user();

        if (! $user || ! $user->isPenumpang()) {
            return response()->json([
                'message' => 'Penghapusan akun mandiri hanya tersedia untuk akun penumpang.',
            ], 403);
        }

        $ktpPaths = [];

        DB::transaction(function () use ($user, &$ktpPaths) {
            $claims = KlaimVerifikasi::whereHas('laporan', fn ($q) => $q->where('user_id', $user->id))->get();

            $temuanIds = $claims->pluck('barang_temuan_id')->filter()->unique()->values();
            if ($temuanIds->isNotEmpty()) {
                BarangTemuan::whereIn('id', $temuanIds)
                    ->where('status_simpan', 'Dalam Klaim')
                    ->update(['status_simpan' => 'Tersimpan']);
            }

            foreach ($claims as $claim) {
                if ($claim->bukti_tambahan && str_contains($claim->bukti_tambahan, '/ktp/')) {
                    $ktpPaths[] = 'ktp/' . basename($claim->bukti_tambahan);
                }
            }

            AuditLog::record(
                null,
                $user->name,
                'Hapus akun penumpang permanen',
                $user->email ?: ($user->phone ?: 'USER-' . $user->id),
                'Berhasil'
            );

            $user->delete();
        });

        foreach (array_unique($ktpPaths) as $path) {
            Storage::disk('local')->delete($path);
        }

        if ($request->hasHeader('X-Tab-Token')) {
            ResolveTabToken::revokeToken($request->header('X-Tab-Token'));
        } else {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
        }

        return response()->json(['ok' => true]);
    }

    private function mapUser(User $user): array
    {
        return [
            'name'    => explode(' ', $user->name)[0],
            'full'    => $user->name,
            'contact' => $user->email ?? $user->phone,
            'nik'     => $user->nik,
            'address' => $user->address,
        ];
    }
}
