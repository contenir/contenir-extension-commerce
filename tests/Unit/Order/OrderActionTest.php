<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Order;

use Contenir\Extension\Commerce\Order\OrderAction;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class OrderActionTest extends TestCase
{
    /**
     * @return array<string, array{OrderAction, string, string, bool}>
     */
    public static function actionProvider(): array
    {
        return [
            'processing' => [OrderAction::Processing, 'Mark processing', 'check', false],
            'dispatch'   => [OrderAction::Dispatch, 'Mark dispatched', 'truck', true],
            'deliver'    => [OrderAction::Deliver, 'Mark delivered', 'check', false],
            'collect'    => [OrderAction::Collect, 'Mark collected', 'check', false],
            'refund'     => [OrderAction::Refund, 'Refund…', 'receipt-refund', true],
            'cancel'     => [OrderAction::Cancel, 'Cancel and refund…', 'x', true],
        ];
    }

    #[Test]
    #[DataProvider('actionProvider')]
    public function labelsEachStepAndSaysWhetherItAsksFirst(
        OrderAction $action,
        string $label,
        string $icon,
        bool $asks,
    ): void {
        static::assertSame([$label, $icon, $asks], [$action->label(), $action->icon(), $action->asks()]);
    }

    #[Test]
    public function offersTheCarriers(): void
    {
        static::assertSame(['Australia Post', 'StarTrack', 'DHL', 'Other'], OrderAction::CARRIERS);
    }
}
