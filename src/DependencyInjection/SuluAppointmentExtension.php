<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\DependencyInjection;

use Manuxi\SuluAppointmentBundle\Admin\ResourceAdmin;
use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;
use Symfony\Component\HttpKernel\DependencyInjection\Extension;

class SuluAppointmentExtension extends Extension implements PrependExtensionInterface
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $loader = new YamlFileLoader($container, new FileLocator(__DIR__ . '/../Resources/config'));
        $loader->load('services.yaml');
    }

    public function prepend(ContainerBuilder $container): void
    {
        if ($container->hasExtension('doctrine')) {
            $container->prependExtensionConfig(
                'doctrine',
                [
                    'orm' => [
                        'mappings' => [
                            'SuluAppointmentBundle' => [
                                'type' => 'xml',
                                'dir' => __DIR__ . '/../Resources/config/doctrine',
                                'prefix' => 'Manuxi\SuluAppointmentBundle\Entity',
                                'alias' => 'SuluAppointmentBundle',
                            ],
                        ],
                    ],
                ]
            );
        }

        if ($container->hasExtension('sulu_admin')) {
            $container->prependExtensionConfig(
                'sulu_admin',
                [
                    'lists' => [
                        'directories' => [
                            __DIR__ . '/../Resources/config/lists',
                        ],
                    ],
                    'forms' => [
                        'directories' => [
                            __DIR__ . '/../Resources/config/forms',
                        ],
                    ],
                    'resources' => [
                        'appointments' => [
                            'routes' => [
                                'list' => 'sulu_appointment.get_appointments',
                                'detail' => 'sulu_appointment.get_appointment',
                            ],
                        ],
                        'appointment_resources' => [
                            'routes' => [
                                'list' => 'sulu_appointment.get_resources',
                                'detail' => 'sulu_appointment.get_resource',
                            ],
                        ],
                        'appointment_settings' => [
                            'routes' => [
                                'detail' => 'sulu_appointment.get_appointment-settings',
                            ],
                        ],
                    ],
                    'field_type_options' => [
                        'single_selection' => [
                            'single_resource_selection' => [
                                'default_type' => 'list_overlay',
                                'resource_key' => Resource::RESOURCE_KEY,
                                'view' => [
                                    'name' => ResourceAdmin::EDIT_FORM_VIEW,
                                    'result_to_view' => [
                                        'id' => 'id',
                                    ],
                                ],
                                'types' => [
                                    'list_overlay' => [
                                        'adapter' => 'table',
                                        'list_key' => Resource::LIST_KEY,
                                        'display_properties' => [
                                            'title',
                                            'type',
                                        ],
                                        'icon' => 'su-user',
                                        'empty_text' => 'sulu_appointment.no_resource_selected',
                                        'overlay_title' => 'sulu_appointment.select_resource',
                                    ],
                                    'auto_complete' => [
                                        'display_property' => 'title',
                                        'search_properties' => [
                                            'title',
                                        ],
                                    ],
                                ],
                            ],
                        ],
                    ],
                ]
            );
        }

        $container->loadFromExtension('framework', [
            'translator' => ['paths' => [__DIR__ . '/../Resources/translations/']],
        ]);
    }
}