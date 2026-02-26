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
use Symfony\Component\Yaml\Yaml;

class SuluAppointmentExtension extends Extension implements PrependExtensionInterface
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $configuration = new Configuration();
        $config = $this->processConfiguration($configuration, $configs);

        $container->setParameter('sulu_appointment.resource_types', $config['resource_types']);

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

        if ($container->hasExtension('sulu_seo')) {
            $container->prependExtensionConfig(
                'sulu_seo',
                [
                    'content' => [
                        'types' => [
                            Resource::TEMPLATE_TYPE => [
                                'template_driver' => true,
                            ],
                            Appointment::TEMPLATE_TYPE => [
                                'template_driver' => true,
                            ],
                        ],
                    ],
                ]
            );
        }

        if ($container->hasExtension('sulu_excerpt')) {
            $container->prependExtensionConfig(
                'sulu_excerpt',
                [
                    'content' => [
                        'types' => [
                            Resource::TEMPLATE_TYPE => [
                                'template_driver' => true,
                            ],
                            Appointment::TEMPLATE_TYPE => [
                                'template_driver' => true,
                            ],
                        ],
                    ],
                ]
            );
        }

        if ($container->hasExtension('sulu_media')) {
            $container->prependExtensionConfig(
                'sulu_media',
                [
                    'system_collections' => [
                        'sulu_appointment' => [
                            'meta_title' => [
                                'de' => 'Termin-Medien',
                                'en' => 'Appointment Media',
                            ],
                            'collections' => [
                                'resources' => [
                                    'meta_title' => [
                                        'de' => 'Ressourcen',
                                        'en' => 'Resources',
                                    ],
                                ],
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
                        'appointments_versions' => [
                            'routes' => [
                                'list' => 'sulu_appointment.get_appointment_versions',
                                'detail' => 'sulu_appointment.get_appointment',
                            ],
                        ],
                        'appointment_resources' => [
                            'routes' => [
                                'list' => 'sulu_appointment.get_resources',
                                'detail' => 'sulu_appointment.get_resource',
                            ],
                        ],
                        'resources_versions' => [
                            'routes' => [
                                'list' => 'sulu_appointment.get_resource_versions',
                                'detail' => 'sulu_appointment.get_resource',
                            ],
                        ],
                        'appointment_settings' => [
                            'routes' => [
                                'detail' => 'sulu_appointment.get_appointment-settings',
                            ],
                        ],
                        'sub_appointments' => [
                            'routes' => [
                                'list' => 'sulu_appointment.get_sub-appointments',
                                'detail' => 'sulu_appointment.get_sub-appointment',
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
                                            'display',
                                        ],
                                        'icon' => 'su-user',
                                        'empty_text' => 'sulu_appointment.resource_type.none_selected',
                                        'overlay_title' => 'sulu_appointment.resource_type.select',
                                    ],
                                    'auto_complete' => [
                                        'display_property' => 'display',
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

        if ($container->hasExtension('sulu_admin_extras')) {
            $container->prependExtensionConfig(
                'sulu_admin_extras',
                [
                    'color_palettes' => [
                        'appointment_types' => [
                            'default' => ['color' => '#8e9eab', 'name' => 'sulu_appointment.appointment_types.default'],        // Subdued cool grey
                            'checkup' => ['color' => '#10b981', 'name' => 'sulu_appointment.appointment_types.checkup'],        // Vibrant mint green
                            'treatment' => ['color' => '#3b82f6', 'name' => 'sulu_appointment.appointment_types.treatment'],      // Bright, modern blue
                            'consultation' => ['color' => '#8b5cf6', 'name' => 'sulu_appointment.appointment_types.consultation'],   // Elegant violet/purple
                            'emergency' => ['color' => '#ef4444', 'name' => 'sulu_appointment.appointment_types.emergency'],      // Softened solid red
                            'followup' => ['color' => '#f59e0b', 'name' => 'sulu_appointment.appointment_types.followup'],       // Warm golden orange
                            'surgery' => ['color' => '#78716c', 'name' => 'sulu_appointment.appointment_types.surgery'],        // Clean taupe/warm grey
                            'vaccination' => ['color' => '#06b6d4', 'name' => 'sulu_appointment.appointment_types.vaccination'],    // Crisp cyan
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