<?php

namespace Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class PublicMemberStatisticsTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'statistics_test', 'database.connections.statistics_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '',
        ]]);
        $this->withoutVite();
        foreach (['provinces', 'belt_levels'] as $name) {
            Schema::create($name, function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->integer('order')->default(0);
                $table->boolean('is_active')->default(true);
            });
        }
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('role');
            $table->json('positions')->nullable();
            $table->json('roles')->nullable();
            $table->string('verification_status')->nullable();
            $table->boolean('is_active');
            $table->integer('province_id')->nullable();
            $table->integer('belt_level_id')->nullable();
        });
        Schema::create('dojos', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->boolean('is_active');
            $table->date('sk_expiry_date')->nullable();
        });
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->date('execution_date');
            $table->string('status');
        });
    }

    public function test_public_statistics_count_approved_members_regardless_of_active_status(): void
    {
        foreach ([
            ['member', 'approved', true], ['member', 'approved', true],
            ['member', 'pending', true], ['member', 'rejected', true],
            ['member', null, true], ['member', 'approved', false],
            ['super_admin', 'approved', true], ['pengprov', 'approved', true],
        ] as [$role, $status, $active]) {
            DB::table('users')->insert(['role' => $role, 'verification_status' => $status, 'is_active' => $active]);
        }

        $this->get('/')->assertOk()->assertViewHas('verifiedMemberCount', 3)
            ->assertSee('Anggota terverifikasi')->assertSee('verifikasi keanggotaan');
    }

    public function test_public_statistics_show_zero_when_no_members_are_eligible(): void
    {
        $this->get('/')->assertOk()->assertViewHas('verifiedMemberCount', 0)
            ->assertSee('Anggota terverifikasi');
    }

    public function test_dojo_coach_photo_and_legacy_fallback_render_without_errors(): void
    {
        $dojo = new \App\Models\Dojo(['sensei_name' => 'Pelatih KKI', 'sensei_photo_path' => 'coach-photos/pelatih.jpg']);
        $this->blade('<x-dojo-coach :dojo="$dojo" />', ['dojo' => $dojo])
            ->assertSee('storage/coach-photos/pelatih.jpg')->assertSee('Foto pelatih Pelatih KKI');
        $legacy = new \App\Models\Dojo(['sensei_name' => 'Pelatih Lama']);
        $this->blade('<x-dojo-coach :dojo="$dojo" />', ['dojo' => $legacy])
            ->assertSee('Pelatih Lama')->assertSee('pp-coach-initial')->assertDontSee('<img', false);
    }

    public function test_map_counts_verified_members_by_province_without_exposing_personal_data(): void
    {
        DB::table('provinces')->insert(['id' => 1, 'name' => 'SUMATERA UTARA']);
        foreach ([['approved', 1], ['approved', 1], ['pending', 1], ['approved', null]] as [$status, $province]) {
            DB::table('users')->insert(['role' => 'member', 'verification_status' => $status, 'is_active' => false, 'province_id' => $province]);
        }
        $this->get('/')->assertOk()->assertSee('data-member-map', false)
            ->assertViewHas('memberMap', function ($map) {
                $sumut = collect($map['regions'])->firstWhere('code', '12');
                return $map['mapped'] === 2 && $map['unmapped'] === 1 && $map['active_regions'] === 1
                    && $sumut['count'] === 2 && $sumut['belts'][0]['count'] === 2;
            });
    }

    public function test_verified_members_with_additional_roles_are_counted_once(): void
    {
        foreach ([['member'], ['member', 'pb']] as $positions) {
            DB::table('users')->insert(['role' => 'super_admin', 'positions' => json_encode($positions),
                'roles' => json_encode(['member']), 'verification_status' => 'approved', 'is_active' => true]);
        }
        DB::table('users')->insert(['role' => 'super_admin', 'positions' => json_encode(['member']),
            'verification_status' => 'pending', 'is_active' => true]);

        $this->assertSame(3, \App\Models\User::members()->count());
        $this->get('/')->assertOk()->assertViewHas('verifiedMemberCount', 2);
    }
}
