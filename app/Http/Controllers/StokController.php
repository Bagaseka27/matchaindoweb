<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\Cabang;
use App\Models\StokBahan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StokController extends Controller
{
    public function index(Request $request)
    {
        $daftarCabang = Cabang::orderBy('nama_cabang')->get();

        // Cabang dipilih dari ?cabang=, fallback ke cabang aktif pertama
        $cabangAktif = $daftarCabang->firstWhere('id_cabang', (int) $request->query('cabang'))
            ?? $daftarCabang->firstWhere('is_aktif', true)
            ?? $daftarCabang->first();

        $keyword = trim((string) $request->query('q', ''));
        $inventaris = collect();
        $jumlahKritis = 0;

        if ($cabangAktif) {
            $inventaris = StokBahan::query()
                ->select('stok_bahan.*')
                ->join('bahan_baku', 'bahan_baku.id_bahan', '=', 'stok_bahan.id_bahan')
                ->where('stok_bahan.id_cabang', $cabangAktif->id_cabang)
                ->when($keyword !== '', fn ($q) => $q->where('bahan_baku.nama_bahan', 'like', "%{$keyword}%"))
                ->with('bahan')
                ->orderBy('bahan_baku.nama_bahan')
                ->get();

            // Aturan sama dengan status "kritis" di model (sisa <= minimum)
            $jumlahKritis = StokBahan::where('id_cabang', $cabangAktif->id_cabang)
                ->whereColumn('jumlah_stok', '<=', 'stok_minimum')
                ->count();
        }

        return view('stok.index', compact('daftarCabang', 'cabangAktif', 'inventaris', 'jumlahKritis', 'keyword'));
    }

    public function create(Request $request)
    {
        $daftarCabang = Cabang::orderBy('nama_cabang')->get();
        $cabangTerpilih = (int) $request->query('cabang')
            ?: $daftarCabang->firstWhere('is_aktif', true)?->id_cabang;
        $idCabangStok = $cabangTerpilih ?? 0;

        return view('stok.create', [
            'daftarCabang' => $daftarCabang,
            'cabangTerpilih' => $cabangTerpilih,
            'daftarBahan' => BahanBaku::query()
                ->leftJoin('stok_gudang', 'stok_gudang.id_bahan', '=', 'bahan_baku.id_bahan')
                ->leftJoin('stok_bahan', function ($join) use ($idCabangStok) {
                    $join->on('stok_bahan.id_bahan', '=', 'bahan_baku.id_bahan')
                        ->where('stok_bahan.id_cabang', '=', $idCabangStok);
                })
                ->select(
                    'bahan_baku.*',
                    DB::raw('COALESCE(stok_gudang.jumlah_stok, 0) as jumlah_stok_gudang'),
                    DB::raw('COALESCE(stok_bahan.jumlah_stok, 0) as jumlah_stok_cabang')
                )
                ->orderBy('bahan_baku.nama_bahan')
                ->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'id_cabang' => ['required', 'exists:cabang,id_cabang'],
            'id_bahan' => ['required', 'exists:bahan_baku,id_bahan'],
            'jumlah_stok' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999'],
            'stok_minimum' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999'],
        ], [], [
            'id_cabang' => 'cabang',
            'id_bahan' => 'bahan',
            'jumlah_stok' => 'sisa stok',
            'stok_minimum' => 'batas minimal',
        ]);

        return DB::transaction(function () use ($data) {
            $bahan = BahanBaku::where('id_bahan', $data['id_bahan'])
                ->lockForUpdate()
                ->firstOrFail();
            $stokCabang = StokBahan::where('id_cabang', $data['id_cabang'])
                ->where('id_bahan', $data['id_bahan'])
                ->lockForUpdate()
                ->first();

            $waktu = now();
            DB::table('stok_gudang')->insertOrIgnore([
                'id_bahan' => $bahan->id_bahan,
                'jumlah_stok' => 0,
                'diperbarui_pada' => $waktu,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
            $stokGudang = DB::table('stok_gudang')
                ->where('id_bahan', $bahan->id_bahan)
                ->lockForUpdate()
                ->first();
            if (! $stokGudang) {
                throw new \RuntimeException('Data stok gudang tidak ditemukan untuk bahan yang dipilih.');
            }
            $jumlahDiambil = (float) $data['jumlah_stok'];
            $jumlahGudang = (float) $stokGudang->jumlah_stok;

            if ($jumlahDiambil > $jumlahGudang) {
                throw ValidationException::withMessages([
                    'jumlah_stok' => 'Stok gudang tidak cukup. Tersedia '.
                        number_format($jumlahGudang, 2, ',', '.').' '.$bahan->satuan.'.',
                ]);
            }

            DB::table('stok_gudang')
                ->where('id_bahan', $bahan->id_bahan)
                ->decrement('jumlah_stok', $data['jumlah_stok'], [
                    'diperbarui_pada' => $waktu,
                    'updated_at' => $waktu,
                ]);

            if ($stokCabang) {
                DB::table('stok_bahan')
                    ->where('id_cabang', $data['id_cabang'])
                    ->where('id_bahan', $bahan->id_bahan)
                    ->increment('jumlah_stok', $data['jumlah_stok'], [
                        'diperbarui_pada' => $waktu,
                        'updated_at' => $waktu,
                    ]);
            } else {
                StokBahan::create([
                    'id_cabang' => $data['id_cabang'],
                    'id_bahan' => $bahan->id_bahan,
                    'jumlah_stok' => $data['jumlah_stok'],
                    'stok_minimum' => $data['stok_minimum'] ?? 0,
                    'diperbarui_pada' => $waktu,
                ]);
            }

            DB::table('mutasi_gudang')->insert([
                'id_bahan' => $bahan->id_bahan,
                'id_cabang' => $data['id_cabang'],
                'id_user' => Auth::id(),
                'jenis' => 'distribusi',
                'jumlah' => $data['jumlah_stok'],
                'waktu' => $waktu,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);
            $this->catatRiwayat((int) $data['id_cabang'], $bahan->id_bahan, 'masuk', (float) $data['jumlah_stok']);

            return redirect()
                ->route('stok.index', ['cabang' => $data['id_cabang']])
                ->with('success', "Distribusi {$bahan->nama_bahan} ke cabang berhasil dicatat.");
        });
    }

    public function edit(int $cabang, int $bahan)
    {
        $stok = StokBahan::with(['bahan', 'cabang'])
            ->where('id_cabang', $cabang)
            ->where('id_bahan', $bahan)
            ->firstOrFail();

        return view('stok.edit', [
            'stok' => $stok,
        ]);
    }

    public function update(Request $request, int $cabang, int $bahan)
    {
        $data = $request->validate([
            'jumlah_stok' => ['required', 'numeric', 'min:0', 'max:9999999999'],
            'stok_minimum' => ['required', 'numeric', 'min:0', 'max:9999999999'],
        ], [], [
            'jumlah_stok' => 'sisa stok',
            'stok_minimum' => 'batas minimal',
        ]);

        DB::transaction(function () use ($data, $cabang, $bahan) {
            // Kunci baris agar tidak bentrok dengan pengurangan stok dari POS
            $stok = StokBahan::where('id_cabang', $cabang)
                ->where('id_bahan', $bahan)
                ->lockForUpdate()
                ->firstOrFail();

            $selisih = round((float) $data['jumlah_stok'] - (float) $stok->jumlah_stok, 2);

            StokBahan::where('id_cabang', $cabang)
                ->where('id_bahan', $bahan)
                ->update([
                    'jumlah_stok' => $data['jumlah_stok'],
                    'stok_minimum' => $data['stok_minimum'],
                    'diperbarui_pada' => now(),
                ]);

            if (abs($selisih) > 0.0001) {
                $this->catatRiwayat($cabang, $bahan, 'koreksi', $selisih);
            }
        });

        return redirect()
            ->route('stok.index', ['cabang' => $cabang])
            ->with('success', 'Data bahan berhasil diperbarui.');
    }

    public function destroy(int $cabang, int $bahan)
    {
        // Hanya menghapus stok di cabang ini; data master bahan_baku & riwayat tetap aman
        $terhapus = StokBahan::where('id_cabang', $cabang)->where('id_bahan', $bahan)->delete();

        return redirect()
            ->route('stok.index', ['cabang' => $cabang])
            ->with($terhapus ? 'success' : 'error', $terhapus ? 'Bahan dihapus dari stok cabang.' : 'Data tidak ditemukan.');
    }

    private function catatRiwayat(int $idCabang, int $idBahan, string $jenis, float $jumlah): void
    {
        DB::table('riwayat_stok')->insert([
            'id_cabang' => $idCabang,
            'id_bahan' => $idBahan,
            'id_user' => Auth::id(),
            'id_transaksi' => null,
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'waktu' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}
