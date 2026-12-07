<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce;

use Contenir\Extension\Api\ExtensionInterface;
use Contenir\Extension\Api\Registry;
use Override;

/**
 * The commerce add-on: a shop's admin in Contenir CMS, over
 * contenir/contenir-commerce. It declares nothing yet; its screens follow.
 */
final readonly class CommerceExtension implements ExtensionInterface
{
    public const string HANDLE = 'commerce';

    #[Override]
    public function register(Registry $registry): void {}
}
