<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Admin;

use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Handler\HandlerInterface;
use Contenir\Extension\Api\Handler\HandlerResult;
use Contenir\Extension\Commerce\Discount\VoucherEditor;
use Contenir\Extension\Commerce\Discount\VoucherStatus;
use Contenir\Extension\Commerce\Discount\VoucherTerms;
use Contenir\Extension\Commerce\Persistence\Commerce;
use LogicException;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Ends the voucher its screen posts (voucher=<id>) now, so buyers can't use
 * it again while the orders that used it keep it: its last day becomes
 * today. A voucher that hasn't started, or has already ended, is left alone.
 */
final class VoucherEndHandler implements HandlerInterface
{
    public const string NAME = 'voucher-end';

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

        $status = $editor->status($voucher);
        if (VoucherStatus::Scheduled === $status) {
            return $back->withMessage('warning', "{$voucher->code} hasn’t started yet: change its dates instead.");
        }

        if (VoucherStatus::Expired === $status) {
            return $back->withMessage('info', "{$voucher->code} has already ended.");
        }

        $editor->end($voucher);
        $lastDay = VoucherTerms::lastDay($voucher)?->format('j M Y') ?? '';

        return $back->withMessage('success', "{$voucher->code} ended: its last day is {$lastDay}.");
    }
}
