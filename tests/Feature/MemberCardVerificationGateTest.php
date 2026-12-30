<?php

namespace Tests\Feature;

use App\Models\Official;
use App\Models\User;
use App\Support\MemberCardData;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class MemberCardVerificationGateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'database.default' => 'card_gate_test',
            'database.connections.card_gate_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
        ]);

        Schema::create('provinces', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->nullable();
        });
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('province_id')->nullable();
        });
        Schema::create('districts', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('city_id')->nullable();
        });
        Schema::create('dojos', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->unsignedBigInteger('city_id')->nullable();
            $table->string('registration_number')->nullable();
        });
        Schema::create('belt_levels', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('kyu_dan')->nullable();
            $table->boolean('is_active')->default(true);
            $table->integer('order')->default(1);
        });
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('password');
            $table->string('role')->default('member');
            $table->json('roles')->nullable();
            $table->json('positions')->nullable();
            $table->string('registration_type')->nullable();
            $table->string('requested_position')->nullable();
            $table->string('verification_status')->nullable()->default('pending');
            $table->boolean('is_active')->default(false);
            $table->boolean('public_directory_consent')->default(false);
            $table->timestamp('email_verified_at')->nullable();
            $table->timestamp('expired_at')->nullable();
            $table->unsignedBigInteger('province_id')->nullable();
            $table->unsignedBigInteger('city_id')->nullable();
            $table->unsignedBigInteger('dojo_id')->nullable();
            $table->unsignedBigInteger('belt_level_id')->nullable();
            $table->string('district')->nullable();
            $table->string('address')->nullable();
            $table->string('whatsapp')->nullable();
            $table->string('parent_name')->nullable();
            $table->string('first_coach')->nullable();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('photo')->nullable();
            $table->string('belt_diploma_path')->nullable();
            $table->string('google_id')->nullable();
            $table->string('member_number_override')->nullable();
            $table->boolean('member_number_manual')->default(false);
            $table->rememberToken();
            $table->timestamps();
        });
        Schema::create('officials', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('name');
            $table->string('level')->default('provinsi');
            $table->string('position')->default('Ketua');
            $table->unsignedBigInteger('province_id')->nullable();
            $table->unsignedBigInteger('city_id')->nullable();
            $table->string('official_number')->nullable();
            $table->string('sk_number')->nullable();
            $table->date('sk_expiry_date')->nullable();
            $table->timestamps();
        });
        Schema::create('membership_verifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('member_id');
            $table->unsignedBigInteger('reviewer_id')->nullable();
            $table->string('status')->default('pending');
            $table->text('notes')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();
        });
        Schema::create('official_qualifications', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('kind')->default('referee');
            $table->string('level')->default('national');
            $table->string('status')->default('pending');
            $table->date('expires_at')->nullable();
            $table->timestamps();
        });
        Schema::create('exam_participants', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('exam_id')->nullable();
            $table->timestamps();
        });
        Schema::create('exam_certificates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('exam_participant_id');
            $table->timestamp('sent_at')->nullable();
            $table->json('snapshot')->nullable();
            $table->timestamps();
        });
        Schema::create('event_registrations', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->unsignedBigInteger('event_id')->nullable();
            $table->timestamps();
        });
        Schema::create('event_certificates', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('event_registration_id');
            $table->string('status')->default('pending');
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('user_id');
            $table->string('status')->default('pending');
            $table->decimal('amount', 12, 2)->default(0);
            $table->timestamps();
        });

        DB::table('provinces')->insert(['id' => 1, 'name' => 'Sumatera Utara', 'code' => '12']);
        DB::table('cities')->insert(['id' => 1, 'name' => 'Medan', 'province_id' => 1]);
        DB::table('dojos')->insert(['id' => 1, 'name' => 'Dojo Utama', 'city_id' => 1]);
        DB::table('belt_levels')->insert(['id' => 1, 'name' => 'Hitam', 'kyu_dan' => 'Dan I', 'is_active' => true, 'order' => 1]);
    }

    public function test_unverified_member_cannot_view_or_download_member_card_until_approved(): void
    {
        $member = User::create([
            'name' => 'Anggota Pending',
            'email' => 'pending-member@example.test',
            'password' => 'password',
            'role' => 'member',
            'province_id' => 1,
            'city_id' => 1,
            'dojo_id' => 1,
            'belt_level_id' => 1,
        ]);

        foreach (['pending', 'revision', 'rejected', null] as $status) {
            $member->forceFill(['verification_status' => $status])->saveQuietly();
            $fresh = $member->fresh();
            $this->assertFalse(MemberCardData::isEligible($fresh));

            $this->actingAs($fresh)->get(route('member.card'))
                ->assertOk()
                ->assertSee('Akses &amp; Unduhan Kartu Anggota Terkunci', false)
                ->assertDontSee('id="member-card-front"', false)
                ->assertDontSee('id="member-card-back"', false)
                ->assertDontSee('data-card=', false)
                ->assertDontSee('Unduh Sisi depan (PNG)')
                ->assertDontSee('Unduh Sisi belakang (PNG)');

            // Dashboard overview, exams, payments, certificates & profile must render 200 and hide Kartu Anggota links while unverified
            $this->actingAs($fresh)->get(route('member.dashboard'))
                ->assertOk()
                ->assertDontSee(route('member.card'));
            $this->actingAs($fresh)->get(route('member.exams'))
                ->assertOk()
                ->assertDontSee(route('member.card'));
            $this->actingAs($fresh)->get(route('member.payments'))
                ->assertOk()
                ->assertDontSee(route('member.card'));
            $this->actingAs($fresh)->get(route('member.certificates'))
                ->assertOk()
                ->assertDontSee(route('member.card'));
            $this->actingAs($fresh)->get(route('profile.edit'))
                ->assertOk()
                ->assertDontSee(route('member.card'));
        }

        // After verification is approved, card, QR, download buttons, and menu links become accessible
        $member->forceFill(['verification_status' => 'approved', 'is_active' => true])->saveQuietly();
        $approved = $member->fresh();
        $this->assertTrue(MemberCardData::isEligible($approved));

        $this->actingAs($approved)->get(route('member.card'))
            ->assertOk()
            ->assertSee('id="member-card-front"', false)
            ->assertSee('id="member-card-back"', false)
            ->assertSee('data-card=', false)
            ->assertSee('&quot;verified&quot;:true', false)
            ->assertSee('Unduh Sisi depan (PNG)')
            ->assertSee('Unduh Sisi belakang (PNG)');

        $this->actingAs($approved)->get(route('member.dashboard'))
            ->assertOk()
            ->assertSee(route('member.card'));
    }

    public function test_unverified_official_and_dual_role_pengurus_cannot_access_member_card_until_verified(): void
    {
        // 1. Unverified pengurus applicant (registration_type = official)
        $applicant = User::create([
            'name' => 'Calon Pengurus',
            'email' => 'calon-pengurus@example.test',
            'password' => 'password',
            'role' => 'member',
            'registration_type' => 'official',
            'requested_position' => 'Sekretaris Pengprov',
            'province_id' => 1,
            'city_id' => 1,
        ]);
        $applicant->forceFill(['verification_status' => 'pending'])->saveQuietly();
        $this->assertFalse(MemberCardData::isEligible($applicant->fresh()));

        // Even if verification_status were approved without an official appointment record, official applicant is not eligible
        $applicant->forceFill(['verification_status' => 'approved'])->saveQuietly();
        $this->assertFalse(MemberCardData::isEligible($applicant->fresh()));

        // 2. Dual-role pengurus + member who is NOT yet verified
        $pengurusMember = User::create([
            'name' => 'Pengurus Karateka',
            'email' => 'pengurus-member@example.test',
            'password' => 'password',
            'role' => 'pengprov',
            'roles' => ['member'],
            'positions' => ['pengprov', 'member'],
            'province_id' => 1,
            'city_id' => 1,
            'dojo_id' => 1,
            'belt_level_id' => 1,
        ]);
        $pengurusMember->forceFill(['verification_status' => 'pending'])->saveQuietly();
        Official::query()->create([
            'user_id' => $pengurusMember->id,
            'name' => $pengurusMember->name,
            'level' => 'provinsi',
            'position' => 'Ketua Pengprov',
            'province_id' => 1,
        ]);

        $this->assertFalse(MemberCardData::isEligible($pengurusMember->fresh()));
        $this->actingAs($pengurusMember->fresh())->get(route('member.card'))
            ->assertOk()
            ->assertSee('Akses &amp; Unduhan Kartu Anggota Terkunci', false)
            ->assertDontSee('id="member-card-front"', false)
            ->assertDontSee('Unduh Sisi depan (PNG)')
            ->assertDontSee('data-card=', false);

        // Once verified, dual-role pengurus + member can access and download their card
        $pengurusMember->forceFill(['verification_status' => 'approved', 'is_active' => true])->saveQuietly();
        $this->assertTrue(MemberCardData::isEligible($pengurusMember->fresh()));
        $this->actingAs($pengurusMember->fresh())->get(route('member.card'))
            ->assertOk()
            ->assertSee('id="member-card-front"', false)
            ->assertSee('Unduh Sisi depan (PNG)')
            ->assertSee('Unduh Sisi belakang (PNG)');
    }

    public function test_admin_member_card_verification_cta_routes_officials_and_members_without_404(): void
    {
        $admin = User::create([
            'name' => 'Super Admin',
            'email' => 'super-admin@example.test',
            'password' => 'password',
            'role' => 'super_admin',
            'positions' => ['super_admin'],
            'roles' => [],
            'is_active' => true,
        ]);
        $admin->forceFill(['email_verified_at' => now()])->saveQuietly();

        $pureOfficialApplicant = User::create([
            'name' => 'Pengurus Non Karateka',
            'email' => 'pengurus-non-karateka@example.test',
            'password' => 'password',
            'role' => 'member',
            'positions' => ['member'],
            'registration_type' => 'official',
            'requested_position' => 'Ketua Pengprov',
            'province_id' => 1,
            'city_id' => 1,
        ]);
        $pureOfficialApplicant->forceFill(['verification_status' => 'pending'])->saveQuietly();

        // Member who has karateka profile (dojo/coach/diploma) even though registration_type was marked official
        $hybridKarateka = User::create([
            'name' => 'Setia Negara',
            'email' => 'setia-negara@example.test',
            'password' => 'password',
            'role' => 'member',
            'positions' => ['member'],
            'registration_type' => 'official',
            'province_id' => 1,
            'city_id' => 1,
            'dojo_id' => 1,
            'first_coach' => 'Senpai Pelatih',
            'belt_diploma_path' => 'belt-diplomas/setia.jpg',
        ]);
        $hybridKarateka->forceFill(['verification_status' => 'pending'])->saveQuietly();

        $regularMember = User::create([
            'name' => 'Karateka Pending',
            'email' => 'karateka-pending@example.test',
            'password' => 'password',
            'role' => 'member',
            'positions' => ['member'],
            'registration_type' => 'karateka',
            'province_id' => 1,
            'city_id' => 1,
            'dojo_id' => 1,
            'belt_level_id' => 1,
        ]);
        $regularMember->forceFill(['verification_status' => 'pending'])->saveQuietly();

        // Pure non-karateka official is excluded from Data Anggota and Membership Verification (handled in Verifikasi Pengurus)
        $this->actingAs($admin)->get(route('admin.members.index'))
            ->assertOk()
            ->assertDontSee('Pengurus Non Karateka')
            ->assertSee('Setia Negara')
            ->assertSee('Karateka Pending');
        $this->actingAs($admin)->get(route('admin.verifications.show', $pureOfficialApplicant))->assertNotFound();
        $this->actingAs($admin)->get(route('admin.official-verifications.show', $pureOfficialApplicant))
            ->assertRedirect(route('admin.officials.create', ['user_id' => $pureOfficialApplicant->id]));

        // Dual-role account (pengurus + karateka, Setia Negara case): BOTH verifications are required & separated
        $this->actingAs($admin)->get(route('admin.members.show', $hybridKarateka))
            ->assertOk()
            ->assertSee('Verifikasi Anggota: Menunggu verifikasi')
            ->assertSee('Verifikasi Pengurus: Menunggu penetapan')
            ->assertSee(route('admin.verifications.show', $hybridKarateka), false)
            ->assertSee('Tinjau &amp; verifikasi anggota', false)
            ->assertSee(route('admin.official-verifications.show', $hybridKarateka), false)
            ->assertSee('Tinjau &amp; verifikasi pengurus', false);

        $this->actingAs($admin)->get(route('admin.verifications.show', $hybridKarateka))
            ->assertOk()
            ->assertSee('Pemeriksaan Pendaftaran Anggota')
            ->assertSee('Setia Negara');

        // Approving ONLY member verification keeps card locked until official verification is also completed
        $hybridKarateka->forceFill(['verification_status' => 'approved', 'is_active' => true])->saveQuietly();
        $this->assertFalse(MemberCardData::isEligible($hybridKarateka->fresh()));
        $this->actingAs($admin)->get(route('admin.members.show', $hybridKarateka))
            ->assertOk()
            ->assertSee('Verifikasi Anggota: Terverifikasi')
            ->assertSee('Verifikasi Pengurus: Menunggu penetapan')
            ->assertDontSee(route('admin.verifications.show', $hybridKarateka), false)
            ->assertSee(route('admin.official-verifications.show', $hybridKarateka), false);

        // Once BOTH member verification AND official appointment are completed, card unlocks
        Official::query()->create([
            'user_id' => $hybridKarateka->id,
            'name' => $hybridKarateka->name,
            'level' => 'provinsi',
            'position' => 'Pengurus Provinsi',
            'province_id' => 1,
        ]);
        $this->assertTrue(MemberCardData::isEligible($hybridKarateka->fresh()));

        // Regular member card CTA must link to verifications.show and open 200 OK
        $this->actingAs($admin)->get(route('admin.members.show', $regularMember))
            ->assertOk()
            ->assertSee(route('admin.verifications.show', $regularMember), false)
            ->assertSee('Tinjau &amp; verifikasi anggota', false);

        $this->actingAs($admin)->get(route('admin.verifications.show', $regularMember))
            ->assertOk();

        // Regional verifikator viewing a black belt member outside their verification scope must not see a broken CTA
        $regionalReviewer = User::create([
            'name' => 'Verifikator Provinsi',
            'email' => 'verif-prov@example.test',
            'password' => 'password',
            'role' => 'pengprov',
            'positions' => ['pengprov'],
            'roles' => ['verifikator_pengprov'],
            'province_id' => 1,
            'is_active' => true,
        ]);
        $regionalReviewer->forceFill(['email_verified_at' => now()])->saveQuietly();

        $this->actingAs($regionalReviewer)->get(route('admin.members.show', $regularMember))
            ->assertOk()
            ->assertDontSee(route('admin.verifications.show', $regularMember), false);
    }
}
