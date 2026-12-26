<?php
/**
 * Block registration for RAN Shop Teaser for Ecwid.
 *
 * @package RAN_Ecwid_Shop_Teaser
 */

namespace RAN\EcwidShopTeaser;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Registers the block from its built files.
 */
final class Blocks {
	/**
	 * Register the block, or warn administrators when its built files are missing.
	 *
	 * @return void
	 */
	public static function register(): void {
		if ( ! function_exists( 'register_block_type' ) ) {
			return;
		}

		$block_directory = self::block_directory();

		if ( '' === $block_directory ) {
			self::register_missing_build_notice();
			return;
		}

		register_block_type( $block_directory );
	}

	/**
	 * Find the built block, and check that every file its metadata needs is there.
	 *
	 * The source folder can't stand in for it, because the metadata refers to
	 * bundled scripts and styles that only exist after a build.
	 *
	 * @return string Path to the built block, or an empty string when a file is missing.
	 */
	private static function block_directory(): string {
		$block_directory = RAN_ECWID_SHOP_TEASER_PLUGIN_DIR . 'build/blocks/ecwid-shop-teaser';
		$required_files  = array(
			'block.json',
			'index.js',
			'index.asset.php',
			'index.css',
			'style-index.css',
			'render.php',
		);

		foreach ( $required_files as $required_file ) {
			if ( ! is_readable( $block_directory . '/' . $required_file ) ) {
				return '';
			}
		}

		return $block_directory;
	}

	/**
	 * Queue a notice for people who can fix a missing build by reinstalling the plugin.
	 *
	 * @return void
	 */
	private static function register_missing_build_notice(): void {
		if ( ! is_admin() || ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		add_action( 'admin_notices', array( self::class, 'render_missing_build_notice' ) );
	}

	/**
	 * Print the notice that says the built files are missing and how to recover.
	 *
	 * @return void
	 */
	public static function render_missing_build_notice(): void {
		?>
		<div class="notice notice-error">
			<p><?php esc_html_e( 'RAN Shop Teaser for Ecwid could not register because its compiled build assets are missing. Reinstall the complete plugin package, including build/blocks/.', 'ran-shop-teaser-for-ecwid' ); ?></p>
		</div>
		<?php
	}
}
