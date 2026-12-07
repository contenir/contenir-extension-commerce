<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Discount;

use Contenir\Commerce\Discount\VoucherDiscountType;
use Contenir\Commerce\Model\Entity\VoucherEntity;
use Contenir\Extension\Commerce\Form\Day;
use Contenir\Extension\Commerce\Form\Decimal;
use DateTimeImmutable;
use DateTimeZone;

use function is_string;
use function trim;

/**
 * A voucher's form, as stored or as staff posted it, with what is wrong with
 * it: the code (letters and numbers, kept in upper case), Amount or
 * Percentage and how much, the minimum spend, the use limit (once, any
 * number of times, or a limit it already has), and the first and last days
 * it can be used, in the site's time zone. VoucherCheck says what is wrong
 * with what staff posted.
 */
final readonly class VoucherForm
{
    public const int CODE_LENGTH = 64;

    /**
     * Two decimals for cents, and for hundredths of a percent.
     */
    private const int PLACES = 2;

    /**
     * @param array<string, string> $errors What is wrong, by field: code, amount, minimum, limit, starts or ends
     *
     * @mago-expect lint:excessive-parameter-list One parameter for each field of the form.
     */
    public function __construct(
        public string $code = '',
        public VoucherDiscountType $type = VoucherDiscountType::Amount,
        public string $amount = '',
        public string $minimum = '',
        public string $limit = '',
        public string $starts = '',
        public string $ends = '',
        public array $errors = [],
    ) {}

    public static function of(VoucherEntity $voucher): self
    {
        return new self(
            $voucher->code,
            $voucher->discountType,
            VoucherDiscountType::Percentage === $voucher->discountType
                ? Decimal::trimmed($voucher->discountValue, self::PLACES)
                : Decimal::format($voucher->discountValue, self::PLACES),
            null === $voucher->minimumSpend ? '' : Decimal::format($voucher->minimumSpend, self::PLACES),
            null === $voucher->usageLimit ? '' : (string) $voucher->usageLimit,
            $voucher->startsAt?->format('Y-m-d') ?? '',
            VoucherTerms::lastDay($voucher)?->format('Y-m-d') ?? '',
        );
    }

    /**
     * What staff posted, checked.
     *
     * @param array<array-key, mixed> $posted
     */
    public static function posted(array $posted, DateTimeZone $zone): self
    {
        $text = static fn(string $name): string => is_string($posted[$name] ?? null) ? trim($posted[$name]) : '';
        $form = new self(
            VoucherEntity::normaliseCode($text('code')),
            VoucherDiscountType::tryFrom($text('type')) ?? VoucherDiscountType::Amount,
            $text('amount'),
            $text('minimum'),
            $text('limit'),
            $text('starts'),
            $text('ends'),
        );

        return $form->withErrors(VoucherCheck::of($form, $zone));
    }

    /**
     * The moment the voucher stops working: the start of the day after its
     * last day, or null for no end.
     */
    public function endsAt(DateTimeZone $zone): ?DateTimeImmutable
    {
        return Day::start($this->ends, $zone)?->modify('+1 day');
    }

    public function isValid(): bool
    {
        return [] === $this->errors;
    }

    /**
     * The minimum spend in cents, or null for none.
     */
    public function minimumSpend(): ?int
    {
        return Decimal::parse($this->minimum, self::PLACES);
    }

    /**
     * The first moment the voucher can be used, or null for no start.
     */
    public function startsAt(DateTimeZone $zone): ?DateTimeImmutable
    {
        return Day::start($this->starts, $zone);
    }

    /**
     * How many paid orders may use the voucher, or null for any number.
     */
    public function usageLimit(): ?int
    {
        return '' === $this->limit ? null : (int) $this->limit;
    }

    /**
     * Cents off for an amount, or hundredths of a percent off for a
     * percentage.
     */
    public function value(): int
    {
        return Decimal::parse($this->amount, self::PLACES) ?? 0;
    }

    /**
     * The same form with more problems.
     *
     * @param array<string, string> $errors
     */
    public function withErrors(array $errors): self
    {
        return new self(
            $this->code,
            $this->type,
            $this->amount,
            $this->minimum,
            $this->limit,
            $this->starts,
            $this->ends,
            [...$this->errors, ...$errors],
        );
    }
}
