<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Integration\Admin;

use Contenir\Extension\Api\Handler\HandlerResult;
use Contenir\Extension\Api\Handler\ResultKind;
use Contenir\Extension\Commerce\Admin\OrderActionHandler;
use Contenir\Extension\Commerce\Tests\Trait\CommerceHostTrait;
use Nyholm\Psr7\ServerRequest;
use Override;
use PhpDb\Adapter\Adapter;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

use function array_keys;
use function array_map;

/**
 * The steps staff take on the order screen, through contenir-commerce.
 */
#[Group('integration')]
#[Group('handler')]
final class OrderActionHandlerTest extends TestCase
{
    use CommerceHostTrait;

    /**
     * @return array<string, array{string, array<string, string>}>
     */
    public static function ignoredProvider(): array
    {
        return [
            'a GET'           => ['GET', ['action' => 'processing']],
            'no step'         => ['POST', []],
            'an unknown step' => ['POST', ['action' => 'archive']],
            'a step not text' => ['POST', ['action' => ['processing']]],
        ];
    }

    /**
     * @return array<string, array{string, array<string, string>, string, string}>
     */
    public static function refusedProvider(): array
    {
        return [
            'a step the status does not offer' => [
                'paid',
                ['action' => 'deliver'],
                'warning',
                'ORD-2027-0001 can’t be changed that way now.',
            ],
            'no amount to refund'              => [
                'paid',
                ['action' => 'refund', 'amount' => 'some'],
                'danger',
                'Enter the amount to refund, in dollars and cents.',
            ],
            'more than is left'                => [
                'paid',
                ['action' => 'refund', 'amount' => '500'],
                'danger',
                'Cannot refund $500.00 on order "ORD-2027-0001": only $120.00 of its $120.00 total is left to refund',
            ],
        ];
    }

    /**
     * @return array<string, array{string, array<string, string>, array<string, scalar|null>, string}>
     */
    public static function stepProvider(): array
    {
        return [
            'mark processing'                  => [
                'paid',
                ['action' => 'processing'],
                ['status' => 'processing'],
                'ORD-2027-0001 marked processing.',
            ],
            'mark dispatched'                  => [
                'processing',
                ['action' => 'dispatch', 'carrier' => 'DHL', 'tracking' => ' JD0001 '],
                [
                    'status'          => 'dispatched',
                    'carrier'         => 'DHL',
                    'tracking_number' => 'JD0001',
                    'dispatched_at'   => '2027-02-04 10:00:00',
                ],
                'ORD-2027-0001 marked dispatched.',
            ],
            'mark dispatched without tracking' => [
                'paid',
                ['action' => 'dispatch', 'carrier' => 'Other'],
                ['status' => 'dispatched', 'carrier' => 'Other', 'tracking_number' => null],
                'ORD-2027-0001 marked dispatched.',
            ],
            'mark delivered'                   => [
                'dispatched',
                ['action' => 'deliver'],
                ['status' => 'delivered', 'delivered_at' => '2027-02-04 10:00:00'],
                'ORD-2027-0001 marked delivered.',
            ],
            'mark collected'                   => [
                'awaiting_pickup',
                ['action' => 'collect'],
                ['status' => 'collected', 'collected_at' => '2027-02-04 10:00:00'],
                'ORD-2027-0001 marked collected.',
            ],
            'refund part'                      => [
                'delivered',
                ['action' => 'refund', 'amount' => '$20.00'],
                ['status' => 'delivered', 'refunded_amount' => 2_000],
                'Refund of $20.00 recorded on ORD-2027-0001.',
            ],
            'refund the rest'                  => [
                'delivered',
                ['action' => 'refund', 'amount' => '120'],
                ['status' => 'refunded', 'refunded_amount' => 12_000, 'refunded_at' => '2027-02-04 10:00:00'],
                'Refund of $120.00 recorded on ORD-2027-0001.',
            ],
            'cancel and refund'                => [
                'paid',
                ['action' => 'cancel'],
                ['status' => 'cancelled', 'refunded_amount' => 12_000, 'cancelled_at' => '2027-02-04 10:00:00'],
                'ORD-2027-0001 cancelled, and $120.00 refunded.',
            ],
            'cancel a pickup'                  => [
                'awaiting_pickup',
                ['action' => 'cancel'],
                ['status' => 'cancelled', 'refunded_amount' => 0],
                'ORD-2027-0001 cancelled.',
            ],
        ];
    }

