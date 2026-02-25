# Appointment Search (Availability Wizard)

## Overview

The Appointment Search (Availability Wizard) is an intelligent feature for automatically finding available time slots. It assists staff in quick scheduling without overlaps by automatically suggesting the next available slot.

![Availability Wizard](img/availability_wizard.de.png)

## Features

- **Collision Detection**: Warnings against double bookings for the same resource (doctor, room, equipment) in the same time period. The wizard automatically finds alternative available times.
- **Business Hours Consideration**: The search utilizes the working hours configured in the calendar settings (**Settings > Work Week**).
- **Day Filtering**: Days without configured working hours (e.g., weekends) are automatically skipped when searching for appointments and are unselectable in the date picker.
- **Automatic Time Suggestion (Next Available Slot)**: The system automatically calculates the next available time slot, taking into account existing appointments, sub-appointments, and the selected resource.

## Validation UI

For better user guidance when manually adjusting start and end times, the interface offers direct validations:
- **Error Highlighting in Form**: If an invalid time selection is made (e.g., end time before start time), the affected field is highlighted in red.
- **Real-time Feedback**: Validation without reloading the page through frontend/backend integration.
- **Layout Stability**: Error messages are displayed via reserved text containers without disrupting the layout of other form fields.

## Bulk Actions (List View)

For a more efficient workflow in the list view, the bundle offers bulk actions:
- **Mark as "Arrived"**: Multiple selected appointments can be updated simultaneously, which is especially useful for the reception area in the morning.

## Translation

All forms, validation messages, and user interfaces of the appointment search and forms are fully multilingual (German/English) and represented in the `admin.de.yaml` and `admin.en.yaml` files.
