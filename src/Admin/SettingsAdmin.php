<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Admin;

use Manuxi\SuluAppointmentBundle\Entity\AppointmentSettings;
use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Localization\Manager\LocalizationManagerInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;

class SettingsAdmin extends Admin
{
    public const SETTINGS_VIEW = 'sulu_appointment.settings';
    public const SETTINGS_FORM_VIEW_BASIC = 'sulu_appointment.settings.basic';
    public const SETTINGS_FORM_KEY_BASIC = 'settings_basic';
    public const SETTINGS_FORM_VIEW_VISUAL = 'sulu_appointment.settings.visual';
    public const SETTINGS_FORM_KEY_VISUAL = 'settings_visual';
    public const SETTINGS_FORM_VIEW_WORK_WEEK = 'sulu_appointment.settings.work_week';
    public const SETTINGS_FORM_KEY_WORK_WEEK = 'settings_work_week';
    public function __construct(
        private ViewBuilderFactoryInterface $viewBuilderFactory,
        private SecurityCheckerInterface $securityChecker,
        private LocalizationManagerInterface $localizationManager,
    ) {
    }

    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if ($this->securityChecker->hasPermission(AppointmentSettings::SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            // Add to existing Appointment Navigation Item
            if ($navigationItemCollection->has(AppointmentAdmin::NAV_ITEM)) {
                $rootNavigationItem = $navigationItemCollection->get(AppointmentAdmin::NAV_ITEM);

                $settingsItem = new NavigationItem('sulu_admin.settings');
                $settingsItem->setPosition(40);
                $settingsItem->setView(static::SETTINGS_VIEW);

                $rootNavigationItem->addChild($settingsItem);
            }
        }
    }

    public function configureViews(ViewCollection $viewCollection): void
    {
        $locales = $this->localizationManager->getLocales();
        $formToolbarActions = [];

        if ($this->securityChecker->hasPermission(AppointmentSettings::SECURITY_CONTEXT, PermissionTypes::EDIT)) {
            $formToolbarActions[] = new ToolbarAction('sulu_admin.save');
        }

        // 1. Parent Resource Tab View (Singleton with dummy ID)
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createResourceTabViewBuilder(static::SETTINGS_VIEW, '/appointment-settings/:id')
                ->setResourceKey(AppointmentSettings::RESOURCE_KEY)
                ->setAttributeDefault('id', '-')
        );

        // 2. Child Form Views
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(static::SETTINGS_FORM_VIEW_BASIC, '/basic')
                ->setResourceKey(AppointmentSettings::RESOURCE_KEY)
                ->setFormKey(static::SETTINGS_FORM_KEY_BASIC)
                ->setTabTitle('sulu_appointment.settings.tab_basic')
                ->addToolbarActions($formToolbarActions)
                ->setParent(static::SETTINGS_VIEW)
        );

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(static::SETTINGS_FORM_VIEW_VISUAL, '/visual')
                ->setResourceKey(AppointmentSettings::RESOURCE_KEY)
                ->setFormKey(static::SETTINGS_FORM_KEY_VISUAL)
                ->setTabTitle('sulu_appointment.settings.tab_visual')
                ->addToolbarActions($formToolbarActions)
                ->setParent(static::SETTINGS_VIEW)
        );

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(static::SETTINGS_FORM_VIEW_WORK_WEEK, '/work-week')
                ->setResourceKey(AppointmentSettings::RESOURCE_KEY)
                ->setFormKey(static::SETTINGS_FORM_KEY_WORK_WEEK)
                ->setTabTitle('sulu_appointment.settings.tab_work_week')
                ->addToolbarActions($formToolbarActions)
                ->setParent(static::SETTINGS_VIEW)
        );

    }

    public function getSecurityContexts(): array
    {
        return [
            self::SULU_ADMIN_SECURITY_SYSTEM => [
                'Appointments' => [
                    AppointmentSettings::SECURITY_CONTEXT => [
                        PermissionTypes::VIEW,
                        PermissionTypes::EDIT,
                    ],
                ],
            ],
        ];
    }
}
