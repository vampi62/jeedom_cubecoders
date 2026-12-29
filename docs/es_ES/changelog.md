# Registro de cambios del complemento de Cubecoders

>**IMPORTANTE**
>
>Si no hay información sobre la actualización, es porque esta se refiere únicamente a la actualización de la documentación, la traducción o el texto.

# 08/12/2026 (beta)

>**IMPORTANTE**
>
>Cada instancia del servidor del juego se convierte en un equipo independiente, creado mediante la sincronización del servidor AMP. La actualización elimina los antiguos comandos de instancia del equipo del servidor (`start-<id>`, `status-<id>`...) : actualiza los escenarios que los utilizan con los comandos de los nuevos dispositivos de instancia.

- dos tipos de equipos, siguiendo el modelo del complemento Snapmaker: **servidor AMP** (añadido desde la página del complemento) e **instancia** (creada mediante la sincronización)
- sincronización automática (opción del servidor) o manual (botón de la página del complemento, comando del servidor); las instancias de un servidor eliminado se vinculan al servidor recreado
- Con una sola llamada al panel AMP se actualiza el servidor y todas sus instancias; se tienen en cuenta todos los destinos AMP (y ya no solo el primero)
- nuevos comandos de instancia: estado en texto, instancia activa, carga de la CPU, memoria, jugadores
- un widget por tipo (servidor/instancia) creado a partir de fragmentos comunes; comandos propuestos en función del estado de la instancia; confirmación antes de la parada y parada forzada
- Inicio por parte del controlador de una instancia detenida en AMP
- La sesión AMP ya no se guarda en la configuración del equipo (ya no se guarda cada vez que se actualiza la página)
- traducciones: todos los textos pasan por el mecanismo de Jeedom, incluidos los nombres de los comandos y los mensajes
- Eliminación de los comandos de pausa y reanudación: el método «Pause» no existe en la API de AMP
- Jeedom 4.4 como mínimo

# 20/04/2024

- publicación del complemento
