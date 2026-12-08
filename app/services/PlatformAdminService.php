<?php

namespace App\Services;

use App\Exceptions\PlatformAdminAlreadyExists;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Hash;

/**
 * Único sítio onde se cria, promove ou retira o administrador da plataforma.
 * Só pode existir UM (garantido também por um índice único na base de dados).
 */
class PlatformAdminService
{
    public function current(): ?User
    {
        return User::where('is_super', true)->orderBy('id')->first();
    }

    public function exists(): bool
    {
        return User::where('is_super', true)->exists();
    }

    /**
     * Cria o administrador da plataforma. Não tem casa de jogo.
     *
     * @throws PlatformAdminAlreadyExists
     */
    public function create(string $name, string $email, string $password): User
    {
        if ($this->exists()) {
            throw new PlatformAdminAlreadyExists('Já existe um administrador da plataforma.');
        }

        $user = new User([
            'name'     => $name,
            'email'    => $email,
            'password' => Hash::make($password),
        ]);
        $user->house_id          = null;
        $user->email_verified_at = now();
        $user->is_super          = true;
        $user->super_lock        = 1;

        $this->save($user);

        return $user;
    }

    /**
     * Dá o acesso a uma conta que já existe.
     *
     * @throws PlatformAdminAlreadyExists
     */
    public function promote(User $user): void
    {
        $current = $this->current();

        if ($current && (int) $current->id !== (int) $user->id) {
            throw new PlatformAdminAlreadyExists("Já existe um administrador da plataforma ({$current->email}).");
        }

        $user->is_super   = true;
        $user->super_lock = 1;

        $this->save($user);
    }

    public function revoke(User $user): void
    {
        $user->is_super   = false;
        $user->super_lock = null;
        $user->save();
    }

    private function save(User $user): void
    {
        try {
            $user->save();
        } catch (QueryException $e) {
            // Dois pedidos ao mesmo tempo: o índice único recusou o segundo.
            if (str_contains($e->getMessage(), 'super_lock')) {
                throw new PlatformAdminAlreadyExists('Já existe um administrador da plataforma.', 0, $e);
            }

            throw $e;
        }
    }
}
