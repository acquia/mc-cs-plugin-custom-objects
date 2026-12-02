<?php

declare(strict_types=1);

namespace MauticPlugin\CustomObjectsBundle\Tests\Unit\EventListener;

use Mautic\DynamicContentBundle\Event\ContactFiltersEvaluateEvent;
use Mautic\LeadBundle\Entity\Lead;
use Mautic\LeadBundle\Segment\Query\QueryBuilder;
use MauticPlugin\CustomObjectsBundle\EventListener\DynamicContentSubscriber;
use MauticPlugin\CustomObjectsBundle\Exception\InvalidSegmentFilterException;
use MauticPlugin\CustomObjectsBundle\Helper\ContactFilterMatcher;
use MauticPlugin\CustomObjectsBundle\Provider\ConfigProvider;
use MauticPlugin\CustomObjectsBundle\Segment\Query\Filter\CustomFieldFilterQueryBuilder;
use MauticPlugin\CustomObjectsBundle\Segment\Query\Filter\CustomItemNameFilterQueryBuilder;
use MauticPlugin\CustomObjectsBundle\Segment\Query\Filter\QueryFilterFactory;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

class DynamicContentSubscriberTest extends TestCase
{
    /** @var ConfigProvider&MockObject */
    private $configProviderMock;

    /** @var QueryFilterFactory&MockObject */
    private $queryFilterFactory;

    /** @var ContactFilterMatcher&MockObject */
    private $contactFilterMatcher;

    /** @var QueryBuilder&MockObject */
    private $queryBuilderMock;

    private DynamicContentSubscriber $dynamicContentSubscriber;

    protected function setUp(): void
    {
        parent::setUp();

        $this->configProviderMock   = $this->createMock(ConfigProvider::class);
        $this->queryFilterFactory   = $this->createMock(QueryFilterFactory::class);
        $this->queryBuilderMock     = $this->createMock(QueryBuilder::class);
        $this->contactFilterMatcher = $this->createMock(ContactFilterMatcher::class);

        $this->dynamicContentSubscriber = new DynamicContentSubscriber(
            $this->queryFilterFactory,
            $this->configProviderMock,
            $this->contactFilterMatcher
        );
    }

    public function testOnCampaignBuildWhenPluginDisabled(): void
    {
        $this->configProviderMock->expects($this->once())
            ->method('pluginIsEnabled')
            ->willReturn(false);

        $this->queryFilterFactory->expects($this->never())->method('configureQueryBuilderFromSegmentFilter');

        $this->dynamicContentSubscriber->evaluateFilters($this->buildEventWithFilters());
    }

    public function testFiltersNotEvaluatedIfEventMarkedEvaluated(): void
    {
        $this->configProviderMock->expects($this->never())->method('pluginIsEnabled');

        $event = $this->buildEventWithFilters();
        $event->setIsEvaluated(true);

        $this->queryFilterFactory->expects($this->never())->method('configureQueryBuilderFromSegmentFilter');

        $this->dynamicContentSubscriber->evaluateFilters($event);
    }

    public function testFiltersInsertedIntoEvent(): void
    {
        defined('MAUTIC_TABLE_PREFIX') || define('MAUTIC_TABLE_PREFIX', '');

        $this->configProviderMock->expects($this->once())->method('pluginIsEnabled')->willReturn(true);

        $matcher = $this->exactly(2);
        $this->queryFilterFactory->expects($matcher)
            ->method('configureQueryBuilderFromSegmentFilter')
            ->willReturnCallback(function (array $filter, string $alias) use ($matcher) {
                if (1 === $matcher->numberOfInvocations()) {
                    $this->assertSame(CustomFieldFilterQueryBuilder::getServiceId(), $filter['type']);
                    $this->assertSame('custom_field_text', $filter['table']);
                    $this->assertSame('cfwq_1', $filter['field']);
                    $this->assertSame('custom_objects', $filter['foreign_table']);
                    $this->assertSame('filter', $alias);

                    throw new InvalidSegmentFilterException('Testing invalid segment handling here.');
                }

                $this->assertSame(CustomItemNameFilterQueryBuilder::getServiceId(), $filter['type']);
                $this->assertSame('custom_field_text', $filter['table']);
                $this->assertSame('cowq_2', $filter['field']);
                $this->assertSame('custom_objects', $filter['foreign_table']);
                $this->assertSame('filter', $alias);

                return $this->queryBuilderMock;
            });

        $event = $this->buildEventWithFilters();
        $event->setIsEvaluated(false);

        $this->contactFilterMatcher
            ->expects($this->once())
            ->method('match');

        $this->dynamicContentSubscriber->evaluateFilters($event);
    }

    private function buildEventWithFilters(): ContactFiltersEvaluateEvent
    {
        return new ContactFiltersEvaluateEvent(
            [
                'custom_field_1' => [
                    'type'          => CustomFieldFilterQueryBuilder::getServiceId(),
                    'table'         => 'custom_field_text',
                    'field'         => 'cfwq_1',
                    'foreign_table' => 'custom_objects',
                ],
                'custom_item_1'  => [
                    'type'          => CustomItemNameFilterQueryBuilder::getServiceId(),
                    'table'         => 'custom_field_text',
                    'field'         => 'cowq_2',
                    'foreign_table' => 'custom_objects',
                ],
            ],
            new Lead()
        );
    }
}
