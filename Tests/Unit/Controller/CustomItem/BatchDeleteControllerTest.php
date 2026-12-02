<?php

declare(strict_types=1);

namespace MauticPlugin\CustomObjectsBundle\Tests\Unit\Controller\CustomItem;

use Doctrine\Persistence\ManagerRegistry;
use Mautic\CoreBundle\Factory\ModelFactory;
use Mautic\CoreBundle\Helper\CoreParametersHelper;
use Mautic\CoreBundle\Helper\UserHelper;
use Mautic\CoreBundle\Security\Permissions\CorePermissions;
use Mautic\CoreBundle\Service\FlashBag;
use Mautic\CoreBundle\Translation\Translator;
use MauticPlugin\CustomObjectsBundle\Controller\CustomItem\BatchDeleteController;
use MauticPlugin\CustomObjectsBundle\Entity\CustomItem;
use MauticPlugin\CustomObjectsBundle\Exception\ForbiddenException;
use MauticPlugin\CustomObjectsBundle\Exception\NotFoundException;
use MauticPlugin\CustomObjectsBundle\Model\CustomItemModel;
use MauticPlugin\CustomObjectsBundle\Provider\CustomItemPermissionProvider;
use MauticPlugin\CustomObjectsBundle\Provider\CustomItemRouteProvider;
use MauticPlugin\CustomObjectsBundle\Provider\SessionProvider;
use MauticPlugin\CustomObjectsBundle\Provider\SessionProviderFactory;
use MauticPlugin\CustomObjectsBundle\Tests\Unit\Controller\ControllerTestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class BatchDeleteControllerTest extends ControllerTestCase
{
    private $customItemModel;
    private $sessionProvider;
    private $flashBag;
    private $permissionProvider;
    private $routeProvider;

    /**
     * @var BatchDeleteController
     */
    private $batchDeleteController;

    protected function setUp(): void
    {
        parent::setUp();

        $doctrine             = $this->createMock(ManagerRegistry::class);
        $modelFactory         = $this->createMock(ModelFactory::class);
        $userHelper           = $this->createMock(UserHelper::class);
        $coreParametersHelper = $this->createMock(CoreParametersHelper::class);
        $dispatcher           = $this->createMock(EventDispatcherInterface::class);
        $translator           = $this->createMock(Translator::class);
        $this->flashBag       = $this->createMock(FlashBag::class);
        $this->requestStack   = $this->createMock(RequestStack::class);
        $security             = $this->createMock(CorePermissions::class);
        $sessionProviderFactory      = $this->createMock(SessionProviderFactory::class);
        $this->customItemModel       = $this->createMock(CustomItemModel::class);
        $this->sessionProvider       = $this->createMock(SessionProvider::class);
        $this->permissionProvider    = $this->createMock(CustomItemPermissionProvider::class);
        $this->routeProvider         = $this->createMock(CustomItemRouteProvider::class);
        $this->request               = $this->createMock(Request::class);
        $this->batchDeleteController = new BatchDeleteController(
            $doctrine,
            $modelFactory,
            $userHelper,
            $coreParametersHelper,
            $dispatcher,
            $translator,
            $this->flashBag,
            $this->requestStack,
            $security,
            $this->permissionProvider,
            $this->routeProvider,
            $this->customItemModel,
            $sessionProviderFactory
        );

        $this->addSymfonyDependencies($this->batchDeleteController);

        $this->request->method('isXmlHttpRequest')->willReturn(true);
        $sessionProviderFactory->method('createItemProvider')->willReturn($this->sessionProvider);
    }

    public function testDeleteActionIfCustomItemNotFound(): void
    {
        $this->request
            ->method('get')
            ->willReturnMap(
                [
                    ['ids', '[]', '[13, 14]'],
                ]
            );

        $this->customItemModel->expects($this->exactly(2))
            ->method('fetchEntity')
            ->will($this->throwException(new NotFoundException()));

        $this->customItemModel->expects($this->never())
            ->method('delete');

        $this->flashBag->expects($this->once())
            ->method('add')
            ->with('custom.item.error.items.not.found', ['%ids%' => '13,14'], FlashBag::LEVEL_ERROR);

        $this->batchDeleteController->deleteAction(33);
    }

    public function testDeleteActionIfCustomItemForbidden(): void
    {
        $this->request
            ->method('get')
            ->willReturnMap(
                [
                    ['ids', '[]', '[13, 14]'],
                ]
            );

        $this->customItemModel->expects($this->exactly(2))
            ->method('fetchEntity')
            ->willReturn($this->createMock(CustomItem::class));

        $this->permissionProvider->expects($this->exactly(2))
            ->method('canDelete')
            ->will($this->throwException(new ForbiddenException('delete')));

        $this->customItemModel->expects($this->never())
            ->method('delete');

        $this->flashBag->expects($this->once())
            ->method('add')
            ->with('custom.item.error.items.denied', ['%ids%' => '13,14'], FlashBag::LEVEL_ERROR);

        $this->batchDeleteController->deleteAction(33);
    }

    public function testDeleteAction(): void
    {
        $customItem13 = $this->createMock(CustomItem::class);
        $customItem14 = $this->createMock(CustomItem::class);

        $this->request
            ->method('get')
            ->willReturnMap(
                [
                    ['ids', '[]', '[13, 14]'],
                ]
            );
        $matcher = $this->exactly(2);

        $this->customItemModel->expects($matcher)
            ->method('fetchEntity')->willReturnCallback(function (...$parameters) use ($matcher, $customItem13) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals(13, $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals(14, $parameters[0]);
            }
            return $customItem13;
        });
        $matcher = $this->exactly(2);

        $this->customItemModel->expects($matcher)
            ->method('delete')->willReturnCallback(function (...$parameters) use ($matcher, $customItem13, $customItem14) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals($customItem13, $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals($customItem14, $parameters[0]);
            }
        });

        $this->flashBag->expects($this->once())
            ->method('add')
            ->with('mautic.core.notice.batch_deleted', ['%count%' => 2]);

        $this->sessionProvider->expects($this->once())
            ->method('getPage')
            ->willReturn(3);

        $this->routeProvider->expects($this->once())
            ->method('buildListRoute')
            ->with(33, 3);

        $this->batchDeleteController->deleteAction(33);
    }
}
