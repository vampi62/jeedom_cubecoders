<?php
/* This file is part of Jeedom.
*
* Jeedom is free software: you can redistribute it and/or modify
* it under the terms of the GNU General Public License as published by
* the Free Software Foundation, either version 3 of the License, or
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

require_once dirname(__FILE__) . '/../../../core/php/core.inc.php';

// Fonction exécutée automatiquement après l'installation du plugin
function cubecoders_install() {
}

// Fonction exécutée automatiquement après la mise à jour du plugin
function cubecoders_update() {
	foreach (eqLogic::byType('cubecoders') as $eqLogic) {
		// Les équipements créés avant la séparation serveur / instances sont des serveurs AMP
		if ($eqLogic->getConfiguration('type', '') == '') {
			$eqLogic->setConfiguration('type', 'server');
		}
		if ($eqLogic->getConfiguration('type') == 'server') {
			// Chaque instance avait ses commandes (fname-<id>, start-<id>...) sur l'équipement serveur :
			// elles sont remplacées par un équipement par instance.
			foreach ($eqLogic->getCmd() as $cmd) {
				if (preg_match('/^(fname|status|module|start|stop|restart|kill|pause|resume)-/', $cmd->getLogicalId())) {
					$cmd->remove();
				}
			}
			// La valeur des commandes message et statut était aussi écrite dans leur champ "value"
			foreach (array('msg', 'status') as $logicalId) {
				$cmd = $eqLogic->getCmd('info', $logicalId);
				if (is_object($cmd) && $cmd->getValue() != '') {
					$cmd->setValue('');
					$cmd->save();
				}
			}
			// La session AMP n'est plus conservée dans la configuration de l'équipement
			$eqLogic->setConfiguration('token', null);
			$eqLogic->setConfiguration('SESSIONID', null);
			if ($eqLogic->getConfiguration('autoSync', '') === '') {
				$eqLogic->setConfiguration('autoSync', 1);
			}
		}
		// postSave : création des commandes du type
		$eqLogic->save();
	}
	// Création des équipements d'instance (si le serveur répond ; sinon au prochain rafraîchissement)
	foreach (eqLogic::byType('cubecoders', true) as $eqLogic) {
		if ($eqLogic->getConfiguration('type') != 'server') {
			continue;
		}
		try {
			$eqLogic->refresh(true);
		} catch (Exception $e) {
			log::add('cubecoders', 'warning', $eqLogic->getHumanName() . ' : ' . $e->getMessage());
		}
	}
}

// Fonction exécutée automatiquement après la suppression du plugin
function cubecoders_remove() {
	foreach (eqLogic::byType('cubecoders') as $eqLogic) {
		$eqLogic->remove();
	}
}
