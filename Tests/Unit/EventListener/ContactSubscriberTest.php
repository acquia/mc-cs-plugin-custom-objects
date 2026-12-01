<?php

declare(strict_types=1);

namespace MauticPlugin\CustomObjectsBundle\Tests\Unit\EventListener;

use Doctrine\ORM\EntityManager;
use Mautic\LeadBundle\Entity\Lead;
use Mautic\LeadBundle\Entity\LeadEventLog;
use Mautic\LeadBundle\Entity\LeadEventLogRepository;
use Mautic\LeadBundle\Event\LeadTimelineEvent;
use MauticPlugin\CustomObjectsBundle\Entity\CustomItem;
use MauticPlugin\CustomObjectsBundle\Entity\CustomObject;
use MauticPlugin\CustomObjectsBundle\EventListener\ContactSubscriber;
use MauticPlugin\CustomObjectsBundle\Exception\NotFoundException;
use MauticPlugin\CustomObjectsBundle\Model\CustomItemModel;
use MauticPlugin\CustomObjectsBundle\Provider\ConfigProvider;
use MauticPlugin\CustomObjectsBundle\Provider\CustomItemRouteProvider;
use MauticPlugin\CustomObjectsBundle\Repository\CustomItemXrefContactRepository;
use PHPUnit\Framework\MockObject\MockObject;
use Mautic\CoreBundle\Translation\Translator;

class ContactSubscriberTest extends \PHPUnit\Framework\TestCase
{
    private $translator;
    private $entityManager;
    private $routeProvider;
    private $customItemModel;
    private $configProvider;
    private $leadTimelineEvent;
    private $leadEventLogRepo;

    /**
     * @var MockObject&CustomItemXrefContactRepository
     */
    private MockObject $ciXcontactRepo;

    /**
     * @var ContactSubscriber
     */
    private $subscriber;

    protected function setUp(): void
    {
        parent::setUp();

        $this->translator        = $this->createMock(Translator::class);
        $this->entityManager     = $this->createMock(EntityManager::class);
        $this->routeProvider     = $this->createMock(CustomItemRouteProvider::class);
        $this->customItemModel   = $this->createMock(CustomItemModel::class);
        $this->configProvider    = $this->createMock(ConfigProvider::class);
        $this->leadTimelineEvent = $this->createMock(LeadTimelineEvent::class);
        $this->leadEventLogRepo  = $this->createMock(LeadEventLogRepository::class);
        $this->ciXcontactRepo    = $this->createMock(CustomItemXrefContactRepository::class);
        $this->subscriber        = new ContactSubscriber(
            $this->entityManager,
            $this->translator,
            $this->routeProvider,
            $this->customItemModel,
            $this->configProvider,
            $this->ciXcontactRepo
        );
    }

    public function testPluginDisabled(): void
    {
        $this->configProvider->expects($this->once())
            ->method('pluginIsEnabled')
            ->willReturn(false);

        $this->leadTimelineEvent->expects($this->never())
            ->method('getEventFilters');

        $this->subscriber->onTimelineGenerate($this->leadTimelineEvent);
    }

