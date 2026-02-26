<?php

declare(strict_types=1);

namespace Manuxi\SuluAppointmentBundle\Admin;

use Manuxi\SuluAppointmentBundle\Entity\Appointment;
use Manuxi\SuluAppointmentBundle\Entity\Resource;
use Sulu\Bundle\ActivityBundle\Infrastructure\Sulu\Admin\View\ActivityViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\Admin;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItem;
use Sulu\Bundle\AdminBundle\Admin\Navigation\NavigationItemCollection;
use Sulu\Bundle\AdminBundle\Admin\View\DropdownToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ToolbarAction;
use Sulu\Bundle\AdminBundle\Admin\View\ViewBuilderFactoryInterface;
use Sulu\Bundle\AdminBundle\Admin\View\ViewCollection;
use Sulu\Bundle\AdminBundle\Exception\NavigationItemNotFoundException;
use Sulu\Component\Localization\Manager\LocalizationManagerInterface;
use Sulu\Component\Security\Authorization\PermissionTypes;
use Sulu\Component\Security\Authorization\SecurityCheckerInterface;
use Sulu\Content\Infrastructure\Sulu\Admin\ContentViewBuilderFactoryInterface;

class ResourceAdmin extends Admin
{
    public const NAV_ITEM = 'sulu_appointment.resources';

    public const LIST_VIEW = 'sulu_appointment.resource.list';
    public const ADD_FORM_VIEW = 'sulu_appointment.resource.add_form';
    public const ADD_FORM_DETAILS_VIEW = 'sulu_appointment.resource.add_form.details';
    public const EDIT_FORM_VIEW = 'sulu_appointment.resource.edit_form';
    public const EDIT_FORM_DETAILS_VIEW = 'sulu_appointment.resource.edit_form.details';

    public function __construct(
        private ViewBuilderFactoryInterface $viewBuilderFactory,
        private SecurityCheckerInterface $securityChecker,
        private LocalizationManagerInterface $localizationManager,
        private ContentViewBuilderFactoryInterface $contentViewBuilderFactory,
        private ActivityViewBuilderFactoryInterface $activityViewBuilderFactory
    ) {
    }

