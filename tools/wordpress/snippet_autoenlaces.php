<?php
/* Zona Proindiviso — enlaces internos automáticos dentro del texto (snippet nuevo del 11/11/2026, global).
 * Por qué: Search Console (12/10-08/11) muestra que las páginas que ya salen en posiciones 4-20 (diccionario y blog) reciben 1-9 enlaces
 * internos y casi todos desde botones «También te puede interesar». Este filtro convierte en enlace la PRIMERA mención de una frase del mapa
 * dentro de los párrafos de texto, al pintar la página (no toca lo guardado: desactivar el snippet lo deshace todo).
 * Dónde actúa: solo en fichas de /blog/, /diccionario-del-proindiviso/, /impuestos-del-proindiviso/ y /modelos-documentos-proindiviso/
 *   (nunca en la portada, las páginas de ciudades ni las comerciales, que son las que traen contactos).
 * Qué párrafos: secciones con H2 que no llevan formulario, botones, preguntas plegables, índice, tabla ni el texto de un modelo; párrafos de
 *   25 palabras o más y sin enlaces. Nunca en títulos, negritas, botones, migas ni llamadas a la acción. Se subrayan en naranja (CSS propio).
 * Límites: 5 enlaces por página, 1 por párrafo, 2 por sección, 1 por destino; no enlaza a la propia página ni a un destino que la página ya enlaza.
 * Mapa: opción `zp_autoenlaces` = { "frase en minúsculas": ["/ruta/", peso] } (la genera tools/wordpress/autoenlaces.py; gana el peso mayor,
 *   y a igual peso la mención que aparece antes). Frases largas antes que cortas («usufructo viudal» antes que «usufructo»). */
