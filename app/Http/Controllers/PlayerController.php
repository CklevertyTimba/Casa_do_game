<?php

namespace App\Http\Controllers;

use App\Models\Player;
use App\Services\ImageService;
use App\Services\PlayerRemovalService;
use App\Support\CurrentHouse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PlayerController extends Controller
{
    public function __construct(
        private ImageService $images,
        private PlayerRemovalService $removal,
    ) {
    }

    public function index(): View
    {
        // Todas as casas têm o jogador "Computador": se faltar, cria-se.
        CurrentHouse::get()?->ensureCpuPlayer();

        $players = Player::withCount(['homeFixtures', 'awayFixtures'])
            ->orderByDesc('is_cpu')
            ->orderBy('name')
            ->get();

        return view('players.index', compact('players'));
    }

    public function create(): View
    {
        return view('players.create', [
            'player' => new Player(['is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $player = Player::create($this->validated($request));
        $this->syncImages($request, $player);

        return redirect()->route('players.index')
            ->with('success', 'Jogador criado com sucesso.');
    }

    public function edit(Player $player): View|RedirectResponse
    {
        if ($player->is_cpu) {
            return $this->cpuLocked();
        }

        return view('players.edit', compact('player'));
    }

    public function update(Request $request, Player $player): RedirectResponse
    {
        if ($player->is_cpu) {
            return $this->cpuLocked();
        }

        $player->update($this->validated($request, $player));
        $this->syncImages($request, $player);

        return redirect()->route('players.index')
            ->with('success', 'Jogador actualizado com sucesso.');
    }

    public function destroy(Player $player): RedirectResponse
    {
        if ($player->is_cpu) {
            return $this->cpuLocked();
        }

        $result = $this->removal->remove($player);

        $message = "{$player->name} foi apagado(a). Deixa de aparecer na classificação e nos jogos novos.";

        if ($result['games_kept'] > 0) {
            $message .= " Os {$result['games_kept']} jogo(s) que fez ficam no histórico e os pontos dos outros jogadores não mudam.";
        }

        if ($result['scheduled_removed'] > 0) {
            $message .= " Foram cancelados {$result['scheduled_removed']} jogo(s) agendados que ainda não tinham sido jogados.";
        }

        return redirect()->route('players.index')->with('success', $message);
    }

    private function cpuLocked(): RedirectResponse
    {
        return redirect()->route('players.index')
            ->with('error', 'O jogador "Computador" é automático: existe em todas as casas e não pode ser editado nem apagado.');
    }

    /**
     * Guarda, substitui ou remove a foto e o logo, conforme o formulário.
     */
    private function syncImages(Request $request, Player $player): void
    {
        $updates = [];

        if ($request->hasFile('photo')) {
            $this->images->delete($player->photo);
            $updates['photo'] = $this->images->storePhoto($request->file('photo'));
        } elseif ($request->boolean('remove_photo')) {
            $this->images->delete($player->photo);
            $updates['photo'] = null;
        }

        if ($request->hasFile('team_logo')) {
            $this->images->delete($player->team_logo);
            $updates['team_logo'] = $this->images->storeLogo($request->file('team_logo'));
        } elseif ($request->boolean('remove_team_logo')) {
            $this->images->delete($player->team_logo);
            $updates['team_logo'] = null;
        }

        if ($updates) {
            $player->update($updates);
        }
    }

    private function validated(Request $request, ?Player $player = null): array
    {
        $data = $request->validate([
            'name' => [
                'required', 'string', 'max:100',
                // Jogadores apagados libertam o nome.
                Rule::unique('players', 'name')
                    ->where('house_id', CurrentHouse::id())
                    ->whereNull('deleted_at')
                    ->ignore($player),
            ],
            'nickname'      => ['nullable', 'string', 'max:50'],
            'favorite_team' => ['nullable', 'string', 'max:100'],
            'photo'         => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:8192'],
            'team_logo'     => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ], [
            'name.required'  => 'O nome é obrigatório.',
            'name.unique'    => 'Já existe um jogador com esse nome.',
            'photo.image'    => 'A foto tem de ser uma imagem (JPG, PNG ou WebP).',
            'photo.mimes'    => 'A foto tem de ser JPG, PNG ou WebP.',
            'photo.max'      => 'A foto não pode ter mais de 8 MB.',
            'photo.uploaded' => 'Não foi possível enviar a foto (ficheiro demasiado grande para o servidor).',
            'team_logo.image'    => 'O logo tem de ser uma imagem (JPG, PNG ou WebP).',
            'team_logo.mimes'    => 'O logo tem de ser JPG, PNG ou WebP.',
            'team_logo.max'      => 'O logo não pode ter mais de 2 MB.',
            'team_logo.uploaded' => 'Não foi possível enviar o logo (ficheiro demasiado grande para o servidor).',
        ]);

        $data = Arr::except($data, ['photo', 'team_logo']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
