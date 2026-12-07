<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Admin;

use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Handler\HandlerInterface;
use Contenir\Extension\Api\Handler\HandlerResult;
use Contenir\Extension\Commerce\Form\Count;
use Contenir\Extension\Commerce\Persistence\Commerce;
use Contenir\Extension\Commerce\Shipping\ShippingRemoval;
use LogicException;
use Override;
use PhpDb\Sql\Exception\RuntimeException as SqlRuntimeException;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

use function array_slice;
use function count;
use function implode;
use function sprintf;

/**
 * Deletes the shipping class the rates grid posts (class=<id>), with its
 * rates, and goes back to the grid. A class any variant still ships as is
 * not deleted: the grid says how many variants and which, so staff can give
 * them another class first.
 */
final class ClassDeleteHandler implements HandlerInterface
{
    public const string NAME = 'class-delete';

    /**
     * How many variants the refusal names before "and n more".
     */
    private const int NAMED = 3;

    /**
     * The first few variants, then how many more.
     *
     * @param non-empty-list<string> $variants
     */
    private static function listed(array $variants): string
    {
        $named = implode(', ', array_slice($variants, offset: 0, length: self::NAMED));
        $more  = count($variants) - self::NAMED;

        return $more > 0 ? "{$named} and {$more} more" : $named;
    }

    /**
     * @throws DbModelException
     * @throws SqlRuntimeException         When the variants can't be read.
     * @throws Throwable                   What deleting throws, after rolling back.
     * @throws LogicException              When the host offers no site database.
     * @throws ContainerExceptionInterface When the host can't make a service.
     */
    #[Override]
    public function handle(ServerRequestInterface $request, ExtensionContextInterface $context): HandlerResult
    {
        $commerce = Commerce::of($context);
        $class    = $commerce->classes->find(Urls::id($request, 'class'));
        $back     = HandlerResult::redirect(Urls::handler(RatesHandler::NAME));
        if (null === $class) {
            return $back->withMessage('warning', 'That class isn’t there.');
        }

        if ('POST' !== $request->getMethod()) {
            return $back;
        }

        $removal  = new ShippingRemoval($commerce);
        $variants = $removal->variantsOf($class);
        if ([] !== $variants) {
            return $back->withMessage('danger', sprintf(
                '%s wasn’t deleted: %s %s as it (%s). Give %s another class first.',
                $class->name,
                Count::of(count($variants), 'variant', 'variants'),
                1 === count($variants) ? 'ships' : 'ship',
                self::listed($variants),
                1 === count($variants) ? 'it' : 'them',
            ));
        }

        $rates = $removal->deleteClass($class);

        return $back->withMessage(
            'success',
            "{$class->name} deleted, with its " . Count::of($rates, 'rate', 'rates') . '.',
        );
    }
}
