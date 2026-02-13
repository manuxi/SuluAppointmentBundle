<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Admin;

use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\DropdownToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Localization\Manager\LocalizationManagerInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;

class SuluAppointmentAdmin extends Admin
{
    public const NAV_ITEM = 'sulu_appointment.appointments';

    public const CALENDAR_VIEW = 'sulu_appointment.calendar_overview';
    public const DAY_VIEW = 'sulu_appointment.day_appointments';
    public const ADD_FORM_VIEW = 'sulu_appointment.appointment.add_form';
    public const EDIT_FORM_VIEW = 'sulu_appointment.appointment.edit_form';

    public function __construct(
        private ViewBuilderFactoryInterface $viewBuilderFactory,
        private SecurityCheckerInterface $securityChecker,
        private LocalizationManagerInterface $localizationManager,
    ) {
    }

    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if ($this->securityChecker->hasPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            // Root navigation item with icon
            $rootNavigationItem = new NavigationItem(static::NAV_ITEM);
            $rootNavigationItem->setIcon('su-calendar');
            $rootNavigationItem->setPosition(30);
            $rootNavigationItem->setView(static::CALENDAR_VIEW);

            // Child: Appointments (calendar)
            $appointmentsItem = new NavigationItem(static::NAV_ITEM);
            $appointmentsItem->setPosition(10);
            $appointmentsItem->setView(static::CALENDAR_VIEW);

            $rootNavigationItem->addChild($appointmentsItem);

            $navigationItemCollection->add($rootNavigationItem);
        }
    }

    public function configureViews(ViewCollection $viewCollection): void
    {
        $locales = $this->localizationManager->getLocales();

        // Calendar Overview - Main entry point (Custom View registered in JS)
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createViewBuilder(static::CALENDAR_VIEW, '/appointments/:locale', static::CALENDAR_VIEW)
                ->setOption('locales', $locales)
        );

        // Day Appointments - Filtered list for a specific day (Custom View registered in JS)
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createViewBuilder(static::DAY_VIEW, '/appointments/:locale/day/:date', static::DAY_VIEW)
                ->setOption('locales', $locales)
                ->setOption('addRoute', static::ADD_FORM_VIEW)
        );

        // Add Form
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createResourceTabViewBuilder(static::ADD_FORM_VIEW, '/appointments/:locale/add')
                ->setResourceKey(Appointment::RESOURCE_KEY)
                ->addLocales($locales)
                ->setBackView(static::CALENDAR_VIEW)
        );

        // Edit Form
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createResourceTabViewBuilder(static::EDIT_FORM_VIEW, '/appointments/:locale/:id')
                ->setResourceKey(Appointment::RESOURCE_KEY)
                ->addLocales($locales)
                ->setBackView(static::DAY_VIEW)
                ->addRouterAttributesToBackView(['date', 'locale'])
                ->setTitleProperty('title')
        );

        $formToolbarActions = [];

        if ($this->securityChecker->hasPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::LIVE)) {
            $editDropdownToolbarActions = [
                new ToolbarAction('sulu_admin.save'),
                new ToolbarAction('sulu_admin.publish'),
                new ToolbarAction('sulu_admin.set_unpublished'),
            ];

            if (\count($locales) > 1) {
                $editDropdownToolbarActions[] = new ToolbarAction('sulu_admin.copy_locale');
            }

            $formToolbarActions[] = new DropdownToolbarAction(
                'sulu_admin.edit',
                'su-cog',
                $editDropdownToolbarActions
            );
        } elseif ($this->securityChecker->hasPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::EDIT)) {
            $formToolbarActions[] = new ToolbarAction('sulu_admin.save');
        }

        if ($this->securityChecker->hasPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::DELETE)) {
            $formToolbarActions[] = new ToolbarAction('sulu_admin.delete');
        }

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(static::EDIT_FORM_VIEW . '.details', '/details')
                ->setResourceKey(Appointment::RESOURCE_KEY)
                ->setFormKey('appointment_details')
                ->setTabTitle('sulu_admin.details')
                ->addToolbarActions($formToolbarActions)
                ->setParent(static::EDIT_FORM_VIEW)
        );

        // Add Form Details Tab
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(static::ADD_FORM_VIEW . '.details', '/details')
                ->setResourceKey(Appointment::RESOURCE_KEY)
                ->setFormKey('appointment_details')
                ->setTabTitle('sulu_admin.details')
                ->addToolbarActions($formToolbarActions)
                ->setEditView(static::EDIT_FORM_VIEW)
                ->setParent(static::ADD_FORM_VIEW)
        );
    }

    public function getSecurityContexts(): array
    {
        return [
            self::SULU_ADMIN_SECURITY_SYSTEM => [
                'Appointments' => [
                    Appointment::SECURITY_CONTEXT => [
                        PermissionTypes::VIEW,
                        PermissionTypes::ADD,
                        PermissionTypes::EDIT,
                        PermissionTypes::DELETE,
                        PermissionTypes::LIVE,
                    ],
                ],
            ],
        ];
    }

    public function getConfigKey(): ?string
    {
        return 'sulu_appointment';
    }

    public function getConfig(): ?array
    {
        return [
            'calendarView' => static::CALENDAR_VIEW,
            'dayView' => static::DAY_VIEW,
        ];
    }
}

