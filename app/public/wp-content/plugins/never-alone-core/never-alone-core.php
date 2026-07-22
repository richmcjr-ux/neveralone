<?php
/**
 * Plugin Name: Never Alone Core
 * Description: Registers VR game lobbies, lobby creation forms, lobby pages, and join handling.
 * Version: 1.0.1-test
 * Author: VR Game Lobby Core
 * Text Domain: never-alone-core
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'NEVER_ALONE_CORE_FILE' ) ) {
	define( 'NEVER_ALONE_CORE_FILE', __FILE__ );
}

if ( ! defined( 'NEVER_ALONE_CORE_PATH' ) ) {
	define( 'NEVER_ALONE_CORE_PATH', plugin_dir_path( __FILE__ ) );
}

if ( ! defined( 'NEVER_ALONE_CORE_URL' ) ) {
	define( 'NEVER_ALONE_CORE_URL', plugin_dir_url( __FILE__ ) );
}

if ( ! defined( 'NEVER_ALONE_CORE_VERSION' ) ) {
	define( 'NEVER_ALONE_CORE_VERSION', '1.0.1-test' );
}

if ( ! defined( 'NEVER_ALONE_CORE_BOOTSTRAP_ERROR_OPTION' ) ) {
	define( 'NEVER_ALONE_CORE_BOOTSTRAP_ERROR_OPTION', 'never_alone_core_bootstrap_error' );
}

if ( ! function_exists( 'never_alone_core_normalize_path' ) ) {
	function never_alone_core_normalize_path( $path ) {
		$real_path = realpath( $path );
		$path      = false === $real_path ? $path : $real_path;

		return strtolower( str_replace( '\\', '/', (string) $path ) );
	}
}

if ( ! function_exists( 'never_alone_core_set_bootstrap_error' ) ) {
	function never_alone_core_set_bootstrap_error( $message ) {
		$GLOBALS['never_alone_core_bootstrap_error'] = (string) $message;

		if ( function_exists( 'update_option' ) ) {
			update_option( NEVER_ALONE_CORE_BOOTSTRAP_ERROR_OPTION, (string) $message, false );
		}
	}
}

if ( ! function_exists( 'never_alone_core_clear_bootstrap_error' ) ) {
	function never_alone_core_clear_bootstrap_error() {
		unset( $GLOBALS['never_alone_core_bootstrap_error'] );

		if ( function_exists( 'delete_option' ) ) {
			delete_option( NEVER_ALONE_CORE_BOOTSTRAP_ERROR_OPTION );
		}
	}
}

if ( ! function_exists( 'never_alone_core_get_class_file' ) ) {
	function never_alone_core_get_class_file() {
		return NEVER_ALONE_CORE_PATH . 'includes/class-vr-game-lobby-core.php';
	}
}

if ( ! function_exists( 'never_alone_core_load_class' ) ) {
	function never_alone_core_load_class() {
		$class_file = never_alone_core_get_class_file();

		if ( ! file_exists( $class_file ) ) {
			never_alone_core_set_bootstrap_error(
				sprintf(
					'Missing required file: %s. Upload the full never-alone-core folder, including the includes directory.',
					$class_file
				)
			);

			return false;
		}

		if ( class_exists( 'VR_Game_Lobby_Core', false ) ) {
			$reflection  = new ReflectionClass( 'VR_Game_Lobby_Core' );
			$loaded_file = $reflection->getFileName();

			if ( $loaded_file && never_alone_core_normalize_path( $loaded_file ) !== never_alone_core_normalize_path( $class_file ) ) {
				never_alone_core_set_bootstrap_error(
					sprintf(
						'Another plugin already loaded VR_Game_Lobby_Core from %s. Deactivate/delete duplicate Never Alone Core or Loader plugins, then activate this plugin again.',
						$loaded_file
					)
				);

				return false;
			}

			never_alone_core_clear_bootstrap_error();
			return true;
		}

		try {
			require_once $class_file;
		} catch ( Throwable $error ) {
			never_alone_core_set_bootstrap_error(
				sprintf(
					'Could not load %s on line %d: %s',
					$class_file,
					$error->getLine(),
					$error->getMessage()
				)
			);

			return false;
		}

		if ( ! class_exists( 'VR_Game_Lobby_Core', false ) ) {
			never_alone_core_set_bootstrap_error(
				sprintf(
					'Class VR_Game_Lobby_Core was not found after loading %s.',
					$class_file
				)
			);

			return false;
		}

		never_alone_core_clear_bootstrap_error();
		return true;
	}
}

if ( ! function_exists( 'never_alone_core_init' ) ) {
	function never_alone_core_init() {
		if ( ! never_alone_core_load_class() ) {
			return;
		}

		if ( is_callable( array( 'VR_Game_Lobby_Core', 'init' ) ) ) {
			VR_Game_Lobby_Core::init();
		}
	}
}

if ( ! function_exists( 'never_alone_core_activate' ) ) {
	function never_alone_core_activate() {
		never_alone_core_clear_bootstrap_error();

		if ( never_alone_core_load_class() && is_callable( array( 'VR_Game_Lobby_Core', 'activate' ) ) ) {
			VR_Game_Lobby_Core::activate();
			return;
		}

		if ( function_exists( 'flush_rewrite_rules' ) ) {
			flush_rewrite_rules();
		}
	}
}

if ( ! function_exists( 'never_alone_core_deactivate' ) ) {
	function never_alone_core_deactivate() {
		never_alone_core_clear_bootstrap_error();

		if ( never_alone_core_load_class() && is_callable( array( 'VR_Game_Lobby_Core', 'deactivate' ) ) ) {
			VR_Game_Lobby_Core::deactivate();
		}

		if ( function_exists( 'flush_rewrite_rules' ) ) {
			flush_rewrite_rules();
		}
	}
}

if ( ! function_exists( 'never_alone_core_render_bootstrap_error_notice' ) ) {
	function never_alone_core_render_bootstrap_error_notice() {
		if ( ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		$message = isset( $GLOBALS['never_alone_core_bootstrap_error'] ) ? $GLOBALS['never_alone_core_bootstrap_error'] : '';

		if ( ! $message && function_exists( 'get_option' ) ) {
			$message = get_option( NEVER_ALONE_CORE_BOOTSTRAP_ERROR_OPTION, '' );
		}

		if ( ! $message ) {
			return;
		}
		?>
		<div class="notice notice-error">
			<p><strong>Never Alone Core:</strong> <?php echo esc_html( $message ); ?></p>
		</div>
		<?php
	}
}

register_activation_hook( NEVER_ALONE_CORE_FILE, 'never_alone_core_activate' );
register_deactivation_hook( NEVER_ALONE_CORE_FILE, 'never_alone_core_deactivate' );

add_action( 'plugins_loaded', 'never_alone_core_init' );
add_action( 'admin_notices', 'never_alone_core_render_bootstrap_error_notice' );
