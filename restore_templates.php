<?php
require_once __DIR__ . '/wp-load.php';

// Force-refresh all default templates with fresh HTML from the current code.
$defaults = eccm_get_default_templates();
$existing = get_option( 'eccm_email_templates', array() );

$refreshed = 0;
foreach ( $defaults as $id => $template ) {
    $existing[ $id ] = $template;
    echo "Refreshed: " . $template['name'] . " ($id)\n";
    $refreshed++;
}

update_option( 'eccm_email_templates', $existing );
echo "\nDone. $refreshed templates refreshed in the database.\n";
