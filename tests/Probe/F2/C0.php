<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Discount;

use Contenir\Commerce\Model\Entity\VoucherEntity;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Commerce\Persistence\Commerce;
use Psr\Clock\ClockInterface;

use function array_map;

/**
 * The vouchers for their screens: the list, newest first, with each one's
 * status now; one voucher and its form; and saving a checked form, refusing
 * a code another voucher has. Saving never changes how many times a voucher
 * has been used: only a completed payment does that. Dates are read in the
 * time zone of the host's clock.
 */
final readonly class VoucherEditor
{
    public function __construct(
        private Commerce $commerce,
        private ClockInterface $clock,
    ) {}

    /**
     * Deletes a voucher no order has used.
     *
     * @throws DbModelException
     */
    public function delete(VoucherEntity $voucher): void
    {
        $this->commerce->em->delete($voucher);
    }

    /**
     * Ends the voucher now, so it can't be used again; the orders that used
     * it keep it in their history.
     *
     * @throws DbModelException
     */
    public function end(VoucherEntity $voucher): void
    {
        $now              = $this->clock->now();
        $voucher->endsAt  = $now;
        $voucher->updated = $now;
        $this->commerce->em->save($voucher);
    }

    /**
     * @throws DbModelException
     */
    public function find(int $id): ?VoucherEntity
    {
        return $this->commerce->vouchers->find($id);
    }

    /**
     * How many orders used the voucher, paid or not: an order records its
     * voucher when it is placed.
     *
     * @throws DbModelException
     */
    public function orders(VoucherEntity $voucher): int
    {
        return null === $voucher->voucherId ? 0 : $this->commerce->orders->count(['voucherId' => $voucher->voucherId]);
    }

    /**
     * What staff posted for the voucher, checked, with a code another
     * voucher has refused.
     *
     * @param array<array-key, mixed> $posted
     *
     * @throws DbModelException
     */
    public function posted(VoucherEntity $voucher, array $posted): VoucherForm
    {
        $form  = VoucherForm::posted($posted, $this->clock->now()->getTimezone());
        $other = '' === $form->code ? null : $this->commerce->vouchers->findOneBy(['code' => $form->code]);

        return (
            null === $other || $other->voucherId === $voucher->voucherId
                ? $form
                : $form->withErrors(['code' => "Another voucher has the code {$form->code}."])
        );
    }

    /**
     * Every voucher, newest first, as the list shows it.
     *
     * @return list<VoucherRow>
     *
     * @throws DbModelException
     */
    public function rows(): array
    {
        $now = $this->clock->now();

        return array_map(
            static fn(VoucherEntity $voucher): VoucherRow => new VoucherRow($voucher, VoucherStatus::of(
                $voucher,
                $now,
            )),
            $this->commerce->vouchers->findBy([], ['voucherId' => 'DESC']),
        );
    }

    /**
     * Saves a checked form to the voucher, returning its id.
     *
     * @throws DbModelException
     */
    public function save(VoucherEntity $voucher, VoucherForm $form): int
    {
        $now                    = $this->clock->now();
        $zone                   = $now->getTimezone();
        $voucher->code          = $form->code;
        $voucher->discountType  = $form->type;
        $voucher->discountValue = $form->value();
        $voucher->minimumSpend  = $form->minimumSpend();
        $voucher->usageLimit    = $form->usageLimit();
        $voucher->startsAt      = $form->startsAt($zone);
        $voucher->endsAt        = $form->endsAt($zone);
        $voucher->updated       = $now;
        $voucher->created       ??= $now;
        $this->commerce->em->save($voucher);

        return $voucher->voucherId ?? 0;
    }

    public function status(VoucherEntity $voucher): VoucherStatus
    {
        return VoucherStatus::of($voucher, $this->clock->now());
    }
}
