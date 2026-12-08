<?php

namespace App\Services;

use App\Exceptions\GoogleAuthException;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

/**
 * Início de sessão com a Google (OAuth 2.0, fluxo "authorization code" com PKCE).
 * Não precisa de nenhum pacote extra: usa o cliente HTTP do próprio Laravel.
 */
class GoogleOAuth
{
    private const AUTH_URL     = 'https://accounts.google.com/o/oauth2/v2/auth';
    private const TOKEN_URL    = 'https://oauth2.googleapis.com/token';
    private const USERINFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public function enabled(): bool
    {
        return filled(config('casa.google.client_id')) && filled(config('casa.google.client_secret'));
    }

    /** Tem de ser IGUAL ao "URI de redirecionamento autorizado" configurado na Google. */
    public function redirectUri(): string
    {
        return route('google.callback');
    }

    public function authorizationUrl(string $state, string $codeChallenge): string
    {
        return self::AUTH_URL . '?' . http_build_query([
            'client_id'             => config('casa.google.client_id'),
            'redirect_uri'          => $this->redirectUri(),
            'response_type'         => 'code',
            'scope'                 => 'openid email profile',
            'state'                 => $state,
            'code_challenge'        => $codeChallenge,
            'code_challenge_method' => 'S256',
            'prompt'                => 'select_account',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /**
     * Troca o código pelo perfil da pessoa.
     *
     * @return array{sub: string, email: string, email_verified: bool, name: string}
     * @throws GoogleAuthException
     */
    public function profile(string $code, string $codeVerifier): array
    {
        try {
            $token = Http::asForm()->timeout(15)->post(self::TOKEN_URL, [
                'code'          => $code,
                'client_id'     => config('casa.google.client_id'),
                'client_secret' => config('casa.google.client_secret'),
                'redirect_uri'  => $this->redirectUri(),
                'grant_type'    => 'authorization_code',
                'code_verifier' => $codeVerifier,
            ]);

            if ($token->failed() || ! $token->json('access_token')) {
                throw new GoogleAuthException('A Google recusou o pedido. Tenta de novo.');
            }

            $info = Http::withToken($token->json('access_token'))->timeout(15)->get(self::USERINFO_URL);
        } catch (ConnectionException $e) {
            throw new GoogleAuthException($this->connectionMessage($e), 0, $e);
        }

        if ($info->failed() || ! $info->json('sub') || ! $info->json('email')) {
            throw new GoogleAuthException('Não foi possível obter os dados da tua conta Google.');
        }

        return [
            'sub'            => (string) $info->json('sub'),
            'email'          => mb_strtolower((string) $info->json('email')),
            'email_verified' => filter_var($info->json('email_verified'), FILTER_VALIDATE_BOOLEAN),
            'name'           => (string) ($info->json('name') ?: $info->json('email')),
        ];
    }

    private function connectionMessage(ConnectionException $e): string
    {
        $message = $e->getMessage();

        if (str_contains($message, 'cURL error 60') || str_contains($message, 'SSL certificate')) {
            return 'Este computador não consegue validar o certificado da Google (erro SSL do PHP). '
                 . 'Define "curl.cainfo" e "openssl.cafile" no php.ini.';
        }

        return 'Não foi possível contactar a Google. Verifica a ligação à internet.';
    }
}
