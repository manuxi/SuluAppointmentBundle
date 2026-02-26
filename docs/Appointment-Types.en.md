# Configurable Appointment Types

The Sulu Appointment Bundle provides a highly flexible way to define and manage appointment types through YAML configuration, utilizing the `SuluAdminExtrasBundle` for color palettes.

![Appointment Types](img/appointment_types.de.png)

## Defining Appointment Types

Appointment types are configured globally for the bundle in your project's `config/packages/sulu_appointment.yaml` (or typically injected via the bundle's extension).

Each type is defined with a translation key and an associated color hex code.

```yaml
sulu_admin_extras:
    color_palettes:
        appointment_types:
            default:      { color: '#8e9eab', name: 'sulu_appointment.appointment_types.default' }
            checkup:      { color: '#10b981', name: 'sulu_appointment.appointment_types.checkup' }
            treatment:    { color: '#3b82f6', name: 'sulu_appointment.appointment_types.treatment' }
            consultation: { color: '#8b5cf6', name: 'sulu_appointment.appointment_types.consultation' }
            emergency:    { color: '#ef4444', name: 'sulu_appointment.appointment_types.emergency' }
            followup:     { color: '#f59e0b', name: 'sulu_appointment.appointment_types.followup' }
            surgery:      { color: '#78716c', name: 'sulu_appointment.appointment_types.surgery' }
            vaccination:  { color: '#06b6d4', name: 'sulu_appointment.appointment_types.vaccination' }
```

## Admin UI Integration

In the administration interface, the appointment type is selected using the `color_select` field type provided by `SuluAdminExtrasBundle`. This displays a dropdown with the translated name and the configured color dot.

## Appointment Titles

When an appointment is saved or updated, the system automatically generates a readable title. This title combines the translated name of the selected appointment type with the full name of the assigned contact (or customer name).

Example: `Consultation - Jane Doe`

This ensures that the calendar and list views immediately convey the purpose and participant of the appointment without needing to open the details.
