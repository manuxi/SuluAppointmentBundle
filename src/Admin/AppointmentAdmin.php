<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Admin;

use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\SubAppointment;
use Sulu\Bundle\ActivityBundle\Infrastructure\Sulu\Admin\View\ActivityViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\DropdownToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Component\Localization\Manager\LocalizationManagerInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Content\Infrastructure\Sulu\Admin\ContentViewBuilderFactoryInterface;

class AppointmentAdmin extends Admin
{
    public const NAV_ITEM = 'sulu_appointment.appointments';

    public const CALENDAR_VIEW = 'sulu_appointment.calendar_overview';
    public const DAY_VIEW = 'sulu_appointment.day_appointments';
    public const ADD_FORM_VIEW = 'sulu_appointment.appointment.add_form';
    public const EDIT_FORM_VIEW = 'sulu_appointment.appointment.edit_form';

    public const SUB_LIST_VIEW = 'sulu_appointment.sub_appointment.list';
    public const SUB_ADD_FORM_VIEW = 'sulu_appointment.sub_appointment.add_form';
    public const SUB_ADD_FORM_DETAILS_VIEW = 'sulu_appointment.sub_appointment.add_form.details';
    public const SUB_EDIT_FORM_VIEW = 'sulu_appointment.sub_appointment.edit_form';
    public const SUB_EDIT_FORM_DETAILS_VIEW = 'sulu_appointment.sub_appointment.edit_form.details';

    public function __construct(
        private ViewBuilderFactoryInterface $viewBuilderFactory,
        private SecurityCheckerInterface $securityChecker,
        private LocalizationManagerInterface $localizationManager,
        private ContentViewBuilderFactoryInterface $contentViewBuilderFactory,
        private ActivityViewBuilderFactoryInterface $activityViewBuilderFactory
    ) {
    }

    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if ($this->securityChecker->hasPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            $rootNavigationItem = new NavigationItem(static::NAV_ITEM);
            $rootNavigationItem->setIcon('su-calendar');
            $rootNavigationItem->setPosition(30);
            $rootNavigationItem->setView(static::CALENDAR_VIEW);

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

        // Calendar Overview
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createViewBuilder(static::CALENDAR_VIEW, '/appointments/:locale', static::CALENDAR_VIEW)
                ->setOption('locales', $locales)
        );

