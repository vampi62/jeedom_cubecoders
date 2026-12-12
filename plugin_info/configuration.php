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
include_file('core', 'authentification', 'php');
if (!isConnect()) {
  include_file('desktop', '404', 'php');
  die();
}
?>

<form class="form-horizontal">
  <fieldset>
    <div class="alert alert-info">
      {{Fréquence de rafraîchissement des serveurs AMP : activez la fonctionnalité "cron" (toutes les minutes) ou "cron5" (toutes les 5 minutes) dans la section Fonctionnalités de cette page. Une seule des deux peut être active.}}
    </div>
  </fieldset>
</form>
<script>
  /* cron et cron5 rafraîchissent les mêmes serveurs : une seule fréquence à la fois */
  (function() {
    var cron = document.querySelector('input[data-l1key="functionality::cron::enable"]')
    var cron5 = document.querySelector('input[data-l1key="functionality::cron5::enable"]')
    if (!cron || !cron5) {
      return
    }
    cron.addEventListener('change', function(event) {
      if (event.target.checked) {
        cron5.checked = false
      }
    })
    cron5.addEventListener('change', function(event) {
      if (event.target.checked) {
        cron.checked = false
      }
    })
  })()
</script>