function zp_al_mapa() {
	static $m = null;
	if ( $m === null ) {
		$m = get_option( 'zp_autoenlaces' ); if ( ! is_array( $m ) ) { $m = []; }
		foreach ( $m as $k => $v ) { if ( ! is_array( $v ) || ! isset( $v[0], $v[1] ) || ! is_string( $v[0] ) || $v[0] === '' || $v[0][0] !== '/' ) { unset( $m[ $k ] ); } }
	}
	return $m;
}
function zp_al_negrita( $tag, $n ) { // lleva la cuenta de si estamos dentro de una negrita: ahí no se enlaza
	if ( preg_match( '/^.\/(strong|b)\b/i', $tag ) ) { return max( 0, $n - 1 ); }
	if ( preg_match( '/^.(strong|b)\b/i', $tag ) ) { return $n + 1; }
	return $n;
}
function zp_al_aplicar( $content, $map, $self, $max = 5 ) {
	if ( ! $map ) { return $content; }
	$lt = chr( 60 );
	$frases = array_map( 'strval', array_keys( $map ) );
	usort( $frases, function ( $a, $b ) { return mb_strlen( $b ) <=> mb_strlen( $a ); } );
	$rx = '/(?<![\p{L}\p{N}])(' . implode( '|', array_map( function ( $f ) { return preg_quote( $f, '/' ); }, $frases ) ) . ')(?![\p{L}\p{N}])/iu';
	$rp = '/' . $lt . 'p\b[^>]*>(.*?)' . $lt . '\/p>/is';
	$rt = '/(' . $lt . '[^>]+>)/';
	$secs = preg_split( '/(' . $lt . 'section\b.*?' . $lt . '\/section>)/is', $content, -1, PREG_SPLIT_DELIM_CAPTURE );
	if ( ! is_array( $secs ) ) { return $content; }
	$cands = []; $orden = 0;
	foreach ( $secs as $si => $sec ) {
		if ( $si % 2 === 0 ) { continue; }
		if ( ! preg_match( '/' . $lt . 'h2\b[^>]*>(.*?)' . $lt . '\/h2>/is', $sec, $h ) ) { continue; }
		if ( preg_match( '/' . $lt . '(form|details|nav|button|blockquote|mark|table|select)\b|e-button-base/i', $sec ) ) { continue; }
		if ( stripos( $h[1], 'Fuentes' ) !== false ) { continue; }
		if ( ! preg_match_all( $rp, $sec, $pm ) ) { continue; }
		foreach ( $pm[1] as $pi => $inner ) {
			if ( stripos( $inner, $lt . 'a ' ) !== false ) { continue; }
			$plano = trim( preg_replace( '/' . $lt . '[^>]+>/', ' ', $inner ) );
			if ( $plano === '' || count( preg_split( '/\s+/u', $plano ) ) < 25 ) { continue; }
			$vistos = []; $neg = 0;
			foreach ( preg_split( $rt, $inner, -1, PREG_SPLIT_DELIM_CAPTURE ) as $ni => $nd ) {
				if ( $ni % 2 ) { $neg = zp_al_negrita( $nd, $neg ); continue; }
				if ( $neg > 0 || $nd === '' || ! preg_match_all( $rx, $nd, $mm ) ) { continue; }
				foreach ( $mm[1] as $hit ) {
					$k = mb_strtolower( $hit );
					if ( ! isset( $map[ $k ] ) ) { continue; }
					$d = $map[ $k ][0];
					if ( isset( $vistos[ $d ] ) ) { continue; }
					$vistos[ $d ] = 1;
					$cands[] = [ 'w' => (int) $map[ $k ][1], 'o' => $orden++, 's' => $si, 'p' => $pi, 'd' => $d ];
				}
			}
		}
	}
	if ( ! $cands ) { return $content; }
	usort( $cands, function ( $a, $b ) { return $b['w'] <=> $a['w'] ?: $a['o'] <=> $b['o']; } );
	$eleg = []; $porSec = []; $usado = []; $n = 0; $ya = [];
	foreach ( $cands as $c ) {
		if ( $n >= $max ) { break; }
		$d = $c['d'];
		if ( $d === $self || isset( $usado[ $d ] ) || isset( $eleg[ $c['s'] ][ $c['p'] ] ) || ( $porSec[ $c['s'] ] ?? 0 ) >= 2 ) { continue; }
		if ( ! isset( $ya[ $d ] ) ) { $ya[ $d ] = ( strpos( $content, 'href="' . $d . '"' ) !== false || strpos( $content, 'href="https://zonaproindiviso.com' . $d . '"' ) !== false ); }
		if ( $ya[ $d ] ) { continue; }
		$eleg[ $c['s'] ][ $c['p'] ] = $d; $usado[ $d ] = 1; $porSec[ $c['s'] ] = ( $porSec[ $c['s'] ] ?? 0 ) + 1; $n++;
	}
	foreach ( $eleg as $si => $pars ) {
		$i = -1;
		$nuevo = preg_replace_callback( $rp, function ( $m ) use ( &$i, $pars, $map, $rx, $rt, $lt ) {
			$i++;
			if ( ! isset( $pars[ $i ] ) ) { return $m[0]; }
			$d = $pars[ $i ]; $hecho = false; $neg = 0;
			$nodes = preg_split( $rt, $m[1], -1, PREG_SPLIT_DELIM_CAPTURE );
			foreach ( $nodes as $ni => $nd ) {
				if ( $ni % 2 ) { $neg = zp_al_negrita( $nd, $neg ); continue; }
				if ( $neg > 0 || $hecho || $nd === '' ) { continue; }
				$r = preg_replace_callback( $rx, function ( $x ) use ( &$hecho, $d, $map, $lt ) {
					if ( $hecho ) { return $x[0]; }
					$k = mb_strtolower( $x[1] );
					if ( ! isset( $map[ $k ] ) || $map[ $k ][0] !== $d ) { return $x[0]; }
					$hecho = true;
					return $lt . 'a href="' . esc_url( $d ) . '" data-zp-al="1">' . $x[0] . $lt . '/a>';
				}, $nd );
				if ( is_string( $r ) ) { $nodes[ $ni ] = $r; }
			}
			return substr( $m[0], 0, strlen( $m[0] ) - strlen( $m[1] ) - 4 ) . implode( '', $nodes ) . $lt . '/p>';
		}, $secs[ $si ] );
		if ( is_string( $nuevo ) ) { $secs[ $si ] = $nuevo; }
	}
	return implode( '', $secs );
}
function zp_al_filtro( $content ) {
	static $hecho = [];
	if ( is_admin() || wp_doing_ajax() || ! is_singular() || isset( $_GET['elementor-preview'] ) ) { return $content; }
	$id = get_queried_object_id();
	if ( ! $id || isset( $hecho[ $id ] ) || strpos( $content, 'data-elementor-id="' . $id . '"' ) === false ) { return $content; }
	$ruta = (string) wp_parse_url( get_permalink( $id ), PHP_URL_PATH );
	if ( ! preg_match( '#^/(blog|diccionario-del-proindiviso|impuestos-del-proindiviso|modelos-documentos-proindiviso)/[^/]+/$#', $ruta ) || substr( $ruta, -15 ) === '-por-comunidad/' ) { return $content; }
	$hecho[ $id ] = 1;
	return zp_al_aplicar( $content, zp_al_mapa(), $ruta, 5 );
}
add_action( 'wp_head', function () { // que se vean como enlaces: el texto de los párrafos no subraya los enlaces por defecto
	if ( ! is_singular() ) { return; }
	$t = 'sty' . 'le';
	echo '<' . $t . ' id="zp-al-css">a[data-zp-al]{color:inherit;text-decoration:underline;text-decoration-color:#e87524;text-decoration-thickness:1.5px;text-underline-offset:3px}a[data-zp-al]:hover{color:#e87524}</' . $t . '>';
}, 99 );
add_filter( 'elementor/frontend/the_content', 'zp_al_filtro', 40 );
add_filter( 'the_content', 'zp_al_filtro', 120 );
