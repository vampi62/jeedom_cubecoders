# jeedom_cubecoders

Plugin Jeedom qui se connecte au panel [AMP de CubeCoders](https://cubecoders.com/AMP) pour suivre et piloter les serveurs de jeux qu'il gère.

## Fonctionnalités

- un équipement **serveur AMP** par panel (contrôleur ADS) : état de la connexion, nombre d'instances et d'instances démarrées ;
- un équipement **instance** par serveur de jeu (Minecraft, Valheim...), créé par synchronisation, automatique ou manuelle ;
- suivi de chaque instance : état, module, charge CPU, mémoire, joueurs connectés ;
- démarrage, arrêt, redémarrage et arrêt forcé de chaque instance indépendamment des autres ;
- un widget dashboard pour le serveur et un pour les instances ;
- un seul appel au panel AMP rafraîchit le serveur et toutes ses instances.

## Prérequis

- Jeedom 4.4 minimum ;
- un panel AMP accessible depuis Jeedom ;
- un compte AMP, de préférence réservé à Jeedom, autorisé à lister les instances, s'y connecter, et démarrer ou arrêter leur application ([exemple de droits](docs/fr_FR/capture/droitsAMP.PNG)).

## Configuration

1. Sur la page de configuration du plugin, activez la fonctionnalité `cron` (rafraîchissement toutes les minutes) ou `cron5` (toutes les 5 minutes), mais pas les deux.
2. Sur la page du plugin, cliquez sur **Ajouter un serveur AMP** et renseignez :
   - l'adresse IP ou le nom de domaine du panel (sans `http://` ni `https://`) ;
   - le port, même s'il s'agit de 80 ou 443 ;
   - le protocole (http ou https) ;
   - le nom d'utilisateur et le mot de passe du compte AMP.
3. Sauvegardez. Avec la **synchronisation automatique** (activée par défaut), les instances sont créées au rafraîchissement suivant. Vous pouvez aussi les créer tout de suite avec le bouton **Synchroniser les instances**.

Une instance ne se crée pas à la main. Supprimer son équipement n'a aucun effet dans AMP.

## Commandes

| Équipement | Commandes info | Commandes action |
| --- | --- | --- |
| Serveur AMP | Statut, Message, Nombre d'instances, Instances démarrées | Rafraîchir, Synchroniser les instances |
| Instance | État, État (texte), Instance active, Module, Charge CPU, Mémoire utilisée, Mémoire maximum, Joueurs connectés, Joueurs maximum, Statut, Message | Rafraîchir, Démarrer, Arrêter, Redémarrer, Tuer |

## Mise à jour depuis la version du 20/04/2024

Les commandes d'instance de l'équipement serveur (`start-<id>`, `status-<id>`...) sont supprimées et remplacées par les commandes des équipements d'instance : **mettez à jour les scénarios qui les utilisent**. Les commandes pause et reprise disparaissent, la méthode n'existant pas dans l'API AMP.

## Documentation

- [Documentation](docs/fr_FR/index.md)
- [Changelog](docs/fr_FR/changelog.md)
- [Signaler un problème](https://github.com/vampi62/jeedom_cubecoders/issues)

Langues disponibles : français, anglais, allemand, espagnol, italien, portugais.

## Licence

GPL version 2 ou ultérieure, voir [LICENSE](LICENSE).
