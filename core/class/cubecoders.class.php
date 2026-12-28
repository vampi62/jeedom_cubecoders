<?php
/* This file is part of Jeedom.
*
* Jeedom is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 2 of the License, or
* (at your option) any later version.
*
* Jeedom is distributed in the hope that it will be useful,
* but WITHOUT ANY WARRANTY; without even the implied warranty of
* MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE. See the
* GNU General Public License for more details.
*
* You should have received a copy of the GNU General Public License
* along with Jeedom. If not, see <http://www.gnu.org/licenses/>.
*/

/* * ***************************Includes********************************* */
require_once __DIR__  . '/../../../../core/php/core.inc.php';

class cubecoders extends eqLogic {
  /*     * *************************Attributs****************************** */

  const TYPE_SERVER = 'server';
  const TYPE_INSTANCE = 'instance';
  /** État d'application AMP (ApplicationState) : démarrée */
  const STATE_READY = 20;
  /** État d'application AMP (ApplicationState) : inconnu */
  const STATE_UNKNOWN = -1;
  /** Durée de conservation de la session ouverte sur le contrôleur AMP (secondes) */
  const SESSION_LIFETIME = 3600;

  /** @var array|null définitions des types d'équipement (cache) */
  private static $_types = null;

  /*     * ***********************Types d'équipement************************* */

  /**
   * Types d'équipement, lus dans core/config/types/<type>.json :
   * - server : le contrôleur AMP (ADS), ajouté depuis la page du plugin ;
   * - instance : un serveur de jeu géré par AMP, créé par la synchronisation d'un serveur.
   *
   * Les textes des définitions (label, description, noms et messages des commandes)
   * sont écrits {{ainsi}} : le workflow de traduction les extrait sous la clé du
   * fichier JSON, et ils sont traduits ici avec cette même clé.
   *
   * @return array identifiant => définition (label et description traduits)
   */
  public static function getTypes() {
    if (self::$_types === null) {
      self::$_types = array();
      foreach (glob(__DIR__ . '/../config/types/*.json') as $file) {
        $type = basename($file, '.json');
        $definition = json_decode(file_get_contents($file), true);
        if (!is_array($definition)) {
          log::add(__CLASS__, 'error', __('Définition de type d\'équipement invalide :', __FILE__) . ' ' . $file);
          continue;
        }
        $i18n = 'plugins/' . __CLASS__ . '/core/config/types/' . basename($file);
        $definition['id'] = $type;
        foreach (array('label', 'description') as $key) {
          if (isset($definition[$key])) {
            $definition[$key] = translate::exec($definition[$key], $i18n);
          }
        }
        $commands = isset($definition['commands']) ? $definition['commands'] : array();
        foreach ($commands as &$command) {
          // clé de traduction des textes de la commande (nom, messages de résultat)
          $command['i18n'] = $i18n;
        }
        unset($command);
        $definition['commands'] = $commands;
        self::$_types[$type] = $definition;
      }
    }
    return self::$_types;
  }

  public static function getType($_type) {
    $types = self::getTypes();
    return isset($types[$_type]) ? $types[$_type] : null;
  }

  /** Type de l'équipement (les équipements créés avant la séparation serveur / instances sont des serveurs). */
  public function getTypeId() {
    $type = $this->getConfiguration('type', '');
    return ($type == '') ? self::TYPE_SERVER : $type;
  }

  public function isServer() {
    return $this->getTypeId() == self::TYPE_SERVER;
  }

  public function isInstance() {
    return $this->getTypeId() == self::TYPE_INSTANCE;
  }

  /** Définition du type de l'équipement. */
  public function getTypeDefinition() {
    $definition = self::getType($this->getTypeId());
    return is_array($definition) ? $definition : array();
  }

  /** Commandes du type de l'équipement, indexées par logicalId. */
  public function getCommandDefinitions() {
    $definition = $this->getTypeDefinition();
    $commands = array();
    foreach ((isset($definition['commands']) ? $definition['commands'] : array()) as $command) {
      $commands[$command['logicalId']] = $command;
    }
    return $commands;
  }

