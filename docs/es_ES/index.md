# Plugin de Cubecoders

Este complemento conecta Jeedom con el panel **AMP** de CubeCoders (https://cubecoders.com/AMP) para supervisar y controlar las instancias de los servidores de juegos que gestiona.

El complemento utiliza dos tipos de dispositivos:

- **Servidor AMP**: el panel (controlador ADS). Se conecta a AMP, muestra una lista de las instancias y actualiza su estado. Es el único equipo que hay que crear uno mismo.
- **Instancia**: un servidor de juego gestionado por AMP (Minecraft, Valheim...). Se crea mediante la sincronización del servidor AMP.

## 1. Configuración del complemento

En la sección *Funcionalidades* de la página de configuración del complemento, elige la frecuencia de actualización: `cron` (cada minuto) o `cron5` (cada 5 minutos). Solo puede estar activa una de las dos. Una sola llamada al panel AMP actualiza el servidor y todas sus instancias.

## 2. Cuenta AMP

Crea en AMP una cuenta dedicada a Jeedom. Debe poder mostrar una lista de las instancias, conectarse a ellas e iniciar o detener su aplicación.

![Derechos AMP](capture/droitsAMP.PNG)

## 3. Añadir un servidor AMP

Haz clic en **Añadir un servidor AMP** y, a continuación, introduce:

- la dirección IP o el nombre de dominio del panel (sin `http://` ni `https://`) ;
- el puerto, tanto si es el 80 como el 443;
- el protocolo (http o https);
- el nombre de usuario y la contraseña de la cuenta AMP.

![Configuración del objeto](capture/configObjet.PNG)

La opción **Sincronización automática** (activada por defecto) crea el equipamiento de cada nueva instancia con cada actualización. Si está desactivada, crea las instancias con el botón **Sincronizar instancias** de la página del complemento o con el comando *Sincronizar instancias* del servidor.

## 4. Las instancias

Cada instancia se convierte en un dispositivo, ubicado en el mismo objeto que su servidor. Puedes cambiarle el nombre, moverlo, ocultarlo o desactivarlo: la sincronización nunca vuelve a crear un dispositivo que ya existe, aunque esté desactivado.

- Eliminar un dispositivo de una instancia no tiene ningún efecto en AMP. Si la sincronización automática está activada, el dispositivo se volverá a crear en la siguiente actualización.
- Si se elimina el servidor AMP y luego se vuelve a crear en Jeedom, sus instancias se vinculan al nuevo servidor durante la sincronización (se conservan los historiales).
- Una instancia que ya no existe en AMP pasa al estado *No se encuentra en el servidor AMP*.

### Controles

| Equipamiento | Comandos de información | Comandos de acción |
| --- | --- | --- |
| Servidor AMP | Estado (OK / NOK), Mensaje, Número de instancias, Instancias iniciadas | Actualizar, Sincronizar instancias |
| Instancia | Estado (código AMP), Estado (texto), Instancia activa, Módulo, Carga de la CPU, Memoria utilizada / máxima, Jugadores conectados / máximo, Estado, Mensaje | Actualizar, Iniciar, Detener, Reiniciar, Forzar cierre |

Las opciones «Iniciar», «Detener», «Reiniciar» y «Forzar cierre» actúan sobre la aplicación de la instancia (el servidor del juego). Si la propia instancia está detenida en AMP, la opción **«Iniciar»** hace que el controlador la ponga en marcha.

El comando *Estado* utiliza los códigos de AMP: 0 parado, 10 arranque, 20 en marcha, 30 reinicio, 40 parada en curso, 45 en modo de espera, 50 en modo de espera, 100 fallo, -1 desconocido.

El mensaje (resultado del último comando, error de conexión...) permanece en pantalla durante al menos un minuto y, a continuación, se borra con la siguiente actualización. El comando *Estado* conserva el resultado de la última operación.

## 5. Widgets

- **Servidor AMP**: estado de la conexión, número de instancias iniciadas, botón de sincronización y tabla de instancias con sus comandos.
- **Instancia**: estado, servidor, comandos disponibles en función del estado y los recursos (CPU, memoria, jugadores) mientras la instancia está en funcionamiento.

La detención y la detención forzada (Kill) requieren confirmación.
