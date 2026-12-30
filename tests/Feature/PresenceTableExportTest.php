<?php

namespace Tests\Feature;

use App\Http\Livewire\EmployeeTable;
use App\Http\Livewire\PresenceTable;
use App\Models\Attendance;
use App\Models\Position;
use App\Models\Presence;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class PresenceTableExportTest extends TestCase
{
    use RefreshDatabase;

    private function seedFixtures(): array
    {
        $adminRole = Role::forceCreate(['id' => User::ADMIN_ROLE_ID, 'name' => 'admin']);
        $userRole = Role::forceCreate(['id' => User::USER_ROLE_ID, 'name' => 'user']);
        $position = Position::create(['name' => 'Dosen']);

        $admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@example.com',
            'phone' => '0811111111',
            'password' => Hash::make('secret'),
            'role_id' => $adminRole->id,
            'position_id' => $position->id,
        ]);

        $alice = User::create([
            'name' => 'Alice Selected',
            'email' => 'alice@example.com',
            'phone' => '0822222222',
            'password' => Hash::make('secret'),
            'role_id' => $userRole->id,
            'position_id' => $position->id,
        ]);

        $bob = User::create([
            'name' => 'Bob Unselected',
            'email' => 'bob@example.com',
            'phone' => '0833333333',
            'password' => Hash::make('secret'),
            'role_id' => $userRole->id,
            'position_id' => $position->id,
        ]);

        $attendance = Attendance::create([
            'title' => 'Presensi Uji',
            'description' => 'Testing export selected rows',
            'start_time' => '07:00',
            'batas_start_time' => '10:00',
            'end_time' => '15:00',
            'batas_end_time' => '18:00',
            'tanggal_awal' => now()->toDateString(),
            'tanggal_akhir' => now()->toDateString(),
        ]);

        $presenceAlice = Presence::create([
            'attendance_id' => $attendance->id,
            'user_id' => $alice->id,
            'presence_date' => now()->toDateString(),
            'presence_enter_time' => '08:00:00',
            'presence_out_time' => null,
            'lokasi_masuk' => '-2.55,140.48',
            'lokasi_pulang' => null,
            'catatan_masuk' => 'Hadir tepat waktu',
            'catatan_pulang' => null,
        ]);

        $presenceBob = Presence::create([
            'attendance_id' => $attendance->id,
            'user_id' => $bob->id,
            'presence_date' => now()->toDateString(),
            'presence_enter_time' => '08:15:00',
            'presence_out_time' => '15:10:00',
            'lokasi_masuk' => '-2.55,140.48',
            'lokasi_pulang' => '-2.55,140.48',
            'catatan_masuk' => '-',
            'catatan_pulang' => '-',
        ]);

        return compact('admin', 'alice', 'bob', 'attendance', 'presenceAlice', 'presenceBob');
    }

    public function test_presence_table_exports_only_selected_rows_to_csv_and_xlsx(): void
    {
        $f = $this->seedFixtures();

        $component = Livewire::actingAs($f['admin'])
            ->test(PresenceTable::class, ['attendanceId' => $f['attendance']->id])
            ->assertOk()
            ->set('checkboxValues', [$f['presenceAlice']->id]);

        $csvResponse = $component->call('exportToCsv', true)->assertFileDownloaded('export.csv');
        $csv = base64_decode($csvResponse->effects['download']['content']);
        $this->assertStringContainsString('Alice Selected', $csv);
        $this->assertStringContainsString('Belum Absensi Pulang', $csv);
        $this->assertStringNotContainsString('Bob Unselected', $csv);

        $component->call('exportToXLS', true)->assertFileDownloaded('export.xlsx');
    }

    public function test_employee_table_exports_only_selected_rows_to_csv_and_xlsx(): void
    {
        $f = $this->seedFixtures();

        $component = Livewire::actingAs($f['admin'])
            ->test(EmployeeTable::class)
            ->assertOk()
            ->set('checkboxValues', [$f['alice']->id]);

        $csvResponse = $component->call('exportToCsv', true)->assertFileDownloaded('export.csv');
        $csv = base64_decode($csvResponse->effects['download']['content']);
        $this->assertStringContainsString('Alice Selected', $csv);
        $this->assertStringNotContainsString('Bob Unselected', $csv);

        $component->call('exportToXLS', true)->assertFileDownloaded('export.xlsx');
    }
}
