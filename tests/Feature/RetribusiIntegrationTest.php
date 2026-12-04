<?php

namespace Tests\Feature;

use App\Models\Pelanggan;
use App\Models\Retribusi;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RetribusiIntegrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('public');
    }

    private function login(): User
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        return $user;
    }

    private function pelanggan(): Pelanggan
    {
        return Pelanggan::create([
            'nama_wajib_pajak' => 'Pasar Balong Uji',
            'kategori' => 'Tempat Usaha',
            'jenis_retribusi' => 'Bulanan',
            'urutan' => 1,
            'tarif_default' => 25000,
        ]);
    }

    private function dataRetribusi(array $override = []): array
    {
        $pelanggan = Pelanggan::where('nama_wajib_pajak', 'Pasar Balong Uji')->firstOrFail();

        $data = array_merge([
            'tanggal_transaksi' => now()->format('Y-m-d'),
            'pelanggan_id' => $pelanggan->id,
            'jenis_retribusi' => 'Bulanan',
            'nominal' => 25000,
            'bukti_nota' => UploadedFile::fake()->create('nota.pdf', 100, 'application/pdf'),
        ], $override);

        if (! array_key_exists('periode_tagihan', $override)) {
            $data['periode_tagihan'] = $data['jenis_retribusi'] === 'Harian'
                ? $data['tanggal_transaksi']
                : Carbon::parse($data['tanggal_transaksi'])->format('Y-m');
        }
        return $data;
    }

    public function test_home_page_uses_login_for_authenticated_staff(): void
    {
        $this->login();

        $this->get('/')
            ->assertRedirect(route('dashboard'));
    }

    public function test_daftar_wajib_pajak_mengikuti_roster_dan_form_pembayaran_tanpa_kecamatan(): void
    {
        $this->login();
        $this->seed(DatabaseSeeder::class);

        $response = $this->get(route('dashboard'))
            ->assertOk()
            ->assertViewHas('pelanggans', function ($pelanggans) {
                $names = $pelanggans->pluck('nama_wajib_pajak')->all();
                $sortedNames = $names;
                usort($sortedNames, fn ($left, $right) => strcasecmp($left, $right));

                return $pelanggans->count() === 127
                    && $names === $sortedNames
                    && $pelanggans->first()->nama_wajib_pajak === '17 Swalayan'
                    && $pelanggans->contains('nama_wajib_pajak', 'Kubang')
                    && $pelanggans->contains('nama_wajib_pajak', 'Pasar Cigasong')
                    && $pelanggans->firstWhere('nama_wajib_pajak', 'Pasar Cigasong')->jenis_retribusi === 'Harian'
                    && $pelanggans->last()->nama_wajib_pajak === 'Z Auto Garage';
            })
            ->assertSee('Daftar Nama Wajib Pajak')
            ->assertSee('id="wajibPajakSearchInput"', false)
            ->assertSee('Cari nama Wajib Pajak...')
            ->assertSee('Perusahaan Kdptn')
            ->assertSee('Pasar Prapatan')
            ->assertSee('Alfamart Gerakan Koperasi')
            ->assertSee('SPPG maja Cihalur')
            ->assertSee('data-jenis-retribusi="Harian"', false)
            ->assertSee('data-jenis-retribusi="Bulanan"', false);

        preg_match('/<form id="retribusiForm".*?<\/form>/s', $response->getContent(), $form);
        $this->assertNotEmpty($form);
        $this->assertStringNotContainsString('name="kecamatan_id"', $form[0]);
        $this->assertStringNotContainsString('name="periode"', $form[0]);
        $this->assertStringContainsString('name="jenis_retribusi"', $form[0]);

        preg_match('/<table id="wajibPajakTable".*?<\/table>/s', $response->getContent(), $table);
        $this->assertNotEmpty($table);
        $this->assertStringContainsString('Nama Wajib Pajak', $table[0]);
        $this->assertStringNotContainsString('Daerah', $table[0]);
        $this->assertStringNotContainsString('Jenis Retribusi', $table[0]);

        $this->assertStringNotContainsString('Master Kecamatan', $response->getContent());
        $this->assertStringNotContainsString('name="kecamatan_id"', $response->getContent());
        $this->assertStringContainsString('id="wpSelectMenu"', $response->getContent());
        $this->assertStringContainsString('max-h-72 overflow-y-auto', $response->getContent());
        $this->assertStringNotContainsString('<option value="5000">', $response->getContent());
        $this->assertStringNotContainsString('<option value="25000"', $response->getContent());
        $this->assertStringContainsString('<option value="50000" selected>Rp 50.000 / bulan</option>', $response->getContent());
        $this->assertStringContainsString('id="tambahWpTarifManual" inputmode="numeric"', $response->getContent());
        $this->assertStringContainsString('id="editMasterTarifManual" inputmode="numeric"', $response->getContent());
        $this->assertStringContainsString('id="nominalManualInput" inputmode="numeric"', $response->getContent());
        $this->assertStringContainsString("updatePreviewRupiah(nominalManualValue.value)", $response->getContent());
        $this->assertStringContainsString("digits.replace(/\\B(?=(\\d{3})+(?!\\d))/g, '.')", $response->getContent());
        $this->assertStringContainsString("valueInput.name = 'tarif_default'", $response->getContent());
        $this->assertStringContainsString('absolute top-full', $response->getContent());

        preg_match('/<div id="modalWP".*?<form.*?<\/form>/s', $response->getContent(), $masterForm);
        $this->assertNotEmpty($masterForm);
        $this->assertStringNotContainsString('name="kecamatan_id"', $masterForm[0]);
        $this->assertStringContainsString('Isi tarif manual', $masterForm[0]);
    }

    public function test_dashboard_hanya_bisa_diakses_setelah_login(): void
    {
        $this->get(route('dashboard'))->assertRedirect(route('login'));
    }

    public function test_dashboard_rekap_riwayat_dapat_dipilih_per_bulan_dalam_setahun(): void
    {
        $this->login();
        $pelanggan = $this->pelanggan();

        Retribusi::create([
            'pelanggan_id' => $pelanggan->id,
            'tanggal_transaksi' => '2026-11-05',
            'nama_wajib_pajak' => 'Pasar Balong Uji',
            'jenis_retribusi' => 'Bulanan',
            'jenis_pajak' => 'Tempat Usaha',
            'alamat_lokasi' => '-',
            'periode' => null,
            'nominal' => 25000,
            'bukti_nota' => 'bukti_nota/uji-1.pdf',
        ]);
        Retribusi::create([
            'pelanggan_id' => $pelanggan->id,
            'tanggal_transaksi' => '2026-11-20',
            'nama_wajib_pajak' => 'Pasar Balong Uji',
            'jenis_retribusi' => 'Bulanan',
            'jenis_pajak' => 'Tempat Usaha',
            'alamat_lokasi' => '-',
            'periode' => null,
            'nominal' => 50000,
            'bukti_nota' => 'bukti_nota/uji-2.pdf',
        ]);
        $pelangganLain = Pelanggan::where('nama_wajib_pajak', 'Kubang')->firstOrFail();
        Retribusi::create([
            'pelanggan_id' => $pelangganLain->id,
            'tanggal_transaksi' => '2026-11-21',
            'nama_wajib_pajak' => 'Kubang',
            'jenis_retribusi' => 'Bulanan',
            'jenis_pajak' => 'Tempat Usaha',
            'alamat_lokasi' => '-',
            'periode' => null,
            'nominal' => 90000,
            'bukti_nota' => 'bukti_nota/uji-3.pdf',
        ]);

        $this->get(route('dashboard', ['tahun' => 2026, 'bulan' => 11]))
            ->assertOk()
            ->assertSee('id="riwayatWajibPajak" name="wajib_pajak"', false)
            ->assertSee('-- Semua Wajib Pajak --')
            ->assertSee('November 2026')
            ->assertSee('Rekap berikut berdasarkan tanggal pembayaran diterima.')
            ->assertSee('Tagihan yang dibayar ditampilkan terpisah pada setiap data.')
            ->assertSee('Wajib Pajak Membayar')
            ->assertSee('Jumlah Transaksi')
            ->assertSee('Nilai Transaksi')
            ->assertViewHas('riwayatJumlahWajibPajak', 2)
            ->assertViewHas('riwayatJumlahTransaksi', 3)
            ->assertViewHas('riwayatNilaiTransaksi', 165000)
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 3);

        $this->get(route('dashboard', [
            'tahun' => 2026,
            'bulan' => 11,
            'wajib_pajak' => 'Pasar Balong Uji',
        ]))
            ->assertOk()
            ->assertViewHas('wajibPajakDipilih', 'Pasar Balong Uji')
            ->assertViewHas('riwayatJumlahWajibPajak', 1)
            ->assertViewHas('riwayatJumlahTransaksi', 2)
            ->assertViewHas('riwayatNilaiTransaksi', 75000)
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 2);
    }

    public function test_dashboard_riwayat_menampilkan_lima_transaksi_terbaru_per_halaman_dan_mempertahankan_filter(): void
    {
        $this->login();
        $pelanggan = $this->pelanggan();

        for ($index = 1; $index <= 7; $index++) {
            Retribusi::create([
                'pelanggan_id' => $pelanggan->id,
                'tanggal_transaksi' => '2026-11-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'nama_wajib_pajak' => 'Pasar Balong Uji',
                'jenis_retribusi' => 'Bulanan',
                'jenis_pajak' => 'Tempat Usaha',
                'alamat_lokasi' => '-',
                'periode' => null,
                'nominal' => $index * 1000,
                'bukti_nota' => "bukti_nota/uji-{$index}.pdf",
            ]);
        }

        $query = [
            'tahun' => 2026,
            'bulan' => 11,
            'wajib_pajak' => 'Pasar Balong Uji',
        ];

        $this->get(route('dashboard', $query))
            ->assertOk()
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 5
                && $items->total() === 7
                && $items->perPage() === 5
                && $items->first()->id === Retribusi::max('id'))
            ->assertSee('Menampilkan 1–5', false)
            ->assertSee('page=2');

        $this->get(route('dashboard', $query + ['page' => 2]))
            ->assertOk()
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 2
                && $items->total() === 7
                && $items->currentPage() === 2
                && $items->first()->id === Retribusi::max('id') - 5);
    }

    public function test_dashboard_memiliki_paginasi_riwayat_global_terpisah_dari_filter_bulanan(): void
    {
        $this->login();
        $pelanggan = $this->pelanggan();

        for ($index = 1; $index <= 7; $index++) {
            Retribusi::create([
                'pelanggan_id' => $pelanggan->id,
                'tanggal_transaksi' => $index <= 2 ? '2026-10-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT) : '2026-11-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'nama_wajib_pajak' => 'Pasar Balong Uji',
                'jenis_retribusi' => 'Bulanan',
                'jenis_pajak' => 'Tempat Usaha',
                'alamat_lokasi' => '-',
                'periode' => null,
                'nominal' => $index * 1000,
                'bukti_nota' => "bukti_nota/riwayat-terbaru-{$index}.pdf",
            ]);
        }

        $query = [
            'tahun' => 2026,
            'bulan' => 11,
        ];

        $this->get(route('dashboard', $query))
            ->assertOk()
            ->assertSee('Riwayat Terbaru Data yang Ditambahkan')
            ->assertSee('terlepas dari filter periode di atas')
            ->assertSee('Aksi')
            ->assertSee('onclick="openEditRetribusi(this)"', false)
            ->assertSee('action="'.route('retribusi.destroy', Retribusi::max('id')).'"', false)
            ->assertSee('Yakin ingin menghapus data setoran ini?', false)
            ->assertSee('data-id="'.Retribusi::max('id').'"', false)
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 5 && $items->total() === 5)
            ->assertViewHas('riwayatTerbaru', fn ($items) => $items->count() === 5
                && $items->total() === 7
                && $items->perPage() === 5
                && $items->first()->id === Retribusi::max('id'))
            ->assertSee('riwayat_terbaru_page=2');

        $this->get(route('dashboard', $query + ['riwayat_terbaru_page' => 2]))
            ->assertOk()
            ->assertSee('name="riwayat_terbaru_page" value="2"', false)
            ->assertViewHas('riwayatTerbaru', fn ($items) => $items->count() === 2
                && $items->total() === 7
                && $items->currentPage() === 2
                && $items->first()->id === Retribusi::max('id') - 5);
    }

    public function test_menambah_transaksi_mempertahankan_halaman_paginasi_terakhir(): void
    {
        $this->login();
        $pelanggan = $this->pelanggan();

        for ($index = 1; $index <= 7; $index++) {
            Retribusi::create([
                'pelanggan_id' => $pelanggan->id,
                'tanggal_transaksi' => '2026-10-'.str_pad((string) $index, 2, '0', STR_PAD_LEFT),
                'nama_wajib_pajak' => 'Pasar Balong Uji',
                'jenis_retribusi' => 'Bulanan',
                'jenis_pajak' => 'Tempat Usaha',
                'alamat_lokasi' => '-',
                'periode' => '2026-10',
                'nominal' => $index * 1000,
                'bukti_nota' => "bukti_nota/paginasi-{$index}.pdf",
            ]);
        }

        $this->from(route('dashboard', [
            'tahun' => 2026,
            'bulan' => 10,
            'page' => 2,
            'riwayat_terbaru_page' => 2,
        ]))->post(route('retribusi.store'), $this->dataRetribusi([
            'page' => 2,
            'riwayat_terbaru_page' => 2,
            'tahun' => 2026,
            'bulan' => 10,
            'tanggal_transaksi' => '2026-12-01',
            'periode_tagihan' => '2026-12',
        ]))->assertRedirect(route('dashboard', [
            'tahun' => 2026,
            'bulan' => 10,
            'page' => 2,
            'riwayat_terbaru_page' => 2,
        ]));

        $retribusiBaru = Retribusi::latest('id')->firstOrFail();
        $this->from(route('dashboard', [
            'tahun' => 2026,
            'bulan' => 10,
            'page' => 2,
            'riwayat_terbaru_page' => 2,
        ]))->put(route('retribusi.update', $retribusiBaru), $this->dataRetribusi([
            'page' => 2,
            'riwayat_terbaru_page' => 2,
            'tahun' => 2026,
            'bulan' => 10,
            'tanggal_transaksi' => '2026-12-01',
            'periode_tagihan' => '2026-12',
            'nominal' => 30000,
            'bukti_nota' => null,
        ]))->assertRedirect(route('dashboard', [
            'tahun' => 2026,
            'bulan' => 10,
            'page' => 2,
            'riwayat_terbaru_page' => 2,
        ]));

        $this->get(route('dashboard', [
            'tahun' => 2026,
            'bulan' => 10,
            'page' => 2,
            'riwayat_terbaru_page' => 2,
        ]))->assertOk()
            ->assertViewHas('retribusis', fn ($items) => $items->currentPage() === 2)
            ->assertViewHas('riwayatTerbaru', fn ($items) => $items->currentPage() === 2);
    }

    public function test_waktu_input_riwayat_terbaru_ditampilkan_dalam_wib(): void
    {
        $this->login();
        $pelanggan = $this->pelanggan();
        $this->travelTo(Carbon::parse('2026-11-30 04:00:00', 'UTC'));

        Retribusi::create([
            'pelanggan_id' => $pelanggan->id,
            'tanggal_transaksi' => '2026-11-30',
            'nama_wajib_pajak' => 'Pasar Balong Uji',
            'jenis_retribusi' => 'Bulanan',
            'jenis_pajak' => 'Tempat Usaha',
            'alamat_lokasi' => '-',
            'periode' => null,
            'nominal' => 25000,
            'bukti_nota' => 'bukti_nota/waktu-wib.pdf',
        ]);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('30/11/2026 11:00 WIB');
    }

    public function test_login_dengan_kredensial_database_berhasil(): void
    {
        $user = User::factory()->create([
            'email' => 'petugas@uji.test',
            'password' => 'rahasia123',
        ]);

        $this->post(route('login.post'), [
            'email' => 'petugas@uji.test',
            'password' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticatedAs($user);
    }

    public function test_tabel_dan_api_kecamatan_sudah_dihapus(): void
    {
        $this->login();
        $this->assertFalse(Schema::hasTable('kecamatans'));
        $this->assertFalse(Schema::hasColumn('pelanggans', 'kecamatan_id'));
        $this->assertFalse(Schema::hasColumn('pelanggans', 'daerah_kecamatan'));
        $this->assertFalse(Schema::hasColumn('retribusis', 'kecamatan_id'));
        $this->assertFalse(Schema::hasColumn('retribusis', 'daerah_kecamatan'));
        $this->get('/api/kecamatans')->assertNotFound();
    }

    public function test_crud_retribusi_dari_form_ke_database(): void
    {
        $this->login();
        $pelanggan = $this->pelanggan();

        $this->post(route('retribusi.store'), $this->dataRetribusi())
            ->assertRedirect(route('dashboard'));

        $retribusi = Retribusi::firstOrFail();
        $this->assertDatabaseHas('retribusis', [
            'id' => $retribusi->id,
            'pelanggan_id' => $pelanggan->id,
            'nama_wajib_pajak' => 'Pasar Balong Uji',
            'jenis_pajak' => 'Tempat Usaha',
            'jenis_retribusi' => 'Bulanan',
            'nominal' => 25000,
        ]);
        $this->assertSame(now()->format('Y-m'), $retribusi->periode);
        Storage::disk('public')->assertExists($retribusi->bukti_nota);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Pasar Balong Uji')
            ->assertSee('Bulanan')
            ->assertSee('25.000')
            ->assertSee('Bukti Nota Saat Ini')
            ->assertSee('Lihat nota tersimpan')
            ->assertSee('editNotaImage', false)
            ->assertSee('editNotaPdf', false);

        preg_match('/<form id="editRetribusiForm".*?<\/form>/s', $this->get(route('dashboard'))->getContent(), $editForm);
        $this->assertNotEmpty($editForm);
        $this->assertStringNotContainsString('name="kecamatan_id"', $editForm[0]);

        $notaLama = $retribusi->bukti_nota;
        $dataUpdate = $this->dataRetribusi([
            'jenis_retribusi' => 'Harian',
            'nominal' => 50000,
            'bukti_nota' => UploadedFile::fake()->create('nota-baru.pdf', 120, 'application/pdf'),
        ]);
        $this->put(route('retribusi.update', $retribusi), $dataUpdate)
            ->assertRedirect(route('dashboard'));

        $retribusi->refresh();
        $this->assertSame(50000, (int) $retribusi->nominal);
        $this->assertSame('Harian', $retribusi->jenis_retribusi);
        $this->assertSame($dataUpdate['periode_tagihan'], $retribusi->periode);
        Storage::disk('public')->assertExists($retribusi->bukti_nota);
        Storage::disk('public')->assertMissing($notaLama);
        $this->get(route('dashboard'))->assertSee('50.000');

        $notaBaru = $retribusi->bukti_nota;
        $this->delete(route('retribusi.destroy', $retribusi))
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseMissing('retribusis', ['id' => $retribusi->id]);
        Storage::disk('public')->assertMissing($notaBaru);
    }

    public function test_periode_tagihan_disimpan_terpisah_dari_tanggal_pembayaran(): void
    {
        $this->login();
        $this->pelanggan();

        $tanggalPembayaran = now()->format('Y-m-d');
        $bulanTagihan = Carbon::now()->subMonth()->format('Y-m');
        $this->post(route('retribusi.store'), $this->dataRetribusi([
            'tanggal_transaksi' => $tanggalPembayaran,
            'periode_tagihan' => $bulanTagihan,
        ]))->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $bulanan = Retribusi::firstOrFail();
        $this->assertSame($tanggalPembayaran, Carbon::parse($bulanan->tanggal_transaksi)->format('Y-m-d'));
        $this->assertSame($bulanTagihan, $bulanan->periode);
        $this->assertSame($bulanTagihan, $bulanan->periode_sampai);

        $tanggalLayanan = Carbon::now()->subDays(3)->format('Y-m-d');
        $tanggalAkhirLayanan = Carbon::now()->subDay()->format('Y-m-d');
        $this->post(route('retribusi.store'), $this->dataRetribusi([
            'jenis_retribusi' => 'Harian',
            'tanggal_transaksi' => $tanggalPembayaran,
            'periode_tagihan' => $tanggalLayanan,
            'periode_tagihan_sampai' => $tanggalAkhirLayanan,
            'nominal' => 10000,
            'bukti_nota' => UploadedFile::fake()->create('nota-harian.pdf', 100, 'application/pdf'),
        ]))->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $harian = Retribusi::where('jenis_retribusi', 'Harian')->firstOrFail();
        $this->assertSame($tanggalLayanan, $harian->periode);
        $this->assertSame($tanggalAkhirLayanan, $harian->periode_sampai);

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Tanggal Pembayaran Diterima')
            ->assertSee('Mulai Bulan')
            ->assertSee('Dari Tanggal')
            ->assertSee('Sampai Tanggal')
            ->assertSee('Tagihan: '.$bulanan->periode_tagihan_label)
            ->assertSee('Tagihan: '.$harian->periode_tagihan_label);
    }

    public function test_periode_tagihan_harus_mengikuti_jenis_retribusi(): void
    {
        $this->login();
        $this->pelanggan();

        $this->from(route('dashboard'))
            ->post(route('retribusi.store'), $this->dataRetribusi([
                'periode_tagihan' => now()->format('Y-m-d'),
            ]))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('periode_tagihan');

        $this->post(route('retribusi.store'), $this->dataRetribusi([
            'jenis_retribusi' => 'Harian',
            'periode_tagihan' => Carbon::now()->addDay()->format('Y-m-d'),
        ]))->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('periode_tagihan');

        $this->post(route('retribusi.store'), $this->dataRetribusi([
            'jenis_retribusi' => 'Harian',
            'periode_tagihan' => Carbon::now()->format('Y-m-d'),
            'periode_tagihan_sampai' => Carbon::now()->format('Y-m-d'),
        ]))->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        Retribusi::query()->delete();

        $this->post(route('retribusi.store'), $this->dataRetribusi([
            'periode_tagihan' => '2026-04',
            'periode_tagihan_sampai' => '2026-03',
        ]))->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('periode_tagihan_sampai');

        $this->post(route('retribusi.store'), $this->dataRetribusi([
            'jenis_retribusi' => 'Harian',
            'periode_tagihan' => '2026-01-05',
            'periode_tagihan_sampai' => '2026-01-01',
        ]))->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('periode_tagihan_sampai');

        $this->assertSame(0, Retribusi::count());
    }

    public function test_periode_tagihan_dapat_dicatat_dalam_rentang_bulanan_lintas_tahun(): void
    {
        $this->login();
        $this->pelanggan();

        $this->post(route('retribusi.store'), $this->dataRetribusi([
            'periode_tagihan' => '2026-11',
            'periode_tagihan_sampai' => '2027-02',
        ]))->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $retribusi = Retribusi::firstOrFail();
        $this->assertSame('2026-11', $retribusi->periode);
        $this->assertSame('2027-02', $retribusi->periode_sampai);
        $this->assertSame('November 2026 – Februari 2027', $retribusi->periode_tagihan_label);
    }

    public function test_pembayaran_berbeda_tanggal_dapat_mencatat_periode_tagihan_yang_sama(): void
    {
        $this->login();
        $this->pelanggan();

        $bulanTagihan = Carbon::now()->subMonth()->format('Y-m');
        $this->post(route('retribusi.store'), $this->dataRetribusi([
            'periode_tagihan' => $bulanTagihan,
        ]))->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->post(route('retribusi.store'), $this->dataRetribusi([
            'tanggal_transaksi' => Carbon::now()->subDay()->format('Y-m-d'),
            'periode_tagihan' => $bulanTagihan,
            'bukti_nota' => UploadedFile::fake()->create('nota-bulan-lain.pdf', 100, 'application/pdf'),
        ]))->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Retribusi::count());
    }

    public function test_tagihan_berbeda_dapat_dicatat_pada_tanggal_pembayaran_dan_jenis_yang_sama(): void
    {
        $this->login();
        $this->pelanggan();

        $tanggalPembayaran = now()->format('Y-m-d');
        $this->post(route('retribusi.store'), $this->dataRetribusi([
            'tanggal_transaksi' => $tanggalPembayaran,
            'periode_tagihan' => '2026-10',
        ]))->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->post(route('retribusi.store'), $this->dataRetribusi([
            'tanggal_transaksi' => $tanggalPembayaran,
            'periode_tagihan' => '2026-11',
            'periode_tagihan_sampai' => '2026-12',
            'bukti_nota' => UploadedFile::fake()->create('nota-periode-berbeda.pdf', 100, 'application/pdf'),
        ]))->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Retribusi::count());
        $this->assertDatabaseHas('retribusis', [
            'tanggal_transaksi' => $tanggalPembayaran,
            'jenis_retribusi' => 'Bulanan',
            'periode' => '2026-10',
            'periode_sampai' => '2026-10',
        ]);
        $this->assertDatabaseHas('retribusis', [
            'tanggal_transaksi' => $tanggalPembayaran,
            'jenis_retribusi' => 'Bulanan',
            'periode' => '2026-11',
            'periode_sampai' => '2026-12',
        ]);
    }

    public function test_setoran_duplikat_tidak_dapat_disimpan_lagi(): void
    {
        $this->login();
        $this->pelanggan();

        $this->post(route('retribusi.store'), $this->dataRetribusi())
            ->assertRedirect(route('dashboard'));

        $this->assertSame(1, Retribusi::count());

        $dataDuplikat = $this->dataRetribusi([
            'nominal' => 50000,
            'bukti_nota' => UploadedFile::fake()->create('nota-duplikat.pdf', 100, 'application/pdf'),
        ]);

        $this->from(route('dashboard'))->post(route('retribusi.store'), $dataDuplikat)
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors(['pelanggan_id' => 'Tagihan untuk Pasar Balong Uji pada tanggal pembayaran ini sudah tercatat. Gunakan periode tagihan yang berbeda atau ubah data yang sudah ada.']);

        $this->assertSame(1, Retribusi::count());
        $this->assertSame(25000, (int) Retribusi::firstOrFail()->nominal);
    }

    public function test_setoran_jenis_berbeda_pada_tanggal_sama_diperbolehkan(): void
    {
        $this->login();
        $this->pelanggan();

        $this->post(route('retribusi.store'), $this->dataRetribusi(['jenis_retribusi' => 'Bulanan']))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->post(route('retribusi.store'), $this->dataRetribusi([
            'jenis_retribusi' => 'Harian',
            'nominal' => 10000,
            'bukti_nota' => UploadedFile::fake()->create('nota-harian.pdf', 100, 'application/pdf'),
        ]))->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Retribusi::count());
    }

    public function test_setoran_lama_tanpa_periode_dapat_dibedakan_dari_tagihan_baru(): void
    {
        $this->login();
        $this->pelanggan();

        Retribusi::create([
            'tanggal_transaksi' => now()->format('Y-m-d'),
            'nama_wajib_pajak' => 'Pasar Balong Uji',
            'jenis_pajak' => 'Tempat Usaha',
            'jenis_retribusi' => 'Bulanan',
            'alamat_lokasi' => '-',
            'nominal' => 25000,
            'bukti_nota' => 'bukti_nota/lama.pdf',
        ]);

        $this->from(route('dashboard'))->post(route('retribusi.store'), $this->dataRetribusi())
            ->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertSame(2, Retribusi::count());
    }

    public function test_mengubah_setoran_ke_data_yang_sudah_ada_ditolak(): void
    {
        $this->login();
        $pelangganPertama = $this->pelanggan();
        $pelangganKedua = Pelanggan::create([
            'nama_wajib_pajak' => 'Toko Uji',
            'kategori' => 'Tempat Usaha',
            'jenis_retribusi' => 'Harian',
            'urutan' => 2,
            'tarif_default' => 25000,
        ]);

        $this->post(route('retribusi.store'), $this->dataRetribusi())
            ->assertRedirect(route('dashboard'));

        $this->post(route('retribusi.store'), $this->dataRetribusi([
            'pelanggan_id' => $pelangganKedua->id,
            'bukti_nota' => UploadedFile::fake()->create('nota-kedua.pdf', 100, 'application/pdf'),
        ]))->assertRedirect(route('dashboard'));

        $setoranKedua = Retribusi::where('pelanggan_id', $pelangganKedua->id)->firstOrFail();

        $this->from(route('dashboard'))->put(route('retribusi.update', $setoranKedua), $this->dataRetribusi([
            'pelanggan_id' => $pelangganPertama->id,
        ]))->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('pelanggan_id');

        $this->assertSame($pelangganKedua->id, (int) $setoranKedua->fresh()->pelanggan_id);
        $this->assertSame(2, Retribusi::count());
    }

    public function test_transaksi_dapat_dicatat_tanpa_data_kecamatan(): void
    {
        $this->login();
        $this->pelanggan();

        $pelangganLain = Pelanggan::where('nama_wajib_pajak', 'Pasar Cigasong')->firstOrFail();
        $data = $this->dataRetribusi(['pelanggan_id' => $pelangganLain->id]);

        $this->post(route('retribusi.store'), $data)
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('retribusis', [
            'pelanggan_id' => $pelangganLain->id,
            'nama_wajib_pajak' => 'Pasar Cigasong',
            'jenis_retribusi' => 'Bulanan',
        ]);

        $pelangganLainnya = Pelanggan::where('nama_wajib_pajak', 'Kubang')->firstOrFail();
        $dataKedua = $this->dataRetribusi(['pelanggan_id' => $pelangganLainnya->id]);

        $this->post(route('retribusi.store'), $dataKedua)
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('retribusis', [
            'pelanggan_id' => $pelangganLainnya->id,
            'nama_wajib_pajak' => 'Kubang',
        ]);
    }

    public function test_rekapitulasi_memfilter_data_berdasarkan_jenis(): void
    {
        $this->login();
        $this->pelanggan();

        foreach ([now()->format('Y-m-d'), now()->subMonth()->format('Y-m-d')] as $tanggal) {
            Retribusi::create([
                'tanggal_transaksi' => $tanggal,
                'nama_wajib_pajak' => 'Pasar Balong Uji',
                'jenis_pajak' => 'Tempat Usaha',
                'alamat_lokasi' => '-',
                'periode' => 'Harian',
                'nominal' => 25000,
                'bukti_nota' => 'bukti_nota/uji.pdf',
            ]);
        }

        $this->get(route('rekapitulasi', ['jenis' => 'harian']))
            ->assertOk()
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 1)
            ->assertViewHas('rekapWajibPajak', fn ($items) => $items->count() === 1
                && $items->first()->nama_wajib_pajak === 'Pasar Balong Uji');

        $this->get(route('rekapitulasi', ['jenis' => 'bulanan']))
            ->assertOk()
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 1);

        $this->get(route('rekapitulasi', ['jenis' => 'matriks']))
            ->assertOk()
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 2);
    }

    public function test_ringkasan_rekapitulasi_dapat_diurutkan_abjad_pembayaran_atau_waktu_input(): void
    {
        $this->login();
        $tanggalWaktuLalu = now()->subDays(3)->format('Y-m-d');
        $tanggalPembayaranTerbaru = now()->format('Y-m-d');

        foreach ([
            ['Zeta Uji', $tanggalPembayaranTerbaru, now()->subDays(3)],
            ['Alpha Uji', $tanggalWaktuLalu, now()],
            ['Beta Uji', $tanggalWaktuLalu, now()->subDay()],
        ] as [$nama, $tanggalPembayaran, $waktuInput]) {
            $retribusi = Retribusi::create([
                'tanggal_transaksi' => $tanggalPembayaran,
                'nama_wajib_pajak' => $nama,
                'jenis_retribusi' => 'Bulanan',
                'jenis_pajak' => 'Tempat Usaha',
                'alamat_lokasi' => '-',
                'periode' => '2026-01',
                'nominal' => 10000,
                'bukti_nota' => 'bukti_nota/urut-'.$nama.'.pdf',
            ]);

            DB::table('retribusis')->where('id', $retribusi->id)->update([
                'created_at' => $waktuInput,
            ]);
        }

        $this->get(route('rekapitulasi', ['jenis' => 'retribusi']))
            ->assertOk()
            ->assertSee('Urutkan:')
            ->assertSee('id="rekapSearchInput"', false)
            ->assertSee('Cari Wajib Pajak')
            ->assertSee('id="rekapWajibPajakTable"', false)
            ->assertSee('id="rekapTransaksiTable"', false)
            ->assertSee("table.querySelectorAll('tbody tr')", false)
            ->assertSee('Pilihan urutan juga berlaku untuk rincian transaksi di bawah.')
            ->assertViewHas('urutan', 'abjad')
            ->assertViewHas('rekapWajibPajak', fn ($items) => $items->pluck('nama_wajib_pajak')->all()
                === ['Alpha Uji', 'Beta Uji', 'Zeta Uji'])
            ->assertViewHas('retribusis', fn ($items) => $items->pluck('nama_wajib_pajak')->all()
                === ['Alpha Uji', 'Beta Uji', 'Zeta Uji']);

        $this->get(route('rekapitulasi', ['jenis' => 'retribusi', 'urutan' => 'pembayaran']))
            ->assertOk()
            ->assertViewHas('urutan', 'pembayaran')
            ->assertViewHas('rekapWajibPajak', fn ($items) => $items->pluck('nama_wajib_pajak')->all()
                === ['Zeta Uji', 'Alpha Uji', 'Beta Uji'])
            ->assertViewHas('retribusis', fn ($items) => $items->pluck('nama_wajib_pajak')->all()
                === ['Zeta Uji', 'Alpha Uji', 'Beta Uji']);

        $this->get(route('rekapitulasi', ['jenis' => 'retribusi', 'urutan' => 'input']))
            ->assertOk()
            ->assertViewHas('urutan', 'input')
            ->assertViewHas('rekapWajibPajak', fn ($items) => $items->pluck('nama_wajib_pajak')->all()
                === ['Alpha Uji', 'Beta Uji', 'Zeta Uji'])
            ->assertViewHas('retribusis', fn ($items) => $items->pluck('nama_wajib_pajak')->all()
                === ['Alpha Uji', 'Beta Uji', 'Zeta Uji']);
    }

    public function test_rekapitulasi_dapat_difilter_berdasarkan_jenis_retribusi(): void
    {
        $this->login();
        $this->pelanggan();

        foreach ([
            ['Harian', now()->format('Y-m-d')],
            ['Harian', now()->subMonth()->format('Y-m-d')],
            ['Bulanan', now()->format('Y-m-d')],
        ] as [$jenis, $tanggal]) {
            Retribusi::create([
                'tanggal_transaksi' => $tanggal,
                'nama_wajib_pajak' => 'Pasar Balong Uji',
                'jenis_retribusi' => $jenis,
                'jenis_pajak' => 'Tempat Usaha',
                'alamat_lokasi' => '-',
                'nominal' => 25000,
                'bukti_nota' => 'bukti_nota/uji.pdf',
            ]);
        }

        $this->get(route('rekapitulasi', ['jenis' => 'jenis-harian']))
            ->assertOk()
            ->assertSee('Retribusi Harian')
            ->assertSee('Nama Wajib Pajak')
            ->assertDontSee('Kecamatan / Wilayah')
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 2
                && $items->every(fn ($item) => $item->jenis_retribusi === 'Harian'));

        $this->get(route('rekapitulasi', ['jenis' => 'jenis-bulanan']))
            ->assertOk()
            ->assertSee('Retribusi Bulanan')
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 1
                && $items->every(fn ($item) => $item->jenis_retribusi === 'Bulanan'));
    }

    public function test_rekapitulasi_dapat_memilih_bulan_pemasukan(): void
    {
        $this->login();
        $this->pelanggan();

        foreach ([
            ['2026-01-15', 25000],
            ['2026-01-28', 50000],
            ['2026-02-01', 75000],
        ] as [$tanggal, $nominal]) {
            Retribusi::create([
                'tanggal_transaksi' => $tanggal,
                'nama_wajib_pajak' => 'Pasar Balong Uji',
                'jenis_pajak' => 'Tempat Usaha',
                'alamat_lokasi' => '-',
                'nominal' => $nominal,
                'bukti_nota' => 'bukti_nota/uji.pdf',
            ]);
        }

        $this->get(route('rekapitulasi', ['jenis' => 'harian', 'periode' => '2026-01']))
            ->assertOk()
            ->assertSee('Januari 2026')
            ->assertSee('<select id="tahun" name="tahun"', false)
            ->assertSee('<select id="bulan" name="bulan"', false)
            ->assertSee('<option value="2026" selected>', false)
            ->assertSee('<option value="1" selected>', false)
            ->assertSee('Rp 75.000')
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 2)
            ->assertViewHas('totalPemasukan', 75000)
            ->assertViewHas('totalTransaksi', 2);

        $this->get(route('rekapitulasi', ['jenis' => 'bulanan', 'periode' => '2026-02']))
            ->assertOk()
            ->assertSee('Februari 2026')
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 1)
            ->assertViewHas('totalPemasukan', 75000);
    }

    public function test_rekapitulasi_menyimpan_pilihan_tahun_dan_bulan_pada_url(): void
    {
        $this->login();
        $this->pelanggan();

        foreach ([
            ['2025-12-10', 10000],
            ['2026-01-15', 25000],
            ['2026-01-28', 50000],
        ] as [$tanggal, $nominal]) {
            Retribusi::create([
                'tanggal_transaksi' => $tanggal,
                'nama_wajib_pajak' => 'Pasar Balong Uji',
                'jenis_pajak' => 'Tempat Usaha',
                'alamat_lokasi' => '-',
                'nominal' => $nominal,
                'bukti_nota' => 'bukti_nota/uji.pdf',
            ]);
        }

        $this->get(route('rekapitulasi', [
            'jenis' => 'harian',
            'tahun' => 2026,
            'bulan' => 1,
        ]))
            ->assertOk()
            ->assertSee('Januari 2026')
            ->assertSee('<option value="2026" selected>', false)
            ->assertSee('<option value="1" selected>', false)
            ->assertSee('Rp 75.000')
            ->assertViewHas('tahunDipilih', 2026)
            ->assertViewHas('bulanDipilihAngka', 1)
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 2)
            ->assertViewHas('totalPemasukan', 75000);

        $this->get(route('rekapitulasi', [
            'jenis' => 'bulanan',
            'tahun' => 2025,
            'bulan' => 12,
        ]))
            ->assertOk()
            ->assertViewHas('tahunDipilih', 2025)
            ->assertViewHas('bulanDipilihAngka', 12)
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 1)
            ->assertViewHas('totalPemasukan', 10000);
    }

    public function test_rekap_harian_dan_bulanan_digabung_jadi_satu_rekap_retribusi(): void
    {
        $this->login();
        $this->pelanggan();

        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Rekap Retribusi')
            ->assertDontSee('Rekap Harian')
            ->assertDontSee('Rekap Bulanan')
            ->assertSee(route('rekapitulasi', ['jenis' => 'retribusi']), false);

        $tahunSekarang = (int) now()->format('Y');

        foreach ([
            [sprintf('%04d-01-15', $tahunSekarang), 25000],
            [sprintf('%04d-03-10', $tahunSekarang), 50000],
            [sprintf('%04d-03-20', $tahunSekarang), 75000],
        ] as [$tanggal, $nominal]) {
            Retribusi::create([
                'tanggal_transaksi' => $tanggal,
                'nama_wajib_pajak' => 'Pasar Balong Uji',
                'jenis_pajak' => 'Tempat Usaha',
                'alamat_lokasi' => '-',
                'nominal' => $nominal,
                'bukti_nota' => 'bukti_nota/uji.pdf',
            ]);
        }

        $this->get(route('rekapitulasi', ['jenis' => 'retribusi']))
            ->assertOk()
            ->assertSee('Laporan Rekapitulasi Retribusi Sampah')
            ->assertDontSee('Tampilkan Data')
            ->assertSee('onchange="this.form.submit()"', false)
            ->assertViewHas('tahunOptions', function ($options) use ($tahunSekarang) {
                return count($options) === 21
                    && in_array($tahunSekarang - 10, $options, true)
                    && in_array($tahunSekarang + 10, $options, true);
            })
            ->assertViewHas('bulanOptions', fn ($options) => array_keys($options) === [1, 3]);

        // Memilih tahun saja langsung menampilkan seluruh data tahun tersebut.
        $this->get(route('rekapitulasi', [
            'jenis' => 'retribusi',
            'tahun' => $tahunSekarang,
        ]))
            ->assertOk()
            ->assertSee('Tahun '.$tahunSekarang)
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 3)
            ->assertViewHas('totalPemasukan', 150000);

        // Memilih bulan yang memang ada datanya otomatis memfilter.
        $this->get(route('rekapitulasi', [
            'jenis' => 'retribusi',
            'tahun' => $tahunSekarang,
            'bulan' => 3,
        ]))
            ->assertOk()
            ->assertViewHas('retribusis', fn ($items) => $items->count() === 2)
            ->assertViewHas('totalPemasukan', 125000);

        // Tahun tanpa data tidak menawarkan bulan yang bisa diklik.
        $this->get(route('rekapitulasi', [
            'jenis' => 'retribusi',
            'tahun' => $tahunSekarang + 5,
        ]))
            ->assertOk()
            ->assertSee('Tidak ada data pada tahun ini')
            ->assertViewHas('bulanOptions', fn ($options) => $options === []);
    }

    public function test_master_wajib_pajak_dan_tarif_manual_tersimpan_tanpa_data_kecamatan(): void
    {
        $this->login();

        $this->post(route('pelanggan.store'), [
            'nama_wajib_pajak' => 'Toko Uji',
            'kategori' => 'Tempat Usaha',
            'jenis_retribusi' => 'Harian',
            'tarif_default' => 87500,
        ])->assertRedirect(route('dashboard'));

        $pelanggan = Pelanggan::where('nama_wajib_pajak', 'Toko Uji')->firstOrFail();
        $this->assertDatabaseHas('pelanggans', [
            'id' => $pelanggan->id,
            'nama_wajib_pajak' => 'Toko Uji',
            'kategori' => 'Tempat Usaha',
            'jenis_retribusi' => 'Harian',
            'tarif_default' => 87500,
            'urutan' => 128,
        ]);
        $this->assertSame(87500, (int) $pelanggan->tarif_default);
        $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('Toko Uji')
            ->assertSee('data-tarif="87500"', false);

        $this->put(route('pelanggan.update', $pelanggan), [
            'nama_wajib_pajak' => 'Toko Uji',
            'kategori' => 'Tempat Usaha',
            'jenis_retribusi' => 'Harian',
            'tarif_default' => 90000,
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('pelanggans', [
            'id' => $pelanggan->id,
            'nama_wajib_pajak' => 'Toko Uji',
            'tarif_default' => 90000,
        ]);

        $this->from(route('dashboard'))->post(route('pelanggan.store'), [
            'nama_wajib_pajak' => 'Toko Uji',
            'kategori' => 'Tempat Usaha',
            'jenis_retribusi' => 'Harian',
            'tarif_default' => 87500,
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors('nama_wajib_pajak');
        $this->assertSame(1, Pelanggan::where('nama_wajib_pajak', 'Toko Uji')->count());

        $this->from(route('dashboard'))->put(route('pelanggan.update', $pelanggan), [
            'nama_wajib_pajak' => 'Kubang',
            'kategori' => 'Tempat Usaha',
            'jenis_retribusi' => 'Harian',
            'tarif_default' => 87500,
        ])->assertRedirect(route('dashboard'))
            ->assertSessionHasErrors([
                'nama_wajib_pajak' => 'Nama Wajib Pajak tersebut sudah digunakan. Gunakan nama yang berbeda.',
            ]);

        $this->put(route('pelanggan.update', $pelanggan), [
            'nama_wajib_pajak' => 'Toko Uji Updated',
            'kategori' => 'Rumah Tangga',
            'jenis_retribusi' => 'Bulanan',
            'tarif_default' => 5000,
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('pelanggans', [
            'id' => $pelanggan->id,
            'nama_wajib_pajak' => 'Toko Uji Updated',
            'tarif_default' => 5000,
        ]);

        Retribusi::create([
            'pelanggan_id' => $pelanggan->id,
            'tanggal_transaksi' => now()->format('Y-m-d'),
            'nama_wajib_pajak' => 'Toko Uji Updated',
            'jenis_pajak' => 'Rumah Tangga',
            'alamat_lokasi' => '-',
            'periode' => 'Harian',
            'nominal' => 5000,
            'bukti_nota' => 'bukti_nota/uji.pdf',
        ]);

        $this->delete(route('pelanggan.destroy', $pelanggan))
            ->assertRedirect(route('dashboard'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('pelanggans', ['id' => $pelanggan->id]);

        Retribusi::query()->delete();
        $this->delete(route('pelanggan.destroy', $pelanggan))
            ->assertRedirect(route('dashboard'));

        $this->assertDatabaseMissing('pelanggans', ['id' => $pelanggan->id]);
    }
}
