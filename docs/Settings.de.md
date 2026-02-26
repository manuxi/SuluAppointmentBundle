# Einstellungen

## Übersicht

Kalender- und Anzeige-Einstellungen können im Sulu-Admin-Panel unter **Termine → Einstellungen** konfiguriert werden.

![Settings Basic](img/settings_basic.de.png)

## Kalender Grundlagen

| Einstellung | Beschreibung | Standard |
|-------------|-------------|---------|
| **Wochenstart** | Erster Tag der Woche (Sonntag oder Montag) | Montag |
| **Kalenderwochen anzeigen** | Wochennummern anzeigen | Aus |
| **Wochenenden anzeigen** | Samstag und Sonntag einblenden | An |
| **Slot-Startzeit** | Früheste sichtbare Uhrzeit in Wochen-/Tagesansicht | 06:00 |
| **Slot-Endzeit** | Späteste sichtbare Uhrzeit in Wochen-/Tagesansicht | 22:00 |

## Termine

| Einstellung | Beschreibung | Standard |
|-------------|-------------|---------|
| **Max. pro Tag** | Termine pro Tag bevor "+X mehr" erscheint | 3 |
| **Uhrzeit anzeigen** | Start-/Endzeit anzeigen | An |
| **Ressourcen-Typ anzeigen** | Typ der zugewiesenen Ressource anzeigen | Aus |
| **Kalender auf Terminzeitraum begrenzen** | Kalender-Navigation auf Zeiträume mit Terminen beschränken | Aus |

### "Kalender auf Terminzeitraum begrenzen"

Wenn aktiviert, können Nutzer nicht in leere Monate/Wochen scrollen. Sinnvoll für begrenzte Kurspläne. Für allgemeine Terminplanung, bei der in die Zukunft geplant werden muss, **deaktiviert** lassen.

### "Ressourcen-Typ anzeigen"

Zeigt den Ressourcen-Typ (Arzt, Raum, Gerät, etc.) als zusätzliche Info im Kalender-Event. Natürlich nur sichtbar, wenn dem Termin eine Ressource zugewiesen ist.

## Visuelle Einstellungen

![Visual settings](img/settings_visual.de.png)

### Darstellungsmodus

| Modus | Beschreibung |
|-------|-------------|
| **Automatisch** | Punkte in der Monatsansicht, Standard-Blöcke in Wochen-/Tagesansicht |
| **Block** | Gefüllte farbige Blöcke in allen Ansichten |
| **Umrandung** | Halbtransparenter Hintergrund mit farbiger linker Umrandung (modernes Design) |

### Status-Farben

Jeder Termin-Status hat eine eigene konfigurierbare Farbe:

| Status | Standard-Farbe | Beschreibung |
|--------|---------------|-------------|
| Geplant | Blau (#2196f3) | Neu erstellter Termin |
| Bestätigt | Grün (#4caf50) | Termin vom Patienten/Klienten bestätigt |
| Eingetroffen | Orange (#ff9800) | Patient/Klient ist eingetroffen |
| Abgesagt | Rot (#f44336) | Termin wurde abgesagt |
| Abgeschlossen | Grau (#9e9e9e) | Termin beendet |

**Hinweis:** Ressourcen-Farben können Vorrang vor Status-Farben haben, wenn die Option Kalenderfarben auf "Ressourcen-Farben" eingestellt ist.

## Arbeitszeiten

![Business Hours](img/business_hours.de.png)

## Arbeitszeiten

Konfigurieren von Vormittags- und Nachmittags-Zeitfenster pro Wochentag (oder durchgehend, falls Pause ausgeschaltet).

Jeder Tag hat vier Zeitfelder:
- Vormittag Start / Vormittag Ende
- Nachmittag Start / Nachmittag Ende

Tage können mit dem Schalter als arbeitsfrei markiert werden (z.B. Wochenenden).

## Verhalten bei Feiertagen / Ferien

Sie können konfigurieren, wie gesetzliche Feiertage und Betriebsferien im Kalender angezeigt werden und wie sie sich bei Klicks verhalten:

| Einstellung | Beschreibung                                                                   | Standard |
|-------------|--------------------------------------------------------------------------------|---------|
| **Ferien & Feiertage hervorheben** | Zeigt arbeitsfreie Tage mit einem farbigen Hintergrund im Kalender an          | An |
| **Farbe** | Die Farbe für die Feiertags-Hintergrundmarkierung                              | Hellrosa |
| **Buchungsregel** | Was passiert, wenn man auf einen Feiertag klickt, um einen Termin zu erstellen | Warnung |

**Verfügbare Buchungsregeln:**
- `Erlauben`: Deaktiviert alle Warnungen. Der Termin kann reibungslos angelegt werden.
- `Warnung`: Ein Sulu-Bestätigungsdialog warnt den Benutzer, dass der gewählte Tag ein Feiertag/Wochenende ist, und fragt nach Bestätigung.
- `Untersagen`: Eine Buchung wird strikt blockiert. Der Klick wird ohne Meldung ignoriert.