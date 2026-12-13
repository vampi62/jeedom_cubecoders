# Cubecoders plugin

This plugin connects Jeedom to the **AMP** panel from CubeCoders (https://cubecoders.com/AMP) to monitor and control the game server instances it manages.

The plugin uses two types of devices:

- **AMP Server**: the control panel (ADS controller). It connects to AMP, lists the instances, and updates their status. This is the only piece of equipment you need to set up yourself.
- **Instance**: A game server managed by AMP (Minecraft, Valheim, etc.). It is created through synchronization with the AMP server.

## 1. Plugin Setup

In the *Features* section of the plugin's configuration page, select the refresh rate: `cron` (every minute) or `cron5` (every 5 minutes). Only one of the two can be active. A single call to the AMP panel updates the server and all its instances.

## 2. AMP Account

Create a dedicated Jeedom account on AMP. It must be able to list the instances, connect to them, and start or stop their applications.

![AMP Rights](capture/droitsAMP.PNG)

## 3. Add an AMP server

Click **Add an AMP server**, then enter the following:

- the IP address or domain name of the control panel (without `http://` or `https://`) ;
- the port, whether it's 80 or 443;
- the protocol (http or https);
- the username and password for the AMP account.

![Object Configuration](capture/configObjet.PNG)

The **Automatic Synchronization** option (enabled by default) creates the equipment for each new instance with every refresh. If it is disabled, create the instances using the **Synchronize Instances** button on the plugin page or the *Synchronize Instances* command on the server.

## 4. The authorities

Each instance becomes a device, placed in the same object as its server. You can rename, move, hide, or disable it: synchronization never recreates an existing device, even if it is disabled.

- Deleting a device from an instance has no effect in AMP. If automatic synchronization is active, the device is recreated during the next refresh.
- If the AMP server is deleted and then recreated in Jeedom, its instances are linked to the new server during synchronization (history is preserved).
- An instance that no longer exists in AMP changes to the *Not found on the AMP server* status.

### Commands

| Equipment | Information commands | Action commands |
| --- | --- | --- |
| AMP Server | Status (OK / NOK), Message, Number of instances, Running instances | Refresh, Synchronize instances |
| Instance | Status (AMP code), Status (text), Active instance, Module, CPU load, Memory used / maximum, Connected players / maximum, Status, Message | Refresh, Start, Stop, Restart, Kill |

Start, Stop, Restart, and Kill affect the instance's application (the game server). If the instance itself is stopped in AMP, **Start** causes the controller to start it.

The *Status* command uses the AMP codes: 0 stopped, 10 starting, 20 started, 30 restarting, 40 stopping, 45 entering standby, 50 in standby, 100 failed, -1 unknown.

The message (result of the last command, connection error, etc.) remains displayed for at least one minute, then is cleared on the next refresh. The *Status* command retains the result of the last operation.

## 5. Widgets

- **AMP Server**: connection status, number of running instances, synchronization button, and a table listing the instances and their commands.
- **Instance**: status, server, available commands based on status, and resources (CPU, memory, players) while the instance is running.

Stopping and forced stopping (Kill) require confirmation.
