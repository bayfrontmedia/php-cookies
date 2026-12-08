# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

- `Added` for new features.
- `Changed` for changes in existing functionality.
- `Deprecated` for soon-to-be removed features.
- `Removed` for now removed features.
- `Fixed` for any bug fixes.
- `Security` in case of vulnerabilities

## [2.2.0] - 2026.12.07

### Added

- Added optional `$partitioned` parameter to `set`, `forget` and `forgetAll` 
  for partitioned (CHIPS) cookies (requires PHP 8.5+).
- Added optional `$path`, `$domain`, `$secure`, `$http_only` and `$same_site` parameters to `forgetAll`.
- Added `SAME_SITE_LAX`, `SAME_SITE_STRICT` and `SAME_SITE_NONE` constants.
- Added PHPUnit tests, PHPStan and a GitHub Actions workflow.
- Tested up to PHP v8.5.

### Changed

- `forget` now returns `bool` instead of `void`.
- `set` returns `false` instead of emitting a warning when headers have already been sent.
- SameSite values are case-insensitive and normalized.

### Fixed

- Fixed `set` with the default `$minutes = 0` expiring the cookie immediately instead of at the end of the session.
- Fixed `forgetAll` using cookie values instead of names, and throwing an exception for array cookies.
- Fixed `has` returning `false` for cookies with a value of `"0"` or an empty string.
- Fixed `set` with negative `$minutes` leaving the value in `$_COOKIE`.

### Security

- `set` returns `false` instead of sending cookies which browsers reject: 
  invalid SameSite values, `SameSite=None` without `Secure`, and `__Secure-`/`__Host-` prefixed cookies 
  that don't meet the prefix requirements.
- Deleted cookies now expire at the Unix epoch, which doesn't depend on the server clock.

## [2.1.0] - 2026.01.08

### Added

- Added extra parameters to `forget` method to ensure the cookie is deleted.

## [2.0.2] - 2025.02.03

### Added

- Added path parameter for `forget` method.

## [2.0.1] - 2024.12.23

### Added

- Tested up to PHP v8.4.
- Updated GitHub issue templates.

## [2.0.0] - 2023.01.26

### Added

- Added support for PHP 8.

## [1.1.0] - 2021.03.18

### Added

- Added `same_site` parameter in the `set` method.

## [1.0.1] - 2021.03.18

### Fixed

- Fixed bug in `forget` method where cookies were not being invalidated/removed due to path constraints.

## [1.0.0] - 2020.07.27

### Added

- Initial release.