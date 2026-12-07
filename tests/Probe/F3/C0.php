<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Admin;

use Contenir\Commerce\Model\Entity\VoucherEntity;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Handler\HandlerInterface;
use Contenir\Extension\Api\Handler\HandlerResult;
use Contenir\Extension\Api\Handler\ParentPage;
use Contenir\Extension\Commerce\Discount\VoucherEditor;
use Contenir\Extension\Commerce\Discount\VoucherForm;
use Contenir\Extension\Commerce\Persistence\Commerce;
use LogicException;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;

use function is_array;

/**
 * A voucher's screen (voucher=<id>), or a new voucher's (no id): its code,
 * Amount or Percentage and how much, the minimum spend, the use limit and
 * its first and last days; beside them, its status and how often it has
 * been used. Saving posts back here; a form with problems is shown again
 * with them, and nothing is saved.
 */
final class VoucherHandler implements HandlerInterface
{
    public const string NAME = 'voucher';

    /**
     * @throws DbModelException
     */
    private static function screen(VoucherEditor $editor, VoucherEntity $voucher, VoucherForm $form): HandlerResult
    {
        return HandlerResult::template(
            'vouchers/voucher',
            null === $voucher->voucherId ? 'New voucher' : $voucher->code,
            [
                'voucher' => $voucher,
                'form'    => $form,
                'status'  => $editor->status($voucher),
                'orders'  => $editor->orders($voucher),
            ],
            [],
            new ParentPage('Vouchers', VouchersHandler::NAME),
        );
    }

    /**
     * @throws DbModelException
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host can't make a service.
     */
    #[Override]
    public function handle(ServerRequestInterface $request, ExtensionContextInterface $context): HandlerResult
    {
        $commerce = Commerce::of($context);
        $editor   = new VoucherEditor($commerce, $context->clock());
        $id       = Urls::id($request, 'voucher');
        $voucher  = 0 === $id ? $commerce->vouchers->newEntity() : $editor->find($id);
        if (null === $voucher) {
            return HandlerResult::redirect(Urls::handler(VouchersHandler::NAME))->withMessage(
                'warning',
                'That voucher isn’t there.',
            );
        }

        if ('POST' !== $request->getMethod()) {
            return self::screen($editor, $voucher, VoucherForm::of($voucher));
        }

        $body = $request->getParsedBody();
        $form = $editor->posted($voucher, is_array($body) ? $body : []);
        if (! $form->isValid()) {
            return self::screen($editor, $voucher, $form);
        }

        return HandlerResult::redirect(Urls::handler(self::NAME, ['voucher' => $editor->save($voucher, $form)]))
            ->withMessage('success', "{$form->code} saved.");
    }
}
