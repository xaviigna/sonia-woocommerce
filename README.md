# Soniapp for WooCommerce

WordPress plugin that links a WooCommerce store to a [Sonia](https://soniapp.com) team and shows a WhatsApp chat button set up from Sonia.

- Requires WordPress 6.0+, PHP 7.4+, WooCommerce 7.0+.
- Declares HPOS and cart/checkout blocks compatibility.
- Wire protocol: signed JSON in both directions (`X-Sonia-Connection`, `X-Sonia-Signature: t=<unix>,v1=<hex HMAC-SHA256>`), 300 s window.

## REST routes

| Route | Signed with | Purpose |
|---|---|---|
| `POST /wp-json/sonia/v1/connect` | one-time `state` | Sonia hands over `connection_id`, `secret`, `team_name`, `api_url` |
| `POST /wp-json/sonia/v1/event` | connection secret | `config.updated`, `disconnect`, `products.page`, `orders.page`, `order.tracking`, `order.status`, `stock.adjust`, `product.update`, `order.create`, `order.cancel` |

Store changes are queued with Action Scheduler (group `sonia`, hook `soniapp_send_event`) as `product.upsert`, `product.delete`, `stock.update`, `order.upsert` and `order.delete`.

The El Salvador department and municipality lists come from Sonia's `shared/elSalvador.ts`. Regenerate them with `node bin/sv-geo.mjs <path to elSalvador.ts>`.

## Development

```sh
php tests/signature-test.php
bin/build.sh
```

`bin/build.sh` writes two zips to `dist/`:

- `soniapp-for-woocommerce.zip`: GitHub build with the self-updater. Attach it to a GitHub release named after the version tag (`v0.1.0`).
- `soniapp-for-woocommerce-wporg.zip`: WordPress.org build without `includes/class-update-checker.php`.

Point a dev site at another Sonia app by adding `define( 'SONIAPP_APP_URL', 'http://localhost:3000' );` to `wp-config.php`.

Translations live in `languages/`. Regenerate with:

```sh
wp i18n make-pot . languages/soniapp-for-woocommerce.pot --slug=soniapp-for-woocommerce --exclude=bin,tests,dist
msgfmt -o languages/soniapp-for-woocommerce-es_ES.mo languages/soniapp-for-woocommerce-es_ES.po
```

## License

GPLv2 or later.
