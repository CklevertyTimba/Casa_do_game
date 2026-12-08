<?php

namespace App\Services;

use App\Models\House;
use App\Models\Player;
use App\Models\Season;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

/**
 * Apaga uma casa de jogo e TUDO o que lhe pertence
 * (jogadores, temporadas, jogos, classificações, prémios, contas, fotos, logos e ícones).
 */
class HouseDeletionService
{
    public function __construct(private ImageService $images)
    {
    }

    public function delete(House $house): void
    {
        // Antes de apagar, recolhemos o que existe em disco.
        $players   = Player::where('house_id', $house->id)->get(['id', 'photo', 'team_logo']);
        $seasonIds = Season::where('house_id', $house->id)->pluck('id');

        // Na base de dados as tabelas ligadas apagam-se em cascata.
        DB::transaction(function () use ($house) {
            User::where('house_id', $house->id)->delete();
            $house->delete();
        });

        foreach ($players as $player) {
            $this->images->delete($player->photo);
            $this->images->delete($player->team_logo);
        }

        foreach ($seasonIds as $seasonId) {
            File::deleteDirectory(public_path("uploads/snapshots/{$seasonId}"));
        }

        File::deleteDirectory(public_path("icons/h{$house->id}"));
    }
}
