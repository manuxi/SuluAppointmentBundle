// @flow
import React from 'react';
import { action, observable } from 'mobx';
import { observer } from 'mobx-react';
import { withToolbar } from 'sulu-admin-bundle/containers';
import { Requester } from 'sulu-admin-bundle/services';
import FullCalendar from '@fullcalendar/react';
import dayGridPlugin from '@fullcalendar/daygrid';
import interactionPlugin from '@fullcalendar/interaction';
import calendarOverviewStyles from './calendarOverview.scss';
import type { ViewProps } from 'sulu-admin-bundle/containers';
import type { IObservableValue } from 'mobx/lib/mobx';

const DAY_APPOINTMENTS_ROUTE = 'sulu_appointment.day_appointments';
const ADD_FORM_ROUTE = 'sulu_appointment.appointment.add_form';

@observer
class CalendarOverview extends React.Component<ViewProps> {
    locale: IObservableValue<string> = observable.box('de');
    @observable events: Array<Object> = [];
    @observable loading: boolean = false;
    @observable currentMonth: Date = new Date();

    static remountViewOnLogin = true;

    constructor(props: ViewProps) {
        super(props);
        console.log('[CalendarOverview] Constructor called');
        const { router } = this.props;
        router.bind('locale', this.locale);
    }

    componentDidMount() {
        console.log('[CalendarOverview] componentDidMount called');
        this.loadEvents();
    }

    @action loadEvents = async () => {
        console.log('[CalendarOverview] loadEvents called');
        this.loading = true;
        try {
            const start = new Date(this.currentMonth.getFullYear(), this.currentMonth.getMonth(), 1);
            const end = new Date(this.currentMonth.getFullYear(), this.currentMonth.getMonth() + 1, 0);

            console.log('[CalendarOverview] Fetching from', start, 'to', end);

            const response = await Requester.get(
                '/admin/api/appointments',
                {
                    start: start.toISOString(),
                    end: end.toISOString(),
                    locale: this.locale.get() || 'de',
                }
            );

            console.log('[CalendarOverview] API Response:', response);
            const appointments = response._embedded?.appointments || [];
            console.log('[CalendarOverview] Appointments count:', appointments.length);

            this.events = appointments;
        } catch (error) {
            console.error('[CalendarOverview] Failed to load:', error);
            this.events = [];
        } finally {
            this.loading = false;
        }
    };

    handleDateClick = (info: Object) => {
        const { router } = this.props;
        router.navigate(DAY_APPOINTMENTS_ROUTE, {
            date: info.dateStr,
            locale: this.locale.get(),
        });
    };

    handleEventClick = (info: Object) => {
        const { router } = this.props;
        router.navigate('sulu_appointment.appointment.edit_form', {
            id: info.event.id,
            locale: this.locale.get(),
        });
    };

    @action handleDatesSet = (dateInfo: Object) => {
        const newMonth = dateInfo.start;
        if (newMonth.getMonth() !== this.currentMonth.getMonth() ||
            newMonth.getFullYear() !== this.currentMonth.getFullYear()) {
            this.currentMonth = newMonth;
            this.loadEvents();
        }
    };

    handleAdd = () => {
        const { router } = this.props;
        router.navigate(ADD_FORM_ROUTE, {
            locale: this.locale.get() || 'de',
        });
    };

    render() {
        console.log('[CalendarOverview] render() - events:', this.events.length);

        const calendarEvents = this.events
            .filter(event => event.start)
            .map(event => ({
                id: event.id,
                title: event.title || 'Termin',
                start: event.start,
                end: event.end,
                backgroundColor: event.status === 'arrived' ? '#4caf50' :
                    event.status === 'cancelled' ? '#f44336' :
                        event.status === 'completed' ? '#9e9e9e' : '#3788d8',
            }));

        console.log('[CalendarOverview] calendarEvents:', calendarEvents);

        return (
            <div className={calendarOverviewStyles.calendarContainer}>
                <FullCalendar
                    plugins={[dayGridPlugin, interactionPlugin]}
                    initialView="dayGridMonth"
                    locale={this.locale.get() || 'de'}
                    firstDay={1}
                    headerToolbar={{
                        left: 'prev,next today',
                        center: 'title',
                        right: 'dayGridMonth,dayGridWeek',
                    }}
                    events={calendarEvents}
                    dateClick={this.handleDateClick}
                    eventClick={this.handleEventClick}
                    datesSet={this.handleDatesSet}
                    height="100%"
                    dayMaxEvents={3}
                    moreLinkClick="day"
                />
            </div>
        );
    }
}

export default withToolbar(CalendarOverview, function () {
    const { router } = this.props;
    const { route: { options: { locales } } } = router;

    return {
        locale: locales ? {
            value: this.locale.get(),
            onChange: action((locale) => {
                this.locale.set(locale);
                this.loadEvents();
            }),
            options: locales.map((locale) => ({
                value: locale,
                label: locale,
            })),
        } : undefined,
        items: [
            {
                type: 'button',
                icon: 'su-plus-circle',
                value: 'Hinzufügen',
                onClick: this.handleAdd,
            },
        ],
    };
});
