// @flow
import React from 'react';
import { action, observable, decorate } from 'mobx';
import { observer } from 'mobx-react';
import { userStore } from 'sulu-admin-bundle/stores';
import { withToolbar } from 'sulu-admin-bundle/containers';
import { Requester } from 'sulu-admin-bundle/services';
import FullCalendar from '@fullcalendar/react';
import dayGridPlugin from '@fullcalendar/daygrid';
import interactionPlugin from '@fullcalendar/interaction';
import calendarOverviewStyles from './calendarOverview.scss';
import type { ViewProps } from 'sulu-admin-bundle/containers';

const DAY_APPOINTMENTS_ROUTE = 'sulu_appointment.day_appointments';
const ADD_FORM_ROUTE = 'sulu_appointment.appointment.add_form';

class CalendarOverview extends React.Component<ViewProps> {
    locale = undefined;
    resources = [];
    events = [];
    loading = false;
    currentMonth = new Date();
    settings = {};

    constructor(props: ViewProps) {
        super(props);
        this.locale = observable.box(userStore.contentLocale);
    }

    componentDidMount() {
        this.loadSettings();
        this.loadResources();
        this.loadEvents();
    }

    loadResources = () => {
        Requester.get('/admin/api/appointment-resources')
            .then(action((response) => {
                this.resources = response._embedded?.appointment_resources || [];
            }))
            .catch((error) => console.error('Failed to load resources', error));
    };

    loadSettings = () => {
        Requester.get('/admin/api/appointment-settings')
            .then(action((settings) => {
                this.settings = settings;
            }))
            .catch((error) => console.error('Failed to load settings', error));
    };

    loadEvents = () => {
        this.loading = true;
        const start = new Date(this.currentMonth.getFullYear(), this.currentMonth.getMonth(), 1);
        const end = new Date(this.currentMonth.getFullYear(), this.currentMonth.getMonth() + 1, 1);

        Requester.get('/admin/api/appointments', {
            start: start.toISOString(),
            end: end.toISOString(),
            locale: this.locale.get(),
            stage: 'live',
        })
            .then(action((response) => {
                this.events = response._embedded?.appointments || [];
                this.loading = false;
            }))
            .catch(action((error) => {
                console.error('Failed to load events', error);
                this.events = [];
                this.loading = false;
            }));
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

    handleDatesSet = (dateInfo: Object) => {
        const newMonth = dateInfo.start;
        const currentParams = this.currentMonth.getMonth() + '-' + this.currentMonth.getFullYear();
        const newParams = newMonth.getMonth() + '-' + newMonth.getFullYear();

        if (currentParams !== newParams) {
            this.currentMonth = newMonth;
            this.loadEvents();
        }
    };

    handleAdd = () => {
        const { router } = this.props;
        router.navigate(ADD_FORM_ROUTE, {
            locale: this.locale.get(),
        });
    };

    getResourceColor = (resourceId) => {
        if (!resourceId || !this.resources) return null;
        const resource = this.resources.find(r => r.id === resourceId);
        return resource ? resource.color : null;
    };

    render() {
        const { settings } = this;

        if (!settings) {
            return null;
        }

        // Default to 'auto' (dots) if not set
        const eventDisplay = settings.eventDisplay || 'auto';

        console.log('[CalendarOverview] Render. Events:', this.events ? this.events.length : 0);

        // Convert observable array to JS for FullCalendar
        const calendarEvents = this.events && this.events.slice ? this.events.slice().map(event => {
            // Priority: Resource Color > Status Color (Configurable) > Default (Blue)
            let color = '#3788d8'; // Fallback Blue

            // 1. Resource Color
            // Handle both object (expanded) and ID (collapsed) resource references
            let resourceId = event.resourceId;
            if (!resourceId && event.resource) {
                resourceId = typeof event.resource === 'object' ? event.resource.id : event.resource;
            }

            if (resourceId) {
                const resColor = this.getResourceColor(resourceId);
                if (resColor) color = resColor;
            } else {
                // 2. Status Color (from Settings)
                switch (event.status) {
                    case 'scheduled':
                        color = settings.statusScheduledColor || '#2196f3';
                        break;
                    case 'confirmed':
                        color = settings.statusConfirmedColor || '#4caf50';
                        break;
                    case 'arrived':
                        color = settings.statusArrivedColor || '#ff9800';
                        break;
                    case 'cancelled':
                        color = settings.statusCancelledColor || '#f44336';
                        break;
                    case 'completed':
                        color = settings.statusCompletedColor || '#9e9e9e';
                        break;
                }
            }

            return {
                id: event.id,
                title: event.title || 'Termin',
                start: event.start,
                end: event.end,
                backgroundColor: color,
                borderColor: color,
                // textColor: '#fff', // Only for block display if needed
                extendedProps: {
                    status: event.status,
                    resourceId: resourceId,
                    description: event.description,
                },
            };
        }) : [];

        return (
            <div className={calendarOverviewStyles.calendarContainer}>
                <FullCalendar
                    plugins={[dayGridPlugin, interactionPlugin]}
                    initialView="dayGridMonth"
                    locale={this.locale.get()}
                    firstDay={settings.calendarStartDay !== undefined ? settings.calendarStartDay : 1}
                    weekNumbers={settings.showWeekNumbers !== undefined ? settings.showWeekNumbers : false}
                    weekends={settings.showWeekends !== undefined ? settings.showWeekends : true}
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
                    dayMaxEvents={settings.eventLimitPerDay || 3}
                    moreLinkClick="day"
                    eventDisplay={eventDisplay}
                    eventTimeFormat={{
                        hour: '2-digit',
                        minute: '2-digit',
                        meridiem: false,
                        hour12: false
                    }}
                    eventDidMount={(info) => {
                        // Tooltip
                        const start = info.event.start.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
                        const end = info.event.end ? ' - ' + info.event.end.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '';
                        info.el.title = `${info.event.title}\n${start}${end}\n${info.event.extendedProps.description || ''}`;

                        // Dot Color Fix for 'auto' display
                        if (eventDisplay === 'auto' && info.el.querySelector('.fc-daygrid-event-dot')) {
                            info.el.querySelector('.fc-daygrid-event-dot').style.borderColor = info.event.backgroundColor;
                        }
                    }}
                />
            </div>
        );
    }
}

decorate(CalendarOverview, {
    locale: observable,
    events: observable,
    resources: observable,
    loading: observable,
    currentMonth: observable,
    settings: observable,
    loadSettings: action,
    loadResources: action,
    loadEvents: action,
    handleDatesSet: action,
});

const ObservedCalendarOverview = observer(CalendarOverview);

export default withToolbar(ObservedCalendarOverview, function () {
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
                label: 'Hinzufügen',
                showText: true,
                onClick: this.handleAdd,
            },
        ],
    };
});