  /** Libellés des états d'application AMP (énumération ApplicationState). */
  public static function getAppStateLabels() {
    return array(
      -1 => __('Inconnu', __FILE__),
      0 => __('Arrêté', __FILE__),
      5 => __('Préparation du démarrage', __FILE__),
      7 => __('Configuration', __FILE__),
      10 => __('Démarrage', __FILE__),
      20 => __('Démarré', __FILE__),
      30 => __('Redémarrage', __FILE__),
      40 => __('Arrêt en cours', __FILE__),
      45 => __('Mise en veille', __FILE__),
      50 => __('En veille', __FILE__),
      60 => __('En attente', __FILE__),
      70 => __('Installation', __FILE__),
      75 => __('Mise à jour', __FILE__),
      80 => __('En attente d\'une action', __FILE__),
      100 => __('En échec', __FILE__),
      200 => __('Suspendu', __FILE__),
      250 => __('Maintenance', __FILE__),
      999 => __('Indéterminé', __FILE__),
    );
  }

  public static function getAppStateLabel($_state) {
    $labels = self::getAppStateLabels();
    $state = intval($_state);
    return isset($labels[$state]) ? $labels[$state] : $labels[self::STATE_UNKNOWN];
  }

  /*     * ***********************Methode static*************************** */

  /** Rafraîchissement toutes les minutes (fonctionnalité "cron" du plugin) */
  public static function cron() {
    self::refreshAllServers();
  }

  /** Rafraîchissement toutes les 5 minutes (fonctionnalité "cron5" du plugin) */
  public static function cron5() {
    self::refreshAllServers();
  }

  /** Rafraîchit chaque serveur actif : état du serveur et de toutes ses instances. */
  public static function refreshAllServers() {
    foreach (self::byType(__CLASS__, true) as $eqLogic) {
      if (!$eqLogic->isServer()) {
        continue;
      }
      try {
        $eqLogic->refresh();
      } catch (Exception $e) {
        // déjà signalé par refresh() : commandes statut / message et log
      }
    }
  }

  /**
   * Synchronise les instances de tous les serveurs actifs (bouton de la page du plugin).
   * @return array 'created' : équipements d'instance créés, 'errors' : erreurs par serveur
   */
  public static function syncAllServers() {
    $servers = 0;
    $created = 0;
    $errors = array();
    foreach (self::byType(__CLASS__, true) as $eqLogic) {
      if (!$eqLogic->isServer()) {
        continue;
      }
      $servers++;
      try {
        $created += $eqLogic->refresh(true);
      } catch (Exception $e) {
        $errors[] = $eqLogic->getHumanName() . ' : ' . $e->getMessage();
      }
    }
    if ($servers == 0) {
      throw new Exception(__('Aucun serveur AMP actif à synchroniser', __FILE__));
    }
    return array('created' => $created, 'errors' => $errors);
  }

  /*     * *********************Méthodes d'instance************************* */

  public function preInsert() {
    if ($this->getConfiguration('type', '') == '') {
      // équipement ajouté depuis la page du plugin : un serveur AMP
      $this->setConfiguration('type', self::TYPE_SERVER);
    }
    if ($this->isServer() && $this->getConfiguration('autoSync', '') === '') {
      $this->setConfiguration('autoSync', 1);
    }
    $definition = $this->getTypeDefinition();
    if (isset($definition['display']) && is_array($definition['display'])) {
      foreach ($definition['display'] as $key => $value) {
        $this->setDisplay($key, $value);
      }
    }
  }

  public function preSave() {
    $type = $this->getTypeId();
    if (self::getType($type) === null) {
      throw new Exception(__('Type d\'équipement inconnu :', __FILE__) . ' ' . $type);
    }
    if ($this->getId() != '') {
      $stored = self::byId($this->getId());
      if (is_object($stored) && $stored->getConfiguration('type', '') != '' && $stored->getTypeId() != $type) {
        throw new Exception(__('Le type d\'un équipement ne peut pas être modifié après sa création.', __FILE__));
      }
    }
    $this->setConfiguration('type', $type);
    if ($type == self::TYPE_INSTANCE && ($this->getConfiguration('serverId', '') == '' || $this->getConfiguration('instanceId', '') == '')) {
      throw new Exception(__('Une instance ne se crée pas manuellement : utilisez la synchronisation d\'un serveur AMP.', __FILE__));
    }
    if ($type == self::TYPE_SERVER) {
      $this->setConfiguration('adresse', trim((string) $this->getConfiguration('adresse', '')));
    }
  }

  public function postSave() {
    $this->createCommands();
    if ($this->isServer()) {
      // identifiants peut-être modifiés : nouvelle session au prochain appel
      cache::delete(self::sessionCacheKey($this->getId()));
      return;
    }
    // le widget du serveur liste ses instances (nom, activation)
    $server = $this->getServer();
    if (is_object($server)) {
      $server->refreshWidget();
    }
  }

