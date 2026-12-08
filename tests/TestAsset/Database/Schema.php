<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\TestAsset\Database;

/**
 * The contenir-commerce tables the add-on reads and writes, in SQLite form,
 * with the columns the package's entities map.
 */
final class Schema
{
    /**
     * @return list<string>
     */
    public static function create(): array
    {
        return [
            'CREATE TABLE commerce_order (
                order_id INTEGER PRIMARY KEY AUTOINCREMENT, order_ref TEXT NOT NULL, customer_name TEXT,
                customer_email TEXT, customer_phone TEXT, delivery_name TEXT, delivery_address_1 TEXT,
                delivery_address_2 TEXT, delivery_suburb TEXT, delivery_state TEXT, delivery_postcode TEXT,
                delivery_country TEXT, billing_name TEXT, billing_address_1 TEXT, billing_address_2 TEXT,
                billing_suburb TEXT, billing_state TEXT, billing_postcode TEXT, billing_country TEXT,
                newsletter_opt_in INTEGER NOT NULL DEFAULT 0, status TEXT NOT NULL DEFAULT \'pending\',
                total INTEGER NOT NULL DEFAULT 0, shipping_charge INTEGER NOT NULL DEFAULT 0,
                discount INTEGER NOT NULL DEFAULT 0, voucher_id INTEGER, voucher_code TEXT, voucher_redeemed_at TEXT,
                gst_amount INTEGER NOT NULL DEFAULT 0, tax_rate INTEGER NOT NULL DEFAULT 0,
                refunded_amount INTEGER NOT NULL DEFAULT 0,
                stripe_checkout_session_id TEXT, stripe_payment_intent_id TEXT, direct_charge_id TEXT, customer_notes TEXT,
                staff_notes TEXT, carrier TEXT, tracking_number TEXT, paid_at TEXT, dispatched_at TEXT,
                delivered_at TEXT, collected_at TEXT, refunded_at TEXT, cancelled_at TEXT,
                created TEXT, updated TEXT
            )',
            'CREATE TABLE commerce_order_item (
                order_item_id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER NOT NULL, item_id INTEGER,
                item_variant_id INTEGER, title TEXT NOT NULL, variant_label TEXT, description TEXT,
                unit_price INTEGER NOT NULL DEFAULT 0, quantity INTEGER NOT NULL DEFAULT 1, created TEXT
            )',
            'CREATE TABLE shipping_zone (
                shipping_zone_id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL,
                sequence INTEGER NOT NULL DEFAULT 0, created TEXT, updated TEXT
            )',
            'CREATE TABLE shipping_zone_country (
                shipping_zone_country_id INTEGER PRIMARY KEY AUTOINCREMENT, shipping_zone_id INTEGER NOT NULL,
                country_code TEXT NOT NULL UNIQUE
            )',
            'CREATE TABLE shipping_class (
                shipping_class_id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT NOT NULL, weight INTEGER,
                height INTEGER, width INTEGER, depth INTEGER, sequence INTEGER NOT NULL DEFAULT 0, created TEXT,
                updated TEXT
            )',
            'CREATE TABLE shipping_rate (
                shipping_rate_id INTEGER PRIMARY KEY AUTOINCREMENT, shipping_class_id INTEGER NOT NULL,
                shipping_zone_id INTEGER NOT NULL, first_item INTEGER NOT NULL DEFAULT 0,
                each_additional INTEGER NOT NULL DEFAULT 0, created TEXT, updated TEXT,
                UNIQUE (shipping_class_id, shipping_zone_id)
            )',
            'CREATE TABLE item_variant (
                item_variant_id INTEGER PRIMARY KEY AUTOINCREMENT, item_id INTEGER NOT NULL, label TEXT, sku TEXT,
                price INTEGER NOT NULL DEFAULT 0, stock INTEGER, shipping_class_id INTEGER,
                sequence INTEGER NOT NULL DEFAULT 0, created TEXT, updated TEXT
            )',
            'CREATE TABLE email_log (
                email_log_id INTEGER PRIMARY KEY AUTOINCREMENT, order_id INTEGER, recipient TEXT NOT NULL,
                subject TEXT NOT NULL, message_class TEXT, status TEXT NOT NULL, error TEXT, created TEXT
            )',
            'CREATE TABLE item (
                item_id INTEGER PRIMARY KEY AUTOINCREMENT, title TEXT, description TEXT,
                status TEXT NOT NULL DEFAULT \'listed\', created TEXT, updated TEXT
            )',
        ];
    }
}
