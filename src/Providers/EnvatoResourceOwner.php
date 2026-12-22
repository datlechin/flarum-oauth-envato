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

use League\OAuth2\Client\Provider\ResourceOwnerInterface;

class EnvatoResourceOwner implements ResourceOwnerInterface
{
    /**
     * @param array<string, mixed> $response The `/whoami` response, with
     *                                        `email`, `username` and `account` added
     */
    public function __construct(
        protected array $response
    ) {
    }

    public function getId(): string
    {
        $id = $this->response['userId'] ?? null;

        return is_scalar($id) ? (string) $id : '';
    }

    public function getEmail(): ?string
    {
        return $this->string($this->response['email'] ?? null);
    }

    public function getUsername(): ?string
    {
        return $this->string($this->response['username'] ?? null);
    }

    public function getImageUrl(): ?string
    {
        $account = $this->response['account'] ?? null;

        return is_array($account) ? $this->string($account['image'] ?? null) : null;
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return $this->response;
    }

    private function string(mixed $value): ?string
    {
        return is_string($value) && $value !== '' ? $value : null;
    }
}
