# Log in with Envato

[![License](https://img.shields.io/badge/license-MIT-blue.svg)](LICENSE.md) [![Latest Stable Version](https://img.shields.io/packagist/v/datlechin/flarum-oauth-envato.svg)](https://packagist.org/packages/datlechin/flarum-oauth-envato) [![Total Downloads](https://img.shields.io/packagist/dt/datlechin/flarum-oauth-envato.svg)](https://packagist.org/packages/datlechin/flarum-oauth-envato) [![Sponsor](https://img.shields.io/github/sponsors/datlechin?logo=githubsponsors&label=Sponsor)](https://github.com/sponsors/datlechin)

A [Flarum](https://flarum.org) extension. Adds Envato as a log in provider to [FoF OAuth](https://github.com/FriendsOfFlarum/oauth).

## Features

- A "Log In with Envato" button in the log in and sign up modals.
- New members get their Envato username, email address and avatar filled in when they sign up.
- Members can link Envato to an existing account from their security settings.

## Installation

Requires Flarum 2.0 and FoF OAuth 2.0.

```sh
composer require datlechin/flarum-oauth-envato:"*"
```

## Updating

```sh
composer update datlechin/flarum-oauth-envato:"*"
php flarum cache:clear
```

## Settings

1. Create an app at [build.envato.com/my-apps](https://build.envato.com/my-apps/). Set its confirmation URL to `https://your-forum.example/auth/envato`, and give it the permissions to view the username, email address and account profile details.
2. In the admin, open **FoF OAuth**, enable Envato and enter the client ID and client secret.

Envato does not say whether an email address is verified, so new members confirm theirs by email. If a forum account already uses the address, the member is asked to log in and link Envato instead.

## Sponsors

If this extension is useful to you, you can sponsor the work via [GitHub Sponsors](https://github.com/sponsors/datlechin) or [Buy Me a Coffee](https://buymeacoffee.com/ngoquocdat).

## Links

- [Packagist](https://packagist.org/packages/datlechin/flarum-oauth-envato)
- [GitHub](https://github.com/datlechin/flarum-oauth-envato)
- [Discuss](https://discuss.flarum.org/d/33285)
