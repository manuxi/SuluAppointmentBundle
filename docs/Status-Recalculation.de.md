# Bidirektionale Status-Kaskade & Audit-Log

## Übersicht

Der `AppointmentStatusSubscriber` kaskadiert Statusänderungen **bidirektional** zwischen Hauptterminen und Unterterminen. Wenn sich der Status eines Haupttermins ändert, werden die betroffenen Untertermine automatisch aktualisiert. Umgekehrt wird der Status des Haupttermins neu berechnet, wenn sich der Status eines Untertermins ändert. Jede kaskadierte Änderung wird in der Tabelle `app_appointment_status_log` für Audit-Zwecke protokolliert.

## Kaskade: Haupttermin → Untertermine

Wenn der Status eines Haupttermins (über die Admin-Oberfläche oder API) geändert wird, werden die Untertermine nach folgenden Regeln automatisch aktualisiert:

| Neuer Haupttermin-Status | Auswirkung auf Untertermine |
|--------------------------|----------------------------|
| `completed` | Alle Untertermine, die noch nicht `completed` sind, werden auf `completed` gesetzt, außer abgesagten: Sie bleiben `cancelled` und halten ihren Zeitraum frei |
| `cancelled` | Alle Untertermine, die noch nicht `cancelled` sind, werden auf `cancelled` gesetzt |
| `did_not_show` | Alle Untertermine, die noch nicht `cancelled` sind, werden auf `cancelled` gesetzt |
| `scheduled` | Alle Untertermine, die noch nicht `scheduled` sind, werden auf `scheduled` zurückgesetzt |
| `arrived` | Nur Untertermine, die noch `scheduled` sind, werden auf `waiting` gesetzt |

### Ablaufdiagramm: Haupttermin → Untertermine

```
                         +-- completed ----> alle Subs → completed (wenn nicht schon completed; abgesagte bleiben abgesagt)
                         |
Haupttermin-             +-- cancelled ----> alle Subs → cancelled (wenn nicht schon cancelled)
Statusänderung      -----|
                         +-- did_not_show -> alle Subs → cancelled (wenn nicht schon cancelled)
                         |
                         +-- scheduled ----> alle Subs → scheduled (wenn nicht schon scheduled)
                         |
                         +-- arrived ------> nur Subs mit Status "scheduled" → waiting
```

Ein Status, den der Nutzer gesetzt hat, wird nach seiner eigenen Kaskade nicht neu berechnet: Die Untertermine folgen dem Haupttermin, nicht umgekehrt. Wird ein Termin auf `did_not_show` gesetzt, werden seine Untertermine abgesagt, und der Termin bleibt `did_not_show` (vor 1.0.5 machte die Neuberechnung sofort `cancelled` daraus). Jeder Untertermin, den die Kaskade ändert, bekommt genau einen Log-Eintrag.

## Kaskade: Untertermin → Haupttermin

Wenn sich der Status eines Untertermins ändert, wird der Status des Haupttermins automatisch neu berechnet. Die Regeln werden in folgender Reihenfolge ausgewertet:

| Bedingung | Resultierender Haupttermin-Status |
|-----------|----------------------------------|
| Alle Untertermine sind `completed` | `completed` |
| Alle Untertermine sind `cancelled` | `cancelled` |
| Alle nicht-abgesagten Untertermine sind `completed` | `completed` |
| Irgendein Untertermin ist `waiting`, `in_treatment` oder `paused` | `arrived` |
| Andernfalls (z.B. alle `scheduled`, oder Mix aus `scheduled` und `completed` ohne aktive) | `scheduled` |

Die Neuberechnung erlaubt Übergänge in beide Richtungen. Wenn beispielsweise der einzige aktive Untertermin auf `scheduled` zurückgesetzt wird, kehrt auch der Haupttermin zu `scheduled` zurück.

### Ablaufdiagramm: Untertermin → Haupttermin

