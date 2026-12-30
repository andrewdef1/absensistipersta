<?php

namespace Tests\Feature;

use App\Http\Livewire\EmployeeTable;
use App\Models\Attendance;
use App\Models\Permission;
use App\Models\Position;
use App\Models\Presence;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class CoreFlowsTest extends TestCase
{
    use RefreshDatabase;

    private function seedUsersAndAttendance(): array
    {
        $adminRole = Role::forceCreate(['id' => User::ADMIN_ROLE_ID, 'name' => 'admin']);
        $userRole = Role::forceCreate(['id' => User::USER_ROLE_ID, 'name' => 'user']);
        $position = Position::create(['name' => 'Dosen']);

        $admin = User::create([
            'name' => 'Admin',
            'email' => 'admin@example.com',
            'phone' => '0811111111',
            'password' => Hash::make('secret'),
            'role_id' => $adminRole->id,
            'position_id' => $position->id,
        ]);

        $emp1 = User::create([
            'name' => 'Emp One',
            'email' => 'emp1@example.com',
            'phone' => '0822222222',
            'password' => Hash::make('secret'),
            'role_id' => $userRole->id,
            'position_id' => $position->id,
        ]);

        $emp2 = User::create([
            'name' => 'Emp Two',
            'email' => 'emp2@example.com',
            'phone' => '0833333333',
            'password' => Hash::make('secret'),
            'role_id' => $userRole->id,
            'position_id' => $position->id,
        ]);

        $attendance = Attendance::create([
            'title' => 'Presensi QR',
            'description' => 'QR test',
            'start_time' => '00:00',
            'batas_start_time' => '23:59',
            'end_time' => '00:00',
            'batas_end_time' => '23:59',
            'tanggal_awal' => now()->subDay()->toDateString(),
            'tanggal_akhir' => now()->addDay()->toDateString(),
            'code' => 'TESTQR123',
        ]);
        $attendance->positions()->attach($position->id);

        return compact('admin', 'emp1', 'emp2', 'position', 'attendance');
    }

    public function test_present_user_and_accept_permission_accept_uuid_user_id(): void
    {
        $f = $this->seedUsersAndAttendance();
        $today = now()->toDateString();

        $this->actingAs($f['admin'])
            ->post(route('presences.present', $f['attendance']->id), [
                'user_id' => $f['emp1']->id,
                'presence_date' => $today,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('presences', [
            'attendance_id' => $f['attendance']->id,
            'user_id' => $f['emp1']->id,
            'presence_date' => $today,
            'is_permission' => 0,
        ]);

        Permission::create([
            'user_id' => $f['emp2']->id,
            'attendance_id' => $f['attendance']->id,
            'title' => 'Izin Sakit',
            'description' => 'Demam tinggi',
            'permission_date' => $today,
        ]);

        $this->actingAs($f['admin'])
            ->post(route('presences.acceptPermission', $f['attendance']->id), [
                'user_id' => $f['emp2']->id,
                'permission_date' => $today,
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->assertDatabaseHas('presences', [
            'attendance_id' => $f['attendance']->id,
            'user_id' => $f['emp2']->id,
            'is_permission' => 1,
        ]);
        $this->assertDatabaseHas('permissions', [
            'user_id' => $f['emp2']->id,
            'is_accepted' => 1,
        ]);
    }

    public function test_permission_detail_endpoint_requires_admin_or_operator(): void
    {
        $f = $this->seedUsersAndAttendance();
        $permission = Permission::create([
            'user_id' => $f['emp1']->id,
            'attendance_id' => $f['attendance']->id,
            'title' => 'Izin Pribadi',
            'description' => 'Urusan keluarga',
            'permission_date' => now()->toDateString(),
        ]);

        $this->get(route('api.permissions.show', ['id' => $permission->id]))
            ->assertRedirect(route('auth.login'));

        $this->actingAs($f['emp1'])
            ->get(route('api.permissions.show', ['id' => $permission->id]))
            ->assertRedirect(route('home.index'));

        $this->actingAs($f['admin'])
            ->getJson(route('api.permissions.show', ['id' => $permission->id]))
            ->assertOk()
            ->assertJsonFragment(['title' => 'Izin Pribadi']);
    }

    public function test_employee_bulk_edit_uses_comma_separated_uuids(): void
    {
        $f = $this->seedUsersAndAttendance();
        $expectedIds = implode(',', [$f['emp1']->id, $f['emp2']->id]);

        Livewire::actingAs($f['admin'])
            ->test(EmployeeTable::class)
            ->set('checkboxValues', [$f['emp1']->id, $f['emp2']->id])
            ->call('bulkCheckedEdit')
            ->assertDispatched('redirect', url: route('employees.edit', ['ids' => $expectedIds]));

        $this->actingAs($f['admin'])
            ->get(route('employees.edit', ['ids' => $expectedIds]))
            ->assertOk()
            ->assertSee('Emp One')
            ->assertSee('Emp Two');
    }

    public function test_attendance_in_date_range_accessor(): void
    {
        $f = $this->seedUsersAndAttendance();
        $this->assertTrue($f['attendance']->data->in_date_range);

        $f['attendance']->update([
            'tanggal_awal' => now()->subDays(10)->toDateString(),
            'tanggal_akhir' => now()->subDays(5)->toDateString(),
        ]);

        $this->assertFalse($f['attendance']->fresh()->data->in_date_range);
    }

    public function test_qrcode_enter_presence_blocks_duplicate_same_day(): void
    {
        $f = $this->seedUsersAndAttendance();

        $this->actingAs($f['emp1'])
            ->postJson(route('home.sendEnterPresenceUsingQRCode'), ['code' => 'TESTQR123'])
            ->assertOk()
            ->assertJsonFragment(['success' => true]);

        $this->actingAs($f['emp1'])
            ->postJson(route('home.sendEnterPresenceUsingQRCode'), ['code' => 'TESTQR123'])
            ->assertStatus(400)
            ->assertJsonFragment(['success' => false]);

        $this->assertSame(1, Presence::where('user_id', $f['emp1']->id)->count());
    }
}
