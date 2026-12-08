<?php

namespace App\Http\Controllers;

use App\Support\Icons;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class IconController extends Controller
{
    public function index(): View
    {
        $slots = [];

        foreach (Icons::SLOTS as $name => $slot) {
            $slots[] = $slot + ['name' => $name, 'url' => Icons::url($name)];
        }

        return view('icons.index', compact('slots'));
    }

    public function update(Request $request, string $name): RedirectResponse
    {
        abort_unless(isset(Icons::SLOTS[$name]), 404);

        $dir = Icons::dir();
        abort_unless($dir, 404);

        $request->validate([
            'icon' => ['required', 'file', 'max:1024', 'mimes:png,jpg,jpeg,webp,svg'],
        ], [
            'icon.required' => 'Escolhe um ficheiro.',
            'icon.mimes'    => 'O ícone tem de ser PNG, SVG, WebP ou JPG.',
            'icon.max'      => 'O ícone não pode ter mais de 1 MB.',
            'icon.uploaded' => 'Não foi possível enviar o ficheiro.',
        ]);

        $this->removeFiles($dir, $name);

        $file = $request->file('icon');
        $ext  = strtolower($file->getClientOriginalExtension());
        $ext  = in_array($ext, Icons::EXTENSIONS, true) ? $ext : 'png';

        File::ensureDirectoryExists($dir);
        $file->move($dir, "{$name}.{$ext}");

        return redirect()->route('icons.index')
            ->with('success', 'Ícone "' . Icons::SLOTS[$name]['label'] . '" actualizado.');
    }

    public function destroy(string $name): RedirectResponse
    {
        abort_unless(isset(Icons::SLOTS[$name]), 404);

        $dir = Icons::dir();
        abort_unless($dir, 404);

        $this->removeFiles($dir, $name);

        return redirect()->route('icons.index')
            ->with('success', 'Ícone "' . Icons::SLOTS[$name]['label'] . '" reposto (volta a usar o emoji).');
    }

    private function removeFiles(string $dir, string $name): void
    {
        foreach (Icons::EXTENSIONS as $ext) {
            File::delete("{$dir}/{$name}.{$ext}");
        }
    }
}
