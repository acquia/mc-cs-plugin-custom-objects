<?php

declare(strict_types=1);

namespace MauticPlugin\CustomObjectsBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomButtonEvent;
use MauticPlugin\CustomObjectsBundle\Entity\CustomItem;
use MauticPlugin\CustomObjectsBundle\Entity\CustomObject;
use MauticPlugin\CustomObjectsBundle\EventListener\CustomItemButtonSubscriber;
use MauticPlugin\CustomObjectsBundle\Exception\ForbiddenException;
use MauticPlugin\CustomObjectsBundle\Provider\CustomItemPermissionProvider;
use MauticPlugin\CustomObjectsBundle\Provider\CustomItemRouteProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\InputBag;
use Symfony\Component\HttpFoundation\Request;
use Mautic\CoreBundle\Translation\Translator;

class CustomItemButtonSubscriberTest extends TestCase
{
    private const OBJECT_ID  = 555;
    private const ITEM_ID    = 222;
    private const CONTACT_ID = 84;

    /**
     * @var MockObject|CustomItemPermissionProvider
     */
    private $permissionProvider;

    /**
     * @var MockObject|CustomItemRouteProvider
     */
    private $routeProvider;

    /**
     * @var MockObject|Translator
     */
    private $translator;

    /**
     * @var MockObject|CustomItem
     */
    private $customItem;

    /**
     * @var MockObject|Request
     */
    private $request;

    /**
     * @var MockObject|CustomButtonEvent
     */
    private $event;

    /**
     * @var CustomItemButtonSubscriber
     */
    private $subscrber;

    protected function setUp(): void
    {
        parent::setUp();

        $this->permissionProvider = $this->createMock(CustomItemPermissionProvider::class);
        $this->routeProvider      = $this->createMock(CustomItemRouteProvider::class);
        $this->translator         = $this->createMock(Translator::class);
        $this->request            = $this->createMock(Request::class);
        $this->customItem         = $this->createMock(CustomItem::class);
        $this->event              = $this->createMock(CustomButtonEvent::class);
        $this->subscrber          = new CustomItemButtonSubscriber(
            $this->permissionProvider,
            $this->routeProvider,
            $this->translator
        );
    }

    public function testInjectViewButtonsForListRouteOnContactDetailPage(): void
    {
        $this->event->expects($this->any())
            ->method('getRoute')
            ->willReturnCallback(function (bool $withParams = false) {
                return $withParams
                    ? [CustomItemRouteProvider::ROUTE_LIST, ['objectId' => self::OBJECT_ID]]
                    : CustomItemRouteProvider::ROUTE_LIST;
            });

        $this->event->expects($this->exactly(3))
            ->method('getRequest')
            ->willReturn($this->request);

        $this->request->query = new InputBag(['filterEntityId' => self::CONTACT_ID, 'filterEntityType' => 'contact']);

        $this->permissionProvider->expects($this->once())
            ->method('canCreate')
            ->with(self::OBJECT_ID);

        $this->routeProvider->expects($this->once())
            ->method('buildUnlinkRoute')
            ->with(self::ITEM_ID, 'contact', self::CONTACT_ID)
            ->willReturn('generated/route');

        $this->translator->expects($this->once())
            ->method('trans')
            ->with('custom.item.unlink')
            ->willReturn('translated string');

        $this->customItem->expects($this->once())
            ->method('getId')
            ->willReturn(self::ITEM_ID);

        $this->event->expects($this->once())
            ->method('getItem')
            ->willReturn($this->customItem);

        $this->customItem->method('getCustomObject')
            ->willReturn(new CustomObject());

        $this->event->expects($this->once())
            ->method('addButton')->willReturnSelf()
            ->with([
                'attr' => [
                    'href'        => '#',
                    'onclick'     => "CustomObjects.unlinkCustomItemFromEntity(this, event, 555, 'contact', 84, 'custom-object-555');",
                    'data-action' => 'generated/route',
                    'data-toggle' => '',
                ],
                'btnText'   => 'translated string',
                'iconClass' => 'ri-link-unlink',
                'priority'  => 500,
            ]);

        $this->subscrber->injectViewButtons($this->event);
    }

