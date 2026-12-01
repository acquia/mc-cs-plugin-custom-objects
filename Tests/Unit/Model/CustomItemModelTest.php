<?php

declare(strict_types=1);

namespace MauticPlugin\CustomObjectsBundle\Tests\Unit\Model;

use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\DBAL\Connection;
use Doctrine\DBAL\Query\QueryBuilder as DbalQueryBuilder;
use Doctrine\DBAL\Result;
use Doctrine\ORM\AbstractQuery;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Query\Expr;
use Doctrine\ORM\QueryBuilder;
use Mautic\CoreBundle\Helper\UserHelper;
use Mautic\UserBundle\Entity\User;
use MauticPlugin\CustomObjectsBundle\CustomItemEvents;
use MauticPlugin\CustomObjectsBundle\DTO\TableConfig;
use MauticPlugin\CustomObjectsBundle\Entity\CustomFieldValueInterface;
use MauticPlugin\CustomObjectsBundle\Entity\CustomFieldValueText;
use MauticPlugin\CustomObjectsBundle\Entity\CustomItem;
use MauticPlugin\CustomObjectsBundle\Entity\CustomItemXrefInterface;
use MauticPlugin\CustomObjectsBundle\Event\CustomItemEvent;
use MauticPlugin\CustomObjectsBundle\Event\CustomItemXrefEntityDiscoveryEvent;
use MauticPlugin\CustomObjectsBundle\Event\CustomItemXrefEntityEvent;
use MauticPlugin\CustomObjectsBundle\Exception\ForbiddenException;
use MauticPlugin\CustomObjectsBundle\Exception\NotFoundException;
use MauticPlugin\CustomObjectsBundle\Model\CustomFieldValueModel;
use MauticPlugin\CustomObjectsBundle\Model\CustomItemModel;
use MauticPlugin\CustomObjectsBundle\Provider\CustomItemPermissionProvider;
use MauticPlugin\CustomObjectsBundle\Repository\CustomItemRepository;
use PHPUnit\Framework\TestCase;
use Symfony\Component\EventDispatcher\EventDispatcherInterface;
use Symfony\Component\Validator\ConstraintViolationListInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use UnexpectedValueException;
use Mautic\CoreBundle\Security\Permissions\CorePermissions;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Mautic\CoreBundle\Translation\Translator;
use Psr\Log\LoggerInterface;
use Mautic\CoreBundle\Helper\CoreParametersHelper;

class CustomItemModelTest extends TestCase
{
    private $customItem;

    private $user;

    private $entityManager;

    private $queryBuilder;

    private $dbalQueryBuilder;

    private $statement;

    private $connection;

    private $query;

    private $customItemRepository;

    private $customItemPermissionProvider;

    private $userHelper;

    private $customFieldValueModel;

    private $dispatcher;

    private $validator;

    private $violationList;

    /**
     * @var CustomItemModel
     */
    private $customItemModel;

    protected function setUp(): void
    {
        parent::setUp();

        defined('MAUTIC_TABLE_PREFIX') || define('MAUTIC_TABLE_PREFIX', getenv('MAUTIC_DB_PREFIX') ?: '');

        $this->customItem                   = $this->createMock(CustomItem::class);
        $this->user                         = $this->createMock(User::class);
        $this->entityManager                = $this->createMock(EntityManager::class);
        $this->queryBuilder                 = $this->createMock(QueryBuilder::class);
        $this->dbalQueryBuilder             = $this->createMock(DbalQueryBuilder::class);
        $this->statement                    = $this->createMock(Result::class);
        $this->connection                   = $this->createMock(Connection::class);
        $this->query                        = $this->createMock(AbstractQuery::class);
        $this->customItemRepository         = $this->createMock(CustomItemRepository::class);
        $this->customItemPermissionProvider = $this->createMock(CustomItemPermissionProvider::class);
        $this->userHelper                   = $this->createMock(UserHelper::class);
        $this->customFieldValueModel        = $this->createMock(CustomFieldValueModel::class);
        $this->dispatcher                   = $this->createMock(EventDispatcherInterface::class);
        $this->validator                    = $this->createMock(ValidatorInterface::class);
        $this->violationList                = $this->createMock(ConstraintViolationListInterface::class);
        $this->customItemModel              = new CustomItemModel(
            $this->entityManager,
            $this->customItemRepository,
            $this->customItemPermissionProvider,
            $this->userHelper,
            $this->customFieldValueModel,
            $this->dispatcher,
            $this->validator,
            $this->createMock(CorePermissions::class),
            $this->createMock(UrlGeneratorInterface::class),
            $this->createMock(Translator::class),
            $this->createMock(LoggerInterface::class),
            $this->createMock(CoreParametersHelper::class),
        );

        $this->entityManager->method('createQueryBuilder')->willReturn($this->queryBuilder);
        $this->entityManager->method('getConnection')->willReturn($this->connection);
        $this->connection->method('createQueryBuilder')->willReturn($this->dbalQueryBuilder);
        $this->queryBuilder->method('getQuery')->willReturn($this->query);
        $this->userHelper->method('getUser')->willReturn($this->user);
        $this->customItem->method('getId')->willReturn(1);
    }

