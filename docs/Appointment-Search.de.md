# Termin-Suche (Availability Wizard)

## Übersicht

Die Termin-Suche (Availability Wizard) ist eine intelligente Funktion zur automatischen Ermittlung verfügbarer Zeitfenster. Sie unterstützt Mitarbeiter bei der schnellen und überschneidungsfreien Planung von Terminen, indem sie automatisch den nächsten freien Slot vorschlägt.

![Availability Wizard](img/availability_wizard.de.png)

## Funktionen

- **Kollisionsprüfung**: Warnung vor Doppelbuchungen für dieselbe Ressource (Arzt, Raum, Gerät) im selben Zeitraum. Der Wizard findet automatisch alternative freie Zeiten.
- **Berücksichtigung von Geschäftszeiten**: Die Suche greift auf die in den Kalender-Einstellungen konfigurierten Arbeitszeiten (**Einstellungen > Arbeitswoche**) zurück.
- **Tagesfilterung**: Tage ohne konfigurierte Arbeitszeiten (z.B. Wochenenden) werden automatisch bei der Suche nach Terminen übersprungen und sind im Datums-Picker nicht auswählbar.
- **Automatischer Zeitvorschlag (Next Available Slot)**: Das System berechnet automatisch das nächste verfügbare Zeitfenster, unter Berücksichtigung von bestehenden Terminen, Unter-Terminen und der gewählten Ressource. 

## Validierungs-UI

Zur besseren Benutzerführung bei manuellen Anpassungen der Start- und Endzeiten bietet die Oberfläche direkte Validierungen:
- **Fehlerhervorhebung im Formular**: Sollte eine ungültige Zeitauswahl getroffen werden (z.B. Endzeit vor Startzeit), wird das betroffene Feld rot hervorgehoben.
- **Echtzeit-Feedback**: Validierung ohne Neuladen der Seite durch Frontend-/Backend-Integration.
- **Layout-Stabilität**: Fehlermeldungen werden über reservierte Text-Container eingeblendet, ohne das Layout anderer Formularfelder zu zerschießen.

## Bulk-Aktionen (Listenansicht)

Für einen effizienteren Workflow in der Listenansicht bietet das Bundle Bulk-Aktionen an:
- **Als "Eingetroffen" markieren**: Mehrere ausgewählte Termine können gleichzeitig aktualisiert werden, was besonders für den Empfangsbereich am Morgen nützlich ist.

## Übersetzung (Translations)

Alle Formulare, Validierungs-Meldungen und Benutzeroberflächen der Termin-Suche und Formulare sind vollständig mehrsprachig (Deutsch/Englisch) in der Datei `admin.de.yaml` bzw. `admin.en.yaml` abgebildet.
