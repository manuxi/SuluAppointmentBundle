# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

### Added

- **Configurable Appointment Types**: Appointment types are now completely configurable via YAML using the `SuluAdminExtrasBundle`'s `ColorPaletteProvider`. The bundle ships with 8 default types (default, checkup, treatment, consultation, emergency, followup, surgery, vaccination) with an optimized, modern color palette.
- **Dynamic Appointment Titles**: The `AppointmentController` now dynamically builds the appointment title using the translated name of the selected appointment type and the contact's full name (via `getFullName()`).
- **UI ColorSelect Integration**: The appointment type selection in the backend edit form has been upgraded from a generic `single_select` to a visual `color_select`, allowing users to see the associated color directly in the dropdown.
- **AppointmentStatusSubscriber**: New `did_not_show` cascade — when a parent appointment is set to `did_not_show`, all sub-appointments that are not already `cancelled` are set to `cancelled`
- **Configurable Holiday Behavior**: Added admin settings to toggle holiday highlighting, choose a custom color for holidays/vacations, and set a booking rule (`allow`, `warning`, or `deny`) when clicking on non-working days.

### Changed

- **AppointmentStatusSubscriber**: Bidirectional status cascade — parent appointment status changes now cascade down to sub-appointments (`completed`/`cancelled`/`scheduled` set all subs accordingly, `arrived` transitions only `scheduled` subs to `waiting`), with `$cascading` flag to prevent infinite recursion. Every cascaded change is logged to `app_appointment_status_log`
- **AppointmentStatusSubscriber**: Migrated from deprecated `doctrine.event_subscriber` tag to three individual `doctrine.event_listener` tags (`prePersist`, `preUpdate`, `postFlush`), removing the deprecated `EventSubscriberInterface` from DoctrineBundle (required for doctrine-bundle 2.18+)
- **Appointment::recalculateStatus()**: Implemented complete status matrix for parent appointment recalculation based on sub-appointment statuses: all completed -> `completed`, all cancelled -> `cancelled`, all non-cancelled completed -> `completed`, any waiting/in_treatment/paused -> `arrived`, otherwise -> `scheduled`. Transition back to `scheduled` is now possible (previously returned `null` and skipped the update)
- **SubAppointmentDrawer**: Added optional `onStatusChange` prop that fires after a successful status PATCH, enabling parent views to react to status changes
- **DayAppointments**: Passes `onStatusChange` callback to `SubAppointmentDrawer` to automatically reload the day list after a sub-appointment status change in the drawer

### Fixed

- **Appointment::recalculateStatus()**: Replaced `current()` on Doctrine Collection with `->first()` for PHP 8.2+ compatibility (`current()` on Doctrine Collections is deprecated and unreliable)
- **AppointmentStatusSubscriber**: Fixed status change tracking to correctly detect and log status changes of both `SubAppointment` and `AppointmentDimensionContent` entities to the `app_appointment_status_log` table

### Added