    public function testInjectViewButtonsForListRoute(): void
    {
        $this->event->expects($this->any())
            ->method('getRoute')
            ->willReturnCallback(function (bool $withParams = false) {
                return $withParams
                    ? [CustomItemRouteProvider::ROUTE_LIST, ['objectId' => self::OBJECT_ID]]
                    : CustomItemRouteProvider::ROUTE_LIST;
            });

        $this->event->expects($this->exactly(2))
            ->method('getRequest')
            ->willReturn($this->request);

        $this->request->query = new InputBag([]);

        $this->customItem->expects($this->any())
            ->method('getId')
            ->willReturn(self::ITEM_ID);

        $this->event->expects($this->once())
            ->method('getItem')
            ->willReturn($this->customItem);

        $this->permissionProvider->expects($this->once())
            ->method('canDelete')
            ->with($this->customItem);

        $this->routeProvider->expects($this->once())
            ->method('buildDeleteRoute')
            ->with(self::OBJECT_ID, self::ITEM_ID)
            ->willReturn('generated/delete/route');

        $this->permissionProvider->expects($this->once())
            ->method('canClone')
            ->with($this->customItem);

        $this->routeProvider->expects($this->once())
            ->method('buildCloneRoute')
            ->with(self::OBJECT_ID, self::ITEM_ID)
            ->willReturn('generated/clone/route');

        $this->permissionProvider->expects($this->once())
            ->method('canEdit')
            ->with($this->customItem);

        $this->routeProvider->expects($this->once())
            ->method('buildEditRoute')
            ->with(self::OBJECT_ID, self::ITEM_ID)
            ->willReturn('generated/edit/route');

        $this->permissionProvider->expects($this->exactly(2))
            ->method('canCreate')
            ->with(self::OBJECT_ID);

        $this->routeProvider->expects($this->once())
            ->method('buildNewRoute')
            ->with(self::OBJECT_ID)
            ->willReturn('generated/new/route');

        $this->routeProvider->expects($this->once())
            ->method('buildNewImportRoute')
            ->with(self::OBJECT_ID)
            ->willReturn('generated/new/import/route');

        $this->permissionProvider->expects($this->exactly(2))
            ->method('canViewAtAll')
            ->with(self::OBJECT_ID);

        $this->routeProvider->expects($this->once())
            ->method('buildListImportRoute')
            ->with(self::OBJECT_ID)
            ->willReturn('generated/list/import/route');

        $this->routeProvider->expects($this->once())
            ->method('buildBatchDeleteRoute')
            ->with(self::OBJECT_ID)
            ->willReturn('generated/batch/delete/route');
        $matcher = $this->exactly(4);

        $this->translator->expects($matcher)
            ->method('trans')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame('custom.item.delete.confirm', $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame('mautic.core.form.delete', $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 3) {
                $this->assertSame('mautic.core.form.cancel', $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 4) {
                $this->assertSame('mautic.core.form.confirmbatchdelete', $parameters[0]);
            }
            return 'translated string';
        });
        $matcher = $this->exactly(8);

        $this->event->expects($matcher)
            ->method('addButton')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame([
                    'attr' => [
                        'href'                  => 'generated/delete/route',
                        'data-toggle'           => 'confirmation',
                        'data-message'          => 'translated string',
                        'data-confirm-text'     => 'translated string',
                        'data-confirm-callback' => 'executeAction',
                        'data-cancel-text'      => 'translated string',
                        'data-cancel-callback'  => 'dismissConfirmation',
                    ],
                    'btnText'   => 'mautic.core.form.delete',
                    'iconClass' => 'ri-delete-bin-line',
                    'priority'  => 0,
                ], $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame([
                    'attr' => [
                        'href' => 'generated/clone/route',
                    ],
                    'btnText'   => 'mautic.core.form.clone',
                    'iconClass' => 'ri-file-copy-line',
                    'priority'  => 300,
                ], $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 3) {
                $this->assertSame([
                    'attr' => [
                        'href' => 'generated/edit/route',
                        'class' => 'btn btn-primary',
                    ],
                    'btnText'   => 'mautic.core.form.edit',
                    'iconClass' => 'ri-edit-line',
                    'priority'  => 500,
                ], $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 4) {
                $this->assertSame([
                    'attr' => [
                        'href' => 'generated/new/route',
                        'class' => 'btn btn-primary',
                    ],
                    'btnText'   => 'mautic.core.form.new',
                    'iconClass' => 'ri-add-line',
                    'priority'  => 500,
                ], $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 5) {
                $this->assertSame([
                    'attr' => [
                        'href' => 'generated/new/import/route',
                    ],
                    'btnText'   => 'mautic.lead.import',
                    'iconClass' => 'ri-upload-line',
                    'priority'  => 350,
                ], $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 6) {
                $this->assertSame([
                    'attr' => [
                        'href' => 'generated/list/import/route',
                    ],
                    'btnText'   => 'mautic.lead.lead.import.index',
                    'iconClass' => 'ri-history-line',
                    'priority'  => 300,
                ], $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 7) {
                $this->assertSame([
                    'attr' => [
                        'href'        => '',
                        'data-method' => 'POST',
                    ],
                    'btnText'   => 'custom.item.export',
                    'iconClass' => 'ri-file-text-line',
                    'priority'  => 250,
                ], $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 8) {
                $this->assertSame([
                    'confirm' => [
                        'message'       => 'translated string',
                        'confirmAction' => 'generated/batch/delete/route',
                        'template'      => 'batchdelete',
                    ],
                    'btnText'   => 'mautic.core.form.delete',
                    'iconClass' => 'ri-delete-bin-line',
                ], $parameters[0]);
            }
            return $this->event;
        });

        $this->subscrber->injectViewButtons($this->event);
    }

    public function testInjectViewButtonsForListRouteIfForbidden(): void
    {
        $this->event->expects($this->any())
            ->method('getRoute')
            ->willReturnCallback(function (bool $withParams = false) {
                return $withParams
                    ? [CustomItemRouteProvider::ROUTE_LIST, ['objectId' => self::OBJECT_ID]]
                    : CustomItemRouteProvider::ROUTE_LIST;
            });

        $this->event->expects($this->exactly(2))
            ->method('getRequest')
            ->willReturn($this->request);

        $this->request->query = new InputBag([]);

        $this->customItem->expects($this->any())
            ->method('getId')
            ->willReturn(self::ITEM_ID);

        $this->event->expects($this->once())
            ->method('getItem')
            ->willReturn($this->customItem);

        $this->permissionProvider->expects($this->once())
            ->method('canDelete')
            ->with($this->customItem)
            ->will($this->throwException(new ForbiddenException('delete')));

        $this->routeProvider->expects($this->never())
            ->method('buildDeleteRoute');

        $this->permissionProvider->expects($this->once())
            ->method('canClone')
            ->with($this->customItem)
            ->will($this->throwException(new ForbiddenException('clone')));

        $this->routeProvider->expects($this->never())
            ->method('buildCloneRoute');

        $this->permissionProvider->expects($this->once())
            ->method('canEdit')
            ->with($this->customItem)
            ->will($this->throwException(new ForbiddenException('edit')));

        $this->routeProvider->expects($this->never())
            ->method('buildEditRoute');

        $this->permissionProvider->expects($this->once())
            ->method('canCreate')
            ->with(self::OBJECT_ID)
            ->will($this->throwException(new ForbiddenException('create')));

        $this->routeProvider->expects($this->never())
            ->method('buildNewRoute');

        $this->routeProvider->expects($this->never())
            ->method('buildNewImportRoute');

        $this->routeProvider->expects($this->never())
            ->method('buildListImportRoute');

        $this->routeProvider->expects($this->never())
            ->method('buildBatchDeleteRoute');

        $this->event->expects($this->never())
            ->method('addButton')->willReturnSelf();

        $this->subscrber->injectViewButtons($this->event);
    }

    public function testInjectViewButtonsForViewRoute(): void
    {
        $this->event->expects($this->any())
            ->method('getRoute')
            ->willReturnCallback(function (bool $withParams = false) {
                return $withParams
                    ? [CustomItemRouteProvider::ROUTE_VIEW, ['objectId' => self::OBJECT_ID]]
                    : CustomItemRouteProvider::ROUTE_VIEW;
            });

        $this->customItem->expects($this->any())
            ->method('getId')
            ->willReturn(self::ITEM_ID);

        $this->event->expects($this->once())
            ->method('getItem')
            ->willReturn($this->customItem);

        $this->permissionProvider->expects($this->once())
            ->method('canDelete')
            ->with($this->customItem);

        $this->routeProvider->expects($this->once())
            ->method('buildDeleteRoute')
            ->with(self::OBJECT_ID, self::ITEM_ID)
            ->willReturn('generated/delete/route');

        $this->permissionProvider->expects($this->once())
            ->method('canClone')
            ->with($this->customItem);

        $this->routeProvider->expects($this->once())
            ->method('buildCloneRoute')
            ->with(self::OBJECT_ID, self::ITEM_ID)
            ->willReturn('generated/clone/route');

        $this->permissionProvider->expects($this->once())
            ->method('canEdit')
            ->with($this->customItem);

        $this->routeProvider->expects($this->once())
            ->method('buildEditRoute')
            ->with(self::OBJECT_ID, self::ITEM_ID)
            ->willReturn('generated/edit/route');

        $this->routeProvider->expects($this->any())
            ->method('buildListRoute')
            ->with(self::OBJECT_ID)
            ->willReturn('generated/list/route');
        $matcher = $this->exactly(3);

        $this->event->expects($matcher)
            ->method('addButton')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame([
                    'attr' => [
                        'href'                  => 'generated/delete/route',
                        'data-toggle'           => 'confirmation',
                        'data-message'          => '',
                        'data-confirm-text'     => '',
                        'data-confirm-callback' => 'executeAction',
                        'data-cancel-text'      => '',
                        'data-cancel-callback'  => 'dismissConfirmation',
                    ],
                    'btnText'   => 'mautic.core.form.delete',
                    'iconClass' => 'ri-delete-bin-line',
                    'priority'  => 0,
                ], $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame([
                    'attr' => [
                        'href' => 'generated/clone/route',
                    ],
                    'btnText'   => 'mautic.core.form.clone',
                    'iconClass' => 'ri-file-copy-line',
                    'priority'  => 300,
                ], $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 3) {
                $this->assertSame([
                    'attr' => [
                        'href' => 'generated/edit/route',
                        'class' => 'btn btn-primary',
                    ],
                    'btnText'   => 'mautic.core.form.edit',
                    'iconClass' => 'ri-edit-line',
                    'priority'  => 500,
                ], $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 4) {
                $this->assertSame([
                    'attr' => [
                        'href' => 'generated/list/route',
                    ],
                    'btnText'   => 'mautic.core.form.close',
                    'iconClass' => 'fa fa-fw fa-remove',
                    'priority'  => 400,
                ], $parameters[0]);
            }
            return $this->event;
        });

        $this->subscrber->injectViewButtons($this->event);
    }
}
