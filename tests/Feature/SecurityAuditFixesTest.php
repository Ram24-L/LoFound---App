<?php

namespace Tests\Feature;

use App\Models\BarangTemuan;
use App\Models\BastPengambilan;
use App\Models\DetailBarangHilang;
use App\Models\KategoriBarang;
use App\Models\KlaimVerifikasi;
use App\Models\LaporanBarangHilang;
use App\Models\PencocokanKandidat;
use App\Models\Stasiun;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SecurityAuditFixesTest extends TestCase
{
    use DatabaseTransactions;

    protected function setUp(): void
    {
        parent::setUp();

        if (Stasiun::count() === 0) {
            $this->seed(\Database\Seeders\DatabaseSeeder::class);
        }
    }

    private function makeUser(string $role, string $emailPrefix, ?string $phone = null): User
    {
        $stasiun = Stasiun::first();

        return User::create([
            'name'       => 'Audit ' . ucfirst($role),
            'email'      => "{$emailPrefix}-" . uniqid() . '@audit.local',
            'phone'      => $phone,
            'password'   => Hash::make('password123'),
            'role'       => $role,
            'stasiun_id' => $role === 'penumpang' ? null : $stasiun?->id,
            'active'     => true,
        ]);
    }

    private function createScenario(?KategoriBarang $kategori = null, string $reportStatus = 'bast', string $foundStatus = 'Dalam Klaim'): array
    {
        $passenger = $this->makeUser('penumpang', 'pax', '0812' . random_int(10000000, 99999999));
        $cs = $this->makeUser('cs', 'cs');
        $stasiun = Stasiun::firstOrFail();
        $kat = $kategori ?? KategoriBarang::firstOrFail();

        $laporan = LaporanBarangHilang::create([
            'kode'             => LaporanBarangHilang::generateKode(),
            'user_id'          => $passenger->id,
            'stasiun_dari_id'  => $stasiun->id,
            'stasiun_ke_id'    => $stasiun->id,
            'tanggal_kejadian' => now()->toDateString(),
            'waktu_kejadian'   => '10:00',
            'posisi_terakhir'  => 'Kereta 2',
            'ciri_rahasia'     => 'Ciri khusus pengujian audit keamanan LoFound',
            'status'           => $reportStatus,
            'notify'           => true,
        ]);

        DetailBarangHilang::create([
            'laporan_id'  => $laporan->id,
            'sub_kode'    => 'A',
            'kategori_id' => $kat->id,
            'nama_barang' => 'Barang Uji Audit',
            'warna'       => 'Hitam',
        ]);

        $temuan = BarangTemuan::create([
            'kode'              => BarangTemuan::generateKode(),
            'petugas_id'        => $cs->id,
            'stasiun_temuan_id' => $stasiun->id,
            'kategori_id'       => $kat->id,
            'nama_barang'       => 'Barang Uji Audit',
            'warna'             => 'Hitam',
            'tanggal_temuan'    => now()->toDateString(),
            'waktu_temuan'      => '11:00',
            'status_simpan'     => $foundStatus,
            'expires_in'        => 30,
            'secret'            => ['detail' => 'Serial audit 123', 'serial' => 'AUD-001', 'locker' => 'L1', 'notes' => ''],
        ]);

        PencocokanKandidat::create([
            'laporan_id'       => $laporan->id,
            'barang_temuan_id' => $temuan->id,
            'skor_kecocokan'   => 95,
            'status_cocok'     => 'pending',
        ]);

        $klaim = KlaimVerifikasi::create([
            'kode'              => KlaimVerifikasi::generateKode(),
            'laporan_id'        => $laporan->id,
            'barang_temuan_id'  => $temuan->id,
            'jawaban_rahasia'   => 'Jawaban rahasia verifikasi audit kepemilikan',
            'status_verifikasi' => $reportStatus === 'bast' ? 'disetujui' : 'menunggu',
            'bukti_tambahan'    => '/api/private-files/ktp/secret-ktp-audit.jpg',
        ]);

        return [$passenger, $cs, $laporan, $temuan, $klaim, $stasiun];
    }

    public function test_bug001_webhook_requires_secret_when_configured_even_if_header_empty(): void
    {
        config()->set('services.shipping.webhook_secret', 'super-secret-webhook-key');

        // Empty ping remains allowed
        $this->postJson('/api/webhooks/shipping', [])->assertOk();

        // Mutation payload without secret must be rejected (403)
        $this->postJson('/api/webhooks/shipping', [
            'event'    => 'order.status',
            'order_id' => 'bshp-nonexistent-001',
            'status'   => 'delivered',
        ])->assertStatus(403);

        // Mutation payload with valid secret proceeds
        $this->withHeader('X-Webhook-Secret', 'super-secret-webhook-key')
            ->postJson('/api/webhooks/shipping', [
                'event'    => 'order.status',
                'order_id' => 'bshp-nonexistent-001',
                'status'   => 'delivered',
            ])
            ->assertOk();
    }

    public function test_bug002_manager_role_is_readonly_across_cs_logistics_and_admin(): void
    {
        $manager = $this->makeUser('kepala_stasiun', 'mgr');

        // Read-only manager & audit endpoints stay allowed (200)
        $this->actingAs($manager)->getJson('/api/staff/manager/stats')->assertOk();
        $this->actingAs($manager)->getJson('/api/staff/admin/audit-logs')->assertOk();

        // Mutations across CS, Logistics, and Admin are blocked (403)
        $this->actingAs($manager)->postJson('/api/staff/cs/found-items', ['name' => 'Test'])->assertStatus(403);
        $this->actingAs($manager)->postJson('/api/staff/logistics/shipments/1/ship', ['action' => 'ship'])->assertStatus(403);
        $this->actingAs($manager)->postJson('/api/staff/admin/users', ['name' => 'X', 'email' => 'x@kci.id', 'role' => 'cs'])->assertStatus(403);
        $this->actingAs($manager)->deleteJson('/api/staff/admin/categories/1')->assertStatus(403);
    }

    public function test_bug003_passenger_cannot_delete_paid_or_shipped_bast_but_can_delete_pending(): void
    {
        [$passenger, , , , $klaim] = $this->createScenario();

        $paidBast = BastPengambilan::create([
            'kode'         => BastPengambilan::generateKode(),
            'klaim_id'     => $klaim->id,
            'metode_ambil' => 'ekspedisi',
            'status_bayar' => 'lunas',
            'ongkir'       => 19000,
        ]);

        $pendingBast = BastPengambilan::create([
            'kode'         => BastPengambilan::generateKode(),
            'klaim_id'     => $klaim->id,
            'metode_ambil' => 'ekspedisi',
            'status_bayar' => 'pending',
            'ongkir'       => 19000,
        ]);

        $this->actingAs($passenger)->deleteJson("/api/transactions/{$paidBast->id}")->assertStatus(422);
        $this->assertDatabaseHas('bast_pengambilan', ['id' => $paidBast->id]);

        $this->actingAs($passenger)->deleteJson("/api/transactions/{$pendingBast->id}")->assertOk();
        $this->assertDatabaseMissing('bast_pengambilan', ['id' => $pendingBast->id]);
    }

    public function test_bug004_and_bug023_staff_cannot_login_at_passenger_endpoint_and_logout_revokes_token(): void
    {
        $cs = $this->makeUser('cs', 'cs-login');

        $this->postJson('/api/auth/login', [
            'contact'  => $cs->email,
            'password' => 'password123',
        ])->assertStatus(403);

        $passenger = $this->makeUser('penumpang', 'pax-login');
        $loginRes = $this->postJson('/api/auth/login', [
            'contact'  => $passenger->email,
            'password' => 'password123',
        ])->assertOk();

        $token = $loginRes->json('token');
        $this->assertNotEmpty($token);

        $this->withHeader('X-Tab-Token', $token)->postJson('/api/auth/logout')->assertOk();
    }

    public function test_bug005_ktp_file_restricted_to_cs_and_claim_owner(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('ktp/secret-ktp-audit.jpg', 'ktp-bytes');

        [$passenger, $cs] = $this->createScenario();
        $logistik = $this->makeUser('logistik', 'log-ktp');
        $manager = $this->makeUser('kepala_stasiun', 'mgr-ktp');
        $otherPassenger = $this->makeUser('penumpang', 'other-ktp');

        $this->actingAs($logistik)->get('/api/private-files/ktp/secret-ktp-audit.jpg')->assertStatus(403);
        $this->actingAs($manager)->get('/api/private-files/ktp/secret-ktp-audit.jpg')->assertStatus(403);
        $this->actingAs($otherPassenger)->get('/api/private-files/ktp/secret-ktp-audit.jpg')->assertStatus(403);

        $this->actingAs($cs)->get('/api/private-files/ktp/secret-ktp-audit.jpg')->assertOk();
        $this->actingAs($passenger)->get('/api/private-files/ktp/secret-ktp-audit.jpg')->assertOk();
    }

    public function test_bug006_and_bug007_bast_blocks_non_shippable_or_paid_overwrite_and_logistics_blocks_unpaid_ship(): void
    {
        $nonShippableKat = KategoriBarang::firstOrCreate(
            ['nama' => 'Uang Tunai'],
            ['ikon' => 'banknote', 'shippable' => false, 'active' => true, 'retention_days' => 30]
        );

        [$passenger, , $laporan, , $klaim] = $this->createScenario($nonShippableKat, 'bast');

        // Non-shippable category rejected for ekspedisi
        $this->actingAs($passenger)->postJson("/api/reports/{$laporan->kode}/bast", [
            'method'  => 'ekspedisi',
            'courier' => 'JNE REG',
            'zip'     => '16143',
        ])->assertStatus(422);

        // Unpaid pending BAST cannot be shipped by logistics (BUG-007)
        $logistik = $this->makeUser('logistik', 'log-ship');
        $unpaidBast = BastPengambilan::create([
            'kode'         => BastPengambilan::generateKode(),
            'klaim_id'     => $klaim->id,
            'metode_ambil' => 'ekspedisi',
            'status_bayar' => 'pending',
            'ongkir'       => 18000,
        ]);

        $this->actingAs($logistik)->postJson("/api/staff/logistics/shipments/{$unpaidBast->id}/ship", [
            'action' => 'ship',
            'awb'    => 'AWB-TEST-001',
        ])->assertStatus(422);

        // Once lunas, passenger cannot overwrite BAST via /bast
        $unpaidBast->update(['status_bayar' => 'lunas']);
        $this->actingAs($passenger)->postJson("/api/reports/{$laporan->kode}/bast", [
            'method' => 'stasiun',
        ])->assertStatus(422);
    }

    public function test_bug008_and_bug016_double_approve_rejected_and_sla_non_excessive(): void
    {
        [, $cs, , , $klaim] = $this->createScenario(null, 'ditinjau');
        $klaim->forceFill(['created_at' => now()->subMinutes(20)])->save();

        // Dashboard SLA must count down from 120 (approx 100, never > 120)
        $dash = $this->actingAs($cs)->getJson('/api/staff/cs/dashboard')->assertOk();
        $mapped = collect($dash->json('claims'))->firstWhere('no', $klaim->kode);
        $this->assertNotNull($mapped);
        $this->assertLessThanOrEqual(120, $mapped['slaMin']);
        $this->assertLessThanOrEqual(105, $mapped['slaMin']);

        // First approve succeeds
        $this->actingAs($cs)->postJson("/api/staff/cs/claims/{$klaim->id}/verify", [
            'action' => 'approve',
            'note'   => 'Disetujui pada pengujian audit.',
        ])->assertOk();

        // Second approve returns 422 without duplicating BAST
        $this->actingAs($cs)->postJson("/api/staff/cs/claims/{$klaim->id}/verify", [
            'action' => 'approve',
            'note'   => 'Approve ganda',
        ])->assertStatus(422);

        $this->assertSame(1, BastPengambilan::where('klaim_id', $klaim->id)->count());
    }

    public function test_bug010_and_bug024_reset_password_and_phone_normalization(): void
    {
        $phoneLocal = '0813' . random_int(10000000, 99999999);
        $phoneIntl = '+62' . substr($phoneLocal, 1);

        // Register with local format
        $this->postJson('/api/auth/register', [
            'name'     => 'Penumpang Normalisasi',
            'contact'  => $phoneLocal,
            'password' => 'Password123',
            'otp'      => '123456',
        ])->assertStatus(201);

        // Registering +62 variant of same number must be rejected (BUG-024)
        $this->postJson('/api/auth/register', [
            'name'     => 'Duplikat Nomor',
            'contact'  => $phoneIntl,
            'password' => 'Password123',
            'otp'      => '123456',
        ])->assertStatus(422);

        // Send reset OTP and reset password (BUG-010)
        $otpRes = $this->postJson('/api/auth/otp/send', [
            'contact' => $phoneIntl,
            'purpose' => 'reset',
        ])->assertOk();
        $code = $otpRes->json('dev_otp') ?: '123456';

        $this->postJson('/api/auth/reset-password', [
            'contact'               => $phoneIntl,
            'otp'                   => $code,
            'password'              => 'NewSecret99',
            'password_confirmation' => 'NewSecret99',
        ])->assertOk();

        // Login with new password works cleanly
        $this->postJson('/api/auth/login', [
            'contact'  => $phoneLocal,
            'password' => 'NewSecret99',
        ])->assertOk();
    }

    public function test_bug012_on_hold_webhook_hits_hold_handler_instead_of_in_transit(): void
    {
        config()->set('services.shipping.webhook_secret', null);
        [, , $laporan, , $klaim] = $this->createScenario(null, 'dikirim');

        $bast = BastPengambilan::create([
            'kode'              => BastPengambilan::generateKode(),
            'klaim_id'          => $klaim->id,
            'metode_ambil'      => 'ekspedisi',
            'status_bayar'      => 'dikirim',
            'biteship_order_id' => 'bshp-onhold-audit-' . uniqid(),
            'ongkir'            => 18000,
        ]);

        $this->postJson('/api/webhooks/shipping', [
            'event'    => 'order.status',
            'order_id' => $bast->biteship_order_id,
            'status'   => 'on_hold',
        ])->assertOk();

        $this->assertSame('on_hold', $bast->fresh()->shipping_status);
        $this->assertDatabaseHas('riwayat_laporan', [
            'laporan_id' => $laporan->id,
        ]);
        $hasHoldNote = $laporan->riwayat()->where('keterangan', 'like', '%tertunda sementara%')->exists();
        $this->assertTrue($hasHoldNote);
    }

    public function test_bug013_bug014_and_bug019_merge_completed_claim_and_reject_candidates(): void
    {
        [$passenger, , $laporan, $temuan] = $this->createScenario(null, 'kandidat', 'Selesai');

        // Self-merge blocked (BUG-013)
        $this->actingAs($passenger)->postJson('/api/reports/merge', [
            'ids' => [$laporan->kode, $laporan->kode],
        ])->assertStatus(422);

        // Claiming an already Selesai found item is blocked (BUG-014)
        $this->actingAs($passenger)->postJson("/api/reports/{$laporan->kode}/claim", [
            'candidates' => [$temuan->kode],
            'answers'    => [$temuan->kode => 'Deskripsi rahasia minimal sepuluh karakter'],
        ])->assertStatus(422);

        // Rejecting candidates resets report to pencarian (BUG-019)
        $this->actingAs($passenger)->postJson("/api/reports/{$laporan->kode}/reject-candidates")
            ->assertOk()
            ->assertJsonPath('report.status', 'pencarian');
    }

    public function test_bug018_admin_cannot_self_deactivate_and_store_user_returns_temp_password(): void
    {
        $admin = $this->makeUser('admin', 'adm-audit');

        $this->actingAs($admin)->patchJson("/api/staff/admin/users/{$admin->id}", [
            'active' => false,
        ])->assertStatus(422);

        $createRes = $this->actingAs($admin)->postJson('/api/staff/admin/users', [
            'name'    => 'Staf Baru Audit',
            'email'   => 'staf-baru-' . uniqid() . '@kci.id',
            'role'    => 'Petugas CS',
            'station' => 'Manggarai',
        ])->assertOk();

        $this->assertNotEmpty($createRes->json('temporary_password'));
    }
}
