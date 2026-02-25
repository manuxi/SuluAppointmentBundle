# Unter-Termine (Sub-Appointments)

## Übersicht

Unter-Termine repräsentieren einzelne Zeitfenster innerhalb eines übergeordneten Termins. Ein typischer Anwendungsfall ist ein Arztbesuch, bei dem ein Patient mehrere Spezialisten aufsucht oder verschiedene Behandlungen nacheinander durchläuft. Jeder Unter-Termin wird einer bestimmten Ressource (Arzt, Raum, Gerät) zugewiesen und hat einen eigenen Zeitraum und Status.

![Sub-Appointments](img/sub_appointment.de.png)

## Konzept

```
Termin (Eltern-Termin)
  |-- Unter-Termin 1: Dr. Müller, 09:00-09:30, "Erstberatung"
  |-- Unter-Termin 2: Röntgenraum, 09:30-09:45, "Zahnröntgen"
  +-- Unter-Termin 3: Dr. Müller, 09:45-10:15, "Behandlung"
```

Jeder Unter-Termin verfolgt seinen Status unabhängig, sodass das Personal den Fortschritt durch mehrere Schritte überwachen kann.

## Status-Ablauf

Unter-Termine verwenden 6 Status-Werte:

| Status | Standardfarbe | Beschreibung |
|--------|---------------|--------------|
| Geplant | Blau (#2196f3) | Zeitfenster wurde gebucht |
| Wartend | Hellblau (#90caf9) | Patient wartet auf diesen Schritt |
| In Behandlung | Orange (#ff9800) | Wird gerade durchgefuhrt |
| Pausiert | Lila (#9c27b0) | Vorubergehend pausiert |
| Abgeschlossen | Grun (#4caf50) | Schritt beendet |
| Abgesagt | Rot (#f44336) | Schritt wurde abgesagt |

Status-Farben sind konfigurierbar unter **Einstellungen > Visuell > Unter-Termin-Statusfarben**.

## Drawer-Oberfläche

![Drawer Sub-Appointment](img/drawer_sub_appointment.de.png)

Unter-Termine können über einen seitlichen Drawer angezeigt werden, der sich aus der Kalender- oder Tagesansicht öffnet. 
Hiermit können auf schnelle Art und Weise Unter-Termine angezeigt und deren Status geändert werden. Zudem können neue Unter-Termine angelegt werden.

![Drawer Sub-Appointment Status](img/drawer_sub_appointment_status.de.png)

Der Drawer bietet:

- **Kopfzeile**: Titel des Eltern-Termins, Status-Badge und Datums-/Zeitbereich
- **Fortschrittsbalken**: Visuelle Fertigstellungsanzeige basierend auf abgeschlossenen Unter-Terminen
- **Unter-Termin-Karten**: Jede Karte zeigt die Ressource (mit Farbe), Zeitbereich, Status-Badge und optionale Notizen
- **Drag & Drop**: Unter-Termine per Ziehen am nummerierten Griff neu anordnen
- **Inline-Statusänderung**: Klick auf das Status-Badge öffnet ein Dropdown-Menü für schnelle Statusaktualisierungen. Nach einer erfolgreichen Statusänderung wird die übergeordnete Ansicht (z.B. Tagesliste) automatisch aktualisiert, um den neuen Terminstatus und Fortschritt anzuzeigen
- **Hinzufügen / Bearbeiten**: FormOverlay zum Erstellen oder Bearbeiten von Unter-Terminen mit Kollisionsprüfung

## Kollisionsprüfung

Beim Erstellen oder Bearbeiten eines Unter-Termins prüft das System, ob die zugewiesene Ressource im angeforderten Zeitraum bereits gebucht ist. Bei einer erkannten Kollision wird eine Warnung angezeigt und das Speichern blockiert.

## Intelligente Vorgabewerte

Beim Hinzufügen eines neuen Unter-Termins schlagt das System automatisch vor:

- **Startzeit**: Die Endzeit des letzten vorhandenen Unter-Termins, oder die Startzeit des Eltern-Termins, falls keine Unter-Termine existieren
- **Endzeit**: Startzeit plus die konfigurierte Standarddauer
- **Ressource**: Die System-Standardressource (in den Ressourcen-Einstellungen als Standard markiert)

Der Zeitvorschlag berücksichtigt Geschäftszeiten und überspringt arbeitsfreie Tage (Wochenenden, Feiertage, Urlaubszeitraume).

## Fortschrittsverfolgung

Der Eltern-Termin zeigt eine Fortschrittsanzeige, die den Abschluss der Unter-Termine darstellt:

- **Kalenderansicht**: Zeigt die Anzahl der Unter-Termine auf dem Event
- **Tagesansicht**: Zeigt Fortschrittsprozentsatz und Anzahl
- **Drawer-Kopfzeile**: Vollständiger Fortschrittsbalken mit Prozentangabe

Ein Eltern-Termin gilt als vollständig bearbeitet, wenn alle nicht-abgesagten Unter-Termine den Status "Abgeschlossen" haben.

### Automatische Eltern-Status-Neuberechnung

Wenn sich der Status eines Unter-Termins ändert (entweder über den Drawer oder die API), wird der Status des Eltern-Termins automatisch anhand der kombinierten Status aller Unter-Termine neu berechnet. Die vollständige Status-Matrix und Details zur Audit-Protokollierung sind in [Status-Neuberechnung & Audit-Log](Status-Recalculation.de.md) dokumentiert.

## API-Endpunkte

| Methode | URL | Beschreibung                                     |
|---------|-----|--------------------------------------------------|
| `GET` | `/admin/api/sub-appointments?appointmentId=X` | Unter-Termine eines Termins auflisten            |
| `GET` | `/admin/api/sub-appointments/{id}` | Einzelnen Unter-Termin abrufen                   |
| `GET` | `/admin/api/sub-appointments/defaults` | Intelligente Vorgabewerte fur neuen Unter-Termin |
| `POST` | `/admin/api/sub-appointments` | Unter-Termin erstellen                           |
| `PUT` | `/admin/api/sub-appointments/{id}` | Unter-Termin aktualisieren                       |
| `DELETE` | `/admin/api/sub-appointments/{id}` | Unter-Termin löschen                             |
| `PATCH` | `/admin/api/sub-appointments/{id}/status` | Nur Status andern                                |
| `PUT` | `/admin/api/sub-appointments/reorder` | Per Drag & Drop neu anordnen                     |
| `GET` | `/admin/api/sub-appointments/check-collision` | Ressourcen-Zeitkonflikt prufen                   |

## Datenbank-Tabelle

| Tabelle | Beschreibung |
|---------|--------------|
| `app_sub_appointments` | Unter-Termin-Datensatze mit FK zum Eltern-Termin und zur Ressource |

### Spalten

| Spalte | Typ | Beschreibung                     |
|--------|-----|----------------------------------|
| `id` | INT (AI) | Primarschlüssel                  |
| `appointment_id` | UUID | Fremdschlüssel zum Eltern-Termin |
| `resource_id` | INT | Fremdschlüssel zur Ressource     |
| `start` | DATETIME | Startzeit                        |
| `end` | DATETIME | Endzeit                          |
| `status` | VARCHAR(32) | Aktueller Status-Schlüssel       |
| `sort_order` | INT | Anzeigereihenfolge               |
| `notes` | TEXT | Optionale Notizen                |
| `created` | DATETIME | Erstellungszeitstempel           |
| `changed` | DATETIME | Letzter Änderungszeitstempel     |
