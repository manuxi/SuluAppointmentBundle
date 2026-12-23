// @flow
import Requester from 'sulu-admin-bundle/services/Requester';
import snackbarStore from 'sulu-admin-bundle/stores/snackbarStore';
import SubAppointmentDrawer from '../../../../src/Resources/js/components/SubAppointmentDrawer';

jest.mock('sulu-admin-bundle/services/Requester', () => ({
    get: jest.fn(),
    patch: jest.fn(),
}));
jest.mock('sulu-admin-bundle/stores/snackbarStore', () => ({
    add: jest.fn(),
}));
jest.mock('sulu-admin-bundle/utils', () => ({
    translate: jest.fn((key) => key),
}));
// Not needed for the status change; keeps the test free of the whole admin.
jest.mock('sulu-admin-bundle/stores/ResourceStore', () => jest.fn());
jest.mock('sulu-admin-bundle/containers/Form', () => ({resourceFormStoreFactory: {}}));
jest.mock('sulu-admin-bundle/containers/FormOverlay', () => () => null);
jest.mock('sulu-admin-bundle/components/Loader', () => () => null);

const cancelledSub = {
    id: 3,
    appointmentId: 'uuid-1',
    resource: 1,
    resourceName: 'Room 1',
    resourceType: null,
    resourceColor: null,
    resourceIcon: null,
    start: '2026-12-23T10:00:00+01:00',
    end: '2026-12-23T10:30:00+01:00',
    startTime: '10:00',
    endTime: '10:30',
    status: 'cancelled',
    typeColor: null,
    typeName: 'Cancelled',
    sortOrder: 0,
    notes: null,
};

function createDrawer(onStatusChange = jest.fn()) {
    const drawer = new SubAppointmentDrawer({
        appointmentId: 'uuid-1',
        appointmentTitle: 'Appointment',
        appointmentStatus: 'scheduled',
        appointmentStart: null,
        appointmentEnd: null,
        statusColor: null,
        open: true,
        onClose: jest.fn(),
        onStatusChange,
    });
    drawer.subAppointments = [{...cancelledSub}];

    return drawer;
}

function rejectWith(status, body) {
    return Promise.reject({
        ok: false,
        status,
        json: () => (body instanceof Error ? Promise.reject(body) : Promise.resolve(body)),
    });
}

test('A rejected status change shows the translated detail and changes nothing', async() => {
    const onStatusChange = jest.fn();
    const drawer = createDrawer(onStatusChange);
    Requester.patch.mockReturnValue(rejectWith(409, {
        code: 409,
        message: 'The cancelled sub-appointment #3 cannot be reactivated.',
        detail: 'Der abgesagte Unter-Termin #3 kann nicht wieder aktiviert werden.',
    }));

    await drawer.handleStatusChange(3, 'scheduled');

    expect(Requester.patch).toHaveBeenCalledWith('/admin/api/sub-appointments/3/status', {status: 'scheduled'});
    expect(snackbarStore.add).toHaveBeenCalledWith(
        {type: 'error', text: 'Der abgesagte Unter-Termin #3 kann nicht wieder aktiviert werden.'},
        5000
    );
    expect(drawer.subAppointments[0].status).toBe('cancelled');
    expect(onStatusChange).not.toHaveBeenCalled();
});

test('A reload while the request runs is not overwritten by the rejection', async() => {
    const drawer = createDrawer();
    let rejectRequest: (reason: mixed) => void = () => {};
    Requester.patch.mockReturnValue(new Promise((resolve, reject) => {
        rejectRequest = reject;
    }));

    const pending = drawer.handleStatusChange(3, 'scheduled');
    // Reloaded meanwhile (e.g. another user changed the notes).
    drawer.subAppointments = [{...cancelledSub, notes: 'reloaded'}];
    rejectRequest({ok: false, status: 409, json: () => Promise.resolve({detail: 'Collision.'})});
    await pending;

    expect(drawer.subAppointments[0].notes).toBe('reloaded');
    expect(snackbarStore.add).toHaveBeenCalledWith({type: 'error', text: 'Collision.'}, 5000);
});

test('Without a detail the message of the response is shown', async() => {
    const drawer = createDrawer();
    Requester.patch.mockReturnValue(rejectWith(409, {code: 409, message: 'Collision.'}));

    await drawer.handleStatusChange(3, 'scheduled');

    expect(snackbarStore.add).toHaveBeenCalledWith({type: 'error', text: 'Collision.'}, 5000);
});

test('A response without JSON body shows the general message', async() => {
    const drawer = createDrawer();
    Requester.patch.mockReturnValue(rejectWith(500, new SyntaxError('Unexpected token')));

    await drawer.handleStatusChange(3, 'scheduled');

    expect(snackbarStore.add).toHaveBeenCalledWith(
        {type: 'error', text: 'sulu_appointment.errors.status_change_failed'},
        5000
    );
    expect(drawer.subAppointments[0].status).toBe('cancelled');
});

test('A successful status change replaces the sub-appointment and notifies the parent', async() => {
    const onStatusChange = jest.fn();
    const drawer = createDrawer(onStatusChange);
    Requester.patch.mockReturnValue(Promise.resolve({...cancelledSub, status: 'scheduled', typeName: 'Scheduled'}));

    await drawer.handleStatusChange(3, 'scheduled');

    expect(drawer.subAppointments[0].status).toBe('scheduled');
    expect(onStatusChange).toHaveBeenCalledTimes(1);
    expect(snackbarStore.add).not.toHaveBeenCalled();
});
