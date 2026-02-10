# Einstellungen

## Übersicht

Kalender- und Anzeige-Einstellungen können im Sulu-Admin-Panel unter **Termine → Einstellungen** konfiguriert werden.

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

Zeigt den Ressourcen-Typ (Arzt, Raum, Gerät) als zusätzliche Info im Kalender-Event. Nur sichtbar, wenn dem Termin eine Ressource zugewiesen ist.

## Arbeitswoche (Geschäftszeiten)

Konfiguriere Vormittags- und Nachmittags-Zeitfenster pro Wochentag. Diese werden als hervorgehobene Bereiche in der Wochen-/Tagesansicht dargestellt. Zeiten außerhalb der Geschäftszeiten haben einen grauen Hintergrund.

Jeder Tag hat vier Zeitfelder:
- Vormittag Start / Vormittag Ende
- Nachmittag Start / Nachmittag Ende

Felder leer lassen, um einen Tag als arbeitsfrei zu markieren (z.B. Wochenenden).

## Visuelle Einstellungen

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

**Hinweis:** Ressourcen-Farben haben Vorrang vor Status-Farben. Wenn eine Ressource mit eigener Farbe zugewiesen ist, wird diese stattdessen verwendet.