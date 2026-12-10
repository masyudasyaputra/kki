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
}
