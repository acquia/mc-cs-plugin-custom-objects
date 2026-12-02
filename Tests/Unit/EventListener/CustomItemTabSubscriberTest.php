<?php

declare(strict_types=1);

namespace MauticPlugin\CustomObjectsBundle\Tests\Unit\EventListener;

use Mautic\CoreBundle\Event\CustomContentEvent;
use MauticPlugin\CustomObjectsBundle\Entity\CustomItem;
use MauticPlugin\CustomObjectsBundle\Entity\CustomObject;
use MauticPlugin\CustomObjectsBundle\EventListener\CustomItemTabSubscriber;
use MauticPlugin\CustomObjectsBundle\Model\CustomObjectModel;
use MauticPlugin\CustomObjectsBundle\Provider\CustomItemRouteProvider;
use MauticPlugin\CustomObjectsBundle\Provider\SessionProvider;
use MauticPlugin\CustomObjectsBundle\Provider\SessionProviderFactory;
use MauticPlugin\CustomObjectsBundle\Repository\CustomItemRepository;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Mautic\CoreBundle\Translation\Translator;

class CustomItemTabSubscriberTest extends TestCase
{
    /**
     * @var MockObject|CustomObjectModel
     */
    private $customObjectModel;

    /**
     * @var MockObject|CustomItemRepository
     */
    private $customItemRepository;

    /**
     * @var MockObject|Translator
     */
    private $translator;

    /**
     * @var MockObject|CustomItemRouteProvider
     */
    private $customItemRouteProvider;

    /**
     * @var MockObject|CustomContentEvent
     */
    private $customContentEvent;

    /**
     * @var MockObject|CustomItem
     */
    private $customItem;

    /**
     * @var MockObject|CustomObject
     */
    private $customObject;

    /**
     * @var CustomItemTabSubscriber
     */
    private $tabSubscriber;

