# Resources

## Overview

Resources represent the entities to which appointments are assigned. Typical resources include doctors, rooms, or medical devices. Each resource has a **type**, a **color** (used in the calendar), and optional **metadata** for type-specific information.

## Resource Types

The bundle provides three built-in resource types:

| Type | Icon | Description |
|------|------|-------------|
| `doctor` | 👨‍⚕️ | Person (doctor, therapist, hairdresser, etc.) |
| `room` | 🏠 | Physical location (treatment room, office, etc.) |
| `device` | 🔧 | Equipment (X-ray, ultrasound, special chair, etc.) |

## Resource Metadata

Each resource can store additional type-specific information as JSON metadata. This allows flexible configuration without database schema changes.

### Example Metadata by Type

**Doctor:**
```json
{
    "specialization": "Dentist",
    "maxParallel": 1,
    "qualifications": ["Implantology", "Orthodontics"]
}
```

**Room:**
```json
{
    "capacity": 5,
    "equipment": ["X-Ray", "Ultrasound"],
    "floor": "2nd floor",
    "accessible": true
}
```

**Device:**
```json
{
    "manufacturer": "Siemens",
    "model": "XR-500",
    "nextMaintenance": "2026-03-15",
    "serialNumber": "SN-12345"
}
```

## Collision Detection

When a resource is assigned to an appointment, the system checks for conflicts. A resource cannot be double-booked for overlapping time slots. For doctors with `maxParallel > 1`, multiple parallel appointments are allowed up to the configured limit.

## Admin Interface

Resources are managed under **Admin → Appointments → Resources**.

When creating a resource:
1. Choose a **Type** (Doctor, Room, Device)
2. Enter a **Title** (e.g., "Dr. Smith", "Treatment Room A")
3. Pick a **Color** for calendar display
4. Optionally add **Metadata** for type-specific details

The resource color takes precedence over the status color in the calendar. If no resource is assigned, the appointment displays in its status color.

## API Endpoints

| Method | URL | Description |
|--------|-----|-------------|
| `GET` | `/admin/api/appointment-resources` | List all resources |
| `GET` | `/admin/api/appointment-resources/{id}` | Get single resource |
| `POST` | `/admin/api/appointment-resources` | Create resource |
| `PUT` | `/admin/api/appointment-resources/{id}` | Update resource |
| `DELETE` | `/admin/api/appointment-resources/{id}` | Delete resource |