<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BahanBakuManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_master_barang_is_managed_separately_and_selected_for_branch_stock(): void
    {
        [$user, $idCabang] = $this->createOwnerAndBranch();
        $this->actingAs($user);

        $this->post('/bahan-baku', [
            'nama_bahan' => '  Matcha Premium  ',
            'satuan' => 'gram',
            'stok_gudang_awal' => 20,
        ])->assertRedirect(route('bahan-baku.index'));

        $idBahan = DB::table('bahan_baku')->value('id_bahan');
        $this->assertDatabaseHas('bahan_baku', [
            'id_bahan' => $idBahan,
            'nama_bahan' => 'Matcha Premium',
            'satuan' => 'gram',
        ]);
        $this->assertDatabaseHas('stok_gudang', [
            'id_bahan' => $idBahan,
            'jumlah_stok' => 20,
        ]);
        $this->get('/bahan-baku')
            ->assertOk()
            ->assertSee('Matcha Premium');

        $this->put("/bahan-baku/{$idBahan}", [
            'nama_bahan' => 'Matcha Premium Baru',
            'satuan' => 'kg',
        ])->assertRedirect(route('bahan-baku.index'));

        $this->post("/bahan-baku/{$idBahan}/restock-gudang", ['jumlah' => 5])
            ->assertRedirect(route('bahan-baku.index'));

        $this->get("/stok/create?cabang={$idCabang}")
            ->assertOk()
            ->assertSee('Matcha Premium Baru')
            ->assertSee('Gudang: 25,00; Cabang: 0,00')
            ->assertSee('name="id_bahan"', false);

        $this->post('/stok', [
            'id_cabang' => $idCabang,
            'id_bahan' => $idBahan,
            'jumlah_stok' => 12.5,
            'stok_minimum' => 5,
        ])->assertRedirect(route('stok.index', ['cabang' => $idCabang]));

        $this->post('/stok', [
            'id_cabang' => $idCabang,
            'id_bahan' => $idBahan,
            'jumlah_stok' => 2.5,
        ])->assertRedirect(route('stok.index', ['cabang' => $idCabang]));

        $this->assertDatabaseCount('bahan_baku', 1);
        $this->assertDatabaseHas('stok_bahan', [
            'id_cabang' => $idCabang,
            'id_bahan' => $idBahan,
            'jumlah_stok' => 15,
            'stok_minimum' => 5,
        ]);
        $this->assertDatabaseHas('stok_gudang', [
            'id_bahan' => $idBahan,
            'jumlah_stok' => 10,
        ]);
        $this->assertDatabaseHas('mutasi_gudang', [
            'id_bahan' => $idBahan,
            'id_cabang' => $idCabang,
            'jenis' => 'distribusi',
            'jumlah' => 12.5,
        ]);
        $this->assertDatabaseHas('mutasi_gudang', [
            'id_bahan' => $idBahan,
            'id_cabang' => $idCabang,
            'jenis' => 'distribusi',
            'jumlah' => 2.5,
        ]);

        $this->delete("/bahan-baku/{$idBahan}")
            ->assertRedirect(route('bahan-baku.index'))
            ->assertSessionHas('error');
        $this->assertDatabaseHas('bahan_baku', ['id_bahan' => $idBahan]);
    }

    public function test_branch_cannot_take_more_stock_than_available_in_the_warehouse(): void
    {
        [$user, $idCabang] = $this->createOwnerAndBranch();
        $this->actingAs($user);
        $this->post('/bahan-baku', [
            'nama_bahan' => 'Susu UHT',
            'satuan' => 'liter',
            'stok_gudang_awal' => 8,
        ])->assertRedirect(route('bahan-baku.index'));
        $idBahan = DB::table('bahan_baku')->value('id_bahan');

        $this->from("/stok/create?cabang={$idCabang}")
            ->post('/stok', [
                'id_cabang' => $idCabang,
                'id_bahan' => $idBahan,
                'jumlah_stok' => 9,
                'stok_minimum' => 2,
            ])
            ->assertSessionHasErrors('jumlah_stok');

        $this->assertDatabaseHas('stok_gudang', [
            'id_bahan' => $idBahan,
            'jumlah_stok' => 8,
        ]);
        $this->assertDatabaseMissing('stok_bahan', [
            'id_cabang' => $idCabang,
            'id_bahan' => $idBahan,
        ]);
        $this->assertDatabaseMissing('mutasi_gudang', [
            'id_bahan' => $idBahan,
            'jenis' => 'distribusi',
        ]);
    }

    public function test_unused_master_barang_can_be_deleted(): void
    {
        [$user] = $this->createOwnerAndBranch();
        $this->actingAs($user);
        $idBahan = DB::table('bahan_baku')->insertGetId([
            'nama_bahan' => 'Bahan Tidak Terpakai',
            'satuan' => 'pcs',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->delete("/bahan-baku/{$idBahan}")
            ->assertRedirect(route('bahan-baku.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseMissing('bahan_baku', ['id_bahan' => $idBahan]);
    }

    private function createOwnerAndBranch(): array
    {
        $idCabang = DB::table('cabang')->insertGetId([
            'nama_cabang' => 'Cabang Master Test',
            'alamat' => 'Alamat',
            'is_aktif' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $user = User::create([
            'id_cabang' => null,
            'nama' => 'Pemilik Test',
            'username' => 'owner-master-test',
            'password' => 'password',
            'role' => 'pemilik',
            'is_aktif' => true,
        ]);

        return [$user, $idCabang];
    }
}
