# Konfigurierbare Termin-Typen

Das Sulu Appointment Bundle bietet eine flexible Möglichkeit, Termin-Typen über YAML-Konfigurationen zu definieren und zu verwalten. Dabei wird das `SuluAdminExtrasBundle` für die Bereitstellung von Farbpaletten genutzt.

![Appointment Types](img/appointment_types.de.png)

## Termin-Typen definieren

Termin-Typen werden global für das Bundle konfiguriert, idealerweise in der `config/packages/sulu_appointment.yaml` deines Projekts (bzw. standardmäßig über die Extension des Bundles ausgeliefert).

Jeder Typ wird mit einem Übersetzungsschlüssel und einem zugehörigen Farb-Hexcode definiert.

```yaml
sulu_admin_extras:
    color_palettes:
        appointment_types:
            default:      { color: '#8e9eab', name: 'sulu_appointment.appointment_types.default' }
            checkup:      { color: '#10b981', name: 'sulu_appointment.appointment_types.checkup' }
            treatment:    { color: '#3b82f6', name: 'sulu_appointment.appointment_types.treatment' }
            consultation: { color: '#8b5cf6', name: 'sulu_appointment.appointment_types.consultation' }
            emergency:    { color: '#ef4444', name: 'sulu_appointment.appointment_types.emergency' }
            followup:     { color: '#f59e0b', name: 'sulu_appointment.appointment_types.followup' }
            surgery:      { color: '#78716c', name: 'sulu_appointment.appointment_types.surgery' }
            vaccination:  { color: '#06b6d4', name: 'sulu_appointment.appointment_types.vaccination' }
```

## Admin-UI Integration

In der Administrationsoberfläche wird der Termin-Typ über das Feld vom Typ `color_select` ausgewählt (bereitgestellt durch das `SuluAdminExtrasBundle`). Dies zeigt ein Dropdown-Menü an, das den übersetzten Namen sowie den konfigurierten Farbpunkt visualisiert.

## Termin-Titel Generierung

Wird ein Termin gespeichert oder aktualisiert, generiert das System automatisch einen lesbaren Titel. Dieser Titel kombiniert den übersetzten Namen des gewählten Termin-Typs mit dem vollständigen Namen des verknüpften Kontakts (oder dem manuell eingegebenen Kundennamen).

Beispiel: `Beratung - Max Mustermann`

Dadurch ist in den Kalender- und Listenansichten sofort ersichtlich, um welche Art von Termin es sich handelt und mit wem dieser stattfindet, ohne die Details öffnen zu müssen.
