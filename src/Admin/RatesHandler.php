<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Admin;

use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Handler\HandlerInterface;
use Contenir\Extension\Api\Handler\HandlerResult;
use Contenir\Extension\Commerce\Persistence\Commerce;
use Contenir\Extension\Commerce\Shipping\RateGrid;
use Contenir\Extension\Commerce\Shipping\RateTable;
use LogicException;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

use function is_array;

/**
 * Shipping › Classes and rates: one grid with a row for each shipping class
 * (its name and weight) and, for each zone, a first-item and an
 * each-additional price, edited like a spreadsheet; blank prices mean no
 * rate. Saving posts back here and stores the whole grid at once; a grid
 * with problems is shown again with them, and nothing is saved.
 */
final class RatesHandler implements HandlerInterface
{
    public const string NAME = 'rates';

    private static function screen(RateGrid $grid): HandlerResult
    {
        return HandlerResult::template('shipping/rates', 'Classes and rates', ['grid' => $grid]);
    }

    /**
     * @throws DbModelException
     * @throws Throwable                   What saving throws, after rolling back.
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host can't make a service.
     */
    #[Override]
    public function handle(ServerRequestInterface $request, ExtensionContextInterface $context): HandlerResult
    {
        $table = new RateTable(Commerce::of($context), $context->clock());
        if ('POST' !== $request->getMethod()) {
            return self::screen($table->grid());
        }

        $body = $request->getParsedBody();
        $grid = $table->posted(is_array($body) ? $body : []);
        if (! $grid->isValid()) {
            return self::screen($grid);
        }

        $table->save($grid);

        return HandlerResult::redirect(Urls::handler(self::NAME))->withMessage('success', 'Classes and rates saved.');
    }
}
