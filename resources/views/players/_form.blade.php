@if ($errors->any())
    <div class="alert alert-danger">
        <ul class="mb-0">
            @foreach ($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div class="mb-3">
    <label for="name" class="form-label">Nome *</label>
    <input type="text" id="name" name="name" class="form-control"
           value="{{ old('name', $player->name) }}" required>
</div>

<div class="mb-3">
    <label for="nickname" class="form-label">Alcunha</label>
    <input type="text" id="nickname" name="nickname" class="form-control"
           value="{{ old('nickname', $player->nickname) }}">
</div>

{{-- Foto do jogador --}}
<div class="mb-3">
    <label for="photo" class="form-label">Foto do jogador</label>
    <div class="d-flex align-items-center gap-3">
        <div id="photo-preview">
            <x-avatar :src="$player->photo_url" :name="$player->name ?: '?'" :size="96" />
        </div>
        <div class="flex-grow-1">
            <input type="file" id="photo" name="photo" class="form-control"
                   accept="image/png,image/jpeg,image/webp"
                   data-preview="#photo-preview" data-preview-class="avatar avatar-lg">
            <div class="form-text">JPG, PNG ou WEBP, até 8 MB. É recortada em quadrado e reduzida automaticamente.</div>
            @if ($player->photo)
                <div class="form-check mt-2">
                    <input type="checkbox" id="remove_photo" name="remove_photo" value="1" class="form-check-input">
                    <label for="remove_photo" class="form-check-label">Remover a foto actual</label>
                </div>
            @endif
        </div>
    </div>
</div>

{{-- Equipa --}}
<div class="mb-3">
    <label for="favorite_team" class="form-label">Equipa</label>
    <input type="text" id="favorite_team" name="favorite_team" class="form-control"
           value="{{ old('favorite_team', $player->favorite_team) }}">
</div>

<div class="mb-3">
    <label for="team_logo" class="form-label">Logo da equipa</label>
    <div class="d-flex align-items-center gap-3">
        <div id="logo-preview" style="min-width: 64px;">
            <x-team-logo :src="$player->team_logo_url" :name="$player->favorite_team ?? ''" :size="64" />
        </div>
        <div class="flex-grow-1">
            <input type="file" id="team_logo" name="team_logo" class="form-control"
                   accept="image/png,image/jpeg,image/webp"
                   data-preview="#logo-preview" data-preview-class="team-logo team-logo-lg">
            <div class="form-text">PNG com fundo transparente fica melhor. Até 2 MB.</div>
            @if ($player->team_logo)
                <div class="form-check mt-2">
                    <input type="checkbox" id="remove_team_logo" name="remove_team_logo" value="1" class="form-check-input">
                    <label for="remove_team_logo" class="form-check-label">Remover o logo actual</label>
                </div>
            @endif
        </div>
    </div>
</div>

<div class="form-check mb-4">
    <input type="hidden" name="is_active" value="0">
    <input type="checkbox" id="is_active" name="is_active" value="1" class="form-check-input"
           {{ old('is_active', $player->is_active) ? 'checked' : '' }}>
    <label for="is_active" class="form-check-label">Jogador activo</label>
</div>

<div class="d-grid d-sm-flex gap-2">
    <button type="submit" class="btn btn-primary">{{ $submitLabel }}</button>
    <a href="{{ route('players.index') }}" class="btn btn-outline-secondary">Cancelar</a>
</div>

<script>
    // Mostra logo a imagem escolhida, antes de guardar
    document.querySelectorAll('input[type=file][data-preview]').forEach(function (input) {
        input.addEventListener('change', function () {
            var box = document.querySelector(input.dataset.preview);
            var file = input.files[0];
            if (!box || !file) return;
            var img = document.createElement('img');
            img.src = URL.createObjectURL(file);
            img.className = input.dataset.previewClass;
            img.alt = '';
            box.replaceChildren(img);
        });
    });
</script>
