<?php

namespace Tests\Feature\Auth;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\{Schema, Event, Http};
use Illuminate\Auth\Events\Registered;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'public_auth_test', 'database.connections.public_auth_test' => ['driver' => 'sqlite', 'database' => ':memory:', 'prefix' => ''],
            'services.google.client_id' => 'test-client', 'services.google.client_secret' => 'test-secret']);
        \Illuminate\Support\Facades\Storage::fake('local');
        Http::preventStrayRequests();
        Event::fake([Registered::class]);
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('belt_diploma_path')->nullable();
            $table->string('registration_type')->default('karateka');
            $table->string('requested_position')->nullable();
            $table->string('email')->unique();
            $table->string('password');
            $table->string('google_id')->nullable()->unique();
            $table->string('role')->default('member');
            $table->json('roles')->nullable();
            $table->json('positions')->nullable();
            $table->string('parent_name')->nullable();
            $table->string('district', 150)->nullable();
            $table->text('address')->nullable();
            $table->string('first_coach')->nullable();
            $table->string('whatsapp')->nullable();
            $table->boolean('is_active')->default(false);
            foreach (['province_id', 'city_id', 'dojo_id', 'belt_level_id'] as $column) {
                $table->integer($column)->nullable();
            }
            $table->timestamp('email_verified_at')->nullable();
            $table->rememberToken();
            $table->timestamps();
        });
        (require database_path('migrations/2026_12_10_000001_add_birth_details_to_users.php'))->up();
        Schema::create('provinces', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->timestamps();
        });
        Schema::create('cities', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('province_id');
            $table->timestamps();
        });
        Schema::create('dojos', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->integer('city_id');
        });
        Schema::create('belt_levels', function (Blueprint $table) {
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->id();
            $table->string('name');
            $table->integer('order');
        });
        \Illuminate\Support\Facades\DB::table('belt_levels')->insert(['id' => 100, 'name' => 'Putih', 'order' => 0, 'is_active' => true]);
        (require database_path('migrations/2026_11_18_000002_add_privacy_center.php'))->up();
    }



    public function test_registration_requires_a_valid_diploma(): void
    {
        $data = ['name' => 'Anggota', 'email' => 'ijazah@example.test',
            'password' => 'Password123!', 'password_confirmation' => 'Password123!'];
        $this->post('/register', $data)->assertSessionHasErrors('belt_diploma');
        foreach ([\Illuminate\Http\UploadedFile::fake()->create('script.txt', 10, 'text/plain'),
            \Illuminate\Http\UploadedFile::fake()->create('large.pdf', 10241, 'application/pdf')] as $file) {
            $this->post('/register', $data + ['belt_level_id' => 100, 'belt_diploma' => $file])->assertSessionHasErrors('belt_diploma');
        }
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $response = $this->get('/register?_auth_modal=1');

        $response->assertStatus(200);
        $response->assertSee('Pengurus Non-Karateka');
    }

    public function test_karateka_registration_requires_a_belt_level(): void
    {
        $this->post('/register', ['name' => 'Tanpa Sabuk', 'email' => 'no-belt@example.test',
            'password' => 'Password123!', 'password_confirmation' => 'Password123!',
            'belt_diploma' => \Illuminate\Http\UploadedFile::fake()->create('ijazah.pdf', 20, 'application/pdf')])
            ->assertSessionHasErrors('belt_level_id');
        $this->assertGuest();
        $this->assertDatabaseCount('users', 0);
    }

    public function test_registration_records_directory_permission(): void
    {
        $this->post('/register', ['belt_level_id' => 100, 'belt_diploma' => \Illuminate\Http\UploadedFile::fake()->create('ijazah.pdf', 20, 'application/pdf'), 'name' => 'Consent Member', 'email' => 'consent@example.test',
            'password' => 'Password123!', 'password_confirmation' => 'Password123!', 'directory_consent' => 1])->assertSessionHasNoErrors();
        $user = \App\Models\User::where('email', 'consent@example.test')->firstOrFail();
        $this->assertTrue($user->public_directory_consent);
        $this->assertDatabaseHas('privacy_events', ['user_id' => $user->id, 'directory_consent' => true]);
    }

    public function test_registration_without_permission_keeps_directory_hidden(): void
    {
        $this->post('/register', ['belt_level_id' => 100, 'belt_diploma' => \Illuminate\Http\UploadedFile::fake()->create('ijazah.pdf', 20, 'application/pdf'), 'name' => 'Private Member', 'email' => 'private@example.test',
            'password' => 'Password123!', 'password_confirmation' => 'Password123!'])->assertSessionHasNoErrors();
        $this->assertFalse(\App\Models\User::where('email', 'private@example.test')->firstOrFail()->public_directory_consent);
    }

    public function test_new_users_can_register(): void
    {
        $response = $this->post('/register', ['belt_level_id' => 100, 'belt_diploma' => \Illuminate\Http\UploadedFile::fake()->create('ijazah.pdf', 20, 'application/pdf'),
            'name' => 'Test User',
            'birth_place' => 'Bandung',
            'birth_date' => '2000-05-17',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect(route('member.dashboard', absolute: false));
        $member = \App\Models\User::where('email', 'test@example.com')->firstOrFail();
        $this->assertSame('Bandung', $member->birth_place);
        $this->assertSame('2000-05-17', $member->birth_date->format('Y-m-d'));
        \Illuminate\Support\Facades\Storage::disk('local')->assertExists($member->belt_diploma_path);
    }

    public function test_birth_details_can_be_updated_in_profile_and_future_dates_are_rejected(): void
    {
        $user = \App\Models\User::create(['name' => 'Anggota', 'email' => 'birth@example.test', 'password' => 'password', 'role' => 'member']);
        $data = ['name' => $user->name, 'email' => $user->email, 'birth_place' => 'Jakarta', 'birth_date' => '2001-02-03'];
        $this->actingAs($user)->patch('/profile', $data)->assertSessionHasNoErrors()->assertRedirect('/profile');
        $this->assertSame('Jakarta', $user->fresh()->birth_place);
        $this->assertSame('2001-02-03', $user->fresh()->birth_date->format('Y-m-d'));
        $data['birth_date'] = now()->addDay()->toDateString();
        $this->patch('/profile', $data)->assertSessionHasErrors('birth_date');
        $this->assertSame('2001-02-03', $user->fresh()->birth_date->format('Y-m-d'));
    }

    public function test_registration_rejects_invalid_birth_details(): void
    {
        $this->post('/register', ['birth_place' => str_repeat('a', 151), 'birth_date' => now()->addDay()->toDateString()])
            ->assertSessionHasErrors(['birth_place', 'birth_date']);
        $this->assertDatabaseCount('users', 0);
    }

    public function test_official_registration_does_not_grant_privileged_access_or_store_training_data(): void
    {
        $this->post('/register', [
            'registration_type' => 'official', 'requested_position' => 'Sekretaris',
            'name' => 'Pengurus Baru', 'email' => 'pengurus@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
            'role' => 'super_admin', 'roles' => ['pb'], 'belt_level_id' => 999,
            'dojo_id' => 999, 'first_coach' => 'Tidak berlaku',
        ])->assertRedirect(route('member.dashboard', absolute: false));

        $user = \App\Models\User::where('email', 'pengurus@example.com')->firstOrFail();
        $this->assertSame('official', $user->registration_type);
        $this->assertSame('Sekretaris', $user->requested_position);
        $this->assertSame('member', $user->role);
        $this->assertFalse($user->hasRole(['pb', 'super_admin']));
        $this->assertFalse($user->is_active);
        $this->assertNull($user->belt_level_id);
        $this->assertNull($user->dojo_id);
        $this->get(route('member.dashboard'))->assertSee('Pengajuan Anda sudah tercatat');
    }

    public function test_official_registration_requires_a_position(): void
    {
        $this->post('/register', ['belt_level_id' => 100, 'belt_diploma' => \Illuminate\Http\UploadedFile::fake()->create('ijazah.pdf', 20, 'application/pdf'),
            'registration_type' => 'official', 'name' => 'Pengurus',
            'email' => 'pengurus@example.com', 'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertSessionHasErrors('requested_position');
        $this->assertGuest();
    }
}
