// @flow
import React from 'react';
import { action, observable, decorate } from 'mobx';
import { observer } from 'mobx-react';
import { userStore } from 'sulu-admin-bundle/stores';
import { withToolbar, resourceFormStoreFactory } from 'sulu-admin-bundle/containers';
import FormOverlay from 'sulu-admin-bundle/containers/FormOverlay';
import ResourceStore from 'sulu-admin-bundle/stores/ResourceStore';
import { Requester } from 'sulu-admin-bundle/services';
import { translate } from 'sulu-admin-bundle/utils';
import FullCalendar from '@fullcalendar/react';
import dayGridPlugin from '@fullcalendar/daygrid';
import timeGridPlugin from '@fullcalendar/timegrid';
import interactionPlugin from '@fullcalendar/interaction';
import multiMonthPlugin from '@fullcalendar/multimonth';
import deLocale from '@fullcalendar/core/locales/de';
import { Dialog } from 'sulu-admin-bundle/components';
import calendarOverviewStyles from './calendarOverview.scss';
import type { ViewProps } from 'sulu-admin-bundle/containers';

const STORAGE_KEY_VIEW = 'sulu_appointment_calendar_view';

const DAY_APPOINTMENTS_ROUTE = 'sulu_appointment.day_appointments';
const ADD_FORM_ROUTE = 'sulu_appointment.appointment.add_form';
const QUICK_ADD_FORM_KEY = 'appointment_quick_add';
const RESOURCE_KEY = 'appointments';

const STATUS_KEYS = ['scheduled', 'confirmed', 'arrived', 'cancelled', 'completed'];

const hexToRgba = (hex, alpha) => {
    if (!hex || typeof hex !== 'string' || !hex.startsWith('#')) {
        return `rgba(55, 136, 216, ${alpha})`;
    }
    const r = parseInt(hex.slice(1, 3), 16);
    const g = parseInt(hex.slice(3, 5), 16);
    const b = parseInt(hex.slice(5, 7), 16);
    return `rgba(${r}, ${g}, ${b}, ${alpha})`;
};

const isLightColor = (hex) => {
    if (!hex || !hex.startsWith('#')) return false;
    const r = parseInt(hex.slice(1, 3), 16);
    const g = parseInt(hex.slice(3, 5), 16);
    const b = parseInt(hex.slice(5, 7), 16);
    return (r * 299 + g * 587 + b * 114) / 1000 > 160;
};

const getStatusColorFromSettings = (status, settings) => {
    switch (status) {
        case 'scheduled': return settings.statusScheduledColor || '#2196f3';
        case 'confirmed': return settings.statusConfirmedColor || '#4caf50';
        case 'arrived': return settings.statusArrivedColor || '#ff9800';
        case 'cancelled': return settings.statusCancelledColor || '#f44336';
        case 'completed': return settings.statusCompletedColor || '#9e9e9e';
        default: return '#3788d8';
    }
};

