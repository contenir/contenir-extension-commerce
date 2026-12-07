# contenir/contenir-extension-commerce

[![Continuous Integration](https://github.com/contenir/contenir-extension-commerce/actions/workflows/continuous-integration.yml/badge.svg)](https://github.com/contenir/contenir-extension-commerce/actions/workflows/continuous-integration.yml)
[![codecov](https://codecov.io/gh/contenir/contenir-extension-commerce/graph/badge.svg)](https://codecov.io/gh/contenir/contenir-extension-commerce)

The commerce add-on for Contenir CMS: a shop's admin, over
[contenir/contenir-commerce](https://github.com/contenir/contenir-commerce). contenir-commerce holds the rules (items
and variants, money, orders and their lifecycle, shipping); this add-on gives staff the Commerce area to work with
them. A site's public pages use [contenir/contenir-commerce-mezzio](https://github.com/contenir/contenir-commerce-mezzio)
instead.

The package is new and has no release yet. It is the add-on alone so far; the Commerce area and its screens follow.

## Requirements

- PHP 8.3, 8.4 or 8.5
- A CMS that hosts contenir/contenir-extension-api 0.9.7 or later

## Development

The QA toolchain is [contenir/contenir-qa-tools](https://github.com/contenir/contenir-qa-tools).
[Mago](https://mago.carthage.software/) is a standalone binary, installed separately, at the version the CI workflow
names.

```bash
composer check             # everything below
composer cs-check          # mago format --check, mago lint and mago guard
composer static-analysis   # mago analyze
composer test              # unit suite
composer test-integration  # integration suite: the API's add-on conformance checks
composer mutation-test     # Infection
composer boundary          # rewrite mago-boundary.toml after changing require
```

See [contenir-extension/tracking](https://github.com/contenir-extension/tracking#building-an-add-on), the reference
add-on, for how an add-on is laid out, built, tested and released.

## Licence

BSD-3-Clause. See [LICENSE.md](LICENSE.md).
