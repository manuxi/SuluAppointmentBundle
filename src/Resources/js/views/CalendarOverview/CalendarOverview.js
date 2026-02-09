// @flow
import React from 'react';
import { action, observable, decorate } from 'mobx';
import { observer } from 'mobx-react';
import { userStore } from 'sulu-admin-bundle/stores';
import { withToolbar } from 'sulu-admin-bundle/containers';
import { Requester } from 'sulu-admin-bundle/services';
import FullCalendar from '@fullcalendar/react';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin from '@fullcalendar/interaction';
import calendarOverviewStyles from './calendarOverview.scss';
import type { ViewProps } from 'sulu-admin-bundle/containers';


const hexToRgba = (hex, alpha) => {
    if (!hex || typeof hex !== 'string' || !hex.startsWith('#')) {
        return `rgba(55, 136, 216, ${alpha})`; // Fallback blue
    }
    const r = parseInt(hex.slice(1, 3), 16);
    const g = parseInt(hex.slice(3, 5), 16);
    const b = parseInt(hex.slice(5, 7), 16);
    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
};

const Tooltip = ({ event, anchor }) => {
    if (!event || !anchor) return null;

    // Viewport dimensions
    const vw = window.innerWidth || document.documentElement.clientWidth;
    const vh = window.innerHeight || document.documentElement.clientHeight;

    const ttWidth = 320;
    const ttHeight = 150; // approximate

    // Preferred position: Right of element, top aligned
    let left = anchor.right + 10;
    let top = anchor.top;

    // Check right edge: if overflows, try Left of element
    if (left + ttWidth > vw) {
        left = anchor.left - ttWidth - 10;
    }

    // Check bottom edge: if overflows, shift up
    if (top + ttHeight > vh) {
        top = vh - ttHeight - 10;
    }

    // Hard constraint: never go negative
    if (left < 10) left = 10;
    if (top < 10) top = 10;

    const style = {
        position: 'fixed',
        top: top,
        left: left,
        backgroundColor: 'white',
        border: '1px solid #ddd',
        borderRadius: '4px',
        padding: '10px',
        zIndex: 9999,
        boxShadow: '0 4px 15px rgba(0,0,0,0.15)',
        maxWidth: '300px',
        pointerEvents: 'none',
        fontFamily: 'Arial, sans-serif'
    };

    const startTime = event.start ? event.start.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '';
    const endTime = event.end ? event.end.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' }) : '';

    return (
        <div style={style}>
            <div style={{ fontWeight: 'bold', marginBottom: '5px', color: event.backgroundColor, fontSize: '1.1em' }}>{event.title}</div>
            <div style={{ fontSize: '0.9em', color: '#666', marginBottom: '5px', display: 'flex', alignItems: 'center' }}>
                <span style={{ marginRight: '5px' }}>🕒</span> {startTime} {endTime ? ' - ' + endTime : ''}
            </div>
            {event.extendedProps.description && (
                <div style={{ fontSize: '0.9em', marginTop: '8px', borderTop: '1px solid #eee', paddingTop: '5px', color: '#444' }}>
                    {event.extendedProps.description}
                </div>
            )}
        </div>
    );
};

const DAY_APPOINTMENTS_ROUTE = 'sulu_appointment.day_appointments';
const ADD_FORM_ROUTE = 'sulu_appointment.appointment.add_form';

class CalendarOverview extends React.Component<ViewProps> {
    locale = undefined;
    resources = [];
    events = [];
    loading = false;
    currentMonth = new Date();
    settings = {};
    tooltipData = null;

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

    handleEventMouseEnter = (info) => {
        this.tooltipData = {
            event: info.event,
            position: { x: info.jsEvent.clientX, y: info.jsEvent.clientY }
        };
    };

    handleEventMouseLeave = () => {
        this.tooltipData = null;
    };