        // Day Appointments
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createViewBuilder(static::DAY_VIEW, '/appointments/:locale/day/:date', static::DAY_VIEW)
                ->setOption('locales', $locales)
                ->setOption('addRoute', static::ADD_FORM_VIEW)
        );

        // Add Form
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createViewBuilder(static::ADD_FORM_VIEW, '/appointments/:locale/add', 'sulu_appointment.add_appointment')
                ->setOption('locales', $locales)
                ->setOption('resourceKey', Appointment::RESOURCE_KEY)
        );

        // Edit Form (ResourceTabView = container for tabs)
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createResourceTabViewBuilder(static::EDIT_FORM_VIEW, '/appointments/:locale/:id')
                ->setResourceKey(Appointment::RESOURCE_KEY)
                ->addLocales($locales)
                ->setBackView(static::DAY_VIEW)
                ->addRouterAttributesToBackView(['date', 'locale'])
                ->setTitleProperty('titleWithDate')
        );

        // --- Appointment Toolbar Actions ---
        // $detailsToolbarActions: for the Details tab (numeric array, original structure)
        // $contentToolbarActions: for ContentViewBuilderFactory (associative with 'save'/'edit' keys)
        $detailsToolbarActions = [
            new ToolbarAction('sulu_admin_extras.add_new', [
                'route' => static::ADD_FORM_VIEW,
                'passDate' => true,
            ]),
        ];
        $contentToolbarActions = [];

        if ($this->securityChecker->hasPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::LIVE)) {
            $saveWithPublishingAction = new ToolbarAction('sulu_admin.save_with_publishing');
            $detailsToolbarActions[] = $saveWithPublishingAction;

            $editDropdownToolbarActions = [
                new ToolbarAction('sulu_admin.save'),
                new ToolbarAction('sulu_admin.set_unpublished'),
            ];

            if (\count($locales) > 1) {
                $editDropdownToolbarActions[] = new ToolbarAction('sulu_admin.copy_locale');
            }

            $editDropdown = new DropdownToolbarAction(
                'sulu_admin.edit',
                'su-cog',
                $editDropdownToolbarActions
            );

            $detailsToolbarActions[] = $editDropdown;
            $contentToolbarActions['save'] = $saveWithPublishingAction;
            $contentToolbarActions['edit'] = $editDropdown;
        } elseif ($this->securityChecker->hasPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::EDIT)) {
            $saveAction = new ToolbarAction('sulu_admin.save');
            $detailsToolbarActions[] = $saveAction;
            $contentToolbarActions['save'] = $saveAction;
        }

        if ($this->securityChecker->hasPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::DELETE)) {
            $deleteAction = new ToolbarAction('sulu_admin.delete');
            $detailsToolbarActions[] = $deleteAction;
            $contentToolbarActions['delete'] = $deleteAction;
        }

        // Tab 1: Details
        $viewCollection->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(static::EDIT_FORM_VIEW . '.details', '/details')
                ->setResourceKey(Appointment::RESOURCE_KEY)
                ->setFormKey('appointment_details')
                ->setTabTitle('sulu_admin.details')
                ->addToolbarActions($detailsToolbarActions)
                ->setParent(static::EDIT_FORM_VIEW)
        );

        // Content Views (Excerpts, SEO, etc.)
        $viewBuilders = $this->contentViewBuilderFactory->createViews(
            Appointment::class,
            static::EDIT_FORM_VIEW,
            null,
            Appointment::SECURITY_CONTEXT,
            $contentToolbarActions
        );

        $skipViews = [
            static::ADD_FORM_VIEW . '.content',
            static::EDIT_FORM_VIEW . '.content',
            static::EDIT_FORM_VIEW . '.settings',
            static::EDIT_FORM_VIEW . '.insights',
            static::EDIT_FORM_VIEW . '.insights.versions',
        ];

        foreach ($viewBuilders as $viewBuilder) {
            if (\in_array($viewBuilder->getName(), $skipViews, true)) {
                continue;
            }
            $viewCollection->add($viewBuilder);
        }

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(static::EDIT_FORM_VIEW . '.settings', '/settings')
                ->setResourceKey(Appointment::RESOURCE_KEY)
                ->setFormKey('appointments_settings')
                ->setTabTitle('sulu_admin.settings')
                ->setTabOrder(1024)
                ->addToolbarActions($detailsToolbarActions)
                ->setParent(static::EDIT_FORM_VIEW)
        );

        if ($this->activityViewBuilderFactory->hasActivityListPermission()) {
            $viewCollection->add(
                $this->viewBuilderFactory
                    ->createResourceTabViewBuilder(static::EDIT_FORM_VIEW . '.insights', '/insights')
                    ->setResourceKey(Appointment::RESOURCE_KEY)
                    ->setTabOrder(6144)
                    ->setTabTitle('sulu_admin.insights')
                    ->setTitleProperty('')
                    ->setParent(static::EDIT_FORM_VIEW)
            );

            $viewCollection->add(
                $this->viewBuilderFactory
                    ->createListViewBuilder(static::EDIT_FORM_VIEW . '.insights.versions', '/versions')
                    ->setResourceKey(Appointment::RESOURCE_KEY . '_versions')
                    ->setListKey(Appointment::RESOURCE_KEY . '_versions')
                    ->setTabTitle('sulu_admin.versions')
                    ->addListAdapters(['table'])
                    ->addResourceStorePropertiesToListRequest(['id'])
                    ->setParent(static::EDIT_FORM_VIEW . '.insights')
            );

            $viewCollection->add(
                $this->activityViewBuilderFactory
                    ->createActivityListViewBuilder(
                        static::EDIT_FORM_VIEW . '.insights.activity',
                        '/activities',
                        Appointment::RESOURCE_KEY
                    )
                    ->setParent(static::EDIT_FORM_VIEW . '.insights')
            );
        }

        // =========================================================
        // Tab 2: Sub-Appointments
        // =========================================================
        $this->configureSubAppointmentViews($viewCollection);
    }

    private function configureSubAppointmentViews(ViewCollection $viewCollection): void
    {
        if (!$this->securityChecker->hasPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            return;
        }

        $subListToolbarActions = [];
        $subFormToolbarActions = [];

        if ($this->securityChecker->hasPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::ADD)) {
            $subListToolbarActions[] = new ToolbarAction('sulu_admin.add');
        }
        if ($this->securityChecker->hasPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::EDIT)) {
            $subFormToolbarActions[] = new ToolbarAction('sulu_admin.save');
        }
        if ($this->securityChecker->hasPermission(Appointment::SECURITY_CONTEXT, PermissionTypes::DELETE)) {
            $subListToolbarActions[] = new ToolbarAction('sulu_admin.delete');
            $subFormToolbarActions[] = new ToolbarAction('sulu_admin.delete');
        }

        // Sub-Appointments List Tab (sibling of "Details")
        /*$viewCollection->add(
            $this->viewBuilderFactory
                ->createListViewBuilder(static::SUB_LIST_VIEW, '/sub-appointments')
                ->setResourceKey(SubAppointment::RESOURCE_KEY)
                ->setListKey('sub_appointments')
                ->addListAdapters(['table'])
                ->addToolbarActions($subListToolbarActions)
                ->addRouterAttributesToListRequest(['id' => 'appointmentId'])
                ->setAddView(static::SUB_ADD_FORM_VIEW)
                ->setEditView(static::SUB_EDIT_FORM_VIEW)
                ->setTabTitle('sulu_appointment.sub_appointments')
                ->setTabOrder(30)
                ->setParent(static::EDIT_FORM_VIEW)
        );*/

        // Sub-Appointment Add Form
        /*$viewCollection->add(
            $this->viewBuilderFactory
                ->createResourceTabViewBuilder(static::SUB_ADD_FORM_VIEW, '/sub-appointments/add')
                ->setResourceKey(SubAppointment::RESOURCE_KEY)
                ->setBackView(static::SUB_LIST_VIEW)
                ->setParent(static::SUB_LIST_VIEW)
        );

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(static::SUB_ADD_FORM_DETAILS_VIEW, '/details')
                ->setResourceKey(SubAppointment::RESOURCE_KEY)
                ->setFormKey('sub_appointment_details')
                ->setTabTitle('sulu_admin.details')
                ->setEditView(static::SUB_EDIT_FORM_VIEW)
                ->addToolbarActions($subFormToolbarActions)
                ->addRouterAttributesToFormRequest(['id' => 'appointmentId'])
                ->setParent(static::SUB_ADD_FORM_VIEW)
        );*/

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createFormOverlayListViewBuilder(
                    static::EDIT_FORM_VIEW . '.sub_appointments',
                    '/sub-appointments'
                )
                ->setResourceKey('sub_appointments')
                ->setListKey('sub_appointments')
                ->setFormKey('sub_appointment_details')
                ->addListAdapters(['table'])
                ->addRouterAttributesToListRequest(['id' => 'appointmentId'])
                ->addRouterAttributesToFormRequest(['id' => 'appointmentId'])
                ->setTabTitle('sulu_appointment.sub_appointments')
                ->setTabOrder(30)
                ->addToolbarActions([
                    new ToolbarAction('sulu_admin.add'),
                    new ToolbarAction('sulu_admin.delete'),
                ])
                ->setParent(static::EDIT_FORM_VIEW)
        );

        // Sub-Appointment Edit Form
        /*$viewCollection->add(
            $this->viewBuilderFactory
                ->createResourceTabViewBuilder(static::SUB_EDIT_FORM_VIEW, '/sub-appointments/:id')
                ->setResourceKey(SubAppointment::RESOURCE_KEY)
                ->setBackView(static::SUB_LIST_VIEW)
                ->setParent(static::SUB_LIST_VIEW)
        );

        $viewCollection->add(
            $this->viewBuilderFactory
                ->createFormViewBuilder(static::SUB_EDIT_FORM_DETAILS_VIEW, '/details')
                ->setResourceKey(SubAppointment::RESOURCE_KEY)
                ->setFormKey('sub_appointment_details')
                ->setTabTitle('sulu_admin.details')
                ->addToolbarActions($subFormToolbarActions)
                ->addRouterAttributesToFormRequest(['id' => 'appointmentId'])
                ->setParent(static::SUB_EDIT_FORM_VIEW)
        );*/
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