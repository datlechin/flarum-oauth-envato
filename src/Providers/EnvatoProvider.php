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

use League\OAuth2\Client\Provider\AbstractProvider;
use League\OAuth2\Client\Provider\Exception\IdentityProviderException;
use League\OAuth2\Client\Token\AccessToken;
use League\OAuth2\Client\Tool\BearerAuthorizationTrait;
use Psr\Http\Message\ResponseInterface;

class EnvatoProvider extends AbstractProvider
{
    use BearerAuthorizationTrait;

    public const API_URL = 'https://api.envato.com';

    public function getBaseAuthorizationUrl(): string
    {
        return self::API_URL.'/authorization';
    }

    /**
     * @param array<string, mixed> $params
     */
    public function getBaseAccessTokenUrl(array $params): string
    {
        return self::API_URL.'/token';
    }

    public function getResourceOwnerDetailsUrl(AccessToken $token): string
    {
        return self::API_URL.'/whoami';
    }

    /**
     * @return string[]
     */
    protected function getDefaultScopes(): array
    {
        return [];
    }

    /**
     * @param array<mixed>|string $data
     */
    protected function checkResponse(ResponseInterface $response, $data): void
    {
        if ($response->getStatusCode() < 400) {
            return;
        }

        $message = is_array($data) ? ($data['error_description'] ?? $data['error'] ?? null) : null;

        throw new IdentityProviderException(
            is_string($message) ? $message : $response->getReasonPhrase(),
            $response->getStatusCode(),
            $response
        );
    }

    /**
     * @param array<string, mixed> $response
     */
    protected function createResourceOwner(array $response, AccessToken $token): EnvatoResourceOwner
    {
        if ((new EnvatoResourceOwner($response))->getId() === '') {
            throw new IdentityProviderException('Envato did not return a user ID.', 0, $response);
        }

        // Each of these needs its own permission on the Envato app.
        return new EnvatoResourceOwner($response + [
            'email' => $this->fetch('/v1/market/private/user/email.json', $token)['email'] ?? null,
            'username' => $this->fetch('/v1/market/private/user/username.json', $token)['username'] ?? null,
            'account' => $this->fetch('/v1/market/private/user/account.json', $token)['account'] ?? null,
        ]);
    }

    /**
     * @return array<mixed>
     */
    private function fetch(string $path, AccessToken $token): array
    {
        try {
            $response = $this->getParsedResponse(
                $this->getAuthenticatedRequest(self::METHOD_GET, self::API_URL.$path, $token)
            );
        } catch (IdentityProviderException) {
            return [];
        }

        return is_array($response) ? $response : [];
    }
}
