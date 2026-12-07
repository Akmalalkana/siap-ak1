<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Desa;
use App\Models\Jurusan;
use App\Models\Kabupaten;
use App\Models\Kecamatan;
use App\Models\Kelurahan;
use App\Models\Pekerja;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class SipentakerTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/dashboard')->assertRedirect('/login');
        $this->get('/pekerja')->assertRedirect('/login');

        $this->get('/login')
            ->assertOk()
            ->assertSee('SIAP-AK1')
            ->assertSee('Sistem Aplikasi Pelayanan Kartu AK/I');
    }

    public function test_user_can_login_and_legacy_md5_password_auto_upgrades(): void
    {
        $user = User::factory()->create([
            'username' => 'legacy_user',
            'password' => Hash::make('temp'),
        ]);

        DB::table('user')->where('id', $user->id)->update([
            'password' => md5('rahasia123'),
        ]);

        $response = $this->post('/login', [
            'username' => 'legacy_user',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($user);

        $user->refresh();
        $this->assertNotEquals(md5('rahasia123'), $user->password);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
    }

    public function test_login_is_rate_limited_after_five_failed_attempts(): void
    {
        User::factory()->create([
            'username' => 'tester',
            'password' => Hash::make('correct-password'),
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post('/login', [
                'username' => 'tester',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('username');
        }

        $response = $this->post('/login', [
            'username' => 'tester',
            'password' => 'correct-password',
        ]);

        $response->assertSessionHasErrors('username');
        $this->assertGuest();
    }

    public function test_rbac_blocks_pegawai_from_admin_routes_and_allows_admin(): void
    {
        $pegawai = User::factory()->create(['status' => UserRole::Pegawai]);
        $admin = User::factory()->admin()->create();

        $this->actingAs($pegawai)->get('/admin/users')->assertForbidden();
        $this->actingAs($pegawai)->get('/admin/backup')->assertForbidden();
        $this->actingAs($pegawai)->post('/admin/backup/download')->assertForbidden();

        $this->actingAs($admin)->get('/admin/users')->assertOk();
        $this->actingAs($admin)->get('/admin/backup')->assertOk();

        $this->actingAs($admin)->get('/dashboard')
            ->assertOk()
            ->assertSee('SIAP-AK1')
            ->assertSee('Sistem Aplikasi Pelayanan Kartu AK/I')
            ->assertDontSee('Framework')
            ->assertDontSee('PHP Runtime')
            ->assertDontSee('UI Engine')
            ->assertDontSee('Laravel 13')
            ->assertDontSee('Tailwind CSS');

        // Admin cannot delete own account
        $this->actingAs($admin)
            ->delete("/admin/users/{$admin->id}")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('user', ['id' => $admin->id]);
    }

    public function test_pekerja_crud_sequential_nomor_pdf_and_excel_export(): void
    {
        $admin = User::factory()->admin()->create();
        $kab = Kabupaten::create(['nama' => 'Kotabaru']);
        $kec = Kecamatan::create(['id_kabupaten' => $kab->id, 'nama' => 'Pulau Laut Utara']);
        $desa = Desa::create(['id_kabupaten' => $kab->id, 'id_kecamatan' => $kec->id, 'nama' => 'Dirgahayu']);
        $kel = Kelurahan::create(['id_kabupaten' => $kab->id, 'id_kecamatan' => $kec->id, 'nama' => 'Kotabaru Tengah']);
        $jurS1 = Jurusan::create(['pendidikan' => 'S1', 'nama' => 'Teknik Informatika']);

        $payload = [
            'nik' => '6302010101990001',
            'nama' => 'Budi Santoso',
            'telpon' => '081234567890',
            'tempat' => 'Kotabaru',
            'tanggal_lahir' => '1999-01-01',
            'jenis_kelamin' => 'Laki-laki',
            'status_perkawinan' => 'Belum Kawin',
            'agama' => 'Islam',
            'kabupaten_id' => $kab->id,
            'kecamatan_id' => $kec->id,
            'desa_id' => $desa->id,
            'kelurahan_id' => $kel->id,
            'alamat' => 'Jl. Veteran No. 10',
            'pendidikan' => 'S1',
            'id_jurusan' => $jurS1->id,
            'tahun_lulus' => '2024',
            'keterampilan1' => 'Pemrograman Web',
            'keterampilan2' => 'Jaringan Komputer',
            'keterampilan3' => 'Administrasi Perkantoran',
            'penempatan' => 'Dalam Negeri',
            'jabatan' => 'Staff IT',
        ];

        $this->actingAs($admin)->postJson('/pekerja', $payload)->assertCreated();
        $this->actingAs($admin)->postJson('/pekerja', [
            ...$payload,
            'nik' => '6302010101990002',
            'nama' => 'Siti Aminah',
            'jenis_kelamin' => 'Perempuan',
        ])->assertCreated();

        $pekerjas = Pekerja::query()->orderBy('id')->get();
        $this->assertCount(2, $pekerjas);
        $this->assertStringEndsWith('/0001', $pekerjas[0]->nomor);
        $this->assertStringEndsWith('/0002', $pekerjas[1]->nomor);
        $this->assertStringStartsWith('500.15.8/', $pekerjas[0]->nomor);

        // Cascading Wilayah API
        $this->actingAs($admin)
            ->getJson("/api/wilayah/kecamatan?kabupaten_id={$kab->id}")
            ->assertOk()
            ->assertJsonPath('data.0.nama', 'Pulau Laut Utara');

        // Cetak Kartu AK/I PDF
        $pdfResponse = $this->actingAs($admin)->get("/pekerja/{$pekerjas[0]->id}/cetak-kartu");
        $pdfResponse->assertOk();
        $this->assertStringContainsString('application/pdf', (string) $pdfResponse->headers->get('Content-Type'));

        // Laporan & Native XLSX Export (via AJAX POST)
        $this->actingAs($admin)
            ->postJson('/laporan/filter', [
                'jenis' => 'tanggal',
                'tgl_awal' => now()->format('Y-m-d'),
                'tgl_akhir' => now()->format('Y-m-d'),
                'pendidikan' => ['S1'],
                'jk' => 'Laki-laki',
            ])
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Budi Santoso')
            ->assertJsonPath('data.0.nama_kabupaten', 'Kotabaru')
            ->assertJsonPath('data.0.nama_kecamatan', 'Pulau Laut Utara')
            ->assertJsonPath('data.0.nama_kelurahan', 'Kotabaru Tengah')
            ->assertJsonPath('data.0.nama_desa', 'Dirgahayu');

        $excelResponse = $this->actingAs($admin)->post('/laporan/export-excel', [
            'jenis' => 'tanggal',
            'tgl_awal' => now()->format('Y-m-d'),
            'tgl_akhir' => now()->format('Y-m-d'),
            'pendidikan' => 'S1',
        ]);
        $excelResponse->assertOk();
        $this->assertStringContainsString(
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            (string) $excelResponse->headers->get('Content-Type')
        );

        // Backup SQL Download
        $backupResponse = $this->actingAs($admin)->post('/admin/backup/download');
        $backupResponse->assertOk();
        $this->assertStringContainsString('application/sql', (string) $backupResponse->headers->get('Content-Type'));
    }

    public function test_pekerja_filters_manual_ttl_and_laporan_defaults_with_10_pagination(): void
    {
        $admin = User::factory()->admin()->create();
        $kab = Kabupaten::create(['nama' => 'Kotabaru']);
        $kec = Kecamatan::create(['id_kabupaten' => $kab->id, 'nama' => 'Pulau Laut Sigam']);
        $desa = Desa::create(['id_kabupaten' => $kab->id, 'id_kecamatan' => $kec->id, 'nama' => 'Sigam']);
        $kel = Kelurahan::create(['id_kabupaten' => $kab->id, 'id_kecamatan' => $kec->id, 'nama' => 'Kotabaru Hulu']);

        // 1. Pekerja page: no "Semua Waktu", has manual TTL hint & readonly pickers
        $pekerjaPage = $this->actingAs($admin)->get('/pekerja');
        $pekerjaPage->assertOk()
            ->assertDontSee('Semua Waktu')
            ->assertSee('(Tgl-Bln-Thn, cth: 31-01-2026)')
            ->assertSee('sipentakerDatePicker')
            ->assertSee('sipentakerMonthPicker');

        // 2. Manual tanggal_lahir in dd-mm-yyyy format -> stored as Y-m-d and returned as d-m-Y
        $createRes = $this->actingAs($admin)->postJson('/pekerja', [
            'nik' => '6302013101000001',
            'nama' => 'Ahmad Fauzi',
            'tempat' => 'Kotabaru',
            'tanggal_lahir' => '31-01-2000',
            'jenis_kelamin' => 'Laki-laki',
            'kabupaten_id' => $kab->id,
            'kecamatan_id' => $kec->id,
            'desa_id' => $desa->id,
            'kelurahan_id' => $kel->id,
        ]);
        $createRes->assertCreated();
        $createdId = $createRes->json('data.id');

        $this->assertDatabaseHas('pekerja', [
            'id' => $createdId,
            'tl' => '2000-01-31',
        ]);

        $this->actingAs($admin)
            ->getJson("/pekerja/{$createdId}")
            ->assertOk()
            ->assertJsonPath('tanggal_lahir', '31-01-2000')
            ->assertJsonPath('kecamatan_id', (string) $kec->id)
            ->assertJsonPath('desa_id', (string) $desa->id)
            ->assertJsonPath('kelurahan_id', (string) $kel->id);

        // Invalid manual calendar date (31 Feb) is rejected
        $this->actingAs($admin)->postJson('/pekerja', [
            'nik' => '6302013101000099',
            'nama' => 'Invalid Date',
            'tanggal_lahir' => '31-02-2000',
            'jenis_kelamin' => 'Laki-laki',
            'kabupaten_id' => $kab->id,
            'kecamatan_id' => $kec->id,
        ])->assertUnprocessable();

        // 3. Month filter & 10-row pagination on Pekerja via AJAX POST (/pekerja/filter)
        $currentMonth = now()->format('Y-m');
        $filterMonthRes = $this->actingAs($admin)->postJson('/pekerja/filter', [
            'jenis_filter' => 'bulan',
            'isi_filter' => $currentMonth,
            'page' => 1,
        ]);
        $filterMonthRes->assertOk()
            ->assertJsonPath('meta.per_page', 10)
            ->assertJsonPath('data.0.nama', 'Ahmad Fauzi');

        // AJAX POST detail, simpan (update), and hapus without exposing params in URL
        $this->actingAs($admin)->postJson('/pekerja/detail', ['id' => $createdId])
            ->assertOk()
            ->assertJsonPath('nama', 'Ahmad Fauzi');

        $this->actingAs($admin)->postJson('/pekerja/simpan', [
            'id' => $createdId,
            'nik' => '6302013101000001',
            'nama' => 'Ahmad Fauzi Updated',
            'tempat' => 'Kotabaru',
            'tanggal_lahir' => '31-01-2000',
            'jenis_kelamin' => 'Laki-laki',
            'kabupaten_id' => $kab->id,
            'kecamatan_id' => $kec->id,
        ])->assertOk()->assertJsonPath('data.nama', 'Ahmad Fauzi Updated');

        // 4. Laporan defaults to today's date range and 10 rows per pagination
        Pekerja::create([
            'nomor' => '500.15.8/010125/0001',
            'tanggal' => '2025-01-01 08:00:00',
            'nik' => '6302000000000000',
            'nama' => 'Pekerja Tahun Lalu',
            'jk' => 'Laki-laki',
            'id_kabupaten' => $kab->id,
            'id_kecamatan' => $kec->id,
        ]);

        for ($i = 1; $i <= 11; $i++) {
            Pekerja::create([
                'nomor' => sprintf('500.15.8/071226/9%03d', $i),
                'tanggal' => now()->format('Y-m-d H:i:s'),
                'nik' => sprintf('630299999999%04d', $i),
                'nama' => "Pendaftar Hari Ini {$i}",
                'jk' => 'Laki-laki',
                'id_kabupaten' => $kab->id,
                'id_kecamatan' => $kec->id,
            ]);
        }

        // Verify Pekerja AJAX POST pagination returns 10 rows on page 1 and 2 rows on page 2
        $pekerjaPage1 = $this->actingAs($admin)->postJson('/pekerja/filter', [
            'jenis_filter' => 'tanggal',
            'isi_filter' => now()->format('Y-m-d'),
            'page' => 1,
        ])->assertOk();
        $this->assertCount(10, $pekerjaPage1->json('data'));
        $this->assertEquals(12, $pekerjaPage1->json('meta.total'));

        $pekerjaPage2 = $this->actingAs($admin)->postJson('/pekerja/filter', [
            'jenis_filter' => 'tanggal',
            'isi_filter' => now()->format('Y-m-d'),
            'page' => 2,
        ])->assertOk();
        $this->assertCount(2, $pekerjaPage2->json('data'));

        // Default /laporan shows today's records (12 total) paginated at 10 per page, excluding 2025 record, with all 12 legacy columns
        $laporanPage1 = $this->actingAs($admin)->get('/laporan');
        $laporanPage1->assertOk()
            ->assertDontSee('Pekerja Tahun Lalu')
            ->assertSeeInOrder([
                'No', 'Nomor', 'NIK', 'Nama', 'TTL', 'Pendidikan',
                'Kabupaten', 'Kecamatan', 'Kelurahan', 'Desa', 'Alamat', 'Aksi',
            ]);

        $paginator = $laporanPage1->viewData('pekerjas');
        $this->assertEquals(12, $paginator->total());
        $this->assertEquals(10, $paginator->perPage());
        $this->assertCount(10, $paginator->items());

        // Verify Laporan AJAX POST pagination page 2 returns remaining 2 records
        $laporanAjaxPage2 = $this->actingAs($admin)->postJson('/laporan/filter', [
            'jenis' => 'tanggal',
            'tgl_awal' => now()->format('Y-m-d'),
            'tgl_akhir' => now()->format('Y-m-d'),
            'page' => 2,
        ])->assertOk();
        $this->assertCount(2, $laporanAjaxPage2->json('data'));
        $this->assertEquals(12, $laporanAjaxPage2->json('meta.total'));

        // AJAX POST hapus
        $this->actingAs($admin)->postJson('/pekerja/hapus', ['id' => $createdId])->assertOk();
        $this->assertDatabaseMissing('pekerja', ['id' => $createdId]);
    }

    public function test_laporan_keterampilan_options_filtered_by_pendidikan_and_multiselect_comma_safe(): void
    {
        $admin = User::factory()->admin()->create();
        $kab = Kabupaten::create(['nama' => 'Kotabaru']);
        $kec = Kecamatan::create(['id_kabupaten' => $kab->id, 'nama' => 'Pulau Laut Utara']);
        $today = now()->format('Y-m-d H:i:s');

        Pekerja::create([
            'nomor' => '500.15.8/071226/0001',
            'tanggal' => $today,
            'nik' => '6302000000000101',
            'nama' => 'Pekerja SMA Satu',
            'jk' => 'Laki-laki',
            'pendidikan' => 'SMA',
            'keterampilan1' => '  OPERATOR EXCAVATOR  ',
            'keterampilan2' => 'DRIVER DUMP TRUCK',
            'keterampilan3' => '-',
            'id_kabupaten' => $kab->id,
            'id_kecamatan' => $kec->id,
        ]);

        Pekerja::create([
            'nomor' => '500.15.8/071226/0002',
            'tanggal' => $today,
            'nik' => '6302000000000102',
            'nama' => 'Pekerja SMA Dua',
            'jk' => 'Perempuan',
            'pendidikan' => 'SMA',
            'keterampilan1' => 'MS. WORD, EXCEL, POWERPOINT',
            'keterampilan2' => '',
            'keterampilan3' => 'BAHASA INGGRIS',
            'id_kabupaten' => $kab->id,
            'id_kecamatan' => $kec->id,
        ]);

        Pekerja::create([
            'nomor' => '500.15.8/071226/0003',
            'tanggal' => $today,
            'nik' => '6302000000000103',
            'nama' => 'Pekerja S1 Satu',
            'jk' => 'Laki-laki',
            'pendidikan' => 'S1',
            'keterampilan1' => 'WEB DEVELOPMENT LARAVEL',
            'keterampilan2' => 'DATA ANALYST',
            'keterampilan3' => 'MANAJEMEN PROYEK',
            'id_kabupaten' => $kab->id,
            'id_kecamatan' => $kec->id,
        ]);

        // 1. Empty pendidikan returns empty options
        $this->actingAs($admin)
            ->postJson('/laporan/keterampilan-options', ['pendidikan' => []])
            ->assertOk()
            ->assertExactJson(['jurusans' => [], 'ket1' => [], 'ket2' => [], 'ket3' => []]);

        // 2. Selecting SMA returns only trimmed non-empty SMA skills (not S1 skills, not '-')
        $smaOpts = $this->actingAs($admin)
            ->postJson('/laporan/keterampilan-options', ['pendidikan' => ['SMA']])
            ->assertOk();
        $this->assertEquals(['MS. WORD, EXCEL, POWERPOINT', 'OPERATOR EXCAVATOR'], $smaOpts->json('ket1'));
        $this->assertEquals(['DRIVER DUMP TRUCK'], $smaOpts->json('ket2'));
        $this->assertEquals(['BAHASA INGGRIS'], $smaOpts->json('ket3'));

        // 3. Multi-select ket1 filter handles comma-containing strings & trimmed database rows
        $filtered = $this->actingAs($admin)
            ->postJson('/laporan/filter', [
                'jenis' => 'tanggal',
                'tgl_awal' => now()->format('Y-m-d'),
                'tgl_akhir' => now()->format('Y-m-d'),
                'pendidikan' => ['SMA', 'S1'],
                'ket1' => ['MS. WORD, EXCEL, POWERPOINT', 'OPERATOR EXCAVATOR'],
            ])
            ->assertOk();
        $this->assertEquals(2, $filtered->json('meta.total'));

        // 4. POST Excel export with array ket1[] containing commas succeeds cleanly
        $this->actingAs($admin)
            ->post('/laporan/export-excel', [
                'jenis' => 'tanggal',
                'tgl_awal' => now()->format('Y-m-d'),
                'tgl_akhir' => now()->format('Y-m-d'),
                'pendidikan' => ['SMA'],
                'ket1' => ['MS. WORD, EXCEL, POWERPOINT'],
            ])
            ->assertOk();
    }

    public function test_master_jurusan_crud_validation_and_laporan_jurusan_filter(): void
    {
        $admin = User::factory()->admin()->create();
        $kab = Kabupaten::create(['nama' => 'Kotabaru']);
        $kec = Kecamatan::create(['id_kabupaten' => $kab->id, 'nama' => 'Pulau Laut Utara']);

        // 1. Create Master Jurusan via /jurusan
        $this->actingAs($admin)->post('/jurusan', [
            'pendidikan' => 'SMK',
            'nama' => 'TEKNIK PENGELASAN',
            'ket' => 'Kejuruan Las',
        ])->assertRedirect();

        $this->actingAs($admin)->post('/jurusan', [
            'pendidikan' => 'SMA',
            'nama' => 'IPA',
        ])->assertRedirect();

        $jurSmk = Jurusan::where('pendidikan', 'SMK')->where('nama', 'TEKNIK PENGELASAN')->firstOrFail();
        $jurSma = Jurusan::where('pendidikan', 'SMA')->where('nama', 'IPA')->firstOrFail();

        // 2. Reject mismatched pendidikan + id_jurusan on Pekerja
        $this->actingAs($admin)->postJson('/pekerja/simpan', [
            'nik' => '6302010101009991',
            'nama' => 'Mismatch Jurusan',
            'jenis_kelamin' => 'Laki-laki',
            'kabupaten_id' => $kab->id,
            'kecamatan_id' => $kec->id,
            'pendidikan' => 'SMA',
            'id_jurusan' => $jurSmk->id,
        ])->assertUnprocessable();

        // 3. Accept matching pendidikan + id_jurusan
        $created = $this->actingAs($admin)->postJson('/pekerja/simpan', [
            'nik' => '6302010101009992',
            'nama' => 'Rudi Pengelasan',
            'jenis_kelamin' => 'Laki-laki',
            'kabupaten_id' => $kab->id,
            'kecamatan_id' => $kec->id,
            'pendidikan' => 'SMK',
            'id_jurusan' => $jurSmk->id,
        ])->assertCreated();

        $pekerjaId = $created->json('data.id');

        $this->actingAs($admin)->postJson('/pekerja/detail', ['id' => $pekerjaId])
            ->assertOk()
            ->assertJsonPath('id_jurusan', (string) $jurSmk->id)
            ->assertJsonPath('nama_jurusan', 'TEKNIK PENGELASAN');

        // 4. Delete protection when Jurusan is used by Pekerja
        $this->actingAs($admin)->delete("/jurusan/{$jurSmk->id}")
            ->assertRedirect()
            ->assertSessionHas('error');
        $this->assertDatabaseHas('jurusan', ['id' => $jurSmk->id]);

        // Unused Jurusan can be deleted after testing filter
        $optsRes = $this->actingAs($admin)
            ->postJson('/laporan/keterampilan-options', ['pendidikan' => ['SMK']])
            ->assertOk();
        $this->assertCount(1, $optsRes->json('jurusans'));
        $this->assertEquals('TEKNIK PENGELASAN', $optsRes->json('jurusans.0.nama'));

        // 5. Laporan filter by jurusan_ids
        $this->actingAs($admin)->postJson('/laporan/filter', [
            'jenis' => 'tanggal',
            'tgl_awal' => now()->format('Y-m-d'),
            'tgl_akhir' => now()->format('Y-m-d'),
            'pendidikan' => ['SMK', 'SMA'],
            'jurusan_ids' => [$jurSmk->id],
        ])->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.nama', 'Rudi Pengelasan')
            ->assertJsonPath('data.0.nama_jurusan', 'TEKNIK PENGELASAN');

        $this->actingAs($admin)->delete("/jurusan/{$jurSma->id}")->assertRedirect();
        $this->assertDatabaseMissing('jurusan', ['id' => $jurSma->id]);

        // 6. Inline Quick-Add Jurusan: canonical normalization + idempotent anti-duplicate recovery
        $firstQuick = $this->actingAs($admin)->postJson('/pekerja/quick-add-jurusan', [
            'pendidikan' => 'SMK',
            'nama' => '  teknik   alat  berat ',
        ]);
        $firstQuick->assertCreated()
            ->assertJsonPath('created', true)
            ->assertJsonPath('data.nama', 'TEKNIK ALAT BERAT')
            ->assertJsonPath('data.pendidikan', 'SMK');

        $firstId = $firstQuick->json('data.id');

        // Second staff submits same jurusan with different casing/spaces -> returns existing ID without error or duplicate
        $pegawai = User::factory()->create(['status' => UserRole::Pegawai]);
        $secondQuick = $this->actingAs($pegawai)->postJson('/pekerja/quick-add-jurusan', [
            'pendidikan' => 'SMK',
            'nama' => 'Teknik Alat   Berat',
        ]);
        $secondQuick->assertOk()
            ->assertJsonPath('created', false)
            ->assertJsonPath('data.id', $firstId)
            ->assertJsonPath('data.nama', 'TEKNIK ALAT BERAT');

        $this->assertEquals(
            1,
            Jurusan::where('pendidikan', 'SMK')->where('nama', 'TEKNIK ALAT BERAT')->count()
        );

        // Same name under a different Pendidikan (DIII) is created cleanly as its own scoped record
        $d3Quick = $this->actingAs($pegawai)->postJson('/pekerja/quick-add-jurusan', [
            'pendidikan' => 'DIII',
            'nama' => 'teknik alat berat',
        ]);
        $d3Quick->assertCreated()
            ->assertJsonPath('created', true)
            ->assertJsonPath('data.pendidikan', 'DIII');
        $this->assertNotEquals($firstId, $d3Quick->json('data.id'));

        // Master Jurusan page also rejects duplicate after canonical normalization
        $this->actingAs($admin)->post('/jurusan', [
            'pendidikan' => 'SMK',
            'nama' => '  teknik alat   berat ',
        ])->assertSessionHasErrors('nama');
    }
}
