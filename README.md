# SuluAppointmentBundle

Ein Sulu-Bundle für Terminverwaltung mit **Kalender-Ansicht** statt der üblichen Listen-Ansicht.

## Features

- 📅 **Kalender-Übersicht** mit Monats-, Wochen- und Tagesansicht (FullCalendar TimeGrid & DayGrid)
- 🕒 **Geteilte Arbeitszeiten**: Vormittags/Nachmittags-Slots pro Wochentag konfigurierbar
- 📋 **Tagesansicht** mit Terminliste bei Klick auf einen Tag
- 🔒 **Kollisionsprüfung** für Ressourcen (Arzt/Raum/Gerät)
- 🌍 **Mehrsprachigkeit** (Sulu DimensionContent)
- ✅ **Termin-Status**: geplant, eingetroffen, abgesagt, abgeschlossen
- 🎨 **Modernes UI**: Custom Tooltips und Styling

---

## Installation

### 1. Bundle als lokalen Pfad einbinden

In deiner `sulu3-test/composer.json`:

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

In `config/routes/sulu_appointment.yaml`:

```yaml
sulu_appointment:
    resource: "@SuluAppointmentBundle/Resources/config/routes.yaml"
```

### 4. Datenbank-Schema erstellen

```bash
php bin/console doctrine:schema:update --force
```

Oder via Migration:

```bash
php bin/console doctrine:migrations:diff
php bin/console doctrine:migrations:migrate
```

### 5. Admin-Assets einbinden

Füge das Bundle zu `assets/admin/package.json` hinzu:

```json
{
    "dependencies": {
        "sulu-appointment-bundle": "../../vendor/manuxi/sulu-appointment-bundle/src/Resources"
    }
}
```

FullCalendar-Dependencies installieren und bauen:

```bash
cd assets/admin
npm install @fullcalendar/react @fullcalendar/core @fullcalendar/daygrid @fullcalendar/interaction @fullcalendar/timegrid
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
```

Vergib die Rechte unter **Einstellungen → Rollen**.

---

## Tabellen

Das Bundle erstellt folgende Tabellen:

| Tabelle | Beschreibung |
|---------|--------------|
| `app_appointments` | Haupt-Entity (UUID) |
| `app_appointment_dimension_contents` | Mehrsprachige Inhalte (Titel, Start/Ende, Status) |
| `app_appointment_resources` | Ressourcen (Arzt, Raum, Gerät mit Farbe) |

---

## Verwendung

Nach der Installation erscheint im Admin-Menü ein neuer Eintrag **"Termine"** (Kalender-Icon).

- **Monatsansicht**: Übersicht aller Termine
- **Wochenansicht**: Detailliertere Ansicht
- **Klick auf Tag**: Öffnet Tagesliste mit allen Terminen
- **Termin erstellen**: In der Tagesansicht über "+" Button

---

## Bekannte Einschränkungen

- Tagesansicht ist aktuell eine Liste, keine stündliche Zeitachse
- View-Persistenz (letzter View merken) noch nicht implementiert
- Client/Patienten-Entity noch nicht vorhanden

---

## Nächste Schritte

Nach erfolgreichem Test:
1. Client/Patient Entity hinzufügen
2. View-Persistenz implementieren
3. Echte Tagesansicht mit Zeitachse

---

## Troubleshooting

### Kalender wird nicht angezeigt

1. Prüfe ob FullCalendar-Dependencies installiert sind
2. Prüfe Browser-Konsole auf JS-Fehler
3. Neu bauen: `npm run build` im `assets/admin` Ordner

### API-Fehler 404

Prüfe ob Routen korrekt geladen:

```bash
php bin/console debug:router | grep appointment
```

### Keine Termine sichtbar

Termine müssen im LIVE-Stage sein. Der Kalender zeigt nur veröffentlichte Termine.
