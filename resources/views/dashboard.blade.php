<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Petugas - SIREKAP DLH Majalengka</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
</head>
<body class="bg-gray-100 text-gray-800 antialiased">

    <!-- NAVBAR -->
    <nav class="bg-emerald-700 text-white shadow-md sticky top-0 z-40">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center gap-2.5">
                    <i class="fas fa-leaf text-2xl text-yellow-400"></i>
                    <div>
                        <span class="font-bold text-base sm:text-lg leading-none block">SIREKAP DLH</span>
                        <span class="text-[11px] text-emerald-100 block">Kabupaten Majalengka</span>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <span class="hidden sm:inline text-xs bg-emerald-800 px-3 py-1.5 rounded-full">
                        <i class="fas fa-user-circle mr-1"></i> {{ Auth::user()->name ?? 'Petugas' }}
                    </span>
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="bg-red-600 hover:bg-red-700 text-white text-xs font-bold px-3.5 py-2 rounded-lg transition flex items-center gap-1.5">
                            <i class="fas fa-sign-out-alt"></i> Keluar
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </nav>

    <main class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-6">

        <!-- TOMBOL MENU NAVIGASI REKAP -->
        <div class="flex flex-wrap gap-2.5 mb-6">
            <a href="{{ route('dashboard') }}" class="bg-emerald-700 text-white text-xs font-bold px-4 py-2.5 rounded-lg shadow flex items-center gap-2">
                <i class="fas fa-home"></i> Dashboard Input
            </a>
            <a href="{{ route('rekapitulasi', ['jenis' => 'retribusi']) }}" class="bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold px-4 py-2.5 rounded-lg shadow flex items-center gap-2 transition">
                <i class="fas fa-chart-bar"></i> Rekap Retribusi
            </a>
            <a href="{{ route('rekapitulasi', ['jenis' => 'jenis-harian']) }}" class="bg-emerald-800 hover:bg-amber-700 text-white text-xs font-bold px-4 py-2.5 rounded-lg shadow flex items-center gap-2 transition">
                <i class="fas fa-receipt"></i> Retribusi Harian
            </a>
            <a href="{{ route('rekapitulasi', ['jenis' => 'jenis-bulanan']) }}" class="bg-emerald-800 hover:bg-purple-700 text-white text-xs font-bold px-4 py-2.5 rounded-lg shadow flex items-center gap-2 transition">
                <i class="fas fa-file-invoice"></i> Retribusi Bulanan
            </a>
        </div>

        @if (session('status'))
            <div class="mb-5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                {{ session('status') }}
            </div>
        @endif

        <!-- AREA STATISTIK DASHBOARD -->
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 mb-6">
            <div class="bg-white rounded-xl shadow p-5 border-l-4 border-emerald-500 flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-gray-500 uppercase mb-1">Setoran Hari Ini</p>
                    <h4 class="text-xl font-extrabold text-gray-800">Rp {{ number_format($pendapatanHariIni ?? 0, 0, ',', '.') }}</h4>
                </div>
                <div class="w-12 h-12 bg-emerald-100 rounded-full flex items-center justify-center text-emerald-600 text-xl">
                    <i class="fas fa-hand-holding-dollar"></i>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow p-5 border-l-4 border-blue-500 flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-gray-500 uppercase mb-1">Total Kas Masuk</p>
                    <h4 class="text-xl font-extrabold text-gray-800">Rp {{ number_format($totalPendapatan ?? 0, 0, ',', '.') }}</h4>
                </div>
                <div class="w-12 h-12 bg-blue-100 rounded-full flex items-center justify-center text-blue-600 text-xl">
                    <i class="fas fa-wallet"></i>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow p-5 border-l-4 border-orange-500 flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-gray-500 uppercase mb-1">Total Transaksi</p>
                    <h4 class="text-xl font-extrabold text-gray-800">{{ number_format($totalTransaksi ?? 0, 0, ',', '.') }} <span class="text-xs font-medium text-gray-500">Nota</span></h4>
                </div>
                <div class="w-12 h-12 bg-orange-100 rounded-full flex items-center justify-center text-orange-600 text-xl">
                    <i class="fas fa-file-invoice"></i>
                </div>
            </div>

            <div class="bg-white rounded-xl shadow p-5 border-l-4 border-purple-500 flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-gray-500 uppercase mb-1">Wajib Pajak Aktif</p>
                    <h4 class="text-xl font-extrabold text-gray-800">{{ number_format($jumlahWP ?? 0, 0, ',', '.') }} <span class="text-xs font-medium text-gray-500">Titik</span></h4>
                </div>
                <div class="w-12 h-12 bg-purple-100 rounded-full flex items-center justify-center text-purple-600 text-xl">
                    <i class="fas fa-users"></i>
                </div>
            </div>
        </div>

        <!-- ALERT ERROR & SUKSES -->
        @if ($errors->any())
            <div class="mb-5 p-4 bg-red-100 border border-red-400 text-red-700 text-xs rounded-xl">
                <strong>Gagal Menyimpan!</strong> Periksa hal berikut:
                <ul class="list-disc pl-5 mt-1">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @if(session('success'))
            <div class="mb-5 p-4 bg-emerald-100 border border-emerald-400 text-emerald-800 text-xs font-semibold rounded-xl flex items-center gap-2">
                <i class="fas fa-check-circle text-base"></i> {{ session('success') }}
            </div>
        @endif

        @if(session('error'))
            <div class="mb-5 p-4 bg-red-100 border border-red-400 text-red-700 text-xs font-semibold rounded-xl flex items-center gap-2">
                <i class="fas fa-exclamation-circle text-base"></i> {{ session('error') }}
            </div>
        @endif

        <!-- LAYOUT 2 KOLOM: FORM INPUT (KIRI) & RIWAYAT TABEL (KANAN) -->
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">

            <!-- KOLOM KIRI: FORM CATAT PEMBAYARAN -->
            <div class="lg:col-span-4">
                <div class="bg-white rounded-2xl shadow p-6">
                    <div class="flex items-center justify-between border-b pb-3 mb-4">
                        <h3 class="text-base font-bold text-gray-800 flex items-center gap-2">
                            <i class="fas fa-plus-circle text-emerald-600"></i> Catat Pembayaran
                        </h3>
                        <button type="button" onclick="openModalWP()"
                            class="text-[11px] bg-emerald-50 hover:bg-emerald-100 text-emerald-700 font-bold px-2.5 py-1.5 rounded-lg border border-emerald-200 transition">
                            + Wajib Pajak Baru
                        </button>
                    </div>

                    <form id="retribusiForm" action="{{ route('retribusi.store') }}" method="POST" enctype="multipart/form-data" class="space-y-4">
                        @csrf
                        @foreach (['tahun', 'bulan', 'wajib_pajak', 'page', 'riwayat_terbaru_page'] as $queryField)
                            @if (request()->query($queryField) !== null)
                                <input type="hidden" name="{{ $queryField }}" value="{{ request()->query($queryField) }}">
                            @endif
                        @endforeach

                        <!-- 1. Tanggal Transaksi (Maksimal Hari Ini) -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1.5">Tanggal Pembayaran Diterima</label>
                            <input type="date" name="tanggal_transaksi" value="{{ date('Y-m-d') }}" max="{{ date('Y-m-d') }}" required
                                class="w-full px-3.5 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-600 outline-none">
                        </div>

                        <!-- 2. Daftar Wajib Pajak -->
                        <div class="relative">
                            <label for="wpSelectButton" class="block text-xs font-bold text-gray-700 mb-1.5">Nama Wajib Pajak</label>
                            <select id="wpSelect" name="pelanggan_id" tabindex="-1" aria-hidden="true"
                                class="sr-only">
                                <option value="">-- Pilih Nama Wajib Pajak --</option>
                                @foreach($pelanggans as $p)
                                    <option value="{{ $p->id }}"
                                        data-tarif="{{ $p->tarif_default }}"
                                        data-jenis-retribusi="{{ $p->jenis_retribusi }}">
                                        {{ $p->nama_wajib_pajak }}
                                    </option>
                                @endforeach
                            </select>
                            <button type="button" id="wpSelectButton" aria-haspopup="listbox" aria-expanded="false"
                                class="w-full px-3.5 py-3 border border-gray-300 rounded-xl text-sm text-left focus:ring-2 focus:ring-emerald-600 outline-none bg-white flex items-center justify-between gap-3">
                                <span id="wpSelectLabel" class="truncate">-- Pilih Nama Wajib Pajak --</span>
                                <i class="fas fa-chevron-down text-xs text-gray-500"></i>
                            </button>
                            <div id="wpSelectMenu" role="listbox" aria-labelledby="wpSelectButton"
                                class="hidden absolute top-full left-0 right-0 mt-2 max-h-72 overflow-y-auto overscroll-contain rounded-xl border border-gray-200 bg-white shadow-xl z-50">
                            </div>
                        </div>

                        <!-- 3. Jenis Retribusi -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1.5">Jenis Retribusi</label>
                            <select id="jenisRetribusiSelect" name="jenis_retribusi" required
                                class="w-full px-3.5 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-600 outline-none bg-white">
                                <option value="">-- Pilih otomatis dari Wajib Pajak --</option>
                                <option value="Harian">Harian</option>
                                <option value="Bulanan">Bulanan</option>
                            </select>
                        </div>

                        <div id="periodeTagihanWrapper" class="hidden">
                            <p id="periodeTagihanLabel" class="block text-xs font-bold text-gray-700 mb-1.5">Rentang Tagihan</p>
                            <div class="grid grid-cols-2 gap-2">
                                <div>
                                    <label id="periodeTagihanAwalLabel" for="periodeTagihanAwalBulanan" class="mb-1 block text-[11px] font-semibold text-gray-600">Dari</label>
                                    <input type="month" id="periodeTagihanAwalBulanan" required disabled
                                        class="w-full px-3.5 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-600 outline-none">
                                    <input type="date" id="periodeTagihanAwalHarian" max="{{ date('Y-m-d') }}" required disabled
                                        class="hidden w-full px-3.5 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-600 outline-none">
                                </div>
                                <div>
                                    <label id="periodeTagihanAkhirLabel" for="periodeTagihanAkhirBulanan" class="mb-1 block text-[11px] font-semibold text-gray-600">Sampai (Opsional)</label>
                                    <input type="month" id="periodeTagihanAkhirBulanan" disabled
                                        class="w-full px-3.5 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-600 outline-none">
                                    <input type="date" id="periodeTagihanAkhirHarian" max="{{ date('Y-m-d') }}" disabled
                                        class="hidden w-full px-3.5 py-3 border border-gray-300 rounded-xl text-sm focus:ring-2 focus:ring-emerald-600 outline-none">
                                </div>
                            </div>
                            <p id="periodeTagihanHelp" class="mt-1 text-[11px] text-gray-500">Kosongkan tanggal/bulan akhir jika pembayaran hanya untuk satu periode.</p>
                        </div>

                        <!-- 5. Dropdown Nominal Setoran + Opsi Nominal Lainnya (Manual) -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1.5">Nominal Setoran (Rp)</label>
                            <select id="nominalSelect" name="nominal" required
                                class="w-full px-3.5 py-3 border border-gray-300 rounded-xl text-sm font-bold text-emerald-700 focus:ring-2 focus:ring-emerald-600 outline-none bg-white">
                                <option value="">-- Otomatis Terpilih / Pilih Tarif --</option>
                                @foreach($tarifOptions as $tarif)
                                    <option value="{{ $tarif }}">Rp {{ number_format($tarif, 0, ',', '.') }} (Tarif terdaftar)</option>
                                @endforeach
                                <option value="__CUSTOM__">+ Nominal Lainnya (Isi Manual)...</option>
                            </select>

                            <!-- Kolom Input Manual (Muncul Saat Memilih "Nominal Lainnya") -->
                            <div id="nominalManualWrapper" class="hidden mt-2">
                                <div class="relative">
                                    <span class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-sm font-bold text-gray-500">Rp</span>
                                    <input type="text" id="nominalManualInput" inputmode="numeric" autocomplete="off" placeholder="Ketik nominal (minimal 1000)..." disabled
                                        class="w-full pl-10 pr-3.5 py-2.5 border border-emerald-500 bg-emerald-50/40 rounded-xl text-sm font-bold text-emerald-800 focus:ring-2 focus:ring-emerald-600 outline-none">
                                    <input type="hidden" id="nominalManualValue" disabled>
                                </div>
                                <p id="nominalPreview" class="text-[11px] font-semibold text-emerald-700 mt-1">Terbaca: Rp 0</p>
                            </div>

                            <p class="text-[11px] text-gray-400 mt-1">*Otomatis menyesuaikan tarif Wajib Pajak, atau pilih "Nominal Lainnya" jika berbeda.</p>
                        </div>

                        <!-- 6. Upload Bukti Nota -->
                        <div>
                            <label class="block text-xs font-bold text-gray-700 mb-1.5">Upload Bukti Nota (JPG/PNG/PDF, Maks 4MB)</label>
                            <input type="file" id="buktiNotaInput" name="bukti_nota" accept=".jpg,.jpeg,.png,.pdf" required
                                class="w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 hover:file:bg-emerald-100 border border-gray-300 rounded-xl p-1.5">
                        </div>

                        <button type="submit" id="submitBtn"
                            class="w-full bg-emerald-700 hover:bg-emerald-800 text-white font-bold py-3.5 rounded-xl shadow-lg transition flex items-center justify-center gap-2 text-sm">
                            <i class="fas fa-save"></i> <span>Simpan & Catat Retribusi</span>
                        </button>
                        <p id="duplikatWarning" class="hidden mt-2 text-[11px] font-semibold text-red-600" role="alert"></p>
                        <p class="mt-2 text-[11px] text-gray-500">
                            <i class="fas fa-circle-info mr-1 text-emerald-600"></i>
                            Setoran dengan Wajib Pajak, tanggal, dan jenis retribusi yang sama tidak dapat disimpan dua kali.
                        </p>
                    </form>
                </div>

                <details class="mt-4 bg-white rounded-2xl shadow p-4">
                    <summary class="cursor-pointer text-xs font-bold text-gray-700 flex items-center gap-2">
                        <i class="fas fa-database text-emerald-600"></i> Daftar Nama Wajib Pajak ({{ $pelanggans->count() }})
                    </summary>
                    <p class="text-[11px] text-gray-500 mt-2 mb-3">Daftar nama wajib pajak.</p>

                    <div class="relative mb-3">
                        <i class="fas fa-search pointer-events-none absolute left-3 top-1/2 -translate-y-1/2 text-gray-400" aria-hidden="true"></i>
                        <input type="search" id="wajibPajakSearchInput" placeholder="Cari nama Wajib Pajak..."
                            class="w-full rounded-lg border border-gray-300 py-2 pl-9 pr-3 text-xs focus:border-emerald-600 focus:outline-none focus:ring-2 focus:ring-emerald-600">
                    </div>

                    <div class="max-h-72 overflow-y-auto">
                        <table id="wajibPajakTable" class="w-full text-left text-[11px]">
                            <thead class="bg-gray-50 text-gray-600 sticky top-0">
                                <tr>
                                    <th class="py-2 px-2">No</th>
                                    <th class="py-2 px-2">Nama Wajib Pajak</th>
                                    <th class="py-2 px-2">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y">
                                @foreach($pelanggans as $index => $p)
                                    <tr>
                                        <td class="py-2 px-2">{{ $index + 1 }}</td>
                                        <td class="py-2 px-2 font-semibold">{{ $p->nama_wajib_pajak }}</td>
                                        <td class="py-2 px-2 whitespace-nowrap">
                                            <button type="button" onclick="openEditMaster(this)"
                                                data-id="{{ $p->id }}"
                                                data-nama="{{ $p->nama_wajib_pajak }}"
                                                data-kategori="{{ $p->kategori }}"
                                                data-jenis-retribusi="{{ $p->jenis_retribusi }}"
                                                data-tarif="{{ $p->tarif_default }}"
                                                class="bg-amber-50 text-amber-700 hover:bg-amber-100 px-2 py-1 rounded font-semibold">
                                                Ubah
                                            </button>
                                            <form action="{{ route('pelanggan.destroy', $p->id) }}" method="POST" class="inline-block" onsubmit="return confirm('Hapus Wajib Pajak ini dari master data?')">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="bg-red-50 text-red-600 hover:bg-red-100 px-2 py-1 rounded font-semibold">Hapus</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </details>
            </div>

            <!-- KOLOM KANAN: TABEL RIWAYAT PENERIMAAN -->
            <div class="lg:col-span-8">
                <div class="bg-white rounded-2xl shadow p-6">
                    <div class="flex flex-col gap-4 border-b pb-4 mb-4">
                        <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
                            <div>
                                <h3 class="text-base font-bold text-gray-800 flex items-center gap-2">
                                    <i class="fas fa-list-alt text-emerald-600"></i> Riwayat Penerimaan Retribusi
                                </h3>
                                <p class="mt-1 text-[11px] text-gray-500">
                                    Rekap berikut berdasarkan tanggal pembayaran diterima. Tagihan yang dibayar ditampilkan terpisah pada setiap data.
                                </p>
                            </div>

                            <div class="relative w-full sm:w-64">
                                <span class="absolute inset-y-0 left-0 pl-3 flex items-center text-gray-400">
                                    <i class="fas fa-search text-xs"></i>
                                </span>
                                <input type="text" id="searchInput" placeholder="Cari Wajib Pajak..."
                                    class="w-full pl-9 pr-3 py-2 border border-gray-300 rounded-xl text-xs focus:ring-2 focus:ring-emerald-600 outline-none">
                            </div>
                        </div>

                        <form method="GET" action="{{ route('dashboard') }}"
                            class="grid grid-cols-1 sm:grid-cols-3 items-end gap-2" id="riwayatPeriodeForm">
                            <div>
                                <label for="riwayatTahun" class="block text-[11px] font-bold text-gray-600 mb-1">Tahun Pembayaran</label>
                                <select id="riwayatTahun" name="tahun" onchange="this.form.submit()"
                                    class="px-3 py-2 border border-gray-300 rounded-lg text-xs bg-white min-w-28">
                                    @foreach ($tahunOptions as $tahunOption)
                                        <option value="{{ $tahunOption }}" @selected($tahunDipilih === $tahunOption)>
                                            {{ $tahunOption }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="riwayatBulan" class="block text-[11px] font-bold text-gray-600 mb-1">Bulan Pembayaran</label>
                                <select id="riwayatBulan" name="bulan" onchange="this.form.submit()"
                                    class="px-3 py-2 border border-gray-300 rounded-lg text-xs bg-white min-w-32">
                                    @foreach ($bulanOptions as $nilaiBulan => $labelBulan)
                                        <option value="{{ $nilaiBulan }}" @selected($bulanDipilih === $nilaiBulan)>
                                            {{ $labelBulan }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div>
                                <label for="riwayatWajibPajak" class="block text-[11px] font-bold text-gray-600 mb-1">Nama Wajib Pajak</label>
                                <select id="riwayatWajibPajak" name="wajib_pajak" onchange="this.form.submit()"
                                    class="w-full px-3 py-2 border border-gray-300 rounded-lg text-xs bg-white">
                                    <option value="">-- Semua Wajib Pajak --</option>
                                    @foreach ($pelanggans as $pelanggan)
                                        <option value="{{ $pelanggan->nama_wajib_pajak }}" @selected($wajibPajakDipilih === $pelanggan->nama_wajib_pajak)>
                                            {{ $pelanggan->nama_wajib_pajak }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                        </form>

                        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                            <div class="rounded-xl border border-blue-100 bg-blue-50 px-4 py-3">
                                <p class="text-[10px] font-bold uppercase text-blue-600">Wajib Pajak Membayar</p>
                                <p class="mt-1 text-xl font-extrabold text-gray-800">{{ number_format($riwayatJumlahWajibPajak, 0, ',', '.') }}</p>
                                <p class="text-[10px] text-gray-500">Tanggal pembayaran: {{ $riwayatPeriode }}</p>
                            </div>
                            <div class="rounded-xl border border-emerald-100 bg-emerald-50 px-4 py-3">
                                <p class="text-[10px] font-bold uppercase text-emerald-700">Jumlah Transaksi</p>
                                <p class="mt-1 text-xl font-extrabold text-gray-800">{{ number_format($riwayatJumlahTransaksi, 0, ',', '.') }}</p>
                                <p class="text-[10px] text-gray-500">Tanggal pembayaran: {{ $riwayatPeriode }}</p>
                            </div>
                            <div class="rounded-xl border border-amber-100 bg-amber-50 px-4 py-3">
                                <p class="text-[10px] font-bold uppercase text-amber-700">Nilai Transaksi</p>
                                <p class="mt-1 text-xl font-extrabold text-gray-800">Rp {{ number_format($riwayatNilaiTransaksi, 0, ',', '.') }}</p>
                                <p class="text-[10px] text-gray-500">Tanggal pembayaran: {{ $riwayatPeriode }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full text-left border-collapse" id="riwayatTable">
                            <thead>
                                <tr class="bg-gray-50 text-gray-600 text-[11px] uppercase border-b">
                                    <th class="py-3 px-3">Pembayaran Diterima</th>
                                    <th class="py-3 px-3">Wajib Pajak</th>
                                    <th class="py-3 px-3">Nominal</th>
                                    <th class="py-3 px-3 text-center">Nota</th>
                                    <th class="py-3 px-3 text-center">Aksi</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-100 text-xs">
                                @forelse ($retribusis as $item)
                                    <tr class="hover:bg-emerald-50/40 transition">
                                        <td class="py-3 px-3 whitespace-nowrap">{{ \Carbon\Carbon::parse($item->tanggal_transaksi)->format('d/m/Y') }}</td>
                                        <td class="py-3 px-3 font-semibold text-gray-800">
                                            {{ $item->nama_wajib_pajak }}
                                            <span class="block text-[10px] font-normal text-gray-500">{{ $item->jenis_retribusi }}</span>
                                            <span class="block text-[10px] font-normal text-blue-700">
                                                Tagihan: {{ $item->periode_tagihan_label }}
                                            </span>
                                        </td>
                                        <td class="py-3 px-3 font-bold text-emerald-700 whitespace-nowrap">
                                            Rp {{ number_format($item->nominal, 0, ',', '.') }}
                                        </td>
                                        <td class="py-3 px-3 text-center whitespace-nowrap">
                                            <a href="{{ asset('storage/' . $item->bukti_nota) }}" target="_blank"
                                                class="inline-flex items-center gap-1 bg-blue-50 text-blue-600 hover:bg-blue-100 px-2.5 py-1 rounded-lg font-semibold">
                                                <i class="fas fa-eye"></i> Lihat
                                            </a>
                                        </td>
                                        <td class="py-3 px-3 text-center whitespace-nowrap">
                                            <div class="inline-flex items-center gap-1.5">
                                                <button type="button" onclick="openEditRetribusi(this)"
                                                    data-id="{{ $item->id }}"
                                                    data-tanggal="{{ \Carbon\Carbon::parse($item->tanggal_transaksi)->format('Y-m-d') }}"
                                                    data-pelanggan-id="{{ $item->pelanggan_id }}"
                                                    data-nama="{{ $item->nama_wajib_pajak }}"
                                                    data-jenis-retribusi="{{ $item->jenis_retribusi }}"
                                                    data-periode-tagihan="{{ $item->periode }}"
                                                    data-periode-tagihan-sampai="{{ $item->periode_sampai }}"
                                                    data-nominal="{{ $item->nominal }}"
                                                    data-nota="{{ $item->bukti_nota }}"
                                                    class="inline-flex items-center gap-1 bg-amber-50 text-amber-700 hover:bg-amber-100 px-2.5 py-1 rounded-lg font-semibold">
                                                    <i class="fas fa-edit"></i> Ubah
                                                </button>
                                                <form action="{{ route('retribusi.destroy', $item->id) }}" method="POST" class="inline-block">
                                                    @csrf
                                                    @method('DELETE')
                                                    @foreach (['tahun', 'bulan', 'wajib_pajak', 'page', 'riwayat_terbaru_page'] as $queryField)
                                                        @if (request()->query($queryField) !== null)
                                                            <input type="hidden" name="{{ $queryField }}" value="{{ request()->query($queryField) }}">
                                                        @endif
                                                    @endforeach
                                                    <button type="submit" onclick="return confirm('Yakin ingin menghapus data setoran ini?')"
                                                        class="inline-flex items-center gap-1 bg-red-50 text-red-600 hover:bg-red-100 px-2.5 py-1 rounded-lg font-semibold">
                                                        <i class="fas fa-trash-alt"></i> Hapus
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="py-8 text-center text-gray-400">
                                            Belum ada data setoran retribusi tercatat.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    @if ($retribusis->total() > 0)
                                <div class="mt-4 flex flex-col gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                                    <p class="text-xs text-gray-500">
                                        Menampilkan {{ $retribusis->firstItem() }}–{{ $retribusis->lastItem() }}
                                        dari {{ $retribusis->total() }} transaksi.
                                    </p>
                                    <div>
                                        {{ $retribusis->onEachSide(1)->links() }}
                                    </div>
                                </div>
                    @endif
                </div>
            </div>

        </div>

        <section class="mt-6 bg-white rounded-2xl shadow p-6" aria-labelledby="riwayatTerbaruHeading">
            <div class="flex flex-col gap-1 border-b border-gray-100 pb-4 mb-4">
                <h3 id="riwayatTerbaruHeading" class="text-base font-bold text-gray-800 flex items-center gap-2">
                    <i class="fas fa-clock text-blue-600"></i> Riwayat Terbaru Data yang Ditambahkan
                </h3>
                <p class="text-[11px] text-gray-500">
                    Menampilkan 5 data penerimaan yang paling baru dimasukkan, terlepas dari filter periode di atas. Data lainnya tersedia di halaman berikutnya.
                </p>
            </div>

            <div class="overflow-x-auto">
                <table id="riwayatTerbaruTable" class="w-full text-left border-collapse">
                    <thead>
                        <tr class="bg-gray-50 text-gray-600 text-[11px] uppercase border-b">
                            <th class="py-3 px-3">Tanggal Input</th>
                            <th class="py-3 px-3">Wajib Pajak</th>
                            <th class="py-3 px-3">Jenis Retribusi</th>
                            <th class="py-3 px-3 text-right">Nominal</th>
                            <th class="py-3 px-3 text-center">Nota</th>
                            <th class="py-3 px-3 text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100 text-xs">
                        @forelse ($riwayatTerbaru as $itemTerbaru)
                            <tr class="hover:bg-blue-50/40 transition">
                                <td class="py-3 px-3 whitespace-nowrap">
                                    {{ $itemTerbaru->created_at?->timezone('Asia/Jakarta')->format('d/m/Y H:i') ?? '—' }} WIB
                                </td>
                                <td class="py-3 px-3 font-semibold text-gray-800">
                                    {{ $itemTerbaru->nama_wajib_pajak }}
                                </td>
                                <td class="py-3 px-3">
                                    {{ $itemTerbaru->jenis_retribusi ?? '—' }}
                                    <span class="block text-[10px] text-blue-700">Tagihan: {{ $itemTerbaru->periode_tagihan_label }}</span>
                                </td>
                                <td class="py-3 px-3 text-right font-bold text-emerald-700 whitespace-nowrap">
                                    Rp {{ number_format($itemTerbaru->nominal, 0, ',', '.') }}
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    @if ($itemTerbaru->bukti_nota)
                                        <a href="{{ asset('storage/' . $itemTerbaru->bukti_nota) }}" target="_blank" rel="noopener noreferrer"
                                            class="inline-flex items-center gap-1 bg-blue-50 text-blue-600 hover:bg-blue-100 px-2.5 py-1 rounded-lg font-semibold">
                                            <i class="fas fa-eye"></i> Lihat
                                        </a>
                                    @else
                                        <span class="text-gray-400">Tidak ada nota</span>
                                    @endif
                                </td>
                                <td class="py-3 px-3 text-center whitespace-nowrap">
                                    <button type="button" onclick="openEditRetribusi(this)"
                                        data-id="{{ $itemTerbaru->id }}"
                                        data-tanggal="{{ \Carbon\Carbon::parse($itemTerbaru->tanggal_transaksi)->format('Y-m-d') }}"
                                        data-pelanggan-id="{{ $itemTerbaru->pelanggan_id }}"
                                        data-nama="{{ $itemTerbaru->nama_wajib_pajak }}"
                                        data-jenis-retribusi="{{ $itemTerbaru->jenis_retribusi }}"
                                        data-periode-tagihan="{{ $itemTerbaru->periode }}"
                                        data-periode-tagihan-sampai="{{ $itemTerbaru->periode_sampai }}"
                                        data-nominal="{{ $itemTerbaru->nominal }}"
                                        data-nota="{{ $itemTerbaru->bukti_nota }}"
                                        class="inline-flex items-center gap-1 bg-amber-50 text-amber-700 hover:bg-amber-100 px-2.5 py-1 rounded-lg font-semibold">
                                        <i class="fas fa-edit"></i> Ubah
                                    </button>
                                    <form action="{{ route('retribusi.destroy', $itemTerbaru->id) }}" method="POST" class="inline-block ml-1">
                                        @csrf
                                        @method('DELETE')
                                        @foreach (['tahun', 'bulan', 'wajib_pajak', 'page', 'riwayat_terbaru_page'] as $queryField)
                                            @if (request()->query($queryField) !== null)
                                                <input type="hidden" name="{{ $queryField }}" value="{{ request()->query($queryField) }}">
                                            @endif
                                        @endforeach
                                        <button type="submit"
                                            onclick="return confirm('Yakin ingin menghapus data setoran ini?')"
                                            class="inline-flex items-center gap-1 bg-red-50 text-red-600 hover:bg-red-100 px-2.5 py-1 rounded-lg font-semibold">
                                            <i class="fas fa-trash-alt"></i> Hapus
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="py-8 text-center text-gray-400">
                                    Belum ada data penerimaan retribusi yang ditambahkan.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($riwayatTerbaru->total() > 0)
                <div class="mt-4 flex flex-col gap-3 border-t border-gray-100 pt-4 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-xs text-gray-500">
                        Menampilkan {{ $riwayatTerbaru->firstItem() }}–{{ $riwayatTerbaru->lastItem() }}
                        dari {{ $riwayatTerbaru->total() }} data terbaru.
                    </p>
                    <div>
                        {{ $riwayatTerbaru->onEachSide(1)->links() }}
                    </div>
                </div>
            @endif
        </section>
    </main>

    <!-- MODAL TAMBAH MASTER WAJIB PAJAK BARU -->
    <div id="modalWP" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center px-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h4 class="text-base font-bold text-gray-800">Tambah Master Wajib Pajak</h4>
                <button type="button" onclick="closeModalWP()" class="text-gray-400 hover:text-gray-600 text-lg">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form action="{{ route('pelanggan.store') }}" method="POST" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Nama Wajib Pajak / Lokasi Usaha</label>
                    <input type="text" name="nama_wajib_pajak" required placeholder="Contoh: Toko Sinar Jaya Majalengka"
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Jenis Retribusi</label>
                    <select name="jenis_retribusi" required class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm bg-white">
                        <option value="Harian">Harian</option>
                        <option value="Bulanan" selected>Bulanan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Kategori Objek</label>
                    <select name="kategori" required class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm bg-white">
                        <option value="Rumah Tangga">Rumah Tangga</option>
                        <option value="Tempat Usaha" selected>Tempat Usaha</option>
                        <option value="Industri / Instansi">Industri / Instansi</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Tarif Default per Bulan</label>
                    <select id="tambahWpTarifSelect" name="tarif_default" required onchange="toggleTarifManual('tambahWp')"
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm bg-white">
                        <option value="50000" selected>Rp 50.000 / bulan</option>
                        <option value="100000">Rp 100.000 / bulan</option>
                        <option value="150000">Rp 150.000 / bulan</option>
                        <option value="__CUSTOM__">Isi tarif manual</option>
                    </select>
                    <div id="tambahWpTarifManualWrapper" class="hidden mt-2">
                        <input type="text" id="tambahWpTarifManual" inputmode="numeric" autocomplete="off"
                            placeholder="Masukkan tarif (minimal Rp 1.000)" disabled
                            class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm">
                        <input type="hidden" id="tambahWpTarifManualValue" disabled>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeModalWP()" class="px-4 py-2 text-xs font-bold text-gray-600 bg-gray-100 rounded-xl">Batal</button>
                    <button type="submit" class="px-4 py-2 text-xs font-bold text-white bg-emerald-700 hover:bg-emerald-800 rounded-xl">Simpan ke Daftar</button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL UBAH DATA RETRIBUSI -->
    <div id="modalEditRetribusi" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center px-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6 max-h-[90vh] overflow-y-auto">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h4 class="text-base font-bold text-gray-800">Ubah Data Retribusi</h4>
                <button type="button" onclick="closeEditRetribusi()" class="text-gray-400 hover:text-gray-600 text-lg">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="editRetribusiForm" method="POST" enctype="multipart/form-data" class="space-y-4">
                @csrf
                @method('PUT')
                @foreach (['tahun', 'bulan', 'wajib_pajak', 'page', 'riwayat_terbaru_page'] as $queryField)
                    @if (request()->query($queryField) !== null)
                        <input type="hidden" name="{{ $queryField }}" value="{{ request()->query($queryField) }}">
                    @endif
                @endforeach

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Tanggal Pembayaran Diterima</label>
                    <input type="date" id="editTanggal" name="tanggal_transaksi" max="{{ date('Y-m-d') }}" required
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Nama Wajib Pajak</label>
                    <select id="editWpSelect" name="pelanggan_id" required
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm bg-white">
                        @foreach ($pelanggans as $pelanggan)
                            <option value="{{ $pelanggan->id }}" data-jenis-retribusi="{{ $pelanggan->jenis_retribusi }}">
                                {{ $pelanggan->nama_wajib_pajak }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Jenis Retribusi</label>
                    <select id="editJenisRetribusi" name="jenis_retribusi" required
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm bg-white">
                        <option value="Harian">Harian</option>
                        <option value="Bulanan">Bulanan</option>
                    </select>
                </div>

                <div id="editPeriodeTagihanWrapper">
                    <p id="editPeriodeTagihanLabel" class="block text-xs font-bold text-gray-700 mb-1">Rentang Tagihan</p>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <label id="editPeriodeTagihanAwalLabel" for="editPeriodeTagihanAwalBulanan" class="mb-1 block text-[11px] font-semibold text-gray-600">Dari</label>
                            <input type="month" id="editPeriodeTagihanAwalBulanan" required disabled
                                class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm">
                            <input type="date" id="editPeriodeTagihanAwalHarian" max="{{ date('Y-m-d') }}" required disabled
                                class="hidden w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm">
                        </div>
                        <div>
                            <label id="editPeriodeTagihanAkhirLabel" for="editPeriodeTagihanAkhirBulanan" class="mb-1 block text-[11px] font-semibold text-gray-600">Sampai (Opsional)</label>
                            <input type="month" id="editPeriodeTagihanAkhirBulanan" disabled
                                class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm">
                            <input type="date" id="editPeriodeTagihanAkhirHarian" max="{{ date('Y-m-d') }}" disabled
                                class="hidden w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm">
                        </div>
                    </div>
                    <p id="editPeriodeTagihanHelp" class="mt-1 text-[11px] text-gray-500">Kosongkan tanggal/bulan akhir jika pembayaran hanya untuk satu periode.</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Nominal Setoran (Rp)</label>
                    <input type="number" id="editNominal" name="nominal" min="1000" required
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm font-bold text-emerald-700">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Bukti Nota Saat Ini</label>
                    <a id="editNotaLink" href="#" target="_blank"
                        class="inline-flex items-center gap-1 text-xs font-semibold text-blue-600 hover:underline">
                        <i class="fas fa-eye"></i> Lihat nota tersimpan
                    </a>
                    <img id="editNotaImage" alt="Pratinjau bukti nota"
                        class="hidden mt-2 max-h-56 max-w-full rounded-lg border border-gray-200">
                    <iframe id="editNotaPdf" title="Pratinjau bukti nota PDF"
                        class="hidden mt-2 h-64 w-full rounded-lg border border-gray-200"></iframe>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Ganti Bukti Nota (Opsional)</label>
                    <input type="file" id="editBuktiNota" name="bukti_nota" accept=".jpg,.jpeg,.png,.pdf"
                        class="w-full text-xs text-gray-600 file:mr-3 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-xs file:font-bold file:bg-emerald-50 file:text-emerald-700 border border-gray-300 rounded-xl p-1.5">
                    <p class="text-[11px] text-gray-400 mt-1">Kosongkan jika tidak ingin mengganti nota.</p>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeEditRetribusi()" class="px-4 py-2 text-xs font-bold text-gray-600 bg-gray-100 rounded-xl">Batal</button>
                    <button type="submit" id="editSubmitBtn"
                        class="px-4 py-2 text-xs font-bold text-white bg-emerald-700 hover:bg-emerald-800 rounded-xl flex items-center gap-2">
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL UBAH MASTER WAJIB PAJAK -->
    <div id="modalEditMaster" class="fixed inset-0 bg-black/50 z-50 hidden items-center justify-center px-4">
        <div class="bg-white rounded-2xl shadow-2xl max-w-md w-full p-6">
            <div class="flex items-center justify-between border-b pb-3 mb-4">
                <h4 class="text-base font-bold text-gray-800">Ubah Master Wajib Pajak</h4>
                <button type="button" onclick="closeEditMaster()" class="text-gray-400 hover:text-gray-600 text-lg">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <form id="editMasterForm" method="POST" class="space-y-4">
                @csrf
                @method('PUT')

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Nama Wajib Pajak</label>
                    <input type="text" id="editMasterNama" name="nama_wajib_pajak" required maxlength="255"
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm">
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Kategori Objek</label>
                    <select id="editMasterKategori" name="kategori" required
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm bg-white">
                        <option value="Rumah Tangga">Rumah Tangga</option>
                        <option value="Tempat Usaha">Tempat Usaha</option>
                        <option value="Industri / Instansi">Industri / Instansi</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Jenis Retribusi</label>
                    <select id="editMasterJenisRetribusi" name="jenis_retribusi" required
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm bg-white">
                        <option value="Harian">Harian</option>
                        <option value="Bulanan">Bulanan</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-gray-700 mb-1">Tarif Default per Bulan</label>
                    <select id="editMasterTarif" name="tarif_default" required
                        onchange="toggleTarifManual('editMaster')"
                        class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm bg-white">
                        @foreach($tarifOptions as $tarif)
                            <option value="{{ $tarif }}">Rp {{ number_format($tarif, 0, ',', '.') }} / bulan</option>
                        @endforeach
                        <option value="__CUSTOM__">Isi tarif manual</option>
                    </select>
                    <div id="editMasterTarifManualWrapper" class="hidden mt-2">
                        <input type="text" id="editMasterTarifManual" inputmode="numeric" autocomplete="off"
                            placeholder="Masukkan tarif (minimal Rp 1.000)" disabled
                            class="w-full px-3.5 py-2.5 border border-gray-300 rounded-xl text-sm">
                        <input type="hidden" id="editMasterTarifManualValue" disabled>
                    </div>
                </div>

                <div class="flex justify-end gap-2 pt-2">
                    <button type="button" onclick="closeEditMaster()" class="px-4 py-2 text-xs font-bold text-gray-600 bg-gray-100 rounded-xl">Batal</button>
                    <button type="submit" id="editMasterSubmitBtn"
                        class="px-4 py-2 text-xs font-bold text-white bg-emerald-700 hover:bg-emerald-800 rounded-xl flex items-center gap-2">
                        <span>Simpan Perubahan</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- SCRIPT CASCADING DROPDOWN, AUTO-SELECT TARIF & NOMINAL MANUAL -->
    <script>
        function toggleTarifManual(prefix, nilaiManual = null) {
            const select = document.getElementById(`${prefix}TarifSelect`) || document.getElementById('editMasterTarif');
            const wrapper = document.getElementById(`${prefix}TarifManualWrapper`);
            const input = document.getElementById(`${prefix}TarifManual`);
            const valueInput = document.getElementById(`${prefix}TarifManualValue`);
            const manual = select.value === '__CUSTOM__';

            if (manual) {
                select.name = '';
                valueInput.name = 'tarif_default';
                valueInput.disabled = false;
                input.disabled = false;
                input.required = false;
                wrapper.classList.remove('hidden');
                if (nilaiManual !== null) {
                    setFormattedTariff(input, valueInput, nilaiManual);
                }
            } else {
                select.name = 'tarif_default';
                valueInput.name = '';
                valueInput.disabled = true;
                input.disabled = true;
                input.required = false;
                input.value = '';
                valueInput.value = '';
                wrapper.classList.add('hidden');
            }
        }

        function setFormattedTariff(displayInput, valueInput, value) {
            const digits = String(value ?? '').replace(/\D/g, '');
            displayInput.value = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
            valueInput.value = digits;
        }

        ['tambahWpTarifManual', 'editMasterTarifManual'].forEach(inputId => {
            const displayInput = document.getElementById(inputId);
            const valueInput = document.getElementById(`${inputId}Value`);

            displayInput.addEventListener('input', function () {
                setFormattedTariff(this, valueInput, this.value);
            });
        });

        async function requestJson(url, options = {}) {
            const response = await fetch(url, options);
            const data = await response.json().catch(() => ({}));
            if (!response.ok) {
                throw new Error(data.message || 'Permintaan gagal. Silakan coba lagi.');
            }
            return data;
        }

        const wpSelect = document.getElementById('wpSelect');
        const wpSelectButton = document.getElementById('wpSelectButton');
        const wpSelectLabel = document.getElementById('wpSelectLabel');
        const wpSelectMenu = document.getElementById('wpSelectMenu');
        const nominalSelect = document.getElementById('nominalSelect');
        const nominalManualWrapper = document.getElementById('nominalManualWrapper');
        const nominalManualInput = document.getElementById('nominalManualInput');
        const nominalPreview = document.getElementById('nominalPreview');
        const jenisRetribusiSelect = document.getElementById('jenisRetribusiSelect');

        function configureBillingPeriod(prefix, jenis, periodeAwal = '', periodeAkhir = '') {
            const isEdit = prefix === 'edit';
            const wrapper = document.getElementById(isEdit ? 'editPeriodeTagihanWrapper' : 'periodeTagihanWrapper');
            const idPrefix = isEdit ? 'editPeriodeTagihan' : 'periodeTagihan';
            const monthlyStart = document.getElementById(`${idPrefix}AwalBulanan`);
            const monthlyEnd = document.getElementById(`${idPrefix}AkhirBulanan`);
            const dailyStart = document.getElementById(`${idPrefix}AwalHarian`);
            const dailyEnd = document.getElementById(`${idPrefix}AkhirHarian`);
            const startLabel = document.getElementById(`${idPrefix}AwalLabel`);
            const endLabel = document.getElementById(`${idPrefix}AkhirLabel`);
            const help = document.getElementById(isEdit ? 'editPeriodeTagihanHelp' : 'periodeTagihanHelp');

            wrapper.classList.toggle('hidden', !jenis);
            [monthlyStart, monthlyEnd].forEach((input, index) => {
                input.disabled = jenis !== 'Bulanan';
                input.required = jenis === 'Bulanan' && index === 0;
                input.name = jenis === 'Bulanan'
                    ? (index === 0 ? 'periode_tagihan' : 'periode_tagihan_sampai')
                    : '';
                input.classList.toggle('hidden', jenis !== 'Bulanan');
            });
            [dailyStart, dailyEnd].forEach((input, index) => {
                input.disabled = jenis !== 'Harian';
                input.required = jenis === 'Harian' && index === 0;
                input.name = jenis === 'Harian'
                    ? (index === 0 ? 'periode_tagihan' : 'periode_tagihan_sampai')
                    : '';
                input.classList.toggle('hidden', jenis !== 'Harian');
            });

            if (jenis === 'Bulanan') {
                startLabel.htmlFor = monthlyStart.id;
                endLabel.htmlFor = monthlyEnd.id;
                startLabel.textContent = 'Mulai Bulan';
                endLabel.textContent = 'Sampai Bulan (Opsional)';
                help.textContent = 'Kosongkan akhir untuk satu bulan. Jika diisi, rentang bulan dihitung inklusif dan nominal menjadi total seluruh rentang.';
                monthlyStart.value = /^\d{4}-\d{2}$/.test(periodeAwal) ? periodeAwal : '';
                monthlyEnd.value = /^\d{4}-\d{2}$/.test(periodeAkhir) ? periodeAkhir : '';
                dailyStart.value = '';
                dailyEnd.value = '';
            } else if (jenis === 'Harian') {
                startLabel.htmlFor = dailyStart.id;
                endLabel.htmlFor = dailyEnd.id;
                startLabel.textContent = 'Dari Tanggal';
                endLabel.textContent = 'Sampai Tanggal (Opsional)';
                help.textContent = 'Kosongkan akhir untuk satu hari. Jika diisi, rentang tanggal dihitung inklusif dan nominal menjadi total seluruh rentang.';
                dailyStart.value = /^\d{4}-\d{2}-\d{2}$/.test(periodeAwal) ? periodeAwal : '';
                dailyEnd.value = /^\d{4}-\d{2}-\d{2}$/.test(periodeAkhir) ? periodeAkhir : '';
                monthlyStart.value = '';
                monthlyEnd.value = '';
            } else {
                startLabel.textContent = 'Dari';
                endLabel.textContent = 'Sampai';
                monthlyStart.value = '';
                monthlyEnd.value = '';
                dailyStart.value = '';
                dailyEnd.value = '';
                help.textContent = '';
            }
        }

        function closeWajibPajakMenu() {
            wpSelectMenu.classList.add('hidden');
            wpSelectButton.setAttribute('aria-expanded', 'false');
        }

        function syncWajibPajakDropdown() {
            const selectedOption = wpSelect.options[wpSelect.selectedIndex];
            wpSelectLabel.textContent = selectedOption.textContent.trim();
            wpSelectButton.setAttribute('aria-invalid', wpSelect.value ? 'false' : 'true');
            wpSelectMenu.querySelectorAll('[role="option"]').forEach(option => {
                const isSelected = option.dataset.value === wpSelect.value;
                option.setAttribute('aria-selected', String(isSelected));
                option.classList.toggle('bg-emerald-50', isSelected);
                option.classList.toggle('text-emerald-800', isSelected);
                option.classList.toggle('font-bold', isSelected);
            });
        }

        wpSelect.options && Array.from(wpSelect.options).forEach(option => {
            const item = document.createElement('button');
            item.type = 'button';
            item.role = 'option';
            item.dataset.value = option.value;
            item.textContent = option.textContent.trim();
            item.className = 'block w-full px-4 py-2.5 text-left text-sm text-gray-700 hover:bg-emerald-50 focus:bg-emerald-50 focus:outline-none';
            item.addEventListener('click', () => {
                wpSelect.value = option.value;
                wpSelect.dispatchEvent(new Event('change', { bubbles: true }));
                syncWajibPajakDropdown();
                closeWajibPajakMenu();
                wpSelectButton.focus();
            });
            wpSelectMenu.appendChild(item);
        });

        wpSelectButton.addEventListener('click', () => {
            const isOpen = wpSelectButton.getAttribute('aria-expanded') === 'true';
            if (isOpen) {
                closeWajibPajakMenu();
            } else {
                wpSelectMenu.classList.remove('hidden');
                wpSelectButton.setAttribute('aria-expanded', 'true');
            }
        });

        wpSelectButton.addEventListener('keydown', event => {
            if (event.key === 'ArrowDown') {
                event.preventDefault();
                wpSelectMenu.classList.remove('hidden');
                wpSelectButton.setAttribute('aria-expanded', 'true');
                const firstOption = wpSelectMenu.querySelector('[role="option"]');
                if (firstOption) {
                    firstOption.focus();
                }
            } else if (event.key === 'Escape') {
                closeWajibPajakMenu();
            }
        });

        wpSelectMenu.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                closeWajibPajakMenu();
                wpSelectButton.focus();
            }
        });

        document.addEventListener('click', event => {
            if (!event.target.closest('#wpSelectButton') && !event.target.closest('#wpSelectMenu')) {
                closeWajibPajakMenu();
            }
        });

        syncWajibPajakDropdown();

        function aktifkanNominalManual(nilaiAwal = '') {
            nominalManualWrapper.classList.remove('hidden');
            nominalManualInput.disabled = false;
            nominalManualInput.required = true;
            nominalSelect.name = '';
            const nominalManualValue = document.getElementById('nominalManualValue');
            nominalManualValue.name = 'nominal';
            nominalManualValue.disabled = false;
            setFormattedTariff(nominalManualInput, nominalManualValue, nilaiAwal);
            updatePreviewRupiah(nominalManualValue.value);
        }

        function nonaktifkanNominalManual() {
            nominalManualWrapper.classList.add('hidden');
            nominalManualInput.disabled = true;
            nominalManualInput.required = false;
            nominalManualInput.value = '';
            const nominalManualValue = document.getElementById('nominalManualValue');
            nominalManualValue.disabled = true;
            nominalManualValue.name = '';
            nominalManualValue.value = '';
            nominalSelect.name = 'nominal';
            nominalPreview.textContent = 'Terbaca: Rp 0';
        }

        function updatePreviewRupiah(nilai) {
            const angka = parseInt(String(nilai || '').replace(/\D/g, '') || '0', 10);
            nominalPreview.textContent = 'Terbaca: Rp ' + (isNaN(angka) ? 0 : angka).toLocaleString('id-ID');
        }

        nominalManualInput.addEventListener('input', function () {
            const nominalManualValue = document.getElementById('nominalManualValue');
            setFormattedTariff(this, nominalManualValue, this.value);
            updatePreviewRupiah(nominalManualValue.value);
        });

        wpSelect.addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            const tarif = selectedOption.dataset.tarif || '';
            const jenisRetribusi = selectedOption.dataset.jenisRetribusi;
            jenisRetribusiSelect.value = jenisRetribusi || '';
            configureBillingPeriod('create', jenisRetribusi || '');

            if (!tarif) {
                nonaktifkanNominalManual();
                nominalSelect.value = '';
                return;
            }

            // Cek apakah tarif tersedia di pilihan dropdown nominal
            const adaDiDropdown = Array.from(nominalSelect.options).some(opt => opt.value === String(tarif));
            if (adaDiDropdown) {
                nonaktifkanNominalManual();
                nominalSelect.value = String(tarif);
            } else {
                nominalSelect.value = '__CUSTOM__';
                aktifkanNominalManual(tarif);
            }
        });

        nominalSelect.addEventListener('change', function () {
            if (this.value === '__CUSTOM__') {
                aktifkanNominalManual('');
                nominalManualInput.focus();
            } else {
                nonaktifkanNominalManual();
            }
        });

        // Validasi ukuran file nota maksimal 4MB sebelum dikirim
        document.getElementById('buktiNotaInput').addEventListener('change', function () {
            if (this.files[0] && this.files[0].size > 4 * 1024 * 1024) {
                alert('Ukuran file bukti nota terlalu besar! Maksimal 4 MB.');
                this.value = '';
            }
        });

        jenisRetribusiSelect.addEventListener('change', function () {
            configureBillingPeriod('create', this.value);
        });

        // Kunci tombol simpan saat form dikirim agar tidak double-submit
        document.getElementById('retribusiForm').addEventListener('submit', function (event) {
            if (!wpSelect.value) {
                event.preventDefault();
                closeWajibPajakMenu();
                wpSelectButton.setAttribute('aria-invalid', 'true');
                wpSelectButton.focus();
                wpSelectMenu.classList.remove('hidden');
                wpSelectButton.setAttribute('aria-expanded', 'true');
                return;
            }

            const tanggal = this.querySelector('[name="tanggal_transaksi"]').value;
            const jenis = jenisRetribusiSelect.value;
            const peringatan = document.getElementById('duplikatWarning');
            peringatan.classList.add('hidden');

            if (tanggal && jenis) {
                const duplikat = Array.from(document.querySelectorAll('#riwayatTable [data-pelanggan-id]')).find(button =>
                    button.dataset.pelangganId === wpSelect.value
                    && button.dataset.tanggal === tanggal
                    && button.dataset.jenisRetribusi === jenis
                    && button.dataset.periodeTagihan === this.querySelector('[name="periode_tagihan"]')?.value
                    && (button.dataset.periodeTagihanSampai || button.dataset.periodeTagihan)
                        === (this.querySelector('[name="periode_tagihan_sampai"]')?.value || this.querySelector('[name="periode_tagihan"]')?.value)
                );

                if (duplikat) {
                    event.preventDefault();
                    closeWajibPajakMenu();
                    peringatan.textContent = `Tagihan ${duplikat.dataset.periodeTagihan} untuk ${duplikat.dataset.nama} pada tanggal pembayaran ${tanggal} sudah tercatat. Gunakan periode tagihan yang berbeda atau ubah data yang sudah ada.`;
                    peringatan.classList.remove('hidden');
                    return;
                }
            }

            const btn = document.getElementById('submitBtn');
            btn.disabled = true;
            btn.classList.add('opacity-70', 'cursor-not-allowed');
            btn.querySelector('span').textContent = 'Sedang Menyimpan...';
        });

        // Pencarian Real-Time di Tabel Riwayat
        document.getElementById('searchInput').addEventListener('keyup', function () {
            const keyword = this.value.toLowerCase();
            const rows = document.querySelectorAll('#riwayatTable tbody tr');
            rows.forEach(row => {
                const text = row.textContent.toLowerCase();
                row.style.display = text.includes(keyword) ? '' : 'none';
            });
        });

        document.getElementById('wajibPajakSearchInput').addEventListener('input', function () {
            const keyword = this.value.trim().toLocaleLowerCase('id');
            document.querySelectorAll('#wajibPajakTable tbody tr').forEach(row => {
                const nama = row.cells[1]?.textContent.trim().toLocaleLowerCase('id') || '';
                row.hidden = !nama.includes(keyword);
            });
        });

        // Kontrol Modal Tambah Wajib Pajak
        function openModalWP() {
            const modal = document.getElementById('modalWP');
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }
        function closeModalWP() {
            const modal = document.getElementById('modalWP');
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        const appBaseUrl = '{{ url('/') }}';

        function showModal(id) {
            const modal = document.getElementById(id);
            modal.classList.remove('hidden');
            modal.classList.add('flex');
        }

        function hideModal(id) {
            const modal = document.getElementById(id);
            modal.classList.add('hidden');
            modal.classList.remove('flex');
        }

        function openEditRetribusi(button) {
            const d = button.dataset;

            document.getElementById('editRetribusiForm').action = `${appBaseUrl}/retribusi/${d.id}`;
            document.getElementById('editTanggal').value = d.tanggal;
            document.getElementById('editJenisRetribusi').value = d.jenisRetribusi || 'Bulanan';
            configureBillingPeriod('edit', d.jenisRetribusi || 'Bulanan', d.periodeTagihan || '', d.periodeTagihanSampai || '');
            const editWpSelect = document.getElementById('editWpSelect');
            if (d.pelangganId) {
                editWpSelect.value = d.pelangganId;
            } else {
                const option = document.createElement('option');
                option.value = '';
                option.textContent = d.nama;
                option.dataset.jenisRetribusi = d.jenisRetribusi || '';
                option.selected = true;
                editWpSelect.appendChild(option);
            }
            document.getElementById('editNominal').value = d.nominal;

            const link = document.getElementById('editNotaLink');
            const imagePreview = document.getElementById('editNotaImage');
            const pdfPreview = document.getElementById('editNotaPdf');
            const notaUrl = d.nota ? `${appBaseUrl}/storage/${d.nota}` : '';
            const isPdf = d.nota?.toLowerCase().endsWith('.pdf') ?? false;
            link.href = notaUrl || '#';
            link.classList.toggle('hidden', !d.nota);
            imagePreview.src = !isPdf ? notaUrl : '';
            imagePreview.classList.toggle('hidden', !d.nota || isPdf);
            pdfPreview.src = isPdf ? notaUrl : '';
            pdfPreview.classList.toggle('hidden', !isPdf);
            document.getElementById('editBuktiNota').value = '';
            showModal('modalEditRetribusi');
        }

        function closeEditRetribusi() {
            hideModal('modalEditRetribusi');
        }

        document.getElementById('editWpSelect').addEventListener('change', function () {
            const selectedOption = this.options[this.selectedIndex];
            const jenis = selectedOption.dataset.jenisRetribusi || '';
            document.getElementById('editJenisRetribusi').value = jenis;
            configureBillingPeriod('edit', jenis);
        });

        document.getElementById('editJenisRetribusi').addEventListener('change', function () {
            const daily = this.value === 'Harian';
            const start = document.getElementById(daily ? 'editPeriodeTagihanAwalHarian' : 'editPeriodeTagihanAwalBulanan');
            const end = document.getElementById(daily ? 'editPeriodeTagihanAkhirHarian' : 'editPeriodeTagihanAkhirBulanan');
            configureBillingPeriod('edit', this.value, start.value, end.value);
        });

        function openEditMaster(button) {
            const d = button.dataset;

            document.getElementById('editMasterForm').action = `${appBaseUrl}/pelanggan/${d.id}`;
            document.getElementById('editMasterNama').value = d.nama;
            document.getElementById('editMasterKategori').value = d.kategori;
            document.getElementById('editMasterJenisRetribusi').value = d.jenisRetribusi;
            const tarifSelect = document.getElementById('editMasterTarif');
            const tarifTersedia = Array.from(tarifSelect.options).some(option => option.value === d.tarif);
            tarifSelect.value = tarifTersedia ? d.tarif : '__CUSTOM__';
            toggleTarifManual('editMaster', tarifTersedia ? null : d.tarif);

            showModal('modalEditMaster');
        }

        function closeEditMaster() {
            hideModal('modalEditMaster');
        }

        document.getElementById('editRetribusiForm').addEventListener('submit', function () {
            const btn = document.getElementById('editSubmitBtn');
            btn.disabled = true;
            btn.querySelector('span').textContent = 'Sedang Menyimpan...';
        });

        document.getElementById('editMasterForm').addEventListener('submit', function () {
            const btn = document.getElementById('editMasterSubmitBtn');
            btn.disabled = true;
            btn.querySelector('span').textContent = 'Sedang Menyimpan...';
        });
    </script>

</body>
</html>
