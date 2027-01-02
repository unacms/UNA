# Payment metrics

With Payment enabled, open **Studio → Settings → Metrics**. The two payment gauges are off by default. Select each one you want to collect. The existing metrics endpoint also needs to be enabled and configured with a token. Keep the token in the scraper's secret storage and send it only in the Authorization header.

| Studio option | Prometheus gauge | What it counts |
| --- | --- | --- |
| Orders created today | `una_orders_created_today` | Order records created today. Includes unfinished checkouts. A cart that has yet to reach checkout has no order record. |
| Payments registered today | `una_payments_registered_today` | Registrations with at least one positive amount recorded today. Rows with the same order ID and license count once. A renewal with a new license counts again. |

For example, a checkout started yesterday and paid today adds one to today's payments. Three items in that payment still count as one registration. A second checkout started today and left unpaid adds one to today's orders.

Both gauges use the site's day boundary, like `una_users_new_today`. The counts reflect the rows currently stored. Removing a record can reduce a count. Use the latest sample in a chart. Summing every scrape would count the same records repeatedly. The configured metrics cache can delay a change until the next refresh.

The endpoint exposes two numbers without labels. Amounts, currencies, names, order IDs and licenses stay on the site. Records with a missing license or order reference cannot be grouped reliably and are excluded from the payments gauge. These counts describe activity within UNA. A processor's settlement report remains the source for reconciled revenue.

## Upgrade checks

The upgrade adds date indexes to the pending and processed transaction tables. Allow time for index creation on large installations. The migration leaves the current Studio selection unchanged.

1. Check the existing selection before and after the upgrade. With both gauges unselected, neither name should appear in an authenticated scrape.
2. Select one gauge at a time. Check the values against test orders, including a multi-item order and a zero-price registration.
3. In a test installation, disable Payment and check that the choices disappear. Re-enable it and verify that each option appears once.