  public function postRemove() {
    if ($this->isInstance()) {
      $server = $this->getServer();
      if (is_object($server)) {
        $server->refreshWidget();
      }
    }
  }

  /** Crée les commandes manquantes du type et met à jour type / sous-type des existantes. */
  public function createCommands() {
    $order = count($this->getCmd());
    foreach ($this->getCommandDefinitions() as $logicalId => $definition) {
      $cmd = $this->getCmd(null, $logicalId);
      if (!is_object($cmd)) {
        $cmd = new cubecodersCmd();
        $cmd->setEqLogic_id($this->getId());
        $cmd->setLogicalId($logicalId);
        $name = translate::exec($definition['name'], $definition['i18n']);
        if (is_object(cmd::byEqLogicIdCmdName($this->getId(), $name))) {
          $name .= ' (' . $logicalId . ')';
        }
        $cmd->setName($name);
        $cmd->setOrder($order++);
        $cmd->setIsVisible((isset($definition['visible']) && !$definition['visible']) ? 0 : 1);
        if (isset($definition['unit'])) {
          $cmd->setUnite($definition['unit']);
        }
      }
      $cmd->setType($definition['type']);
      $cmd->setSubType($definition['subType']);
      $cmd->setGeneric_type($definition['type'] == 'info' ? 'GENERIC_INFO' : 'GENERIC_ACTION');
      if (!empty($definition['repeatEvent'])) {
        $cmd->setConfiguration('repeatEventManagement', 'always');
      }
      $cmd->save();
    }
  }

  /** Valeur courante d'une commande info ($_default si elle n'existe pas). */
  public function getInfoValue($_logicalId, $_default = '') {
    $cmd = $this->getCmd('info', $_logicalId);
    return is_object($cmd) ? $cmd->execCmd() : $_default;
  }

  /** Résultat de la dernière opération (commandes info statut "OK" / "NOK" et message). */
  public function setMessage($_message, $_status) {
    $this->checkAndUpdateCmd('status', $_status);
    $this->checkAndUpdateCmd('msg', $_message);
  }

  /** Efface le message de la dernière opération une fois qu'il a été affiché un moment (le statut est conservé). */
  public function expireMessage($_delay = 60) {
    $cmd = $this->getCmd('info', 'msg');
    if (!is_object($cmd) || $cmd->execCmd() == '') {
      return;
    }
    $date = strtotime((string) $cmd->getCollectDate());
    if ($date === false || $date < time() - $_delay) {
      $this->checkAndUpdateCmd('msg', '');
    }
  }

  /*     * ***********************Serveur et instances************************* */

  /** Serveur AMP de l'équipement (lui-même pour un serveur, null si celui d'une instance n'existe plus). */
  public function getServer() {
    if ($this->isServer()) {
      return $this;
    }
    $serverId = $this->getConfiguration('serverId', '');
    if ($serverId == '') {
      return null;
    }
    $server = self::byId($serverId);
    return (is_object($server) && $server->getEqType_name() == __CLASS__ && $server->isServer()) ? $server : null;
  }

  /** Équipements des instances de ce serveur, indexés par InstanceID (actifs ou non). */
  public function getInstances() {
    $instances = array();
    if (!$this->isServer() || $this->getId() == '') {
      return $instances;
    }
    foreach (self::byType(__CLASS__) as $eqLogic) {
      if ($eqLogic->isInstance() && $eqLogic->getConfiguration('serverId', '') == $this->getId()) {
        $instances[strtolower($eqLogic->getConfiguration('instanceId', ''))] = $eqLogic;
      }
    }
    return $instances;
  }

  /** Équipement d'instance dont le serveur n'existe plus, pour cet InstanceID. */
  private static function findOrphanInstance($_instanceId) {
    foreach (self::byType(__CLASS__) as $eqLogic) {
      if ($eqLogic->isInstance() && strtolower($eqLogic->getConfiguration('instanceId', '')) == $_instanceId && !is_object($eqLogic->getServer())) {
        return $eqLogic;
      }
    }
    return null;
  }

  /** Nom proposé pour l'équipement d'une instance AMP. */
  private static function getInstanceDefaultName(array $_data) {
    foreach (array('FriendlyName', 'InstanceName', 'InstanceID') as $field) {
      if (!empty($_data[$field])) {
        return trim($_data[$field]);
      }
    }
    return __('Instance', __FILE__);
  }

