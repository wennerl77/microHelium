<?php

namespace Tests\Feature;

use App\Models\Contest;
use App\Models\Lab;
use App\Models\Site;
use Database\Seeders\StaffLabSeeder;
use Helium\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class StaffLabSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_creates_three_distinct_staff_accounts_and_links_labs_on_site(): void
    {
        Config::set('auth.staff_labs', [
            1 => [
                'username' => 'staff_lab1',
                'email' => 'staff.lab1@microhelium.local',
                'fullname' => 'Staff Lab 1',
                'password' => 'cobalto7@',
            ],
            2 => [
                'username' => 'staff_lab2',
                'email' => 'staff.lab2@microhelium.local',
                'fullname' => 'Staff Lab 2',
                'password' => 'aurora42#',
            ],
            3 => [
                'username' => 'staff_lab3',
                'email' => 'staff.lab3@microhelium.local',
                'fullname' => 'Staff Lab 3',
                'password' => 'quasar9_',
            ],
        ]);

        $contest = Contest::factory()->create();
        $site = Site::factory()->for($contest)->create();

        $this->seed(StaffLabSeeder::class);

        foreach ([1 => 'cobalto7@', 2 => 'aurora42#', 3 => 'quasar9_'] as $num => $plain) {
            $user = User::where('username', "staff_lab{$num}")->first();
            $this->assertNotNull($user);
            $this->assertSame(User::TYPE_STAFF, $user->user_type);
            $this->assertTrue($user->is_enabled);
            $this->assertTrue(Hash::check($plain, $user->password));

            $lab = Lab::where('site_id', $site->id)->where('lab_number', $num)->first();
            $this->assertNotNull($lab);
            $this->assertSame($user->user_id, $lab->staff_id);
        }
    }

    public function test_seeder_is_idempotent_and_preserves_modified_passwords(): void
    {
        Config::set('auth.staff_labs', [
            1 => ['username' => 'staff_lab1', 'email' => 's1@test.local', 'fullname' => 'S1', 'password' => 'prisma5@'],
            2 => ['username' => 'staff_lab2', 'email' => 's2@test.local', 'fullname' => 'S2', 'password' => 'cometa8#'],
            3 => ['username' => 'staff_lab3', 'email' => 's3@test.local', 'fullname' => 'S3', 'password' => 'nebula3-'],
        ]);

        $this->seed(StaffLabSeeder::class);

        $staff1 = User::where('username', 'staff_lab1')->firstOrFail();
        $staff1->password = Hash::make('trocada99_');
        $staff1->save();

        $this->seed(StaffLabSeeder::class);

        $staff1->refresh();
        $this->assertTrue(Hash::check('trocada99_', $staff1->password));
        $this->assertFalse(Hash::check('prisma5@', $staff1->password));
    }

    public function test_env_example_defines_all_three_staff_lab_credentials_with_valid_password_format(): void
    {
        $example = (string) file_get_contents(base_path('.env.example'));

        foreach ([1, 2, 3] as $num) {
            $this->assertMatchesRegularExpression("/^STAFF_LAB{$num}_USERNAME=.+/m", $example);
            $this->assertMatchesRegularExpression("/^STAFF_LAB{$num}_EMAIL=.+/m", $example);
            $this->assertMatchesRegularExpression(
                "/^STAFF_LAB{$num}_PASSWORD=\"?[a-zA-Z]+\\d+[@#_-]\"?/m",
                $example
            );
        }
    }
}
