# Changelog plugin cubecoders

>**IMPORTANT**
>
>S'il n'y a pas d'information sur la mise à jour, c'est que celle-ci concerne uniquement de la mise à jour de documentation, de traduction ou de texte.

# 08/12/2026 (beta)

>**IMPORTANT**
>
>Chaque instance de serveur de jeu devient un équipement à part, créé par la synchronisation du serveur AMP. La mise à jour supprime les anciennes commandes d'instance de l'équipement serveur (`start-<id>`, `status-<id>`...) : mettez à jour les scénarios qui les utilisent avec les commandes des nouveaux équipements d'instance.

- deux types d'équipements, sur le modèle du plugin snapmaker : **serveur AMP** (ajouté depuis la page du plugin) et **instance** (créée par la synchronisation)
- synchronisation automatique (option du serveur) ou manuelle (bouton de la page du plugin, commande du serveur) ; les instances d'un serveur supprimé sont rattachées au serveur recréé
- un seul appel au panel AMP rafraîchit le serveur et toutes ses instances ; toutes les cibles AMP sont prises en compte (et plus seulement la première)
- nouvelles commandes d'instance : état en texte, instance active, charge CPU, mémoire, joueurs
- un widget par type (serveur / instance) construit à partir de fragments communs ; commandes proposées selon l'état de l'instance ; confirmation avant l'arrêt et l'arrêt forcé
- démarrage par le contrôleur d'une instance arrêtée dans AMP
- la session AMP n'est plus enregistrée dans la configuration de l'équipement (plus de sauvegarde à chaque rafraîchissement)
- traductions : tous les textes passent par le mécanisme de Jeedom, y compris les noms des commandes et les messages
- suppression des commandes pause / reprise : la méthode Pause n'existe pas dans l'API AMP
- Jeedom 4.4 minimum

# 20/04/2024

- publication du plugin