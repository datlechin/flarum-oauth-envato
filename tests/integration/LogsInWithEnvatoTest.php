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

use Flarum\Testing\integration\RetrievesAuthorizedUsers;
use Flarum\Testing\integration\TestCase;
use Flarum\User\LoginProvider;
use Flarum\User\User;
use PHPUnit\Framework\Attributes\Test;
use Psr\Http\Message\ResponseInterface;

class LogsInWithEnvatoTest extends TestCase
{
    use LogsInWithEnvato;
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-oauth', 'datlechin-oauth-envato');
        $this->enableEnvato();
    }

    #[Test]
    public function a_member_who_signed_up_with_envato_logs_in_again(): void
    {
        $this->fakeEnvato();

        $token = $this->registrationToken($this->envatoCallback());
        $this->assertSame(201, $this->signUp($token, ['username' => 'buyer', 'email' => 'buyer@example.com'])->getStatusCode());

        $response = $this->envatoCallback();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/', $response->getHeaderLine('Location'));
        $this->assertSame('buyer', $this->actorFrom($response));
    }

    #[Test]
    public function an_account_linked_by_the_previous_version_still_logs_in(): void
    {
        $this->prepareDatabase([
            User::class => [$this->normalUser()],
            LoginProvider::class => [
                ['id' => 1, 'user_id' => 2, 'provider' => 'envato', 'identifier' => '1234567', 'created_at' => '2023-01-01 00:00:00'],
            ],
        ]);
        $this->fakeEnvato();

        $response = $this->envatoCallback();

        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('normal', $this->actorFrom($response));
    }

    #[Test]
    public function an_address_already_in_use_asks_to_log_in_and_link_instead(): void
    {
        $this->prepareDatabase([
            User::class => [['id' => 2, 'username' => 'owner', 'email' => 'buyer@example.com', 'is_email_confirmed' => 1]],
        ]);
        $this->fakeEnvato();

        $response = $this->envatoCallback();

        // The address is only suggested, so it must not log in the account that owns it.
        $this->assertSame(302, $response->getStatusCode());
        $this->assertSame('/?_fof_oauth_unverified=envato', $response->getHeaderLine('Location'));
        $this->assertSame(0, LoginProvider::query()->count());
    }

    private function actorFrom(ResponseInterface $response): ?string
    {
        $api = $this->send($this->request('GET', '/api')->withCookieParams($this->cookiesFrom($response)));

        $session = json_decode((string) $api->getBody(), true)['data']['relationships']['actor']['data']['id'] ?? null;

        return $session === null ? null : User::query()->findOrFail($session)->username;
    }
}
