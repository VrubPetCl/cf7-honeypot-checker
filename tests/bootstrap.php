<?php

define( 'ABSPATH', dirname( __DIR__ ) . '/' );

require_once ABSPATH . 'cf7-spam-filter/includes/class-cf7sf-matcher.php';
// Need rule and ruleset classes as well
require_once ABSPATH . 'cf7-spam-filter/includes/class-cf7sf-rule.php';
require_once ABSPATH . 'cf7-spam-filter/includes/class-cf7sf-ruleset.php';
