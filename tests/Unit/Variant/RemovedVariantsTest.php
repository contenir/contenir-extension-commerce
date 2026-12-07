<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Tests\Unit\Variant;

use Contenir\Extension\Commerce\Tests\TestAsset\Factory\VariantFactory;
use Contenir\Extension\Commerce\Variant\PostedVariants;
use Contenir\Extension\Commerce\Variant\RemovedVariants;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

#[Group('unit')]
final class RemovedVariantsTest extends TestCase
{
    #[Test]
    public function refusesToRemoveEachVariantAnOrderLineRefersTo(): void
    {
        $stored = [
            VariantFactory::stored(1, 'Kept', orderLines: 2),
            VariantFactory::stored(2, 'Unordered'),
            VariantFactory::stored(3, 'Once', orderLines: 1),
            VariantFactory::stored(4, 'Often', orderLines: 5),
        ];

        static::assertSame(
            [
                'Once is on an order, so it can’t be removed. Set its stock to 0 to stop selling it instead.',
                'Often is on 5 orders, so it can’t be removed. Set its stock to 0 to stop selling it instead.',
            ],
            RemovedVariants::problems(PostedVariants::read('[{"id": 1, "price": "1"}]'), $stored),
        );
    }
}
