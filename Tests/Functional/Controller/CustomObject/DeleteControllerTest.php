<?php

namespace MauticPlugin\CustomObjectsBundle\Tests\Functional\Controller\CustomObject;

use Mautic\CoreBundle\Test\MauticMysqlTestCase;
use MauticPlugin\CustomObjectsBundle\Entity\CustomObject;
use Symfony\Component\HttpFoundation\Request;

class DeleteControllerTest extends MauticMysqlTestCase
{
    public function testDeleteChildObject()
    {
        // Create a Parent Custom Object
        $parentCustomObject = new CustomObject();
        $parentCustomObject->setNameSingular('Product');
        $parentCustomObject->setNamePlural('Products');
        $parentCustomObject->setAlias('products');
        $parentCustomObject->setType(CustomObject::TYPE_MASTER);
        $this->em->persist($parentCustomObject);

        // Create a Child Custom Object
        $childObject = new CustomObject();
        $childObject->setNameSingular('Electronics');
        $childObject->setNamePlural('Electronics');
        $childObject->setAlias('electronics');
        $childObject->setType(CustomObject::TYPE_RELATIONSHIP);

        // Set Parent-Child relationship and save
        $childObject->setMasterObject($parentCustomObject);
        $parentCustomObject->setRelationshipObject($childObject);
        $this->em->persist($childObject);
        $this->em->flush();

        // Open Custom Object listing page verify that both parent and child objects are listed in Custom Objects table.
        $crawler = $this->client->request(Request::METHOD_GET, '/s/custom/object');
        $tableText = $crawler->filter('#custom-objects-table')->text();
        $this->assertStringContainsString('Products', $tableText);
        $this->assertStringContainsString('Electronics', $tableText);

        // Delete the Child Custom Object
        $this->client->request(Request::METHOD_POST, sprintf('/s/custom/object/delete/%s', $childObject->getId()));

        // Now, go back to the listing page and verify the Parent CO is there, but not Child CO in Custom Objects table.
        $crawler = $this->client->request(Request::METHOD_GET, '/s/custom/object');
        $tableText = $crawler->filter('#custom-objects-table')->text();
        $this->assertStringContainsString('Products', $tableText);
        $this->assertStringNotContainsString('Electronics', $tableText);
    }
}
