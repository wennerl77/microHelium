<?php

namespace Database\Seeders;

use App\Models\Lab;
use App\Models\Site;
use Helium\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class StaffLabSeeder extends Seeder
{
    /**
     * Provisiona as 3 contas padrão de Staff (Labs 1, 2 e 3) definidas no
     * .env / config/auth.php e vincula automaticamente aos labs sem responsável
     * nos sites existentes.
     */
    public function run(): void
    {
        /** @var array<int|string, array{username?: ?string, email?: ?string, fullname?: ?string, password?: ?string}> $configured */
        $configured = config('auth.staff_labs', []);

        foreach ([1, 2, 3] as $labNumber) {
            $entry = $configured[$labNumber] ?? $configured[(string) $labNumber] ?? null;
            if (! is_array($entry)) {
                continue;
            }

            $username = trim((string) ($entry['username'] ?? ''));
            $email = trim((string) ($entry['email'] ?? ''));
            $fullname = trim((string) ($entry['fullname'] ?? "Staff Lab {$labNumber}"));
            $password = (string) ($entry['password'] ?? '');

            if ($username === '' || $email === '' || $password === '') {
                $this->command?->warn("Staff do Lab {$labNumber} ignorado: credenciais incompletas no .env.");

                continue;
            }

            $existing = User::query()->where('username', $username)->first();
            if ($existing) {
                $this->command?->info("Staff '{$username}' já existe. Senha preservada.");

                continue;
            }

            User::create([
                'username' => $username,
                'fullname' => $fullname !== '' ? $fullname : "Staff Lab {$labNumber}",
                'email' => $email,
                'password' => Hash::make($password),
                'user_type' => User::TYPE_STAFF,
                'is_enabled' => true,
                'contest_id' => null,
                'site_id' => null,
            ]);

            $this->command?->info("Staff '{$username}' (Lab {$labNumber}) criado com sucesso.");
        }

        // Pré-vincula os staffs padrão em sites que já existem e ainda têm labs sem responsável.
        Site::query()->each(function (Site $site): void {
            Lab::ensureDefaultsForSite($site);
        });
    }
}
