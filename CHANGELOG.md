# Changelog

All notable changes to this project are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2026-12-22

### Changed

- **Breaking:** Requires Flarum 2.0 and FoF OAuth 2.0.
- The Envato app no longer needs the account profile permission to log in.

### Removed

- **Breaking:** `EnvatoResourceOwner::getName()`, `getFirstName()` and `getLastName()`.
- **Breaking:** `EnvatoProvider::getResourceOwnerEmail()`, `getResourceOwnerUsername()`, `getResourceOwnerWhoAmI()` and their `*Url()` methods.

### Fixed

- Logging in failed with a type error when the app could not read the email address or username.
- When the `/whoami` request failed, the login went ahead with an empty Envato ID instead of failing.
- The "Disable avatars from provider" setting was ignored.

## [0.1.0] - 2023-08-26

Initial release.

[2.0.0]: https://github.com/datlechin/flarum-oauth-envato/compare/0.1.0...v2.0.0
[0.1.0]: https://github.com/datlechin/flarum-oauth-envato/releases/tag/0.1.0
