<p align="center"><img src="images/banner-en.png" alt="HiTechCloud Reseller for PHP"></p>

# HiTechCloud Reseller for PHP: showcase

**English** · [Tiếng Việt](SHOWCASE.vi.md) · [Back to README](../../README.md)

Order, renew and manage HiTechCloud services from your own billing system.

Download: [PowerPoint](hitechcloud-reseller-php-en.pptx) · [PDF](hitechcloud-reseller-php-en.pdf)

## One engine for several billing platforms

| Before | With this project |
| --- | --- |
| Each module rewrites ordering, renewal and cancellation | Provisioner covers the life of a service |
| A function reports success although the API cannot do it | It fails with UnsupportedOperationException |
| A failed activation is retried and ordered twice | A retry never places a second order |

## What a module gets

<img src="images/features-en.png" alt="Service life cycle; Domains; Catalogue and prices; 10 service groups; Client actions; OTE">

## From an order to an active service

<img src="images/flow-en.png" alt="Order → Provision → Pay → Report">

## Main classes

| Part | What it does |
| --- | --- |
| Config, Api | Environment, token, payment behaviour and one error type |
| Provisioning\Provisioner | Life cycle of one service |
| Domain\Registrar | Domain functions |
| Catalog\Catalog, Catalog\Markup | Products of a group and selling prices |
| Actions\ServiceActions | Actions in the client area |
| Group\GroupRegistry | The 10 groups and their categories |

## Try it on OTE

1. Install the package with Composer
2. Create a token on my.hitechcloud.vn
3. Place a test order with the environment set to ote

```bash
composer require hitechcloud/reseller
export HITECHCLOUD_TOKEN=hbuat_xxx
cat > order.php <<'PHP'
<?php require 'vendor/autoload.php';
use HiTechCloud\Reseller\{Api, Config};
use HiTechCloud\Reseller\Group\GroupRegistry;
use HiTechCloud\Reseller\Provisioning\Provisioner;
$api = new Api(Config::fromArray(['environment' => 'ote',
    'token' => getenv('HITECHCLOUD_TOKEN')]));
$p = new Provisioner($api, GroupRegistry::get('cloudserver'));
echo $p->create(3028, 'm', 'vm1.example.com')->firstItemId();
PHP
```

## Good to know

- **Suspension depends on the group.** Six groups have no suspend call in the API; the function fails instead of pretending
- **Keep enough credit.** If the balance does not cover an invoice, activation fails until you top up
- **Some actions are missing on OTE.** Power actions answer 501 ote_not_simulated there

## Deck preview

[<img src="images/deck-en.png" alt="Deck preview">](hitechcloud-reseller-php-en.pdf)
