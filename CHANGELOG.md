# Changelog

All notable changes to this project are documented here ([Keep a Changelog](https://keepachangelog.com), [SemVer](https://semver.org)).

## [0.1.2] - 2026-12-27

### Fixed
- Package description and README listed an Upmind module that does not exist.

## [0.1.1] - 2026-12-27

### Changed
- `hitechcloud/sdk` now comes from Packagist (no path repository needed); `composer require hitechcloud/reseller` works.
- Release workflow registers/updates the package on Packagist.

## [0.1.0] - 2026-12-27

### Added
- First release: Config, Api (SDK wrapper), Provisioner, Registrar, Catalog + Markup, ServiceActions, 10 service groups.
- Unit tests with a mock HTTP handler.
