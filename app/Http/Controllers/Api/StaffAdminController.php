<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\KategoriBarang;
use App\Models\Stasiun;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class StaffAdminController extends Controller
{
    /**
     * GET /api/staff/admin/users
     */
    public function users()
    {
        $roleLabels = [
            'cs'             => 'Petugas CS',
            'logistik'       => 'Petugas Logistik',
            'admin'          => 'Administrator Sistem',
            'kepala_stasiun' => 'Kepala Stasiun',
        ];

        $users = User::with('stasiun')
            ->where('role', '!=', 'penumpang')
            ->orderBy('id')
            ->get()
            ->map(function ($u) use ($roleLabels) {
                return [
                    'id'      => $u->id,
                    'name'    => $u->name,
                    'email'   => $u->email,
                    'role'    => $roleLabels[$u->role] ?? $u->role,
                    'station' => $u->stasiun?->nama ?? 'Pusat',
                    'active'  => (bool) ($u->active ?? true),
                ];
            });

        return response()->json($users);
    }

    /**
     * PATCH /api/staff/admin/users/{id}
     */
    public function updateUser(Request $request, int $id)
    {
        $request->validate([
            'active'  => 'sometimes|boolean',
            'name'    => 'sometimes|string|max:100',
            'station' => 'nullable|string|max:100',
        ]);

        $user = User::findOrFail($id);

        if ($user->id === $request->user()->id && $request->has('active') && ! $request->boolean('active')) {
            return response()->json([
                'message' => 'Tidak dapat menonaktifkan akun administrator Anda sendiri.',
            ], 422);
        }

        if ($request->has('active')) {
            $user->active = $request->boolean('active');
            $act = $user->active ? 'Aktifkan staf' : 'Nonaktifkan staf';
            AuditLog::record($request->user()->id, $request->user()->name . ' (Admin)', $act, $user->email);
        }

        if ($request->filled('name')) {
            $user->name = $request->input('name');
        }

        if ($request->filled('station')) {
            if ($request->station === 'Pusat') {
                $user->stasiun_id = null;
            } else {
                $st = Stasiun::where('nama', $request->station)->first();
                if ($st) {
                    $user->stasiun_id = $st->id;
                }
            }
        }

        $user->save();

        return response()->json(['ok' => true]);
    }

    /**
     * POST /api/staff/admin/users
     */
    public function storeUser(Request $request)
    {
        $request->validate([
            'name'     => 'required|string|max:100',
            'email'    => 'required|email|unique:users,email',
            'role'     => 'required|string',
            'station'  => 'nullable|string',
            'password' => 'nullable|string|min:8',
        ]);

        $roleDbMap = [
            'Petugas CS'           => 'cs',
            'Petugas Logistik'     => 'logistik',
            'Administrator Sistem' => 'admin',
            'Kepala Stasiun'       => 'kepala_stasiun',
            'cs'                   => 'cs',
            'logistik'             => 'logistik',
            'admin'                => 'admin',
            'kepala_stasiun'       => 'kepala_stasiun',
            'manager'              => 'kepala_stasiun',
        ];

        $stasiun = null;
        if ($request->station && $request->station !== 'Pusat') {
            $stasiun = Stasiun::where('nama', $request->station)->first();
        }

        $initialPassword = $request->filled('password')
            ? (string) $request->input('password')
            : \Illuminate\Support\Str::random(12);

        $user = User::create([
            'name'       => $request->name,
            'email'      => strtolower($request->email),
            'password'   => Hash::make($initialPassword),
            'role'       => $roleDbMap[$request->role] ?? 'cs',
            'stasiun_id' => $stasiun?->id,
        ]);

        AuditLog::record($request->user()->id, $request->user()->name . ' (Admin)', 'Tambah staf baru', "{$user->name} • {$user->email}");

        return response()->json([
            'user' => [
                'id'      => $user->id,
                'name'    => $user->name,
                'email'   => $user->email,
                'role'    => $request->role,
                'station' => $stasiun?->nama ?? 'Pusat',
                'active'  => true,
            ],
            'temporary_password' => $request->filled('password') ? null : $initialPassword,
        ]);
    }

    /**
     * GET /api/staff/admin/categories
     */
    public function categories()
    {
        $cats = KategoriBarang::withCount('detailBarangHilang')
            ->orderBy('id')
            ->get()
            ->map(function ($c) {
                return [
                    'id'        => $c->id,
                    'name'      => $c->nama,
                    'icon'      => $c->ikon ?: $c->nama,
                    'retention' => $c->retention_days ?? 30,
                    'shippable' => (bool) ($c->shippable ?? true),
                    'active'    => (bool) ($c->active ?? true),
                    'used'      => $c->detail_barang_hilang_count,
                ];
            });

        return response()->json($cats);
    }

    /**
     * POST /api/staff/admin/categories
     */
    public function storeCategory(Request $request)
    {
        $request->validate([
            'name'      => 'required|string|unique:kategori_barang,nama',
            'retention' => 'nullable|integer',
            'shippable' => 'nullable|boolean',
        ]);

        $cat = KategoriBarang::create([
            'nama'           => $request->name,
            'ikon'           => 'package',
            'retention_days' => $request->retention ?? 30,
            'shippable'      => $request->boolean('shippable', true),
        ]);

        AuditLog::record($request->user()->id, $request->user()->name . ' (Admin)', 'Tambah kategori', $cat->nama);

        return response()->json([
            'category' => [
                'id'        => $cat->id,
                'name'      => $cat->nama,
                'icon'      => 'Lainnya',
                'retention' => $cat->retention_days,
                'shippable' => $cat->shippable,
                'active'    => true,
                'used'      => 0,
            ],
        ]);
    }

    /**
     * PATCH /api/staff/admin/categories/{id}
     */
    public function updateCategory(Request $request, int $id)
    {
        $cat = KategoriBarang::findOrFail($id);

        if ($request->has('retention')) {
            $old = $cat->retention_days;
            $cat->retention_days = $request->retention;
            AuditLog::record($request->user()->id, $request->user()->name . ' (Admin)', 'Ubah retention_days', "{$cat->nama} ({$old} → {$cat->retention_days})");
        }
        if ($request->has('shippable')) {
            $cat->shippable = $request->boolean('shippable');
        }
        if ($request->has('active')) {
            $cat->active = $request->boolean('active');
        }
        if ($request->filled('icon')) {
            $cat->ikon = $request->input('icon');
        }
        $cat->save();

        return response()->json(['ok' => true]);
    }

    /**
     * DELETE /api/staff/admin/categories/{id}
     */
    public function deleteCategory(Request $request, int $id)
    {
        $cat = KategoriBarang::findOrFail($id);
        $name = $cat->nama;

        try {
            $cat->delete();
            AuditLog::record($request->user()->id, $request->user()->name . ' (Admin)', 'Hapus kategori', $name);
            return response()->json(['deleted' => true]);
        } catch (\Exception) {
            $cat->update(['active' => false]);
            AuditLog::record($request->user()->id, $request->user()->name . ' (Admin)', 'Nonaktifkan kategori (terpakai)', $name);
            return response()->json(['deleted' => false, 'deactivated' => true]);
        }
    }

    /**
     * GET /api/staff/admin/stations
     */
    public function stations()
    {
        $st = Stasiun::orderBy('id')->get()->map(fn ($s) => $this->mapStation($s));

        return response()->json($st);
    }

    /**
     * POST /api/staff/admin/stations
     */
    public function storeStation(Request $request)
    {
        $request->validate([
            'code'        => 'required|string|max:10|unique:stasiun,kode',
            'name'        => 'required|string|max:100',
            'line'        => 'required|string|max:100',
            'hours'       => 'nullable|string|max:30',
            'address'     => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|regex:/^\d{5}$/',
            'phone'       => 'nullable|string|max:30',
        ]);

        $s = Stasiun::create([
            'kode'          => strtoupper(trim($request->code)),
            'nama'          => trim($request->name),
            'lin'           => trim($request->line),
            'jam_layanan'   => $request->input('hours') ?: '04:00–24:00',
            'alamat_posko'  => $request->filled('address') ? trim((string) $request->input('address')) : null,
            'kode_pos'      => $request->filled('postal_code') ? trim((string) $request->input('postal_code')) : null,
            'telepon_posko' => $request->filled('phone') ? trim((string) $request->input('phone')) : null,
            'active'        => $request->boolean('active', true),
        ]);

        AuditLog::record($request->user()->id, $request->user()->name . ' (Admin)', 'Tambah stasiun baru', "{$s->kode} • St. {$s->nama}");

        return response()->json(['station' => $this->mapStation($s)]);
    }

    /**
     * PATCH /api/staff/admin/stations/{id}
     */
    public function updateStation(Request $request, int $id)
    {
        $request->validate([
            'code'        => 'nullable|string|max:10',
            'name'        => 'nullable|string|max:100',
            'line'        => 'nullable|string|max:100',
            'hours'       => 'nullable|string|max:30',
            'address'     => 'nullable|string|max:255',
            'postal_code' => 'nullable|string|regex:/^\d{5}$/',
            'phone'       => 'nullable|string|max:30',
        ]);

        $s = Stasiun::findOrFail($id);

        if ($request->filled('code')) {
            $s->kode = strtoupper(trim($request->code));
        }
        if ($request->filled('name')) {
            $s->nama = trim($request->name);
        }
        if ($request->filled('line')) {
            $s->lin = trim($request->line);
        }
        if ($request->filled('hours')) {
            $s->jam_layanan = trim($request->hours);
        }
        if ($request->exists('address')) {
            $s->alamat_posko = $request->filled('address') ? trim((string) $request->input('address')) : null;
        }
        if ($request->exists('postal_code')) {
            $s->kode_pos = $request->filled('postal_code') ? trim((string) $request->input('postal_code')) : null;
        }
        if ($request->exists('phone')) {
            $s->telepon_posko = $request->filled('phone') ? trim((string) $request->input('phone')) : null;
        }
        if ($request->has('active')) {
            $s->active = $request->boolean('active');
        }
        $s->save();

        AuditLog::record($request->user()->id, $request->user()->name . ' (Admin)', 'Ubah data stasiun', "{$s->kode} • St. {$s->nama}");

        return response()->json(['station' => $this->mapStation($s)]);
    }

    private function mapStation(Stasiun $s): array
    {
        return [
            'id'          => $s->id,
            'code'        => $s->kode,
            'name'        => $s->nama,
            'line'        => $s->lin,
            'hours'       => $s->jam_layanan ?? '04:00–24:00',
            'address'     => $s->alamat_posko,
            'postal_code' => $s->kode_pos,
            'phone'       => $s->telepon_posko,
            'active'      => (bool) ($s->active ?? true),
        ];
    }

    /**
     * DELETE /api/staff/admin/stations/{id}
     */
    public function deleteStation(Request $request, int $id)
    {
        $s = Stasiun::findOrFail($id);
        $code = $s->kode;
        $name = $s->nama;

        try {
            $s->delete();
            AuditLog::record($request->user()->id, $request->user()->name . ' (Admin)', 'Hapus stasiun', "{$code} • St. {$name}");
            return response()->json(['deleted' => true]);
        } catch (\Exception) {
            // If referenced by foreign keys, hide/deactivate instead
            $s->update(['active' => false]);
            AuditLog::record($request->user()->id, $request->user()->name . ' (Admin)', 'Nonaktifkan stasiun (terpakai)', "{$code} • St. {$name}");
            return response()->json(['deleted' => false, 'deactivated' => true]);
        }
    }

    /**
     * GET /api/staff/admin/audit-logs
     */
    public function auditLogs(Request $request)
    {
        $actor = $request->input('actor', 'Semua');
        $q = $request->input('q', '');

        $query = AuditLog::orderByDesc('created_at');

        if ($actor !== 'Semua') {
            $query->where('who', 'ilike', "%{$actor}%");
        }

        if ($q) {
            $query->where(function ($qb) use ($q) {
                $qb->where('act', 'ilike', "%{$q}%")
                   ->orWhere('obj', 'ilike', "%{$q}%")
                   ->orWhere('who', 'ilike', "%{$q}%");
            });
        }

        $logs = $query->limit(100)->get()->map(function ($l) {
            return [
                'id'  => $l->id,
                't'   => $l->created_at->format('j M, H:i'),
                'who' => $l->who,
                'act' => $l->act,
                'obj' => $l->obj,
                'res' => $l->res,
            ];
        });

        return response()->json($logs);
    }
}
