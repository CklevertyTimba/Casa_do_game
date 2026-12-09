<?php

use App\Http\Controllers\AccountController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EmailVerificationController;
use App\Http\Controllers\FixtureController;
use App\Http\Controllers\GoogleAuthController;
use App\Http\Controllers\HouseSettingsController;
use App\Http\Controllers\IconController;
use App\Http\Controllers\InvitationController;
use App\Http\Controllers\PasswordResetController;
use App\Http\Controllers\PlatformAdminController;
use App\Http\Controllers\PlatformController;
use App\Http\Controllers\PlatformSetupController;
use App\Http\Controllers\PlayerHistoryController;
use App\Http\Controllers\PlayerController;
use App\Http\Controllers\RegisterController;
use App\Http\Controllers\SeasonController;
use App\Http\Controllers\StandingsController;
use App\Http\Controllers\StandingsExportController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TvController;
use App\Http\Middleware\EnsureHouseAdmin;
use App\Http\Middleware\EnsureHouseOwner;
use App\Http\Middleware\EnsureNoPlatformAdmin;
use App\Http\Middleware\EnsurePlatformAdmin;
use App\Http\Middleware\RedirectIfAuthenticatedToHome;
use App\Http\Middleware\SetCurrentHouse;
use App\Http\Middleware\TrackPresence;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Plataforma (fora de qualquer casa de jogo)
|--------------------------------------------------------------------------
*/
Route::get('/', [PlatformController::class, 'home'])->name('home');

