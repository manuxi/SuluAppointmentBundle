# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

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
