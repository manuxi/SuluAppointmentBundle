// @flow
import React from 'react';
import { action, observable } from 'mobx';
import { observer } from 'mobx-react';
import { List, ListStore, withToolbar } from 'sulu-admin-bundle/containers';
import Icon from 'sulu-admin-bundle/components/Icon';
import ResourceRequester from 'sulu-admin-bundle/services/ResourceRequester';
import { translate } from 'sulu-admin-bundle/utils';
import dayAppointmentsStyles from './dayAppointments.scss';
import type { ViewProps } from 'sulu-admin-bundle/containers';
import type { IObservableValue } from 'mobx/lib/mobx';
import DropdownOverlay from '../../components/DropdownOverlay';

const CALENDAR_ROUTE = 'sulu_appointment.calendar_overview';
const EDIT_ROUTE = 'sulu_appointment.appointment.edit_form';
const RESOURCE_KEY = 'appointments';
const LIST_KEY = 'appointments';
const USER_SETTINGS_KEY = 'day_appointments';

@observer
class DayAppointments extends React.Component<ViewProps> {
    locale: IObservableValue<string> = observable.box();
    page: IObservableValue<number> = observable.box(1);
    date: IObservableValue<string> = observable.box();
    showCompleted: IObservableValue<boolean> = observable.box(false);
    @observable listStore: ListStore;
    refreshInterval: ?IntervalID = null;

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

        // Load showCompleted from localStorage as initial value
        const savedShowCompleted = localStorage.getItem('sulu_appointment_show_completed');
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
                // Settings not available, skip auto-refresh
            });
    }

    createListStore() {
        const { router } = this.props;

        // Filter appointments by the selected date
        this.listStore = new ListStore(
            RESOURCE_KEY,
            LIST_KEY,
            USER_SETTINGS_KEY,
            {
                page: this.page,
                locale: this.locale,
            },
            {
                date: this.date, // Pass date as observable API filter
                showCompleted: this.showCompleted, // Pass showCompleted as observable API filter
            }
        );

        router.bind('limit', this.listStore.limit, 10);
    }


    componentWillUnmount() {
        if (this.refreshInterval) {
            clearInterval(this.refreshInterval);
            this.refreshInterval = null;
        }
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

    formatDate = (dateStr) => {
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

        // Only access data when listStore is fully initialized (structureStrategy exists)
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

        // Fallback to router date parameter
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

    handleBulkStatus = (status) => {
        const selectedIds = this.listStore.selectionIds;
        if (selectedIds.length === 0) {
            return;
        }

        // Use specific endpoints if available, or a generic one if you implement it
        // For now, mapping 'arrived' and 'completed' to existing endpoints
        let url = '/admin/api/appointments/bulk-' + status;

        // If we had a generic endpoint: '/admin/api/appointments/bulk-status?status=' + status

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
            // Add more statuses here as needed
        ];

        return (
            <div className={dayAppointmentsStyles.container}>
                <h2 className={dayAppointmentsStyles.dateHeader}>
                    {this.getHeaderText()}
                </h2>
                <List
                    adapters={['table']}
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

    // Add button for creating new appointment on this day
    if (addRoute) {
        items.push({
            icon: 'su-plus-circle',
            label: translate('sulu_admin.add'),
            onClick: () => {
                router.navigate(addRoute, {
                    locale: this.locale.get(),
                    date: this.date.get(),
                });
            },
            type: 'button',
        });
    }

    // Toggle "Show Completed"
    items.push({
        icon: this.showCompleted.get() ? 'su-eye' : 'su-hide',
        label: this.showCompleted.get() ? 'Alle Termine' : 'Offene Termine',
        onClick: action(() => {
            const newValue = !this.showCompleted.get();
            this.showCompleted.set(newValue);
            localStorage.setItem('sulu_appointment_show_completed', newValue ? 'true' : 'false');
        }),
        type: 'button',
        active: this.showCompleted.get(),
    });

    // Bulk Actions Dropdown Trigger
    items.push({
        icon: 'su-cog',
        label: (
            <React.Fragment>
                {'Aktionen'}
                &nbsp;
                <Icon name="su-angle-down" />
            </React.Fragment>
        ),
        onClick: this.toggleDropdown,
        disabled: this.listStore.selectionIds.length === 0,
        type: 'button',
        className: (this.isDropdownOpen ? 'active' : '') + ' bulk-actions-dropdown-trigger',
        class: (this.isDropdownOpen ? 'active' : '') + ' bulk-actions-dropdown-trigger', // Keep both for compatibility
    });

    return {
        locale,
        backButton: {
            onClick: () => {
                router.navigate(CALENDAR_ROUTE, {
                    locale: this.locale.get(),
                });
            },
        },
        disableAll: this.listStore.loading,
        items,
    };
});
