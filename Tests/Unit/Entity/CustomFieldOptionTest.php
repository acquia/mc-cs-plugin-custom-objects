<?php

declare(strict_types=1);

namespace MauticPlugin\CustomObjectsBundle\Tests\Unit\Entity;

use MauticPlugin\CustomObjectsBundle\Entity\CustomField;
use MauticPlugin\CustomObjectsBundle\Entity\CustomFieldOption;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\NotBlank;
use Symfony\Component\Validator\Constraints\NotNull;
use Symfony\Component\Validator\Mapping\ClassMetadata;

class CustomFieldOptionTest extends \PHPUnit\Framework\TestCase
{
    public function testLoadValidatorMetadata(): void
    {
        $metadata = $this->createMock(ClassMetadata::class);
        $object   = new CustomFieldOption();
        $matcher = $this->exactly(5);

        $metadata->expects($matcher)
            ->method('addPropertyConstraint')->willReturnCallback(function (...$parameters) use ($matcher, $metadata) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame('label', $parameters[0]);
                $this->assertInstanceOf(NotBlank::class, $parameters[1]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame('label', $parameters[0]);
                $this->assertInstanceOf(Length::class, $parameters[1]);
            }
            if ($matcher->numberOfInvocations() === 3) {
                $this->assertSame('value', $parameters[0]);
                $this->assertInstanceOf(NotNull::class, $parameters[1]);
            }
            if ($matcher->numberOfInvocations() === 4) {
                $this->assertSame('value', $parameters[0]);
                $this->assertInstanceOf(Length::class, $parameters[1]);
            }
            if ($matcher->numberOfInvocations() === 5) {
                $this->assertSame('order', $parameters[0]);
                $this->assertInstanceOf(NotNull::class, $parameters[1]);
            }
            return $metadata;
        });

        $object->loadValidatorMetadata($metadata);
    }

    public function testConstructorAndToArray()
    {
        $customField = new CustomField();
        $label       = 'label';
        $value       = 'value';
        $order       = 1;

        $optionArray = [
            'customField' => $customField,
            'label'       => $label,
            'value'       => $value,
            'order'       => $order,
        ];

        $option = new CustomFieldOption($optionArray);

        // Because has no ID and null values are filtered with array_filter
        unset($optionArray['customField']);

        $this->assertSame($optionArray, $option->__toArray());
    }

    public function testGettersSetters()
    {
        $option = new CustomFieldOption();

        $label = 'label';
        $option->setLabel($label);
        $this->assertSame($label, $option->getLabel());

        $value = 'value';
        $option->setValue($value);
        $this->assertSame($value, $option->getValue());

        $order = 3;
        $option->setOrder($order);
        $this->assertSame($order, $option->getOrder());

        $customField = new CustomField();
        $this->assertNull($option->getCustomField());
        $option->setCustomField($customField);
        $this->assertSame($customField, $option->getCustomField());

        $order = 1;
        $option->setOrder($order);
        $this->assertSame($order, $option->getOrder());
    }

    public function testArrayAccessor()
    {
        $option = new CustomFieldOption();

        $option->setLabel('label');

        $this->assertSame('label', $option['label']);
        $this->assertSame('label', $option->getLabel());

        $option['label'] = 'babel';

        $this->assertSame('babel', $option['label']);
        $this->assertSame('babel', $option->getLabel());

        unset($option['label']);

        $this->assertNull($option['label']);
        $this->assertSame('', $option->getLabel());
    }
}