- **SubAppointment Entity**: New `SubAppointment` entity (`app_sub_appointments` table) for managing individual time slots within a parent appointment, with fields for resource, start/end, status, sortOrder, and notes
- **SubAppointment REST API**: Full CRUD controller (`SubAppointmentController`) with endpoints for list, get, create, update, delete, status change, reorder, collision check, and defaults
- **SubAppointment Drawer UI**: React-based side drawer (`SubAppointmentDrawer`) for managing sub-appointments with drag-and-drop reordering, inline status change, progress indicator, and FormOverlay integration
- **AvailableTimeService**: Service that finds the next available time slot for new sub-appointments, respecting business hours, public holidays, and vacation date ranges
- **SubAppointmentStatusSelect**: Service providing 6 sub-appointment statuses (scheduled, waiting, in_treatment, paused, completed, cancelled) with configurable colors
- **SubAppointmentFormMetadataVisitor**: Metadata visitor that injects the default resource into the sub-appointment form
- **Sub-appointment status colors in Settings**: 6 new color fields in `AppointmentSettings` for customizing sub-appointment status colors (`subStatusScheduledColor`, `subStatusWaitingColor`, etc.)
- **Collision detection for sub-appointments**: API endpoint to check resource time conflicts before creating or updating sub-appointments
- **Auto-adjust parent end date**: Parent appointment end date is automatically extended when a sub-appointment ends later
- **Sub-appointment progress tracking**: `subCount` and `subProgress` fields in appointment API responses for tracking completion percentage
- **Doctrine ORM mapping**: XML mapping for `SubAppointment` and updated `AppointmentSettings` with new color fields
- **Form configuration**: `sub_appointment_details.xml` with resource selection, status color select, datetime fields (15-min grid), and notes
- **List configuration**: `sub_appointments.xml` with resource, type, status, start/end time columns and color transformers
- **Translations**: German and English admin translations for all sub-appointment labels, statuses, and UI elements
- **DimensionContent for Resources**: Resources are now ContentRichEntities with locale-specific title, description, and image via `ResourceDimensionContent`
- **DimensionContent for Appointments**: Appointments use `AppointmentDimensionContent` for locale-specific fields (title, description, notes, start/end, status, customer data, resource assignment)
- **Resource Domain Events**: `ResourceCreatedEvent`, `ResourceModifiedEvent`, `ResourceRemovedEvent` for Sulu Activity integration
- **Appointment Domain Events**: `AppointmentCreatedEvent`, `AppointmentModifiedEvent`, `AppointmentRemovedEvent`, `AppointmentRestoredEvent` for Sulu Activity integration
- **AppointmentStatusLog Entity**: Audit trail for status changes with timestamp, user ID, and user name
- **ResourceTypeFormMetadataVisitor**: Dynamically injects configured resource types into the resource detail form
- **ApiExceptionSubscriber**: Translates domain exceptions (`StartAfterEndException`, `AppointmentCollisionException`) to JSON error responses for admin API
- **Appointment Search (Availability Wizard)**: Smart time suggestion that respects business hours, holidays, and existing bookings

### Changed

- **AppointmentController**: Added `subCount` and `subProgress` to appointment serialization for calendar and day view display
- **Appointment Entity**: Added `subAppointments` OneToMany relation and helper methods (`getSubAppointments`, `addSubAppointment`, `removeSubAppointment`)
- **SuluAppointmentAdmin**: Registered SubAppointment Drawer integration in CalendarOverview and DayAppointments views
- **AppointmentDefaults**: Extracted time slot logic into `AvailableTimeService` for reuse by both appointments and sub-appointments
- **Services configuration**: Added service definitions for `SubAppointmentController`, `SubAppointmentRepository`, `AvailableTimeService`, `SubAppointmentStatusSelect`, and `SubAppointmentFormMetadataVisitor`
- **Settings form**: Extended `appointment_settings_visual.xml` with sub-appointment status color fields
- **Resource Entity**: Migrated from simple metadata JSON model to Sulu ContentRichEntity with DimensionContent pattern
- **AppointmentAdmin renamed**: `SuluAppointmentAdmin` renamed to `AppointmentAdmin` for consistency with `ResourceAdmin` and `SettingsAdmin`

### Fixed

- **TrashItemHandler**: Fixed `getUuid()` call (method does not exist) to use `getId()`
- **CleanupCommand**: Fixed `getAppointment()` call on `AppointmentDimensionContent` to use `getResource()`
- **services.yaml**: Added missing 4th argument (`AvailableTimeService`) for `AppointmentDefaults`
- **SubAppointment.orm.xml**: Fixed default status from `waiting` to `scheduled` to match PHP entity
- **SubAppointment::getResourceId()**: Changed return type from `int` to `?string` (Resource IDs are UUIDs)
- **AppointmentController::getVersions()**: Removed duplicate `/admin/api` prefix from route path
- **SettingsController**: Changed from deprecated `Annotation\Route` to `Attribute\Route`
- **SettingsController**: Added missing `statusDidNotShowColor` to serialization and mapping
- **ResourceRemovedEvent**: Now receives actual Resource entity instead of constructing dummy
