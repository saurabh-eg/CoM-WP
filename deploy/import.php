<?php
/**
 * Loads site.sql into an empty database. Uses PHP's mysqli, so the image needs no MySQL client.
 * Exit codes: 0 imported, 1 database not reachable yet, 2 already installed, 3 import failed.
 */
mysqli_report( MYSQLI_REPORT_OFF );
[ $host, $port ] = array_pad( explode( ':', getenv( 'WORDPRESS_DB_HOST' ) ), 2, 3306 );
$db = @new mysqli( $host, getenv( 'WORDPRESS_DB_USER' ), getenv( 'WORDPRESS_DB_PASSWORD' ), getenv( 'WORDPRESS_DB_NAME' ), (int) $port );
if ( $db->connect_errno ) {
	exit( 1 );
}
$prefix = getenv( 'WORDPRESS_TABLE_PREFIX' ) ?: 'wp_';
if ( $db->query( "SHOW TABLES LIKE '{$prefix}options'" )->num_rows ) {
	exit( 2 );
}
$db->set_charset( 'utf8mb4' );
$db->query( "SET SESSION sql_mode = ''" ); // WordPress tables use zero-date defaults that strict mode rejects
if ( ! $db->multi_query( file_get_contents( __DIR__ . '/site.sql' ) ) ) {
	fwrite( STDERR, "Import failed: {$db->error}\n" );
	exit( 3 );
}
do {
	( $result = $db->store_result() ) && $result->free();
} while ( $db->more_results() && $db->next_result() );
if ( $db->errno ) {
	fwrite( STDERR, "Import failed: {$db->error}\n" );
	exit( 3 );
}
echo "Imported site.sql\n";
