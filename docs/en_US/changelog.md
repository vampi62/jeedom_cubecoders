# Cubecoders plugin changelog

>**IMPORTANT**
>
>If there is no information about the update, it means that the update only involves documentation, translations, or text.

# 12/08/2026 (beta)

>**IMPORTANT**
>
>Each game server instance becomes a separate piece of equipment, created through synchronization with the AMP server. The update removes the old instance commands from the server equipment (`start-<id>`, `status-<id>`...) : Update the scenarios that use them with the commands for the new instance devices.

- Two types of devices, based on the Snapmaker plugin model: **AMP server** (added from the plugin page) and **instance** (created by synchronization)
- automatic synchronization (server option) or manual synchronization (button on the plugin page, server command); instances from a deleted server are reassigned to the recreated server
- A single call to the AMP panel refreshes the server and all its instances; all AMP targets are taken into account (not just the first one)
- new instance commands: status (text), active instance, CPU load, memory, players
- one widget per type (server/instance) built from common fragments; commands suggested based on the instance's status; confirmation before shutdown and forced shutdown
- Starting a stopped instance in AMP via the controller
- The AMP session is no longer saved in the device configuration (it is no longer saved with each refresh)
- Translations: All text is processed through the Jeedom system, including command names and messages
- Removal of pause/resume commands: The Pause method does not exist in the AMP API
- Jeedom 4.4 or later

# 20/04/2024

- plugin release
