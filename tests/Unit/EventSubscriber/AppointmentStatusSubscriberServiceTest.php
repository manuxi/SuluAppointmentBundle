<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Tests\Unit\EventSubscriber;

use Manuxi\SuluAppointmentBundle\EventSubscriber\AppointmentStatusSubscriber;
use PHPUnit\Framework\Attributes\CoversNothing;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\HttpKernel\DependencyInjection\ResettableServicePass;
use Symfony\Component\HttpKernel\DependencyInjection\ServicesResetter;

/**
 * The subscriber is reset by the kernel.reset tag with an explicit method,
 * without ResetInterface: the bundle does not require symfony/service-contracts.
 */
#[CoversNothing]
class AppointmentStatusSubscriberServiceTest extends TestCase
{
    public function testResetIsRegisteredThroughTheKernelResetTag(): void
    {
        $container = new ContainerBuilder();
        (new YamlFileLoader($container, new FileLocator(\dirname(__DIR__, 3) . '/src/Resources/config')))
            ->load('services.yaml');

        $definition = $container->getDefinition(AppointmentStatusSubscriber::class);
        $this->assertSame([['method' => 'reset']], $definition->getTag('kernel.reset'));
        $this->assertTrue(method_exists(AppointmentStatusSubscriber::class, 'reset'));

        // Symfony's own pass accepts the tag and wires the method into the resetter.
        $container->register('services_resetter', ServicesResetter::class)->setArguments([[], []]);
        (new ResettableServicePass())->process($container);

        $this->assertSame(
            [AppointmentStatusSubscriber::class => ['reset']],
            $container->getDefinition('services_resetter')->getArgument(1)
        );
    }
}