    public function testPluginEnabledOnPublicPageWhenItemFound(): void
    {
        $this->configProvider->expects($this->once())
            ->method('pluginIsEnabled')
            ->willReturn(true);

        $this->leadTimelineEvent->expects($this->once())
            ->method('getEventFilters');

        $transMatcher = $this->exactly(3);
        $this->translator->expects($transMatcher)
            ->method('trans')
            ->willReturnCallback(function (string $key) use ($transMatcher) {
                if (1 === $transMatcher->numberOfInvocations()) {
                    $this->assertSame('custom.item.event.linked', $key);

                    return 'CI Linked';
                }

                if (2 === $transMatcher->numberOfInvocations()) {
                    $this->assertSame('custom.item.event.unlinked', $key);

                    return 'CI Unlinked';
                }

                $this->assertSame('custom.item.unlink.event', $key);

                return 'CI Unlinked';
            });
        $matcher = $this->exactly(2);

        $this->leadTimelineEvent->expects($matcher)
            ->method('addEventType')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame('customitem.linked', $parameters[0]);
                $this->assertSame('CI Linked', $parameters[1]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame('customitem.unlinked', $parameters[0]);
                $this->assertSame('CI Unlinked', $parameters[1]);
            }
        });

        $isApplicableMatcher = $this->exactly(2);
        $this->leadTimelineEvent->expects($isApplicableMatcher)
            ->method('isApplicable')
            ->willReturnCallback(function (string $eventType) use ($isApplicableMatcher) {
                if (1 === $isApplicableMatcher->numberOfInvocations()) {
                    $this->assertSame('customitem.linked', $eventType);

                    return false;
                }

                $this->assertSame('customitem.unlinked', $eventType);

                return true;
            });

        $this->leadTimelineEvent->expects($this->once())
            ->method('getLead')
            ->willReturn(new Lead());

        $this->leadTimelineEvent->expects($this->once())
            ->method('getQueryOptions')
            ->willReturn([]);

        $this->entityManager->expects($this->once())
            ->method('getRepository')
            ->with(LeadEventLog::class)
            ->willReturn($this->leadEventLogRepo);

        $this->leadEventLogRepo->expects($this->once())
            ->method('getEvents')
            ->with(
                $this->isInstanceOf(Lead::class),
                'CustomObject',
                'CustomItem',
                ['unlink'],
                []
            )
            ->willReturn(['results' => [
                [
                    'date_added' => '2019-04-04 12:13:14',
                    'object_id'  => 222,
                    'lead_id'    => 333,
                    'id'         => 444,
                ],
            ]]);

        $customItem   = $this->createMock(CustomItem::class);
        $customObject = $this->createMock(CustomObject::class);

        $this->customItemModel->expects($this->once())
            ->method('fetchEntity')
            ->willReturn($customItem);

        $customObject->expects($this->once())
            ->method('getId')
            ->willReturn(111);

        $customItem->expects($this->once())
            ->method('getId')
            ->willReturn(222);

        $customItem->expects($this->once())
            ->method('getName')
            ->willReturn('Test Item');

        $customItem->expects($this->once())
            ->method('getCustomObject')
            ->willReturn($customObject);

        $this->routeProvider->expects($this->once())
            ->method('buildViewRoute')
            ->with(111, 222)
            ->willReturn('view/route');

        $this->leadTimelineEvent->expects($this->once())
            ->method('addEvent')
            ->with([
                'event'           => 'customitem.unlinked',
                'eventId'         => 'customitem.unlinked.444',
                'eventType'       => 'CI Unlinked',
                'eventLabel'      => ['label' => 'CI Unlinked', 'href' => 'view/route'],
                'timestamp'       => '2019-04-04 12:13:14',
                'icon'            => 'ri-link-unlink',
                'extra'           => [
                    'date_added' => '2019-04-04 12:13:14',
                    'object_id'  => 222,
                    'lead_id'    => 333,
                    'id'         => 444,
                ],
                'contactId'       => 333,
                'contentTemplate' => 'CustomObjectsBundle:SubscribedEvents\Timeline:link.html.php',
            ]);

        $this->subscriber->onTimelineGenerate($this->leadTimelineEvent);
    }

    public function testPluginEnabledOnPublicPageWhenItemNotFound(): void
    {
        $this->configProvider->expects($this->once())
            ->method('pluginIsEnabled')
            ->willReturn(true);

        $this->leadTimelineEvent->expects($this->once())
            ->method('getEventFilters');

        $transMatcher = $this->exactly(3);
        $this->translator->expects($transMatcher)
            ->method('trans')
            ->willReturnCallback(function (string $key) use ($transMatcher) {
                if (1 === $transMatcher->numberOfInvocations()) {
                    $this->assertSame('custom.item.event.linked', $key);

                    return 'CI Linked';
                }

                if (2 === $transMatcher->numberOfInvocations()) {
                    $this->assertSame('custom.item.link.event.not.found', $key);

                    return 'CI Linked not found';
                }

                $this->assertSame('custom.item.event.unlinked', $key);

                return 'CI Unlinked';
            });
        $matcher = $this->exactly(2);

        $this->leadTimelineEvent->expects($matcher)
            ->method('addEventType')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame('customitem.linked', $parameters[0]);
                $this->assertSame('CI Linked', $parameters[1]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame('customitem.unlinked', $parameters[0]);
                $this->assertSame('CI Unlinked', $parameters[1]);
            }
        });

        $isApplicableMatcher = $this->exactly(2);
        $this->leadTimelineEvent->expects($isApplicableMatcher)
            ->method('isApplicable')
            ->willReturnCallback(function (string $eventType) use ($isApplicableMatcher) {
                if (1 === $isApplicableMatcher->numberOfInvocations()) {
                    $this->assertSame('customitem.linked', $eventType);

                    return true;
                }

                $this->assertSame('customitem.unlinked', $eventType);

                return false;
            });

        $this->leadTimelineEvent->expects($this->once())
            ->method('getLead')
            ->willReturn(new Lead());

        $this->leadTimelineEvent->expects($this->once())
            ->method('getQueryOptions')
            ->willReturn([]);

        $this->leadTimelineEvent->expects($this->once())
            ->method('addToCounter')
            ->with('customitem.linked');

        $this->entityManager->expects($this->once())
            ->method('getRepository')
            ->with(LeadEventLog::class)
            ->willReturn($this->leadEventLogRepo);

        $this->leadEventLogRepo->expects($this->once())
            ->method('getEvents')
            ->with(
                $this->isInstanceOf(Lead::class),
                'CustomObject',
                'CustomItem',
                ['link'],
                []
            )
            ->willReturn(['results' => [
                [
                    'date_added' => '2019-04-04 12:13:14',
                    'object_id'  => 222,
                    'lead_id'    => 333,
                    'id'         => 444,
                ],
            ]]);

        $this->customItemModel->expects($this->once())
            ->method('fetchEntity')
            ->will($this->throwException(new NotFoundException()));

        $this->leadTimelineEvent->expects($this->once())
            ->method('addEvent')
            ->with([
                'event'           => 'customitem.linked',
                'eventId'         => 'customitem.linked.444',
                'eventType'       => 'CI Linked',
                'eventLabel'      => 'CI Linked not found',
                'timestamp'       => '2019-04-04 12:13:14',
                'icon'            => 'ri-link',
                'extra'           => [
                    'date_added' => '2019-04-04 12:13:14',
                    'object_id'  => 222,
                    'lead_id'    => 333,
                    'id'         => 444,
                ],
                'contactId'       => 333,
                'contentTemplate' => 'CustomObjectsBundle:SubscribedEvents\Timeline:link.html.php',
            ]);

        $this->subscriber->onTimelineGenerate($this->leadTimelineEvent);
    }
}
