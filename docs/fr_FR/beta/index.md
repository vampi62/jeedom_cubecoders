# Plugin cubecoders

Ce plugin connecte Jeedom au panel **AMP** de CubeCoders (https://cubecoders.com/AMP) pour suivre et piloter les instances de serveurs de jeux qu'il gère.

Le plugin utilise deux types d'équipements :

- **Serveur AMP** : le panel (contrôleur ADS). Il se connecte à AMP, liste les instances et met à jour leur état. C'est le seul équipement à créer soi-même.
- **Instance** : un serveur de jeu géré par AMP (Minecraft, Valheim...). Il est créé par la synchronisation du serveur AMP.

## 1. Configuration du plugin

Dans la section *Fonctionnalités* de la page de configuration du plugin, choisissez la fréquence de rafraîchissement : `cron` (toutes les minutes) ou `cron5` (toutes les 5 minutes). Une seule des deux peut être active. Un seul appel au panel AMP met à jour le serveur et toutes ses instances.

## 2. Compte AMP

Créez sur AMP un compte réservé à Jeedom. Il doit pouvoir lister les instances, s'y connecter, et démarrer ou arrêter leur application.

![Droits AMP](capture/droitsAMP.PNG)

## 3. Ajouter un serveur AMP

Cliquez sur **Ajouter un serveur AMP**, puis renseignez :

- l'adresse IP ou le nom de domaine du panel (sans `http://` ni `https://`) ;
- le port, même s'il s'agit de 80 ou 443 ;
- le protocole (http ou https) ;
- le nom d'utilisateur et le mot de passe du compte AMP.

![Configuration de l'objet](capture/configObjet.PNG)

L'option **Synchronisation automatique** (activée par défaut) crée l'équipement de chaque nouvelle instance à chaque rafraîchissement. Si elle est désactivée, créez les instances avec le bouton **Synchroniser les instances** de la page du plugin ou avec la commande *Synchroniser les instances* du serveur.

## 4. Les instances

Chaque instance devient un équipement, placé dans le même objet que son serveur. Vous pouvez le renommer, le déplacer, le masquer ou le désactiver : la synchronisation ne recrée jamais un équipement existant, même désactivé.

- Supprimer l'équipement d'une instance n'a aucun effet dans AMP. Si la synchronisation automatique est active, l'équipement est recréé au rafraîchissement suivant.
- Si le serveur AMP est supprimé puis recréé dans Jeedom, ses instances sont rattachées au nouveau serveur lors de la synchronisation (historiques conservés).
- Une instance qui n'existe plus dans AMP passe à l'état *Introuvable sur le serveur AMP*.

### Commandes

| Équipement | Commandes info | Commandes action |
| --- | --- | --- |
| Serveur AMP | Statut (OK / NOK), Message, Nombre d'instances, Instances démarrées | Rafraîchir, Synchroniser les instances |
| Instance | État (code AMP), État (texte), Instance active, Module, Charge CPU, Mémoire utilisée / maximum, Joueurs connectés / maximum, Statut, Message | Rafraîchir, Démarrer, Arrêter, Redémarrer, Tuer |

Démarrer, Arrêter, Redémarrer et Tuer agissent sur l'application de l'instance (le serveur de jeu). Si l'instance elle-même est arrêtée dans AMP, **Démarrer** la fait démarrer par le contrôleur.

La commande *État* reprend les codes d'AMP : 0 arrêté, 10 démarrage, 20 démarré, 30 redémarrage, 40 arrêt en cours, 45 mise en veille, 50 en veille, 100 en échec, -1 inconnu.

Le message (résultat de la dernière commande, erreur de connexion...) reste affiché au moins une minute, puis il est effacé au rafraîchissement suivant. La commande *Statut* garde le résultat de la dernière opération.

## 5. Widgets

- **Serveur AMP** : état de la connexion, nombre d'instances démarrées, bouton de synchronisation et tableau des instances avec leurs commandes.
- **Instance** : état, serveur, commandes proposées selon l'état et ressources (CPU, mémoire, joueurs) quand l'instance tourne.

L'arrêt et l'arrêt forcé (Tuer) demandent une confirmation.
