# contenir/contenir-extension-commerce

[![Continuous Integration](https://github.com/contenir/contenir-extension-commerce/actions/workflows/continuous-integration.yml/badge.svg)](https://github.com/contenir/contenir-extension-commerce/actions/workflows/continuous-integration.yml)
[![codecov](https://codecov.io/gh/contenir/contenir-extension-commerce/graph/badge.svg)](https://codecov.io/gh/contenir/contenir-extension-commerce)

The commerce add-on for Contenir CMS: a shop's admin, over
[contenir/contenir-commerce](https://github.com/contenir/contenir-commerce). contenir-commerce holds the rules (items
and variants, money, orders and their lifecycle, shipping); this add-on gives staff the Commerce area to work with
them. A site's public pages use [contenir/contenir-commerce-mezzio](https://github.com/contenir/contenir-commerce-mezzio)
instead.

The package is new and has no release yet. It has the Commerce area with its orders and its shipping zones and rates,
and the Variants field type, so far; vouchers are to follow.

## What it adds

**The Commerce area**, from `config/admin.xml`: an area of the navigation rail with the id `commerce`, which opens on
the orders. Its section menu has Commerce › Orders, with how many orders are active beside it, then Shipping › Zones and
Classes and rates.

**Its screens** are admin handlers at `/admin/extension/commerce/<name>`, drawn from the templates in `templates/`
with the dashboard's markup:

| Handler | Screen | Needs |
| --- | --- | --- |
| `orders` | The orders: a pill for each group of statuses with its count (Active, the default: paid, processing or awaiting pickup; Completed: dispatched, delivered or collected; Refunded & cancelled; All), a search by reference, name or email, and the group's orders newest first, 50 a page. A row shows the buyer and their email, up to three items and how many more, where it goes, when it was placed, its status and its total, and has no actions: its reference opens the order. | View |
| `order` | One order, as a record screen: its reference with its status beside it, Back to the pill it came from, an Actions menu and the next step; Customer, Delivery (with the shipping zone it goes to and its tracking) and Billing, the items and totals with any voucher's discount and the GST they include, and the buyer's note; Payment and the timeline beside them. | View |
| `order-action` | The steps the order screen posts: Mark processing, Mark dispatched (carrier and tracking number, in a sheet), Mark delivered, Mark collected, Refund (an amount, in a sheet) and Cancel (in a sheet), each offered only when the order's status allows it | Update |
| `zones` | The shipping zones in display order, each with how many countries it covers (and the first few) and how many classes have a rate there; Add starts a new zone | View |
| `zone` | A zone (`zone=<id>`, or none for a new one), as a record screen: its name and a checklist of every country with a search above it. A country another zone holds shows that zone and can't be ticked. The sidebar names the classes with no rate there. Saving posts back to it | View to read, Update to save |
| `rates` | Classes and rates: one editable grid with a row for each shipping class (name, weight in kilograms) and, for each zone, a first-item and an each-additional price. Both blank is no rate; $0 and $0 ships free. The last row is empty for a new class, and Add class adds more. Saving posts back to it | View to read, Update to save |

Pending orders, whose buyer hasn't paid, are never shown. Every step goes through contenir-commerce's
`FulfilmentService`, so its lifecycle rules apply; a step it refuses, or a refund the payment provider refuses, changes
nothing and says why.

**Its data** is contenir-commerce's tables in the site's database (`commerce_order`, `commerce_order_item`,
`email_log`, `shipping_zone`, `shipping_zone_country`, `shipping_class`, `shipping_rate`, `item` and `item_variant`),
which the CMS lends add-ons as `extensions.database.site`.
The add-on has no tables of its own and ships no migrations: the site creates contenir-commerce's tables.

**Refunds** go through a `Contenir\Commerce\Payment\PaymentGatewayInterface` when the host lends one under that
name. Without one, the gateway is contenir-commerce's `UnconfiguredGateway`, so refunds, and cancelling a paid order,
are refused with a message. The CMS lends none yet.

**Shipping** is contenir-commerce's rate table. A zone's name and countries, and the whole classes and rates grid, are
each checked first and then saved in one transaction: a form with a problem is shown again with every problem marked and
nothing saved, and a save that fails part-way changes nothing. The grid is a `.table--editable` with
`data-table-paste`, so the dashboard's `EditableTable` moves through it like a spreadsheet and its `TablePaste` takes a
block copied from one into the rows already there. The add-on's two components, `js/RateGrid.js` (Add class) and
`js/CountryFilter.js` (the country search), are plain modules with no build step. Zones and classes can't be deleted
here (a rate is removed by blanking both its prices); a zone emptied of countries ships nowhere.

The timeline is read from what an order records: when it was placed, paid, dispatched, delivered, collected,
refunded in full and cancelled, and the emails in the email log. contenir-commerce keeps no time for Processing or a
partial refund, so those don't show in it. The home country, whose orders are listed without their country, is
Australia. Billing shows the billing address the buyer gave, or "Same as delivery" for a shipped order without one, and
the buyer's newsletter choice reads Yes or No. A discount shows between the items and shipping, with the code of the
voucher that gave it.

**The Variants field type**, `commerce:variants`, edits a record's variants on the record's own form, such as a
product's, with a row for each variant: a drag handle, the site's own columns, the label, the shipping class, the price
including GST and the stock (blank when it isn't counted; 0 shows the variant as sold), and Add variant below. The
variants keep the table's order, so a site's product page can preselect the first. A site places the field on the section, and a `<variants>` element in the section's
`commerce` block says which item the record's variants belong to and which columns of its own the table shows:

```json
"fields": {
    "variants": { "label": "Variants", "type": "commerce:variants" }
},
"extensions": {
    "commerce": {
        "variants": {
            "key": "page_id",
            "column": [
                { "name": "finish_id", "label": "Finish", "table": "finish", "value": "finish_id", "text": "title" },
                { "name": "note", "label": "Note" }
            ]
        }
    }
}
```

| On `variants` | Means | By default |
| --- | --- | --- |
| `field` | The field the table is drawn in | `variants` |
| `key` | The column of the `item` table holding the record's id | `item_id`, for records that are the items |
| `record-key` | The record's own column holding its id | the same as `key` |
| `column` | A column of the site's on `item_variant`: `name` and `label`, and, to choose it from a table's rows, `table`, `value` (the column's own name by default) and `text` (`title` by default); without `table` it is typed | none |

The block binds the add-on's two listeners to the field, as if the site had written them: `check-variants`
(`RecordPreSave`), which holds the save with each problem on the field, and `save-variants` (`RecordSave`), which
writes the variants inside the record's save, on its transaction, so the record and its variants are saved together or
not at all. A record with variants and no item gets one, listed. The field's value isn't one of the record's columns: an
empty value, as a form posts when the table wasn't edited, leaves the variants as they are. A saved variant's stock is
written only when staff changed it from what the table was loaded with, so a sale made while the form was open isn't
undone. A variant any order line
refers to can't be removed; contenir-commerce has no way to hide one, so the form says to set its stock to 0 to stop
selling it instead. The table is drawn by `js/Variants.js` as a `.table--editable` with `data-table-reorder`, so the
dashboard's `EditableTable` moves through it like a spreadsheet and its `TableReorder` drags its rows. Once the table
is in the page it fires a bubbling `contenir:enhance` event, which the CMS answers by enhancing the new markup.

## Requirements

- PHP 8.3, 8.4 or 8.5, with intl
- A CMS that hosts contenir/contenir-extension-api 0.9.7 or later and lends add-ons the site's database
- [contenir/contenir-commerce](https://github.com/contenir/contenir-commerce) 2.0 with its shipping statuses, vouchers,
  billing address and newsletter opt-in. They are not in a tagged release yet, so this package requires
  `2.0.x-dev` (contenir-commerce's `main`); it becomes `^2.0` once contenir-commerce is tagged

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
