<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Admin;

use Contenir\Extension\Commerce\Admin\VoucherHandler;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Nyholm\Psr7\ServerRequest;
use Override;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function implode;
use function str_contains;

/**
 * A voucher's screen: its form, its status and use, and saving it.
 */
#[Group('integration')]
#[Group('handler')]
final class VoucherHandlerTest extends TestCase
{
    use CommerceHostTrait;

    /**
     * @return array<string, array{array<string, scalar|null>, int, list<string>, list<string>}>
     */
    public static function removalProvider(): array
    {
        $delete = [
            'commandfor="voucher-delete" command="show-modal"',
            'action="/admin/extension/commerce/voucher-delete?voucher=1"',
        ];
        $end = [
            'commandfor="voucher-end" command="show-modal"',
            'action="/admin/extension/commerce/voucher-end?voucher=1"',
            '1 order used this voucher, so it can’t be deleted.',
        ];

        return [
            'unused'         => [[], 0, $delete, $end],
            'used'           => [['times_used' => 1], 1, $end, $delete],
            'used and ended' => [['ends_at' => '2027-02-01 00:00:00'], 1, [], [...$delete, ...$end]],
        ];
    }

    /**
     * @return array<string, array{array<string, scalar|null>, string}>
     */
    public static function statusProvider(): array
    {
        return [
            'scheduled' => [['starts_at' => '2027-03-01 00:00:00'], 'Buyers can use it from 1 Mar 2027.'],
            'expired'   => [['ends_at' => '2027-02-01 00:00:00'], 'Its last day was 31 Jan 2027.'],
            'used up'   => [
                ['usage_limit' => 1, 'times_used' => 1],
                'It has been used as many times as its limit allows.',
            ],
            'invalid'   => [['discount_value' => 0], 'Its stored rules aren’t valid, so buyers can’t use it.'],
        ];
    }

    #[Test]
    public function answersWithTheVoucherUnderVouchers(): void
    {
        $id       = $this->addVoucher();
        $template = $this->page(VoucherHandler::class, query: ['voucher' => $id])->template;

        static::assertSame(
            ['vouchers/voucher', 'SAVE10', 'Vouchers', 'vouchers'],
            [$template?->name, $template?->title, $template?->parent?->title, $template?->parent?->handler],
        );
    }

    #[Test]
    public function changesAVoucherLeavingItsUsesAlone(): void
    {
        $id = $this->addVoucher(['usage_limit' => 5, 'times_used' => 3, 'created' => '2026-12-01 09:00:00']);
        $this->page(
            VoucherHandler::class,
            'POST',
            ['voucher' => $id],
            [
                'code'   => 'SAVE10',
                'type'   => 'percentage',
                'amount' => '15',
                'limit'  => '',
            ],
        );

        static::assertSame(
            [[
                'discount_type'  => 'percentage',
                'discount_value' => 1_500,
                'usage_limit'    => null,
                'times_used'     => 3,
                'created'        => '2026-12-01 09:00:00',
                'updated'        => '2027-02-04 10:00:00',
            ]],
            $this->stored(['discount_type', 'discount_value', 'usage_limit', 'times_used', 'created', 'updated']),
        );
    }

    #[Test]
    public function drawsTheVouchersFormStatusAndUse(): void
    {
        $id = $this->addVoucher([
            'code'           => 'GALLERY50',
            'discount_type'  => 'percentage',
            'discount_value' => 1_250,
            'minimum_spend'  => 50_000,
            'starts_at'      => '2027-02-01 00:00:00',
            'ends_at'        => '2027-04-01 00:00:00',
            'usage_limit'    => 5,
            'times_used'     => 2,
        ]);
        $html = $this->drawn($this->page(VoucherHandler::class, query: ['voucher' => $id]));

        static::assertSame(...self::holds(
            $html,
            [
                '<h1 class="pageheader__title">Update Voucher</h1>',
                "action=\"/admin/extension/commerce/voucher?voucher={$id}\"",
                'name="code" class="input form__control" value="GALLERY50"',
                'name="type" value="percentage" checked>',
                'name="amount" class="input form__control" value="12.5"',
                'name="minimum" class="input form__control" value="500.00"',
                '<option value="1">Once</option><option value="">Any number of times</option><option value="5" selected>5 times</option>',
                'name="starts" class="input form__control" value="2027-02-01"',
                'name="ends" class="input form__control" value="2027-03-31"',
                '<span class="badge badge--success-muted">Active</span>',
                'Buyers can use it now.',
                'Used by 2 paid orders of 5 allowed.',
            ],
            ['aria-invalid', 'name="type" value="amount" checked'],
        ));
    }

    #[Test]
    public function goesBackToTheVouchersForAVoucherThatIsNotThere(): void
    {
        $result = $this->page(VoucherHandler::class, query: ['voucher' => 99]);

        static::assertSame(
            ['/admin/extension/commerce/vouchers', [['level' => 'warning', 'text' => 'That voucher isn’t there.']]],
            [$result->url, $result->messages],
        );
    }

    /**
     * @param array<string, scalar|null> $columns
     * @param list<string>               $present
     * @param list<string>               $absent
     */
    #[Test]
    #[DataProvider('removalProvider')]
    public function offersToDeleteAnUnusedVoucherOrEndAUsedOne(
        array $columns,
        int $orders,
        array $present,
        array $absent,
    ): void {
        $id = $this->addVoucher($columns);
        for ($n = 0; $n < $orders; $n++) {
            $this->addOrder(['voucher_id' => $id, 'voucher_code' => 'SAVE10']);
        }

        static::assertSame(...self::holds(
            $this->drawn($this->page(VoucherHandler::class, query: ['voucher' => $id])),
            $present,
            $absent,
        ));
    }

