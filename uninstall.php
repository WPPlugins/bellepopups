<?php
/**
 * Uninstall handler for BellePopups.
 *
 * @package BellePopups
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

/*
 * BellePopups conserva las campañas creadas por el usuario al desinstalar.
 * No se eliminan contenidos automáticamente para evitar pérdidas de datos
 * accidentales. Una opción explícita de borrado puede añadirse en una fase
 * futura si el producto lo requiere.
 */

delete_option( 'bellepopups_cache_version' );
