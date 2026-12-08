<?php

namespace App\Services;

use App\Models\House;
use App\Models\Invitation;
use App\Models\User;
use Illuminate\Support\Str;

class InvitationService
{
    /**
     * Cria um convite. Só guardamos o "hash" do código: o link completo
     * existe apenas no momento da criação (e no email).
     *
     * @return array{0: Invitation, 1: string} [convite, link]
     */
    public function create(House $house, string $email, ?User $by): array
    {
        // Um convite novo substitui o anterior, ainda pendente, para o mesmo email.
        Invitation::where('house_id', $house->id)
            ->where('email', $email)
            ->whereNull('accepted_at')
            ->delete();

        $token = Str::random(48);

        $invitation = Invitation::create([
            'house_id'   => $house->id,
            'email'      => $email,
            'token_hash' => hash('sha256', $token),
            'invited_by' => $by?->id,
            'expires_at' => now()->addDays(7),
        ]);

        return [$invitation, route('invitation.show', ['token' => $token])];
    }

    /** Convite válido: existe, não foi usado, não expirou e a casa não está suspensa. */
    public function find(string $token): ?Invitation
    {
        $invitation = Invitation::with('house')
            ->where('token_hash', hash('sha256', $token))
            ->whereNull('accepted_at')
            ->where('expires_at', '>', now())
            ->first();

        return ($invitation && $invitation->house && ! $invitation->house->isSuspended())
            ? $invitation
            : null;
    }
}
