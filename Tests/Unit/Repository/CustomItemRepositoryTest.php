<?php

declare(strict_types=1);

namespace MauticPlugin\CustomObjectsBundle\Tests\Unit\Repository;

use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\QueryBuilder;
use Doctrine\Persistence\ManagerRegistry;
use Mautic\LeadBundle\Entity\Lead;
use MauticPlugin\CustomObjectsBundle\Entity\CustomItem;
use MauticPlugin\CustomObjectsBundle\Entity\CustomItemXrefContact;
use MauticPlugin\CustomObjectsBundle\Entity\CustomItemXrefCustomItem;
use MauticPlugin\CustomObjectsBundle\Entity\CustomObject;
use MauticPlugin\CustomObjectsBundle\Repository\CustomItemRepository;
use PHPUnit\Framework\Assert;
use PHPUnit\Framework\TestCase;

class CustomItemRepositoryTest extends TestCase
{
    private $entityManager;
    private $customObject;
    private $queryBuilder;
    private $contact;
    private $expr;
    private $query;

    /**
     * @var CustomItemRepository
     */
    private $customItemRepository;

    protected function setUp(): void
    {
        parent::setUp();

        defined('MAUTIC_TABLE_PREFIX') || define('MAUTIC_TABLE_PREFIX', '');

        $this->entityManager        = $this->createMock(EntityManager::class);
        $classMetadata              = $this->createMock(ClassMetadata::class);
        $this->customObject         = $this->createMock(CustomObject::class);
        $this->contact              = $this->createMock(Lead::class);
        $this->queryBuilder         = $this->createMock(QueryBuilder::class);
        $this->expr                 = $this->createMock(Expr::class);
        $this->query                = $this->createMock(AbstractQuery::class);
        $this->entityManager->method('getClassMetadata')->willReturn($classMetadata);
        $registry = $this->createMock(ManagerRegistry::class);
        $registry->method('getManagerForClass')->willReturn($this->entityManager);
        $this->customItemRepository = new CustomItemRepository($registry);
    }

    public function testCountItemsLinkedToContact(): void
    {
        $count          = 33;
        $customObjectId = 43;
        $contactId      = 53;

        $this->mockQueryBuilder();
        $this->customObject->expects($this->once())
            ->method('getId')
            ->willReturn($customObjectId);

        $this->contact->expects($this->once())
            ->method('getId')
            ->willReturn($contactId);

        $this->expr->expects($this->once())
            ->method('countDistinct')
            ->with('CustomItem.id')
            ->willReturn('COUNT(CustomItem.id)');
        $matcher = $this->exactly(3);

        $this->queryBuilder->expects($matcher)
            ->method('select')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame('CustomItem', $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame('COUNT(CustomItem.id)', $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 3) {
                $this->assertSame('IDENTITY(contactReference.customItem)', $parameters[0]);
            }
        });
        $matcher = $this->exactly(2);

