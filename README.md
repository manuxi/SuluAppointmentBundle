# SuluAppointmentBundle

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://github.com/manuxi/SuluAppointmentBundle/blob/main/LICENSE)
![Supports Sulu 3.0 or later](https://img.shields.io/badge/Sulu->=3.0-0088cc?color=00b2df)

A Sulu CMS bundle for appointment management with an integrated **calendar view** (FullCalendar) instead of the traditional list view.

**English** | [🇩🇪 Deutsch](README.de.md)

> **Experimental:** This bundle has not been tested in production yet. Test it carefully in your own installation before relying on it.

![Overview](docs/img/overview.de.png)

## Features

- 📅 **Calendar Overview** with month, week and day views (FullCalendar TimeGrid & DayGrid)
- 🕒 **Split Business Hours**: Configurable morning/afternoon slots per weekday
- 📋 **Day View** with appointment list on day click
- 🔒 **Collision Detection** for resources (doctor/room/device)
- 🌍 **Multilingual** (Sulu DimensionContent)
- ✅ **Appointment Status**: scheduled, confirmed, arrived, cancelled, completed
- 🎨 **Configurable Status Colors** per status
- 📝 **Status Audit Log**: Every status change is tracked with timestamp and user
- 🏥 **Flexible Resources**: Doctor, room, device with JSON metadata
- 💡 **View Persistence**: Calendar remembers last view and date (localStorage)
- 🖱️ **Rich Tooltips**: Detailed appointment info on hover
- 🗂️ **Sub-Appointments**: Break appointments into multiple time slots with individual resources, statuses, and drag-and-drop reordering via a side drawer UI
- ⏱️ **Appointment Search (Availability Wizard)**: Smart time suggestions respecting business hours, preventing collisions, and automatically detecting the next available slot
- ✨ **Bulk Actions**: Update multiple appointments in the list view simultaneously (e.g., mark as "Arrived")

---

## Installation

**Requirement:** Sulu CMS 3.0+

### 1. Add Bundle as Local Path

In your project `composer.json`:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "../SuluAppointmentBundle"
        }
    ],
    "require": {
        "manuxi/sulu-appointment-bundle": "*"
    }
}
```

Then:

```bash
composer update manuxi/sulu-appointment-bundle
```

### 2. Register Bundle

In `config/bundles.php`:

```php
return [
    // ...
    Manuxi\SuluAppointmentBundle\SuluAppointmentBundle::class => ['all' => true],
];
```

### 3. Import Routes

Create `config/routes/sulu_appointment.yaml`:

```yaml
sulu_appointment:
    resource: "@SuluAppointmentBundle/Resources/config/routes.yaml"
```

### 4. Create Database Schema

```bash
php bin/console doctrine:schema:update --force
```

Or with migrations:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

### 5. Admin Assets

Add the bundle to `assets/admin/package.json`:

```json
{
    "dependencies": {
        "sulu-appointment-bundle": "../../vendor/manuxi/sulu-appointment-bundle/src/Resources"
    }
}
```

**Important**: Add the import to `assets/admin/app.js`:

```javascript
import 'sulu-appointment-bundle';
```

Install FullCalendar dependencies and build:

```bash
cd assets/admin
npm install @fullcalendar/react @fullcalendar/core @fullcalendar/daygrid @fullcalendar/interaction @fullcalendar/timegrid @fullcalendar/multimonth
npm install
npm run build
```

### 6. Clear Cache

```bash
php bin/console cache:clear
```

---

## Security Context

For permissions in the admin area:

```
sulu.appointments.appointments
sulu.appointments.resources
```

Assign permissions under **Settings → Roles**.

- Publishing and unpublishing (also via the API with `?action=publish|unpublish`) requires the **Live** permission in addition to **Add**/**Edit**.
- The helper endpoints `check-collision` and `validate-time` require the **View** permission on appointments.

---

## Database Tables

The bundle creates the following tables:

| Table | Description |
|-------|-------------|
| `app_appointments` | Main entity (UUID) |
| `app_appointment_dimension_contents` | Multilingual content (title, start/end, status) |
| `app_appointment_resources` | Resources (doctor, room, device with color + locale-independent fields) |
| `app_appointment_resource_dimension_contents` | Multilingual resource content (title, description, image) |
| `app_appointment_settings` | Calendar and display settings |
| `app_appointment_status_log` | Status change audit trail |
| `app_sub_appointments` | Sub-appointments with resource assignment and status |

---

## Usage

After installation, a new **"Appointments"** entry (calendar icon) appears in the admin menu.

- **Month View**: Overview of all appointments with configurable display (dots, blocks, borders)
- **Week View**: Detailed view with time slots and business hours
- **Day Click**: Opens day view with list of all appointments
- **Create Appointment**: Via "+" button in the toolbar

### Appointment Status Flow

```
scheduled → confirmed → arrived → completed
                ↘ cancelled
```

Each status change is automatically logged with timestamp and user for full traceability.

---

## Configuration

### Calendar Settings

Access via **Admin → Appointments → Settings**

See [Settings Documentation](docs/Settings.en.md) for detailed configuration options.

### Resources

Resources represent entities that appointments are assigned to (doctors, rooms, devices). Each resource uses Sulu DimensionContent for multilingual title, description, and image, plus locale-independent fields like type, color, and capacity.

See [Resources Documentation](docs/Resources.en.md) for details.

### Sub-Appointments

Appointments can be broken down into individual time slots (sub-appointments), each assigned to a specific resource with its own status and time range. A side drawer provides a visual management interface with drag-and-drop reordering and progress tracking.

See [Sub-Appointments Documentation](docs/Sub-Appointments.en.md) for details.

---

## Troubleshooting

### Calendar Not Showing

1. Check that FullCalendar dependencies are installed
2. Check browser console for JS errors
3. Verify the import exists in `assets/admin/app.js`
4. Rebuild: `npm run build` in `assets/admin` folder

### API Error 404

Check that routes are loaded correctly:

```bash
php bin/console debug:router | grep appointment
```

### No Appointments Visible

Appointments must be in LIVE stage. The calendar only shows published appointments.

---

## Documentation

- [Settings](docs/Settings.en.md)
- [Resources](docs/Resources.en.md)
- [Sub-Appointments](docs/Sub-Appointments.en.md)
- [Appointment Search](docs/Appointment-Search.en.md)
- [Appointment Types](docs/Appointment-Types.en.md)
- [Status Recalculation](docs/Status-Recalculation.en.md)