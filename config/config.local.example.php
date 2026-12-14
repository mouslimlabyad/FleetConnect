<?php
/**
 * Copy to config/config.local.php on each server (this copy is ignored by Git) and adjust.
 * Without this file the defaults are used: development on WampServer at /fleetconnect.
 */
return [
    'env'      => 'prod',   // 'prod' hides PHP errors from visitors ; 'dev' shows them
    'base_url' => '',       // '' when the site is at the root of the domain (https://fleetconnect.ma/)
];
