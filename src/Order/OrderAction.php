<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Order;

/**
 * A step staff take on the order screen. Dispatch, refund and cancel ask
 * for more in a sheet first; the others happen as soon as they are chosen.
 */
enum OrderAction: string
{
    /**
     * The carriers Mark dispatched offers.
     *
     * @var list<string>
     */
    public const array CARRIERS = ['Australia Post', 'StarTrack', 'DHL', 'Other'];

    case Processing = 'processing';
    case Dispatch   = 'dispatch';
    case Deliver    = 'deliver';
    case Collect    = 'collect';
    case Refund     = 'refund';
    case Cancel     = 'cancel';

    /**
     * Whether it opens a sheet asking for more first.
     */
    public function asks(): bool
    {
        return match ($this) {
            self::Dispatch, self::Refund, self::Cancel => true,
            self::Processing, self::Deliver, self::Collect => false,
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Processing, self::Deliver, self::Collect => 'check',
            self::Dispatch => 'truck',
            self::Refund => 'receipt-refund',
            self::Cancel => 'x',
        };
    }

    /**
     * The label of its button or menu item; a sheet's ends with an ellipsis,
     * as it asks for more before anything happens. A cancel refunds a paid
     * order; OrderActions names one that doesn't.
     */
    public function label(): string
    {
        return match ($this) {
            self::Processing => 'Mark processing',
            self::Dispatch => 'Mark dispatched',
            self::Deliver => 'Mark delivered',
            self::Collect => 'Mark collected',
            self::Refund => 'Refund…',
            self::Cancel => 'Cancel and refund…',
        };
    }
}
