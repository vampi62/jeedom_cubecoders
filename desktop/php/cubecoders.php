<?php
if (!isConnect('admin')) {
	throw new Exception('{{401 - Accès non autorisé}}');
}
// Déclaration des variables obligatoires
$plugin = plugin::byId('cubecoders');
sendVarToJS('eqType', $plugin->getId());
$eqLogics = eqLogic::byType($plugin->getId());
$types = cubecoders::getTypes();
// Équipements séparés par type : serveurs AMP (ajoutés ici) et instances (créées par la synchronisation)
$servers = array();
$instances = array();
foreach ($eqLogics as $eqLogic) {
	if ($eqLogic->isInstance()) {
		$instances[] = $eqLogic;
	} else {
		$servers[] = $eqLogic;
	}
}
$serverNames = array();
foreach ($servers as $server) {
	$serverNames[$server->getId()] = $server->getName();
}
sendVarToJS('cubecodersServers', (object) $serverNames);

/* Vignette d'un équipement (le libellé indique le type ou le serveur de l'instance en affichage tableau) */
if (!function_exists('cubecodersDisplayCard')) {
	function cubecodersDisplayCard($_eqLogic, $_label) {
		$opacity = ($_eqLogic->getIsEnable()) ? '' : 'disableCard';
		echo '<div class="eqLogicDisplayCard cursor ' . $opacity . '" data-eqLogic_id="' . $_eqLogic->getId() . '">';
		echo '<img src="' . $_eqLogic->getImage() . '"/>';
		echo '<br>';
		echo '<span class="name">' . $_eqLogic->getHumanName(true, true) . '</span>';
		echo '<span class="hiddenAsCard displayTableRight hidden">';
		echo '<span class="label label-info">' . htmlspecialchars($_label) . '</span> ';
		echo ($_eqLogic->getIsVisible() == 1) ? '<i class="fas fa-eye" title="{{Equipement visible}}"></i>' : '<i class="fas fa-eye-slash" title="{{Equipement non visible}}"></i>';
		echo '</span>';
		echo '</div>';
	}
}
?>

