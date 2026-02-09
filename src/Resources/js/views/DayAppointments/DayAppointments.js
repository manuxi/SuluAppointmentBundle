// @flow
import React from 'react';
import { action, observable } from 'mobx';
import { observer } from 'mobx-react';
import { List, ListStore, withToolbar } from 'sulu-admin-bundle/containers';
import { translate } from 'sulu-admin-bundle/utils';
import dayAppointmentsStyles from './dayAppointments.scss';
import type { ViewProps } from 'sulu-admin-bundle/containers';
import type { IObservableValue } from 'mobx/lib/mobx';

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
    @observable listStore: ListStore;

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

        this.createListStore();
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
                date: this.date.get(), // Pass date as API filter
            }
        );

        router.bind('limit', this.listStore.limit, 10);
    }

    componentWillUnmount() {
        this.listStore.destroy();
    }

    handleItemClick = (id: string | number) => {
        const { router } = this.props;
        router.navigate(
            EDIT_ROUTE,
            {
                id,
                locale: this.locale.get(),
            }
        );
    };

    render() {
        const selectedDate = this.date.get();
        const formattedDate = selectedDate
            ? new Date(selectedDate).toLocaleDateString(this.locale.get() || 'de', {
                weekday: 'long',
                year: 'numeric',
                month: 'long',
                day: 'numeric',
            })
            : '';

        return (
            <div className={dayAppointmentsStyles.container}>
                <h2 className={dayAppointmentsStyles.dateHeader}>
                    {translate('sulu_appointment.appointments_for')}: {formattedDate}
                </h2>
                <List
                    adapters={['table']}
                    onItemClick={this.handleItemClick}
                    searchable={false}
                    store={this.listStore}
                />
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
