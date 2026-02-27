// @flow
import React from 'react';
import { action, observable } from 'mobx';
import { observer } from 'mobx-react';
import { List, ListStore, withToolbar, resourceFormStoreFactory } from 'sulu-admin-bundle/containers';
import FormOverlay from 'sulu-admin-bundle/containers/FormOverlay';
import Icon from 'sulu-admin-bundle/components/Icon';
import ResourceRequester from 'sulu-admin-bundle/services/ResourceRequester';
import ResourceStore from 'sulu-admin-bundle/stores/ResourceStore';
import Requester from 'sulu-admin-bundle/services/Requester';
import { translate } from 'sulu-admin-bundle/utils';
import dayAppointmentsStyles from './dayAppointments.scss';
import type { ViewProps } from 'sulu-admin-bundle/containers';
import type { IObservableValue } from 'mobx/lib/mobx';
import DropdownOverlay from '../../components/DropdownOverlay';

const CALENDAR_ROUTE = 'sulu_appointment.calendar_overview';
const EDIT_ROUTE = 'sulu_appointment.appointment.edit_form';
const ADD_FORM_ROUTE = 'sulu_appointment.appointment.add_form';
const RESOURCE_KEY = 'appointments';
const LIST_KEY = 'appointments';
const USER_SETTINGS_KEY = 'day_appointments';
const SHOW_COMPLETED_STORAGE_KEY = 'sulu_appointment_show_completed';
const PREFILL_STORAGE_KEY = 'sulu_appointment_prefill';
const QUICK_ADD_FORM_KEY = 'appointment_quick_add';

@observer
class DayAppointments extends React.Component<ViewProps> {
    locale: IObservableValue<string> = observable.box();
    page: IObservableValue<number> = observable.box(1);
    date: IObservableValue<string> = observable.box();
    showCompleted: IObservableValue<boolean> = observable.box(false);
    @observable listStore: ListStore;
    refreshInterval: ?IntervalID = null;

    @observable.ref quickAddFormStore = null;
    @observable.ref quickAddResourceStore = null;
    @observable quickAddOpen: boolean = false;

    static remountViewOnLogin = true;

    static getDerivedRouteAttributes() {
        return {
            limit: ListStore.getLimitSetting(RESOURCE_KEY, USER_SETTINGS_KEY),
        };
    }

    constructor(props: ViewProps) {
        super(props);
        const { router } = this.props;

        router.bind('locale', this.locale);
        router.bind('date', this.date);
        router.bind('page', this.page, 1);

        const savedShowCompleted = localStorage.getItem(SHOW_COMPLETED_STORAGE_KEY);
        const initialShowCompleted = savedShowCompleted === 'true';
        this.showCompleted = observable.box(initialShowCompleted);

        router.bind('showCompleted', this.showCompleted, initialShowCompleted);

        this.createListStore();
        this.setupAutoRefresh();
    }

    setupAutoRefresh() {
        ResourceRequester.get('appointment_settings')
            .then(action((settings) => {
                const interval = settings.dayListRefreshInterval;
                if (interval && interval > 0) {
                    this.refreshInterval = setInterval(() => {
                        this.listStore.reload();
                    }, interval * 1000);
                }
            }))
            .catch(() => {
            });
    }

    createListStore() {
        const { router } = this.props;

        this.listStore = new ListStore(
            RESOURCE_KEY,
            LIST_KEY,
            USER_SETTINGS_KEY,
            {
                page: this.page,
                locale: this.locale,
            },
            {
                date: this.date,
                showCompleted: this.showCompleted,
            }
        );

        router.bind('limit', this.listStore.limit, 10);
    }

