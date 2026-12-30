<?php

namespace Tests\Feature;

use App\Models\{City, Dojo, Province, User};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\{Schema, Storage};
use Tests\TestCase;

class DojoSelfManagementTest extends TestCase
{
    private Province $provinceA;

    private Province $provinceB;

    private City $cityA;

    private City $cityB;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'dojo_self_manage_test',
            'database.connections.dojo_self_manage_test' => [
                'driver' => 'sqlite',
                'database' => ':memory:',
                'prefix' => '',
            ],
        ]);
        Storage::fake('public');
        Storage::fake('local');

        Schema::create('provinces', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
            $table->string('member_prefix', 10)->nullable();
            $table->timestamps();
        });
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('province_id');
            $table->string('registration_code', 10)->nullable();
            $table->timestamps();
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('member');
            $table->json('roles')->nullable();
            $table->json('positions')->nullable();
            $table->string('photo')->nullable();
            $table->string('registration_type')->default('karateka');
            $table->string('verification_status')->default('approved');
            $table->boolean('is_active')->default(true);
            $table->integer('province_id')->nullable();
            $table->integer('city_id')->nullable();
            $table->integer('dojo_id')->nullable();
            $table->integer('belt_level_id')->nullable();
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('dojos', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('province_id')->nullable();
            $table->integer('city_id')->nullable();
            $table->text('address')->nullable();
            $table->string('sensei_name')->nullable();
            $table->unsignedBigInteger('sensei_user_id')->nullable();
            $table->string('sensei_photo_path')->nullable();
            $table->string('phone_number')->nullable();
            $table->string('sk_number')->nullable();
            $table->date('sk_expiry_date')->nullable();
            $table->string('sk_document_path')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        $this->provinceA = Province::create(['name' => 'JAWA BARAT', 'code' => '32', 'member_prefix' => 'JBR']);
        $this->provinceB = Province::create(['name' => 'DKI JAKARTA', 'code' => '31', 'member_prefix' => 'JKT']);
        $this->cityA = City::create(['name' => 'KOTA BANDUNG', 'province_id' => $this->provinceA->id, 'registration_code' => 'BDG']);
        $this->cityB = City::create(['name' => 'JAKARTA SELATAN', 'province_id' => $this->provinceB->id, 'registration_code' => 'JKS']);
    }

    private function createUser(array $overrides = []): User
    {
        static $index = 0;
        $index++;

        return User::create(array_replace([
            'name' => 'User '.$index,
            'email' => "user{$index}@example.test",
            'password' => 'Password123!',
            'role' => 'member',
            'roles' => [],
            'positions' => ['member'],
            'email_verified_at' => now(),
            'is_active' => true,
        ], $overrides));
    }

    public function test_admin_dojo_can_view_and_edit_own_dojo_but_cannot_alter_protected_fields_or_other_dojos(): void
    {
        $ownDojo = Dojo::create([
            'name' => 'Dojo Garuda',
            'province_id' => $this->provinceA->id,
            'city_id' => $this->cityA->id,
            'address' => 'Jl. Lama No. 1',
            'phone_number' => '0811000011',
            'sensei_name' => 'Sensei Lama',
            'sk_number' => 'SK/001/JBR/2026',
            'sk_expiry_date' => '2027-12-31',
        ]);
        $otherDojo = Dojo::create([
            'name' => 'Dojo Lain',
            'province_id' => $this->provinceA->id,
            'city_id' => $this->cityA->id,
            'address' => 'Jl. Sebelah No. 2',
            'sk_expiry_date' => '2027-12-31',
        ]);
        $adminDojo = $this->createUser([
            'name' => 'Admin Dojo Garuda',
            'role' => 'admin_dojo',
            'positions' => ['admin_dojo'],
            'province_id' => $this->provinceA->id,
            'city_id' => $this->cityA->id,
            'dojo_id' => $ownDojo->id,
        ]);
        $arbitraryUser = $this->createUser(['name' => 'Pengguna Lain']);

        $this->actingAs($adminDojo)->get(route('admin.dojos.index'))
            ->assertOk()
            ->assertSee('Dojo Garuda')
            ->assertDontSee('Dojo Lain')
            ->assertDontSee('Tambah Dojo')
            ->assertDontSee('Hapus dojo');

        $this->get(route('admin.dojos.edit', $ownDojo))
            ->assertOk()
            ->assertSee('Dojo Garuda')
            ->assertSee('SK/001/JBR/2026')
            ->assertDontSee('name="sensei_user_id"', false);

        $photo = UploadedFile::fake()->image('pelatih-baru.jpg', 300, 400);
        $this->put(route('admin.dojos.update', $ownDojo), [
            'name' => 'Dojo Garuda Utama',
            'phone_number' => '081299998888',
            'address' => 'GOR Baru Jl. Merdeka No. 9',
            'sensei_name' => 'Sensei Baru',
            'sensei_photo' => $photo,
            // Attempted tampering with protected fields:
            'province_id' => $this->provinceB->id,
            'city_id' => $this->cityB->id,
            'sk_number' => 'SK/PALSU/999',
            'sk_expiry_date' => '2099-01-01',
            'sensei_user_id' => $arbitraryUser->id,
            'sk_document' => UploadedFile::fake()->create('palsu.pdf', 50, 'application/pdf'),
        ])->assertRedirect(route('admin.dojos.index'));

        $ownDojo->refresh();
        $this->assertSame('Dojo Garuda Utama', $ownDojo->name);
        $this->assertSame('081299998888', $ownDojo->phone_number);
        $this->assertSame('GOR Baru Jl. Merdeka No. 9', $ownDojo->address);
        $this->assertSame('Sensei Baru', $ownDojo->sensei_name);
        $this->assertNotNull($ownDojo->sensei_photo_path);
        Storage::disk('public')->assertExists($ownDojo->sensei_photo_path);

        // Protected fields must remain untouched
        $this->assertSame($this->provinceA->id, (int) $ownDojo->province_id);
        $this->assertSame($this->cityA->id, (int) $ownDojo->city_id);
        $this->assertSame('SK/001/JBR/2026', $ownDojo->sk_number);
        $this->assertSame('2027-12-31', $ownDojo->sk_expiry_date);
        $this->assertNull($ownDojo->sensei_user_id);
        $this->assertNull($ownDojo->sk_document_path);

        // Cannot edit other dojos, create new dojos, or delete own dojo
        $this->get(route('admin.dojos.edit', $otherDojo))->assertForbidden();
        $this->put(route('admin.dojos.update', $otherDojo), ['name' => 'Hack', 'address' => 'Hack'])->assertForbidden();
        $this->get(route('admin.dojos.create'))->assertForbidden();
        $this->post(route('admin.dojos.store'), ['name' => 'Baru', 'address' => 'Alamat', 'sk_expiry_date' => '2028-01-01'])->assertForbidden();
        $this->delete(route('admin.dojos.destroy', $ownDojo))->assertForbidden();
    }

    public function test_dojo_coach_can_edit_all_coached_dojos_and_view_their_sk_documents(): void
    {
        $coach = $this->createUser([
            'name' => 'Sensei Budi',
            'role' => 'member',
            'positions' => ['member'],
            'photo' => 'member-photos/budi.jpg',
        ]);
        $skPath = 'sk-documents/dojos/sk-rajawali.pdf';
        Storage::disk('local')->put($skPath, '%PDF-1.4 test');

        $coachedOne = Dojo::create([
            'name' => 'Dojo Rajawali',
            'province_id' => $this->provinceA->id,
            'city_id' => $this->cityA->id,
            'address' => 'Jl. Rajawali 1',
            'sensei_user_id' => $coach->id,
            'sensei_name' => $coach->name,
            'sk_number' => 'SK/RJW/2026',
            'sk_expiry_date' => '2028-06-30',
            'sk_document_path' => $skPath,
        ]);
        $coachedTwo = Dojo::create([
            'name' => 'Dojo Elang',
            'province_id' => $this->provinceB->id,
            'city_id' => $this->cityB->id,
            'address' => 'Jl. Elang 2',
            'sensei_user_id' => $coach->id,
            'sensei_name' => $coach->name,
            'sk_expiry_date' => '2028-06-30',
        ]);
        $unrelatedDojo = Dojo::create([
            'name' => 'Dojo Asing',
            'province_id' => $this->provinceA->id,
            'city_id' => $this->cityA->id,
            'address' => 'Jl. Asing 3',
            'sk_expiry_date' => '2028-06-30',
            'sk_document_path' => $skPath,
        ]);
        $coach->clearCoachedDojosCache();

        $this->actingAs($coach)->get(route('admin.dojos.index'))
            ->assertOk()
            ->assertSee('Dojo Rajawali')
            ->assertSee('Dojo Elang')
            ->assertDontSee('Dojo Asing');

        $this->get(route('admin.dojos.edit', $coachedOne))
            ->assertOk()
            ->assertSee('Kepala Pelatih / Sensei Terhubung')
            ->assertSee('Perbarui nama &amp; foto di Profil Saya', false)
            ->assertSee('Lihat dokumen SK Dojo tersimpan');

        $this->get(route('admin.sk-documents.show', ['entity' => 'dojo', 'id' => $coachedOne->id]))->assertOk();
        $this->get(route('admin.sk-documents.show', ['entity' => 'dojo', 'id' => $unrelatedDojo->id]))->assertForbidden();

        $this->put(route('admin.dojos.update', $coachedTwo), [
            'name' => 'Dojo Elang Jaya',
            'phone_number' => '081377776666',
            'address' => 'Jl. Elang Jaya No. 88',
            'sensei_name' => 'Tidak Boleh Ubah Linked Sensei',
        ])->assertRedirect(route('admin.dojos.index'));

        $coachedTwo->refresh();
        $this->assertSame('Dojo Elang Jaya', $coachedTwo->name);
        $this->assertSame('081377776666', $coachedTwo->phone_number);
        $this->assertSame('Jl. Elang Jaya No. 88', $coachedTwo->address);
        $this->assertSame($coach->id, (int) $coachedTwo->sensei_user_id);
        $this->assertSame('Sensei Budi', $coachedTwo->sensei_name);

        $this->get(route('admin.dojos.edit', $unrelatedDojo))->assertForbidden();
        $this->put(route('admin.dojos.update', $unrelatedDojo), ['name' => 'Hack', 'address' => 'Hack'])->assertForbidden();
    }

    public function test_regular_member_cannot_access_dojo_management_routes(): void
    {
        $dojo = Dojo::create([
            'name' => 'Dojo Umum',
            'province_id' => $this->provinceA->id,
            'city_id' => $this->cityA->id,
            'address' => 'Jl. Umum',
            'sk_expiry_date' => '2028-01-01',
        ]);
        $member = $this->createUser([
            'role' => 'member',
            'positions' => ['member'],
            'dojo_id' => $dojo->id,
        ]);

        $this->actingAs($member)->get(route('admin.dojos.index'))->assertForbidden();
        $this->get(route('admin.dojos.edit', $dojo))->assertForbidden();
        $this->put(route('admin.dojos.update', $dojo), ['name' => 'Hack', 'address' => 'Hack'])->assertForbidden();
    }

    public function test_structural_admin_retains_full_dojo_create_edit_and_delete_access(): void
    {
        $pb = $this->createUser([
            'name' => 'Admin PB',
            'role' => 'pb',
            'positions' => ['pb'],
        ]);
        $dojo = Dojo::create([
            'name' => 'Dojo Pusat',
            'province_id' => $this->provinceA->id,
            'city_id' => $this->cityA->id,
            'address' => 'Jl. Pusat',
            'sk_number' => 'SK/01/2026',
            'sk_expiry_date' => '2027-01-01',
        ]);

        $this->actingAs($pb)->get(route('admin.dojos.create'))->assertOk();
        $this->get(route('admin.dojos.edit', $dojo))->assertOk()->assertSee('name="sk_expiry_date"', false)->assertSee('name="sensei_user_id"', false);
        $this->put(route('admin.dojos.update', $dojo), [
            'name' => 'Dojo Pusat Baru',
            'address' => 'Jl. Pusat Baru',
            'province_id' => $this->provinceB->id,
            'city_id' => $this->cityB->id,
            'sk_number' => 'SK/02/2027',
            'sk_expiry_date' => '2029-12-31',
        ])->assertRedirect(route('admin.dojos.index'));

        $dojo->refresh();
        $this->assertSame('Dojo Pusat Baru', $dojo->name);
        $this->assertSame($this->provinceB->id, (int) $dojo->province_id);
        $this->assertSame('SK/02/2027', $dojo->sk_number);
        $this->assertSame('2029-12-31', $dojo->sk_expiry_date);

        $this->delete(route('admin.dojos.destroy', $dojo))->assertRedirect(route('admin.dojos.index'));
        $this->assertDatabaseMissing('dojos', ['id' => $dojo->id]);
    }
}
