<?php

declare(strict_types=1);

namespace MauticPlugin\CustomObjectsBundle\Tests\Unit\Helper;

use Mautic\CoreBundle\Helper\CoreParametersHelper;
use Mautic\CoreBundle\Service\FlashBag;
use MauticPlugin\CustomObjectsBundle\Entity\CustomObject;
use MauticPlugin\CustomObjectsBundle\Helper\LockFlashMessageHelper;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Routing\Router;
use Mautic\CoreBundle\Translation\Translator;

class LockFlashMessageHelperTest extends TestCase
{
    public function testAddFlash(): void
    {
        $coreParametersHelper = $this->createMock(CoreParametersHelper::class);
        $translator           = $this->createMock(Translator::class);
        $flashBag             = $this->createMock(FlashBag::class);
        $router               = $this->createMock(Router::class);

        $helper = new LockFlashMessageHelper($coreParametersHelper, $translator, $flashBag, $router);

        $id               = 1;
        $name             = 'name';
        $checkedOut       = $this->createMock(\DateTime::class);
        $checkedOutBy     = 'getCheckedOutBy';
        $checkedOutByUser = 'checkedOutByUser';
        $returnUrl        = 'returnUrl';
        $contactUrl       = 'contactUrl';
        $canEdit          = false;
        $modelName        = 'model';

        $dateFormat1 = 'dateFormat1';
        $dateFormat2 = 'dateFormat2';
        $dateFormat3 = 'dateFormat3';

        $entity = $this->createMock(CustomObject::class);
        $entity->expects($this->once())
            ->method('getId')
            ->willReturn($id);
        $entity->expects($this->once())
            ->method('getName')
            ->willReturn($name);
        $entity->expects($this->once())
            ->method('getCheckedOut')
            ->willReturn($checkedOut);
        $entity->expects($this->once())
            ->method('getCheckedOutBy')
            ->willReturn($checkedOutBy);
        $entity->expects($this->once())
            ->method('getCheckedOutByUser')
            ->willReturn($checkedOutByUser);

        $router->expects($this->once())
            ->method('generate')
            ->with(
                'mautic_user_action',
                [
                    'objectAction' => 'contact',
                    'objectId'     => $checkedOutBy,
                    'id'           => $id,
                    'subject'      => 'locked',
                    'returnUrl'    => $returnUrl,
                ]
            )
            ->willReturn($contactUrl);
        $matcher = $this->exactly(3);

        $coreParametersHelper->expects($matcher)
            ->method('get')->willReturnCallback(function (...$parameters) use ($matcher, $dateFormat1, $dateFormat2, $dateFormat3) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame('date_format_dateonly', $parameters[0]);
                return $dateFormat1;
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame('date_format_timeonly', $parameters[0]);
                return $dateFormat2;
            }
            if ($matcher->numberOfInvocations() === 3) {
                $this->assertSame('date_format_full', $parameters[0]);
                return $dateFormat3;
            }
        });
        $matcher = $this->exactly(3);

        $checkedOut->expects($matcher)
            ->method('format')->willReturnCallback(function (...$parameters) use ($matcher, $dateFormat1, $dateFormat2, $dateFormat3) {
            if ($matcher->numberOfInvocations() === 1) {
                $this->assertSame($dateFormat1, $parameters[0]);
                return '1';
            }
            if ($matcher->numberOfInvocations() === 2) {
                $this->assertSame($dateFormat2, $parameters[0]);
                return '2';
            }
            if ($matcher->numberOfInvocations() === 3) {
                $this->assertSame($dateFormat3, $parameters[0]);
                return '3';
            }
        });

        $flashBag->expects($this->once())
            ->method('add')
            ->with(
                'mautic.core.error.locked',
                [
                    '%name%'       => $name,
                    '%user%'       => $checkedOutByUser,
                    '%contactUrl%' => $contactUrl,
                    '%date%'       => 1,
                    '%time%'       => 2,
                    '%datetime%'   => 3,
                    '%override%'   => '',
                ]
            );

        $helper->addFlash($entity, $returnUrl, $canEdit, $modelName);
    }
}
