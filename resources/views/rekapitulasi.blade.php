<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Rekapitulasi Retribusi - DLH Majalengka</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 text-gray-800 antialiased">

    <div class="max-w-6xl mx-auto px-4 py-8">
        <div class="flex flex-wrap justify-between items-center gap-3 mb-6">
            <div>
                <h1 class="text-xl sm:text-2xl font-bold text-gray-800 uppercase">
                    @if ($jenis === 'retribusi')
                        Laporan Rekapitulasi Retribusi Sampah
                    @else
                        Laporan Rekapitulasi {{ match ($jenis) {
                            'jenis-harian' => 'Retribusi Harian',
                            'jenis-bulanan' => 'Retribusi Bulanan',
                            default => ucfirst($jenis),
                        } }} Retribusi Sampah
                    @endif
                </h1>
                <p class="text-xs text-gray-500">Dinas Lingkungan Hidup Kabupaten Majalengka</p>
                <p class="text-xs text-emerald-700 font-semibold mt-1">Periode pembayaran diterima: {{ $periodeLabel }}</p>
            </div>

            <div class="flex gap-2">
                <a href="{{ route('dashboard') }}" class="bg-gray-700 hover:bg-gray-800 text-white text-xs font-bold px-4 py-2.5 rounded-lg">
                    <i class="fas fa-arrow-left mr-1"></i> Kembali
                </a>
                <button onclick="window.print()" class="bg-emerald-700 hover:bg-emerald-800 text-white text-xs font-bold px-4 py-2.5 rounded-lg">
                    <i class="fas fa-print mr-1"></i> Cetak PDF
                </button>
            </div>
        </div>

        <form method="GET" action="{{ route('rekapitulasi', ['jenis' => $jenis]) }}"
            class="bg-white rounded-2xl shadow p-4 mb-6 flex flex-wrap items-end gap-3 print:hidden">
            <div>
                <label for="tahun" class="block text-xs font-bold text-gray-700 mb-1.5">Tahun Pembayaran</label>
                <select id="tahun" name="tahun" onchange="this.form.submit()"
                    class="px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm bg-white">
                    <option value="">-- Pilih Tahun --</option>
                    @foreach ($tahunOptions as $tahunOption)
                        <option value="{{ $tahunOption }}" @selected($tahunDipilih === $tahunOption)>
                            {{ $tahunOption }}
                        </option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="bulan" class="block text-xs font-bold text-gray-700 mb-1.5">Bulan Pembayaran</label>
                <select id="bulan" name="bulan" onchange="this.form.submit()" @disabled(! $tahunDipilih)
                    class="px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm bg-white disabled:bg-gray-100 disabled:text-gray-400">
                    @if (empty($bulanOptions))
                        <option value="">Tidak ada data pada tahun ini</option>
                    @else
                        <option value="">-- Semua Bulan --</option>
                        @foreach ($bulanOptions as $nilaiBulan => $labelBulan)
                            <option value="{{ $nilaiBulan }}" @selected($bulanDipilihAngka === $nilaiBulan)>
                                {{ $labelBulan }}
                            </option>
                        @endforeach
                    @endif
                </select>
            </div>
            <div class="min-w-56 flex-1">
                <label for="rekapSearchInput" class="block text-xs font-bold text-gray-700 mb-1.5">Cari Wajib Pajak</label>
                <div class="relative">
                    <i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" aria-hidden="true"></i>
                    <input type="search" id="rekapSearchInput" placeholder="Ketik nama Wajib Pajak..."
                        class="w-full rounded-xl border border-gray-300 py-2.5 pl-9 pr-3 text-sm focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                </div>
            </div>
            <input type="hidden" name="urutan" value="{{ $urutan }}">
            <a href="{{ route('rekapitulasi', ['jenis' => $jenis]) }}"
                class="bg-gray-200 hover:bg-gray-300 text-gray-700 text-xs font-bold px-4 py-2.5 rounded-lg">
                <i class="fas fa-rotate-left mr-1"></i> Reset
            </a>
            <p class="w-full text-[11px] text-gray-500">Data tampil otomatis setelah tahun atau bulan dipilih, berdasarkan tanggal pembayaran diterima.</p>
        </form>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-6">
            <div class="bg-white rounded-2xl shadow p-5 border-l-4 border-emerald-600">
                <p class="text-xs font-bold text-gray-500 uppercase mb-1">Total Pemasukan</p>
                <p class="text-2xl font-extrabold text-emerald-700">Rp {{ number_format($totalPemasukan, 0, ',', '.') }}</p>
                <p class="text-xs text-gray-500 mt-1">Berdasarkan tanggal pembayaran diterima</p>
            </div>
            <div class="bg-white rounded-2xl shadow p-5 border-l-4 border-blue-600">
                <p class="text-xs font-bold text-gray-500 uppercase mb-1">Jumlah Transaksi</p>
                <p class="text-2xl font-extrabold text-gray-800">{{ number_format($totalTransaksi, 0, ',', '.') }}</p>
                <p class="text-xs text-gray-500 mt-1">Berdasarkan tanggal pembayaran diterima</p>
            </div>
        </div>

        <!-- TABEL REKAP PER WAJIB PAJAK -->
        <div class="bg-white rounded-2xl shadow p-6 mb-6">
            <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                <h2 class="text-sm font-bold text-gray-700 uppercase">Ringkasan Penerimaan per Wajib Pajak</h2>
                <form method="GET" action="{{ route('rekapitulasi', ['jenis' => $jenis]) }}" class="flex items-center gap-2 print:hidden">
                    @if ($tahunDipilih)
                        <input type="hidden" name="tahun" value="{{ $tahunDipilih }}">
                    @endif
                    @if ($bulanDipilihAngka)
                        <input type="hidden" name="bulan" value="{{ $bulanDipilihAngka }}">
                    @endif
                    <label for="urutanRingkasan" class="whitespace-nowrap text-xs font-semibold text-gray-600">Urutkan:</label>
                    <select id="urutanRingkasan" name="urutan" onchange="this.form.submit()"
                        class="rounded-lg border border-gray-300 bg-white px-3 py-2 text-xs">
                        <option value="abjad" @selected($urutan === 'abjad')>Abjad A–Z</option>
                        <option value="pembayaran" @selected($urutan === 'pembayaran')>Pembayaran terbaru</option>
                        <option value="input" @selected($urutan === 'input')>Input terbaru</option>
                    </select>
                </form>
            </div>
            <p class="-mt-2 mb-4 text-[11px] text-gray-500">Pilihan urutan juga berlaku untuk rincian transaksi di bawah.</p>
            <div class="overflow-x-auto">
                <table id="rekapWajibPajakTable" class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-emerald-700 text-white uppercase">
                            <th class="py-3 px-4">No</th>
                            <th class="py-3 px-4">Nama Wajib Pajak</th>
                            <th class="py-3 px-4 text-center">Jumlah Transaksi</th>
                            <th class="py-3 px-4 text-right">Total Setoran</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse($rekapWajibPajak as $index => $rk)
                            <tr>
                                <td class="py-3 px-4">{{ $index + 1 }}</td>
                                <td class="py-3 px-4 font-bold">{{ $rk->nama_wajib_pajak }}</td>
                                <td class="py-3 px-4 text-center">{{ $rk->jumlah_nota }} Nota</td>
                                <td class="py-3 px-4 text-right font-bold text-emerald-700">Rp {{ number_format($rk->total_nominal, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-6 text-center text-gray-400">Belum ada penerimaan pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- TABEL RINCIAN TRANSAKSI -->
        <div class="bg-white rounded-2xl shadow p-6">
            <div class="mb-4 flex flex-wrap items-baseline justify-between gap-2">
                <h2 class="text-sm font-bold text-gray-700 uppercase">Rincian Seluruh Transaksi Masuk</h2>
                <p class="text-[11px] text-gray-500">Urutan: {{ [
                    'abjad' => 'Abjad A–Z',
                    'pembayaran' => 'Pembayaran terbaru',
                    'input' => 'Input terbaru',
                ][$urutan] }}</p>
            </div>
            <div class="overflow-x-auto">
                <table id="rekapTransaksiTable" class="w-full text-left border-collapse text-xs">
                    <thead>
                        <tr class="bg-gray-100 text-gray-700 uppercase border-b">
                            <th class="py-3 px-4">Pembayaran Diterima</th>
                            <th class="py-3 px-4">Wajib Pajak</th>
                            <th class="py-3 px-4">Jenis Retribusi</th>
                            <th class="py-3 px-4">Tagihan untuk</th>
                            <th class="py-3 px-4 text-right">Nominal</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y">
                        @forelse($retribusis as $r)
                            <tr>
                                <td class="py-3 px-4">{{ \Carbon\Carbon::parse($r->tanggal_transaksi)->format('d/m/Y') }}</td>
                                <td class="py-3 px-4 font-semibold">{{ $r->nama_wajib_pajak }}</td>
                                <td class="py-3 px-4">{{ $r->jenis_retribusi }}</td>
                                <td class="py-3 px-4">{{ $r->periode_tagihan_label }}</td>
                                <td class="py-3 px-4 text-right font-bold">Rp {{ number_format($r->nominal, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="py-6 text-center text-gray-400">Belum ada transaksi pada periode ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <script>
        const rekapSearchInput = document.getElementById('rekapSearchInput');
        const rekapSearchTables = [
            document.getElementById('rekapWajibPajakTable'),
            document.getElementById('rekapTransaksiTable'),
        ];

        rekapSearchInput.addEventListener('input', function () {
            const keyword = this.value.trim().toLocaleLowerCase('id');

            rekapSearchTables.forEach(table => {
                table.querySelectorAll('tbody tr').forEach(row => {
                    if (row.querySelector('td[colspan]')) {
                        return;
                    }

                    const taxpayerName = row.cells[1]?.textContent;
                    row.hidden = !taxpayerName?.toLocaleLowerCase('id').includes(keyword);
                });
            });
        });
    </script>
</body>
</html>
