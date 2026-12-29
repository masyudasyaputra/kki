<?php

namespace Tests\Feature;

use App\Http\Controllers\Admin\DojoController;
use App\Models\{Dojo, User};
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class DojoSenseiAssignmentTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config(['database.default' => 'sensei_test', 'database.connections.sensei_test' => [
            'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
        ]]);
        Schema::create('users', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('photo')->nullable(); $table->timestamps();
        });
        Schema::create('dojos', function (Blueprint $table) {
            $table->id(); $table->string('name'); $table->string('sensei_name')->nullable();
            $table->string('address')->nullable(); $table->date('sk_expiry_date')->nullable();
            $table->boolean('is_active')->default(true); $table->integer('province_id')->nullable();
            $table->integer('city_id')->nullable(); $table->timestamps();
        });
        (require database_path('migrations/2026_12_10_000002_add_sensei_photo_to_dojos.php'))->up();
        (require database_path('migrations/2026_12_10_000003_link_dojo_sensei_to_users.php'))->up();
    }

    public function test_existing_user_can_be_assigned_and_profile_changes_are_reflected(): void
    {
        $user = User::create(['name' => 'Pelatih Terdaftar']);
        $user->forceFill(['photo' => 'member-photos/pelatih.jpg'])->save();
        $dojo = Dojo::create(['name' => 'Dojo', 'sensei_name' => 'Nama Lama']);
        $data = ['name' => 'Dojo', 'address' => 'Alamat', 'province_id' => 1, 'city_id' => 1,
            'sk_expiry_date' => '2030-12-31', 'sensei_user_id' => $user->id];
        app(DojoController::class)->update(Request::create('/', 'PUT', $data), $dojo);
        $dojo->refresh();
        $this->assertSame($user->id, $dojo->sensei->id);
        $this->assertSame('Pelatih Terdaftar', $dojo->sensei_name);
        $this->assertStringContainsString('member-photos/pelatih.jpg', $dojo->sensei_photo_url);
        $user->update(['name' => 'Nama Terbaru']);
        $this->assertSame('Nama Terbaru', $dojo->fresh()->sensei_name);
        $user->delete();
        $this->assertNull($dojo->fresh()->sensei_user_id);
        $this->assertSame('Pelatih Terdaftar', $dojo->fresh()->sensei_name);
    }

    public function test_invalid_user_assignment_is_rejected(): void
    {
        $dojo = Dojo::create(['name' => 'Dojo']);
        $this->expectException(ValidationException::class);
        app(DojoController::class)->update(Request::create('/', 'PUT', [
            'name' => 'Dojo', 'address' => 'Alamat', 'province_id' => 1, 'city_id' => 1,
            'sk_expiry_date' => '2030-12-31', 'sensei_user_id' => 9999,
        ]), $dojo);
    }

    public function test_unlinked_dojo_keeps_manual_name_and_photo(): void
    {
        $dojo = Dojo::create(['name' => 'Lama', 'sensei_name' => 'Manual', 'sensei_photo_path' => 'coach-photos/manual.jpg']);
        $this->assertSame('Manual', $dojo->sensei_name);
        $this->assertStringContainsString('coach-photos/manual.jpg', $dojo->sensei_photo_url);
        $this->assertNull($dojo->sensei);
    }

    public function test_public_coach_card_uses_linked_user_name_and_photo_instead_of_manual_details(): void
    {
        $user = User::create(['name' => 'Nama Profil']);
        $user->forceFill(['photo' => 'member-photos/profil.jpg'])->save();
        $dojo = Dojo::create(['name' => 'Dojo', 'sensei_user_id' => $user->id,
            'sensei_name' => 'Nama Manual', 'sensei_photo_path' => 'coach-photos/manual.jpg']);
        $this->blade('<x-dojo-coach :dojo="$dojo" />', ['dojo' => $dojo->fresh('sensei')])
            ->assertSee('Nama Profil')->assertSee('storage/member-photos/profil.jpg')
            ->assertDontSee('Nama Manual')->assertDontSee('coach-photos/manual.jpg');
        $user->forceFill(['photo' => null])->save();
        $this->blade('<x-dojo-coach :dojo="$dojo" />', ['dojo' => $dojo->fresh('sensei')])
            ->assertSee('Nama Profil')->assertSee('pp-coach-initial')
            ->assertDontSee('<img', false)->assertDontSee('Nama Manual');
    }

    public function test_assigned_coach_automatically_receives_dojo_manager_role_and_managed_dojo_scope(): void
    {
        $coach = User::create(['name' => 'Sensei Sarifah']);
        $this->assertFalse($coach->hasRole('admin_dojo'));
        $this->assertSame([], $coach->managedDojoIds());

        $dojo1 = Dojo::create(['name' => 'Dojo Garuda', 'sensei_user_id' => $coach->id, 'province_id' => 1, 'city_id' => 10]);
        $dojo2 = Dojo::create(['name' => 'Dojo Rajawali', 'sensei_user_id' => $coach->id, 'province_id' => 1, 'city_id' => 10]);
        $coach->clearCoachedDojosCache();

        $this->assertTrue($coach->isDojoCoach());
        $this->assertTrue($coach->hasRole('admin_dojo'));
        $this->assertEqualsCanonicalizing([$dojo1->id, $dojo2->id], $coach->managedDojoIds());
    }
}
