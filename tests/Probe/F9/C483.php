<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Admin;

use Contenir\Extension\Commerce\Admin\VoucherDeleteHandler;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Contenir\Extension\Commerce\Tests\Trait\VoucherTableTrait;
use Override;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Deleting a voucher: only one no order has used, so every order's history
 * keeps its voucher.
 */
#[Group('integration')]
#[Group('handler')]
final class VoucherDeleteHandlerTest extends TestCase
{
    use CommerceHostTrait;
    use VoucherTableTrait;

    #[Test]
    public function deletesAVoucherNoOrderUsed(): void
    {
        $id = $this->addVoucher();
        $this->addVoucher(['code' => 'OTHER']);
        $this->addOrder(['voucher_id' => $id + 1, 'voucher_code' => 'OTHER']);
        $result = $this->page(VoucherDeleteHandler::class, 'POST', ['voucher' => $id]);

        static::assertSame(
            [
                '/admin/extension/commerce/vouchers',
                [['level' => 'success', 'text' => 'SAVE10 deleted.']],
                [['code' => 'OTHER']],
            ],
            [$result->url, $result->messages, $this->vouchers(['code'])],
        );
    }

    #[Test]
    public function goesBackToTheVouchersForAVoucherThatIsNotThere(): void
    {
        $result = $this->page(VoucherDeleteHandler::class, 'POST', ['voucher' => 99]);

        static::assertSame(
            ['/admin/extension/commerce/vouchers', [['level' => 'warning', 'text' => 'That voucher isn’t there.']]],
            [$result->url, $result->messages],
        );
    }

    #[Test]
    public function goesBackToTheVoucherWithoutAPost(): void
    {
        $id     = $this->addVoucher();
        $result = $this->page(VoucherDeleteHandler::class, query: ['voucher' => $id]);

        static::assertSame(
            ["/admin/extension/commerce/voucher?voucher={$id}", [['code' => 'SAVE10']]],
            [$result->url, $this->vouchers(['code'])],
        );
    }

    #[Test]
    public function refusesAVoucherOrdersUsed(): void
    {
        $id = $this->addVoucher(['times_used' => 1]);
        $this->addOrder(['voucher_id' => $id, 'voucher_code' => 'SAVE10']);
        $this->addOrder(['voucher_id' => $id, 'voucher_code' => 'SAVE10', 'status' => 'pending']);
        $result = $this->page(VoucherDeleteHandler::class, 'POST', ['voucher' => $id]);

        static::assertSame(
            [
                "/admin/extension/commerce/voucher?voucher={$id}",
                [[
                    'level' => 'danger',
                    'text'  => 'SAVE10 wasn’t deleted: 2 orders used it, and their history keeps it. End it instead, so it can’t be used again.',
                ]],
                [['code' => 'SAVE10']],
                [['voucher_id' => $id], ['voucher_id' => $id]],
            ],
            [
                $result->url,
                $result->messages,
                $this->vouchers(['code']),
                $this->database->query('SELECT voucher_id FROM commerce_order ORDER BY order_id', [])->toArray(),
            ],
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
    }
}
