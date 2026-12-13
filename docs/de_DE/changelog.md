# Änderungsprotokoll des Cubecoders-Plugins

>**WICHTIG**
>
>Wenn keine Informationen zum Update vorhanden sind, bedeutet dies, dass es sich ausschließlich um eine Aktualisierung der Dokumentation, der Übersetzung oder des Textes handelt.

# 08.12.2026 (Beta)

>**WICHTIG**
>
>Jede Spielserver-Instanz wird zu einem eigenständigen Gerät, das durch die Synchronisierung des AMP-Servers erstellt wird. Durch das Update werden die alten Instanzbefehle aus der Serverausstattung entfernt (`start-<id>`, `status-<id>`...) : Aktualisieren Sie die Szenarien, in denen diese verwendet werden, mit den Befehlen der neuen Instanzgeräte.

- Zwei Arten von Geräten, nach dem Vorbild des Snapmaker-Plugins: **AMP-Server** (über die Plugin-Seite hinzugefügt) und **Instanz** (durch die Synchronisierung erstellt)
- automatische Synchronisierung (Serveroption) oder manuelle Synchronisierung (Schaltfläche auf der Plugin-Seite, Serverbefehl); die Instanzen eines gelöschten Servers werden dem neu erstellten Server zugeordnet
- Ein einziger Aufruf des AMP-Panels aktualisiert den Server und alle seine Instanzen; dabei werden alle AMP-Ziele berücksichtigt (und nicht mehr nur das erste).
- Neue Instanzbefehle: Status als Text, aktive Instanz, CPU-Auslastung, Arbeitsspeicher, Spieler
- ein Widget pro Typ (Server/Instanz), das aus gemeinsamen Fragmenten aufgebaut ist; je nach Status der Instanz vorgeschlagene Befehle; Bestätigung vor dem Herunterfahren und dem erzwungenen Herunterfahren
- Starten einer angehaltenen Instanz in AMP durch den Controller
- Die AMP-Sitzung wird nicht mehr in der Gerätekonfiguration gespeichert (keine Speicherung mehr bei jeder Aktualisierung)
- Übersetzungen: Alle Texte werden über den Jeedom-Mechanismus verarbeitet, einschließlich der Befehlsnamen und Meldungen
- Entfernung der Befehle „Pause“ und „Fortsetzen“: Die Methode „Pause“ existiert in der AMP-API nicht
- Jeedom 4.4 oder höher

# 20/04/2024

- Veröffentlichung des Plugins