        $this->queryBuilder->expects($matcher)
            ->method('from')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame(null, $parameters[0]);
                $this->assertSame('CustomItem', $parameters[1]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame(CustomItemXrefContact::class, $parameters[0]);
                $this->assertSame('contactReference', $parameters[1]);
            }
        });
        $matcher = $this->any();

        $this->queryBuilder->expects($matcher)
            ->method('where')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame('CustomItem.customObject = :customObjectId', $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame('contactReference.contact = :contactId', $parameters[0]);
            }
        });
        $matcher = $this->exactly(2);

        $this->queryBuilder->expects($matcher)
            ->method('setParameter')->willReturnCallback(function (...$parameters) use ($matcher, $customObjectId, $contactId) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame('customObjectId', $parameters[0]);
                $this->assertSame($customObjectId, $parameters[1]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame('contactId', $parameters[0]);
                $this->assertSame($contactId, $parameters[1]);
            }
        });

        $this->query->expects($this->once())
            ->method('getSingleScalarResult')
            ->willReturn($count);

        Assert::assertSame(
            $count,
            $this->customItemRepository->countItemsLinkedToContact(
                $this->customObject,
                $this->contact
            )
        );
    }

    public function testCountItemsLinkedToAnotherItem(): void
    {
        $count          = 33;
        $customObjectId = 43;
        $customItemId   = 53;
        $customItem     = $this->createMock(CustomItem::class);

        $this->mockQueryBuilder();
        $this->customObject->expects($this->once())
            ->method('getId')
            ->willReturn($customObjectId);

        $customItem->expects($this->once())
            ->method('getId')
            ->willReturn($customItemId);

        $this->expr->expects($this->once())
            ->method('countDistinct')
            ->with('CustomItem.id')
            ->willReturn('COUNT(CustomItem.id)');
        $matcher = $this->exactly(4);

        $this->queryBuilder->expects($matcher)
            ->method('select')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame('CustomItem', $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame('COUNT(CustomItem.id)', $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 3) {
                $this->assertSame('IDENTITY(lower.customItemLower)', $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 4) {
                $this->assertSame('IDENTITY(higher.customItemHigher)', $parameters[0]);
            }
        });
        $matcher = $this->exactly(3);

        $this->queryBuilder->expects($matcher)
            ->method('from')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame(null, $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame(CustomItemXrefCustomItem::class, $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 3) {
                $this->assertSame(CustomItemXrefCustomItem::class, $parameters[0]);
            }
        });
        $matcher = $this->exactly(3);

        $this->queryBuilder->expects($matcher)
            ->method('where')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame('CustomItem.customObject = :customObjectId', $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame('lower.customItemHigher = :customItemId', $parameters[0]);
            }
        });

        $this->queryBuilder->expects($this->once())
            ->method('andWhere')
            ->with(null);
        $matcher = $this->exactly(2);

        $this->queryBuilder->expects($matcher)
            ->method('setParameter')->willReturnCallback(function (...$parameters) use ($matcher, $customObjectId, $customItemId) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame('customObjectId', $parameters[0]);
                $this->assertSame($customObjectId, $parameters[1]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame('customItemId', $parameters[0]);
                $this->assertSame($customItemId, $parameters[1]);
            }
        });

        $this->query->expects($this->once())
            ->method('getSingleScalarResult')
            ->willReturn($count);

        Assert::assertSame(
            $count,
            $this->customItemRepository->countItemsLinkedToAnotherItem(
                $this->customObject,
                $customItem
            )
        );
    }

    public function testGetTableAlias(): void
    {
        Assert::assertSame(CustomItem::TABLE_ALIAS, $this->customItemRepository->getTableAlias());
    }

    public function testIncludeItemsLinkedToContact(): void
    {
        $this->entityManager->method('getExpressionBuilder')
            ->willReturn(new Expr());
        $this->entityManager->method('createQueryBuilder')
            ->willReturn(new QueryBuilder($this->entityManager));

        $queryBuilder = new QueryBuilder($this->entityManager);
        $contactId    = 53;

        $this->customItemRepository->includeItemsLinkedToContact($queryBuilder, $contactId);

        Assert::assertSame('SELECT WHERE CustomItem.id IN(SELECT IDENTITY(contactReference.customItem) FROM MauticPlugin\CustomObjectsBundle\Entity\CustomItemXrefContact contactReference WHERE contactReference.contact = :contactId)', $queryBuilder->getDQL());
        Assert::assertSame($contactId, $queryBuilder->getParameter('contactId')->getValue());
    }

    public function testExcludeItemsLinkedToContact(): void
    {
        $this->entityManager->method('getExpressionBuilder')
            ->willReturn(new Expr());
        $this->entityManager->method('createQueryBuilder')
            ->willReturn(new QueryBuilder($this->entityManager));

        $queryBuilder = new QueryBuilder($this->entityManager);
        $contactId    = 53;

        $this->customItemRepository->excludeItemsLinkedToContact($queryBuilder, $contactId);

        Assert::assertSame('SELECT WHERE CustomItem.id NOT IN(SELECT IDENTITY(contactReference.customItem) FROM MauticPlugin\CustomObjectsBundle\Entity\CustomItemXrefContact contactReference WHERE contactReference.contact = :contactId)', $queryBuilder->getDQL());
        Assert::assertSame($contactId, $queryBuilder->getParameter('contactId')->getValue());
    }

    public function testIncludeItemsLinkedToAnotherItem(): void
    {
        $this->entityManager->method('getExpressionBuilder')
            ->willReturn(new Expr());
        $this->entityManager->method('createQueryBuilder')
            ->willReturn(new QueryBuilder($this->entityManager));

        $queryBuilder = new QueryBuilder($this->entityManager);
        $customItemId = 53;

        $this->customItemRepository->includeItemsLinkedToAnotherItem($queryBuilder, $customItemId);

        Assert::assertSame('SELECT WHERE CustomItem.id IN(SELECT IDENTITY(lower.customItemLower) FROM MauticPlugin\CustomObjectsBundle\Entity\CustomItemXrefCustomItem lower WHERE lower.customItemHigher = :customItemId) OR CustomItem.id IN(SELECT IDENTITY(higher.customItemHigher) FROM MauticPlugin\CustomObjectsBundle\Entity\CustomItemXrefCustomItem lower, MauticPlugin\CustomObjectsBundle\Entity\CustomItemXrefCustomItem higher WHERE higher.customItemLower = :customItemId)', $queryBuilder->getDQL());
        Assert::assertSame($customItemId, $queryBuilder->getParameter('customItemId')->getValue());
    }

    public function testExcludeItemsLinkedToAnotherItem(): void
    {
        $this->entityManager->method('getExpressionBuilder')
            ->willReturn(new Expr());
        $this->entityManager->method('createQueryBuilder')
            ->willReturn(new QueryBuilder($this->entityManager));

        $queryBuilder = new QueryBuilder($this->entityManager);
        $customItemId = 53;

        $this->customItemRepository->excludeItemsLinkedToAnotherItem($queryBuilder, $customItemId);

        Assert::assertSame('SELECT WHERE CustomItem.id NOT IN(SELECT IDENTITY(lower.customItemLower) FROM MauticPlugin\CustomObjectsBundle\Entity\CustomItemXrefCustomItem lower WHERE lower.customItemHigher = :customItemId) AND CustomItem.id NOT IN(SELECT IDENTITY(higher.customItemHigher) FROM MauticPlugin\CustomObjectsBundle\Entity\CustomItemXrefCustomItem lower, MauticPlugin\CustomObjectsBundle\Entity\CustomItemXrefCustomItem higher WHERE higher.customItemLower = :customItemId)', $queryBuilder->getDQL());
        Assert::assertSame($customItemId, $queryBuilder->getParameter('customItemId')->getValue());
    }

    private function mockQueryBuilder(): void
    {
        $this->entityManager->method('createQueryBuilder')->willReturn($this->queryBuilder);
        $this->queryBuilder->method('select')->willReturnSelf();
        $this->queryBuilder->method('from')->willReturnSelf();
        $this->queryBuilder->method('expr')->willReturn($this->expr);
        $this->queryBuilder->method('getQuery')->willReturn($this->query);
    }
}
