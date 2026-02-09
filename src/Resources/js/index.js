// @flow
import { viewRegistry } from 'sulu-admin-bundle/containers';
import CalendarOverview from './views/CalendarOverview';
import DayAppointments from './views/DayAppointments';

console.log('[SuluAppointmentBundle] Loading...');
console.log('[SuluAppointmentBundle] CalendarOverview component:', CalendarOverview);

// Register the Calendar as the main overview
viewRegistry.add('sulu_appointment.calendar_overview', CalendarOverview, { disableDefaultSpacing: true });

// Register the day-based list view
viewRegistry.add('sulu_appointment.day_appointments', DayAppointments);

console.log('[SuluAppointmentBundle] Views registered!');
