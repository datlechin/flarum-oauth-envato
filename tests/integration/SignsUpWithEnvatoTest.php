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

use Flarum\Testing\integration\TestCase;
use Flarum\User\RegistrationToken;
use Flarum\User\User;
use PHPUnit\Framework\Attributes\Test;

class SignsUpWithEnvatoTest extends TestCase
{
    use LogsInWithEnvato;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-oauth', 'datlechin-oauth-envato');
        $this->enableEnvato();
    }

    #[Test]
    public function a_new_member_signs_up_with_their_envato_account(): void
    {
        $this->fakeEnvato();

        $token = $this->registrationToken($this->envatoCallback());

        $this->assertSame(
            ['username' => 'buyer', 'email' => 'buyer@example.com', 'provided' => ['avatar_url']],
            $this->resolveToken($token)
        );

        $response = $this->signUp($token, ['username' => 'buyer', 'email' => 'buyer@example.com']);

        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());

        $user = User::query()->where('username', 'buyer')->firstOrFail();
        $this->assertSame([['envato', '1234567']], $user->loginProviders()->get(['provider', 'identifier'])->map(fn ($p) => [$p->provider, $p->identifier])->all());
        // Envato does not say whether the address is verified.
        $this->assertFalse((bool) $user->is_email_confirmed);
    }

    #[Test]
    public function the_sign_up_form_is_left_empty_when_the_app_may_only_read_the_user_id(): void
    {
        $this->fakeEnvato([
            '/v1/market/private/user/email.json' => [403, ['error' => 'forbidden']],
            '/v1/market/private/user/username.json' => [403, ['error' => 'forbidden']],
            '/v1/market/private/user/account.json' => [403, ['error' => 'forbidden']],
        ]);

        $token = $this->registrationToken($this->envatoCallback());

        $this->assertSame(['username' => null, 'email' => null, 'provided' => []], $this->resolveToken($token));

        $response = $this->signUp($token, ['username' => 'typed', 'email' => 'typed@example.com']);

        $this->assertSame(201, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame('1234567', User::query()->where('username', 'typed')->firstOrFail()->loginProviders()->value('identifier'));
    }

    #[Test]
    public function no_avatar_is_taken_when_avatars_are_disabled(): void
    {
        $this->setting('fof-oauth.disable_avatars', '1');
        $this->fakeEnvato();

        $token = $this->registrationToken($this->envatoCallback());

        $this->assertSame([], $this->resolveToken($token)['provided']);
    }

    #[Test]
    public function a_response_without_a_user_id_is_refused(): void
    {
        $this->fakeEnvato(['/whoami' => [200, ['scopes' => ['default']]]]);

        $response = $this->envatoCallback();

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame(0, RegistrationToken::query()->count());
    }

    #[Test]
    public function a_failed_token_exchange_is_refused(): void
    {
        $this->fakeEnvato(['/token' => [400, ['error' => 'invalid_grant', 'error_description' => 'Invalid code']]]);

        $response = $this->envatoCallback();

        $this->assertSame(401, $response->getStatusCode());
        $this->assertSame(0, RegistrationToken::query()->count());
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveToken(string $token): array
    {
        $response = $this->send($this->request('POST', '/api/registration-token', ['json' => ['token' => $token]]));

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        return json_decode((string) $response->getBody(), true);
    }
}
