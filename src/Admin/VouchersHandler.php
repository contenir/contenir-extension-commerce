<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Admin;

use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Handler\HandlerInterface;
use Contenir\Extension\Api\Handler\HandlerResult;
use Contenir\Extension\Commerce\Discount\VoucherEditor;
use Contenir\Extension\Commerce\Persistence\Commerce;
use LogicException;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Discounts › Vouchers: every voucher code, newest first, with what it takes
 * off, when it can be used, how often it has been used against its limit,
 * and its status now. A code opens its voucher, and Add starts a new one.
 */
final class VouchersHandler implements HandlerInterface
{
    public const string NAME = 'vouchers';

    /**
     * @throws DbModelException
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host can't make a service.
     */
    #[Override]
    public function handle(ServerRequestInterface $request, ExtensionContextInterface $context): HandlerResult
    {
        return HandlerResult::template('vouchers/index', 'Vouchers', [
            'vouchers' => (new VoucherEditor(Commerce::of($context), $context->clock()))->rows(),
        ]);
    }
}
