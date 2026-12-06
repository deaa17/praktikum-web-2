<?php

namespace Tests\Feature;

use App\Models\Buku;
use App\Models\Kategori;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class BukuFilterTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $pembaca;

    private Kategori $pemrograman;

    private Kategori $basisData;

    private Buku $bk001;

    private Buku $bk002;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Mahasiswa Praktikum',
            'email' => 'mahasiswa@example.test',
            'password' => Hash::make('LatihanWeb123!'),
        ]);
        $this->admin->role = 'admin';
        $this->admin->save();

        $this->pembaca = User::create([
            'name' => 'Pembaca Uji',
            'email' => 'pembaca@example.test',
            'password' => Hash::make('BacaWeb123!'),
        ]);
        $this->pembaca->role = 'pembaca';
        $this->pembaca->save();

        $this->pemrograman = Kategori::create(['nama' => 'Pemrograman']);
        $this->basisData = Kategori::create(['nama' => 'Basis Data']);

        $this->bk001 = Buku::create([
            'kode' => 'BK001',
            'judul' => 'Dasar PHP',
            'kategori_id' => $this->pemrograman->id,
        ]);

        $this->bk002 = Buku::create([
            'kode' => 'BK002',
            'judul' => 'Belajar Laravel',
            'kategori_id' => $this->pemrograman->id,
        ]);
    }

    public function test_admin_can_filter_by_title_and_sees_action_controls(): void
    {
        $response = $this->actingAs($this->admin)->get('/buku?cari=Laravel');

        $response->assertOk();
        $response->assertSee('Masuk sebagai Mahasiswa Praktikum (admin)');
        $response->assertSee('BK002');
        $response->assertSee('Belajar Laravel');
        $response->assertDontSee('BK001');
        $response->assertSee('Tambah Buku');
        $response->assertSee('Ubah');
        $response->assertSee('Hapus');
    }

    public function test_pembaca_can_filter_by_title_without_write_controls(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku?cari=Laravel');

        $response->assertOk();
        $response->assertSee('Masuk sebagai Pembaca Uji (pembaca)');
        $response->assertSee('BK002');
        $response->assertSee('Belajar Laravel');
        $response->assertDontSee('BK001');
        $response->assertDontSee('Tambah Buku');
        $response->assertDontSee('<th>Aksi</th>', false);
        $response->assertDontSee('>Ubah<', false);
        $response->assertDontSee('>Hapus<', false);
    }

    public function test_filter_by_kategori_id_and_empty_result(): void
    {
        $respMatch = $this->actingAs($this->pembaca)->get('/buku?kategori_id='.$this->pemrograman->id);
        $respMatch->assertOk();
        $respMatch->assertSee('BK001');
        $respMatch->assertSee('BK002');

        $respEmptyCat = $this->actingAs($this->pembaca)->get('/buku?kategori_id='.$this->basisData->id);
        $respEmptyCat->assertOk();
        $respEmptyCat->assertSee('Buku tidak ditemukan.');

        $respNoTitle = $this->actingAs($this->pembaca)->get('/buku?cari=TidakAda');
        $respNoTitle->assertOk();
        $respNoTitle->assertSee('Buku tidak ditemukan.');
    }

    public function test_empty_filter_parameters_show_all_books(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku?cari=&kategori_id=');

        $response->assertOk();
        $response->assertSee('BK001');
        $response->assertSee('BK002');
    }

    public function test_invalid_filter_parameters_redirect_to_buku_with_errors(): void
    {
        $respBadCategory = $this->actingAs($this->pembaca)->get('/buku?kategori_id=999');
        $respBadCategory->assertRedirect(route('buku.index'));
        $respBadCategory->assertSessionHasErrors('kategori_id');

        $longQuery = str_repeat('a', 105);
        $respTooLong = $this->actingAs($this->pembaca)->get('/buku?cari='.$longQuery);
        $respTooLong->assertRedirect(route('buku.index'));
        $respTooLong->assertSessionHasErrors('cari');

        $followed = $this->actingAs($this->pembaca)->followingRedirects()->get('/buku?kategori_id=999');
        $followed->assertOk();
        $followed->assertSee('kategori id');
    }

    public function test_blade_escapes_html_characters_in_search_query(): void
    {
        $response = $this->actingAs($this->pembaca)->get('/buku?cari='.urlencode('<b>Uji</b>'));

        $response->assertOk();
        $response->assertSee('&lt;b&gt;Uji&lt;/b&gt;', false);
        $response->assertSee('Buku tidak ditemukan.');
    }

    public function test_pembaca_is_forbidden_from_write_routes_and_database_remains_unchanged(): void
    {
        $this->actingAs($this->pembaca)->get('/buku/create')->assertForbidden();
        $this->actingAs($this->pembaca)->post('/buku', [
            'kode' => 'BK003',
            'judul' => 'Ilegal',
            'kategori_id' => $this->pemrograman->id,
        ])->assertForbidden();
        $this->actingAs($this->pembaca)->get('/buku/'.$this->bk001->id.'/edit')->assertForbidden();
        $this->actingAs($this->pembaca)->put('/buku/'.$this->bk001->id, [
            'kode' => 'BK001',
            'judul' => 'Diubah',
            'kategori_id' => $this->pemrograman->id,
        ])->assertForbidden();
        $this->actingAs($this->pembaca)->delete('/buku/'.$this->bk001->id)->assertForbidden();

        $this->assertDatabaseCount('bukus', 2);
        $this->assertDatabaseMissing('bukus', ['kode' => 'BK003']);
    }

    public function test_admin_crud_and_validation_remain_functional(): void
    {
        // Duplicate code rejected
        $this->actingAs($this->admin)->post('/buku', [
            'kode' => 'BK001',
            'judul' => 'Duplikat',
            'kategori_id' => $this->pemrograman->id,
        ])->assertSessionHasErrors('kode');

        // Valid create, update, delete
        $this->actingAs($this->admin)->post('/buku', [
            'kode' => 'BK003',
            'judul' => 'Basis Data Lanjut',
            'kategori_id' => $this->basisData->id,
        ])->assertRedirect(route('buku.index'));

        $created = Buku::where('kode', 'BK003')->firstOrFail();
        $this->assertEquals($this->basisData->id, $created->kategori_id);

        $this->actingAs($this->admin)->put('/buku/'.$created->id, [
            'kode' => 'BK003',
            'judul' => 'Basis Data SQL',
            'kategori_id' => $this->basisData->id,
        ])->assertRedirect(route('buku.index'));
        $this->assertDatabaseHas('bukus', ['id' => $created->id, 'judul' => 'Basis Data SQL']);

        $this->actingAs($this->admin)->delete('/buku/'.$created->id)
            ->assertRedirect(route('buku.index'));
        $this->assertDatabaseMissing('bukus', ['id' => $created->id]);
    }
}
