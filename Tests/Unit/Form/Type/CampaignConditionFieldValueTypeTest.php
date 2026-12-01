<?php

declare(strict_types=1);

namespace MauticPlugin\CustomObjectsBundle\Tests\Unit\Form\Type;

use Mautic\LeadBundle\Provider\FilterOperatorProviderInterface;
use MauticPlugin\CustomObjectsBundle\CustomFieldType\IntType;
use MauticPlugin\CustomObjectsBundle\Entity\CustomField;
use MauticPlugin\CustomObjectsBundle\Entity\CustomObject;
use MauticPlugin\CustomObjectsBundle\Form\Type\CampaignConditionFieldValueType;
use MauticPlugin\CustomObjectsBundle\Model\CustomFieldModel;
use MauticPlugin\CustomObjectsBundle\Provider\CustomItemRouteProvider;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\Extension\Core\Type\HiddenType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;
use Mautic\CoreBundle\Translation\Translator;

final class CampaignConditionFieldValueTypeTest extends TestCase
{
    /**
     * @var MockObject|CustomFieldModel
     */
    private $customFieldModelMock;

    /**
     * @var MockObject|CustomItemRouteProvider
     */
    private $customItemRouterMock;

    /**
     * @var MockObject|Translator
     */
    private $translatorMock;

    /**
     * @var CampaignConditionFieldValueType
     */
    private $campaignConditionFieldValueType;

    protected function setUp(): void
    {
        parent::setUp();

        $this->customFieldModelMock            = $this->createMock(CustomFieldModel::class);
        $this->customItemRouterMock            = $this->createMock(CustomItemRouteProvider::class);
        $this->translatorMock                  = $this->createMock(Translator::class);
        $this->campaignConditionFieldValueType = new CampaignConditionFieldValueType(
            $this->customFieldModelMock,
            $this->customItemRouterMock,
            $this->translatorMock
        );
    }

    public function testBuildForm(): void
    {
        $customObject = new CustomObject();
        $customObject->setId(42);
        $customField = new CustomField();
        $customField->setId(42);
        $customField->setLabel('Cheese');
        $customField->setType('int');
        $filterOperatorProviderInterfaceMock = $this->createMock(FilterOperatorProviderInterface::class);
        $filterOperatorProviderInterfaceMock
            ->expects(self::any())
            ->method('getAllOperators')
            ->willReturn([
                '='  => ['label' => 'a'],
                '!=' => ['label' => 'b'],
            ]);
        $matcher = $this->exactly(4);
        $this->translatorMock->expects($matcher)
            ->method('trans')->willReturnCallback(function (...$parameters) use ($matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame('a', $parameters[0]);
                return 'a';
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame('b', $parameters[0]);
                return 'b';
            }
            if ($matcher->numberOfInvocations() === 3) {
                $this->assertSame('a', $parameters[0]);
                return 'a';
            }
            if ($matcher->numberOfInvocations() === 4) {
                $this->assertSame('b', $parameters[0]);
                return 'b';
            }
        });

        $customField->setTypeObject(new IntType($this->translatorMock, $filterOperatorProviderInterfaceMock));
        $customFields = [42 => $customField];
        $this->customFieldModelMock
            ->expects(self::once())
            ->method('fetchCustomFieldsForObject')
            ->with($customObject)
            ->willReturn($customFields);
        $formBuilderMock = $this->createMock(FormBuilderInterface::class);
        $matcher = $this->exactly(4);
        $formBuilderMock->expects($matcher)
            ->method('add')->willReturnCallback(function (...$parameters) use ($formBuilderMock, $matcher) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame('field', $parameters[0]);
                $this->assertSame(ChoiceType::class, $parameters[1]);
                $this->assertSame([
                    'required' => true,
                    'label'    => 'custom.item.field',
                    'choices'  => [
                        'Cheese' => 42,
                    ],
                    'attr'     => [
                        'class' => 'form-control',
                    ],
                    'choice_attr' => [
                        'Cheese' => [
                            'data-operators'  => '{"=":"a","!=":"b"}',
                            'data-options'    => '[]',
                            'data-field-type' => 'int',
                        ],
                    ],
                ], $parameters[2]);
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame('operator', $parameters[0]);
                $this->assertSame(ChoiceType::class, $parameters[1]);
                $this->assertSame([
                    'required' => true,
                    'label'    => 'custom.item.operator',
                    'choices'  => [
                        'a' => '=',
                        'b' => '!=',
                    ],
                    'attr'     => ['class' => 'link-custom-item-id'],
                ], $parameters[2]);
            }
            if ($matcher->numberOfInvocations() === 3) {
                $this->assertSame('value', $parameters[0]);
                $this->assertSame(TextType::class, $parameters[1]);
                $this->assertSame([
                    'required' => true,
                    'label'    => 'custom.item.field.value',
                    'attr'     => ['class' => 'form-control'],
                ], $parameters[2]);
            }
            if ($matcher->numberOfInvocations() === 4) {
                $this->assertSame('customObjectId', $parameters[0]);
                $this->assertSame(HiddenType::class, $parameters[1]);
                $this->assertSame(['data' => 42], $parameters[2]);
            }
            return $formBuilderMock;
        });
        $options = [
            'customObject' => $customObject,
            'data'         => [
                'field' => 42,
            ],
        ];
        $formConfigBuilderMock = $this->createMock(FormBuilderInterface::class);
        $formBuilderMock
            ->expects($this->once())
            ->method('get')
            ->with('operator')
            ->willReturn($formConfigBuilderMock);

        $this->campaignConditionFieldValueType->buildForm($formBuilderMock, $options);
    }

    public function testConfigureOptions()
    {
        $resolver = $this->createMock(OptionsResolver::class);
        $resolver
            ->expects(self::once())
            ->method('setRequired')
            ->with(['customObject']);

        $this->campaignConditionFieldValueType->configureOptions($resolver);
    }
}
