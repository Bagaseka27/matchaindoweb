<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class BahanBakuController extends Controller
{
    private const SATUAN = ['pcs', 'gram', 'kg', 'ml', 'liter'];

    public function index(Request $request)
    {
        $bahanBaku = BahanBaku::query()
            ->leftJoin('stok_gudang', 'stok_gudang.id_bahan', '=', 'bahan_baku.id_bahan')
            ->select('bahan_baku.*', 'stok_gudang.jumlah_stok as jumlah_stok_gudang')
            ->when($request->filled('search'), fn ($query) => $query->where(
                'bahan_baku.nama_bahan',
                'like',
                '%'.trim((string) $request->input('search')).'%'
            ))
            ->orderBy('bahan_baku.nama_bahan')
            ->paginate(15)
            ->withQueryString();
        $mutasiGudang = DB::table('mutasi_gudang')
            ->join('bahan_baku', 'bahan_baku.id_bahan', '=', 'mutasi_gudang.id_bahan')
            ->leftJoin('cabang', 'cabang.id_cabang', '=', 'mutasi_gudang.id_cabang')
            ->join('pengguna', 'pengguna.id_user', '=', 'mutasi_gudang.id_user')
            ->select(
                'mutasi_gudang.*',
                'bahan_baku.nama_bahan',
                'bahan_baku.satuan',
                'cabang.nama_cabang',
                'pengguna.nama as nama_user'
            )
            ->orderByDesc('mutasi_gudang.waktu')
            ->limit(100)
            ->get();

        return view('bahan_baku.index', [
            'bahanBaku' => $bahanBaku,
            'daftarSatuan' => self::SATUAN,
            'mutasiGudang' => $mutasiGudang,
        ]);
    }

    public function store(Request $request)
    {
        $request->merge(['nama_bahan' => trim((string) $request->input('nama_bahan'))]);
        $data = $request->validate([
            'nama_bahan' => ['required', 'string', 'max:100', Rule::unique('bahan_baku', 'nama_bahan')],
            'satuan' => ['required', Rule::in(self::SATUAN)],
            'stok_gudang_awal' => ['nullable', 'numeric', 'decimal:0,2', 'min:0', 'max:9999999999'],
        ], [], [
            'nama_bahan' => 'nama bahan',
            'satuan' => 'satuan',
            'stok_gudang_awal' => 'stok awal gudang',
        ]);

        DB::transaction(function () use ($data) {
            $bahan = BahanBaku::create([
                'nama_bahan' => $data['nama_bahan'],
                'satuan' => $data['satuan'],
            ]);
            $waktu = now();
            $jumlahAwal = (float) ($data['stok_gudang_awal'] ?? 0);

            DB::table('stok_gudang')->insert([
                'id_bahan' => $bahan->id_bahan,
                'jumlah_stok' => $jumlahAwal,
                'diperbarui_pada' => $waktu,
                'created_at' => $waktu,
                'updated_at' => $waktu,
            ]);

            if ($jumlahAwal > 0) {
                $this->catatMutasiGudang($bahan->id_bahan, null, 'masuk', $jumlahAwal, $waktu);
            }
        });

        return redirect()->route('bahan-baku.index')->with('success', 'Master bahan berhasil ditambahkan.');
    }

    public function restockGudang(Request $request, int $bahan)
    {
        $data = $request->validate([
            'jumlah' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999'],
        ]);

        DB::transaction(function () use ($data, $bahan) {
            BahanBaku::where('id_bahan', $bahan)->lockForUpdate()->firstOrFail();
            $waktu = now();
            $stokAda = DB::table('stok_gudang')->where('id_bahan', $bahan)->exists();

            if (! $stokAda) {
                DB::table('stok_gudang')->insert([
                    'id_bahan' => $bahan,
                    'jumlah_stok' => 0,
                    'diperbarui_pada' => $waktu,
                    'created_at' => $waktu,
                    'updated_at' => $waktu,
                ]);
            }

            DB::table('stok_gudang')
                ->where('id_bahan', $bahan)
                ->lockForUpdate()
                ->increment('jumlah_stok', $data['jumlah'], [
                    'diperbarui_pada' => $waktu,
                    'updated_at' => $waktu,
                ]);

            $this->catatMutasiGudang($bahan, null, 'masuk', (float) $data['jumlah'], $waktu);
        });

        return redirect()->route('bahan-baku.index')->with('success', 'Stok gudang berhasil ditambahkan.');
    }

    public function update(Request $request, int $bahan)
    {
        $bahanBaku = BahanBaku::findOrFail($bahan);
        $request->merge(['nama_bahan' => trim((string) $request->input('nama_bahan'))]);
        $data = $request->validate([
            'nama_bahan' => [
                'required',
                'string',
                'max:100',
                Rule::unique('bahan_baku', 'nama_bahan')->ignore($bahanBaku->id_bahan, 'id_bahan'),
            ],
            'satuan' => ['required', Rule::in(self::SATUAN)],
        ], [], [
            'nama_bahan' => 'nama bahan',
            'satuan' => 'satuan',
        ]);

        $bahanBaku->update($data);

        return redirect()->route('bahan-baku.index')->with('success', 'Master bahan berhasil diperbarui.');
    }

    public function destroy(int $bahan)
    {
        $dihapus = DB::transaction(function () use ($bahan) {
            $bahanBaku = BahanBaku::where('id_bahan', $bahan)
                ->lockForUpdate()
                ->firstOrFail();
            $jumlahGudang = (float) DB::table('stok_gudang')->where('id_bahan', $bahan)->value('jumlah_stok');
            $masihDigunakan = $bahanBaku->stok()->exists()
                || DB::table('riwayat_stok')->where('id_bahan', $bahan)->exists()
                || DB::table('mutasi_gudang')->where('id_bahan', $bahan)->exists()
                || $jumlahGudang > 0;

            if ($masihDigunakan) {
                return false;
            }

            $bahanBaku->delete();

            return true;
        });

        if (! $dihapus) {
            return redirect()->route('bahan-baku.index')
                ->with('error', 'Master bahan tidak dapat dihapus karena sudah digunakan pada stok atau riwayat cabang.');
        }

        return redirect()->route('bahan-baku.index')->with('success', 'Master bahan berhasil dihapus.');
    }

    private function catatMutasiGudang(int $idBahan, ?int $idCabang, string $jenis, float $jumlah, $waktu): void
    {
        DB::table('mutasi_gudang')->insert([
            'id_bahan' => $idBahan,
            'id_cabang' => $idCabang,
            'id_user' => Auth::id(),
            'jenis' => $jenis,
            'jumlah' => $jumlah,
            'waktu' => $waktu,
            'created_at' => $waktu,
            'updated_at' => $waktu,
        ]);
    }
}
