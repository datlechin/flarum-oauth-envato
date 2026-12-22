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
use PHPUnit\Framework\Attributes\Test;

class SendsTheUserToEnvatoTest extends TestCase
{
    use LogsInWithEnvato;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-oauth', 'datlechin-oauth-envato');
    }

    #[Test]
    public function the_log_in_button_redirects_to_envato(): void
    {
        $this->enableEnvato();

        $response = $this->send($this->request('GET', '/auth/envato'));

        $this->assertSame(302, $response->getStatusCode());

        $location = $response->getHeaderLine('Location');
        $this->assertStringStartsWith('https://api.envato.com/authorization?', $location);

        parse_str((string) parse_url($location, PHP_URL_QUERY), $query);
        $this->assertSame('code', $query['response_type']);
        $this->assertSame('client-id', $query['client_id']);
        $this->assertSame('http://localhost/auth/envato', $query['redirect_uri']);
        $this->assertNotEmpty($query['state']);
        $this->assertArrayNotHasKey('code_challenge', $query);
    }

    #[Test]
    public function the_route_is_not_found_when_it_is_disabled(): void
    {
        $response = $this->send($this->request('GET', '/auth/envato'));

        $this->assertSame(404, $response->getStatusCode());
    }

    #[Test]
    public function the_code_is_exchanged_with_the_client_secret(): void
    {
        $this->enableEnvato();
        $this->fakeEnvato();

        $this->envatoCallback();

        $token = $this->envatoRequests[0];
        $this->assertSame('POST', $token->getMethod());
        $this->assertSame('https://api.envato.com/token', (string) $token->getUri());

        parse_str((string) $token->getBody(), $body);
        $this->assertSame('authorization_code', $body['grant_type']);
        $this->assertSame('auth-code', $body['code']);
        $this->assertSame('client-id', $body['client_id']);
        $this->assertSame('client-secret', $body['client_secret']);

        foreach (array_slice($this->envatoRequests, 1) as $request) {
            $this->assertSame('Bearer access-token', $request->getHeaderLine('Authorization'));
        }
    }
}