    #[Test]
    public function readsAPostWithoutABodyAsEmpty(): void
    {
        $html = $this->drawn((new VoucherHandler())->handle(
            new ServerRequest('POST', '/admin/extension/commerce/voucher'),
            $this->context(),
        ));

        static::assertSame([true, []], [str_contains($html, 'Enter a code.'), $this->stored(['code'])]);
    }

    #[Test]
    public function refusesACodeAnotherVoucherHas(): void
    {
        $this->addVoucher(['code' => 'TAKEN']);
        $id   = $this->addVoucher(['code' => 'MINE']);
        $html = $this->drawn($this->page(
            VoucherHandler::class,
            'POST',
            ['voucher' => $id],
            [
                'code'   => 'taken',
                'amount' => '10',
            ],
        ));

        static::assertSame(
            [true, [['code' => 'TAKEN'], ['code' => 'MINE']]],
            [
                str_contains(
                    $html,
                    '<p class="form__error" id="voucher-code-error">Another voucher has the code TAKEN.</p>',
                ),
                $this->stored(['code']),
            ],
        );
    }

    #[Test]
    public function savesANewVoucher(): void
    {
        $result = $this->page(VoucherHandler::class, 'POST', body: [
            'code'    => 'gallery50',
            'type'    => 'amount',
            'amount'  => '50',
            'minimum' => '500',
            'limit'   => '1',
            'starts'  => '2027-02-01',
            'ends'    => '2027-03-31',
        ]);

        static::assertSame(
            [
                '/admin/extension/commerce/voucher?voucher=1',
                [['level' => 'success', 'text' => 'GALLERY50 saved.']],
                [[
                    'code'           => 'GALLERY50',
                    'discount_type'  => 'amount',
                    'discount_value' => 5_000,
                    'minimum_spend'  => 50_000,
                    'starts_at'      => '2027-02-01 00:00:00',
                    'ends_at'        => '2027-04-01 00:00:00',
                    'usage_limit'    => 1,
                    'times_used'     => 0,
                    'created'        => '2027-02-04 10:00:00',
                ]],
            ],
            [
                $result->url,
                $result->messages,
                $this->stored([
                    'code',
                    'discount_type',
                    'discount_value',
                    'minimum_spend',
                    'starts_at',
                    'ends_at',
                    'usage_limit',
                    'times_used',
                    'created',
                ]),
            ],
        );
    }

    #[Test]
    public function saysWhenAVoucherHasBeenUsedOnceWithNoLimit(): void
    {
        $id = $this->addVoucher(['times_used' => 1]);

        static::assertStringContainsString(
            'Used by 1 paid order. A code',
            $this->drawn($this->page(VoucherHandler::class, query: ['voucher' => $id])),
        );
    }

    /**
     * @param array<string, scalar|null> $columns
     */
    #[Test]
    #[DataProvider('statusProvider')]
    public function saysWhereTheVoucherStands(array $columns, string $said): void
    {
        $id = $this->addVoucher($columns);

        static::assertStringContainsString(
            $said,
            $this->drawn($this->page(VoucherHandler::class, query: ['voucher' => $id])),
        );
    }

    #[Test]
    public function showsTheProblemsAndSavesNothing(): void
    {
        $id   = $this->addVoucher();
        $html = $this->drawn($this->page(
            VoucherHandler::class,
            'POST',
            ['voucher' => $id],
            [
                'code'   => 'SAVE10',
                'type'   => 'percentage',
                'amount' => '150',
                'limit'  => '7',
                'starts' => '2027-03-01',
                'ends'   => '2027-02-01',
            ],
        ));

        static::assertSame(
            [true, true, true, true, true, [['discount_type' => 'amount', 'discount_value' => 1_000]]],
            [
                str_contains(
                    $html,
                    'name="amount" class="input form__control" value="150" inputmode="decimal" required aria-invalid="true" aria-describedby="voucher-amount-error">',
                ),
                str_contains(
                    $html,
                    '<p class="form__error" id="voucher-amount-error">Enter a percentage of at most 100.</p>',
                ),
                str_contains(
                    $html,
                    '<p class="form__error" id="voucher-ends-error">End on or after the first day.</p>',
                ),
                str_contains($html, '<option value="7" selected>7 times</option>'),
                str_contains(
                    $html,
                    '<div class="form__field form__field--error"><label class="form__label" for="voucher-ends">',
                ),
                $this->stored(['discount_type', 'discount_value']),
            ],
        );
    }

    #[Test]
    public function startsANewVoucher(): void
    {
        $result = $this->page(VoucherHandler::class);
        $html   = $this->drawn($result);

        static::assertSame(
            ['New voucher', true, true, true, true, false],
            [
                $result->template?->title,
                str_contains($html, '<h1 class="pageheader__title">Add Voucher</h1>'),
                str_contains($html, 'action="/admin/extension/commerce/voucher"'),
                str_contains($html, '<option value="" selected>Any number of times</option>'),
                str_contains($html, 'Not used yet. A code is used up only when payment completes.'),
                str_contains($html, '<h2 class="card__title">Status</h2>'),
            ],
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
    }

    /**
     * Adds a voucher, $10 off any time by default, returning its id.
     *
     * @param array<string, scalar|null> $columns
     */
    private function addVoucher(array $columns = []): int
    {
        return $this->insert('commerce_voucher', ['code' => 'SAVE10', 'discount_value' => 1_000, ...$columns]);
    }

    /**
     * The voucher's row as stored now.
     *
     * @param list<string> $columns
     *
     * @return list<array<string, mixed>>
     */
    private function stored(array $columns): array
    {
        return $this->database
            ->query('SELECT ' . implode(', ', $columns) . ' FROM commerce_voucher ORDER BY voucher_id', [])
            ->toArray();
    }
}