    /**
     * @throws NavigationItemNotFoundException
     */
    public function configureNavigationItems(NavigationItemCollection $navigationItemCollection): void
    {
        if ($this->securityChecker->hasPermission(Resource::SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            $module = $navigationItemCollection->get(AppointmentAdmin::NAV_ITEM);
            $resources = new NavigationItem(static::NAV_ITEM);
            $resources->setPosition(20);
            $resources->setView(static::LIST_VIEW);

            $module->addChild($resources);
        }
    }

    public function configureViews(ViewCollection $viewCollection): void
    {
        $locales = $this->localizationManager->getLocales();

        $detailsToolbarActions = [
            new ToolbarAction('sulu_admin_extras.add_new', ['route' => static::ADD_FORM_VIEW]),
        ];
        $contentToolbarActions = [];
        $listToolbarActions = [];

        if ($this->securityChecker->hasPermission(Resource::SECURITY_CONTEXT, PermissionTypes::ADD)) {
            $listToolbarActions[] = new ToolbarAction('sulu_admin.add');
        }

        if ($this->securityChecker->hasPermission(Resource::SECURITY_CONTEXT, PermissionTypes::LIVE)) {
            $saveWithPublishingAction = new ToolbarAction('sulu_admin.save_with_publishing');
            $detailsToolbarActions[] = $saveWithPublishingAction;

            $editDropdownToolbarActions = [
                new ToolbarAction('sulu_admin.save'),
                new ToolbarAction('sulu_admin.set_unpublished'),
            ];

            $editDropdown = new DropdownToolbarAction(
                'sulu_admin.edit',
                'su-cog',
                $editDropdownToolbarActions
            );

            $detailsToolbarActions[] = $editDropdown;
            $contentToolbarActions['save'] = $saveWithPublishingAction;
            $contentToolbarActions['edit'] = $editDropdown;
        } elseif ($this->securityChecker->hasPermission(Resource::SECURITY_CONTEXT, PermissionTypes::EDIT)) {
            $saveAction = new ToolbarAction('sulu_admin.save');
            $detailsToolbarActions[] = $saveAction;
            $contentToolbarActions['save'] = $saveAction;
        }

        if ($this->securityChecker->hasPermission(Resource::SECURITY_CONTEXT, PermissionTypes::DELETE)) {
            $deleteAction = new ToolbarAction('sulu_admin.delete');
            $detailsToolbarActions[] = $deleteAction;
            $contentToolbarActions['delete'] = $deleteAction;
            $listToolbarActions[] = new ToolbarAction('sulu_admin.delete');
        }

        if ($this->securityChecker->hasPermission(Resource::SECURITY_CONTEXT, PermissionTypes::VIEW)) {
            // List View
            $viewCollection->add(
                $this->viewBuilderFactory->createListViewBuilder(static::LIST_VIEW, '/resources/:locale')
                    ->setResourceKey(Resource::RESOURCE_KEY)
                    ->setListKey(Resource::LIST_KEY)
                    ->setTitle('sulu_appointment.resources')
                    ->addListAdapters(['table'])
                    ->addLocales($locales)
                    ->setDefaultLocale($locales[0])
                    ->setAddView(static::ADD_FORM_VIEW)
                    ->setEditView(static::EDIT_FORM_VIEW)
                    ->addToolbarActions($listToolbarActions)
            );

            // Add Form
            $viewCollection->add(
                $this->viewBuilderFactory->createResourceTabViewBuilder(static::ADD_FORM_VIEW, '/resources/:locale/add')
                    ->setResourceKey(Resource::RESOURCE_KEY)
                    ->addLocales($locales)
                    ->setBackView(static::LIST_VIEW)
            );

            // Add Details Form
            $viewCollection->add(
                $this->viewBuilderFactory->createFormViewBuilder(static::ADD_FORM_DETAILS_VIEW, '/details')
                    ->setResourceKey(Resource::RESOURCE_KEY)
                    ->setFormKey('resource_details')
                    ->setTabTitle('sulu_admin.details')
                    ->setEditView(static::EDIT_FORM_VIEW)
                    ->addToolbarActions([new ToolbarAction('sulu_admin.save')])
                    ->setParent(static::ADD_FORM_VIEW)
            );

            // Edit Form
            $viewCollection->add(
                $this->viewBuilderFactory->createResourceTabViewBuilder(static::EDIT_FORM_VIEW, '/resources/:locale/:id')
                    ->setResourceKey(Resource::RESOURCE_KEY)
                    ->addLocales($locales)
                    ->setBackView(static::LIST_VIEW)
                    ->setTitleProperty('title')
            );

            // Edit Details Form
            $viewCollection->add(
                $this->viewBuilderFactory->createFormViewBuilder(static::EDIT_FORM_DETAILS_VIEW, '/details')
                    ->setResourceKey(Resource::RESOURCE_KEY)
                    ->setFormKey('resource_details')
                    ->setTabTitle('sulu_admin.details')
                    ->addToolbarActions($detailsToolbarActions)
                    ->setParent(static::EDIT_FORM_VIEW)
            );

            // Content Views (Excerpts, SEO, etc.)
            $viewBuilders = $this->contentViewBuilderFactory->createViews(
                Resource::class,
                static::EDIT_FORM_VIEW,
                static::ADD_FORM_VIEW,
                Resource::SECURITY_CONTEXT,
                $contentToolbarActions
            );

            $skipViews = [
                static::ADD_FORM_VIEW . '.content',
                static::EDIT_FORM_VIEW . '.content',
                static::EDIT_FORM_VIEW . '.settings',
                static::EDIT_FORM_VIEW . '.seo',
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
                    ->setResourceKey(Resource::RESOURCE_KEY)
                    ->setFormKey('resource_settings')
                    ->setTabTitle('sulu_admin.settings')
                    ->setTabOrder(1024)
                    ->addToolbarActions($detailsToolbarActions)
                    ->setParent(static::EDIT_FORM_VIEW)
            );

            if ($this->activityViewBuilderFactory->hasActivityListPermission()) {
                $viewCollection->add(
                    $this->viewBuilderFactory
                        ->createResourceTabViewBuilder(static::EDIT_FORM_VIEW . '.insights', '/insights')
                        ->setResourceKey(Resource::RESOURCE_KEY)
                        ->setTabOrder(6144)
                        ->setTabTitle('sulu_admin.insights')
                        ->setTitleProperty('')
                        ->setParent(static::EDIT_FORM_VIEW)
                );

                $viewCollection->add(
                    $this->viewBuilderFactory
                        ->createListViewBuilder(static::EDIT_FORM_VIEW . '.insights.versions', '/versions')
                        ->setResourceKey(Resource::LIST_KEY . '_versions')
                        ->setListKey(Resource::LIST_KEY . '_versions')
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
                            Resource::RESOURCE_KEY
                        )
                        ->setParent(static::EDIT_FORM_VIEW . '.insights')
                );
            }
        }
    }

    public function getSecurityContexts(): array
    {
        return [
            self::SULU_ADMIN_SECURITY_SYSTEM => [
                'Appointments' => [
                    Resource::SECURITY_CONTEXT => [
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
}
