<?php
/**
 * wp-admin Calcopolis panel: Connect / Disconnect / forms list / settings.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

class Calcopolis_Admin {

	public static function register() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'handle_actions' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'wp_ajax_calcopolis_forms', array( __CLASS__, 'ajax_forms' ) );
		add_action( 'wp_ajax_calcopolis_variables', array( __CLASS__, 'ajax_variables' ) );
	}

	public static function menu() {
		add_menu_page(
			__( 'Calcopolis', 'calcopolis' ),
			__( 'Calcopolis', 'calcopolis' ),
			'manage_options',
			'calcopolis',
			array( __CLASS__, 'render_page' ),
			'dashicons-calculator',
			58
		);
	}

	public static function assets( $hook ) {
		$is_calcopolis = ( false !== strpos( $hook, 'calcopolis' ) );
		$is_block_editor = ( 'post.php' === $hook || 'post-new.php' === $hook );
		if ( ! $is_calcopolis && ! $is_block_editor ) {
			return;
		}
		wp_enqueue_style(
			'calcopolis-admin',
			CALCOPOLIS_PLUGIN_URL . 'assets/admin.css',
			array(),
			CALCOPOLIS_VERSION
		);
		wp_enqueue_script(
			'calcopolis-admin',
			CALCOPOLIS_PLUGIN_URL . 'assets/admin.js',
			array(),
			CALCOPOLIS_VERSION,
			true
		);
		wp_localize_script(
			'calcopolis-admin',
			'calcopolisAdmin',
			array(
				'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
				'nonce'     => wp_create_nonce( 'calcopolis_admin' ),
				'connected' => Calcopolis_Connection::is_connected(),
				'appBase'   => Calcopolis_Hosts::app_base(),
				'cdnBase'   => Calcopolis_Hosts::cdn_base(),
				'i18n'      => array(
					'reconnect'     => __( 'Reconnect Calcopolis', 'calcopolis' ),
					'copyShortcode' => __( 'Copy shortcode', 'calcopolis' ),
					'copied'        => __( 'Copied!', 'calcopolis' ),
					'publishedList' => __( 'List of published forms', 'calcopolis' ),
				),
			)
		);
	}

	public static function handle_actions() {
		if ( ! is_admin() || ! current_user_can( 'manage_options' ) ) {
			return;
		}

		// OAuth callback
		if ( isset( $_GET['page'], $_GET['calcopolis_oauth'] ) && 'calcopolis' === $_GET['page'] ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			if ( ! empty( $_GET['error'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				self::add_notice( 'oauth_denied', __( 'Calcopolis connection was denied.', 'calcopolis' ), 'error' );
			} elseif ( ! empty( $_GET['code'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$result = Calcopolis_OAuth_Client::exchange_code( sanitize_text_field( wp_unslash( $_GET['code'] ) ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				if ( $result['ok'] ) {
					self::add_notice( 'oauth_ok', __( 'Connected to Calcopolis.', 'calcopolis' ), 'updated' );
				} else {
					self::add_notice(
						'oauth_fail',
						isset( $result['error'] ) ? $result['error'] : __( 'Connection failed.', 'calcopolis' ),
						'error'
					);
				}
			}
			self::redirect_with_notices();
		}

		if ( empty( $_POST['calcopolis_action'] ) || empty( $_POST['_wpnonce'] ) ) {
			return;
		}
		if ( ! wp_verify_nonce( sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ), 'calcopolis_admin' ) ) {
			return;
		}

		$action = sanitize_key( wp_unslash( $_POST['calcopolis_action'] ) );

		if ( 'connect' === $action ) {
			$result = Calcopolis_OAuth_Client::start_connect();
			if ( ! empty( $result['ok'] ) && ! empty( $result['authorize_url'] ) && Calcopolis_Hosts::is_app_url( $result['authorize_url'] ) ) {
				self::redirect_to_authorize( $result['authorize_url'] );
			}
			self::add_notice(
				'connect_fail',
				! empty( $result['error'] ) ? $result['error'] : __( 'Could not start Calcopolis connection.', 'calcopolis' ),
				'error'
			);
		}

		if ( 'disconnect' === $action ) {
			Calcopolis_OAuth_Client::disconnect();
			self::add_notice( 'disconnected', __( 'Disconnected from Calcopolis.', 'calcopolis' ), 'updated' );
		}

		if ( 'refresh' === $action ) {
			Calcopolis_Forms_Cache::get_forms( true );
			self::add_notice( 'refreshed', __( 'Forms list refreshed.', 'calcopolis' ), 'updated' );
		}
	}

	/**
	 * Admin notice. settings_errors() prints the message without escaping.
	 *
	 * @param string $code    Notice code.
	 * @param string $message Plain-text message.
	 * @param string $type    error|updated|warning|info.
	 */
	private static function add_notice( $code, $message, $type ) {
		add_settings_error( 'calcopolis', $code, esc_html( $message ), $type );
	}

	/**
	 * Persist notices across the OAuth redirect, then return to this screen.
	 */
	private static function redirect_with_notices() {
		$errors = get_settings_errors( 'calcopolis' );
		$url    = admin_url( 'admin.php?page=calcopolis' );
		if ( $errors ) {
			set_transient( 'settings_errors', $errors, 30 );
			$url = add_query_arg( 'settings-updated', 'true', $url );
		}
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * Send the administrator to the Calcopolis authorization page.
	 *
	 * @param string $url Authorization URL on the configured Calcopolis host.
	 */
	private static function redirect_to_authorize( $url ) {
		$host = wp_parse_url( $url, PHP_URL_HOST );
		add_filter(
			'allowed_redirect_hosts',
			static function ( $hosts ) use ( $host ) {
				$hosts[] = $host;
				return $hosts;
			}
		);
		wp_safe_redirect( $url );
		exit;
	}

	public static function render_page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		settings_errors( 'calcopolis' );
		$connected = Calcopolis_Connection::is_connected();
		if ( $connected ) {
			Calcopolis_Connection::ensure_profile();
		}
		?>
		<div class="wrap calcopolis-admin">
			<h1><?php echo esc_html__( 'Calcopolis', 'calcopolis' ); ?></h1>

			<?php self::render_hero( $connected ); ?>
			<?php self::render_service_notice(); ?>

			<?php if ( ! $connected ) : ?>
				<form method="post">
					<?php wp_nonce_field( 'calcopolis_admin' ); ?>
					<input type="hidden" name="calcopolis_action" value="connect">
					<button type="submit" class="button button-primary button-hero"><?php echo esc_html__( 'Connect Calcopolis', 'calcopolis' ); ?></button>
				</form>
			<?php else : ?>
				<div class="calcopolis-connection">
					<p class="calcopolis-connection-status">
						<span class="dashicons dashicons-yes-alt" aria-hidden="true"></span>
						<?php
						printf(
							/* translators: %s: username and optional company */
							esc_html__( 'Connected to %s', 'calcopolis' ),
							esc_html( Calcopolis_Connection::display_label() )
						);
						?>
					</p>
					<form method="post">
						<?php wp_nonce_field( 'calcopolis_admin' ); ?>
						<input type="hidden" name="calcopolis_action" value="disconnect">
						<button
							type="submit"
							class="button"
							data-calcopolis-confirm="<?php echo esc_attr__( 'Disconnect this site from Calcopolis? Embeds will keep working, but you will need to reconnect to manage forms here.', 'calcopolis' ); ?>"
						><?php echo esc_html__( 'Disconnect', 'calcopolis' ); ?></button>
					</form>
				</div>

				<div class="calcopolis-toolbar">
					<div class="calcopolis-toolbar-left">
						<form method="post">
							<?php wp_nonce_field( 'calcopolis_admin' ); ?>
							<input type="hidden" name="calcopolis_action" value="refresh">
							<button type="submit" class="button"><?php echo esc_html__( 'Refresh list', 'calcopolis' ); ?></button>
						</form>
					</div>
					<div class="calcopolis-toolbar-right">
						<a class="button button-primary" href="<?php echo esc_url( Calcopolis_Hosts::create_url() ); ?>" target="_blank" rel="noopener noreferrer">
							<?php echo esc_html__( 'Create new calculator', 'calcopolis' ); ?>
						</a>
					</div>
				</div>

				<h2 class="calcopolis-forms-heading"><?php echo esc_html__( 'Your forms', 'calcopolis' ); ?></h2>
				<?php self::render_forms_table(); ?>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Intro / CTA block under the page title.
	 *
	 * @param bool $connected Whether an account is connected.
	 */
	private static function render_hero( $connected ) {
		?>
		<div class="calcopolis-hero">
			<h2><?php echo esc_html__( 'Insert Calcopolis forms into your posts, pages, or widgets.', 'calcopolis' ); ?></h2>
			<p class="calcopolis-hero-lead">
				<?php
				echo esc_html__(
					'Connect your account, then embed any published calculator with the Gutenberg block, Elementor widget, or a shortcode.',
					'calcopolis'
				);
				?>
			</p>
			<ul class="calcopolis-howto">
				<li>
					<div class="calcopolis-howto-title">
						<span class="dashicons dashicons-block-default" aria-hidden="true"></span>
						<strong><?php echo esc_html__( 'Block editor', 'calcopolis' ); ?></strong>
					</div>
					<span><?php echo esc_html__( 'Add the “Calcopolis Form” block and pick a published form.', 'calcopolis' ); ?></span>
				</li>
				<li>
					<div class="calcopolis-howto-title">
						<span class="dashicons dashicons-shortcode" aria-hidden="true"></span>
						<strong><?php echo esc_html__( 'Shortcode', 'calcopolis' ); ?></strong>
					</div>
					<span><?php echo esc_html__( 'Paste [calcopolis id="company_id/hashcode"] anywhere shortcodes work.', 'calcopolis' ); ?></span>
				</li>
				<li>
					<div class="calcopolis-howto-title">
						<span class="dashicons dashicons-welcome-widgets-menus" aria-hidden="true"></span>
						<strong><?php echo esc_html__( 'Elementor', 'calcopolis' ); ?></strong>
					</div>
					<span><?php echo esc_html__( 'Drop the Calcopolis Form widget onto a page and select a form.', 'calcopolis' ); ?></span>
				</li>
			</ul>
			<?php if ( ! $connected ) : ?>
				<p class="calcopolis-hero-lead" style="margin:16px 0 0;">
					<?php echo esc_html__( 'Start by connecting the Calcopolis account that owns your calculators.', 'calcopolis' ); ?>
				</p>
			<?php endif; ?>
		</div>
		<?php
	}

	/**
	 * Explain the external service before an administrator connects or embeds forms.
	 */
	private static function render_service_notice() {
		$app_base = Calcopolis_Hosts::app_base();
		$cdn_base = Calcopolis_Hosts::cdn_base();
		?>
		<p class="calcopolis-service">
			<?php
			printf(
				wp_kses(
					/* translators: 1: Calcopolis app URL, 2: Calcopolis CDN URL, 3: terms of service URL, 4: privacy policy URL */
					__( 'Calcopolis is an external service (<a href="%1$s">%1$s</a>). Connecting sends this site\'s address, name, and OAuth callback URL to that service and stores connection tokens in WordPress. Embedded calculators load their script from <a href="%2$s">%2$s</a> when a visitor opens a page that contains one. See the <a href="%3$s" target="_blank" rel="noopener noreferrer">Terms of Service</a> and <a href="%4$s" target="_blank" rel="noopener noreferrer">Privacy Policy</a>.', 'calcopolis' ),
					array(
						'a' => array(
							'href'   => array(),
							'target' => array(),
							'rel'    => array(),
						),
					)
				),
				esc_url( $app_base ),
				esc_url( $cdn_base ),
				esc_url( $app_base . '/terms/' ),
				esc_url( $app_base . '/privacy/' )
			);
			?>
		</p>
		<?php
	}

	private static function render_forms_table() {
		$result = Calcopolis_Forms_Cache::get_forms( false );
		if ( ! $result['ok'] ) {
			if ( isset( $result['error'] ) && 'reconnect' === $result['error'] ) {
				echo '<p class="notice notice-error"><a href="' . esc_url( admin_url( 'admin.php?page=calcopolis' ) ) . '">' . esc_html__( 'Reconnect Calcopolis', 'calcopolis' ) . '</a></p>';
			} else {
				echo '<p class="notice notice-error">' . esc_html__( 'Could not load forms.', 'calcopolis' ) . '</p>';
			}
			return;
		}
		$forms = $result['forms'];
		if ( ! empty( $result['truncated'] ) ) {
			echo '<p class="notice notice-warning">' . esc_html__( 'Showing the first 100 forms. Open the Calcopolis app for the full list.', 'calcopolis' ) . '</p>';
		}
		?>
		<table class="widefat striped calcopolis-forms-table">
			<thead>
				<tr>
					<th><?php echo esc_html__( 'Name', 'calcopolis' ); ?></th>
					<th class="calcopolis-col-stat" title="<?php echo esc_attr__( 'Last 30 days', 'calcopolis' ); ?>"><?php echo esc_html__( 'Views', 'calcopolis' ); ?></th>
					<th class="calcopolis-col-stat" title="<?php echo esc_attr__( 'Last 30 days', 'calcopolis' ); ?>"><?php echo esc_html__( 'Emails', 'calcopolis' ); ?></th>
					<th class="calcopolis-col-stat" title="<?php echo esc_attr__( 'Last 30 days', 'calcopolis' ); ?>"><?php echo esc_html__( 'Leads', 'calcopolis' ); ?></th>
					<th class="calcopolis-col-stat" title="<?php echo esc_attr__( 'Last 30 days', 'calcopolis' ); ?>"><?php echo esc_html__( 'Goals', 'calcopolis' ); ?></th>
					<th><?php echo esc_html__( 'Published', 'calcopolis' ); ?></th>
					<th><?php echo esc_html__( 'Role', 'calcopolis' ); ?></th>
					<th><?php echo esc_html__( 'Actions', 'calcopolis' ); ?></th>
				</tr>
			</thead>
			<tbody>
			<?php if ( empty( $forms ) ) : ?>
				<tr><td colspan="8"><?php echo esc_html__( 'No forms found.', 'calcopolis' ); ?></td></tr>
			<?php else : ?>
				<?php foreach ( $forms as $form ) : ?>
					<?php
					$hashcode  = isset( $form['hashcode'] ) ? $form['hashcode'] : '';
					$name      = isset( $form['name'] ) ? $form['name'] : $hashcode;
					$role      = isset( $form['role'] ) ? $form['role'] : '';
					$published = ! empty( $form['is_published'] );
					$can_edit  = in_array( $role, array( 'owner', 'editor' ), true );
					?>
					<tr>
						<td><?php echo esc_html( $name ); ?></td>
						<td class="calcopolis-col-stat"><?php echo isset( $form['total_views'] ) ? (int) $form['total_views'] : 0; ?></td>
						<td class="calcopolis-col-stat"><?php echo isset( $form['total_emails'] ) ? (int) $form['total_emails'] : 0; ?></td>
						<td class="calcopolis-col-stat"><?php echo isset( $form['total_leads'] ) ? (int) $form['total_leads'] : 0; ?></td>
						<td class="calcopolis-col-stat"><?php echo isset( $form['total_goals'] ) ? (int) $form['total_goals'] : 0; ?></td>
						<td>
							<?php if ( $published ) : ?>
								<span class="dashicons dashicons-yes-alt" title="<?php echo esc_attr__( 'Published', 'calcopolis' ); ?>"></span>
							<?php else : ?>
								<span class="dashicons dashicons-warning calcopolis-unpublished" title="<?php echo esc_attr__( 'Unpublished', 'calcopolis' ); ?>"></span>
								<span class="calcopolis-badge"><?php echo esc_html__( 'Unpublished', 'calcopolis' ); ?></span>
							<?php endif; ?>
						</td>
						<td><?php echo esc_html( $role ); ?></td>
						<td>
							<a href="<?php echo esc_url( Calcopolis_Hosts::preview_url( $hashcode ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Preview', 'calcopolis' ); ?></a>
							|
							<?php if ( $can_edit ) : ?>
								<a href="<?php echo esc_url( Calcopolis_Hosts::edit_url( $hashcode ) ); ?>" target="_blank" rel="noopener noreferrer"><?php echo esc_html__( 'Edit', 'calcopolis' ); ?></a>
							<?php else : ?>
								<span class="calcopolis-disabled" aria-disabled="true"><?php echo esc_html__( 'Edit', 'calcopolis' ); ?></span>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
			<?php endif; ?>
			</tbody>
		</table>
		<?php
	}

	public static function ajax_forms() {
		check_ajax_referer( 'calcopolis_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'error' => 'forbidden' ), 403 );
		}
		if ( ! Calcopolis_Connection::is_connected() ) {
			wp_send_json_error( array( 'error' => 'reconnect' ), 401 );
		}
		$force  = ! empty( $_GET['refresh'] );
		$result = Calcopolis_Forms_Cache::get_forms( (bool) $force );
		if ( ! $result['ok'] ) {
			$status = isset( $result['status'] ) ? (int) $result['status'] : 400;
			wp_send_json_error( array( 'error' => isset( $result['error'] ) ? $result['error'] : 'api_error' ), $status ? $status : 400 );
		}
		$published_only = ! empty( $_GET['published'] );
		$forms          = $result['forms'];
		if ( $published_only ) {
			$forms = array_values(
				array_filter(
					$forms,
					function ( $f ) {
						return ! empty( $f['is_published'] );
					}
				)
			);
		}
		wp_send_json_success(
			array(
				'forms'     => $forms,
				'truncated' => ! empty( $result['truncated'] ),
			)
		);
	}

	public static function ajax_variables() {
		check_ajax_referer( 'calcopolis_admin', 'nonce' );
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'error' => 'forbidden' ), 403 );
		}
		$hashcode = isset( $_GET['hashcode'] ) ? sanitize_text_field( wp_unslash( $_GET['hashcode'] ) ) : '';
		if ( ! preg_match( '/^[A-Za-z0-9]+$/', $hashcode ) ) {
			wp_send_json_error( array( 'error' => 'invalid_hashcode' ), 400 );
		}
		$result = Calcopolis_Forms_Cache::get_variables( $hashcode );
		if ( ! $result['ok'] ) {
			$status = isset( $result['status'] ) ? (int) $result['status'] : 400;
			wp_send_json_error( array( 'error' => isset( $result['error'] ) ? $result['error'] : 'api_error' ), $status ? $status : 400 );
		}
		wp_send_json_success( $result['data'] );
	}
}