    componentWillUnmount() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
            this.refreshInterval = null;
        }
        this.destroyQuickAddFormStore();
        this.listStore.destroy();
    }

    handleItemClick = (id: string | number) => {
        const { router } = this.props;
        router.navigate(
            EDIT_ROUTE,
            {
                id,
                locale: this.locale.get(),
                date: this.date.get(),
            }
        );
    };

    formatDate = (dateStr: ?string) => {
        if (!dateStr) return '';
        const d = new Date(dateStr);
        if (isNaN(d.getTime())) return '';
        return d.toLocaleDateString(this.locale.get() || 'de', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric',
        });
    };

    getHeaderText = () => {
        const selectedDate = this.date.get();

        if (this.listStore.initialized && !this.listStore.loading) {
            const data = this.listStore.data;
            if (data && data.length > 0) {
                const starts = data
                    .map(item => item.start)
                    .filter(Boolean)
                    .sort();

                if (starts.length > 0) {
                    const first = this.formatDate(starts[0]);
                    const last = this.formatDate(starts[starts.length - 1]);
                    if (first === last) {
                        return translate('sulu_appointment.appointments_for') + ': ' + first;
                    }
                    return translate('sulu_appointment.appointments_for') + ': ' + first + ' – ' + last;
                }
            }
        }

        if (selectedDate) {
            return translate('sulu_appointment.appointments_for') + ': ' + this.formatDate(selectedDate);
        }

        return translate('sulu_appointment.appointments');
    };

    @observable isDropdownOpen = false;

    @action
    toggleDropdown = () => {
        this.isDropdownOpen = !this.isDropdownOpen;
    };

    @action
    closeDropdown = () => {
        this.isDropdownOpen = false;
    };

    /* Quick-Add Popover */

    @action openQuickAddOverlay = () => {
        this.destroyQuickAddFormStore();

        const locale = this.locale.get() || 'de';
        this.quickAddResourceStore = new ResourceStore(RESOURCE_KEY, undefined, { locale: this.locale });

        this.quickAddFormStore = resourceFormStoreFactory.createFromResourceStore(
            this.quickAddResourceStore,
            QUICK_ADD_FORM_KEY,
        );

        const dateParam = this.date.get();
        let dateStr = null;
        if (dateParam) {
            const d = new Date(dateParam);
            dateStr = d.getFullYear() + '-' + String(d.getMonth() + 1).padStart(2, '0') + '-' + String(d.getDate()).padStart(2, '0');
        }
        if (dateStr) {
            Requester.get('/admin/api/appointments/defaults?date=' + encodeURIComponent(dateStr) + '&locale=' + locale)
                .then(action((defaults) => {
                    if (this.quickAddResourceStore) {
                        if (defaults.start) {
                            this.quickAddResourceStore.set('start', defaults.start);
                        }
                        if (defaults.end) {
                            this.quickAddResourceStore.set('end', defaults.end);
                        }
                        if (defaults.defaultResource) {
                            this.quickAddResourceStore.set('resource', defaults.defaultResource);
                        }
                    }
                }))
                .catch(() => { });
        }

        this.quickAddOpen = true;
    };

    @action handleQuickAddConfirm = () => {
        this.destroyQuickAddFormStore();
        this.quickAddOpen = false;
        this.listStore.reload();
    };

    @action handleQuickAddClose = () => {
        this.destroyQuickAddFormStore();
        this.quickAddOpen = false;
    };

    destroyQuickAddFormStore() {
        if (this.quickAddFormStore && typeof this.quickAddFormStore.destroy === 'function') {
            this.quickAddFormStore.destroy();
        }
        if (this.quickAddResourceStore) {
            this.quickAddResourceStore.destroy();
        }
        this.quickAddFormStore = null;
        this.quickAddResourceStore = null;
    }

    @action
    handleOpenDrawer = (id: string | number) => {
        const data = this.listStore.data;
        const item = data.find(d => d.id === id || d.id === String(id));

        if (window.suluAdminExtras && window.suluAdminExtras.drawerStore) {
            window.suluAdminExtras.drawerStore.openDrawer('appointment_sub_appointments', {
                appointmentId: String(id),
                appointmentTitle: item?.title || null,
                appointmentStatus: item?.status || null,
                appointmentStart: item?.start || null,
                appointmentEnd: item?.end || null,
                statusColor: item?.typeColor || null,
                onStatusChange: () => this.listStore.reload(),
            });
        }
    };

    @action
    handleOpenWizard = () => {
        if (window.suluAdminExtras && window.suluAdminExtras.drawerStore) {
            window.suluAdminExtras.drawerStore.openDrawer('appointment_availability_wizard', {
                onBookSlot: (dateStr, timeStr, duration) => {
                    const { router } = this.props;
                    router.navigate(ADD_FORM_ROUTE, {
                        locale: this.locale.get(),
                        date: dateStr,
                        time: timeStr,
                        duration: duration
                    });
                }
            });
        }
    };

    handleNavigateToSubDetail = (appointmentId: string, subId: number) => {
        const { router } = this.props;
        router.navigate(
            'sulu_appointment.sub_appointment.edit_form',
            {
                id: subId,
                locale: this.locale.get(),
            }
        );
    };

    handleNavigateToSubAdd = (appointmentId: string) => {
        const { router } = this.props;
        router.navigate(
            'sulu_appointment.sub_appointment.add_form',
            {
                locale: this.locale.get(),
            }
        );
    };

    handleBulkStatus = (status: string) => {
        const selectedIds = this.listStore.selectionIds;
        if (selectedIds.length === 0) {
            return;
        }

        let url = '/admin/api/appointments/bulk-' + status;

        fetch(url + '?locale=' + (this.locale.get() || 'de'), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ids: selectedIds }),
        })
            .then(() => {
                this.listStore.clearSelection();
                this.listStore.reload();
            });
    };

    render() {
        const actions = [
            {
                label: translate('sulu_appointment.mark_arrived'),
                onClick: () => this.handleBulkStatus('arrived'),
                disabled: this.listStore.selectionIds.length === 0,
                icon: 'su-user',
            },
            {
                label: translate('sulu_appointment.mark_completed'),
                onClick: () => this.handleBulkStatus('completed'),
                disabled: this.listStore.selectionIds.length === 0,
                icon: 'su-check',
            },
        ];

        let GlobalDrawer = null;
        if (window.suluAdminExtras && window.suluAdminExtras.Drawer) {
            GlobalDrawer = window.suluAdminExtras.Drawer;
        }

        return (
            <div className={dayAppointmentsStyles.container}>
                <h2 className={dayAppointmentsStyles.dateHeader}>
                    {this.getHeaderText()}
                </h2>
                <List
                    adapters={['table']}
                    itemActionsProvider={(item) => {
                        if (!item) {
                            return [
                                {
                                    type: 'button',
                                    icon: 'su-process',
                                    disabled: true,
                                },
                            ];
                        }

                        const subCount = item.subCount || 0;

                        return [
                            {
                                type: 'button',
                                icon: 'su-process',
                                onClick: (id) => this.handleOpenDrawer(id),
                                label: subCount > 0 ? String(subCount) : '',
                            },
                        ];
                    }}
                    onItemClick={this.handleItemClick}
                    searchable={false}
                    selectable={true}
                    store={this.listStore}
                />
                {this.isDropdownOpen && (
                    <DropdownOverlay
                        items={actions}
                        onClose={this.closeDropdown}
                    />
                )}
                {GlobalDrawer && <GlobalDrawer />}
                {this.quickAddOpen && this.quickAddFormStore && (
                    <FormOverlay
                        confirmText={translate('sulu_admin.save')}
                        formStore={this.quickAddFormStore}
                        onClose={this.handleQuickAddClose}
                        onConfirm={this.handleQuickAddConfirm}
                        open={true}
                        size="small"
                        title={translate('sulu_appointment.quick_add_title')}
                    />
                )}
            </div>
        );
    }
}

