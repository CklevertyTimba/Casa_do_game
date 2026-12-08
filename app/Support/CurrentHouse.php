<?php

namespace App\Support;

use App\Models\House;

/**
 * A casa de jogo "activa" no pedido actual (a que vem no endereço /c/{casa}).
 */
class CurrentHouse
{
    private static ?House $house = null;

    public static function set(House $house): void
    {
        self::$house = $house;
    }

    public static function forget(): void
    {
        self::$house = null;
    }

    public static function get(): ?House
    {
        // Se ainda não foi definida, tenta descobri-la pelo endereço.
        if (self::$house === null) {
            $slug = request()->route()?->parameter('house');

            if (is_string($slug)) {
                self::$house = House::where('slug', $slug)->first();
            }
        }

        return self::$house;
    }

    public static function id(): ?int
    {
        return self::get()?->id;
    }
}