  /**
   * Informations AMP de l'instance conservées dans sa configuration.
   * @return bool true si la configuration a changé
   */
  private function setInstanceConfiguration(array $_data) {
    $changed = false;
    foreach (array('instanceName' => 'InstanceName', 'module' => 'Module', 'targetId' => 'TargetID') as $key => $field) {
      $value = isset($_data[$field]) ? (string) $_data[$field] : '';
      if ((string) $this->getConfiguration($key, '') !== $value) {
        $this->setConfiguration($key, $value);
        $changed = true;
      }
    }
    return $changed;
  }

  /**
   * Crée l'équipement de chaque instance AMP qui n'en a pas encore. Une instance orpheline
   * (serveur supprimé puis recréé) portant le même InstanceID est rattachée à ce serveur.
   *
   * @param array $_instances instances du contrôleur AMP (fetchInstances())
   * @return int nombre d'équipements créés ou rattachés
   */
  public function syncInstances(array $_instances) {
    $known = $this->getInstances();
    $count = 0;
    foreach ($_instances as $instanceId => $data) {
      if (isset($known[$instanceId])) {
        if ($known[$instanceId]->setInstanceConfiguration($data)) {
          $known[$instanceId]->save(true);
        }
        continue;
      }
      $eqLogic = self::findOrphanInstance($instanceId);
      if (!is_object($eqLogic)) {
        $eqLogic = new cubecoders();
        $eqLogic->setEqType_name(__CLASS__);
        $eqLogic->setName(self::getInstanceDefaultName($data));
        $eqLogic->setObject_id($this->getObject_id());
        $eqLogic->setIsEnable(1);
        $eqLogic->setIsVisible(1);
        $eqLogic->setConfiguration('type', self::TYPE_INSTANCE);
      }
      $eqLogic->setConfiguration('serverId', $this->getId());
      $eqLogic->setConfiguration('instanceId', $instanceId);
      $eqLogic->setLogicalId($this->getId() . '-' . $instanceId);
      $eqLogic->setInstanceConfiguration($data);
      $isNew = ($eqLogic->getId() == '');
      try {
        try {
          $eqLogic->save();
        } catch (Exception $e) {
          if (!$isNew) {
            throw $e;
          }
          // nom déjà utilisé dans cet objet : le nom technique AMP le rend unique
          $eqLogic->setName($eqLogic->getName() . ' (' . (!empty($data['InstanceName']) ? $data['InstanceName'] : $instanceId) . ')');
          $eqLogic->save();
        }
        log::add(__CLASS__, 'info', $this->getHumanName() . ' : ' . ($isNew ? __('instance ajoutée', __FILE__) : __('instance rattachée', __FILE__)) . ' ' . $eqLogic->getName());
        $count++;
      } catch (Exception $e) {
        log::add(__CLASS__, 'error', $this->getHumanName() . ' : ' . __('impossible de créer l\'équipement de l\'instance', __FILE__) . ' ' . self::getInstanceDefaultName($data) . ' : ' . $e->getMessage());
      }
    }
    if ($count > 0) {
      $this->refreshWidget();
    }
    return $count;
  }

  /**
   * Rafraîchit le serveur et l'état de ses instances avec un seul appel au contrôleur AMP.
   * Appelée sur une instance, rafraîchit son serveur.
   *
   * @param bool|null $_sync créer les équipements des nouvelles instances (null : option du serveur)
   * @return int nombre d'équipements d'instance créés ou rattachés
   * @throws Exception serveur AMP injoignable (aussi signalé par les commandes statut / message)
   */
  public function refresh($_sync = null) {
    if (!$this->isServer()) {
      $server = $this->getServer();
      if (!is_object($server)) {
        $this->setMessage(__('Serveur AMP introuvable pour cette instance', __FILE__), 'NOK');
        throw new Exception(__('Serveur AMP introuvable pour cette instance', __FILE__));
      }
      return $server->refresh($_sync);
    }
    try {
      $instances = $this->fetchInstances();
    } catch (Exception $e) {
      if ($this->getInfoValue('status') != 'NOK') {
        log::add(__CLASS__, 'warning', $this->getHumanName() . ' : ' . $e->getMessage());
      }
      $this->setMessage(__('Serveur AMP injoignable', __FILE__) . ' : ' . $e->getMessage(), 'NOK');
      throw $e;
    }
    if ($_sync === null) {
      $_sync = ($this->getConfiguration('autoSync', 1) == 1);
    }
    $created = $_sync ? $this->syncInstances($instances) : 0;
    $running = 0;
    foreach ($instances as $data) {
      if (isset($data['AppState']) && intval($data['AppState']) == self::STATE_READY) {
        $running++;
      }
    }
    foreach ($this->getInstances() as $instanceId => $eqLogic) {
      if (isset($instances[$instanceId])) {
        $eqLogic->updateFromAmp($instances[$instanceId]);
        $eqLogic->expireMessage();
      } else {
        $eqLogic->markMissing();
      }
    }
    $this->checkAndUpdateCmd('instances', count($instances));
    $this->checkAndUpdateCmd('running', $running);
    if ($created > 0) {
      $this->setMessage(sprintf(__('%s instance(s) ajoutée(s)', __FILE__), $created), 'OK');
    } else if ($this->getInfoValue('status') != 'OK') {
      // serveur de nouveau joignable : le message d'erreur disparaît
      $this->setMessage('', 'OK');
    } else {
      $this->expireMessage();
    }
    return $created;
  }