<div class="row row-overflow">
	<!-- Page d'accueil du plugin -->
	<div class="col-xs-12 eqLogicThumbnailDisplay">
		<legend><i class="fas fa-cog"></i> {{Gestion}}</legend>
		<!-- Boutons de gestion du plugin -->
		<div class="eqLogicThumbnailContainer">
			<div class="cursor eqLogicAction logoPrimary" data-action="add" title="<?php echo htmlspecialchars(isset($types['server']['description']) ? $types['server']['description'] : ''); ?>">
				<i class="fas fa-plus-circle"></i>
				<br>
				<span>{{Ajouter un serveur AMP}}</span>
			</div>
			<div class="cursor logoSecondary" id="bt_cubecodersSync" title="{{Créer les équipements des nouvelles instances de tous les serveurs AMP}}">
				<i class="fas fa-sync-alt"></i>
				<br>
				<span>{{Synchroniser les instances}}</span>
			</div>
			<div class="cursor eqLogicAction logoSecondary" data-action="gotoPluginConf">
				<i class="fas fa-wrench"></i>
				<br>
				<span>{{Configuration}}</span>
			</div>
		</div>
		<?php
		if (count($eqLogics) > 0) {
			// Champ de recherche
			echo '<div class="input-group" style="margin:5px;">';
			echo '<input class="form-control roundedLeft" placeholder="{{Rechercher}}" id="in_searchEqlogic">';
			echo '<div class="input-group-btn">';
			echo '<a id="bt_resetSearch" class="btn" style="width:30px"><i class="fas fa-times"></i></a>';
			echo '<a class="btn roundedRight hidden" id="bt_pluginDisplayAsTable" data-coreSupport="1" data-state="0"><i class="fas fa-grip-lines"></i></a>';
			echo '</div>';
			echo '</div>';
		}
		?>
		<legend><i class="fas fa-server"></i> {{Mes serveurs AMP}}</legend>
		<?php
		if (count($servers) == 0) {
			echo '<br><div class="text-center" style="font-size:1.2em;font-weight:bold;">{{Aucun serveur AMP, cliquez sur "Ajouter un serveur AMP" pour commencer}}</div>';
		} else {
			echo '<div class="eqLogicThumbnailContainer">';
			foreach ($servers as $eqLogic) {
				cubecodersDisplayCard($eqLogic, isset($types['server']['label']) ? $types['server']['label'] : 'server');
			}
			echo '</div>';
		}
		?>
		<legend><i class="fas fa-gamepad"></i> {{Mes instances}}</legend>
		<?php
		if (count($instances) == 0) {
			echo '<br><div class="text-center" style="font-size:1.2em;font-weight:bold;">{{Aucune instance : enregistrez un serveur AMP puis synchronisez ses instances}}</div>';
		} else {
			echo '<div class="eqLogicThumbnailContainer">';
			foreach ($instances as $eqLogic) {
				$server = $eqLogic->getServer();
				cubecodersDisplayCard($eqLogic, is_object($server) ? $server->getName() : '{{Serveur introuvable}}');
			}
			echo '</div>';
		}
		?>
	</div> <!-- /.eqLogicThumbnailDisplay -->

	<!-- Page de présentation de l'équipement -->
	<div class="col-xs-12 eqLogic" style="display: none;">
		<!-- barre de gestion de l'équipement -->
		<div class="input-group pull-right" style="display:inline-flex;">
			<span class="input-group-btn">
				<!-- Les balises <a></a> sont volontairement fermées à la ligne suivante pour éviter les espaces entre les boutons. Ne pas modifier -->
				<a class="btn btn-sm btn-default eqLogicAction roundedLeft" data-action="configure"><i class="fas fa-cogs"></i><span class="hidden-xs"> {{Configuration avancée}}</span>
				</a><a class="btn btn-sm btn-default eqLogicAction cubecodersServer" data-action="copy"><i class="fas fa-copy"></i><span class="hidden-xs"> {{Dupliquer}}</span>
				</a><a class="btn btn-sm btn-success eqLogicAction" data-action="save"><i class="fas fa-check-circle"></i> {{Sauvegarder}}
				</a><a class="btn btn-sm btn-danger eqLogicAction roundedRight" data-action="remove"><i class="fas fa-minus-circle"></i> {{Supprimer}}
				</a>
			</span>
		</div>
		<!-- Onglets -->
		<ul class="nav nav-tabs" role="tablist">
			<li role="presentation"><a href="#" class="eqLogicAction" aria-controls="home" role="tab" data-toggle="tab" data-action="returnToThumbnailDisplay"><i class="fas fa-arrow-circle-left"></i></a></li>
			<li role="presentation" class="active"><a href="#eqlogictab" aria-controls="home" role="tab" data-toggle="tab"><i class="fas fa-tachometer-alt"></i> {{Equipement}}</a></li>
			<li role="presentation"><a href="#commandtab" aria-controls="home" role="tab" data-toggle="tab"><i class="fas fa-list"></i> {{Commandes}}</a></li>
		</ul>
		<div class="tab-content">
			<!-- Onglet de configuration de l'équipement -->
			<div role="tabpanel" class="tab-pane active" id="eqlogictab">
				<form class="form-horizontal">
					<fieldset>
						<div class="col-lg-6">
							<legend><i class="fas fa-wrench"></i> {{Paramètres généraux}}</legend>
							<div class="form-group">
								<label class="col-sm-4 control-label">{{Nom de l'équipement}}</label>
								<div class="col-sm-6">
									<input type="text" class="eqLogicAttr form-control" data-l1key="id" style="display:none;">
									<input type="text" class="eqLogicAttr form-control" data-l1key="name" placeholder="{{Nom de l'équipement}}">
								</div>
							</div>
							<div class="form-group">
								<label class="col-sm-4 control-label">{{Objet parent}}</label>
								<div class="col-sm-6">
									<select id="sel_object" class="eqLogicAttr form-control" data-l1key="object_id">
										<option value="">{{Aucun}}</option>
										<?php
										$options = '';
										foreach ((jeeObject::buildTree(null, false)) as $object) {
											$options .= '<option value="' . $object->getId() . '">' . str_repeat('&nbsp;&nbsp;', $object->getConfiguration('parentNumber')) . $object->getName() . '</option>';
										}
										echo $options;
										?>
									</select>
								</div>
							</div>
							<div class="form-group">
								<label class="col-sm-4 control-label">{{Catégorie}}</label>
								<div class="col-sm-6">
									<?php
									foreach (jeedom::getConfiguration('eqLogic:category') as $key => $value) {
										echo '<label class="checkbox-inline">';
										echo '<input type="checkbox" class="eqLogicAttr" data-l1key="category" data-l2key="' . $key . '" >' . $value['name'];
										echo '</label>';
									}
									?>
								</div>
							</div>
							<div class="form-group">
								<label class="col-sm-4 control-label">{{Options}}</label>
								<div class="col-sm-6">
									<label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isEnable" checked>{{Activer}}</label>
									<label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isVisible" checked>{{Visible}}</label>
								</div>
							</div>

							<legend><i class="fas fa-cogs"></i> {{Paramètres spécifiques}}</legend>
							<div class="form-group">
								<label class="col-sm-4 control-label">{{Type d'équipement}}
									<sup><i class="fas fa-question-circle tooltips" title="{{Un serveur AMP s'ajoute depuis la page du plugin ; ses instances sont créées par la synchronisation.}}"></i></sup>
								</label>
								<div class="col-sm-6">
									<select class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="type" disabled>
										<?php
										foreach ($types as $typeId => $type) {
											echo '<option value="' . $typeId . '">' . htmlspecialchars($type['label']) . '</option>';
										}
										?>
									</select>
								</div>
							</div>

							<!-- Serveur AMP : connexion au panel -->
							<div class="cubecodersServer">
								<div class="form-group">
									<label class="col-sm-4 control-label">{{Adresse du serveur}}
										<sup><i class="fas fa-question-circle tooltips" title="{{Adresse IP ou nom de domaine du panel AMP, sans http:// ni https://}}"></i></sup>
									</label>
									<div class="col-sm-6">
										<input type="text" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="adresse" placeholder="192.168.1.20">
									</div>
								</div>
								<div class="form-group">
									<label class="col-sm-4 control-label">{{Port du serveur}}
										<sup><i class="fas fa-question-circle tooltips" title="{{Port du panel AMP, même s'il s'agit de 80 ou 443}}"></i></sup>
									</label>
									<div class="col-sm-6">
										<input type="text" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="port" placeholder="8080">
									</div>
								</div>
								<div class="form-group">
									<label class="col-sm-4 control-label">{{Protocole}}
										<sup><i class="fas fa-question-circle tooltips" title="{{Protocole du panel AMP : http ou https}}"></i></sup>
									</label>
									<div class="col-sm-6">
										<select class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="protocol">
											<option value="http">http</option>
											<option value="https">https</option>
										</select>
									</div>
								</div>
								<div class="form-group">
									<label class="col-sm-4 control-label">{{Nom d'utilisateur}}
										<sup><i class="fas fa-question-circle tooltips" title="{{Compte AMP utilisé par Jeedom (voir la documentation pour les droits nécessaires)}}"></i></sup>
									</label>
									<div class="col-sm-6">
										<input type="text" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="utilisateur">
									</div>
								</div>
								<div class="form-group">
									<label class="col-sm-4 control-label">{{Mot de passe}}
										<sup><i class="fas fa-question-circle tooltips" title="{{Mot de passe de ce compte}}"></i></sup>
									</label>
									<div class="col-sm-6">
										<input type="text" class="eqLogicAttr form-control inputPassword" data-l1key="configuration" data-l2key="password">
									</div>
								</div>
								<div class="form-group">
									<label class="col-sm-4 control-label">{{Synchronisation automatique}}
										<sup><i class="fas fa-question-circle tooltips" title="{{Crée à chaque rafraîchissement l'équipement des nouvelles instances du serveur. Désactivée, utilisez la commande ou le bouton de synchronisation.}}"></i></sup>
									</label>
									<div class="col-sm-6">
										<label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="configuration" data-l2key="autoSync">{{Créer les nouvelles instances}}</label>
									</div>
								</div>
							</div>

							<!-- Instance : informations AMP (lecture seule) -->
							<div class="cubecodersInstance">
								<div class="form-group">
									<label class="col-sm-4 control-label">{{Serveur AMP}}</label>
									<div class="col-sm-6">
										<a class="form-control-static" id="a_cubecodersServer" style="display:inline-block;padding-top:7px;"></a>
									</div>
								</div>
								<div class="form-group">
									<label class="col-sm-4 control-label">{{Nom de l'instance dans AMP}}</label>
									<div class="col-sm-6">
										<input type="text" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="instanceName" readonly>
									</div>
								</div>
								<div class="form-group">
									<label class="col-sm-4 control-label">{{Module}}</label>
									<div class="col-sm-6">
										<input type="text" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="module" readonly>
									</div>
								</div>
								<div class="form-group">
									<label class="col-sm-4 control-label">{{Identifiant AMP}}</label>
									<div class="col-sm-6">
										<input type="text" class="eqLogicAttr form-control" data-l1key="configuration" data-l2key="instanceId" readonly>
									</div>
								</div>
							</div>
						</div>

						<!-- Partie droite de l'onglet "Équipement" -->
						<div class="col-lg-6">
							<legend><i class="fas fa-info"></i> {{Informations}}</legend>
							<div class="form-group">
								<label class="col-sm-4 control-label">{{Description}}</label>
								<div class="col-sm-6">
									<textarea class="form-control eqLogicAttr autogrow" data-l1key="comment"></textarea>
								</div>
							</div>
							<div class="form-group">
								<div class="col-sm-10 col-sm-offset-1">
									<div class="alert alert-info cubecodersServer">
										{{Le serveur est interrogé selon les fonctionnalités cron choisies dans la configuration du plugin. Un seul appel au panel AMP met à jour le serveur et toutes ses instances.}}
									</div>
									<div class="alert alert-info cubecodersInstance">
										{{Les commandes de l'instance passent par le serveur AMP. Supprimer l'équipement n'a aucun effet sur l'instance dans AMP ; il sera recréé par la synchronisation automatique si elle est active sur le serveur.}}
									</div>
								</div>
							</div>
						</div>
					</fieldset>
				</form>
			</div><!-- /.tabpanel #eqlogictab-->

			<!-- Onglet des commandes de l'équipement -->
			<div role="tabpanel" class="tab-pane" id="commandtab">
				<a class="btn btn-default btn-sm pull-right cmdAction" data-action="add" style="margin-top:5px;"><i class="fas fa-plus-circle"></i> {{Ajouter une commande}}</a>
				<br><br>
				<div class="table-responsive">
					<table id="table_cmd" class="table table-bordered table-condensed">
						<thead>
							<tr>
								<th class="hidden-xs" style="min-width:50px;width:70px;">ID</th>
								<th style="min-width:200px;width:350px;">{{Nom}}</th>
								<th>{{Type}}</th>
								<th style="min-width:260px;">{{Options}}</th>
								<th>{{Etat}}</th>
								<th style="min-width:80px;width:200px;">{{Actions}}</th>
							</tr>
						</thead>
						<tbody>
						</tbody>
					</table>
				</div>
			</div><!-- /.tabpanel #commandtab-->

		</div><!-- /.tab-content -->
	</div><!-- /.eqLogic -->
</div><!-- /.row row-overflow -->

<!-- Inclusion du fichier javascript du plugin (dossier, nom_du_fichier, extension_du_fichier, id_du_plugin) -->
<?php include_file('desktop', 'cubecoders', 'js', 'cubecoders'); ?>
<!-- Inclusion du fichier javascript du core - NE PAS MODIFIER NI SUPPRIMER -->
<?php include_file('core', 'plugin.template', 'js'); ?>