export default withToolbar(DayAppointments, function () {
    const { router } = this.props;
    const {
        route: {
            options: {
                locales,
                addRoute,
            },
        },
    } = router;

    const locale = locales
        ? {
            value: this.locale.get(),
            onChange: action((locale) => {
                this.locale.set(locale);
            }),
            options: locales.map((locale) => ({
                value: locale,
                label: locale,
            })),
        }
        : undefined;

    const items = [];

    items.push({
        icon: 'su-plus-circle',
        label: translate('sulu_admin.add'),
        onClick: this.openQuickAddOverlay,
        type: 'button',
    });

    items.push({
        icon: 'su-search',
        label: 'Termin finden',
        onClick: this.handleOpenWizard,
        type: 'button',
    });

    items.push({
        icon: this.showCompleted.get() ? 'su-eye' : 'su-hide',
        label: this.showCompleted.get() ? translate('sulu_appointment.all_appointments') : translate('sulu_appointment.open_appointments'),
        onClick: action(() => {
            const newValue = !this.showCompleted.get();
            this.showCompleted.set(newValue);
            localStorage.setItem(SHOW_COMPLETED_STORAGE_KEY, newValue ? 'true' : 'false');
        }),
        type: 'button',
        active: this.showCompleted.get(),
    });

    items.push({
        icon: 'su-cog',
        label: (
            <React.Fragment>
                {translate('sulu_appointment.actions')}
                &nbsp;
                <Icon name="su-angle-down" />
            </React.Fragment>
        ),
        onClick: this.toggleDropdown,
        disabled: this.listStore.selectionIds.length === 0,
        type: 'button',
        className: (this.isDropdownOpen ? 'active' : '') + ' bulk-actions-dropdown-trigger',
    });

    return {
        locale,
        backButton: {
            onClick: () => {
                router.navigate(CALENDAR_ROUTE, {
                    locale: this.locale.get(),
                    date: this.date.get(),
                });
            },
        },
        disableAll: this.listStore.loading,
        items,
    };
});