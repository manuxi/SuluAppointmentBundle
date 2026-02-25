# Resources

## Overview

Resources represent the entities to which appointments and sub-appointments are assigned. Typical resources include doctors, rooms, or medical devices. Resources are implemented as **ContentRichEntities** using Sulu's DimensionContent pattern, which provides multilingual support for title, description, and image fields. Each resource also carries locale-independent properties such as type, color, icon, and capacity.

![Resources List](img/resources_list.de.png)

## Concept

```
Resource (ContentRichEntity)
  |
  |-- Locale-independent fields (stored on Resource entity):
  |     type, color, icon, active, isDefault, capacity, building, features
  |
  +-- DimensionContent (per locale + stage):
        title, description, image
```

The DimensionContent pattern separates translatable content from structural data. When editing a resource in the admin, a locale switcher allows managing translations independently.

## Resource Types

Resource types are configurable via the bundle configuration. The default types are:

| Type | Key | Description |
|------|-----|-------------|
| Doctor | `doctor` | Person (doctor, therapist, hairdresser, etc.) |
| Room | `room` | Physical location (treatment room, office, etc.) |
| Device | `device` | Equipment (X-ray, ultrasound, special chair, etc.) |

Types are injected into the resource detail form at runtime by `ResourceTypeFormMetadataVisitor`. To customize the available types, override the bundle configuration:

```yaml
sulu_appointment:
    resource_types:
        doctor: "Doctor"
        room: "Room"
        device: "Device"
        vehicle: "Vehicle"
```

## Fields

![Resources](img/resources.de.png)

### Locale-Independent Fields (Resource Entity)

| Field | Type | Description |
|-------|------|-------------|
| `type` | Select | Resource type (doctor, room, device, or custom) |
| `color` | Color Picker | Display color in calendar and lists |
| `icon` | Emoji | Visual icon for quick identification |
| `active` | Toggle | Whether the resource is available for booking |
| `isDefault` | Toggle | Mark as default resource for new sub-appointments |
| `capacity` | Number | Maximum parallel bookings |
| `building` | Text | Building or location reference |
| `features` | Text Area | Free-text description of features or equipment |

### DimensionContent Fields (Locale-Specific)

| Field | Type | Description |
|-------|------|-------------|
| `title` | Text | Display name of the resource (e.g., "Dr. Smith", "Room A") |
| `description` | Text Area | Detailed description of the resource |
| `image` | Media Selection | Representative image (e.g., photo of doctor or room) |

## Default Resource

One resource can be marked as the **default** by enabling the `isDefault` toggle. The default resource is automatically pre-selected when creating a new sub-appointment. If another resource is already marked as default, the previous default is cleared automatically.

## Admin Interface

Resources are managed under **Admin > Appointments > Resources**.

The list view displays all resources with their type, color, icon, title, and active status. Clicking a resource opens the detail form with a **locale switcher** for managing translations.

### Detail Form Sections

1. **General**: Type (select), color (picker), icon (emoji), active (toggle), isDefault (toggle)
2. **Details**: Capacity (number), building (text), features (text area)
3. **Content** (locale-specific): Title (text), description (text area), image (media selection)

## API Endpoints

| Method | URL | Description |
|--------|-----|-------------|
| `GET` | `/admin/api/appointment-resources` | List all resources |
| `GET` | `/admin/api/appointment-resources/{id}` | Get single resource |
| `POST` | `/admin/api/appointment-resources` | Create resource |
| `PUT` | `/admin/api/appointment-resources/{id}` | Update resource |
| `DELETE` | `/admin/api/appointment-resources/{id}` | Delete resource |
| `GET` | `/admin/api/appointment-resources/{id}/versions` | Get version history |

All endpoints that return resource data accept a `locale` query parameter (e.g., `?locale=en`). The response merges locale-independent fields with the DimensionContent for the requested locale.

## Database Tables

### `app_appointment_resources`

Stores locale-independent resource data.

| Column | Type | Description |
|--------|------|-------------|
| `id` | UUID | Primary key |
| `type` | VARCHAR(32) | Resource type key (doctor, room, device) |
| `color` | VARCHAR(16) | Hex color code |
| `icon` | VARCHAR(16) | Emoji icon |
| `active` | BOOLEAN | Whether the resource is available |
| `is_default` | BOOLEAN | Whether this is the default resource |
| `capacity` | INT | Maximum parallel bookings |
| `building` | VARCHAR(255) | Building or location reference |
| `features` | TEXT | Free-text features description |
| `created` | DATETIME | Creation timestamp |
| `changed` | DATETIME | Last modification timestamp |

### `app_appointment_resource_dimension_contents`

Stores locale-specific content per resource.

| Column | Type | Description |
|--------|------|-------------|
| `id` | INT (AI) | Primary key |
| `resource_id` | UUID | Foreign key to resource |
| `locale` | VARCHAR(5) | Locale code (e.g., "en", "de") |
| `stage` | VARCHAR(16) | Content stage (draft, live) |
| `title` | VARCHAR(255) | Localized resource title |
| `description` | TEXT | Localized description |
| `image_id` | INT | Foreign key to media entity |
