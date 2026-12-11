<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{DB, Schema};
use Tests\TestCase;

class PublicOfficialsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'official_public_test', 'database.connections.official_public_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        $this->withoutVite();
        Schema::create('belt_levels', function (Blueprint $t) { $t->id(); $t->string('name'); $t->boolean('is_active')->default(true); $t->integer('order')->default(0); });
        Schema::create('users', function (Blueprint $t) { $t->id(); $t->string('name'); $t->string('photo')->nullable(); });
        Schema::create('provinces', function (Blueprint $t) { $t->id(); $t->string('name'); });
        Schema::create('cities', function (Blueprint $t) { $t->id(); $t->string('name'); });
        Schema::create('officials', function (Blueprint $t) {
            $t->id(); $t->integer('user_id')->nullable(); $t->integer('province_id')->nullable(); $t->integer('city_id')->nullable();
            $t->string('name'); $t->string('position'); $t->string('level'); $t->string('photo_path')->nullable();
            $t->date('sk_expiry_date')->nullable(); $t->string('phone_number')->nullable(); $t->string('sk_document_path')->nullable();
        });
        DB::table('provinces')->insert(['id' => 1, 'name' => 'SUMATERA UTARA']);
    }

    public function test_public_directory_displays_current_officials_grouped_by_level_and_hides_private_data(): void
    {
        DB::table('users')->insert(['id' => 1, 'name' => 'Nama Profil Pengurus', 'photo' => 'member-photos/pengurus.jpg']);
        foreach (['pusat', 'provinsi', 'pengcab'] as $level) {
            DB::table('officials')->insert(['name' => 'Pengurus '.$level, 'position' => 'Ketua', 'level' => $level,
                'province_id' => $level === 'pusat' ? null : 1, 'sk_expiry_date' => today()->addYear()->toDateString(),
                'user_id' => $level === 'pusat' ? 1 : null, 'phone_number' => '081234567891', 'sk_document_path' => 'private-sk.pdf']);
        }
        DB::table('officials')->insert(['name' => 'SK Kedaluwarsa', 'position' => 'Ketua', 'level' => 'pusat', 'sk_expiry_date' => today()->subDay()->toDateString()]);
        $this->get('/pengurus')->assertOk()->assertSee('Struktur Organisasi')->assertSee('Pengurus Pusat KKI')
            ->assertSee('Nama Profil Pengurus')->assertSee('member-photos/pengurus.jpg')->assertSee('Pengurus Provinsi')
            ->assertDontSee('SK Kedaluwarsa')->assertDontSee('081234567891')->assertDontSee('private-sk.pdf')
            ->assertViewHas('officials', fn ($records) => $records->total() === 3);
        $this->get('/pengurus?level=provinsi&province_id=1&search=Ketua')->assertOk()
            ->assertViewHas('officials', fn ($records) => $records->total() === 1);
    }

    public function test_empty_directory_and_invalid_filters_are_handled(): void
    {
        $this->get('/pengurus')->assertOk()->assertSee('Pengurus belum ditemukan.');
        $this->get('/pengurus?level=invalid')->assertSessionHasErrors('level');
    }
}