    /**
     * @var SessionProviderFactory|MockObject
     */
    private $sessionProviderFactory;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customObjectModel       = $this->createMock(CustomObjectModel::class);
        $this->customItemRepository    = $this->createMock(CustomItemRepository::class);
        $this->translator              = $this->createMock(Translator::class);
        $this->customItemRouteProvider = $this->createMock(CustomItemRouteProvider::class);
        $this->customContentEvent      = $this->createMock(CustomContentEvent::class);
        $this->customObject            = $this->createMock(CustomObject::class);
        $this->customItem              = $this->createMock(CustomItem::class);
        $this->sessionProviderFactory  = $this->createMock(SessionProviderFactory::class);
        $this->tabSubscriber           = new CustomItemTabSubscriber(
            $this->customObjectModel,
            $this->customItemRepository,
            $this->translator,
            $this->customItemRouteProvider,
            $this->sessionProviderFactory
        );
    }

    public function testForTabsContext(): void
    {
        $itemCustomObject = $this->createMock(CustomObject::class);
        $itemCustomObject->method('getId')->willReturn(444);

        $this->customObject->expects($this->exactly(2))
            ->method('getId')
            ->willReturn(555);

        $this->customItem->expects($this->once())
            ->method('getCustomObject')
            ->willReturn($itemCustomObject);

        $this->customObject->expects($this->once())
            ->method('getNamePlural')
            ->willReturn('Object A');
        $matcher = $this->exactly(2);

        $this->customContentEvent->expects($matcher)
            ->method('checkContext')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals('@CustomObjects/CustomItem/details.html.twig', $parameters[0]);
                $this->assertEquals('tabs', $parameters[1]);
                return true;
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals('@CustomObjects/CustomItem/details.html.twig', $parameters[0]);
                $this->assertEquals('tabs.content', $parameters[1]);
                return false;
            }
        });

        $this->customContentEvent->expects($this->any())
            ->method('getVars')
            ->willReturn(['item' => $this->customItem]);
        $this->customContentEvent->expects($this->once())
            ->method('addTemplate')
            ->with(
                '@CustomObjects/SubscribedEvents/Tab/link.html.twig',
                [
                    'count' => 13,
                    'title' => 'Object A',
                    'tabId' => 'custom-object-555',
                ]
            );

        $this->customObjectModel->expects($this->once())
            ->method('fetchAllPublishedEntities')
            ->willReturn([$this->customObject]);

        $this->customItemRepository->expects($this->once())
            ->method('countItemsLinkedToAnotherItem')
            ->with($this->customObject, $this->customItem)
            ->willReturn(13);

        $this->tabSubscriber->injectTabs($this->customContentEvent);
    }

    /**
     * We don't want to link custom items of the same type together.
     */
    public function testForTabsContextWhenTheCustomItemMatchesCustomObject(): void
    {
        $this->customObject->expects($this->exactly(4))
            ->method('getId')
            ->willReturn(555);

        $this->customItem->expects($this->exactly(2))
            ->method('getCustomObject')
            ->willReturn($this->customObject);
        $matcher = $this->exactly(2);

        $this->customContentEvent->expects($matcher)
            ->method('checkContext')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals('@CustomObjects/CustomItem/details.html.twig', $parameters[0]);
                $this->assertEquals('tabs', $parameters[1]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals('@CustomObjects/CustomItem/details.html.twig', $parameters[0]);
                $this->assertEquals('tabs.content', $parameters[1]);
            }
            return true;
        });

        $this->customContentEvent->expects($this->any())
            ->method('getVars')
            ->willReturn(['item' => $this->customItem]);

        $this->customContentEvent->expects($this->once())
            ->method('addTemplate')
            ->with('@CustomObjects/SubscribedEvents/Tab/modal.html.twig');

        $this->customObjectModel->expects($this->once())
            ->method('fetchAllPublishedEntities')
            ->willReturn([$this->customObject]);

        $this->customItemRepository->expects($this->never())
            ->method('countItemsLinkedToAnotherItem');

        $this->tabSubscriber->injectTabs($this->customContentEvent);
    }

    public function testForTabContentsContext(): void
    {
        $otherCustomObject = $this->createMock(CustomObject::class);
        $otherCustomObject->method('getId')->willReturn(111);

        $this->customItem->method('getId')->willReturn(45);
        $this->customItem->method('getCustomObject')
            ->willReturn($otherCustomObject);
        $this->customObject->method('getId')->willReturn(555);
        $matcher = $this->exactly(2);

        $this->customContentEvent->expects($matcher)
            ->method('checkContext')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals('@CustomObjects/CustomItem/details.html.twig', $parameters[0]);
                $this->assertEquals('tabs', $parameters[1]);

                return false;
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals('@CustomObjects/CustomItem/details.html.twig', $parameters[0]);
                $this->assertEquals('tabs.content', $parameters[1]);

                return true;
            }

            return false;
        });

        $this->customContentEvent->expects($this->any())
            ->method('getVars')
            ->willReturn(['item' => $this->customItem]);

        $this->translator->expects($this->any())
            ->method('trans')
            ->with('custom.item.link.existing.modal.header.custom_object')
            ->willReturn('translated modal header');

        $this->customItemRouteProvider->expects($this->any())
            ->method('buildNewRoute')
            ->with(555)
            ->willReturn('new/route');
        $matcher = $this->any();

        $this->customItemRouteProvider->expects($matcher)
            ->method('buildListRoute')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals(555, $parameters[0]);
                $this->assertEquals(1, $parameters[1]);
                $this->assertEquals('customItem', $parameters[2]);
                $this->assertEquals(45, $parameters[3]);
                return 'search/route';
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals(555, $parameters[0]);
                $this->assertEquals(1, $parameters[1]);
                $this->assertEquals('customItem', $parameters[2]);
                $this->assertEquals(45, $parameters[3]);
                $this->assertEquals(['lookup' => 1, 'search' => '', 'modal' => 1], $parameters[4]);
                return 'link/route';
            }
        });

        $sessionProvider = $this->createMock(SessionProvider::class);
        $sessionProvider->method('getFilter')->willReturn('Search something');
        $sessionProvider->method('getNamespace')->willReturn('Some namespace');

        $this->sessionProviderFactory->expects($this->once())
            ->method('createItemProvider')
            ->with(555, 'customItem', 45)
            ->willReturn($sessionProvider);

        $matcher = $this->exactly(2);

        $this->customContentEvent->expects($matcher)
            ->method('addTemplate')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals('@CustomObjects/SubscribedEvents/Tab/content.html.twig', $parameters[0]);
                $this->assertEquals([
                    'customObjectId'    => 555,
                    'currentEntityId'   => 45,
                    'currentEntityType' => 'customItem',
                    'tabId'             => 'custom-object-555',
                    'newRoute'          => 'new/route',
                    'searchId'          => 'list-search-555',
                    'searchValue'       => 'Search something',
                    'searchRoute'       => 'search/route',
                    'linkHeader'        => 'translated modal header',
                    'linkRoute'         => 'link/route',
                    'namespace'         => 'Some namespace',
                ], $parameters[1]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals('@CustomObjects/SubscribedEvents/Tab/modal.html.twig', $parameters[0]);
            }
        });

        $this->customObjectModel->expects($this->any())
            ->method('fetchAllPublishedEntities')
            ->willReturn([$this->customObject]);

        $this->tabSubscriber->injectTabs($this->customContentEvent);
    }
}