```
                    +-- alle completed ---> completed
                    |
                    +-- alle cancelled ---> cancelled
                    |
Untertermin-        +-- alle nicht-abgesagten
Statusänderung  ----|   completed ---------> completed
                    |
                    +-- irgendein waiting/
                    |   in_treatment/ -----> arrived
                    |   paused
                    |
                    +-- andernfalls -------> scheduled
```

## Rekursionsschutz

Da Statusänderungen in beide Richtungen kaskadiert werden, besteht die Gefahr von Endlosschleifen (z.B. Haupttermin ändert Untertermin, Untertermin-Änderung löst Neuberechnung des Haupttermins aus, usw.). Der `AppointmentStatusSubscriber` verwendet ein `$cascading`-Flag, um dies zu verhindern:

1. Beim Beginn einer Kaskade wird `$cascading = true` gesetzt.
2. Solange `$cascading` aktiv ist, werden keine weiteren Kaskadierungen ausgelöst.
3. Nach Abschluss der Kaskade wird `$cascading = false` zurückgesetzt.

Dies stellt sicher, dass jede Statusänderung genau eine Kaskadierungsstufe auslöst, nicht mehr.

## AppointmentStatusSubscriber

Der `AppointmentStatusSubscriber` ist ein Doctrine Event Listener, der die bidirektionale Statuskaskadierung und -protokollierung übernimmt. Er lauscht auf drei Doctrine Lifecycle Events:

| Event | Zweck |
|-------|-------|
| `prePersist` | Erfasst den initialen Status bei der Erstellung einer neuen Entität |
| `preUpdate` | Erkennt Statusfeld-Änderungen an bestehenden Entitäten und löst Kaskadierung aus |
| `postFlush` | Schreibt Statusänderungs-Logs in die Datenbank nach Abschluss des Flush |

### Überwachte Entitäten

Der Subscriber überwacht zwei Entitäts-Typen:

- **SubAppointment**: Bei einer Statusänderung eines Untertermins wird die Änderung protokolliert und der Haupttermin-Status über `Appointment::recalculateStatus()` neu berechnet (Kaskade aufwärts)
- **AppointmentDimensionContent**: Bei einer Statusänderung des Haupttermins wird die Änderung protokolliert und die Untertermine werden entsprechend aktualisiert (Kaskade abwärts)

### Implementierungsdetails

Der Subscriber verwendet einzelne `doctrine.event_listener`-Tags anstelle des veralteten `doctrine.event_subscriber`-Tags (entfernt in doctrine-bundle 2.18+). Dies stellt die Kompatibilität mit aktuellen und zukünftigen Versionen des DoctrineBundle sicher.

Statusänderungen werden während `prePersist` und `preUpdate` gesammelt und dann gebündelt während `postFlush` geschrieben, um verschachtelte Flush-Operationen zu vermeiden. Jede durch die Kaskade ausgelöste Statusänderung erzeugt ebenfalls einen eigenen Log-Eintrag.

## Status-Log-Tabelle

| Tabelle | Beschreibung |
|---------|-------------|
| `app_appointment_status_log` | Audit-Trail aller Statusänderungen (manuell und kaskadiert) |

### Spalten

| Spalte | Typ | Beschreibung |
|--------|-----|-------------|
| `id` | INT (AI) | Primärschlüssel |
| `appointment_id` | UUID | Referenz zum Haupttermin |
| `sub_appointment_id` | INT (nullable) | Referenz zum Untertermin (null bei Haupttermin-Änderungen) |
| `old_status` | VARCHAR(32) | Vorheriger Status-Schlüssel |
| `new_status` | VARCHAR(32) | Neuer Status-Schlüssel |
| `user_id` | INT (nullable) | ID des Benutzers, der die Änderung ausgelöst hat |
| `user_name` | VARCHAR(255) (nullable) | Name des Benutzers, der die Änderung ausgelöst hat |
| `created` | DATETIME | Zeitstempel der Statusänderung |

Kaskadierte Änderungen (z.B. wenn ein Haupttermin auf `completed` gesetzt wird und dadurch alle Untertermine ebenfalls `completed` werden) erzeugen jeweils eigene Log-Einträge mit demselben Zeitstempel und Benutzer.
