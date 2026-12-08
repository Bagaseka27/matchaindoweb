@extends('layouts.app')

@section('title', 'Tambah Stok Cabang')

@section('content')
@php
    $input = 'w-full rounded-lg border bg-white px-3 py-2.5 text-sm text-slate-800 placeholder-slate-400 focus:outline-none focus:ring-2';
    $ok    = 'border-slate-200 focus:border-teal-500 focus:ring-teal-500/20';
    $bad   = 'border-red-400 focus:border-red-500 focus:ring-red-500/20';
@endphp

<div class="mx-auto max-w-2xl rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
    <form method="POST" action="{{ route('stok.store') }}" class="space-y-5">
        @csrf

        <div>
            <label for="id_cabang" class="mb-1.5 block text-sm font-semibold text-slate-700">Cabang</label>
            <select id="id_cabang" name="id_cabang" class="{{ $input }} {{ $errors->has('id_cabang') ? $bad : $ok }}">
                @foreach ($daftarCabang as $cabang)
                    <option value="{{ $cabang->id_cabang }}" @selected((int) old('id_cabang', $cabangTerpilih) === $cabang->id_cabang)>
                        {{ $cabang->nama_cabang }} ({{ $cabang->is_aktif ? 'Aktif' : 'Nonaktif' }})
                    </option>
                @endforeach
            </select>
            @error('id_cabang') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
        </div>

        <div>
            <label for="id_bahan" class="mb-1.5 block text-sm font-semibold text-slate-700">Pilih Barang</label>
            <select id="id_bahan" name="id_bahan" required @disabled($daftarBahan->isEmpty())
                    class="{{ $input }} {{ $errors->has('id_bahan') ? $bad : $ok }}">
                <option value="">Pilih bahan...</option>
                @foreach ($daftarBahan as $bahan)
                    <option value="{{ $bahan->id_bahan }}" @selected((int) old('id_bahan') === $bahan->id_bahan)>
                        {{ $bahan->nama_bahan }} ({{ $bahan->satuan }}) — Gudang: {{ number_format((float) $bahan->jumlah_stok_gudang, 2, ',', '.') }}; Cabang: {{ number_format((float) $bahan->jumlah_stok_cabang, 2, ',', '.') }}
                    </option>
                @endforeach
            </select>
            @error('id_bahan') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
            @if ($daftarBahan->isEmpty())
                <p class="mt-1 text-xs text-amber-700">
                    Belum ada master barang.
                    <a href="{{ route('bahan-baku.index') }}" class="font-semibold underline">Tambah master barang terlebih dahulu.</a>
                </p>
            @endif
        </div>

        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label for="jumlah_stok" class="mb-1.5 block text-sm font-semibold text-slate-700">Jumlah Diambil dari Gudang</label>
                <input id="jumlah_stok" type="number" name="jumlah_stok" value="{{ old('jumlah_stok') }}" min="0.01" step="0.01" required
                       class="{{ $input }} {{ $errors->has('jumlah_stok') ? $bad : $ok }}">
                @error('jumlah_stok') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                <p class="mt-1 text-xs text-slate-400">Jumlah ini otomatis mengurangi stok gudang dan menambah stok cabang.</p>
            </div>
            <div>
                <label for="stok_minimum" class="mb-1.5 block text-sm font-semibold text-slate-700">Batas Minimum (Stok Baru)</label>
                <input id="stok_minimum" type="number" name="stok_minimum" value="{{ old('stok_minimum', 0) }}" min="0" step="0.01"
                       class="{{ $input }} {{ $errors->has('stok_minimum') ? $bad : $ok }}">
                @error('stok_minimum') <p class="mt-1 text-xs text-red-500">{{ $message }}</p> @enderror
                <p class="mt-1 text-xs text-slate-400">Batas yang sudah ada di cabang tidak berubah saat distribusi ulang.</p>
            </div>
        </div>

        <div class="flex items-center justify-end gap-3 border-t border-slate-100 pt-5">
            <a href="{{ route('stok.index', ['cabang' => old('id_cabang', $cabangTerpilih)]) }}"
               class="rounded-lg border border-slate-200 px-4 py-2.5 text-sm font-semibold text-slate-600 transition hover:bg-slate-50">Batal</a>
            <button type="submit" @disabled($daftarBahan->isEmpty())
                    class="rounded-lg bg-teal-600 px-5 py-2.5 text-sm font-semibold text-white shadow-sm transition hover:bg-teal-700">
                Distribusikan ke Cabang
            </button>
        </div>
    </form>
</div>
@endsection