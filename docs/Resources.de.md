# Ressourcen

## Ubersicht

Ressourcen repräsentieren die Einheiten, denen Termine und Unter-Termine zugewiesen werden. Typische Ressourcen sind Ärzte, Räume oder medizinische Gerate. 
Ressourcen sind als **ContentRichEntities** mit dem Sulu-DimensionContent-Muster implementiert, das mehrsprachige Unterstützung fur Titel, Beschreibung und Bild bietet. Jede Ressource tragt zudem sprachunabhängige Eigenschaften wie Typ, Farbe, Icon und Kapazität.

![Resources List](img/resources_list.de.png)

## Konzept

```
Ressource (ContentRichEntity)
  |
  |-- Sprachunabhangige Felder (auf Resource-Entity gespeichert):
  |     type, color, icon, active, isDefault, capacity, building, features
  |
  +-- DimensionContent (pro Sprache + Stage):
        title, description, image
```

Das DimensionContent-Muster trennt übersetzbare Inhalte von strukturellen Daten. Beim Bearbeiten einer Ressource im Admin ermöglicht ein Sprachwechsler die unabhängige Verwaltung von Ubersetzungen.

## Ressourcen-Typen

Ressourcen-Typen sind uber die Bundle-Konfiguration anpassbar. Die Standard-Typen sind:

| Typ | Schlüssel | Beschreibung                                            |
|-----|-----------|---------------------------------------------------------|
| Arzt | `doctor`  | Person (Arzt, Therapeut, Friseur, etc.)                 |
| Raum | `room`    | Physischer Ort (Behandlungsraum, Büro, etc.)            |
| Gerat | `device`  | Ausstattung (Röntgen, Ultraschall, Spezial-Stuhl, etc.) |

Die Typen werden zur Laufzeit durch den `ResourceTypeFormMetadataVisitor` in das Ressourcen-Detailformular injiziert. Um die verfügbaren Typen anzupassen, kann die Bundle-Konfiguration überschrieben werden:

```yaml
sulu_appointment:
    resource_types:
        - doctor
        - room
        - device
        - vehicle
```

## Felder

![Resources](img/resources.de.png)

### Sprachunabhängige Felder (Resource-Entity)

| Feld | Typ         | Beschreibung                                            |
|------|-------------|---------------------------------------------------------|
| `type` | Auswahl     | Ressourcen-Typ (doctor, room, device oder eigene)       |
| `color` | Farbwähler  | Anzeigefarbe in Kalender und Listen                     |
| `icon` | Emoji       | Visuelles Icon zur schnellen Identifikation             |
| `active` | Toggle      | Ob die Ressource fur Buchungen verfügbar ist            |
| `isDefault` | Toggle      | Als Standard-Ressource für neue Unter-Termine markieren |
| `capacity` | Zahl        | Maximale Parallelbuchungen                              |
| `building` | Text        | Gebäude- oder Standortreferenz                          |
| `features` | Textbereich | Freitext-Beschreibung von Ausstattung oder Merkmalen    |

### DimensionContent-Felder (Sprachspezifisch)

| Feld | Typ | Beschreibung                                            |
|------|-----|---------------------------------------------------------|
| `title` | Text | Anzeigename der Ressource (z.B. "Dr. Müller", "Raum A") |
| `description` | Textbereich | Detaillierte Beschreibung der Ressource                 |
| `image` | Medien-Auswahl | Repräsentatives Bild (z.B. Foto von Arzt oder Raum)     |

## Standard-Ressource

Eine Ressource kann durch Aktivieren des `isDefault`-Toggles als **Standard** markiert werden. Die Standard-Ressource wird beim Erstellen eines neuen Unter-Termins automatisch vorausgewählt. Falls bereits eine andere Ressource als Standard markiert ist, wird die vorherige Markierung automatisch entfernt.

## Admin-Oberfläche

Ressourcen werden unter **Admin > Termine > Ressourcen** verwaltet.

Die Listenansicht zeigt alle Ressourcen mit Typ, Farbe, Icon, Titel und Aktiv-Status. Ein Klick auf eine Ressource öffnet das Detailformular mit einem **Sprachwechsler** zur Verwaltung der Ubersetzungen.

### Detailformular-Bereiche

1. **Allgemein**: Typ (Auswahl), Farbe (Wähler), Icon (Emoji), Aktiv (Toggle), Standard (Toggle)
2. **Details**: Kapazität (Zahl), Gebäude (Text), Ausstattung (Textbereich)
3. **Inhalt** (sprachspezifisch): Titel (Text), Beschreibung (Textbereich), Bild (Medien-Auswahl)

## API-Endpunkte

| Methode | URL | Beschreibung               |
|---------|-----|----------------------------|
| `GET` | `/admin/api/appointment-resources` | Alle Ressourcen auflisten  |
| `GET` | `/admin/api/appointment-resources/{id}` | Einzelne Ressource abrufen |
| `POST` | `/admin/api/appointment-resources` | Ressource erstellen        |
| `PUT` | `/admin/api/appointment-resources/{id}` | Ressource aktualisieren    |
| `DELETE` | `/admin/api/appointment-resources/{id}` | Ressource löschen          |
| `GET` | `/admin/api/appointment-resources/{id}/versions` | Versionshistorie abrufen   |

Alle Endpunkte, die Ressourcen-Daten zurückgeben, akzeptieren einen `locale`-Query-Parameter (z.B. `?locale=de`). Die Antwort kombiniert sprachunabhängige Felder mit dem DimensionContent der angeforderten Sprache.

## Datenbank-Tabellen

### `app_appointment_resources`

Speichert sprachunabhängige Ressourcen-Daten.

| Spalte | Typ | Beschreibung                                    |
|--------|-----|-------------------------------------------------|
| `id` | UUID | Primarschlüssel                                 |
| `type` | VARCHAR(32) | Ressourcen-Typ-Schlüssel (doctor, room, device) |
| `color` | VARCHAR(16) | Hex-Farbcode                                    |
| `icon` | VARCHAR(16) | Emoji-Icon                                      |
| `active` | BOOLEAN | Ob die Ressource verfugbar ist                  |
| `is_default` | BOOLEAN | Ob dies die Standard-Ressource ist              |
| `capacity` | INT | Maximale Parallelbuchungen                      |
| `building` | VARCHAR(255) | Gebäude- oder Standortreferenz                  |
| `features` | TEXT | Freitext-Ausstattungsbeschreibung               |
| `created` | DATETIME | Erstellungszeitstempel                          |
| `changed` | DATETIME | Letzter Anderungszeitstempel                    |

### `app_appointment_resource_dimension_contents`

Speichert sprachspezifische Inhalte pro Ressource.

| Spalte | Typ | Beschreibung                     |
|--------|-----|----------------------------------|
| `id` | INT (AI) | Primarschlüssel                  |
| `resource_id` | UUID | Fremdschlüssel zur Ressource     |
| `locale` | VARCHAR(5) | Sprachcode (z.B. "de", "en")     |
| `stage` | VARCHAR(16) | Inhalts-Stage (draft, live)      |
| `title` | VARCHAR(255) | Lokalisierter Ressourcen-Titel   |
| `description` | TEXT | Lokalisierte Beschreibung        |
| `image_id` | INT | Fremdschlüssel zur Medien-Entity |
