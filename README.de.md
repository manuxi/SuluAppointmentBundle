# SuluAppointmentBundle

[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](https://github.com/manuxi/SuluAppointmentBundle/blob/main/LICENSE)
![Supports Sulu 3.0 or later](https://img.shields.io/badge/Sulu->=3.0-0088cc?color=00b2df)

Ein Sulu-CMS-Bundle für Terminverwaltung mit integrierter **Kalender-Ansicht** (FullCalendar) statt der üblichen Listen-Ansicht.

[🇬🇧 Read English](README.md) | **Deutsch**

> **Experimentell:** Dieses Bundle ist noch nicht in Produktion getestet. Prüfen Sie es sorgfältig in Ihrer eigenen Installation, bevor Sie sich darauf verlassen.

![Overview](docs/img/overview.de.png)

## Features

- 📅 **Kalender-Übersicht** mit Monats-, Wochen- und Tagesansicht (FullCalendar TimeGrid & DayGrid)
- 🕒 **Geteilte Arbeitszeiten**: Vormittags/Nachmittags-Slots pro Wochentag konfigurierbar
- 📋 **Tagesansicht** mit Terminliste bei Klick auf einen Tag
- 🔒 **Kollisionsprüfung** für Ressourcen (Arzt/Raum/Gerät)
- 🌍 **Mehrsprachigkeit** (Sulu DimensionContent)
- ✅ **Termin-Status**: Geplant, Bestätigt, Eingetroffen, Abgesagt, Abgeschlossen
- 🎨 **Konfigurierbare Status-Farben** pro Status
- 📝 **Status-Audit-Log**: Jede Statusänderung wird mit Zeitstempel und Benutzer protokolliert
- 🏥 **Flexible Ressourcen**: Arzt, Raum, Gerät mit JSON-Metadaten
- 💡 **Ansicht-Persistenz**: Kalender merkt sich letzte Ansicht und Datum (localStorage)
- 🖱️ **Detaillierte Tooltips**: Ausführliche Termininfos bei Hover
- 🗂️ **Unter-Termine**: Termine in mehrere Zeitfenster mit eigenen Ressourcen, Status und Drag-and-Drop-Sortierung über einen seitlichen Drawer aufteilen
- ⏱️ **Termin-Suche (Availability Wizard)**: Intelligente Zeitvorschläge unter Berücksichtigung von Geschäftszeiten, sofortige Erkennung des nächsten freien Zeitfensters und Vermeidung von Kollisionen
- ✨ **Bulk-Aktionen**: Mehrere Termine in der Listenansicht gleichzeitig aktualisieren (z.B. als "Eingetroffen" markieren)

---

## Installation

**Requirement:** Sulu CMS 3.0+

### 1. Bundle als lokalen Pfad einbinden

In der Projekt-`composer.json`:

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

Dann:

```bash
composer update manuxi/sulu-appointment-bundle
```

### 2. Bundle registrieren

In `config/bundles.php`:

```php
return [
    // ...
    Manuxi\SuluAppointmentBundle\SuluAppointmentBundle::class => ['all' => true],
];
```

### 3. Routen importieren

Datei `config/routes/sulu_appointment.yaml` erstellen:

```yaml
sulu_appointment:
    resource: "@SuluAppointmentBundle/Resources/config/routes.yaml"
```

### 4. Datenbank-Schema erstellen

```bash
php bin/console doctrine:schema:update --force
```

Oder mit Migrationen:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

### 5. Admin-Assets einbinden

Das Bundle in `assets/admin/package.json` hinzufügen:

```json
{
    "dependencies": {
        "sulu-appointment-bundle": "../../vendor/manuxi/sulu-appointment-bundle/src/Resources"
    }
}
```

**Wichtig**: Import in `assets/admin/app.js` einfügen:

```javascript
import 'sulu-appointment-bundle';
```

FullCalendar-Dependencies installieren und bauen:

```bash
cd assets/admin
npm install @fullcalendar/react @fullcalendar/core @fullcalendar/daygrid @fullcalendar/interaction @fullcalendar/timegrid @fullcalendar/multimonth
npm install
npm run build
```

### 6. Cache leeren

```bash
php bin/console cache:clear
```

---

## Security Context

Für Berechtigungen im Admin:

```
sulu.appointments.appointments
sulu.appointments.resources
```

Rechte vergeben unter **Einstellungen → Rollen**.

- Veröffentlichen und Zurücknehmen (auch über die API mit `?action=publish|unpublish`) braucht zusätzlich zu **Hinzufügen**/**Bearbeiten** das Recht **Live**.
- Die Hilfs-Endpunkte `check-collision` und `validate-time` brauchen das Recht **Ansehen** auf Termine.

---

## Datenbank-Tabellen

Das Bundle erstellt folgende Tabellen:

| Tabelle | Beschreibung |
|---------|--------------|
| `app_appointments` | Haupt-Entity (UUID) |
| `app_appointment_dimension_contents` | Mehrsprachige Inhalte (Titel, Start/Ende, Status) |
| `app_appointment_resources` | Ressourcen (Arzt, Raum, Gerät mit Farbe + sprachunabhängige Felder) |
| `app_appointment_resource_dimension_contents` | Mehrsprachige Ressourcen-Inhalte (Titel, Beschreibung, Bild) |
| `app_appointment_settings` | Kalender- und Anzeige-Einstellungen |
| `app_appointment_status_log` | Statusänderungs-Audit-Trail |
| `app_sub_appointments` | Unter-Termine mit Ressourcenzuweisung und Status |

---

## Verwendung

Nach der Installation erscheint im Admin-Menü ein neuer Eintrag **"Termine"** (Kalender-Icon).

- **Monatsansicht**: Übersicht aller Termine mit konfigurierbarer Darstellung (Punkte, Blöcke, Umrandung)
- **Wochenansicht**: Detaillierte Ansicht mit Zeitslots und Geschäftszeiten
- **Klick auf Tag**: Öffnet Tagesliste mit allen Terminen
- **Termin erstellen**: Über "+" Button in der Toolbar

### Status-Ablauf

```
Geplant → Bestätigt → Eingetroffen → Abgeschlossen
                ↘ Abgesagt
```

Jede Statusänderung wird automatisch mit Zeitstempel und Benutzer protokolliert.

---

## Konfiguration

### Kalender-Einstellungen

Zugang über **Admin → Termine → Einstellungen**

Siehe [Einstellungen-Dokumentation](docs/Settings.de.md) für Details.

### Ressourcen

Ressourcen repräsentieren die Einheiten, denen Termine zugeordnet werden (Ärzte, Räume, Geräte). Jede Ressource nutzt Sulu DimensionContent für mehrsprachigen Titel, Beschreibung und Bild, sowie sprachunabhängige Felder wie Typ, Farbe und Kapazität.

Siehe [Ressourcen-Dokumentation](docs/Resources.de.md) für Details.

### Unter-Termine

Termine können in einzelne Zeitfenster (Unter-Termine) aufgeteilt werden, die jeweils einer bestimmten Ressource mit eigenem Status und Zeitbereich zugewiesen werden. Ein seitlicher Drawer bietet eine visuelle Verwaltungsoberfläche mit Drag-and-Drop-Sortierung und Fortschrittsverfolgung.

Siehe [Unter-Termine-Dokumentation](docs/Sub-Appointments.de.md) für Details.

---

## Fehlerbehebung

### Kalender wird nicht angezeigt

1. Prüfe ob FullCalendar-Dependencies installiert sind
2. Prüfe Browser-Konsole auf JS-Fehler
3. Prüfe ob der Import in `assets/admin/app.js` vorhanden ist
4. Neu bauen: `npm run build` im `assets/admin` Ordner

### API-Fehler 404

Prüfe ob Routen korrekt geladen:

```bash
php bin/console debug:router | grep appointment
```

### Keine Termine sichtbar

Termine müssen im LIVE-Stage sein. Der Kalender zeigt nur veröffentlichte Termine.

---

## Dokumentation

- [Einstellungen](docs/Settings.de.md)
- [Ressourcen](docs/Resources.de.md)
- [Unter-Termine](docs/Sub-Appointments.de.md)
- [Termin-Suche](docs/Appointment-Search.de.md)
- [Termin-Typen](docs/Appointment-Types.de.md)
- [Status-Neuberechnung](docs/Status-Recalculation.de.md)