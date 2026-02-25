# Sub-Appointments

## Overview

Sub-appointments represent individual time slots within a parent appointment. A typical use case is a medical visit where a patient sees multiple specialists or undergoes different treatments in sequence. Each sub-appointment is assigned to a specific resource (doctor, room, device) and has its own time range and status.

![Sub-Appointments](img/sub_appointment.de.png)

## Concept

```
Appointment (Parent)
  ├── Sub-Appointment 1: Dr. Smith, 09:00–09:30, "Initial consultation"
  ├── Sub-Appointment 2: X-Ray Room, 09:30–09:45, "Dental X-ray"
  └── Sub-Appointment 3: Dr. Smith, 09:45–10:15, "Treatment"
```

Each sub-appointment tracks its own status independently, allowing staff to monitor progress through multiple steps.

## Status Flow

Sub-appointments use 6 statuses:

| Status | Default Color | Description |
|--------|---------------|-------------|
| Scheduled | Blue (#2196f3) | Time slot has been booked |
| Waiting | Light Blue (#90caf9) | Patient is waiting for this step |
| In Treatment | Orange (#ff9800) | Currently in progress |
| Paused | Purple (#9c27b0) | Temporarily paused |
| Completed | Green (#4caf50) | Step finished |
| Cancelled | Red (#f44336) | Step was cancelled |

Status colors are configurable under **Settings > Visual > Sub-Appointment Status Colors**.

## Drawer Interface

![Drawer Sub-Appointment](img/drawer_sub_appointment.de.png)

Sub-appointments are managed through a side drawer that opens from the calendar or day view.
This allows sub-appointments to be displayed quickly.
The drawer provides:

- **Header**: Parent appointment title, overall status badge, and date/time range
- **Progress Bar**: Visual completion indicator based on completed sub-appointments
- **Sub-Appointment Cards**: Each card shows the resource (with color), time range, status badge, and optional notes
- **Drag & Drop**: Reorder sub-appointments by dragging the numbered handle
- **Inline Status Change**: Click the status badge to open a dropdown menu for quick status updates. After a successful status change, the parent view (e.g. day list) automatically refreshes to reflect the updated appointment status and progress
- **Add / Edit**: FormOverlay for creating or editing sub-appointments with collision detection

## Collision Detection

When creating or editing a sub-appointment, the system checks whether the assigned resource is already booked during the requested time range. If a collision is detected, a warning is displayed and saving is blocked.

## Smart Defaults

When adding a new sub-appointment, the system automatically suggests:

- **Start time**: The end time of the last existing sub-appointment, or the parent appointment's start time if no subs exist
- **End time**: Start time plus the configured default duration
- **Resource**: The system default resource (marked as default in resource settings)

The time suggestion respects business hours and skips non-working days (weekends, public holidays, vacation periods).

## Progress Tracking

The parent appointment displays a progress indicator showing how many sub-appointments are completed:

- **Calendar View**: Shows sub-appointment count on the event
- **Day View**: Displays progress percentage and count
- **Drawer Header**: Full progress bar with percentage

A parent appointment is considered fully processed when all non-cancelled sub-appointments have status "Completed".

### Automatic Parent Status Recalculation

When a sub-appointment status changes (either through the drawer or the API), the parent appointment status is automatically recalculated based on the combined statuses of all sub-appointments. The complete status matrix and audit logging details are documented in [Status Recalculation & Audit Log](Status-Recalculation.en.md).

## API Endpoints

| Method | URL | Description |
|--------|-----|-------------|
| `GET` | `/admin/api/sub-appointments?appointmentId=X` | List sub-appointments for an appointment |
| `GET` | `/admin/api/sub-appointments/{id}` | Get single sub-appointment |
| `GET` | `/admin/api/sub-appointments/defaults` | Get smart defaults for new sub |
| `POST` | `/admin/api/sub-appointments` | Create sub-appointment |
| `PUT` | `/admin/api/sub-appointments/{id}` | Update sub-appointment |
| `DELETE` | `/admin/api/sub-appointments/{id}` | Delete sub-appointment |
| `PATCH` | `/admin/api/sub-appointments/{id}/status` | Change status only |
| `PUT` | `/admin/api/sub-appointments/reorder` | Reorder via drag & drop |
| `GET` | `/admin/api/sub-appointments/check-collision` | Check resource time conflict |

## Database Table

| Table | Description |
|-------|-------------|
| `app_sub_appointments` | Sub-appointment records with FK to parent appointment and resource |

### Columns

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT (AI) | Primary key |
| `appointment_id` | UUID | Foreign key to parent appointment |
| `resource_id` | INT | Foreign key to resource |
| `start` | DATETIME | Start time |
| `end` | DATETIME | End time |
| `status` | VARCHAR(32) | Current status key |
| `sort_order` | INT | Display order |
| `notes` | TEXT | Optional notes |
| `created` | DATETIME | Creation timestamp |
| `changed` | DATETIME | Last modification timestamp |