  /** Met à jour les commandes info d'une instance à partir des données du contrôleur AMP. */
  public function updateFromAmp(array $_data) {
    if (!$this->getIsEnable()) {
      return;
    }
    $state = isset($_data['AppState']) ? intval($_data['AppState']) : self::STATE_UNKNOWN;
    $running = !empty($_data['Running']);
    $this->checkAndUpdateCmd('appState', $state);
    $this->checkAndUpdateCmd('appStateText', self::getAppStateLabel($state));
    $this->checkAndUpdateCmd('running', $running ? 1 : 0);
    $module = !empty($_data['ModuleDisplayName']) ? $_data['ModuleDisplayName'] : (isset($_data['Module']) ? $_data['Module'] : '');
    $this->checkAndUpdateCmd('module', $module);
    $metrics = (isset($_data['Metrics']) && is_array($_data['Metrics'])) ? $_data['Metrics'] : array();
    $this->updateMetric($metrics, 'CPU Usage', 'cpu', null, $running);
    $this->updateMetric($metrics, 'Memory Usage', 'memory', 'memoryMax', $running);
    $this->updateMetric($metrics, 'Active Users', 'users', 'usersMax', $running);
  }

  /** Métrique AMP (RawValue / MaxValue, pourcentage pour le CPU) ; instance arrêtée : valeur à 0. */
  private function updateMetric(array $_metrics, $_name, $_valueCmd, $_maxCmd, $_running) {
    if (!isset($_metrics[$_name]) || !is_array($_metrics[$_name])) {
      if (!$_running) {
        $this->checkAndUpdateCmd($_valueCmd, 0);
      }
      return;
    }
    $metric = $_metrics[$_name];
    $value = isset($metric['RawValue']) ? $metric['RawValue'] : 0;
    if ($_maxCmd === null && isset($metric['Percent'])) {
      $value = $metric['Percent'];
    }
    if ($_maxCmd !== null && isset($metric['MaxValue'])) {
      $this->checkAndUpdateCmd($_maxCmd, $metric['MaxValue']);
    }
    $this->checkAndUpdateCmd($_valueCmd, $_running ? $value : 0);
  }

  /** Instance absente de la liste du contrôleur AMP (supprimée ou cible injoignable). */
  public function markMissing() {
    if (!$this->getIsEnable()) {
      return;
    }
    $label = __('Introuvable sur le serveur AMP', __FILE__);
    if ($this->getInfoValue('appStateText') != $label) {
      log::add(__CLASS__, 'warning', $this->getHumanName() . ' : ' . $label);
    }
    $this->checkAndUpdateCmd('appState', self::STATE_UNKNOWN);
    $this->checkAndUpdateCmd('appStateText', $label);
    $this->checkAndUpdateCmd('running', 0);
  }

  /**
   * Commande d'action d'une instance : appel AMP, message de résultat puis relecture
   * immédiate de l'état (les états intermédiaires s'affichent sans attendre le cron).
   */
  public function runInstanceAction(array $_definition) {
    try {
      $reason = $this->callInstanceAction($_definition['api']);
    } catch (Exception $e) {
      $reason = $e->getMessage();
    }
    if ($reason === '') {
      $this->setMessage(translate::exec($_definition['success'], $_definition['i18n']), 'OK');
    } else {
      log::add(__CLASS__, 'warning', $this->getHumanName() . ' : ' . $_definition['api'] . ' : ' . $reason);
      $this->setMessage(translate::exec($_definition['failure'], $_definition['i18n']) . ' : ' . $reason, 'NOK');
    }
    $server = $this->getServer();
    if (is_object($server)) {
      try {
        $server->refresh(false);
      } catch (Exception $e) {
        // déjà signalé sur le serveur
      }
    }
  }

