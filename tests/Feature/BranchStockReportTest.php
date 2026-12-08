<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class BranchStockReportTest extends TestCase
{
    use RefreshDatabase;

    public function test_barista_can_report_actual_branch_stock_and_history_is_recorded(): void
    {
        [$user, $idCabang, $idBahan] = $this->createStockFixture();
        Sanctum::actingAs($user);

        $this->putJson("/api/stok/{$idBahan}", ['jumlah_stok' => 2.5])
            ->assertOk()
            ->assertJsonPath('data.jumlah_stok', 2.5);

        $this->assertDatabaseHas('stok_bahan', [
            'id_cabang' => $idCabang,
            'id_bahan' => $idBahan,
            'jumlah_stok' => 2.5,
            'stok_minimum' => 5,
        ]);
        $this->assertDatabaseHas('riwayat_stok', [
            'id_cabang' => $idCabang,
            'id_bahan' => $idBahan,
            'id_user' => $user->id_user,
            'jenis' => 'koreksi',
            'jumlah' => -1.5,
        ]);
    }

    public function test_barista_report_cannot_change_stock_in_another_branch(): void
    {
        [$user, $idCabang, $idBahan] = $this->createStockFixture();
        $idCabangLain = DB::table('cabang')->insertGetId([
            'nama_cabang' => 'Cabang Lain',
            'alamat' => 'Alamat',
            'is_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('stok_bahan')->insert([
            'id_cabang' => $idCabangLain,
            'id_bahan' => $idBahan,
            'jumlah_stok' => 20,
            'stok_minimum' => 5,
            'diperbarui_pada' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        Sanctum::actingAs($user);

        $this->putJson("/api/stok/{$idBahan}?cabang={$idCabangLain}", ['jumlah_stok' => 1])
            ->assertOk();

        $this->assertDatabaseHas('stok_bahan', [
            'id_cabang' => $idCabang,
            'id_bahan' => $idBahan,
            'jumlah_stok' => 1,
        ]);
        $this->assertDatabaseHas('stok_bahan', [
            'id_cabang' => $idCabangLain,
            'id_bahan' => $idBahan,
            'jumlah_stok' => 20,
        ]);
    }

    public function test_web_layout_shows_banner_for_branch_stock_at_or_below_minimum(): void
    {
        [$user, , $idBahan] = $this->createStockFixture();
        $this->actingAs($user);

        $this->get('/stok')
            ->assertOk()
            ->assertSee('Stok bahan cabang perlu diperiksa')
            ->assertSee('Matcha Bubuk');

        DB::table('stok_bahan')->where('id_bahan', $idBahan)->update(['jumlah_stok' => 6]);

        $this->get('/stok')
            ->assertOk()
            ->assertDontSee('Stok bahan cabang perlu diperiksa');
    }

    private function createStockFixture(): array
    {
        $idCabang = DB::table('cabang')->insertGetId([
            'nama_cabang' => 'Cabang Test',
            'alamat' => 'Alamat',
            'is_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = User::create([
            'id_cabang' => $idCabang,
            'nama' => 'Barista Test',
            'username' => 'barista-stock-test',
            'password' => 'password',
            'role' => 'barista',
            'is_aktif' => true,
        ]);
        $idBahan = DB::table('bahan_baku')->insertGetId([
            'nama_bahan' => 'Matcha Bubuk',
            'satuan' => 'gram',
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        DB::table('stok_bahan')->insert([
            'id_cabang' => $idCabang,
            'id_bahan' => $idBahan,
            'jumlah_stok' => 4,
            'stok_minimum' => 5,
            'diperbarui_pada' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$user, $idCabang, $idBahan];
    }
}
