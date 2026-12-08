# Changelog

All notable changes to this project are documented here. The format follows
[Keep a Changelog](https://keepachangelog.com/en/1.1.0/), and the project
adheres to [Semantic Versioning](https://semver.org/).

## [Unreleased]

### Added

- The add-on, with its handle `commerce` and its entry class, `CommerceExtension`.
- The Commerce area, a module with Commerce › Orders in its section menu and the count of active orders beside it.
- The orders list (`orders`): pills for Active (the default), Completed, Refunded & cancelled and All with their
  counts, a search by reference, name or email, and each order's buyer, email, up to three items and how many more,
  delivery locality, date, status and total, newest first, 50 a page. Pending orders are never shown.
- The order screen (`order`), to Contenir's record-screen standards: the reference with its status badge in a sticky
  header with Back, an Actions menu and the next step; Customer, Delivery (with the shipping zone and tracking) and
  Billing cards, the items and totals with any voucher's discount and the GST included, and the buyer's note and
  newsletter choice; Payment and the timeline in the sidebar.
- The order's steps (`order-action`) through contenir-commerce's `FulfilmentService`: Mark processing, Mark
  dispatched with a carrier and tracking number, Mark delivered, Mark collected, Refund (in part or in full) and
  Cancel, each offered only when the status allows it. Refunds go through the payment gateway the host lends.
- Shipping › Zones (`zones`): each zone in display order with its countries and how many classes have a rate there.
- A zone's screen (`zone`): its name and a searchable checklist of countries, where a country in another zone shows
  that zone and can't be ticked, with the classes that have no rate there beside them. The name and countries are
  checked, then saved together in one transaction.
- Shipping › Classes and rates (`rates`): one editable grid of the shipping classes (name and weight) against the zones,
  with a first-item and an each-additional price in each; both blank is no rate. It moves like a spreadsheet and takes
  a block pasted from one (the dashboard's `EditableTable` and `TablePaste`), adds classes, and saves the whole grid in
  one transaction or, with any problem, shows every problem on its cell and saves nothing.
- The Variants field type (`commerce:variants`), which a site places on a section with a `<variants>` element in the
  section's `commerce` block: an editable table of the record's variants (drag order, the site's own columns, label,
  shipping class, price including GST, and stock, where blank isn't counted and 0 is sold), saved with the record in its
  transaction. A variant on an order can't be removed, and the form says to set its stock to 0 instead.
- Requires contenir/contenir-commerce `2.0.x-dev`, for its shipping statuses, vouchers, billing address and newsletter
  opt-in, until it is tagged, and contenir/contenir-db-model 2.0.0-RC6 or later, whose `findBy()` takes a base
  select.