  /*     * ***********************API AMP***************************** */

  private static function sessionCacheKey($_eqLogicId) {
    return 'cubecoders::session::' . $_eqLogicId;
  }

  /** URL du panel AMP (configuration du serveur : protocole, adresse et port). */
  public function getBaseUrl() {
    $address = trim((string) $this->getConfiguration('adresse', 'localhost'));
    $address = rtrim(preg_replace('#^https?://#i', '', $address), '/');
    $port = trim((string) $this->getConfiguration('port', '8080'));
    $protocol = ($this->getConfiguration('protocol', 'http') == 'https') ? 'https' : 'http';
    return $protocol . '://' . $address . ($port != '' ? ':' . $port : '');
  }

  /**
   * Requête POST JSON vers l'API AMP.
   * @param bool $_allowEmpty réponse vide acceptée (méthodes AMP sans valeur de retour : Stop, Kill...)
   * @return array|null réponse décodée ; null si le serveur ne répond pas, si la réponse est vide
   *                    (non acceptée) ou invalide
   */
  private static function apiRequest($_url, array $_data = array(), $_allowEmpty = false) {
    $http = new com_http($_url);
    $http->setNoReportError(true);
    $http->setAllowEmptyReponse(true);
    $http->setHeader(array('Content-type: application/json', 'Accept: application/json', 'User-Agent: PostmanRuntime/7.37.3'));
    $http->setPost(json_encode((object) $_data));
    // une seule tentative : une commande (Start, Stop...) ne doit pas être envoyée deux fois
    $raw = $http->exec(10, 1);
    if ($raw === false) {
      // erreur réseau (serveur injoignable, délai dépassé...) : com_http renvoie false
      log::add(__CLASS__, 'debug', $_url . ' : ' . __('pas de réponse', __FILE__));
      return null;
    }
    $result = trim((string) $raw);
    // la réponse de connexion contient la session : elle n'est pas journalisée
    log::add(__CLASS__, 'debug', $_url . ' : ' . (substr($_url, -11) == '/Core/Login' ? '(...)' : $result));
    if ($result === '') {
      return $_allowEmpty ? array() : null;
    }
    $decoded = json_decode($result, true);
    if (is_array($decoded)) {
      return $decoded;
    }
    return $_allowEmpty ? array() : null;
  }

  private static function isUnauthorized($_result) {
    return is_array($_result) && isset($_result['Title']) && $_result['Title'] == 'Unauthorized Access';
  }

  /**
   * Ouvre une session sur une API AMP (contrôleur, ou instance au travers du contrôleur).
   * @return string identifiant de session
   */
  private function login($_apiUrl) {
    $result = self::apiRequest($_apiUrl . '/Core/Login', array(
      'username' => $this->getConfiguration('utilisateur', 'admin'),
      'password' => $this->getConfiguration('password', 'admin'),
      'token' => '',
      'rememberMe' => false,
    ));
    if ($result === null) {
      throw new Exception(__('Pas de réponse du serveur AMP', __FILE__));
    }
    if (empty($result['success']) || empty($result['sessionID'])) {
      $reason = !empty($result['resultReason']) ? ' (' . $result['resultReason'] . ')' : '';
      throw new Exception(__('Connexion refusée par AMP', __FILE__) . $reason);
    }
    return $result['sessionID'];
  }

  /**
   * Appel d'une méthode de l'API du contrôleur AMP avec la session conservée en cache
   * (nouvelle connexion si elle a expiré).
   * @return array réponse décodée
   */
  private function callControllerApi($_method, array $_params = array()) {
    $apiUrl = $this->getBaseUrl() . '/API';
    $cacheKey = self::sessionCacheKey($this->getId());
    for ($attempt = 0; $attempt < 2; $attempt++) {
      $session = ($attempt == 0) ? cache::byKey($cacheKey)->getValue('') : '';
      if ($session == '') {
        $session = $this->login($apiUrl);
        cache::set($cacheKey, $session, self::SESSION_LIFETIME);
      }
      $result = self::apiRequest($apiUrl . '/' . $_method, array_merge($_params, array('SESSIONID' => $session)));
      if ($result === null) {
        throw new Exception(__('Pas de réponse du serveur AMP', __FILE__) . ' (' . $_method . ')');
      }
      if (!self::isUnauthorized($result)) {
        return $result;
      }
      cache::delete($cacheKey);
    }
    throw new Exception(__('Accès refusé par AMP : vérifiez les droits du compte', __FILE__) . ' (' . $_method . ')');
  }