    renderEventContent = (eventInfo) => {
        const { settings } = this;
        const eventDisplay = settings.eventDisplay || 'auto';

        // 1. 'auto' mode: Use FullCalendar default
        if (eventDisplay === 'auto') {
            return undefined;
        }

        // 2. Custom Modes ('block' or 'border')
        const color = eventInfo.backgroundColor || eventInfo.event.backgroundColor || '#3788d8';
        const isBorder = eventDisplay === 'border';

        const bg = isBorder ? hexToRgba(color, 0.15) : color;
        const textColor = isBorder ? '#333' : '#fff';

        // Check time setting
        const showTime = settings.showCalendarEventTime !== false; // Default true

        return (
            <div style={{
                backgroundColor: bg,
                // Explicit border for 'border' mode
                border: isBorder ? `1px solid ${color}` : 'none',
                borderLeft: isBorder ? `4px solid ${color}` : 'none',
                padding: '1px 3px',
                width: '100%',
                height: '100%',
                overflow: 'hidden',
                borderRadius: '3px',
                color: textColor,
                boxSizing: 'border-box',
                lineHeight: '1.2',
                fontSize: '0.85em',
                fontFamily: 'Arial, sans-serif',
                display: 'block' // Use block to allow inline flow if needed, or flex row
            }}>
                <div style={{
                    whiteSpace: 'nowrap',
                    overflow: 'hidden',
                    textOverflow: 'ellipsis',
                    fontWeight: isBorder ? 'bold' : '500'
                }}>
                    {/* Combine Time and Title in one line for space efficiency if needed, or stack if space allows.
                         Given "wenig vertikaler Platz", single line is safer OR flex row.
                         Let's try standard stacking but with very tight margins, OR single line.
                         User asked "ohne Umbruch". Best way to avoid wrapping is one line. */}
                    {showTime && eventInfo.timeText && (
                        <span style={{ marginRight: '4px', opacity: 0.9, fontWeight: 'normal', fontSize: '0.95em' }}>
                            {eventInfo.timeText}
                        </span>
                    )}
                    <span>{eventInfo.event.title}</span>
                </div>
            </div>
        );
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
                // display: settings.eventDisplay === 'auto' ? undefined : 'block', // REMOVED: Let FC handle default, we override via views/content
                extendedProps: {
                    status: event.status,
                    resourceId: resourceId,
                    description: event.description,
                },
            };
        }) : [];

        return (
            <div className={calendarOverviewStyles.calendarOverview}>
                <div className={calendarOverviewStyles.calendarContainer}>
                    <FullCalendar
                        plugins={[dayGridPlugin, timeGridPlugin, interactionPlugin]}
                        initialView="dayGridMonth"
                        locale={this.locale.get()}
                        firstDay={settings.calendarStartDay !== undefined ? settings.calendarStartDay : 1}
                        weekNumbers={settings.showWeekNumbers !== undefined ? settings.showWeekNumbers : false}
                        weekends={settings.showWeekends !== undefined ? settings.showWeekends : true}
                        headerToolbar={{
                            left: 'prev,next today',
                            center: 'title',
                            right: 'dayGridMonth,timeGridWeek,timeGridDay',
                        }}
                        views={{
                            dayGridMonth: {
                                // If Auto: Dots (list-item). If Border/Block: Custom Content.
                                eventDisplay: settings.eventDisplay === 'auto' ? 'list-item' : undefined,
                                eventContent: settings.eventDisplay !== 'auto' ? this.renderEventContent : undefined
                            },
                            timeGridWeek: {
                                eventContent: settings.eventDisplay !== 'auto' ? this.renderEventContent : undefined
                            },
                            timeGridDay: {
                                eventContent: settings.eventDisplay !== 'auto' ? this.renderEventContent : undefined
                            }
                        }}
                        slotMinTime={settings.calendarSlotMinTime || '00:00'}
                        slotMaxTime={settings.calendarSlotMaxTime || '24:00'}
                        allDaySlot={true}

                        eventDidMount={(info) => {
                            // Remove default title tooltip
                            info.el.removeAttribute('title');

                            // 1. Custom Styling (Border/Block modes)
                            if (settings.eventDisplay !== 'auto') {
                                // Apply aggressive transparency fix to prevent FullCalendar's default background
                                // Apply to ALL views where we use custom content (Month, Week, Day)
                                info.el.style.cssText += '; background-color: transparent !important; border: none !important; box-shadow: none !important;';
                                info.el.style.overflow = 'hidden';
                            }
                            // 2. Auto Mode (Dots in Month View)
                            else if (info.view.type === 'dayGridMonth') {
                                // Fix invisible dots: Ensure the dot element gets the event's color
                                const dot = info.el.querySelector('.fc-daygrid-event-dot');
                                if (dot) {
                                    dot.style.borderColor = info.event.backgroundColor || info.event.extendedProps.borderColor || '#3788d8';
                                }
                            }
                        }}
                        events={calendarEvents}
                        dateClick={this.handleDateClick}
                        eventClick={this.handleEventClick}
                        datesSet={this.handleDatesSet}
                        height="100%"
                        dayMaxEvents={settings.eventLimitPerDay || 3}
                        moreLinkClick="day"
                        eventMouseEnter={this.handleEventMouseEnter}
                        eventMouseLeave={this.handleEventMouseLeave}
                        displayEventTime={settings.showCalendarEventTime !== false}
                        eventTimeFormat={{
                            hour: '2-digit',
                            minute: '2-digit',
                            meridiem: false,
                            hour12: false
                        }}
                        businessHours={[
                            // Monday
                            settings.mondayMorningStart ? { daysOfWeek: [1], startTime: settings.mondayMorningStart, endTime: settings.mondayMorningEnd } : null,
                            settings.mondayAfternoonStart ? { daysOfWeek: [1], startTime: settings.mondayAfternoonStart, endTime: settings.mondayAfternoonEnd } : null,
                            // Tuesday
                            settings.tuesdayMorningStart ? { daysOfWeek: [2], startTime: settings.tuesdayMorningStart, endTime: settings.tuesdayMorningEnd } : null,
                            settings.tuesdayAfternoonStart ? { daysOfWeek: [2], startTime: settings.tuesdayAfternoonStart, endTime: settings.tuesdayAfternoonEnd } : null,
                            // Wednesday
                            settings.wednesdayMorningStart ? { daysOfWeek: [3], startTime: settings.wednesdayMorningStart, endTime: settings.wednesdayMorningEnd } : null,
                            settings.wednesdayAfternoonStart ? { daysOfWeek: [3], startTime: settings.wednesdayAfternoonStart, endTime: settings.wednesdayAfternoonEnd } : null,
                            // Thursday
                            settings.thursdayMorningStart ? { daysOfWeek: [4], startTime: settings.thursdayMorningStart, endTime: settings.thursdayMorningEnd } : null,
                            settings.thursdayAfternoonStart ? { daysOfWeek: [4], startTime: settings.thursdayAfternoonStart, endTime: settings.thursdayAfternoonEnd } : null,
                            // Friday
                            settings.fridayMorningStart ? { daysOfWeek: [5], startTime: settings.fridayMorningStart, endTime: settings.fridayMorningEnd } : null,
                            settings.fridayAfternoonStart ? { daysOfWeek: [5], startTime: settings.fridayAfternoonStart, endTime: settings.fridayAfternoonEnd } : null,
                            // Saturday
                            settings.saturdayMorningStart ? { daysOfWeek: [6], startTime: settings.saturdayMorningStart, endTime: settings.saturdayMorningEnd } : null,
                            settings.saturdayAfternoonStart ? { daysOfWeek: [6], startTime: settings.saturdayAfternoonStart, endTime: settings.saturdayAfternoonEnd } : null,
                            // Sunday
                            settings.sundayMorningStart ? { daysOfWeek: [0], startTime: settings.sundayMorningStart, endTime: settings.sundayMorningEnd } : null,
                            settings.sundayAfternoonStart ? { daysOfWeek: [0], startTime: settings.sundayAfternoonStart, endTime: settings.sundayAfternoonEnd } : null,
                        ].filter(Boolean)}
                    />
                    {this.tooltipData && <Tooltip event={this.tooltipData.event} anchor={this.tooltipData.anchor} />}
                </div>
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
    tooltipData: observable,
    handleEventMouseEnter: action,
    handleEventMouseLeave: action,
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
