<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Admin;

use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Handler\HandlerInterface;
use Contenir\Extension\Api\Handler\HandlerResult;
use Contenir\Extension\Commerce\Discount\VoucherEditor;
use Contenir\Extension\Commerce\Form\Count;
use Contenir\Extension\Commerce\Persistence\Commerce;
use LogicException;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Deletes the voucher its screen posts (voucher=<id>), if no order has used
 * it, and goes back to the vouchers. A voucher an order used is not deleted,
 * so the order's history keeps it: the screen offers to end it instead.
 */
final class VoucherDeleteHandler implements HandlerInterface
{
    public const string NAME = 'voucher-delete';

    /**
     * @throws DbModelException
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host can't make a service.
     */
    #[Override]
    public function handle(ServerRequestInterface $request, ExtensionContextInterface $context): HandlerResult
    {
        $editor  = new VoucherEditor(Commerce::of($context), $context->clock());
        $voucher = $editor->find(Urls::id($request, 'voucher'));
        if (null === $voucher) {
            return HandlerResult::redirect(Urls::handler(VouchersHandler::NAME))->withMessage(
                'warning',
                'That voucher isn’t there.',
            );
        }

        $back = HandlerResult::redirect(Urls::handler(VoucherHandler::NAME, ['voucher' => $voucher->voucherId ?? 0]));
        if ('POST' !== $request->getMethod()) {
            return $back;
        }

        $orders = $editor->orders($voucher);
        if ($orders > 0) {
            return $back->withMessage(
                'danger',
                "{$voucher->code} wasn’t deleted: "
                    . Count::of($orders, 'order', 'orders')
                    . ' used it, and their history keeps it. End it instead, so it can’t be used again.',
            );
        }

        $editor->delete($voucher);

        return HandlerResult::redirect(Urls::handler(VouchersHandler::NAME))->withMessage(
            'success',
            "{$voucher->code} deleted.",
        );
    }
}