  /**
   * Instances déclarées sur le contrôleur AMP, toutes cibles confondues.
   * @return array InstanceID (minuscules) => données AMP de l'instance
   */
  public function fetchInstances() {
    $targets = $this->callControllerApi('ADSModule/GetInstances');
    if (count($targets) > 0 && array_keys($targets) !== range(0, count($targets) - 1)) {
      throw new Exception(__('Réponse inattendue du serveur AMP', __FILE__) . ' (ADSModule/GetInstances)');
    }
    $instances = array();
    foreach ($targets as $target) {
      if (!is_array($target) || !isset($target['AvailableInstances']) || !is_array($target['AvailableInstances'])) {
        continue;
      }
      foreach ($target['AvailableInstances'] as $instance) {
        if (is_array($instance) && !empty($instance['InstanceID'])) {
          $instances[strtolower($instance['InstanceID'])] = $instance;
        }
      }
    }
    return $instances;
  }

  /**
   * Exécute une méthode Core de l'application de l'instance (Start, Stop, Restart, Kill) :
   * connexion à l'instance au travers du contrôleur AMP, appel puis déconnexion.
   *
   * @return string raison du refus renvoyée par AMP ('' si la commande est acceptée)
   * @throws Exception serveur introuvable ou instance injoignable
   */
  public function callInstanceAction($_method) {
    $server = $this->getServer();
    if (!is_object($server) || $server === $this) {
      throw new Exception(__('Serveur AMP introuvable pour cette instance', __FILE__));
    }
    $apiUrl = $server->getBaseUrl() . '/API/ADSModule/Servers/' . rawurlencode($this->getConfiguration('instanceId', '')) . '/API';
    try {
      $session = $server->login($apiUrl);
    } catch (Exception $e) {
      if ($_method == 'Start' && $this->getInfoValue('running') != '1') {
        // instance arrêtée : son API ne répond pas, c'est le contrôleur qui la démarre
        return $server->startInstanceProcess($this->getConfiguration('instanceName', ''));
      }
      throw new Exception(__('Impossible de se connecter à l\'instance', __FILE__) . ' : ' . $e->getMessage());
    }
    $result = self::apiRequest($apiUrl . '/Core/' . $_method, array('SESSIONID' => $session), true);
    self::apiRequest($apiUrl . '/Core/Logout', array('SESSIONID' => $session), true);
    if ($result === null) {
      return __('Pas de réponse du serveur AMP', __FILE__);
    }
    if (self::isUnauthorized($result)) {
      return __('commande refusée par AMP', __FILE__);
    }
    if (array_key_exists('Status', $result) && !$result['Status']) {
      return !empty($result['Reason']) ? $result['Reason'] : __('commande refusée par AMP', __FILE__);
    }
    return '';
  }

  /** Démarre le processus d'une instance arrêtée (ADSModule/StartInstance sur le contrôleur). */
  private function startInstanceProcess($_instanceName) {
    if ($_instanceName == '') {
      return __('nom de l\'instance inconnu : synchronisez le serveur', __FILE__);
    }
    $result = $this->callControllerApi('ADSModule/StartInstance', array('InstanceName' => $_instanceName));
    if (array_key_exists('Status', $result) && !$result['Status']) {
      return !empty($result['Reason']) ? $result['Reason'] : __('commande refusée par AMP', __FILE__);
    }
    return '';
  }

  /*     * **********************Widget*************************** */

  /**
   * Charge le template de widget d'un type et y insère les fragments communs
   * (#part:nom# => core/template/<version>/parts/nom.html), chacun traduit
   * avec son propre chemin.
   */
  private static function loadWidgetTemplate($_version, $_name) {
    if ($_name == '') {
      return '';
    }
    $html = getTemplate('core', $_version, $_name, __CLASS__);
    if ($html == '') {
      return '';
    }
    $html = translate::exec($html, 'plugins/' . __CLASS__ . '/core/template/' . $_version . '/' . $_name . '.html');
    return preg_replace_callback('/#part:([a-z0-9_]+)#/', function ($_matches) use ($_version) {
      $file = __DIR__ . '/../template/' . $_version . '/parts/' . $_matches[1] . '.html';
      if (!file_exists($file)) {
        return '';
      }
      return translate::exec(file_get_contents($file), 'plugins/' . __CLASS__ . '/core/template/' . $_version . '/parts/' . $_matches[1] . '.html');
    }, $html);
  }

