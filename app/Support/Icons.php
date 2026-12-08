<?php

namespace App\Support;

/**
 * Ícones personalizáveis de CADA casa de jogo.
 * Cada "slot" tem um emoji de reserva; se existir um ficheiro
 * public/icons/h<id-da-casa>/<slot>.(svg|png|webp|jpg), é esse que aparece.
 */
class Icons
{
    public const SLOTS = [
        'ball'    => ['label' => 'Bola de futebol (logótipo)', 'fallback' => '⚽', 'hint' => 'Menu do site, cabeçalho da TV e ícone do separador.'],
        'tv'      => ['label' => 'Modo TV',                    'fallback' => '📺', 'hint' => 'Botão "Modo TV" do menu.'],
        'trophy'  => ['label' => 'Troféu',                     'fallback' => '🏆', 'hint' => 'Líder, campeão e prémios.'],
        'attack'  => ['label' => 'Melhor ataque',              'fallback' => '⚔️', 'hint' => 'Início e prémios.'],
        'defense' => ['label' => 'Melhor defesa',              'fallback' => '🛡️', 'hint' => 'Início e prémios.'],
        'bigwin'  => ['label' => 'Maior goleada',              'fallback' => '💥', 'hint' => 'Início.'],
        'flag'    => ['label' => 'Temporada encerrada',            'fallback' => '🏁', 'hint' => 'Faixa do Início e do ecrã de TV.'],
        'lock'    => ['label' => 'Temporada bloqueada',            'fallback' => '🔒', 'hint' => 'Aviso na lista de jogos.'],
    ];

    public const EXTENSIONS = ['svg', 'png', 'webp', 'jpg', 'jpeg'];

    public static function names(): array
    {
        return array_keys(self::SLOTS);
    }

    /** Pasta dos ícones da casa activa (null fora de uma casa). */
    public static function dir(): ?string
    {
        $id = CurrentHouse::id();

        return $id ? public_path("icons/h{$id}") : null;
    }

    /** Caminho do ficheiro no disco, ou null se a casa não carregou este ícone. */
    public static function path(string $name): ?string
    {
        $dir = self::dir();

        if (! $dir || ! isset(self::SLOTS[$name])) {
            return null;
        }

        foreach (self::EXTENSIONS as $ext) {
            $file = "{$dir}/{$name}.{$ext}";

            if (is_file($file)) {
                return $file;
            }
        }

        return null;
    }

    /** Endereço público do ícone (com versão, para o browser não mostrar o antigo). */
    public static function url(string $name): ?string
    {
        $path = self::path($name);

        return $path
            ? asset('icons/h' . CurrentHouse::id() . '/' . basename($path)) . '?v=' . filemtime($path)
            : null;
    }

    /**
     * HTML pronto a usar (por exemplo no ecrã de TV, onde o HTML é montado em JavaScript):
     * a imagem carregada ou, se não houver, o emoji de reserva.
     */
    public static function html(string $name, string $fallback = '', int $size = 24): string
    {
        $url = self::url($name);

        if ($url) {
            return '<img src="' . e($url) . '" alt="" width="' . $size . '" height="' . $size
                . '" style="object-fit:contain;vertical-align:-.2em">';
        }

        return '<span aria-hidden="true">' . e($fallback) . '</span>';
    }
}
