# Registro delle modifiche del plugin cubecoders

>**IMPORTANTE**
>
>Se non sono presenti informazioni sull'aggiornamento, significa che si tratta esclusivamente di un aggiornamento della documentazione, della traduzione o del testo.

# 08/12/2026 (beta)

>**IMPORTANTE**
>
>Ogni istanza del server di gioco diventa un'apparecchiatura a sé stante, creata tramite la sincronizzazione del server AMP. L'aggiornamento rimuove i vecchi comandi relativi alle istanze dall'apparecchiatura server (`start-<id>`, `status-<id>`...) : aggiornate gli scenari che li utilizzano con i comandi dei nuovi dispositivi.

- due tipi di dispositivi, sul modello del plugin Snapmaker: **server AMP** (aggiunto dalla pagina del plugin) e **istanza** (creata dalla sincronizzazione)
- sincronizzazione automatica (opzione del server) o manuale (pulsante nella pagina del plugin, comando del server); le istanze di un server eliminato vengono associate al server ricreato
- una singola chiamata al pannello AMP aggiorna il server e tutte le sue istanze; vengono prese in considerazione tutte le destinazioni AMP (e non più solo la prima)
- nuovi comandi di istanza: stato in formato testo, istanza attiva, carico della CPU, memoria, giocatori
- un widget per tipo (server / istanza) costruito a partire da frammenti comuni; comandi proposti in base allo stato dell'istanza; conferma prima dell'arresto e dell'arresto forzato
- avvio da parte del controller di un'istanza arrestata in AMP
- la sessione AMP non viene più registrata nella configurazione dell'apparecchiatura (non viene più salvata ad ogni aggiornamento)
- traduzioni: tutti i testi passano attraverso il meccanismo di Jeedom, compresi i nomi dei comandi e i messaggi
- eliminazione dei comandi di pausa/ripresa: il metodo Pause non esiste nell'API AMP
- Jeedom 4.4 o versione successiva

# 20/04/2024

- pubblicazione del plugin
