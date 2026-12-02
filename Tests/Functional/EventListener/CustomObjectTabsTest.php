<?php

declare(strict_types=1);

namespace MauticPlugin\CustomObjectsBundle\Tests\Functional\EventListener;

use Mautic\CoreBundle\Test\MauticMysqlTestCase;
use Mautic\LeadBundle\Entity\Lead;
use MauticPlugin\CustomObjectsBundle\Entity\CustomItem;
use MauticPlugin\CustomObjectsBundle\Entity\CustomObject;
use MauticPlugin\CustomObjectsBundle\Model\CustomObjectModel;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;

final class CustomObjectTabsTest extends MauticMysqlTestCase
{
    public function testLookupModalIsNotRenderedInsideTheTabList(): void
    {
        $contact = new Lead();
        $contact->setEmail('tabs@example.com');
        self::getContainer()->get('mautic.lead.model.lead')->saveEntity($contact);

        $customObject = $this->createCustomObject('Tab object');

        $crawler = $this->client->request('GET', '/s/contacts/view/'.$contact->getId());
        $this->assertSame(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        $modal = $crawler->filter('#customItemLookupModal');
        $this->assertCount(1, $modal, 'The lookup modal must be rendered once.');
        $this->assertFalse($this->hasNavTabsAncestor($modal), 'The lookup modal must not break the tab list.');

        $tab = $crawler->filter('#custom-object-'.$customObject->getId());
        $this->assertCount(1, $tab, 'The custom object tab must be rendered.');
        $this->assertTrue($this->hasNavTabsAncestor($tab));
    }

    public function testRelationshipObjectHasATabOnTheCustomItemDetail(): void
    {
        $masterObject = $this->createCustomObject('Master object');

        $relationshipObject = new CustomObject();
        $relationshipObject->setNameSingular('Relationship object');
        $relationshipObject->setNamePlural('Relationship objects');
        $relationshipObject->setType(CustomObject::TYPE_RELATIONSHIP);
        $relationshipObject->setMasterObject($masterObject);
        $this->getCustomObjectModel()->save($relationshipObject);

        $masterObject->setRelationshipObject($relationshipObject);
        $this->getCustomObjectModel()->save($masterObject);

        $customItem = new CustomItem($masterObject);
        $customItem->setName('Master item');
        $customItem = self::getContainer()->get('mautic.custom.model.item')->save($customItem);

        $crawler = $this->client->request(
            'GET',
            '/s/custom/object/'.$masterObject->getId().'/item/view/'.$customItem->getId()
        );
        $this->assertSame(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        $tab = $crawler->filter('#custom-object-'.$relationshipObject->getId());
        $this->assertCount(1, $tab, 'The relationship object tab must be rendered on the master item detail.');
        $this->assertTrue($this->hasNavTabsAncestor($tab));
    }

    public function testTabListReturnsTheLinkedItemCountForTheBadge(): void
    {
        $masterObject  = $this->createCustomObject('Count master');
        $relatedObject = $this->createCustomObject('Count related');

        $masterItem = new CustomItem($masterObject);
        $masterItem->setName('Master item');
        $masterItem = self::getContainer()->get('mautic.custom.model.item')->save($masterItem);

        $relatedItem = new CustomItem($relatedObject);
        $relatedItem->setName('Related item');
        $relatedItem = self::getContainer()->get('mautic.custom.model.item')->save($relatedItem);

        self::getContainer()->get('mautic.custom.model.item')->linkEntity($relatedItem, 'customItem', (int) $masterItem->getId());

        $this->client->xmlHttpRequest(
            'GET',
            '/s/custom/object/'.$relatedObject->getId().'/item?'.http_build_query([
                'filterEntityType' => 'customItem',
                'filterEntityId'   => $masterItem->getId(),
                'tmpl'             => 'list',
                'lookup'           => 0,
            ])
        );

        $this->assertSame(Response::HTTP_OK, $this->client->getResponse()->getStatusCode());

        $response = json_decode($this->client->getResponse()->getContent(), true);

        $this->assertSame(1, $response['count'], 'The tab badge count must match the number of linked items.');
    }

    private function createCustomObject(string $name): CustomObject
    {
        $customObject = new CustomObject();
        $customObject->setNameSingular($name);
        $customObject->setNamePlural($name.'s');

        return $this->getCustomObjectModel()->save($customObject);
    }

    private function getCustomObjectModel(): CustomObjectModel
    {
        return self::getContainer()->get('mautic.custom.model.object');
    }

    private function hasNavTabsAncestor(Crawler $crawler): bool
    {
        $node = $crawler->getNode(0);

        while ($node = $node->parentNode) {
            if ($node instanceof \DOMElement && 'ul' === $node->tagName && str_contains($node->getAttribute('class'), 'nav-tabs')) {
                return true;
            }
        }

        return false;
    }
}
