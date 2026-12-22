<?php

/*
 * This file is part of datlechin/flarum-oauth-envato.
 *
 * Copyright (c) 2023 Ngo Quoc Dat.
 *
 * For the full copyright and license information, please view the LICENSE.md
 * file that was distributed with this source code.
 */

namespace Datlechin\OAuthEnvato\Providers;

use Flarum\Forum\Auth\Registration;
use FoF\OAuth\Provider;
use League\OAuth2\Client\Provider\AbstractProvider;

class Envato extends Provider
{
    public function name(): string
    {
        return 'envato';
    }

    public function link(): string
    {
        return 'https://build.envato.com/my-apps/';
    }

    public function icon(): string
    {
        return 'fas fa-store';
    }

    public function fields(): array
    {
        return [
            'client_id' => 'required',
            'client_secret' => 'required',
        ];
    }

    public function provider(string $redirectUri): AbstractProvider
    {
        return new EnvatoProvider([
            'clientId' => $this->getSetting('client_id'),
            'clientSecret' => $this->getSetting('client_secret'),
            'redirectUri' => $redirectUri,
        ]);
    }

    public function pkceEnabled(): bool
    {
        return false;
    }

    /**
     * Envato does not say whether the email address is verified, so it is
     * only suggested.
     *
     * @param EnvatoResourceOwner $user
     */
    public function suggestions(Registration $registration, mixed $user, string $token): void
    {
        if ($email = $user->getEmail()) {
            $registration->suggestEmail($email);
        }

        if ($username = $user->getUsername()) {
            $registration->suggestUsername($username);
        }

        $registration->setPayload($user->toArray());

        $this->provideAvatar($registration, $this->avatarUrl($user, $token));
    }

    /**
     * @param EnvatoResourceOwner $user
     */
    public function avatarUrl(mixed $user, string $token): ?string
    {
        return $user->getImageUrl();
    }
}
