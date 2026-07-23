<?php
declare(strict_types=1);

use Cake\Core\Configure;

Configure::load('Passbolt/Requests.config', 'default', true);

$meshCentralUrlPath = 'meshCentral.url';
$whiteList = Configure::read('passbolt.plugins.requests.settingsVisibility.whiteList', []);
$whiteListPublic = Configure::read('passbolt.plugins.requests.settingsVisibility.whiteListPublic', []);

$whiteList[] = $meshCentralUrlPath;
$whiteListPublic[] = $meshCentralUrlPath;

Configure::write('passbolt.plugins.requests.settingsVisibility.whiteList', array_values(array_unique($whiteList)));
Configure::write(
    'passbolt.plugins.requests.settingsVisibility.whiteListPublic',
    array_values(array_unique($whiteListPublic))
);
Configure::write('passbolt.plugins.requests.meshCentral.url', env('MESH_CENTRAL_URL', null));
