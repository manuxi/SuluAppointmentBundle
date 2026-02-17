// @flow
import { viewRegistry } from 'sulu-admin-bundle/containers';
import CalendarOverview from './views/CalendarOverview';
import DayAppointments from './views/DayAppointments';
import AddAppointment from './views/AddAppointment';

viewRegistry.add('sulu_appointment.calendar_overview', CalendarOverview, { disableDefaultSpacing: true });
viewRegistry.add('sulu_appointment.day_appointments', DayAppointments);
viewRegistry.add('sulu_appointment.add_appointment', AddAppointment);