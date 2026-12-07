<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Admin;

use Contenir\Extension\Commerce\Admin\VouchersHandler;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function strpos;

/**
 * Discounts › Vouchers: every voucher, newest first, with its terms and its
 * status now.
 */
#[Group('integration')]
#[Group('handler')]
final class VouchersHandlerTest extends TestCase
{
    use CommerceHostTrait;

    #[Test]
    public function answersWithTheVouchersTemplateTitledVouchers(): void
    {
        $template = $this->page(VouchersHandler::class)->template;

        static::assertSame(['vouchers/index', 'Vouchers'], [$template?->name, $template?->title]);
    }

    #[Test]
    public function badgesEachStatus(): void
    {
        $this->insert('commerce_voucher', [
            'code'           => 'LATER',
            'discount_value' => 100,
            'starts_at'      => '2027-03-01 00:00:00',
        ]);
        $this->insert('commerce_voucher', [
            'code'           => 'GONE',
            'discount_value' => 100,
            'ends_at'        => '2027-02-01 00:00:00',
        ]);
        $this->insert('commerce_voucher', [
            'code'           => 'SPENT',
            'discount_value' => 100,
            'usage_limit'    => 1,
            'times_used'     => 1,
        ]);
        $html = $this->drawn($this->page(VouchersHandler::class));

        static::assertSame(...self::holds(
            $html,
            [
                '<span class="badge badge--info-muted">Scheduled</span>',
                '<span class="badge badge--secondary">Expired</span>',
                '<span class="badge badge--secondary">Used up</span>',
                '<td class="table__cell">Until 31 Jan 2027</td>',
                '<td class="table__cell">1 of 1</td>',
            ],
            ['badge--success-muted'],
        ));
    }

    #[Test]
    public function drawsEachVoucherWithItsTermsAndStatus(): void
    {
        $id = $this->insert('commerce_voucher', [
            'code'           => 'GALLERY50',
            'discount_value' => 5_000,
            'minimum_spend'  => 50_000,
            'starts_at'      => '2027-02-01 00:00:00',
            'usage_limit'    => 1,
        ]);
        $html = $this->drawn($this->page(VouchersHandler::class));

        static::assertStringContainsString(
            "<td class=\"table__cell\"><a class=\"text--medium\" href=\"/admin/extension/commerce/voucher?voucher={$id}\">GALLERY50</a></td>"
                . "\n"
                . '                                        <td class="table__cell">$50.00 off items, min. $500.00</td>'
                . "\n"
                . '                                        <td class="table__cell">From 1 Feb 2027</td>'
                . "\n"
                . '                                        <td class="table__cell">0 of 1</td>'
                . "\n"
                . '                                        <td class="table__cell"><span class="badge badge--success-muted">Active</span></td>',
            $html,
        );
    }

    #[Test]
    public function listsTheNewestFirst(): void
    {
        $this->insert('commerce_voucher', ['code' => 'OLDER', 'discount_value' => 100]);
        $this->insert('commerce_voucher', ['code' => 'NEWER', 'discount_value' => 100]);
        $html = $this->drawn($this->page(VouchersHandler::class));

        static::assertTrue(strpos($html, needle: '>NEWER</a>') < strpos($html, needle: '>OLDER</a>'));
    }

    #[Test]
    public function saysWhenThereAreNoVouchers(): void
    {
        static::assertStringContainsString(
            '<h2 class="empty__title">No vouchers</h2>',
            $this->drawn($this->page(VouchersHandler::class)),
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
    }
}