    #[Test]
    public function aCancelQueuesTheRefundInFull(): void
    {
        $id = $this->addOrder();
        $this->post(['order' => $id], ['action' => 'cancel']);

        static::assertSame([[$id, 'refunded', 12_000, 1]], $this->queuedEmails());
    }

    #[Test]
    public function aDispatchQueuesTheDispatchedEmailForTheSite(): void
    {
        $id = $this->addOrder();
        $this->post(['order' => $id], ['action' => 'dispatch', 'carrier' => 'DHL']);

        static::assertSame([[$id, 'dispatched', null, 0]], $this->queuedEmails());
    }

    #[Test]
    public function aRefundQueuesTheRefundEmailWithItsAmount(): void
    {
        $id = $this->addOrder(['status' => 'dispatched']);
        $this->post(['order' => $id], ['action' => 'refund', 'amount' => '25.50']);

        static::assertSame([[$id, 'refunded', 2_550, 0]], $this->queuedEmails());
    }

    #[Test]
    public function aStepIsTakenWhenItsEmailCannotBeQueued(): void
    {
        $this->database->query('DROP TABLE commerce_order_email_queue', Adapter::QUERY_MODE_EXECUTE);
        $id     = $this->addOrder();
        $result = $this->post(['order' => $id], ['action' => 'dispatch']);

        static::assertSame(
            [
                [['level' => 'success', 'text' => 'ORD-2027-0001 marked dispatched.']],
                'dispatched',
                ['error', 'The order email for {event} could not be queued: {reason}'],
            ],
            [
                $result->messages,
                $this->storedOrder($id)['status'],
                [$this->host->logs()[0]['level'] ?? null, $this->host->logs()[0]['message'] ?? null],
            ],
        );
    }

    #[Test]
    public function aStepThatSendsNoEmailQueuesNone(): void
    {
        $id = $this->addOrder();
        $this->post(['order' => $id], ['action' => 'processing']);

        static::assertSame([], $this->queuedEmails());
    }

    /**
     * @param array<string, string> $body
     */
    #[Test]
    #[DataProvider('refusedProvider')]
    public function changesNothingItCannotDo(string $status, array $body, string $level, string $message): void
    {
        $id     = $this->addOrder(['status' => $status]);
        $result = $this->post(['order' => $id], $body);

        static::assertSame(
            [[['level' => $level, 'text' => $message]], $status, 0, []],
            [
                $result->messages,
                $this->storedOrder($id)['status'],
                (int) $this->storedOrder($id)['refunded_amount'],
                $this->gateway->refunds,
            ],
        );
    }

    /**
     * @param array<string, mixed> $body
     */
    #[Test]
    #[DataProvider('ignoredProvider')]
    public function goesBackToTheOrderWhenNoStepIsPosted(string $method, array $body): void
    {
        $id     = $this->addOrder();
        $result = $this->page(OrderActionHandler::class, $method, ['order' => $id], $body);

        static::assertSame(
            ["/admin/extension/commerce/order?order={$id}&group=active", [], 'paid'],
            [$result->url, $result->messages, $this->storedOrder($id)['status']],
        );
    }

    #[Test]
    public function readsABodyThatIsNotAFormAsNoStep(): void
    {
        $id     = $this->addOrder();
        $result = (new OrderActionHandler())->handle(
            (new ServerRequest('POST', '/admin/extension/commerce/order-action'))->withQueryParams(['order' => $id]),
            $this->context(),
        );

        static::assertSame([[], 'paid'], [$result->messages, $this->storedOrder($id)['status']]);
    }

