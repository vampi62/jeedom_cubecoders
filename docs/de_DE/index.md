# Cubecoders-Plugin

Dieses Plugin verbindet Jeedom mit dem **AMP**-Panel von CubeCoders (https://cubecoders.com/AMP) zur Überwachung und Steuerung der von ihm verwalteten Spielserver-Instanzen.

Das Plugin verwendet zwei Arten von Geräten:

- **AMP-Server**: das Panel (ADS-Controller). Es stellt eine Verbindung zu AMP her, listet die Instanzen auf und aktualisiert deren Status. Dies ist das einzige Gerät, das Sie selbst einrichten müssen.
- **Instanz**: Ein von AMP verwalteter Spielserver (Minecraft, Valheim...). Er wird durch die Synchronisierung des AMP-Servers erstellt.

## 1. Konfiguration des Plugins

Wählen Sie im Abschnitt *Funktionen* auf der Konfigurationsseite des Plugins die Aktualisierungsrate aus: `cron` (jede Minute) oder `cron5` (alle 5 Minuten). Es kann jeweils nur eine der beiden aktiv sein. Ein einziger Aufruf des AMP-Panels aktualisiert den Server und alle seine Instanzen.

## 2. AMP-Konto

Erstellen Sie auf AMP ein Konto speziell für Jeedom. Es muss in der Lage sein, die Instanzen aufzulisten, sich mit ihnen zu verbinden und deren Anwendung zu starten oder zu beenden.

![AMP-Rechte](capture/droitsAMP.PNG)

## 3. Einen AMP-Server hinzufügen

Klicken Sie auf **AMP-Server hinzufügen** und geben Sie dann Folgendes ein:

- die IP-Adresse oder der Domainname des Panels (ohne `http://` noch `https://`) ;
- der Port, egal ob es sich um 80 oder 443 handelt;
- das Protokoll (http oder https);
- Benutzername und Passwort des AMP-Kontos.

![Objektkonfiguration](capture/configObjet.PNG)

Die Option **Automatische Synchronisierung** (standardmäßig aktiviert) legt bei jeder Aktualisierung die Gerätekonfiguration für jede neue Instanz an. Ist diese Option deaktiviert, erstellen Sie die Instanzen über die Schaltfläche **Instanzen synchronisieren** auf der Plugin-Seite oder über den Befehl *Instanzen synchronisieren* auf dem Server.

## 4. Die Instanzen

Jede Instanz wird zu einem Gerät, das im selben Objekt wie sein Server platziert wird. Sie können es umbenennen, verschieben, ausblenden oder deaktivieren: Bei der Synchronisierung wird ein bereits vorhandenes Gerät – selbst wenn es deaktiviert ist – niemals neu erstellt.

- Das Löschen eines Geräts aus einer Instanz hat in AMP keine Auswirkungen. Wenn die automatische Synchronisierung aktiviert ist, wird das Gerät bei der nächsten Aktualisierung neu erstellt.
- Wird der AMP-Server in Jeedom gelöscht und anschließend neu angelegt, werden seine Instanzen bei der Synchronisierung dem neuen Server zugeordnet (Verlaufsdaten bleiben erhalten).
- Eine Instanz, die in AMP nicht mehr existiert, wechselt in den Status *Auf dem AMP-Server nicht gefunden*.

### Steuerungen

| Ausstattung | Informationsbefehle | Aktionsbefehle |
| --- | --- | --- |
| AMP-Server | Status (OK / NOK), Meldung, Anzahl der Instanzen, Gestartete Instanzen | Aktualisieren, Instanzen synchronisieren |
| Instanz | Status (AMP-Code), Status (Text), Aktive Instanz, Modul, CPU-Auslastung, Speicherverbrauch / Maximum, Verbundene Spieler / Maximum, Status, Meldung | Aktualisieren, Starten, Beenden, Neustart, Beenden |

„Starten“, „Beenden“, „Neustart“ und „Beenden“ wirken sich auf die Anwendung der Instanz (den Spielserver) aus. Wenn die Instanz selbst in AMP beendet wurde, wird sie durch den Befehl **„Starten“** vom Controller neu gestartet.

Der Befehl *Status* verwendet die AMP-Codes: 0 gestoppt, 10 Start, 20 gestartet, 30 Neustart, 40 Stopp läuft, 45 Standby-Modus, 50 im Standby-Modus, 100 fehlgeschlagen, -1 unbekannt.

Die Meldung (Ergebnis des letzten Befehls, Verbindungsfehler...) bleibt mindestens eine Minute lang angezeigt und wird dann bei der nächsten Aktualisierung gelöscht. Der Befehl *Status* speichert das Ergebnis des letzten Vorgangs.

## 5. Widgets

- **AMP-Server**: Verbindungsstatus, Anzahl der gestarteten Instanzen, Synchronisierungsschaltfläche und Tabelle der Instanzen mit ihren Befehlen.
- **Instanz**: Status, Server, je nach Status verfügbare Befehle und Ressourcen (CPU, Arbeitsspeicher, Spieler), während die Instanz läuft.

Das Beenden und das erzwungene Beenden (Kill) erfordern eine Bestätigung.