    public function testSaveNew(): void
    {
        $this->user->expects($this->exactly(2))->method('getName')->willReturn('John Doe');
        $this->userHelper->expects($this->once())->method('getUser')->willReturn($this->user);
        $this->customItem->expects($this->exactly(3))->method('isNew')->willReturn(true);
        $this->customItem->expects($this->once())->method('setCreatedBy')->with($this->user);
        $this->customItem->expects($this->once())->method('setCreatedByUser')->with('John Doe');
        $this->customItem->expects($this->once())->method('setDateAdded');
        $this->customItem->expects($this->once())->method('setModifiedBy')->with($this->user);
        $this->customItem->expects($this->once())->method('setModifiedByUser')->with('John Doe');
        $this->customItem->expects($this->once())->method('setDateModified');
        $this->customItem->expects($this->once())->method('updateUniqueHash');
        $this->customItem->expects($this->once())->method('getCustomFieldValues')->willReturn(new ArrayCollection());
        $this->customItem->expects($this->never())->method('recordCustomFieldValueChanges');
        $matcher = $this->exactly(2);
        $this->dispatcher->expects($matcher)->method('dispatch')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals(CustomItemEvents::ON_CUSTOM_ITEM_PRE_SAVE, $parameters[1]);
                $this->assertInstanceOf(CustomItemEvent::class, $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals(CustomItemEvents::ON_CUSTOM_ITEM_POST_SAVE, $parameters[1]);
                $this->assertInstanceOf(CustomItemEvent::class, $parameters[0]);
            }
            return $parameters[0];
        });
        $this->customItemRepository->expects($this->once())->method('upsert')->with($this->customItem);
        $this->validator->expects($this->once())->method('validate')->with($this->customItem)->willReturn($this->violationList);

        $this->expectException(NotFoundException::class); //since the fetchEntity() method is called on save and there's no customItem in the DB with ID 1
        $this->assertEquals($this->customItem, $this->customItemModel->save($this->customItem));
    }

    public function testSaveEdit(): void
    {
        $customFieldValue = $this->createMock(CustomFieldValueText::class);
        $this->user->expects($this->once())->method('getName')->willReturn('John Doe');
        $this->userHelper->expects($this->once())->method('getUser')->willReturn($this->user);
        $this->customItem->expects($this->exactly(4))->method('isNew')->willReturn(false);
        $this->customItem->expects($this->once())->method('setModifiedBy')->with($this->user);
        $this->customItem->expects($this->once())->method('setModifiedByUser')->with('John Doe');
        $this->customItem->expects($this->once())->method('setDateModified');
        $this->customItem->expects($this->once())->method('getCustomFieldValues')->willReturn(new ArrayCollection([$customFieldValue]));
        $this->customItem->expects($this->once())->method('recordCustomFieldValueChanges');
        $this->customFieldValueModel->expects($this->once())->method('save')->with($customFieldValue);
        $matcher = $this->exactly(2);
        $this->dispatcher->expects($matcher)->method('dispatch')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals(CustomItemEvents::ON_CUSTOM_ITEM_PRE_SAVE, $parameters[1]);
                $this->assertInstanceOf(CustomItemEvent::class, $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals(CustomItemEvents::ON_CUSTOM_ITEM_POST_SAVE, $parameters[1]);
                $this->assertInstanceOf(CustomItemEvent::class, $parameters[0]);
            }
            return $parameters[0];
        });
        $this->validator->expects($this->once())->method('validate')->with($this->customItem)->willReturn($this->violationList);

        $this->assertEquals($this->customItem, $this->customItemModel->save($this->customItem));
    }

    public function testDelete(): void
    {
        $this->customItem->expects($this->once())->method('getId')->willReturn(34);
        $matcher = $this->exactly(2);
        $this->dispatcher->expects($matcher)->method('dispatch')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals(CustomItemEvents::ON_CUSTOM_ITEM_PRE_DELETE, $parameters[1]);
                $this->assertInstanceOf(CustomItemEvent::class, $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals(CustomItemEvents::ON_CUSTOM_ITEM_POST_DELETE, $parameters[1]);
                $this->assertInstanceOf(CustomItemEvent::class, $parameters[0]);
            }
            return $parameters[0];
        });
        $this->entityManager->expects($this->once())->method('remove')->with($this->customItem);
        $this->entityManager->expects($this->once())->method('flush');

        $this->customItemModel->delete($this->customItem);
    }

    public function testLinkEntityIfXrefNotFound(): void
    {
        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->with(
                CustomItemEvents::ON_CUSTOM_ITEM_LINK_ENTITY_DISCOVERY,
                $this->callback(function (CustomItemXrefEntityDiscoveryEvent $event) {
                    $this->assertEquals($this->customItem, $event->getCustomItem());
                    $this->assertEquals('contact', $event->getEntityType());
                    $this->assertEquals(123, $event->getEntityId());

                    return true;
                })
            );

        $this->expectException(UnexpectedValueException::class);
        $this->customItemModel->linkEntity($this->customItem, 'contact', 123);
    }

    public function testLinkEntity(): void
    {
        $xref = $this->createMock(CustomItemXrefInterface::class);
        $matcher = $this->exactly(2);

        $this->dispatcher->expects($matcher)
            ->method('dispatch')->willReturnCallback(function (...$parameters) use ($matcher, $xref) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals(CustomItemEvents::ON_CUSTOM_ITEM_LINK_ENTITY_DISCOVERY, $parameters[1]);
                $callback = function (CustomItemXrefEntityDiscoveryEvent $event) use ($xref) {
                    $this->assertEquals($this->customItem, $event->getCustomItem());
                    $this->assertEquals('contact', $event->getEntityType());
                    $this->assertEquals(123, $event->getEntityId());

                    // Simulate that a subscriber subscribed a Xref entity.
                    $event->setXrefEntity($xref);

                    return true;
                };
                $this->assertTrue($callback($parameters[0]));
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals(CustomItemEvents::ON_CUSTOM_ITEM_LINK_ENTITY, $parameters[1]);
                $callback = function (CustomItemXrefEntityEvent $event) use ($xref) {
                    $this->assertEquals($xref, $event->getXref());

                    return true;
                };
                $this->assertTrue($callback($parameters[0]));
            }
            return $parameters[0];
        });

        $this->assertEquals($xref, $this->customItemModel->linkEntity($this->customItem, 'contact', 123));
    }

    public function testUninkEntityIfXrefNotFound(): void
    {
        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->with(
                CustomItemEvents::ON_CUSTOM_ITEM_LINK_ENTITY_DISCOVERY,
                $this->callback(function (CustomItemXrefEntityDiscoveryEvent $event) {
                    $this->assertEquals($this->customItem, $event->getCustomItem());
                    $this->assertEquals('contact', $event->getEntityType());
                    $this->assertEquals(123, $event->getEntityId());

                    return true;
                })
            );

        $this->expectException(UnexpectedValueException::class);
        $this->customItemModel->unlinkEntity($this->customItem, 'contact', 123);
    }

    public function testUninkEntity(): void
    {
        $xref = $this->createMock(CustomItemXrefInterface::class);
        $matcher = $this->exactly(2);

        $this->dispatcher->expects($matcher)
            ->method('dispatch')->willReturnCallback(function (...$parameters) use ($matcher, $xref) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals(CustomItemEvents::ON_CUSTOM_ITEM_LINK_ENTITY_DISCOVERY, $parameters[1]);
                $callback = function (CustomItemXrefEntityDiscoveryEvent $event) use ($xref) {
                    $this->assertEquals($this->customItem, $event->getCustomItem());
                    $this->assertEquals('contact', $event->getEntityType());
                    $this->assertEquals(123, $event->getEntityId());

                    // Simulate that a subscriber subscribed a Xref entity.
                    $event->setXrefEntity($xref);

                    return true;
                };
                $this->assertTrue($callback($parameters[0]));
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals(CustomItemEvents::ON_CUSTOM_ITEM_UNLINK_ENTITY, $parameters[1]);
                $callback = function (CustomItemXrefEntityEvent $event) use ($xref) {
                    $this->assertEquals($xref, $event->getXref());

                    return true;
                };
                $this->assertTrue($callback($parameters[0]));
            }
            return $parameters[0];
        });

        $this->assertEquals($xref, $this->customItemModel->unlinkEntity($this->customItem, 'contact', 123));
    }

    public function testFetchEntity(): void
    {
        $this->customItemRepository->expects($this->once())
            ->method('getEntity')
            ->willReturn($this->customItem);

        $this->customItem->expects($this->once())
            ->method('getCustomFieldValues')
            ->willReturn(new ArrayCollection([$this->createMock(CustomFieldValueInterface::class)]));

        $this->customItem->expects($this->never())
            ->method('getCustomObject');

        $this->customItemModel->fetchEntity(44);
    }

    public function testFetchEntityIfNotFound(): void
    {
        $this->customItemRepository->expects($this->once())
            ->method('getEntity')
            ->willReturn(null);

        $this->customItem->expects($this->never())
            ->method('getCustomFieldValues');

        $this->customItem->expects($this->never())
            ->method('getCustomObject');

        $this->expectException(NotFoundException::class);

        $this->customItemModel->fetchEntity(44);
    }

    public function testGetTableDataWithoutCustomObjectId(): void
    {
        $tableConfig = new TableConfig(10, 1, 'column');

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage("customObjectId cannot be empty. It's required for permission management");
        $this->customItemModel->getTableData($tableConfig);
    }

    public function testGetTableData(): void
    {
        $tableConfig = new TableConfig(10, 1, 'column');
        $tableConfig->addParameter('customObjectId', 44);

        $this->customItemPermissionProvider->expects($this->once())
            ->method('isGranted')
            ->will($this->throwException(new ForbiddenException('viewother')));

        $this->user->expects($this->any())
            ->method('getId')
            ->willReturn(22);

        $this->queryBuilder->expects($this->once())
            ->method('getQuery')
            ->willReturn($this->query);

        $this->query->expects($this->once())
            ->method('getResult')
            ->willReturn([]);

        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->with(CustomItemEvents::ON_CUSTOM_ITEM_LIST_ORM_QUERY);

        $this->customItemModel->getTableData($tableConfig);
    }

    public function testGetArrayTableDataWithoutCustomObjectId(): void
    {
        $tableConfig = new TableConfig(10, 1, 'column');

        $this->expectException(UnexpectedValueException::class);
        $this->expectExceptionMessage("customObjectId cannot be empty. It's required for permission management");
        $this->customItemModel->getArrayTableData($tableConfig);
    }

    public function testGetArrayTableData(): void
    {
        $tableConfig = new TableConfig(10, 1, 'column');
        $tableConfig->addParameter('customObjectId', 44);

        $this->customItemPermissionProvider->expects($this->never())
            ->method('isGranted');

        // Model situation when the method is called from a command and user is unknown.
        $this->user->expects($this->any())
            ->method('getId')
            ->willReturn(null);

        $this->dbalQueryBuilder->expects($this->once())
            ->method('select')
            ->willReturn(CustomItem::TABLE_ALIAS.'.*');

        $this->dbalQueryBuilder->expects($this->once())
            ->method('executeQuery')
            ->willReturn($this->statement);

        $this->dbalQueryBuilder->expects($this->once())
            ->method('setParameter')
            ->with('customObjectId', 44);

        $this->statement->expects($this->once())
            ->method('fetchAllAssociative')
            ->willReturn([]);

        $this->dispatcher->expects($this->once())
            ->method('dispatch')
            ->with(CustomItemEvents::ON_CUSTOM_ITEM_LIST_DBAL_QUERY);

        $this->customItemModel->getArrayTableData($tableConfig);
    }

    public function testGetCountForTable(): void
    {
        $expr        = $this->createMock(Expr::class);
        $tableConfig = new TableConfig(10, 2, 'column');
        $tableConfig->addParameter('customObjectId', 44);

        $this->customItemPermissionProvider->expects($this->once())
            ->method('isGranted')
            ->will($this->throwException(new ForbiddenException('viewother')));

        $this->user->expects($this->any())
            ->method('getId')
            ->willReturn(22);
        $matcher = $this->exactly(2);

        $this->queryBuilder->expects($matcher)
            ->method('select')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals(CustomItem::TABLE_ALIAS, $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals('the select count expr', $parameters[0]);
            }
        });
        $matcher = $this->exactly(2);

        $this->queryBuilder->expects($matcher)
            ->method('setMaxResults')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals(10, $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals(1, $parameters[0]);
            }
        });
        $matcher = $this->exactly(2);

        $this->queryBuilder->expects($matcher)
            ->method('setFirstResult')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals(10, $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals(0, $parameters[0]);
            }
        });

        $this->queryBuilder->expects($this->once())
            ->method('resetDQLPart')
            ->with('orderBy');

        $this->queryBuilder->expects($this->once())
            ->method('expr')
            ->willReturn($expr);

        $expr->expects($this->once())
            ->method('countDistinct')
            ->with('CustomItem')
            ->willReturn('the select count expr');

        $this->queryBuilder->expects($this->once())
            ->method('from')
            ->with(CustomItem::class, CustomItem::TABLE_ALIAS);

        $this->queryBuilder->expects($this->once())
            ->method('where')
            ->with(CustomItem::TABLE_ALIAS.'.customObject = :customObjectId');

        $this->queryBuilder->expects($this->once())
            ->method('andWhere')
            ->with(CustomItem::TABLE_ALIAS.'.createdBy', 22);

        $this->queryBuilder->expects($this->once())
            ->method('setParameter')
            ->with('customObjectId', 44);

        $this->queryBuilder->expects($this->once())
            ->method('getQuery')
            ->willReturn($this->query);

        $this->query->expects($this->once())
            ->method('getSingleScalarResult')
            ->willReturn(4);

        $this->assertEquals(4, $this->customItemModel->getCountForTable($tableConfig));
    }

    public function testGetLookupData(): void
    {
        $tableConfig = new TableConfig(10, 1, 'column');
        $tableConfig->addParameter('customObjectId', 44);
        $tableConfig->addParameter('search', 'Item A');

        $this->queryBuilder->method('expr')->willReturn(new Expr());

        $this->customItemPermissionProvider->expects($this->once())
            ->method('isGranted')
            ->will($this->throwException(new ForbiddenException('viewother')));

        $this->user->expects($this->any())
            ->method('getId')
            ->willReturn(22);
        $matcher = $this->exactly(4);

        $this->queryBuilder->expects($matcher)
            ->method('select')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals(CustomItem::TABLE_ALIAS, $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals('IDENTITY(ValueText.customItem)', $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 3) {
                $this->assertEquals('IDENTITY(ValueOption.customItem)', $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 4) {
                $this->assertEquals('CustomItem.name as value, CustomItem.id', $parameters[0]);
            }
        });
        $matcher = $this->any();

        $this->queryBuilder->expects($matcher)
            ->method('andWhere')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals('MATCH (ValueText.value) AGAINST (:search BOOLEAN) > 0', $parameters[0]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals('MATCH (ValueOption.value) AGAINST (:search BOOLEAN) > 0', $parameters[0]);
            }
        });
        $matcher = $this->exactly(2);

        $this->queryBuilder->expects($matcher)
            ->method('setParameter')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertEquals('customObjectId', $parameters[0]);
                $this->assertEquals(44, $parameters[1]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertEquals('search', $parameters[0]);
                $this->assertEquals('(+Item* +A*) >"Item A"', $parameters[1]);
            }
        });

        $this->queryBuilder->expects($this->once())
            ->method('getQuery')
            ->willReturn($this->query);

        $this->query->expects($this->once())
            ->method('getArrayResult')
            ->willReturn([123 => ['id' => 123, 'value' => 'Test Item']]);

        $this->assertEquals(
            [['id' => 123, 'value' => 'Test Item (123)']],
            $this->customItemModel->getLookupData($tableConfig)
        );
    }

    public function testPopulateCustomFields(): void
    {
        $this->customItem->expects($this->once())
            ->method('getCustomFieldValues')
            ->willReturn(new ArrayCollection());

        $this->customFieldValueModel->expects($this->once())
            ->method('createValuesForItem')
            ->with($this->customItem);

        $this->customItem->expects($this->once())
            ->method('createFieldValuesSnapshot');

        $this->assertEquals(
            $this->customItem,
            $this->customItemModel->populateCustomFields($this->customItem)
        );
    }

    public function testGetPermissionBase(): void
    {
        $this->assertEquals('custom_objects:custom_objects', $this->customItemModel->getPermissionBase());
    }
}
