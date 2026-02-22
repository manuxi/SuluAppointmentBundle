// @flow
import { viewRegistry } from 'sulu-admin-bundle/containers';
import CalendarOverview from './views/CalendarOverview';
import DayAppointments from './views/DayAppointments';
import AddAppointment from './views/AddAppointment';
import SubAppointmentDrawer from './components/SubAppointmentDrawer';
import { default as AvailabilityWizard } from './components/AvailabilityWizard';

// Safe drawer registration
if (window.suluAdminExtras && window.suluAdminExtras.drawerRegistry) {
    window.suluAdminExtras.drawerRegistry.add('appointment_sub_appointments', SubAppointmentDrawer);
    window.suluAdminExtras.drawerRegistry.add('appointment_availability_wizard', AvailabilityWizard);
} else {
    // If webpack alias is used
    try {
        const { drawerRegistry } = require('sulu-admin-extras-bundle');
        if (drawerRegistry) {
            drawerRegistry.add('appointment_sub_appointments', SubAppointmentDrawer);
            drawerRegistry.add('appointment_availability_wizard', AvailabilityWizard);
        }
    } catch (e) {
        console.warn('Could not register drawer component, sulu-admin-extras-bundle not found.');
    }
}

viewRegistry.add('sulu_appointment.calendar_overview', CalendarOverview, { disableDefaultSpacing: true });
viewRegistry.add('sulu_appointment.day_appointments', DayAppointments);
viewRegistry.add('sulu_appointment.add_appointment', AddAppointment);