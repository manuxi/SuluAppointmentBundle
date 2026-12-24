# Bidirectional Status Cascade & Audit Log

## Overview

The `AppointmentStatusSubscriber` cascades status changes **bidirectionally** between parent appointments and sub-appointments. When a parent appointment's status changes, the affected sub-appointments are automatically updated. Conversely, when a sub-appointment's status changes, the parent appointment's status is recalculated. Every cascaded change is recorded in the `app_appointment_status_log` table for auditing purposes.

## Cascade: Parent Appointment → Sub-Appointments

When a parent appointment's status is changed (via the admin UI or API), sub-appointments are automatically updated according to the following rules:

| New Parent Status | Effect on Sub-Appointments |
|-------------------|---------------------------|
| `completed` | All sub-appointments not already `completed` are set to `completed`, except cancelled ones: they stay `cancelled` and keep their slot free |
| `cancelled` | All sub-appointments not already `cancelled` are set to `cancelled` |
| `did_not_show` | All sub-appointments not already `cancelled` are set to `cancelled` |
| `scheduled` | All sub-appointments not already `scheduled` are reset to `scheduled` |
| `arrived` | Only sub-appointments that are still `scheduled` are set to `waiting` |

### Flow Diagram: Parent → Sub-Appointments

```
Parent                   +-- completed ----> all subs → completed (if not already completed; cancelled subs stay cancelled)
Appointment              |
Status Change            +-- cancelled ----> all subs → cancelled (if not already cancelled)
                    -----|
                         +-- did_not_show -> all subs → cancelled (if not already cancelled)
                         |
                         +-- scheduled ----> all subs → scheduled (if not already scheduled)
                         |
                         +-- arrived ------> only subs with status "scheduled" → waiting
```

A status set by a user is not recalculated after its own cascade: the sub-appointments follow the parent, not the other way round. Setting an appointment to `did_not_show` cancels its sub-appointments, and the appointment stays `did_not_show` (before 1.0.5 the recalculation turned it into `cancelled` right away). Each sub-appointment changed by the cascade gets exactly one log entry.

## Cascade: Sub-Appointment → Parent Appointment

When a sub-appointment's status changes, the parent appointment's status is automatically recalculated. The rules are evaluated in the following order:

| Condition | Resulting Parent Status |
|-----------|------------------------|
| All sub-appointments are `completed` | `completed` |
| All sub-appointments are `cancelled` | `cancelled` |
| All non-cancelled sub-appointments are `completed` | `completed` |
| Any sub-appointment is `waiting`, `in_treatment`, or `paused` | `arrived` |
| Otherwise (e.g. all `scheduled`, or mix of `scheduled` and `completed` without active) | `scheduled` |

The recalculation allows transitions in both directions. For example, if the only active sub-appointment is reset back to `scheduled`, the parent appointment returns to `scheduled` as well.

### Flow Diagram: Sub-Appointment → Parent

```
                 +-- all completed ---> completed
                 |
                 +-- all cancelled ---> cancelled
                 |
Sub-Appointment  +-- all non-cancelled
Status Change ---|   completed -------> completed
                 |
                 +-- any waiting/
                 |   in_treatment/ ---> arrived
                 |   paused
                 |
                 +-- otherwise -------> scheduled
```

## Recursion Protection

Since status changes cascade in both directions, there is a risk of infinite loops (e.g. parent changes sub, sub change triggers parent recalculation, and so on). The `AppointmentStatusSubscriber` uses a `$cascading` flag to prevent this:

1. When a cascade begins, `$cascading` is set to `true`.
2. While `$cascading` is active, no further cascades are triggered.
3. After the cascade completes, `$cascading` is reset to `false`.

This ensures that each status change triggers exactly one level of cascading, no more.

## AppointmentStatusSubscriber

The `AppointmentStatusSubscriber` is a Doctrine event listener that handles bidirectional status cascading and logging. It listens to three Doctrine lifecycle events:

| Event | Purpose |
|-------|---------|
| `prePersist` | Captures the initial status when a new entity is created |
| `preUpdate` | Detects status field changes on existing entities and triggers cascading |
| `postFlush` | Writes status change logs to the database after the flush completes |

### Tracked Entities

The subscriber monitors two entity types:

- **SubAppointment**: When a sub-appointment status changes, the change is logged and the parent appointment status is recalculated via `Appointment::recalculateStatus()` (upward cascade)
- **AppointmentDimensionContent**: When the appointment's own status changes (e.g. through the admin UI), the change is logged and sub-appointments are updated accordingly (downward cascade)

### Implementation Details

The subscriber uses individual `doctrine.event_listener` tags instead of the deprecated `doctrine.event_subscriber` tag (removed in doctrine-bundle 2.18+). This ensures compatibility with current and future versions of DoctrineBundle.

Status changes are collected during `prePersist` and `preUpdate`, then flushed in batch during `postFlush` to avoid nested flush operations. Each status change triggered by the cascade also produces its own log entry.

## Status Log Table

| Table | Description |
|-------|-------------|
| `app_appointment_status_log` | Audit trail of all status changes (manual and cascaded) |

### Columns

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT (AI) | Primary key |
| `appointment_id` | UUID | Reference to the parent appointment |
| `sub_appointment_id` | INT (nullable) | Reference to the sub-appointment (null for appointment-level changes) |
| `old_status` | VARCHAR(32) | Previous status key |
| `new_status` | VARCHAR(32) | New status key |
| `user_id` | INT (nullable) | ID of the user who triggered the change |
| `user_name` | VARCHAR(255) (nullable) | Name of the user who triggered the change |
| `created` | DATETIME | Timestamp of the status change |

Cascaded changes (e.g. when a parent appointment is set to `completed` and all sub-appointments become `completed` as a result) each produce their own log entries with the same timestamp and user.

## PHP 8.2+ Compatibility

The `Appointment::recalculateStatus()` method uses `->first()` on Doctrine Collections to access the first element. The previously used `current()` function is deprecated for Doctrine Collections in PHP 8.2+ and produces unreliable results.
