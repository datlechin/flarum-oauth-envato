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
use PHPUnit\Framework\Attributes\Test;

class ListsEnvatoAsAProviderTest extends TestCase
{
    use LogsInWithEnvato;
    use RetrievesAuthorizedUsers;

    protected function setUp(): void
    {
        parent::setUp();

        $this->extension('fof-oauth', 'datlechin-oauth-envato');
    }

    #[Test]
    public function guests_get_the_log_in_button_when_it_is_enabled(): void
    {
        $this->enableEnvato();

        $this->assertContains(['name' => 'envato', 'icon' => 'fas fa-store', 'priority' => 0, 'label' => null], $this->forumProviders());
    }

    #[Test]
    public function guests_get_no_log_in_button_when_it_is_disabled(): void
    {
        $this->assertNotContains('envato', array_column($this->forumProviders(), 'name'));
    }

    #[Test]
    public function the_admin_page_gets_the_settings_fields(): void
    {
        $response = $this->send($this->request('GET', '/admin', ['authenticatedAs' => 1]));

        $this->assertSame(200, $response->getStatusCode());

        preg_match('/"fof-oauth":(\[\{.*?\}\])/', (string) $response->getBody(), $matches);
        $providers = json_decode($matches[1] ?? '[]', true);

        $this->assertContains([
            'name' => 'envato',
            'icon' => 'fas fa-store',
            'link' => 'https://build.envato.com/my-apps/',
            'fields' => ['client_id' => 'required', 'client_secret' => 'required'],
        ], $providers);
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function forumProviders(): array
    {
        $response = $this->send($this->request('GET', '/api'));

        $this->assertSame(200, $response->getStatusCode());

        return json_decode((string) $response->getBody(), true)['data']['attributes']['fof-oauth'];
    }
}