const AppointmentTooltip = ({ event, anchor, resources, settings, containerRef }) => {
    if (!event || !anchor) return null;

    let offsetX = 0;
    let offsetY = 0;
    if (containerRef && containerRef.current) {
        const containerRect = containerRef.current.getBoundingClientRect();
        offsetX = containerRect.left;
        offsetY = containerRect.top;
    }

    const containerWidth = containerRef && containerRef.current ? containerRef.current.offsetWidth : window.innerWidth;
    const containerHeight = containerRef && containerRef.current ? containerRef.current.offsetHeight : window.innerHeight;
    /*const ttWidth = 320;
    const ttHeight = 200;*/
    const ttWidth = 360;
    const ttHeight = 220;

    let left = (anchor.x - offsetX) + 16;
    let top = (anchor.y - offsetY) + 16;

    if (left + ttWidth > containerWidth - 10) {
        left = (anchor.x - offsetX) - ttWidth - 16;
    }
    if (top + ttHeight > containerHeight - 10) {
        top = (anchor.y - offsetY) - ttHeight - 16;
    }
    if (left < 10) left = 10;
    if (top < 10) top = 10;

    const status = event.extendedProps.status || 'scheduled';
    const statusColor = getStatusColorFromSettings(status, settings);

    const startTime = event.start
        ? event.start.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
        : '';
    const endTime = event.end
        ? event.end.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })
        : '';
    const startDate = event.start
        ? event.start.toLocaleDateString('de-DE', { weekday: 'short', day: '2-digit', month: '2-digit', year: 'numeric' })
        : '';

    let resourceName = null;
    let resourceType = null;
    let resourceColor = null;
    let resourceIcon = null;
    const resourceId = event.extendedProps.resourceId;
    if (resourceId && resources) {
        const res = resources.find(r => r.id === resourceId);
        if (res) {
            resourceName = res.title;
            resourceType = res.type;
            resourceColor = res.color;
            resourceIcon = res.icon;
        }
    }

    return (
        <div className={calendarOverviewStyles.tooltip} style={{ top, left }}>
            <div className={calendarOverviewStyles.tooltipHeader} style={{ borderLeftColor: statusColor }}>
                <div className={calendarOverviewStyles.tooltipTitle}>{event.title}</div>
                <div className={calendarOverviewStyles.tooltipStatus}>
                    <span className={calendarOverviewStyles.statusDot} style={{ backgroundColor: statusColor }} />
                    {translate('sulu_appointment.status.' + status)}
                </div>
            </div>
            <div className={calendarOverviewStyles.tooltipBody}>
                <div className={calendarOverviewStyles.tooltipRow}>
                    <span className={calendarOverviewStyles.tooltipIcon}>📅</span>
                    <span>{startDate}</span>
                </div>
                {startTime && (
                    <div className={calendarOverviewStyles.tooltipRow}>
                        <span className={calendarOverviewStyles.tooltipIcon}>🕒</span>
                        <span>{startTime}{endTime ? ` – ${endTime}` : ''}</span>
                    </div>
                )}
                {resourceName && (
                    <div className={calendarOverviewStyles.tooltipRow}>
                        <span className={calendarOverviewStyles.tooltipIcon}>
                            {resourceIcon || '🔧'}
                        </span>
                        <span>
                            {resourceName}
                            {resourceColor && (
                                <span
                                    className={calendarOverviewStyles.resourceDot}
                                    style={{ backgroundColor: resourceColor }}
                                />
                            )}
                        </span>
                    </div>
                )}
                {event.extendedProps.subCount > 0 && (
                    <div className={calendarOverviewStyles.tooltipRow}>
                        <span className={calendarOverviewStyles.tooltipIcon}>📋</span>
                        <span>
                            {event.extendedProps.subCompletedCount}/{event.extendedProps.subCount}
                            {' '}({event.extendedProps.subProgress}%)
                        </span>
                    </div>
                )}
                {event.extendedProps.description && (
                    <div className={calendarOverviewStyles.tooltipDescription}>
                        {event.extendedProps.description.length > 150
                            ? event.extendedProps.description.substring(0, 150) + '...'
                            : event.extendedProps.description
                        }
                    </div>
                )}
            </div>
        </div>
    );
};

class CalendarOverview extends React.Component<ViewProps> {
    locale = undefined;
    resources = [];
    events = [];
    loading = false;
    currentMonth = new Date();
    settings = {};
    showCompleted = observable.box(false);
    tooltipData = null;
    calendarRef = null;
    containerRef = null;
    isDialogOpen = false;
    dialogData = {
        title: '',
        message: '',
        onConfirm: null
    };
    quickAddFormStore = null;
    quickAddResourceStore = null;
    quickAddOpen = false;

    constructor(props: ViewProps) {
        super(props);
        this.locale = observable.box(userStore.contentLocale);
        this.calendarRef = React.createRef();
        this.containerRef = React.createRef();

        const storedShowCompleted = localStorage.getItem('sulu_appointment_calendar_show_completed');
        this.showCompleted.set(storedShowCompleted === 'true');
    }

    componentDidMount() {
        this.loadSettings();
        this.loadResources();

        const routeDate = this.getStoredDate();
        if (this.calendarRef && this.calendarRef.current) {
            const api = this.calendarRef.current.getApi();
            if (api) {
                api.gotoDate(routeDate);
            }
        }
        this.currentMonth = routeDate;

        this.loadEvents();
    }

    getStoredView = () => {
        try {
            return localStorage.getItem(STORAGE_KEY_VIEW) || 'dayGridMonth';
        } catch (e) {
            return 'dayGridMonth';
        }
    };

