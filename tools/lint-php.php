<?php
/**
 * Syntax-check every PHP file shipped with the plugin.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

// phpcs:disable WordPress.WP.AlternativeFunctions, WordPress.PHP.DiscouragedPHPFunctions.system_calls_proc_open -- Standalone CLI process; WordPress and its filesystem API are not loaded.

$ran_ecwid_root      = dirname( __DIR__ );
$ran_ecwid_skip_dirs = array( '.git', 'node_modules', 'vendor' );
$ran_ecwid_errors    = array();
$ran_ecwid_iterator  = new RecursiveIteratorIterator(
	new RecursiveDirectoryIterator( $ran_ecwid_root, FilesystemIterator::SKIP_DOTS )
);

foreach ( $ran_ecwid_iterator as $ran_ecwid_file ) {
	$ran_ecwid_relative_path = ltrim( str_replace( $ran_ecwid_root, '', $ran_ecwid_file->getPathname() ), DIRECTORY_SEPARATOR );
	$ran_ecwid_path_parts    = explode( DIRECTORY_SEPARATOR, $ran_ecwid_relative_path );

	if ( array_intersect( $ran_ecwid_skip_dirs, $ran_ecwid_path_parts ) || 'php' !== $ran_ecwid_file->getExtension() ) {
		continue;
	}

	$ran_ecwid_process = proc_open(
		array( PHP_BINARY, '-l', $ran_ecwid_file->getPathname() ),
		array(
			1 => array( 'pipe', 'w' ),
			2 => array( 'pipe', 'w' ),
		),
		$ran_ecwid_pipes
	);

	if ( ! is_resource( $ran_ecwid_process ) ) {
		$ran_ecwid_errors[] = 'Could not start PHP lint for ' . $ran_ecwid_relative_path;
		continue;
	}

	$ran_ecwid_output      = stream_get_contents( $ran_ecwid_pipes[1] ) . stream_get_contents( $ran_ecwid_pipes[2] );
	$ran_ecwid_exit_status = proc_close( $ran_ecwid_process );

	if ( 0 !== $ran_ecwid_exit_status ) {
		$ran_ecwid_errors[] = trim( $ran_ecwid_output );
	}
}

if ( $ran_ecwid_errors ) {
	fwrite( STDERR, implode( PHP_EOL, $ran_ecwid_errors ) . PHP_EOL );
	exit( 1 );
}

fwrite( STDOUT, "PHP syntax check passed.\n" );