    #[Test]
    public function refundsThroughThePaymentProvider(): void
    {
        $id = $this->addOrder(['status' => 'dispatched']);
        $this->post(['order' => $id], ['action' => 'refund', 'amount' => '25.50']);

        static::assertSame([['pi_test', 2_550]], $this->gateway->refunds);
    }

    #[Test]
    public function refusesARefundWhenNoPaymentProviderIsSetUp(): void
    {
        $this->setUpHostLendingNoGateway();
        $id     = $this->addOrder();
        $result = $this->post(['order' => $id], ['action' => 'refund', 'amount' => '10']);

        static::assertSame(['danger', 0], [
            $result->messages[0]['level'] ?? null,
            (int) $this->storedOrder($id)['refunded_amount'],
        ]);
    }

    #[Test]
    public function saysWhenThePaymentProviderRefuses(): void
    {
        $this->gateway->refuses = true;
        $id                     = $this->addOrder();
        $result                 = $this->post(['order' => $id], ['action' => 'cancel']);

        static::assertSame(
            ['danger', 'paid'],
            [$result->messages[0]['level'] ?? null, $this->storedOrder($id)['status']],
        );
    }

    #[Test]
    public function saysWhenThereIsNoPaymentToRefund(): void
    {
        $id     = $this->addOrder(['stripe_payment_intent_id' => null]);
        $result = $this->post(['order' => $id], ['action' => 'refund', 'amount' => '10']);

        static::assertSame(
            [[
                'level' => 'danger',
                'text'  => 'Nothing was refunded: Order "ORD-2027-0001" has no Stripe payment to refund',
            ]],
            $result->messages,
        );
    }

    #[Test]
    public function sendsAnOrderThatIsNotThereBackToTheList(): void
    {
        $id     = $this->addOrder(['status' => 'pending']);
        $result = $this->post(['order' => $id], ['action' => 'cancel']);

        static::assertSame(
            [
                '/admin/extension/commerce/orders?group=active',
                [['level' => 'warning', 'text' => 'That order isn’t there.']],
                'pending',
            ],
            [$result->url, $result->messages, $this->storedOrder($id)['status']],
        );
    }

    /**
     * @param array<string, string>      $body
     * @param array<string, scalar|null> $stored
     */
    #[Test]
    #[DataProvider('stepProvider')]
    public function takesTheStepAndSaysSo(string $status, array $body, array $stored, string $message): void
    {
        $id     = $this->addOrder(['status' => $status]);
        $result = $this->post(['order' => $id, 'group' => 'all'], $body);
        $row    = $this->storedOrder($id);

        $actual = [];
        foreach (array_keys($stored) as $column) {
            $actual[$column] = $row[$column];
        }

        static::assertEquals(
            [
                ResultKind::Redirect,
                "/admin/extension/commerce/order?order={$id}&group=all",
                [['level' => 'success', 'text' => $message]],
                $stored,
            ],
            [$result->kind, $result->url, $result->messages, $actual],
        );
    }

    #[Override]
    protected function setUp(): void
    {
        $this->setUpHost();
    }

    /**
     * @param array<string, scalar> $query
     * @param array<string, string> $body
     */
    private function post(array $query, array $body): HandlerResult
    {
        return $this->page(OrderActionHandler::class, 'POST', $query, $body);
    }

    /**
     * Each email queued for the site, as its order, kind, refund amount and whether the refund was in full.
     *
     * @return list<array{int, string, int|null, int}>
     */
    private function queuedEmails(): array
    {
        return array_map(
            static fn(array $row): array => [
                (int) $row['order_id'],
                (string) $row['email'],
                null === $row['refund_amount'] ? null : (int) $row['refund_amount'],
                (int) $row['refund_full'],
            ],
            $this->database->query('SELECT * FROM commerce_order_email_queue ORDER BY queued_email_id', [])->toArray(),
        );
    }
}
