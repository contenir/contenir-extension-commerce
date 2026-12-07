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
- Requires contenir/contenir-commerce `2.0.x-dev`, for its shipping statuses, vouchers, billing address and newsletter
  opt-in, until it is tagged, and contenir/contenir-db-model 2.0.0-RC6 or later, whose `findBy()` takes a base
  select.
