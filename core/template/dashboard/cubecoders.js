/* Contrôleur des widgets cubecoders (serveur AMP et instance).
 *
 * Fichier statique : chargé une seule fois par page (voir parts/footer.html) et mis en
 * cache par le navigateur. Il initialise chaque widget présent dans la page qui ne l'est pas
 * encore. Le balisage et les styles sont dans les templates de type et dans parts/.
 *
 * JavaScript natif uniquement : doit fonctionner sans jQuery ni Bootstrap.
 */
(function () {
	'use strict';

	if (window.cubecodersWidget) {
		window.cubecodersWidget.init();
		return;
	}

	/* Widgets affichés, indexés par data-eqLogic_uid */
	var widgets = {};
	var TRUE_VALUES = ['1', 'true', 'on', 'yes'];
	/* Commandes proposées selon l'état de l'application (ApplicationState AMP) ; état absent : aucune */
	var ACTIONS = {
		'0': ['start'],
		'5': ['kill'],
		'7': ['kill'],
		'10': ['kill'],
		'20': ['stop', 'restart', 'kill'],
		'30': ['kill'],
		'40': ['kill'],
		'45': ['kill'],
		'50': ['start', 'kill'],
		'100': ['start', 'kill']
	};
	/* Commandes info d'une instance affichées dans le widget de son serveur */
	var INSTANCE_FIELDS = ['appState', 'appStateText', 'running', 'module', 'users', 'usersMax'];

	function find(uid) {
		return document.querySelector('.cubecoders-widget[data-eqLogic_uid="' + uid + '"]');
	}

	/* Une seule fonction pour toutes les commandes et tous les affichages : le core ne l'abonne
	   qu'une fois par commande, même après de nombreux ré-affichages */
	function dispatch(_options) {
		Object.keys(widgets).forEach(function (uid) {
			var cc = widgets[uid];
			var key = cc.keys[_options.cmd_id];
			if (key && cc.root()) {
				cc.set(key, _options.display_value, _options);
			}
		});
	}

	/* Clé d'une commande d'instance dans le widget du serveur */
	function instanceKey(instance, logicalId) {
		return 'i' + instance.eqId + '.' + logicalId;
	}

	/* Commandes d'instance (start, stop, restart, kill) proposées pour un état AMP ;
	   instance arrêtée (running connu et faux) : seul le démarrage, assuré par le contrôleur */
	function actionsFor(cc, state, running) {
		if (running !== undefined && running !== null && String(running) !== '' && !cc.truthy(running)) {
			return ['start'];
		}
		var key = String(parseInt(state, 10));
		return ACTIONS.hasOwnProperty(key) ? ACTIONS[key] : [];
	}

	/* ====================================================================== Socle */
	function createWidget(element) {
		var uid = element.getAttribute('data-eqLogic_uid');
		var data = {};
		try {
			data = JSON.parse(element.querySelector('.cc-data').getAttribute('data-json'));
		} catch (error) {
			console.error('cubecoders : données du widget invalides', error);
		}
		data.cmds = data.cmds || {};
		var handlers = {};

		var cc = {
			data: data,
			state: {},
			/* Commandes info affichées : clé du widget => {id, value, collectDate}, et id => clé */
			infos: {},
			keys: {},
			// La racine est recherchée à chaque fois : le core peut la remplacer lors d'un rafraîchissement.
			root: function () {
				return find(uid);
			},
			q: function (selector) {
				var root = cc.root();
				return root ? root.querySelector(selector) : null;
			},
			qa: function (selector) {
				var root = cc.root();
				return root ? Array.prototype.slice.call(root.querySelectorAll(selector)) : [];
			},
			text: function (key) {
				var node = cc.q('.cc-i18n [data-cc-text="' + key + '"]');
				return node ? node.textContent.trim() : key;
			},
			/* Déclare une commande info à suivre sous la clé donnée */
			watch: function (key, cmd) {
				if (cmd && cmd.id) {
					cc.infos[key] = cmd;
					cc.keys[cmd.id] = key;
				}
			},
			/* Repère d'une commande action : le core anime l'icône "rafraîchir" du widget qui contient .cmd[data-cmd_id] */
			marker: function (cmdId) {
				var marker = document.createElement('span');
				marker.className = 'cmd';
				marker.setAttribute('data-cmd_id', cmdId);
				cc.q('.cc-data').appendChild(marker);
			},
			/* Exécute une commande action par son id Jeedom (confirmation optionnelle : clé de texte) */
			execId: function (id, confirmKey) {
				var run = function () { jeedom.cmd.execute({id: id}); };
				if (confirmKey) {
					cc.confirm(cc.text(confirmKey), run);
				} else {
					run();
				}
			},
			/* Exécute une commande action de l'équipement */
			exec: function (logicalId, confirmKey) {
				var cmd = data.cmds[logicalId];
				if (!cmd) {
					console.warn('cubecoders : commande inconnue ' + logicalId);
					return;
				}
				cc.execId(cmd.id, confirmKey);
			},
			/* Abonnement à la valeur d'une clé */
			on: function (key, callback) {
				(handlers[key] = handlers[key] || []).push(callback);
			},
			set: function (key, value, options) {
				options = options || {};
				cc.state[key] = value;
				cc.qa('[data-cc-value="' + key + '"]').forEach(function (node) {
					node.textContent = cc.format(value, node.getAttribute('data-cc-format'));
					if (options.collectDate) {
						node.setAttribute('title', cc.text('valueOf') + ' ' + options.collectDate);
					}
				});
				(handlers[key] || []).forEach(function (callback) {
					try {
						callback(value, options, key);
					} catch (error) {
						console.error('cubecoders : ' + key, error);
					}
				});
			},
			/* Attribut d'état posé sur la racine (data-cc-<nom>), utilisé par le CSS */
			flag: function (name, value) {
				var root = cc.root();
				if (root) {
					root.setAttribute('data-cc-' + name, value === undefined || value === null ? '' : String(value));
				}
			},
			truthy: function (value) {
				if (value === true) {
					return true;
				}
				var text = String(value === undefined || value === null ? '' : value).trim().toLowerCase();
				if (TRUE_VALUES.indexOf(text) !== -1) {
					return true;
				}
				var number = parseFloat(text);
				return !isNaN(number) && number > 0;
			},
			format: function (value, format) {
				if (format === 'int') {
					var number = parseFloat(value);
					return isNaN(number) ? '-' : String(Math.round(number));
				}
				return (value === undefined || value === null || value === '') ? '-' : String(value);
			},
			confirm: function (message, callback) {
				if (typeof jeeDialog !== 'undefined' && typeof jeeDialog.confirm === 'function') {
					jeeDialog.confirm(message, function (result) {
						if (result) {
							callback();
						}
					});
				} else if (window.confirm(message)) {
					callback();
				}
			}
		};

		Object.keys(data.cmds).forEach(function (logicalId) {
			if (data.cmds[logicalId].type === 'info') {
				cc.watch(logicalId, data.cmds[logicalId]);
			}
		});

		/* ---- États communs ---- */
		cc.on('status', function (value) {
			cc.flag('status', String(value || '').toUpperCase());
		});
		cc.on('msg', function (value) {
			cc.flag('msg', String(value || '').trim() === '' ? '0' : '1');
		});
		return cc;
	}

	/* ====================================================================== Boutons, sections, panneaux */
	function setupControls(cc) {
		Object.keys(cc.data.cmds).forEach(function (logicalId) {
			if (cc.data.cmds[logicalId].type === 'action' && logicalId !== 'refresh') {
				cc.marker(cc.data.cmds[logicalId].id);
			}
		});

		/* Commande "rafraîchir" absente ou masquée : pas d'icône, comme sur les widgets standard */
		var refreshIcon = cc.q('.widget-name .cmd.refresh');
		if (refreshIcon && refreshIcon.getAttribute('data-cmd_id') === '') {
			refreshIcon.remove();
		}

		/* Boutons d'action : data-cc-exec (logicalId), data-cc-confirm (clé du texte de confirmation) */
		cc.qa('[data-cc-exec]').forEach(function (button) {
			button.addEventListener('click', function () {
				cc.exec(button.getAttribute('data-cc-exec'), button.getAttribute('data-cc-confirm'));
			});
		});

		/* Sections repliables */
		cc.qa('.cc-section-title').forEach(function (title) {
			title.addEventListener('click', function () {
				title.closest('.cc-section').classList.toggle('cc-collapsed');
			});
		});

		/* Panneaux : une icône par panneau présent, barre masquée s'il n'y en a qu'un */
		var panels = 0;
		cc.qa('[data-cc-show-panel]').forEach(function (button) {
			var name = button.getAttribute('data-cc-show-panel');
			if (!cc.q('.cc-panel-' + name)) {
				button.style.display = 'none';
				return;
			}
			panels++;
			button.addEventListener('click', function () {
				cc.flag('panel', name);
			});
		});
		cc.flag('footer', panels > 1 ? '1' : '0');
	}

	/* ====================================================================== Widget d'une instance */
	function setupInstance(cc) {
		/* Commandes proposées selon l'état AMP de l'application et l'activité de l'instance */
		function updateActions() {
			var allowed = actionsFor(cc, cc.state.appState, cc.state.running);
			cc.qa('.cc-actions [data-cc-exec]').forEach(function (button) {
				button.style.display = allowed.indexOf(button.getAttribute('data-cc-exec')) === -1 ? 'none' : '';
			});
		}
		cc.on('appState', updateActions);
		cc.on('running', updateActions);
		/* Ressources affichées seulement quand l'instance tourne */
		cc.on('running', function (value) {
			cc.flag('running', cc.truthy(value) ? '1' : '0');
		});
		cc.qa('.cc-server-name').forEach(function (node) {
			node.textContent = cc.data.server ? cc.data.server : cc.text('noServer');
		});
	}

	/* ====================================================================== Widget d'un serveur : tableau des instances */
	function setupServer(cc) {
		var instances = Array.isArray(cc.data.instances) ? cc.data.instances : [];
		var tbody = cc.q('.cc-instances tbody');
		var template = cc.q('template.cc-instance-row');
		if (!tbody || !template) {
			return;
		}
		tbody.textContent = '';
		if (instances.length === 0) {
			var emptyRow = document.createElement('tr');
			var emptyCell = document.createElement('td');
			emptyCell.colSpan = 4;
			emptyCell.className = 'cc-empty';
			emptyCell.textContent = cc.text('noInstance');
			emptyRow.appendChild(emptyCell);
			tbody.appendChild(emptyRow);
			return;
		}

		var fragment = document.createDocumentFragment();
		instances.forEach(function (instance) {
			var cmds = instance.cmds || {};
			var row = template.content.firstElementChild.cloneNode(true);
			row.setAttribute('data-cc-instance', instance.eqId);
			row.querySelector('.cc-name').textContent = instance.name;
			row.querySelectorAll('[data-cc-field]').forEach(function (node) {
				node.setAttribute('data-cc-value', instanceKey(instance, node.getAttribute('data-cc-field')));
			});
			row.querySelectorAll('[data-cc-action]').forEach(function (button) {
				var cmd = cmds[button.getAttribute('data-cc-action')];
				if (!cmd) {
					button.remove();
					return;
				}
				cc.marker(cmd.id);
				button.addEventListener('click', function () {
					cc.execId(cmd.id, button.getAttribute('data-cc-confirm'));
				});
			});
			fragment.appendChild(row);
		});
		tbody.appendChild(fragment);

		instances.forEach(function (instance) {
			/* Commandes de la ligne proposées selon l'état AMP et l'activité de l'instance */
			function updateActions() {
				var allowed = actionsFor(cc, cc.state[instanceKey(instance, 'appState')], cc.state[instanceKey(instance, 'running')]);
				cc.qa('tr[data-cc-instance="' + instance.eqId + '"] [data-cc-action]').forEach(function (button) {
					button.style.display = allowed.indexOf(button.getAttribute('data-cc-action')) === -1 ? 'none' : '';
				});
			}
			cc.on(instanceKey(instance, 'appState'), updateActions);
			cc.on(instanceKey(instance, 'running'), updateActions);
			INSTANCE_FIELDS.forEach(function (logicalId) {
				cc.watch(instanceKey(instance, logicalId), instance.cmds ? instance.cmds[logicalId] : null);
			});
			updateActions();
		});
	}

	/* ====================================================================== Démarrage */
	var TYPES = {server: setupServer, instance: setupInstance};

	function start(element) {
		var uid = element.getAttribute('data-eqLogic_uid');
		var cc = widgets[uid] = createWidget(element);
		element.ccStarted = true;
		[setupControls, TYPES[cc.data.type]].forEach(function (setup) {
			try {
				if (setup) {
					setup(cc);
				}
			} catch (error) {
				console.error('cubecoders', error);
			}
		});
		var keys = Object.keys(cc.infos);
		keys.forEach(function (key) {
			jeedom.cmd.addUpdateFunction(cc.infos[key].id, dispatch);
		});
		keys.forEach(function (key) {
			var cmd = cc.infos[key];
			cc.set(key, cmd.value, {collectDate: cmd.collectDate, initial: true});
		});
	}

	window.cubecodersWidget = {
		init: function () {
			// Oublie les widgets qui ne sont plus affichés
			Object.keys(widgets).forEach(function (uid) {
				if (!find(uid)) {
					delete widgets[uid];
				}
			});
			document.querySelectorAll('.cubecoders-widget').forEach(function (element) {
				if (!element.ccStarted) {
					start(element);
				}
			});
		}
	};
	window.cubecodersWidget.init();
})();
