<?php
require_once __DIR__ . '/wp-load.php';

$templates = get_option( 'eccm_email_templates', array() );
$template  = isset( $templates['vivan-intro'] ) ? $templates['vivan-intro'] : null;

if ( ! $template ) {
    echo "Template not found.\n";
    exit(1);
}

$body = eccm_build_email_body( null, $template['message'] );

// Find unique background values and where they appear
preg_match( '/margin:\s*0;padding:\s*0;background:\s*([^;]+);/i', $body, $outer );
echo "Outer wrapper bg:    " . ( isset($outer[1]) ? trim($outer[1]) : 'not matched' ) . "\n";

preg_match( '/max-width:\s*640px[^"]*background:\s*([^;"]+)/i', $body, $card );
echo "Main card (640px) bg: " . ( isset($card[1]) ? trim($card[1]) : 'not matched' ) . "\n";

preg_match( '/padding:24px;background:\s*([^;"]+)/i', $body, $content );
echo "Content area bg:     " . ( isset($content[1]) ? trim($content[1]) : 'not matched' ) . "\n";

preg_match_all( '/border-radius:\s*12px[^"]*background:\s*([^;"]+)/i', $body, $boxes );
echo "Text box bgs:        " . implode(', ', array_unique($boxes[1])) . "\n";

// Show all unique backgrounds
preg_match_all( '/background(?:-color)?:\s*([^;",<>\s][^;",<>]*)/i', $body, $all );
$all_bgs = array_unique(array_map('trim', $all[1]));
sort($all_bgs);
echo "\nAll unique bg colors:\n";
foreach ($all_bgs as $bg) {
    if (strpos($bg, '#') === 0 || strpos($bg, 'rgb') === 0) {
        echo "  " . $bg . "\n";
    }
}
