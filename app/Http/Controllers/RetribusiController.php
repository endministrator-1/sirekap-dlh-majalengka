<?php

namespace App\Http\Controllers;

use App\Models\Pelanggan;
use App\Models\Retribusi;
use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class RetribusiController extends Controller
{
    private const JENIS_REKAP = ['retribusi', 'harian', 'bulanan', 'matriks', 'jenis-harian', 'jenis-bulanan'];

    public function index(Request $request)
    {
        $request->validate([
            'tahun' => ['nullable', 'integer', 'between:2000,2100'],
            'bulan' => ['nullable', 'integer', 'between:1,12'],
            'wajib_pajak' => ['nullable', 'string', 'max:255'],
        ]);

        $pendapatanHariIni = Retribusi::whereDate('tanggal_transaksi', Carbon::today())->sum('nominal');
        $totalPendapatan = Retribusi::sum('nominal');
        $totalTransaksi = Retribusi::count();
        $jumlahWP = Retribusi::distinct()->count('nama_wajib_pajak');

        $tahunSekarang = (int) Carbon::now()->format('Y');
        $bulanSekarang = (int) Carbon::now()->format('n');
        $tahunDipilih = $request->filled('tahun')
            ? (int) $request->input('tahun')
            : $tahunSekarang;
        $bulanDipilih = $request->filled('bulan')
            ? (int) $request->input('bulan')
            : $bulanSekarang;

        $tahunBersamaData = Retribusi::query()
            ->get(['tanggal_transaksi'])
            ->map(fn ($item) => (int) Carbon::parse($item->tanggal_transaksi)->format('Y'))
            ->unique()
            ->values()
            ->all();

        $tahunOptions = array_values(array_unique(array_merge(
            range($tahunSekarang - 10, $tahunSekarang + 10),
            $tahunBersamaData
        )));
        rsort($tahunOptions);

        $bulanOptions = [];
        for ($bulan = 1; $bulan <= 12; $bulan++) {
            $bulanOptions[$bulan] = Carbon::create(2026, $bulan, 1)
                ->locale('id')
                ->translatedFormat('F');
        }

        $pelanggans = Pelanggan::whereNotNull('urutan')
            ->orderByRaw('LOWER(nama_wajib_pajak)')
            ->get();
        $wajibPajakDipilih = $request->input('wajib_pajak') ?: null;

        $riwayatQuery = Retribusi::query()
            ->whereYear('tanggal_transaksi', $tahunDipilih)
            ->whereMonth('tanggal_transaksi', $bulanDipilih)
            ->when($wajibPajakDipilih, fn ($query) => $query->where('nama_wajib_pajak', $wajibPajakDipilih));

        $retribusis = (clone $riwayatQuery)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(5)
            ->withQueryString();

        $riwayatTerbaru = Retribusi::query()
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(5, ['*'], 'riwayat_terbaru_page')
            ->withQueryString();

        $riwayatJumlahWajibPajak = (clone $riwayatQuery)
            ->whereNotNull('nama_wajib_pajak')
            ->distinct()
            ->count('nama_wajib_pajak');
        $riwayatJumlahTransaksi = (clone $riwayatQuery)->count();
        $riwayatNilaiTransaksi = (clone $riwayatQuery)->sum('nominal');
        $riwayatPeriode = Carbon::create($tahunDipilih, $bulanDipilih, 1)
            ->locale('id')
            ->translatedFormat('F Y');

        $tarifOptions = Pelanggan::whereNotNull('urutan')
            ->where('tarif_default', '>=', 50000)
            ->orderBy('tarif_default')
            ->pluck('tarif_default')
            ->unique()
            ->values();

        return view('dashboard', compact(
            'pendapatanHariIni',
            'totalPendapatan',
            'totalTransaksi',
            'jumlahWP',
            'retribusis',
            'riwayatTerbaru',
            'pelanggans',
            'tarifOptions',
            'tahunDipilih',
            'bulanDipilih',
            'wajibPajakDipilih',
            'tahunOptions',
            'bulanOptions',
            'riwayatPeriode',
            'riwayatJumlahWajibPajak',
            'riwayatJumlahTransaksi',
            'riwayatNilaiTransaksi'
        ));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->retribusiRules($request), $this->retribusiMessages());

        $pelanggan = Pelanggan::findOrFail($validated['pelanggan_id']);

        $path = $request->file('bukti_nota')->store('bukti_nota', 'public');

        $retribusi = Retribusi::create([
            'pelanggan_id' => $pelanggan->id,
            'tanggal_transaksi' => $validated['tanggal_transaksi'],
            'nama_wajib_pajak' => $pelanggan->nama_wajib_pajak,
            'jenis_retribusi' => $validated['jenis_retribusi'],
            'periode' => $validated['periode_tagihan'],
            'periode_sampai' => ($validated['periode_tagihan_sampai'] ?? null) ?: $validated['periode_tagihan'],
            'setoran_key' => Retribusi::buildSetoranKey(
                $validated['periode_tagihan'],
                $validated['periode_tagihan_sampai'] ?? null
            ),
            'nominal' => $validated['nominal'],
            'bukti_nota' => $path,
            'jenis_pajak' => $pelanggan->kategori,
            'alamat_lokasi' => '-',
        ]);

        $this->syncToSpreadsheet($retribusi);

        return $this->redirectToDashboardPage($request)
            ->with('success', 'Data Retribusi berhasil dicatat dan disimpan!');
    }

    public function update(Request $request, Retribusi $retribusi)
    {
        $validated = $request->validate($this->retribusiRules($request, $retribusi), $this->retribusiMessages());

        $pelanggan = Pelanggan::findOrFail($validated['pelanggan_id']);

        $notaLama = $retribusi->bukti_nota;
        $path = $notaLama;
        if ($request->hasFile('bukti_nota')) {
            $path = $request->file('bukti_nota')->store('bukti_nota', 'public');
        }

        $retribusi->update([
            'pelanggan_id' => $pelanggan->id,
            'tanggal_transaksi' => $validated['tanggal_transaksi'],
            'nama_wajib_pajak' => $pelanggan->nama_wajib_pajak,
            'jenis_retribusi' => $validated['jenis_retribusi'],
            'periode' => $validated['periode_tagihan'],
            'periode_sampai' => ($validated['periode_tagihan_sampai'] ?? null) ?: $validated['periode_tagihan'],
            'setoran_key' => Retribusi::buildSetoranKey(
                $validated['periode_tagihan'],
                $validated['periode_tagihan_sampai'] ?? null ?? null
            ),
            'nominal' => $validated['nominal'],
            'bukti_nota' => $path,
            'jenis_pajak' => $pelanggan->kategori,
        ]);

        if ($notaLama && $notaLama !== $path) {
            Storage::disk('public')->delete($notaLama);
        }

        $this->syncToSpreadsheet($retribusi);

        return $this->redirectToDashboardPage($request)
            ->with('success', 'Data Retribusi berhasil diperbarui!');
    }

    public function storePelanggan(Request $request)
    {
        $request->merge([
            'nama_wajib_pajak' => trim((string) $request->input('nama_wajib_pajak')),
        ]);

        $validated = $request->validate([
            'nama_wajib_pajak' => ['required', 'string', 'max:255', Rule::unique('pelanggans', 'nama_wajib_pajak')],
            'kategori' => ['required', Rule::in(['Rumah Tangga', 'Tempat Usaha', 'Industri / Instansi'])],
            'jenis_retribusi' => ['required', Rule::in(['Harian', 'Bulanan'])],
            'tarif_default' => ['required', 'integer', 'min:1000'],
        ]);

        Pelanggan::create([
            'nama_wajib_pajak' => $validated['nama_wajib_pajak'],
            'kategori' => $validated['kategori'],
            'jenis_retribusi' => $validated['jenis_retribusi'],
            'urutan' => (Pelanggan::max('urutan') ?? 0) + 1,
            'tarif_default' => $validated['tarif_default'],
        ]);

        return redirect()->route('dashboard')->with('success', 'Wajib Pajak baru berhasil ditambahkan!');
    }

    public function updatePelanggan(Request $request, Pelanggan $pelanggan)
    {
        $request->merge([
            'nama_wajib_pajak' => trim((string) $request->input('nama_wajib_pajak')),
        ]);

        $validated = $request->validate([
            'nama_wajib_pajak' => [
                'required', 'string', 'max:255',
                Rule::unique('pelanggans', 'nama_wajib_pajak')->ignore($pelanggan->id),
            ],
            'kategori' => ['required', Rule::in(['Rumah Tangga', 'Tempat Usaha', 'Industri / Instansi'])],
            'jenis_retribusi' => ['required', Rule::in(['Harian', 'Bulanan'])],
            'tarif_default' => ['required', 'integer', 'min:1000'],
        ], [
            'nama_wajib_pajak.unique' => 'Nama Wajib Pajak tersebut sudah digunakan. Gunakan nama yang berbeda.',
        ]);

        $pelanggan->update([
            'nama_wajib_pajak' => $validated['nama_wajib_pajak'],
            'kategori' => $validated['kategori'],
            'jenis_retribusi' => $validated['jenis_retribusi'],
            'tarif_default' => $validated['tarif_default'],
        ]);

        return redirect()->route('dashboard')->with('success', 'Data Wajib Pajak berhasil diperbarui!');
    }

    public function destroyPelanggan(Pelanggan $pelanggan)
    {
        if (Retribusi::where('pelanggan_id', $pelanggan->id)->exists()) {
            return redirect()->route('dashboard')->with('error', 'Wajib Pajak tidak dapat dihapus karena masih memiliki transaksi retribusi.');
        }

        $pelanggan->delete();

        return redirect()->route('dashboard')->with('success', 'Data Wajib Pajak berhasil dihapus!');
    }

    public function destroy(Request $request, Retribusi $retribusi)
    {
        if ($retribusi->bukti_nota && Storage::disk('public')->exists($retribusi->bukti_nota)) {
            Storage::disk('public')->delete($retribusi->bukti_nota);
        }

        $retribusi->delete();

        return $this->redirectToDashboardPage($request)
            ->with('success', 'Data Retribusi beserta file nota berhasil dihapus!');
    }

    private function redirectToDashboardPage(Request $request)
    {
        $query = [];

        foreach (['tahun' => [2000, 2100], 'bulan' => [1, 12], 'page' => [1, PHP_INT_MAX], 'riwayat_terbaru_page' => [1, PHP_INT_MAX]] as $key => [$minimum, $maximum]) {
            $value = filter_var($request->input($key), FILTER_VALIDATE_INT);
            if ($value !== false && $value >= $minimum && $value <= $maximum) {
                $query[$key] = $value;
            }
        }

        $wajibPajak = $request->input('wajib_pajak');
        if (is_string($wajibPajak) && mb_strlen($wajibPajak) <= 255) {
            $query['wajib_pajak'] = $wajibPajak;
        }

        return redirect()->route('dashboard', $query);
    }

    public function rekapitulasi(Request $request, $jenis = 'retribusi')
    {
        $jenis = in_array($jenis, self::JENIS_REKAP, true) ? $jenis : 'retribusi';

        $validated = $request->validate([
            'tahun' => ['nullable', 'integer', 'digits:4', 'min:1900', 'max:2100'],
            'bulan' => ['nullable', 'integer', 'min:1', 'max:12'],
            'urutan' => ['nullable', Rule::in(['abjad', 'pembayaran', 'input'])],
            // Kompatibilitas dengan tautan lama berbentuk ?periode=Y-m
            'periode' => ['nullable', 'date_format:Y-m'],
        ]);

        $tahunDipilih = ! empty($validated['tahun']) ? (int) $validated['tahun'] : null;
        $bulanDipilihAngka = ! empty($validated['bulan']) ? (int) $validated['bulan'] : null;
        $periode = $validated['periode'] ?? null;
        $urutan = $validated['urutan'] ?? 'abjad';

        if (! $periode && $tahunDipilih && $bulanDipilihAngka) {
            $periode = sprintf('%04d-%02d', $tahunDipilih, $bulanDipilihAngka);
        }

        if ($periode) {
            [$tahunDipilih, $bulanDipilihAngka] = array_map('intval', explode('-', $periode));
        }

        $query = Retribusi::query();
        $awalPeriode = null;
        $filterTahun = false;

        if ($periode || ($tahunDipilih && $bulanDipilihAngka)) {
            $tahunFilter = $tahunDipilih ?? (int) Carbon::now()->format('Y');
            $bulanFilter = $bulanDipilihAngka ?? 1;
            $awalPeriode = Carbon::create($tahunFilter, $bulanFilter, 1)->startOfMonth();
            $query->whereBetween('tanggal_transaksi', [
                $awalPeriode->toDateString(),
                $awalPeriode->copy()->endOfMonth()->toDateString(),
            ]);
        } elseif ($tahunDipilih) {
            $query->whereYear('tanggal_transaksi', $tahunDipilih);
            $filterTahun = true;
        } elseif ($jenis === 'harian') {
            $query->whereDate('tanggal_transaksi', Carbon::today());
        } elseif ($jenis === 'bulanan') {
            $query->whereYear('tanggal_transaksi', Carbon::now()->year)
                ->whereMonth('tanggal_transaksi', Carbon::now()->month);
        } elseif ($jenis === 'jenis-harian') {
            $query->where('jenis_retribusi', 'Harian');
        } elseif ($jenis === 'jenis-bulanan') {
            $query->where('jenis_retribusi', 'Bulanan');
        }

        $retribusiDetailQuery = clone $query;
        if ($urutan === 'abjad') {
            $retribusiDetailQuery
                ->orderByRaw('LOWER(nama_wajib_pajak) ASC')
                ->orderByDesc('tanggal_transaksi')
                ->orderByDesc('created_at');
        } elseif ($urutan === 'input') {
            $retribusiDetailQuery
                ->orderByDesc('created_at')
                ->orderByDesc('id');
        } else {
            $retribusiDetailQuery
                ->orderByDesc('tanggal_transaksi')
                ->orderByDesc('created_at')
                ->orderByRaw('LOWER(nama_wajib_pajak) ASC');
        }
        $retribusis = $retribusiDetailQuery->get();

        $rekapQuery = (clone $query)
            ->selectRaw('nama_wajib_pajak, COUNT(*) as jumlah_nota, SUM(nominal) as total_nominal')
            ->selectRaw('MAX(tanggal_transaksi) as pembayaran_terbaru, MAX(created_at) as input_terbaru')
            ->groupBy('nama_wajib_pajak')
            ->when($urutan === 'pembayaran', fn ($query) => $query->orderByDesc('pembayaran_terbaru'))
            ->when($urutan === 'input', fn ($query) => $query->orderByDesc('input_terbaru'))
            ->when($urutan === 'abjad', fn ($query) => $query->orderByRaw('LOWER(nama_wajib_pajak) ASC'))
            ->orderByRaw('LOWER(nama_wajib_pajak) ASC');
        $rekapWajibPajak = $rekapQuery->get();

        $periodeLabel = $awalPeriode
            ? $awalPeriode->locale('id')->translatedFormat('F Y')
            : ($filterTahun
                ? 'Tahun '.$tahunDipilih
                : match ($jenis) {
                    'harian' => Carbon::today()->locale('id')->translatedFormat('d F Y'),
                    'bulanan' => Carbon::now()->locale('id')->translatedFormat('F Y'),
                    'jenis-harian' => 'Seluruh periode · Retribusi Harian',
                    'jenis-bulanan' => 'Seluruh periode · Retribusi Bulanan',
                    default => 'Seluruh periode',
                });

        // Opsi tahun: 10 tahun sebelumnya + tahun berjalan + 10 tahun ke depan.
        // Tahun yang punya data tetap disertakan meski di luar rentang tersebut.
        $tahunSekarang = (int) Carbon::now()->format('Y');
        $tahunBersamaData = Retribusi::query()
            ->get(['tanggal_transaksi'])
            ->map(fn ($item) => (int) Carbon::parse($item->tanggal_transaksi)->format('Y'))
            ->unique()
            ->values()
            ->all();

        $tahunOptions = array_values(array_unique(array_merge(
            range($tahunSekarang - 10, $tahunSekarang + 10),
            $tahunBersamaData
        )));
        rsort($tahunOptions);

        // Bulan yang ditampilkan hanya bulan yang benar-benar memiliki data,
        // pada tahun yang dipilih (atau seluruh data jika tahun belum dipilih).
        $queryBulan = Retribusi::query();
        if ($tahunDipilih) {
            $queryBulan->whereYear('tanggal_transaksi', $tahunDipilih);
        }

        $bulanBersamaData = $queryBulan
            ->get(['tanggal_transaksi'])
            ->map(fn ($item) => (int) Carbon::parse($item->tanggal_transaksi)->format('n'))
            ->unique()
            ->sort()
            ->values()
            ->all();

        $bulanOptions = [];
        foreach ($bulanBersamaData as $bulan) {
            $bulanOptions[$bulan] = Carbon::create(2026, $bulan, 1)->locale('id')->translatedFormat('F');
        }

        // Variabel lama tetap dikirimkan agar tautan/pegujian existing tidak rusak.
        $periodeInput = $periode ?? Carbon::now()->format('Y-m');
        $periodeOptions = [];
        foreach ($bulanBersamaData as $bulan) {
            $tahunReferensi = $tahunDipilih ?? $tahunSekarang;
            $nilaiPeriode = sprintf('%04d-%02d', $tahunReferensi, $bulan);
            $periodeOptions[$nilaiPeriode] = Carbon::create($tahunReferensi, $bulan, 1)
                ->locale('id')
                ->translatedFormat('F Y');
        }

        $totalPemasukan = (clone $query)->sum('nominal');
        $totalTransaksi = (clone $query)->count();

        return view('rekapitulasi', compact(
            'jenis',
            'periode',
            'periodeInput',
            'periodeOptions',
            'periodeLabel',
            'urutan',
            'tahunDipilih',
            'bulanDipilihAngka',
            'tahunOptions',
            'bulanOptions',
            'totalPemasukan',
            'totalTransaksi',
            'retribusis',
            'rekapWajibPajak'
        ));
    }

    private function retribusiRules(Request $request, ?Retribusi $retribusi = null): array
    {
        $existsPelanggan = $retribusi
            ? Rule::exists('pelanggans', 'id')
            : Rule::exists('pelanggans', 'id')->whereNotNull('urutan');
        $periodeTagihanRules = $request->input('jenis_retribusi') === 'Harian'
            ? ['required', 'date_format:Y-m-d', 'before_or_equal:today']
            : ['required', 'date_format:Y-m'];
        $formatPeriode = $request->input('jenis_retribusi') === 'Harian'
            ? '/^\d{4}-\d{2}-\d{2}$/'
            : '/^\d{4}-(0[1-9]|1[0-2])$/';
        $periodeAkhirValid = function ($attribute, $value, $fail) use ($request, $formatPeriode): void {
            if ($value === null || $value === '') {
                return;
            }

            $awal = $request->input('periode_tagihan');

            if (is_string($awal) && is_string($value)
                && preg_match($formatPeriode, $awal)
                && preg_match($formatPeriode, $value)
                && $value < $awal) {
                $fail('Periode akhir tidak boleh lebih awal daripada periode awal.');
            }
        };

        return [
            'tanggal_transaksi' => ['required', 'date', 'before_or_equal:today'],
            'pelanggan_id' => [
                'required',
                $existsPelanggan,
                $this->cegahSetoranDuplikat($request, $retribusi),
            ],
            'jenis_retribusi' => ['required', Rule::in(['Harian', 'Bulanan'])],
            'periode_tagihan' => $periodeTagihanRules,
            'periode_tagihan_sampai' => [
                'nullable',
                'date_format:'.($request->input('jenis_retribusi') === 'Harian' ? 'Y-m-d' : 'Y-m'),
                ...($request->input('jenis_retribusi') === 'Harian' ? ['before_or_equal:today'] : []),
                $periodeAkhirValid,
            ],
            'nominal' => ['required', 'numeric', 'min:1000'],
            'bukti_nota' => $retribusi
                ? ['nullable', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096']
                : ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:4096'],
        ];
    }

    private function cegahSetoranDuplikat(Request $request, ?Retribusi $retribusi): Closure
    {
        return function ($attribute, $value, $fail) use ($request, $retribusi): void {
            $tanggal = $request->input('tanggal_transaksi');
            $jenis = $request->input('jenis_retribusi');
            $periodeAwal = $request->input('periode_tagihan');
            $periodeAkhir = $request->input('periode_tagihan_sampai') ?: $periodeAwal;
            $formatPeriode = $jenis === 'Harian'
                ? '/^\d{4}-\d{2}-\d{2}$/'
                : '/^\d{4}-(0[1-9]|1[0-2])$/';

            if (! $tanggal || ! $jenis
                || ! is_string($periodeAwal) || ! preg_match($formatPeriode, $periodeAwal)
                || ! is_string($periodeAkhir) || ! preg_match($formatPeriode, $periodeAkhir)
                || $periodeAkhir < $periodeAwal) {
                return;
            }

            $pelanggan = Pelanggan::find($value);

            if (! $pelanggan) {
                return;
            }

            $sudahTercatat = Retribusi::query()
                ->where('nama_wajib_pajak', $pelanggan->nama_wajib_pajak)
                ->where('tanggal_transaksi', $tanggal)
                ->where('jenis_retribusi', $jenis)
                ->where('periode', $periodeAwal)
                ->where(function ($query) use ($periodeAwal, $periodeAkhir) {
                    $query->where('periode_sampai', $periodeAkhir);

                    if ($periodeAwal === $periodeAkhir) {
                        $query->orWhereNull('periode_sampai');
                    }
                })
                ->when($retribusi, fn ($query) => $query->whereKeyNot($retribusi->id))
                ->exists();

            if ($sudahTercatat) {
                $fail('Tagihan untuk '.$pelanggan->nama_wajib_pajak.' pada tanggal pembayaran ini sudah tercatat. Gunakan periode tagihan yang berbeda atau ubah data yang sudah ada.');
            }
        };
    }

    private function retribusiMessages(): array
    {
        return [
            'tanggal_transaksi.before_or_equal' => 'Tanggal transaksi tidak boleh melebihi hari ini.',
            'periode_tagihan.required' => 'Periode tagihan wajib diisi.',
            'periode_tagihan.date_format' => 'Format periode tagihan tidak sesuai dengan jenis retribusi.',
            'periode_tagihan.before_or_equal' => 'Tanggal tagihan harian tidak boleh melebihi hari ini.',
            'periode_tagihan_sampai.date_format' => 'Format periode akhir tidak sesuai dengan jenis retribusi.',
            'periode_tagihan_sampai.before_or_equal' => 'Tanggal akhir layanan tidak boleh melebihi hari ini.',
            'pelanggan_id.exists' => 'Wajib Pajak tidak ditemukan pada daftar yang tersedia.',
            'nominal.min' => 'Nominal setoran minimal Rp 1.000.',
        ];
    }

    private function syncToSpreadsheet(Retribusi $retribusi): void
    {
        $gasUrl = config('services.google_script_url');

        if (empty($gasUrl)) {
            return;
        }

        try {
            Http::timeout(5)->post($gasUrl, [
                'tanggal_transaksi' => $retribusi->tanggal_transaksi,
                'periode_tagihan' => $retribusi->periode,
                'periode_tagihan_sampai' => $retribusi->periode_sampai,
                'nama_wajib_pajak' => $retribusi->nama_wajib_pajak,
                'jenis_retribusi' => $retribusi->jenis_retribusi,
                'nominal' => $retribusi->nominal,
                'bukti_nota' => asset('storage/'.$retribusi->bukti_nota),
            ]);
        } catch (\Exception $e) {
            // Tetap lanjutkan proses meski koneksi cloud offline
        }
    }
}
