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
use Flarum\User\User;
use PHPUnit\Framework\Attributes\Test;

class LinksAnEnvatoAccountTest extends TestCase
{
    use LogsInWithEnvato;
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-oauth', 'datlechin-oauth-envato');
        $this->enableEnvato();
        $this->prepareDatabase([
            User::class => [$this->normalUser()],
        ]);
    }

    #[Test]
    public function a_member_links_envato_from_their_settings(): void
    {
        $this->assertFalse($this->linkedAccount()['attributes']['linked']);

        $this->fakeEnvato(['/v1/market/private/user/account.json' => [403, ['error' => 'forbidden']]]);

        $response = $this->envatoCallback(['linkTo' => 2, 'returnTo' => '/settings'], 2);

        $this->assertSame(302, $response->getStatusCode(), (string) $response->getBody());
        $this->assertSame('/settings?_flarum_linked=envato', $response->getHeaderLine('Location'));

        $account = $this->linkedAccount();
        $this->assertTrue($account['attributes']['linked']);
        $this->assertSame('1234567', $account['attributes']['identifier']);
    }

    /**
     * @return array<string, mixed>
     */
    private function linkedAccount(): array
    {
        $response = $this->send($this->request('GET', '/api/linked-accounts', ['authenticatedAs' => 2]));

        $this->assertSame(200, $response->getStatusCode(), (string) $response->getBody());

        foreach (json_decode((string) $response->getBody(), true)['data'] as $account) {
            if ($account['attributes']['name'] === 'envato') {
                return $account;
            }
        }

        $this->fail('Envato is not in the linked accounts list.');
    }
}