Route::middleware(RedirectIfAuthenticatedToHome::class)->group(function () {
    Route::get('login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('login', [AuthController::class, 'login'])->middleware('throttle:5,1');

    Route::get('registar', [RegisterController::class, 'show'])->name('register');
    Route::post('registar', [RegisterController::class, 'store'])->middleware('throttle:6,1');

    // Repor a palavra-passe com um código de 6 números enviado por email
    Route::get('esqueci-a-senha', [PasswordResetController::class, 'request'])->name('password.request');
    Route::post('esqueci-a-senha', [PasswordResetController::class, 'email'])->middleware('throttle:5,1')->name('password.email');
    Route::get('esqueci-a-senha/codigo', [PasswordResetController::class, 'code'])->name('password.code');
    Route::post('esqueci-a-senha/codigo', [PasswordResetController::class, 'verify'])->middleware('throttle:10,1')->name('password.verify');
    Route::post('esqueci-a-senha/reenviar', [PasswordResetController::class, 'resend'])->middleware('throttle:5,1')->name('password.resend');
    Route::get('nova-senha', [PasswordResetController::class, 'newPassword'])->name('password.new');
    Route::post('nova-senha', [PasswordResetController::class, 'update'])->middleware('throttle:5,1')->name('password.update');

    // Links antigos de recuperação (versão anterior) levam ao início do processo
    Route::redirect('repor-senha/{token}', '/esqueci-a-senha')->name('password.reset');

    // Entrar / registar com a Google
    Route::get('auth/google', [GoogleAuthController::class, 'redirect'])->name('google.redirect');
    Route::get('auth/google/callback', [GoogleAuthController::class, 'callback'])->name('google.callback');
    Route::get('registar/google', [GoogleAuthController::class, 'complete'])->name('google.complete');
    Route::post('registar/google', [GoogleAuthController::class, 'store'])->middleware('throttle:6,1')->name('google.store');

    // Aceitar o convite para administrar uma casa
    Route::get('convite/{token}', [InvitationController::class, 'show'])->name('invitation.show');
    Route::post('convite/{token}', [InvitationController::class, 'accept'])->middleware('throttle:6,1')->name('invitation.accept');
});

// Configuração inicial: cria o ÚNICO administrador da plataforma.
// Protegida por uma chave do .env e só existe enquanto não houver administrador (depois, 404).
Route::middleware([RedirectIfAuthenticatedToHome::class, EnsureNoPlatformAdmin::class])->group(function () {
    Route::get('configurar-plataforma', [PlatformSetupController::class, 'show'])->name('platform.setup');
    Route::post('configurar-plataforma', [PlatformSetupController::class, 'store'])->middleware('throttle:5,1');
});

Route::middleware('auth')->group(function () {
    Route::post('logout', [AuthController::class, 'logout'])->name('logout');

    Route::get('confirmar-email', [EmailVerificationController::class, 'notice'])->name('verification.notice');
    Route::post('confirmar-email/reenviar', [EmailVerificationController::class, 'send'])
        ->middleware('throttle:3,1')
        ->name('verification.send');
    Route::post('confirmar-email/corrigir', [EmailVerificationController::class, 'change'])
        ->middleware('throttle:5,1')
        ->name('verification.change');

    Route::get('conta', [AccountController::class, 'show'])->name('account.show');
    Route::put('conta/email', [AccountController::class, 'updateEmail'])->middleware('throttle:5,1')->name('account.email');
    Route::put('conta/palavra-passe', [AccountController::class, 'updatePassword'])->middleware('throttle:5,1')->name('account.password');
});

// O link que chega por email (assinado, por isso não precisa de sessão iniciada)
Route::get('confirmar-email/{id}/{hash}', [EmailVerificationController::class, 'verify'])
    ->middleware(['signed', 'throttle:6,1'])
    ->whereNumber('id')
    ->name('verification.verify');

// O link que chega ao NOVO email quando alguém muda de email (assinado)
Route::get('conta/email/{id}/{hash}', [AccountController::class, 'confirmEmail'])
    ->middleware(['signed', 'throttle:6,1'])
    ->whereNumber('id')
    ->name('account.email.confirm');

/*
|--------------------------------------------------------------------------
| Administração da plataforma: só contas marcadas como administrador da plataforma
|--------------------------------------------------------------------------
*/
Route::prefix('plataforma')
    ->middleware(['auth', EnsurePlatformAdmin::class])
    ->group(function () {
        Route::get('/', [PlatformAdminController::class, 'index'])->name('platform.houses');
        Route::get('ao-vivo', [PlatformAdminController::class, 'live'])->name('platform.live');
        Route::post('casas/{casa}/suspender', [PlatformAdminController::class, 'suspend'])->whereNumber('casa')->name('platform.suspend');
        Route::post('casas/{casa}/reactivar', [PlatformAdminController::class, 'reactivate'])->whereNumber('casa')->name('platform.reactivate');
        Route::delete('casas/{casa}', [PlatformAdminController::class, 'destroy'])->whereNumber('casa')->name('platform.destroy');
    });

/*
|--------------------------------------------------------------------------
| Cada casa de jogo vive em /c/{casa}
|--------------------------------------------------------------------------
*/
Route::prefix('c/{house}')
    ->where(['house' => '[a-z0-9\-]+'])
    ->middleware([SetCurrentHouse::class, TrackPresence::class])
    ->group(function () {

        // ---- Páginas públicas: qualquer pessoa com o link da casa pode VER ----
        Route::get('/', [DashboardController::class, 'index'])->name('dashboard');
        Route::get('standings', [StandingsController::class, 'index'])->name('standings.index');
        Route::get('standings/players/{player}', [PlayerHistoryController::class, 'show'])
            ->whereNumber('player')
            ->withTrashed()
            ->name('standings.player');

        Route::get('tv', [TvController::class, 'ranking'])->name('tv.ranking');
        Route::get('tv/data', [TvController::class, 'data'])->name('tv.data');

        Route::get('fixtures', [FixtureController::class, 'index'])->name('fixtures.index');
        Route::get('seasons', [SeasonController::class, 'index'])->name('seasons.index');
        Route::get('seasons/{season}', [SeasonController::class, 'show'])
            ->whereNumber('season')
            ->name('seasons.show');

        // ---- Área de gestão: administradores DESTA casa (com email confirmado) ----
        Route::middleware(['auth', EnsureHouseAdmin::class])->group(function () {
            Route::resource('players', PlayerController::class)->except('show');
            Route::get('standings/export', [StandingsExportController::class, 'show'])->name('standings.export');

            Route::resource('seasons', SeasonController::class)->except(['index', 'show']);
            Route::post('seasons/{season}/activate', [SeasonController::class, 'activate'])->name('seasons.activate');
            Route::post('seasons/{season}/close', [SeasonController::class, 'close'])->name('seasons.close');
            Route::post('seasons/{season}/reopen', [SeasonController::class, 'reopen'])->name('seasons.reopen');
            Route::post('seasons/{season}/regular/end', [SeasonController::class, 'endRegular'])->name('seasons.regular.end');
            Route::post('seasons/{season}/regular/reopen', [SeasonController::class, 'reopenRegular'])->name('seasons.regular.reopen');
            Route::post('seasons/{season}/playoffs/draw', [SeasonController::class, 'drawPlayoffs'])->name('seasons.playoffs.draw');

            Route::resource('fixtures', FixtureController::class)->except(['index', 'show']);

            Route::get('settings/icons', [IconController::class, 'index'])->name('icons.index');
            Route::post('settings/icons/{name}', [IconController::class, 'update'])->name('icons.update');
            Route::delete('settings/icons/{name}', [IconController::class, 'destroy'])->name('icons.destroy');

            // ---- Só o DONO da casa: equipa e definições ----
            Route::middleware(EnsureHouseOwner::class)->group(function () {
                Route::get('team', [TeamController::class, 'index'])->name('team.index');
                Route::post('team/invitations', [TeamController::class, 'invite'])->name('team.invite');
                Route::delete('team/invitations/{invitation}', [TeamController::class, 'revoke'])->whereNumber('invitation')->name('team.invitations.destroy');
                Route::delete('team/members/{member}', [TeamController::class, 'remove'])->whereNumber('member')->name('team.members.destroy');

                Route::get('settings/house', [HouseSettingsController::class, 'edit'])->name('house.edit');
                Route::put('settings/house', [HouseSettingsController::class, 'update'])->name('house.update');

                Route::post('seasons/{season}/playoffs/redraw', [SeasonController::class, 'redrawPlayoffs'])->name('seasons.playoffs.redraw');
                Route::post('seasons/{season}/playoffs/cancel', [SeasonController::class, 'cancelPlayoffs'])->name('seasons.playoffs.cancel');
            });
        });
    });

// Páginas legais (públicas)
Route::view('termos', 'legal.terms')->name('legal.terms');
Route::view('privacidade', 'legal.privacy')->name('legal.privacy');
