<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class ManageUser extends Command
{
    protected $signature = 'user:manage {email : E-mail da conta}';

    protected $description = 'Cria ou altera uma conta local de forma interativa';

    public function handle(): int
    {
        $email = strtolower((string) $this->argument('email'));
        if (Validator::make(['email' => $email], ['email' => 'required|email|max:255'])->fails()) {
            $this->error('E-mail inválido.');

            return self::FAILURE;
        }

        return $this->manageUser($email);
    }

    private function manageUser(string $email): int
    {
        $user = User::query()->where('email', $email)->first();
        $action = $user
            ? $this->choice('Ação', ['alterar perfil', 'redefinir senha e ativar', 'desativar'], 0)
            : 'criar';

        if ($action === 'desativar') {
            $user->update(['is_active' => false]);
            $this->revokeSessions($user);
        } elseif ($action === 'alterar perfil') {
            $user->update(['role' => $this->choice('Perfil', ['administrator', 'professional'])]);
        } elseif (! $this->setPassword($user, $email)) {
            return self::FAILURE;
        }

        $this->info('Conta atualizada.');

        return self::SUCCESS;
    }

    private function setPassword(?User $user, string $email): bool
    {
        $password = $this->secret('Nova senha (mínimo 12 caracteres)');
        $confirmation = $this->secret('Confirme a senha');
        if (! is_string($password) || mb_strlen($password) < 12 || $password !== $confirmation) {
            $this->error('Senha inválida ou confirmação diferente.');

            return false;
        }

        if ($user) {
            $user->update(['password' => $password, 'is_active' => true]);
            $this->revokeSessions($user);

            return true;
        }

        $name = $this->ask('Nome');
        if (! is_string($name) || trim($name) === '' || mb_strlen($name) > 255) {
            $this->error('Nome inválido.');

            return false;
        }
        User::query()->create([
            'name' => trim($name),
            'email' => $email,
            'password' => $password,
            'role' => $this->choice('Perfil', ['administrator', 'professional']),
            'is_active' => true,
        ]);

        return true;
    }

    private function revokeSessions(User $user): void
    {
        if (config('session.driver') === 'database') {
            DB::table(config('session.table'))->where('user_id', $user->id)->delete();
        }
    }
}
