<?php

declare(strict_types=1);

namespace Contenir\Extension\Commerce\Admin;

use Contenir\Commerce\Model\Entity\ShippingZoneEntity;
use Contenir\Db\Model\Exception\ExceptionInterface as DbModelException;
use Contenir\Extension\Api\Context\ExtensionContextInterface;
use Contenir\Extension\Api\Handler\HandlerInterface;
use Contenir\Extension\Api\Handler\HandlerResult;
use Contenir\Extension\Api\Handler\ParentPage;
use Contenir\Extension\Commerce\Persistence\Commerce;
use Contenir\Extension\Commerce\Shipping\ZoneEditor;
use Contenir\Extension\Commerce\Shipping\ZoneForm;
use LogicException;
use Override;
use Psr\Container\ContainerExceptionInterface;
use Psr\Http\Message\ServerRequestInterface;
use Throwable;

use function is_array;

/**
 * A zone's screen (zone=<id>), or a new zone's (no id): its name and a
 * searchable checklist of countries, where a country another zone holds
 * shows that zone and can't be ticked; beside them, the classes with no rate
 * there. Saving posts back here and stores the name and countries together;
 * a form with problems is shown again with them, and nothing is saved.
 */
final class ZoneHandler implements HandlerInterface
{
    public const string NAME = 'zone';

    /**
     * @throws DbModelException
     */
    private static function screen(ZoneEditor $editor, ShippingZoneEntity $zone, ZoneForm $form): HandlerResult
    {
        return HandlerResult::template(
            'shipping/zone',
            null === $zone->shippingZoneId ? 'New zone' : $zone->name,
            [
                'zone'    => $zone,
                'form'    => $form,
                'known'   => $editor->known($zone),
                'taken'   => $editor->taken($zone),
                'unrated' => $editor->unrated($zone),
            ],
            [],
            new ParentPage('Zones', ZonesHandler::NAME),
        );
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
        $editor = new ZoneEditor(Commerce::of($context), $context->clock());
        $id     = Urls::id($request, 'zone');
        $zone   = 0 === $id ? $editor->create() : $editor->find($id);
        if (null === $zone) {
            return HandlerResult::redirect(Urls::handler(ZonesHandler::NAME))->withMessage(
                'warning',
                'That zone isn’t there.',
            );
        }

        if ('POST' !== $request->getMethod()) {
            return self::screen($editor, $zone, $editor->form($zone));
        }

        $body = $request->getParsedBody();
        $form = ZoneForm::posted(is_array($body) ? $body : [], $editor->known($zone), $editor->taken($zone));
        if (! $form->isValid()) {
            return self::screen($editor, $zone, $form);
        }

        return HandlerResult::redirect(Urls::handler(self::NAME, ['zone' => $editor->save($zone, $form)]))->withMessage(
            'success',
            "{$form->name} saved.",
        );
    }
}
