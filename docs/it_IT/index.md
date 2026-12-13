# Plugin Cubecoders

Questo plugin collega Jeedom al pannello **AMP** di CubeCoders (https://cubecoders.com/AMP) per monitorare e gestire le istanze dei server di gioco di cui si occupa.

Il plugin utilizza due tipi di dispositivi:

- **Server AMP**: il pannello di controllo (controller ADS). Si connette ad AMP, elenca le istanze e ne aggiorna lo stato. È l'unica apparecchiatura che occorre configurare autonomamente.
- **Istanza**: un server di gioco gestito da AMP (Minecraft, Valheim...). Viene creata tramite la sincronizzazione del server AMP.

## 1. Configurazione del plugin

Nella sezione *Funzionalità* della pagina di configurazione del plugin, scegli la frequenza di aggiornamento: `cron` (ogni minuto) oppure `cron5` (ogni 5 minuti). Solo una delle due può essere attiva. Una singola chiamata al pannello AMP aggiorna il server e tutte le sue istanze.

## 2. Account AMP

Crea su AMP un account dedicato a Jeedom. Deve essere in grado di elencare le istanze, connettersi ad esse e avviare o arrestare la loro applicazione.

![Diritti AMP](capture/droitsAMP.PNG)

## 3. Aggiungere un server AMP

Fare clic su **Aggiungi un server AMP**, quindi inserire:

- l'indirizzo IP o il nome di dominio del pannello (senza `http://` né `https://`) ;
- la porta, anche se si tratta della 80 o della 443;
- il protocollo (http o https);
- il nome utente e la password dell'account AMP.

![Configurazione dell'oggetto](capture/configObjet.PNG)

L'opzione **Sincronizzazione automatica** (attivata per impostazione predefinita) crea la configurazione di ogni nuova istanza ad ogni aggiornamento. Se è disattivata, creare le istanze utilizzando il pulsante **Sincronizza istanze** nella pagina del plugin o il comando *Sincronizza istanze* del server.

## 4. Gli organi

Ogni istanza diventa un dispositivo, collocato nello stesso oggetto del proprio server. È possibile rinominarlo, spostarlo, nasconderlo o disattivarlo: la sincronizzazione non ricrea mai un dispositivo esistente, anche se disattivato.

- L'eliminazione di un dispositivo da un'istanza non ha alcun effetto in AMP. Se la sincronizzazione automatica è attiva, il dispositivo verrà ricreato al successivo aggiornamento.
- Se il server AMP viene eliminato e poi ricreato in Jeedom, le sue istanze vengono associate al nuovo server durante la sincronizzazione (i dati storici vengono conservati).
- Un'istanza che non esiste più in AMP passa allo stato *Non trovata sul server AMP*.

### Comandi

| Apparecchiature | Comandi informativi | Comandi operativi |
| --- | --- | --- |
| Server AMP | Stato (OK / NOK), Messaggio, Numero di istanze, Istanze avviate | Aggiorna, Sincronizza le istanze |
| Istanza | Stato (codice AMP), Stato (testo), Istanza attiva, Modulo, Carico CPU, Memoria utilizzata / massima, Giocatori connessi / massimo, Stato, Messaggio | Aggiorna, Avvia, Arresta, Riavvia, Termina |

Avvia, Arresta, Riavvia e Termina agiscono sull'applicazione dell'istanza (il server di gioco). Se l'istanza stessa è arrestata in AMP, **Avvia** la fa avviare dal controller.

Il comando *Stato* utilizza i codici AMP: 0 spento, 10 avvio, 20 avviato, 30 riavvio, 40 spegnimento in corso, 45 modalità standby, 50 in standby, 100 errore, -1 sconosciuto.

Il messaggio (risultato dell'ultimo comando, errore di connessione...) rimane visualizzato per almeno un minuto, quindi viene cancellato al successivo aggiornamento. Il comando *Stato* conserva il risultato dell'ultima operazione.

## 5. Widget

- **Server AMP**: stato della connessione, numero di istanze avviate, pulsante di sincronizzazione e tabella delle istanze con i relativi comandi.
- **Istanza**: stato, server, comandi disponibili in base allo stato e alle risorse (CPU, memoria, giocatori) quando l'istanza è in esecuzione.

L'arresto e l'arresto forzato (Kill) richiedono una conferma.
