# Ressourcen

## Übersicht

Ressourcen repräsentieren die Einheiten, denen Termine zugeordnet werden. Typische Ressourcen sind Ärzte, Räume oder medizinische Geräte. Jede Ressource hat einen **Typ**, eine **Farbe** (für den Kalender) und optionale **Metadaten** für typspezifische Informationen.

## Ressourcen-Typen

Das Bundle bietet drei eingebaute Ressourcen-Typen:

| Typ | Icon | Beschreibung |
|-----|------|-------------|
| `doctor` | 👨‍⚕️ | Person (Arzt, Therapeut, Friseur, etc.) |
| `room` | 🏠 | Physischer Ort (Behandlungsraum, Büro, etc.) |
| `device` | 🔧 | Gerät (Röntgen, Ultraschall, Spezial-Stuhl, etc.) |

## Ressourcen-Metadaten

Jede Ressource kann zusätzliche typspezifische Informationen als JSON-Metadaten speichern. Das ermöglicht flexible Konfiguration ohne Datenbankschema-Änderungen.

### Beispiel-Metadaten nach Typ

**Arzt:**
```json
{
    "specialization": "Zahnarzt",
    "maxParallel": 1,
    "qualifications": ["Implantologie", "Kieferorthopädie"]
}
```

**Raum:**
```json
{
    "capacity": 5,
    "equipment": ["Röntgen", "Ultraschall"],
    "floor": "2. OG",
    "accessible": true
}
```

**Gerät:**
```json
{
    "manufacturer": "Siemens",
    "model": "XR-500",
    "nextMaintenance": "2026-03-15",
    "serialNumber": "SN-12345"
}
```

## Kollisionsprüfung

Wenn eine Ressource einem Termin zugeordnet wird, prüft das System auf Konflikte. Eine Ressource kann nicht für überlappende Zeiträume doppelt gebucht werden. Bei Ärzten mit `maxParallel > 1` sind bis zum konfigurierten Limit parallele Termine erlaubt.

## Admin-Oberfläche

Ressourcen werden unter **Admin → Termine → Ressourcen** verwaltet.

Beim Erstellen einer Ressource:
1. **Typ** wählen (Arzt, Raum, Gerät)
2. **Titel** eingeben (z.B. "Dr. Müller", "Behandlungsraum A")
3. **Farbe** für die Kalenderdarstellung wählen
4. Optional **Metadaten** für typspezifische Details hinzufügen

Die Ressourcen-Farbe hat im Kalender Vorrang vor der Status-Farbe. Wenn keine Ressource zugewiesen ist, wird der Termin in seiner Status-Farbe angezeigt.

## API-Endpunkte

| Methode | URL | Beschreibung |
|---------|-----|-------------|
| `GET` | `/admin/api/appointment-resources` | Alle Ressourcen auflisten |
| `GET` | `/admin/api/appointment-resources/{id}` | Einzelne Ressource abrufen |
| `POST` | `/admin/api/appointment-resources` | Ressource erstellen |
| `PUT` | `/admin/api/appointment-resources/{id}` | Ressource aktualisieren |
| `DELETE` | `/admin/api/appointment-resources/{id}` | Ressource löschen |