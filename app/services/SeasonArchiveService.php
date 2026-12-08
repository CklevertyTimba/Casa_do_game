<?php

namespace App\Services;

use App\Models\Season;
use App\Models\Standing;
use Illuminate\Support\Facades\File;

/**
 * Ao encerrar uma temporada, guarda uma "fotografia" de cada jogador:
 * nome, alcunha, equipa, logo e foto (os ficheiros são copiados).
 * Assim, mesmo que o jogador mude de foto ou de equipa mais tarde,
 * a temporada encerrada continua a mostrar como era.
 */
class SeasonArchiveService
{
    public function archive(Season $season): void
    {
        $dir = $this->dir($season);

        // Recomeça sempre do zero, para poder encerrar mais de uma vez sem deixar lixo
        File::deleteDirectory(public_path($dir));
        File::ensureDirectoryExists(public_path($dir));

        $season->standings()->with('player')->get()->each(function (Standing $row) use ($dir) {
            $player = $row->player;

            $row->update([
                'player_name'     => $player->name,
                'player_nickname' => $player->nickname,
                'team_name'       => $player->favorite_team,
                'player_photo'    => $this->copy($player->photo, $dir, "player-{$player->id}"),
                'team_logo'       => $this->copy($player->team_logo, $dir, "team-{$player->id}"),
            ]);
        });
    }

    /** Usado ao reabrir a temporada: apaga a fotografia e os ficheiros copiados. */
    public function clear(Season $season): void
    {
        File::deleteDirectory(public_path($this->dir($season)));

        $season->standings()->update([
            'player_name'     => null,
            'player_nickname' => null,
            'team_name'       => null,
            'player_photo'    => null,
            'team_logo'       => null,
        ]);
    }

    private function dir(Season $season): string
    {
        return "uploads/seasons/{$season->id}";
    }

    private function copy(?string $path, string $dir, string $baseName): ?string
    {
        if (! $path || ! File::exists(public_path($path))) {
            return null;
        }

        $extension = pathinfo($path, PATHINFO_EXTENSION);
        $target    = "{$dir}/{$baseName}.{$extension}";

        File::copy(public_path($path), public_path($target));

        return $target;
    }
}
