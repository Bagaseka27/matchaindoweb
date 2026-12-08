@extends('layouts.app')

@section('title', 'Kelola Master Barang')

@section('content')
<div class="space-y-6">
    <div>
        <h2 class="text-2xl font-bold text-gray-800">Kelola Master Barang</h2>
        <p class="mt-1 text-sm text-gray-500">Daftarkan nama dan satuan barang sebelum menambah stok ke cabang.</p>
    </div>

    @if(session('success'))
        <div class="rounded-lg border border-green-300 bg-green-100 px-4 py-3 text-green-700">{{ session('success') }}</div>
    @endif
    @if(session('error'))
        <div class="rounded-lg border border-red-300 bg-red-100 px-4 py-3 text-red-700">{{ session('error') }}</div>
    @endif
    @if($errors->any())
        <div class="rounded-lg border border-red-300 bg-red-100 px-4 py-3 text-red-700">
            <ul class="list-inside list-disc">
                @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
            </ul>
        </div>
    @endif

    <section class="rounded-xl bg-white p-5 shadow-md">
        <h3 class="mb-4 text-lg font-bold text-gray-800">Tambah Master Barang</h3>
        <form action="{{ route('bahan-baku.store') }}" method="POST" class="grid gap-4 md:grid-cols-[1fr_160px_180px_auto]">
            @csrf
            <div>
                <label for="nama_bahan" class="mb-1 block text-sm font-semibold text-gray-700">Nama Barang</label>
                <input id="nama_bahan" name="nama_bahan" value="{{ old('nama_bahan') }}" maxlength="100" required
                       placeholder="Contoh: Bubuk Matcha Premium"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-green-700 focus:outline-none focus:ring-2 focus:ring-green-700/20">
            </div>
            <div>
                <label for="satuan" class="mb-1 block text-sm font-semibold text-gray-700">Satuan</label>
                <select id="satuan" name="satuan" required
                        class="w-full rounded-lg border border-gray-300 bg-white px-3 py-2.5 focus:border-green-700 focus:outline-none focus:ring-2 focus:ring-green-700/20">
                    @foreach($daftarSatuan as $satuan)
                        <option value="{{ $satuan }}" @selected(old('satuan', 'pcs') === $satuan)>{{ $satuan }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="stok_gudang_awal" class="mb-1 block text-sm font-semibold text-gray-700">Stok Awal Gudang</label>
                <input id="stok_gudang_awal" name="stok_gudang_awal" type="number" min="0" step="0.01"
                       value="{{ old('stok_gudang_awal', 0) }}"
                       class="w-full rounded-lg border border-gray-300 px-3 py-2.5 focus:border-green-700 focus:outline-none focus:ring-2 focus:ring-green-700/20">
            </div>
            <div class="flex items-end">
                <button type="submit" class="w-full rounded-lg bg-[#2F593E] px-5 py-2.5 font-semibold text-white hover:bg-green-800 md:w-auto">
                    Tambah Barang
                </button>
            </div>
        </form>
    </section>

    <section class="overflow-hidden rounded-xl bg-white shadow-md">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b px-5 py-4">
            <h3 class="text-lg font-bold text-gray-800">Daftar Master Barang</h3>
            <form method="GET" action="{{ route('bahan-baku.index') }}" class="flex gap-2">
                <input name="search" value="{{ request('search') }}" placeholder="Cari nama barang..."
                       class="rounded-lg border border-gray-300 px-3 py-2 text-sm">
                <button class="rounded-lg bg-gray-700 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-800">Cari</button>
            </form>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-[#2F593E] text-white">
                    <tr>
                        <th class="px-5 py-3">Nama Barang</th>
                        <th class="px-5 py-3">Satuan</th>
                        <th class="px-5 py-3">Stok Gudang</th>
                        <th class="px-5 py-3">Tambah Stok Gudang</th>
                        <th class="px-5 py-3 text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($bahanBaku as $bahan)
                        <tr class="border-b hover:bg-gray-50">
                            <td class="px-5 py-3">
                                <form id="update-bahan-{{ $bahan->id_bahan }}" action="{{ route('bahan-baku.update', $bahan->id_bahan) }}" method="POST">
                                    @csrf
                                    @method('PUT')
                                    <label class="sr-only" for="nama-bahan-{{ $bahan->id_bahan }}">Nama {{ $bahan->nama_bahan }}</label>
                                    <input id="nama-bahan-{{ $bahan->id_bahan }}" name="nama_bahan" value="{{ $bahan->nama_bahan }}" maxlength="100" required
                                           class="w-full min-w-[220px] rounded-lg border border-gray-300 px-3 py-2">
                                </form>
                            </td>
                            <td class="px-5 py-3">
                                <label class="sr-only" for="satuan-bahan-{{ $bahan->id_bahan }}">Satuan {{ $bahan->nama_bahan }}</label>
                                <select id="satuan-bahan-{{ $bahan->id_bahan }}" name="satuan" form="update-bahan-{{ $bahan->id_bahan }}" required
                                        class="rounded-lg border border-gray-300 bg-white px-3 py-2">
                                    @foreach($daftarSatuan as $satuan)
                                        <option value="{{ $satuan }}" @selected($bahan->satuan === $satuan)>{{ $satuan }}</option>
                                    @endforeach
                                </select>
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 font-semibold text-gray-800">
                                {{ number_format((float) $bahan->jumlah_stok_gudang, 2, ',', '.') }} {{ $bahan->satuan }}
                            </td>
                            <td class="px-5 py-3">
                                <form action="{{ route('bahan-baku.restock-gudang', $bahan->id_bahan) }}" method="POST" class="flex min-w-[240px] gap-2">
                                    @csrf
                                    <label class="sr-only" for="jumlah-masuk-{{ $bahan->id_bahan }}">Jumlah stok masuk untuk {{ $bahan->nama_bahan }}</label>
                                    <input id="jumlah-masuk-{{ $bahan->id_bahan }}" name="jumlah" type="number" min="0.01" step="0.01" required
                                           placeholder="Jumlah masuk" class="w-full min-w-[120px] rounded-lg border border-gray-300 px-3 py-2">
                                    <button type="submit" class="rounded-lg bg-[#2F593E] px-3 py-2 text-sm font-semibold text-white hover:bg-green-800">
                                        Tambah
                                    </button>
                                </form>
                            </td>
                            <td class="px-5 py-3">
                                <div class="flex justify-center gap-2">
                                    <button type="submit" form="update-bahan-{{ $bahan->id_bahan }}"
                                            class="rounded-lg bg-yellow-500 px-4 py-2 text-sm font-semibold text-white hover:bg-yellow-600">
                                        Simpan
                                    </button>
                                    <form action="{{ route('bahan-baku.destroy', $bahan->id_bahan) }}" method="POST"
                                          onsubmit="return confirm(@js('Hapus master barang ' . $bahan->nama_bahan . '?'))">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="rounded-lg bg-red-600 px-4 py-2 text-sm font-semibold text-white hover:bg-red-700">
                                            Hapus
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-gray-500">Belum ada master barang.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if($bahanBaku->hasPages())
        <div>{{ $bahanBaku->links() }}</div>
    @endif

    <section class="overflow-hidden rounded-xl bg-white shadow-md">
        <div class="border-b px-5 py-4">
            <h3 class="text-lg font-bold text-gray-800">Riwayat Mutasi Gudang</h3>
            <p class="text-sm text-gray-500">Maksimal 100 pergerakan barang terbaru.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full text-left">
                <thead class="bg-gray-100 text-gray-700">
                    <tr>
                        <th class="px-5 py-3">Waktu</th>
                        <th class="px-5 py-3">Barang</th>
                        <th class="px-5 py-3">Jenis</th>
                        <th class="px-5 py-3">Jumlah</th>
                        <th class="px-5 py-3">Cabang</th>
                        <th class="px-5 py-3">Petugas</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($mutasiGudang as $mutasi)
                        <tr class="border-b">
                            <td class="whitespace-nowrap px-5 py-3">{{ \Illuminate\Support\Carbon::parse($mutasi->waktu)->format('d/m/Y H:i') }}</td>
                            <td class="px-5 py-3">{{ $mutasi->nama_bahan }}</td>
                            <td class="px-5 py-3">{{ $mutasi->jenis === 'distribusi' ? 'Distribusi ke cabang' : 'Stok masuk gudang' }}</td>
                            <td class="px-5 py-3 font-semibold {{ $mutasi->jenis === 'distribusi' ? 'text-red-600' : 'text-green-700' }}">
                                {{ $mutasi->jenis === 'distribusi' ? '-' : '+' }}{{ number_format((float) $mutasi->jumlah, 2, ',', '.') }} {{ $mutasi->satuan }}
                            </td>
                            <td class="px-5 py-3">{{ $mutasi->nama_cabang ?? '—' }}</td>
                            <td class="px-5 py-3">{{ $mutasi->nama_user }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-10 text-center text-gray-500">Belum ada mutasi gudang.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <div>
        <a href="{{ route('stok.index') }}" class="text-sm font-semibold text-green-800 hover:underline">Kembali ke stok cabang</a>
    </div>
</div>
@endsection
