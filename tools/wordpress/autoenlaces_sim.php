<?php
/* Prueba en local de snippet_autoenlaces.php sin WordPress: aplica el mapa (autoenlaces.json) al HTML guardado de una o varias páginas y
 * lista los enlaces que añadiría. Comprueba además que, quitando los enlaces añadidos, el HTML queda idéntico al original.
 * Uso: php autoenlaces_sim.php /ruta/de/la/pagina/ fichero.html [/otra/ruta/ otro.html ...]
 *      (fichero.html = la página bajada con curl; la ruta es la de la propia página, para que no se enlace a sí misma). */
function esc_url( $u ) { return $u; } function add_filter() {} function add_action() {} function get_option( $n ) { return []; }
require __DIR__ . '/snippet_autoenlaces.php';
$map = json_decode( file_get_contents( __DIR__ . '/autoenlaces.json' ), true );
for ( $i = 1; $i + 1 < $argc; $i += 2 ) {
	$ruta = $argv[ $i ]; $h = file_get_contents( $argv[ $i + 1 ] );
	$a = strpos( $h, '<div data-elementor-type="wp-p' ); $b = strpos( $h, 'data-elementor-type="footer"' );
	$main = ( $a !== false && $b !== false ) ? substr( $h, $a, $b - $a ) : $h;
	$new = zp_al_aplicar( $main, $map, $ruta, 5 );
	preg_match_all( '/<a href="([^"]+)" data-zp-al="1">(.*?)<\/a>/s', $new, $m );
	$ok = preg_replace( '/<a href="[^"]+" data-zp-al="1">(.*?)<\/a>/s', '$1', $new ) === $main;
	echo $ruta, ' — ', count( $m[0] ), ' enlaces, HTML ', $ok ? 'íntegro' : 'ALTERADO', "\n";
	foreach ( $m[1] as $k => $d ) { echo '   «', $m[2][ $k ], '» → ', $d, "\n"; }
}
