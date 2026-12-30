<p align="center"><img src="docs/presentation/images/banner-en.png" alt="HiTechCloud Reseller for PHP: Order, renew and manage HiTechCloud services from your own billing system"></p>

# HiTechCloud Reseller for PHP

**English** · [Tiếng Việt](README.vi.md)

PHP library behind the HiTechCloud reseller modules for Blesta, FOSSBilling, Paymenter and ClientExec. It lets a reseller sell services of [my.hitechcloud.vn](https://my.hitechcloud.vn) under their own brand through the public User API. Module developers use it directly to connect another billing platform. It needs PHP 8.1 or newer, a reseller account and an API token; HTTP work is done by [`hitechcloud/sdk`](https://github.com/hitechcloudvn/hitechcloud-sdk).

**Showcase**: [features, flow, components](docs/presentation/SHOWCASE.md) · **Overview deck**: [PowerPoint](docs/presentation/hitechcloud-reseller-php-en.pptx), [PDF](docs/presentation/hitechcloud-reseller-php-en.pdf)

<p align="center"><img src="docs/presentation/images/features-en.png" alt="What a module gets: Service life cycle; Domains; Catalogue and prices; 10 service groups; Client actions; OTE"></p>

## How it works

<p align="center"><img src="docs/presentation/images/flow-en.png" alt="Order → Provision → Pay → Report"></p>

## Classes

[![CI](https://github.com/hitechcloudvn/hitechcloud-reseller-php/actions/workflows/ci.yml/badge.svg)](https://github.com/hitechcloudvn/hitechcloud-reseller-php/actions/workflows/ci.yml)
[![Packagist](https://img.shields.io/packagist/v/hitechcloud/reseller)](https://packagist.org/packages/hitechcloud/reseller)
[![License](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

| Class | Purpose |
|---|---|
| `Config` | Environment (`production` = `https://api.hitechcloud.vn/api`, `ote` = `https://ote.hitechcloud.vn/api`), token, payment behaviour |
| `Api` | One error type (`ApiException`), detects `{"error": [...]}` bodies returned with HTTP 200 |
| `Provisioning\Provisioner` | Lifecycle of one service: order, renew, cancel, terminate, change package/cycle, suspend/unsuspend per group |
| `Domain\Registrar` | Domain lookup, register, transfer, renew, nameservers, EPP code, lock, ID protection, contacts, DNS records |
| `Catalog\Catalog`, `Catalog\Markup` | Read the categories/products of a group and compute selling prices (multiplier + fixed + rounding) |
| `Actions\ServiceActions` | Client-area actions per group, each one real User API call |
| `Group\GroupRegistry` | The 10 groups and their product categories |

## Install

```bash
composer require hitechcloud/reseller
```

The package and its dependency `hitechcloud/sdk` are on Packagist; a release zip of a platform module also bundles everything.

## Usage

```php
use HiTechCloud\Reseller\{Api, Config};
use HiTechCloud\Reseller\Group\GroupRegistry;
use HiTechCloud\Reseller\Provisioning\Provisioner;

$api = new Api(Config::fromArray(['environment' => 'ote', 'token' => getenv('HITECHCLOUD_TOKEN')]));
$p = new Provisioner($api, GroupRegistry::get('cloudserver'));
$order = $p->create(3028, 'm', 'vm1.example.com', ['3656' => ['21223' => 1]]);
echo $order->firstItemId(), ' paid: ', var_export($order->invoicePaid, true);
```

## Test on OTE first

OTE (`https://ote.hitechcloud.vn/api`) signs you in with your own my.hitechcloud.vn account; reads return your real data, every write (order, payment, renewal, cancellation, DNS…) is simulated in a private sandbox and never touches your account. Some endpoints (for example VM power actions) answer `501 ote_not_simulated` there; the engine reports that error as is.

## Service groups

Same group slugs as the WHMCS / HostBill reseller modules:

| Slug | Products | Suspension |
|---|---|---|
| `cloudserver` | Cloud Server 2026, AMD EPYC, Cloud VDS, OpenClaw, Hermes Agent, VMware, Private Cloud, pay-as-you-go VPS | Suspends / unsuspends every VM of the service (`POST /service/{id}/vms/{vm}/suspend` or `/unsuspend`). |
| `gpu` | GPU Instance, NVIDIA B300/DGX B200/DGX H100/DGX Spark, GPU Clusters, AI Platform | Suspends / unsuspends every VM of the service (`POST /service/{id}/vms/{vm}/suspend` or `/unsuspend`). |
| `dedicated` | Dedicated Server VN/VX1/Singapore, Bare Metal GPU, Colocation | Powers the server off / on (`POST /service/{id}/poweroff` or `/poweron`). |
| `storage` | vStorage, Cloud Object Storage (S3), Enterprise File Storage, HA-NAS, Cloud Backup | Not available in the User API: the module **fails** the action unless the product is set to "local only" suspension (the upstream service then keeps running and is billed). |
| `hostingemail` | V-Hosting, HiTechMail, vMail, Email Server, Google Workspace, Email Relay | Not available in the User API: the module **fails** the action unless the product is set to "local only" suspension (the upstream service then keeps running and is billed). |
| `ssl` | Sectigo and other SSL certificates | Not available in the User API: the module **fails** the action unless the product is set to "local only" suspension (the upstream service then keeps running and is billed). |
| `dns` | HiTechCloud Managed DNS and DNS zones | Not available in the User API: the module **fails** the action unless the product is set to "local only" suspension (the upstream service then keeps running and is billed). |
| `licenses` | cPanel, DirectAdmin, Plesk, CloudLinux, Imunify360, JetBackup, LiteSpeed, Softaculous, Microsoft | Not available in the User API: the module **fails** the action unless the product is set to "local only" suspension (the upstream service then keeps running and is billed). |
| `services` | vKS/vMKS Kubernetes, vDB managed databases, vWAF/vCWAF, vMonitor, vCDN, VPN, IP ranges | Not available in the User API: the module **fails** the action unless the product is set to "local only" suspension (the upstream service then keeps running and is billed). |
| `domains` | Domain registration, transfer and renewal (.vn and international TLDs) | Not applicable. |

Products that are only sold after a sales consultation (consulting, managed migration, industry solutions…) are not part of any group: there is no API to order them.

## Billing functions and API calls

Every billing function maps to a real User API call, or fails with `UnsupportedOperationException`. Nothing is reported as successful when the API cannot do it.

| Billing function | User API |
|---|---|
| Create | `POST /order/{product_id}` (cycle, domain, `custom` config options, `pay_method`), then `POST /invoice/{id}/credit` when *pay with credit* is on |
| Renew | `POST /service/{id}/renew` + credit payment |
| Cancel (end of period) | `POST /service/{id}/cancel` `immediate=false` |
| Terminate | `POST /service/{id}/cancel` `immediate=true` |
| Change package | `POST /service/{id}/upgrade` `{package, cycle, resources, send:true}` + credit payment |
| Change cycle | `POST /service/{id}/cycle` |
| Suspend / unsuspend | Group strategy (VM suspend, power off/on) or `UnsupportedOperationException` |
| Withdraw a cancellation | Not in the API → `UnsupportedOperationException` |
| Delete a domain | Not in the API → `UnsupportedOperationException` |

If the account credit does not cover an invoice, the result says so (`invoicePaid = false` and a note); modules turn this into a failed activation/renewal so the reseller can top up and retry. A retry never places a second order.

## Development

```bash
composer install
vendor/bin/phpunit && vendor/bin/phpstan analyse && vendor/bin/phpcs
```

Tests use a Guzzle mock handler; they never call the network.

## License

MIT, see [LICENSE](LICENSE).

## Project documents

[License](LICENSE) · [Security policy](SECURITY.md) · [Contributing](CONTRIBUTING.md) · [Code of conduct](CODE_OF_CONDUCT.md) · [Support](SUPPORT.md) · [Changelog](CHANGELOG.md)