    getStoredDate = () => {
        const { router } = this.props;
        const routeDate = router.attributes && router.attributes.date;
        if (routeDate) {
            const parsed = new Date(routeDate);
            if (!isNaN(parsed.getTime())) {
                return parsed;
            }
        }
        return new Date();
    };

    saveViewPreference = (viewType) => {
        try {
            localStorage.setItem(STORAGE_KEY_VIEW, viewType);
        } catch (e) { /* ignore */ }
    };

    saveDatePreference = (date) => {
        // Obsolete: Date preference is no longer stored
    };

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
        const start = new Date(this.currentMonth.getFullYear(), this.currentMonth.getMonth() - 1, 1);
        const end = new Date(this.currentMonth.getFullYear(), this.currentMonth.getMonth() + 4, 1);

        const showCompletedVal = this.showCompleted.get();
        const showCompletedStr = (showCompletedVal === true || showCompletedVal === 'true') ? 'true' : 'false';

        const query = new URLSearchParams({
            start: start.toISOString(),
            end: end.toISOString(),
            locale: this.locale.get() || 'de',
            showCompleted: showCompletedStr,
        });

        Requester.get(`/admin/api/appointments?${query.toString()}`)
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
        this.checkWorkingDay(info.dateStr, () => {
            const { router } = this.props;
            router.navigate(DAY_APPOINTMENTS_ROUTE, {
                date: info.dateStr,
                locale: this.locale.get(),
            });
        });
    };

    handleEventClick = (info: Object) => {
        const navigateAction = () => {
            const { router } = this.props;
            const eventDate = info.event.startStr.split('T')[0];
            router.navigate('sulu_appointment.appointment.edit_form', {
                id: info.event.id,
                locale: this.locale.get(),
                date: eventDate,
            });
        };

        if (info.event.extendedProps.isHoliday) {
            this.checkWorkingDay(info.event.startStr.split('T')[0], navigateAction);
        } else {
            navigateAction();
        }
    };

    handleDatesSet = (dateInfo: Object) => {
        const newMonth = dateInfo.start;
        const currentParams = this.currentMonth.getMonth() + '-' + this.currentMonth.getFullYear();
        const newParams = newMonth.getMonth() + '-' + newMonth.getFullYear();

        this.saveViewPreference(dateInfo.view.type);
        this.saveDatePreference(dateInfo.start);

        if (currentParams !== newParams) {
            this.currentMonth = newMonth;
            this.loadEvents();
        }
    };

    handleAdd = () => {
        this.destroyQuickAddFormStore();

        const locale = this.locale.get() || 'de';
        this.quickAddResourceStore = new ResourceStore(RESOURCE_KEY, undefined, { locale: this.locale });

        this.quickAddFormStore = resourceFormStoreFactory.createFromResourceStore(
            this.quickAddResourceStore,
            QUICK_ADD_FORM_KEY,
        );

        const api = this.calendarRef.current ? this.calendarRef.current.getApi() : null;
        const cm = api ? api.getDate() : new Date();
        const dateStr = cm.getFullYear() + '-' + String(cm.getMonth() + 1).padStart(2, '0') + '-' + String(cm.getDate()).padStart(2, '0');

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

        this.quickAddOpen = true;
    };

    handleQuickAddConfirm = () => {
        this.destroyQuickAddFormStore();
        this.quickAddOpen = false;
        this.loadEvents();
    };

    handleQuickAddClose = () => {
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

    getResourceColor = (resourceId) => {
        if (!resourceId || !this.resources) return null;
        const resource = this.resources.find(r => r.id === resourceId);
        return resource ? resource.color : null;
    };

    getStatusColor = (status) => {
        return getStatusColorFromSettings(status, this.settings);
    };

    handleEventMouseEnter = (info) => {
        if (info.event.extendedProps.isHoliday) return;
        const { jsEvent } = info;
        this.tooltipData = {
            event: info.event,
            anchor: { x: jsEvent.clientX, y: jsEvent.clientY },
        };
    };

    handleEventMouseLeave = () => {
        this.tooltipData = null;
    };

    handleOpenDrawer = (eventData) => {
        if (window.suluAdminExtras && window.suluAdminExtras.drawerStore) {
            window.suluAdminExtras.drawerStore.openDrawer('appointment_sub_appointments', {
                appointmentId: eventData.id,
                appointmentTitle: eventData.title,
                appointmentStatus: eventData.extendedProps?.status || null,
                appointmentStart: eventData.startStr,
                appointmentEnd: eventData.endStr,
                statusColor: this.getStatusColor(eventData.extendedProps?.status),
            });
        }
    };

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

    checkWorkingDay = action((dateStr, onConfirmAction) => {
        const warning = this.isNonWorkingDay(dateStr);
        if (warning) {
            const rule = this.settings.holidayBookingRule || 'warning';

            if (rule === 'allow') {
                onConfirmAction();
            } else if (rule === 'deny') {
                // Do nothing, blocking interaction implicitly.
                return;
            } else {
                // Default 'warning' behavior
                this.dialogData = {
                    title: translate('sulu_appointment.warning_dialog_title'),
                    message: warning.message + '\n\n' + translate('sulu_appointment.warning_confirm_booking'),
                    onConfirm: onConfirmAction
                };
                this.isDialogOpen = true;
            }
        } else {
            onConfirmAction();
        }
    });

    handleDialogConfirm = action(() => {
        const data = this.dialogData;
        if (data.onConfirm) {
            data.onConfirm();
        }
        this.isDialogOpen = false;
    });

    handleDialogCancel = action(() => {
        this.isDialogOpen = false;
    });

    isNonWorkingDay = (dateStr) => {
        const { settings } = this;
        if (!settings) return null;

        const publicHolidays = settings.publicHolidays;
        if (publicHolidays && publicHolidays.holidays && publicHolidays.holidays.length > 0) {
            const hit = publicHolidays.holidays.find(h => h.enabled && h.date === dateStr);
            if (hit) return { type: 'public_holiday', message: translate('sulu_appointment.warning_public_holiday') + (hit.localName || hit.name ? ` (${hit.localName || hit.name})` : '') };
        }

        const holidayDates = settings.holidayDates;
        if (holidayDates && holidayDates.length > 0) {
            for (const period of holidayDates) {
                const start = period.start;
                const end = period.end;
                if (!start || !end) continue;

                if (period.recurring) {
                    const startMd = start.substring(5);
                    const endMd = end.substring(5);
                    const dateMd = dateStr.substring(5);

                    if (startMd <= endMd) {
                        if (dateMd >= startMd && dateMd <= endMd) return { type: 'company_holiday', message: translate('sulu_appointment.warning_company_holiday') + (period.title || period.name ? ` (${period.title || period.name})` : '') };
                    } else {
                        if (dateMd >= startMd || dateMd <= endMd) return { type: 'company_holiday', message: translate('sulu_appointment.warning_company_holiday') + (period.title || period.name ? ` (${period.title || period.name})` : '') };
                    }
                } else if (dateStr >= start && dateStr <= end) {
                    return { type: 'company_holiday', message: translate('sulu_appointment.warning_company_holiday') + (period.title || period.name ? ` (${period.title || period.name})` : '') };
                }
            }
        }

        // Check for weekends based on business hours
        const dateObj = new Date(dateStr);
        const dayOfWeekStr = ["sunday", "monday", "tuesday", "wednesday", "thursday", "friday", "saturday"][dateObj.getDay()];
        let isWeekend = false;

        if (settings.businessHours && settings.businessHours[dayOfWeekStr]) {
            if (!settings.businessHours[dayOfWeekStr].enabled) {
                isWeekend = true;
            }
        } else if (dateObj.getDay() === 0 || dateObj.getDay() === 6) {
            // Default to Sat/Sun if no business hours are defined
            isWeekend = true;
        }

        if (isWeekend) {
            return { type: 'weekend', message: translate('sulu_appointment.warning_weekend') };
        }

        return null;
    };

    renderEventContent = (eventInfo) => {
        const { settings } = this;
        const eventDisplay = settings.eventDisplay || 'auto';
        const isMonthView = eventInfo.view.type === 'dayGridMonth';
        const showTime = settings.showCalendarEventTime !== false;

        if (eventDisplay === 'auto') {
            if (isMonthView) {
                return undefined;
            }
            return undefined;
        }

        const color = eventInfo.event.backgroundColor || '#3788d8';
        const isBorder = eventDisplay === 'border';
        const bg = isBorder ? hexToRgba(color, 0.15) : color;
        const textColor = isBorder ? '#333' : (isLightColor(color) ? '#333' : '#fff');

        return (
            <div className={calendarOverviewStyles.customEvent} style={{
                backgroundColor: bg,
                border: isBorder ? `1px solid ${color}` : 'none',
                borderLeft: isBorder ? `4px solid ${color}` : 'none',
                color: textColor,
            }}>
                {showTime && eventInfo.timeText && (
                    <span className={calendarOverviewStyles.eventTime}>
                        {eventInfo.timeText}
                    </span>
                )}
                {showTime && eventInfo.timeText && isMonthView && <br />}
                <span className={calendarOverviewStyles.eventTitle}>
                    {eventInfo.event.title}
                </span>
            </div>
        );
    };

    render() {
        const { settings } = this;

        if (!settings || Object.keys(settings).length === 0) {
            return null;
        }

        const eventDisplay = settings.eventDisplay || 'auto';
        const initialView = this.getStoredView();
        const initialDate = this.getStoredDate();
        const calendarColorMode = settings.calendarColorMode || 'status';

        const calendarEvents = this.events && this.events.slice
            ? this.events.slice().map(event => {
                let resourceId = event.resourceId;
                if (!resourceId && event.resource) {
                    resourceId = typeof event.resource === 'object' ? event.resource.id : event.resource;
                }

                const statusColor = this.getStatusColor(event.status);
                const resourceColor = resourceId
                    ? (this.getResourceColor(resourceId) || statusColor)
                    : statusColor;

                const displayColor = calendarColorMode === 'resource' && resourceId
                    ? resourceColor
                    : statusColor;

                return {
                    id: event.id,
                    title: event.title || translate('sulu_appointment.appointment'),
                    start: event.start,
                    end: event.end,
                    backgroundColor: displayColor,
                    borderColor: displayColor,
                    extendedProps: {
                        status: event.status,
                        resourceId: resourceId,
                        description: event.description,
                    },
                };
            })
            : [];

        // Determine highlight behavior and color defaults
        const highlightHolidays = settings.highlightHolidays !== false; // Default to true if not set
        const holidayColor = settings.holidayColor || '#fce4ec';

        if (highlightHolidays && settings.publicHolidays) {
            const publicHolidays = settings.publicHolidays.holidays;
            if (publicHolidays && publicHolidays.length > 0) {
                publicHolidays.forEach(holiday => {
                    if (holiday.enabled && holiday.date) {
                        calendarEvents.push({
                            id: 'ph_' + holiday.date,
                            title: holiday.localName || holiday.name || translate('sulu_appointment.settings.public_holidays'),
                            start: holiday.date,
                            allDay: true,
                            display: 'block',
                            backgroundColor: holidayColor,
                            textColor: '#880e4f',
                            borderColor: holidayColor,
                            extendedProps: {
                                isHoliday: true,
                                description: translate('sulu_appointment.settings.public_holidays')
                            }
                        });
                    }
                });
            }
        }

        if (highlightHolidays && settings.holidayDates) {
            settings.holidayDates.forEach((period, idx) => {
                if (period.start && period.end) {
                    const endDate = new Date(period.end);
                    endDate.setDate(endDate.getDate() + 1);
                    const endStr = endDate.toISOString().split('T')[0];

                    if (period.recurring) {
                        const currentYear = this.currentMonth.getFullYear();
                        const years = [currentYear - 1, currentYear, currentYear + 1];

                        years.forEach(year => {
                            const startMd = period.start.substring(5);
                            const endMd = period.end.substring(5);
                            let startStr = `${year}-${startMd}`;
                            let curEndStr = `${year}-${endMd}`;

                            if (startMd > endMd) {
                                curEndStr = `${year + 1}-${endMd}`;
                            }

                            const endD = new Date(curEndStr);
                            endD.setDate(endD.getDate() + 1);

                            calendarEvents.push({
                                id: `ch_${idx}_${year}`,
                                title: period.title || period.name || translate('sulu_appointment.settings.company_holidays'),
                                start: startStr,
                                end: endD.toISOString().split('T')[0],
                                allDay: true,
                                display: 'block',
                                backgroundColor: holidayColor,
                                textColor: '#880e4f',
                                borderColor: holidayColor,
                                extendedProps: {
                                    isHoliday: true,
                                    description: translate('sulu_appointment.settings.company_holidays')
                                }
                            });
                        });
                    } else {
                        calendarEvents.push({
                            id: 'ch_' + idx,
                            title: period.title || period.name || translate('sulu_appointment.settings.company_holidays'),
                            start: period.start,
                            end: endStr,
                            allDay: true,
                            display: 'block',
                            backgroundColor: holidayColor,
                            textColor: '#880e4f',
                            borderColor: holidayColor,
                            extendedProps: {
                                isHoliday: true,
                                description: translate('sulu_appointment.settings.company_holidays')
                            }
                        });
                    }
                }
            });
        }

        const allowedViews = settings.allowedViews || ['dayGridMonth', 'timeGridWeek', 'timeGridDay', 'multiMonthThreeMonth'];

        let rightToolbar = 'multiMonthThreeMonth,dayGridMonth,timeGridWeek,timeGridDay';

        if (settings.allowedViews && settings.allowedViews.length > 0) {
            const preferredOrder = ['multiMonthThreeMonth', 'dayGridMonth', 'timeGridWeek', 'timeGridDay'];
            const filteredViews = preferredOrder.filter(view => allowedViews.includes(view));
            rightToolbar = filteredViews.join(',');
        }

        if (settings.allowViewChange === false) {
            rightToolbar = '';
        }

        const multiMonthDuration = settings.multiMonthDuration ? parseInt(settings.multiMonthDuration) : 3;

        let GlobalDrawer = null;
        if (window.suluAdminExtras && window.suluAdminExtras.Drawer) {
            GlobalDrawer = window.suluAdminExtras.Drawer;
        }

        return (
            <div className={calendarOverviewStyles.calendarOverview}>
                <div className={calendarOverviewStyles.calendarContainer} ref={this.containerRef}>
                    <FullCalendar
                        ref={this.calendarRef}
                        plugins={[dayGridPlugin, timeGridPlugin, interactionPlugin, multiMonthPlugin]}
                        locales={[deLocale]}
                        initialView={initialView}
                        initialDate={initialDate}
                        locale={this.locale.get()}
                        firstDay={settings.calendarStartDay !== undefined ? settings.calendarStartDay : 1}
                        weekNumbers={settings.showWeekNumbers !== undefined ? settings.showWeekNumbers : false}
                        weekends={settings.showWeekends !== undefined ? settings.showWeekends : true}
                        headerToolbar={{
                            left: 'prev,next today',
                            center: 'title',
                            right: rightToolbar,
                        }}
                        views={{
                            dayGridMonth: {
                                eventDisplay: eventDisplay === 'auto' ? 'list-item' : undefined,
                                eventContent: eventDisplay !== 'auto' ? this.renderEventContent : undefined,
                                expandRows: true,
                            },
                            multiMonthThreeMonth: {
                                type: 'multiMonthYear',
                                duration: { months: multiMonthDuration },
                                buttonText: multiMonthDuration + ' ' + translate('sulu_appointment.views.months'),
                                multiMonthMaxColumns: 3,
                                eventDisplay: eventDisplay === 'auto' ? 'list-item' : undefined,
                                eventContent: eventDisplay !== 'auto' ? this.renderEventContent : undefined,
                                dayMaxEvents: settings.eventLimitPerDay || 3,
                            },
                            timeGridWeek: {
                                eventContent: eventDisplay !== 'auto' ? this.renderEventContent : undefined,
                            },
                            timeGridDay: {
                                eventContent: eventDisplay !== 'auto' ? this.renderEventContent : undefined,
                            },
                        }}
                        slotMinTime={settings.calendarSlotMinTime || '00:00'}
                        slotMaxTime={settings.calendarSlotMaxTime || '24:00'}
                        allDaySlot={false}
                        eventDidMount={(info) => {
                            info.el.addEventListener('contextmenu', (e) => {
                                e.preventDefault();
                                this.handleOpenDrawer(info.event);
                            });
                            info.el.removeAttribute('title');

                            if (eventDisplay !== 'auto') {
                                info.el.style.cssText += '; background-color: transparent !important; border: none !important; box-shadow: none !important;';
                                info.el.style.overflow = 'hidden';
                            } else if (info.view.type === 'dayGridMonth' || info.view.type === 'multiMonthThreeMonth') {
                                const dot = info.el.querySelector('.fc-daygrid-event-dot');
                                if (dot) {
                                    const color = info.event.backgroundColor || '#3788d8';
                                    dot.style.borderColor = color;
                                }
                            }
                        }}
                        events={calendarEvents}
                        dateClick={this.handleDateClick}
                        eventClick={this.handleEventClick}
                        datesSet={this.handleDatesSet}
                        height="auto"
                        dayMaxEvents={settings.eventLimitPerDay || true}
                        moreLinkClick="day"
                        eventMouseEnter={this.handleEventMouseEnter}
                        eventMouseLeave={this.handleEventMouseLeave}
                        displayEventTime={settings.showCalendarEventTime !== false}
                        eventTimeFormat={{
                            hour: '2-digit',
                            minute: '2-digit',
                            meridiem: false,
                            hour12: false,
                        }}
                        businessHours={(() => {
                            const bh = settings.businessHours;
                            if (!bh) return [];

                            const dayMap = {
                                monday: 1, tuesday: 2, wednesday: 3, thursday: 4,
                                friday: 5, saturday: 6, sunday: 0
                            };

                            const result = [];
                            Object.entries(dayMap).forEach(([dayKey, dayOfWeek]) => {
                                const dayConfig = bh[dayKey];
                                if (dayConfig && dayConfig.enabled && dayConfig.slots) {
                                    dayConfig.slots.forEach(slot => {
                                        if (slot.start && slot.end) {
                                            result.push({
                                                daysOfWeek: [dayOfWeek],
                                                startTime: slot.start,
                                                endTime: slot.end,
                                            });
                                        }
                                    });
                                }
                            });

                            return result;
                        })()}
                    />
                    {this.tooltipData && (
                        <AppointmentTooltip
                            event={this.tooltipData.event}
                            anchor={this.tooltipData.anchor}
                            resources={this.resources}
                            settings={this.settings}
                            containerRef={this.containerRef}
                        />
                    )}
                </div>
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
                <Dialog
                    cancelText={translate('sulu_admin.cancel')}
                    confirmText={translate('sulu_admin.ok')}
                    onCancel={this.handleDialogCancel}
                    onConfirm={this.handleDialogConfirm}
                    open={this.isDialogOpen}
                    title={this.dialogData.title}
                >
                    <p style={{ whiteSpace: 'pre-line' }}>{this.dialogData.message}</p>
                </Dialog>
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
    handleAdd: action,
    handleOpenDrawer: action,
    handleOpenWizard: action,
    isDialogOpen: observable,
    dialogData: observable,
    quickAddFormStore: observable,
    quickAddResourceStore: observable,
    quickAddOpen: observable,
    handleQuickAddConfirm: action,
    handleQuickAddClose: action,
});

const ObservedCalendarOverview = observer(CalendarOverview);

export default withToolbar(ObservedCalendarOverview, function () {
    const { router } = this.props;
    const { route: { options: { locales } } } = router;

    return {
        locale: locales
            ? {
                value: this.locale.get(),
                onChange: action((locale) => {
                    this.locale.set(locale);
                    this.loadEvents();
                }),
                options: locales.map((locale) => ({
                    value: locale,
                    label: locale,
                })),
            }
            : undefined,
        items: [
            {
                type: 'button',
                icon: 'su-plus-circle',
                label: translate('sulu_admin.add'),
                showText: true,
                onClick: this.handleAdd,
            },
            {
                type: 'button',
                icon: 'su-search',
                label: 'Termin finden',
                showText: true,
                onClick: this.handleOpenWizard,
            },
            {
                type: 'button',
                icon: this.showCompleted.get() ? 'su-eye' : 'su-hide',
                label: this.showCompleted.get() ? translate('sulu_appointment.all_appointments') : translate('sulu_appointment.open_appointments'),
                showText: true,
                onClick: action(() => {
                    const newValue = !this.showCompleted.get();
                    this.showCompleted.set(newValue);
                    localStorage.setItem('sulu_appointment_calendar_show_completed', newValue ? 'true' : 'false');
                    this.loadEvents();
                }),
            },
            {
                type: 'button',
                icon: 'su-calendar',
                label: translate('sulu_appointment.today_list'),
                showText: true,
                onClick: () => {
                    const today = new Date().toISOString().split('T')[0];
                    const locale = this.locale.get() || router.attributes.locale || 'de';
                    router.navigate(DAY_APPOINTMENTS_ROUTE, {
                        date: today,
                        locale: locale,
                    });
                },
            },
        ],
    };
});