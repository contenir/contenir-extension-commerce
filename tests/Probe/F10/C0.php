<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Admin;

use Contenir\Extension\Commerce\Admin\VoucherEndHandler;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Contenir\Extension\Commerce\Tests\Trait\VoucherTableTrait;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

/**
 * Ending a voucher now: today becomes its last day, and nothing else changes.
 */
#[Group('integration')]
#[Group('handler')]
final class VoucherEndHandlerTest extends TestCase
{
    use CommerceHostTrait;
    use VoucherTableTrait;

    /**
     * @return array<string, array{array<string, scalar|null>, string, string}>
     */
    public static function leftAloneProvider(): array
    {
        return [
            'not started' => [
                ['starts_at' => '2027-03-01 00:00:00'],
                'warning',
                'SAVE10 hasn’t started yet: change its dates instead.',
            ],
            'ended'       => [['ends_at' => '2027-02-01 00:00:00'], 'info', 'SAVE10 has already ended.'],
        ];
    }

    /**
     * @return array<string, array{array<string, scalar|null>}>
     */
    public static function usableProvider(): array
    {
        return [
            'active'  => [['starts_at' => '2027-01-01 00:00:00', 'ends_at' => '2027-04-01 00:00:00']],
            'used up' => [['usage_limit' => 1, 'times_used' => 1]],
            'invalid' => [['discount_value' => 0]],
        ];
    }

    /**
     * @param array<string, scalar|null> $columns
     */
    #[Test]
    #[DataProvider('usableProvider')]
    public function endsAVoucherNow(array $columns): void
    {
        $id     = $this->addVoucher($columns);
        $result = $this->page(VoucherEndHandler::class, 'POST', ['voucher' => $id]);

        static::assertSame(
            [
                "/admin/extension/commerce/voucher?voucher={$id}",
                [['level' => 'success', 'text' => 'SAVE10 ended: its last day is 4 Feb 2027.']],
                [['ends_at' => '2027-02-04 10:00:00', 'updated' => '2027-02-04 10:00:00']],
            ],
            [$result->url, $result->messages, $this->vouchers(['ends_at', 'updated'])],
        );
    }

    #[Test]
    public function goesBackToTheVouchersForAVoucherThatIsNotThere(): void
    {
        $result = $this->page(VoucherEndHandler::class, 'POST', ['voucher' => 99]);

        static::assertSame(
            ['/admin/extension/commerce/vouchers', [['level' => 'warning', 'text' => 'That voucher isn’t there.']]],
            [$result->url, $result->messages],
        );
    }

    #[Test]
    public function goesBackToTheVoucherWithoutAPost(): void
    {
        $id     = $this->addVoucher();
        $result = $this->page(VoucherEndHandler::class, query: ['voucher' => $id]);

        static::assertSame(
            ["/admin/extension/commerce/voucher?voucher={$id}", [['ends_at' => null]]],
            [$result->url, $this->vouchers(['ends_at'])],
        );
    }

    /**
     * @param array<string, scalar|null> $columns
     */
    #[Test]
    #[DataProvider('leftAloneProvider')]
    public function leavesAVoucherThatCanNotBeUsedNow(array $columns, string $level, string $said): void
    {
        $id     = $this->addVoucher($columns);
        $result = $this->page(VoucherEndHandler::class, 'POST', ['voucher' => $id]);

        static::assertSame(
            [[['level' => $level, 'text' => $said]], [['updated' => null]]],
            [$result->messages, $this->vouchers(['updated'])],
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
    }
}
