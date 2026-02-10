# Settings

## Overview

Calendar and display settings can be configured in the Sulu admin panel under **Appointments → Settings**.

## Calendar Basics

| Setting | Description | Default |
|---------|-------------|---------|
| **Week Start** | First day of the week (Sunday or Monday) | Monday |
| **Show Week Numbers** | Display calendar week numbers | Off |
| **Show Weekends** | Include Saturday and Sunday | On |
| **Slot Start Time** | Earliest visible time in week/day view | 06:00 |
| **Slot End Time** | Latest visible time in week/day view | 22:00 |

## Appointments

| Setting | Description | Default |
|---------|-------------|---------|
| **Max per Day** | Appointments shown per day before "+X more" link | 3 |
| **Show Time** | Display start/end times | On |
| **Show Resource Type** | Display the type of assigned resource | Off |
| **Limit to Appointment Range** | Restrict calendar navigation to dates with existing appointments | Off |

### About "Limit to Appointment Range"

When enabled, users cannot scroll to empty months/weeks. This is useful for limited course schedules. For general appointment scheduling where future planning is needed, keep this **disabled**.

### About "Show Resource Type"

Displays the resource type (Doctor, Room, Device) as additional info in the calendar event. Only visible when a resource is assigned to the appointment.

## Work Week (Business Hours)

Configure morning and afternoon time slots per weekday. These are displayed as highlighted areas in the week/day view. Non-business hours appear with a grey background.

Each day has four time fields:
- Morning Start / Morning End
- Afternoon Start / Afternoon End

Leave fields empty to mark a day as non-working (e.g., weekends).

## Visual Settings

### Display Mode

| Mode | Description |
|------|-------------|
| **Automatic** | Dots in month view, standard blocks in week/day view |
| **Block** | Filled colored blocks in all views |
| **Border** | Semi-transparent background with colored left border (modern look) |

### Status Colors

Each appointment status has its own configurable color:

| Status | Default Color | Description |
|--------|---------------|-------------|
| Scheduled | Blue (#2196f3) | Newly created appointment |
| Confirmed | Green (#4caf50) | Appointment confirmed by patient/client |
| Arrived | Orange (#ff9800) | Patient/client has arrived |
| Cancelled | Red (#f44336) | Appointment was cancelled |
| Completed | Grey (#9e9e9e) | Appointment finished |

**Note:** Resource colors take precedence over status colors. If a resource with a custom color is assigned, that color is used instead.