  /** Commandes d'un équipement pour le widget (id, type, valeur des infos), indexées par logicalId. */
  private static function getCmdsData(cubecoders $_eqLogic, array $_only = null) {
    $cmds = array();
    foreach ($_eqLogic->getCmd() as $cmd) {
      $logicalId = $cmd->getLogicalId();
      if ($logicalId == '' || ($_only !== null && !in_array($logicalId, $_only))) {
        continue;
      }
      $entry = array('id' => $cmd->getId(), 'type' => $cmd->getType());
      if ($cmd->getType() == 'info') {
        $entry['value'] = $cmd->execCmd();
        $entry['collectDate'] = $cmd->getCollectDate();
      }
      $cmds[$logicalId] = $entry;
    }
    return $cmds;
  }

  /** Données injectées dans le widget (commandes, instances du serveur ou serveur de l'instance). */
  public function getWidgetData() {
    $data = array('eqId' => $this->getId(), 'type' => $this->getTypeId(), 'cmds' => self::getCmdsData($this));
    if ($this->isServer()) {
      $data['instances'] = array();
      foreach ($this->getInstances() as $instance) {
        if (!$instance->getIsEnable()) {
          continue;
        }
        $data['instances'][] = array(
          'eqId' => $instance->getId(),
          'name' => $instance->getName(),
          'cmds' => self::getCmdsData($instance, array('appState', 'appStateText', 'running', 'module', 'users', 'usersMax', 'start', 'stop', 'restart', 'kill')),
        );
      }
      usort($data['instances'], function ($_a, $_b) {
        return strcasecmp($_a['name'], $_b['name']);
      });
    } else {
      $server = $this->getServer();
      $data['server'] = is_object($server) ? $server->getName() : '';
    }
    return $data;
  }

  /**
   * Adresse du contrôleur JS du widget, servi par le core comme les autres JS de plugin.
   * L'empreinte du fichier dans l'adresse renouvelle le cache du navigateur après une mise à jour.
   */
  private static function getWidgetScriptUrl($_version) {
    $file = 'plugins/' . __CLASS__ . '/core/template/' . $_version . '/' . __CLASS__ . '.js';
    $path = __DIR__ . '/../template/' . $_version . '/' . __CLASS__ . '.js';
    if (!file_exists($path)) {
      return '';
    }
    return 'core/php/getResource.php?file=' . $file . '&md5=' . md5_file($path) . '&lang=' . translate::getLanguage();
  }

  public function toHtml($_version = 'dashboard') {
    $replace = $this->preToHtml($_version);
    if (!is_array($replace)) {
      return $replace;
    }
    $version = jeedom::versionAlias($_version);
    $definition = $this->getTypeDefinition();
    // template vide (version mobile...) : template_replace bascule sur le rendu standard du core
    $template = self::loadWidgetTemplate($version, isset($definition['widget']) ? $definition['widget'] : '');
    $replace['#eqLogic_class#'] = 'eqLogic_layout_default';
    $replace['#cc_js#'] = self::getWidgetScriptUrl($version);
    // en dernier : le contenu des données n'est plus modifié par les autres remplacements
    $replace['#cc_data#'] = htmlspecialchars(json_encode($this->getWidgetData(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE), ENT_QUOTES, 'UTF-8');
    return $this->postToHtml($_version, template_replace($replace, $template));
  }
}

class cubecodersCmd extends cmd {
  /*     * *********************Methode d'instance************************* */

  /** Définition de la commande (core/config/types/*.json). */
  public function getDefinition() {
    $definitions = $this->getEqLogic()->getCommandDefinitions();
    return isset($definitions[$this->getLogicalId()]) ? $definitions[$this->getLogicalId()] : null;
  }

  public function execute($_options = array()) {
    /** @var cubecoders $eqLogic */
    $eqLogic = $this->getEqLogic();
    $definition = $this->getDefinition();
    if ($definition === null || $this->getType() != 'action') {
      return;
    }
    if (isset($definition['api'])) {
      $eqLogic->runInstanceAction($definition);
      return;
    }
    switch (isset($definition['local']) ? $definition['local'] : '') {
      case 'refresh':
        $eqLogic->refresh();
        break;
      case 'sync':
        $created = $eqLogic->refresh(true);
        $eqLogic->setMessage($created > 0 ? sprintf(__('%s instance(s) ajoutée(s)', __FILE__), $created) : __('Aucune nouvelle instance', __FILE__), 'OK');
        break;
      default:
        log::add('cubecoders', 'debug', $this->getHumanName() . ' : ' . __('commande sans action', __FILE__));
        break;
    }
  }
}
