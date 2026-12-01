<?php

declare(strict_types=1);

namespace MauticPlugin\CustomObjectsBundle\Tests\Unit\DependencyInjection\Compiler;

use MauticPlugin\CustomObjectsBundle\DependencyInjection\Compiler\CustomFieldTypePass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

class CustomFieldTypePassTest extends \PHPUnit\Framework\TestCase
{
    public function testProcess(): void
    {
        $containerBuilder    = $this->createMock(ContainerBuilder::class);
        $definition          = $this->createMock(Definition::class);
        $customFieldTypePass = new CustomFieldTypePass();

        $containerBuilder->expects($this->once())
            ->method('findTaggedServiceIds')
            ->with('custom.field.type')
            ->willReturn(['int.type' => [], 'text.type' => []]);
        $matcher = $this->exactly(3);

        $containerBuilder->expects($matcher)
            ->method('findDefinition')->willReturnCallback(function (...$parameters) use ($matcher, $definition) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame('custom_field.type.provider', $parameters[0]);
                return $definition;
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame('int.type', $parameters[0]);
                return $definition;
            }
            if ($matcher->numberOfInvocations() === 3) {
                $this->assertSame('text.type', $parameters[0]);
                return $definition;
            }
        });
        $definition->expects($this->exactly(2))
            ->method('addMethodCall')
            ->with('addType', $this->anything())
            ->willReturnSelf();

        $customFieldTypePass->process($containerBuilder);
    }
}
