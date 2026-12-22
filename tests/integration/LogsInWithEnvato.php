<?php

/*
 * This file is part of datlechin/flarum-oauth-envato.
 *
 * Copyright (c) 2023 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\OAuthEnvato\Tests\integration;

use Datlechin\OAuthEnvato\Providers\Envato;
use Dflydev\FigCookies\SetCookies;
use Flarum\Settings\SettingsRepositoryInterface;
use GuzzleHttp\Client;
use GuzzleHttp\ClientInterface;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Promise\Create;
use GuzzleHttp\Promise\PromiseInterface;
use GuzzleHttp\Psr7\Response;
use League\OAuth2\Client\Provider\AbstractProvider;
use Psr\Http\Message\RequestInterface;
use Psr\Http\Message\ResponseInterface;

/**
 * Runs the redirect and callback round trip against a fake Envato API.
 */
trait LogsInWithEnvato
{
    /** @var array<string, array{int, array<mixed>}> */
    protected array $envatoResponses = [];

    /** @var list<RequestInterface> */
    protected array $envatoRequests = [];

    protected function enableEnvato(): void
    {
        $this->setting('fof-oauth.envato', '1');
        $this->setting('fof-oauth.envato.client_id', 'client-id');
        $this->setting('fof-oauth.envato.client_secret', 'client-secret');
    }

    /**
     * Answer Envato API requests by path. `$responses` replaces the defaults.
     *
     * @param array<string, array{int, array<mixed>}> $responses
     */
    protected function fakeEnvato(array $responses = []): void
    {
        $this->envatoResponses = $responses + [
            '/token' => [200, ['access_token' => 'access-token', 'token_type' => 'bearer', 'expires_in' => 3600]],
            '/whoami' => [200, ['userId' => 1234567, 'scopes' => ['default', 'user:username', 'user:email', 'user:account']]],
            '/v1/market/private/user/email.json' => [200, ['email' => 'buyer@example.com']],
            '/v1/market/private/user/username.json' => [200, ['username' => 'buyer']],
            '/v1/market/private/user/account.json' => [200, ['account' => [
                'image' => 'https://avatars.example.invalid/buyer.jpg',
                'firstname' => 'Test',
                'surname' => 'Buyer',
            ]]],
        ];

        $handler = function (RequestInterface $request): PromiseInterface {
            $this->envatoRequests[] = $request;

            [$status, $body] = $this->envatoResponses[$request->getUri()->getPath()] ?? [404, ['error' => 'not_found']];

            return Create::promiseFor(new Response($status, ['Content-Type' => 'application/json'], (string) json_encode($body)));
        };

        $container = $this->app()->getContainer();

        $container->instance(Envato::class, new class($container->make(SettingsRepositoryInterface::class), new Client(['handler' => HandlerStack::create($handler)])) extends Envato {
            public function __construct(SettingsRepositoryInterface $settings, private ClientInterface $http)
            {
                parent::__construct($settings);
            }

            public function provider(string $redirectUri): AbstractProvider
            {
                return parent::provider($redirectUri)->setHttpClient($this->http);
            }
        });
    }

    /**
     * Go to Envato and come back with a code, as a guest or as `$actorId`.
     *
     * @param array<string, string|int> $query
     */
    protected function envatoCallback(array $query = [], ?int $actorId = null): ResponseInterface
    {
        $init = $this->request('GET', '/auth/envato')->withQueryParams($query + ['returnTo' => '/']);

        if ($actorId !== null) {
            $init = $this->requestAsUser($init, $actorId);
        }

        $redirect = $this->send($init);

        $this->assertSame(302, $redirect->getStatusCode(), (string) $redirect->getBody());

        parse_str((string) parse_url($redirect->getHeaderLine('Location'), PHP_URL_QUERY), $params);

        return $this->send(
            $this->request('GET', '/auth/envato')
                ->withQueryParams(['code' => 'auth-code', 'state' => $params['state'] ?? ''])
                ->withCookieParams(array_merge($init->getCookieParams(), $this->cookiesFrom($redirect)))
        );
    }

    /**
     * The registration token that the callback hands to the sign up modal.
     */
    protected function registrationToken(ResponseInterface $callback): string
    {
        $this->assertSame(302, $callback->getStatusCode(), (string) $callback->getBody());

        parse_str((string) parse_url($callback->getHeaderLine('Location'), PHP_URL_QUERY), $params);

        $this->assertIsString($params['_flarum_auth'] ?? null, $callback->getHeaderLine('Location'));

        return $params['_flarum_auth'];
    }

    /**
     * Finish signing up the way the sign up modal does: with the session and
     * CSRF token of the forum page it opened on.
     *
     * @param array<string, string> $attributes
     */
    protected function signUp(string $token, array $attributes): ResponseInterface
    {
        $page = $this->send($this->request('GET', '/?_flarum_auth='.$token));

        preg_match('/"csrfToken":"([^"]+)"/', (string) $page->getBody(), $csrf);

        return $this->send(
            $this->request('POST', '/api/users', [
                'json' => ['data' => ['type' => 'users', 'attributes' => ['token' => $token] + $attributes]],
            ])
                ->withCookieParams($this->cookiesFrom($page))
                ->withHeader('X-CSRF-Token', $csrf[1] ?? '')
        );
    }

    /**
     * @return array<string, string>
     */
    protected function cookiesFrom(ResponseInterface $response): array
    {
        $cookies = [];

        foreach (SetCookies::fromResponse($response)->getAll() as $cookie) {
            $cookies[$cookie->getName()] = (string) $cookie->getValue();
        }

        return $cookies;
    }
}
