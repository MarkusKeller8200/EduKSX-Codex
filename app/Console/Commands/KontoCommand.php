<?php

namespace App\Console\Commands;

use App\Konten\Einladung;
use App\Models\User;
use EduKSX\Core\Security\SecurityLog;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;

/** Erstes Konto der Administration; weitere legt die Administration in der Oberfläche an. */
class KontoCommand extends Command
{
    protected $signature = 'codex:konto {email} {name} {--rolle=admin : admin, editor oder reader}';

    protected $description = 'Konto anlegen und den Link zum Setzen des Passworts ausgeben';

    public function handle(Einladung $invitation): int
    {
        $data = ['email' => Str::lower((string) $this->argument('email')), 'name' => (string) $this->argument('name'), 'role' => (string) $this->option('rolle')];
        $check = Validator::make($data, ['email' => ['required', 'email', 'unique:users'], 'name' => ['required', 'max:120'], 'role' => ['in:'.implode(',', array_keys(User::ROLES))]]);
        if ($check->fails()) {
            foreach ($check->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }
        $user = User::query()->create([...$data, 'password' => Str::random(60)]);
        // Der Eintrag steht im Sicherheitsprotokoll der Datenbank; seine Kopie auf stderr stünde hier nur zwischen Meldung und Link (#82)
        if (Log::getDefaultDriver() === 'stderr') {
            Log::setDefaultDriver('null');
        }
        SecurityLog::record('account.created', details: ['account' => $user->id, 'role' => $user->role, 'via' => 'console']);
        $this->info('Konto angelegt. Mit diesem Link das Passwort setzen, er gilt drei Tage:');
        $this->line($invitation->link($user));

        return self::SUCCESS;
    }
}
