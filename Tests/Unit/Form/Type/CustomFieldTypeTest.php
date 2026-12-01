<?php

declare(strict_types=1);

namespace MauticPlugin\CustomObjectsBundle\Tests\Unit\Form\Type;

use Mautic\CoreBundle\Form\Type\YesNoButtonGroupType;
use MauticPlugin\CustomObjectsBundle\Entity\CustomField;
use MauticPlugin\CustomObjectsBundle\Entity\CustomFieldFactory;
use MauticPlugin\CustomObjectsBundle\Form\DataTransformer\CustomObjectHiddenTransformer;
use MauticPlugin\CustomObjectsBundle\Form\DataTransformer\OptionsToStringTransformer;
use MauticPlugin\CustomObjectsBundle\Form\DataTransformer\ParamsToStringTransformer;
use MauticPlugin\CustomObjectsBundle\Form\Type\CustomFieldType;
use MauticPlugin\CustomObjectsBundle\Provider\CustomFieldTypeProvider;
use MauticPlugin\CustomObjectsBundle\Repository\CustomObjectRepository;
use PHPUnit\Framework\MockObject\MockObject;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

class CustomFieldTypeTest extends \PHPUnit\Framework\TestCase
{
    /**
     * @var mixed|MockObject|FormBuilderInterface
     */
    private $formBuilder;

    /**
     * @var CustomObjectRepository|mixed|MockObject
     */
    private $customObjectRepository;

    /**
     * @var CustomFieldType
     */
    private $formType;

    /**
     * @var CustomField|mixed|MockObject
     */
    private $customField;

    protected function setUp(): void
    {
        parent::setUp();

        $this->formBuilder      = $this->createMock(FormBuilderInterface::class);
        $this->customField      = $this->createMock(CustomField::class);

        $this->customObjectRepository     = $this->createMock(CustomObjectRepository::class);
        $customFieldTypeProvider          = $this->createMock(CustomFieldTypeProvider::class);
        $paramsToStringTransformer        = $this->createMock(ParamsToStringTransformer::class);
        $optionsToStringTransformer       = $this->createMock(OptionsToStringTransformer::class);
        $customFieldFactory               = $this->createMock(CustomFieldFactory::class);
        $this->formType                   = new CustomFieldType(
            $this->customObjectRepository,
            $customFieldTypeProvider,
            $paramsToStringTransformer,
            $optionsToStringTransformer,
            $customFieldFactory
        );
    }

    public function testBuildModalFormFields(): void
    {
        $options['data']               = $this->customField;
        $options['custom_object_form'] = '';

        $this->formBuilder->expects($this->once())
            ->method('addModelTransFormer')
            ->with(new CustomObjectHiddenTransformer($this->customObjectRepository));
        $matcher = $this->exactly(12);

        $this->formBuilder->expects($matcher)
            ->method('add')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame('id', $parameters[0]);
                $this->assertSame(HiddenType::class, $parameters[1]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame('customObject', $parameters[0]);
                $this->assertSame(HiddenType::class, $parameters[1]);
                $this->assertSame([
                    'required' => true,
                ], $parameters[2]);
            }
            if ($matcher->numberOfInvocations() === 3) {
                $this->assertSame('isPublished', $parameters[0]);
                $this->assertSame(HiddenType::class, $parameters[1]);
                $this->assertSame([
                    'required' => true,
                ], $parameters[2]);
            }
            if ($matcher->numberOfInvocations() === 4) {
                $this->assertSame('type', $parameters[0]);
                $this->assertSame(HiddenType::class, $parameters[1]);
                $this->assertSame([
                    'required' => true,
                ], $parameters[2]);
            }
            if ($matcher->numberOfInvocations() === 5) {
                $this->assertSame('order', $parameters[0]);
                $this->assertSame(HiddenType::class, $parameters[1]);
            }
            if ($matcher->numberOfInvocations() === 6) {
                $this->assertSame('label', $parameters[0]);
                $this->assertSame(TextType::class, $parameters[1]);
                $this->assertSame([
                    'label'      => 'custom.field.label.label',
                    'required'   => true,
                    'label_attr' => ['class' => 'control-label'],
                    'attr'       => [
                        'class' => 'form-control',
                    ],
                ], $parameters[2]);
            }
            if ($matcher->numberOfInvocations() === 7) {
                $this->assertSame('alias', $parameters[0]);
                $this->assertSame(TextType::class, $parameters[1]);
                $this->assertSame([
                    'label'      => 'custom.field.alias.label',
                    'required'   => false,
                    'label_attr' => ['class' => 'control-label'],
                    'attr'       => [
                        'class'   => 'form-control',
                        'tooltip' => 'custom.field.help.alias',
                    ],
                ], $parameters[2]);
            }
            if ($matcher->numberOfInvocations() === 8) {
                $this->assertSame('required', $parameters[0]);
                $this->assertSame(YesNoButtonGroupType::class, $parameters[1]);
                $this->assertSame([
                    'label' => 'custom.field.label.required',
                    'attr'  => [
                        // Need for JS call of method used for changing values dynamically in the frontend. Check co-form.js
                        'data-toggle-button' => true,
                        'readonly'           => false,
                    ],
                ], $parameters[2]);
            }
            if ($matcher->numberOfInvocations() === 9) {
                $this->assertSame('showInCustomObjectDetailList', $parameters[0]);
                $this->assertSame(YesNoButtonGroupType::class, $parameters[1]);
                $this->assertSame([
                    'label' => 'custom.field.show_in_custom_object_detail_list.label',
                ], $parameters[2]);
            }
            if ($matcher->numberOfInvocations() === 10) {
                $this->assertSame('showInContactDetailList', $parameters[0]);
                $this->assertSame(YesNoButtonGroupType::class, $parameters[1]);
                $this->assertSame([
                    'label' => 'custom.field.show_in_contact_detail_list.label',
                ], $parameters[2]);
            }
            if ($matcher->numberOfInvocations() === 11) {
                $this->assertSame('isUniqueIdentifier', $parameters[0]);
                $this->assertSame(YesNoButtonGroupType::class, $parameters[1]);
                $this->assertSame([
                    'label' => 'custom.field.is_unique_identifier.label',
                    'attr'  => [
                        'data-toggle-button' => true,
                        'tooltip'            => 'custom.field.help.is_unique_identifier',
                    ],
                ], $parameters[2]);
            }
            return $this->formBuilder;
        });

        $this->formBuilder->expects($this->once())
            ->method('get')
            ->with('customObject')
            ->willReturn($this->formBuilder);
        $this->formBuilder->expects($this->once())
            ->method('addModelTransformer');

        $this->formType->buildForm($this->formBuilder, $options);
    }
}
