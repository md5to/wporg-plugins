<?php
/**
 * Admin: dashboard, settings, journal and WP dashboard widget.
 *
 * @package BotSnare
 */

namespace MD5TO\BotSnare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin UI.
 */
final class Admin {

	const PAGE = 'botsnare-anti-spam';
	const CAP  = 'manage_options';

	/**
	 * Hooks.
	 */
	public static function boot() {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_init', array( __CLASS__, 'settings' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'assets' ) );
		add_action( 'admin_post_botsnare_clear_journal', array( __CLASS__, 'clear_journal' ) );
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'dashboard_widget' ) );
		add_filter( 'plugin_action_links_' . plugin_basename( FILE ), array( __CLASS__, 'links' ) );
	}

	/**
	 * Admin URL for a tab.
	 *
	 * @param string $tab Tab.
	 * @return string
	 */
	public static function url( $tab = 'dashboard' ) {
		return admin_url( 'admin.php?page=' . self::PAGE . '&tab=' . $tab );
	}

	/**
	 * Menu.
	 */
	public static function menu() {
		add_menu_page(
			__( 'BotSnare Anti-Spam', 'botsnare-anti-spam' ),
			__( 'BotSnare', 'botsnare-anti-spam' ),
			self::CAP,
			self::PAGE,
			array( __CLASS__, 'render' ),
			'dashicons-shield',
			81
		);
	}

	/**
	 * Plugin row links.
	 *
	 * @param array $links Links.
	 * @return array
	 */
	public static function links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( self::url( 'settings' ) ) . '">' . esc_html__( 'Settings', 'botsnare-anti-spam' ) . '</a>' );
		return $links;
	}

	/**
	 * Register option.
	 */
	public static function settings() {
		register_setting(
			'botsnare_options_group',
			Options::KEY,
			array(
				'type'              => 'array',
				'sanitize_callback' => array( Options::class, 'sanitize' ),
				'default'           => Options::defaults(),
			)
		);
	}

	/**
	 * Admin CSS.
	 *
	 * @param string $hook Hook.
	 */
	public static function assets( $hook ) {
		if ( 'toplevel_page_' . self::PAGE === $hook || 'index.php' === $hook ) {
			wp_enqueue_style( 'botsnare-admin', url() . 'assets/css/admin.css', array(), VERSION );
		}
	}

	/**
	 * Context labels.
	 *
	 * @return array
	 */
	public static function contexts() {
		$out = array();
		foreach ( Integrations::catalog() as $key => $row ) {
			$out[ $key ] = $row[0];
		}
		return apply_filters( 'botsnare_context_labels', $out );
	}

	/**
	 * Clear the journal.
	 */
	public static function clear_journal() {
		if ( ! current_user_can( self::CAP ) ) {
			wp_die( esc_html__( 'Sorry, you are not allowed to do that.', 'botsnare-anti-spam' ), 403 );
		}
		check_admin_referer( 'botsnare_clear_journal' );
		Journal::clear();
		wp_safe_redirect( add_query_arg( 'botsnare_cleared', 1, self::url( 'journal' ) ) );
		exit;
	}

	/**
	 * Main page.
	 */
	public static function render() {
		if ( ! current_user_can( self::CAP ) ) {
			return;
		}
		$tabs = apply_filters(
			'botsnare_admin_tabs',
			array(
				'dashboard' => __( 'Dashboard', 'botsnare-anti-spam' ),
				'settings'  => __( 'Protection', 'botsnare-anti-spam' ),
				'journal'   => __( 'Blocked log', 'botsnare-anti-spam' ),
			)
		);
		$tab  = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'dashboard'; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$tab  = array_key_exists( $tab, $tabs ) ? $tab : 'dashboard';
		?>
		<div class="wrap botsnare-admin">
			<div class="botsnare-head">
				<span class="dashicons dashicons-shield botsnare-head-icon" aria-hidden="true"></span>
				<div>
					<h1><?php esc_html_e( 'BotSnare Anti-Spam', 'botsnare-anti-spam' ); ?></h1>
					<p><?php esc_html_e( 'Invisible, captcha-free protection for your forms.', 'botsnare-anti-spam' ); ?></p>
				</div>
			</div>
			<h2 class="nav-tab-wrapper">
				<?php foreach ( $tabs as $key => $label ) : ?>
					<a href="<?php echo esc_url( self::url( $key ) ); ?>" class="nav-tab<?php echo $tab === $key ? ' nav-tab-active' : ''; ?>"><?php echo esc_html( $label ); ?></a>
				<?php endforeach; ?>
			</h2>
			<?php
			switch ( $tab ) {
				case 'settings':
					self::tab_settings();
					break;
				case 'journal':
					self::tab_journal();
					break;
				case 'dashboard':
					self::tab_dashboard();
					break;
				default:
					do_action( 'botsnare_admin_tab_' . $tab );
			}
			?>
		</div>
		<?php
	}

	/**
	 * Dashboard tab.
	 */
	private static function tab_dashboard() {
		$blocked_7  = Journal::blocked_total( 7 );
		$blocked_30 = Journal::blocked_total( 30 );
		$passed_30  = Journal::passed_total( 30 );
		$ratio      = ( $blocked_30 + $passed_30 ) > 0 ? round( 100 * $blocked_30 / ( $blocked_30 + $passed_30 ) ) : 0;
		$daily      = Journal::daily( 14 );
		$max        = max( 1, max( $daily ) );
		$by_reason  = Journal::breakdown( 'reason', 30 );
		$by_context = Journal::breakdown( 'context', 30 );
		$labels     = self::contexts();
		?>
		<div class="botsnare-kpis">
			<div class="botsnare-kpi"><span><?php esc_html_e( 'Blocked · 7 days', 'botsnare-anti-spam' ); ?></span><strong><?php echo esc_html( number_format_i18n( $blocked_7 ) ); ?></strong></div>
			<div class="botsnare-kpi"><span><?php esc_html_e( 'Blocked · 30 days', 'botsnare-anti-spam' ); ?></span><strong><?php echo esc_html( number_format_i18n( $blocked_30 ) ); ?></strong></div>
			<div class="botsnare-kpi"><span><?php esc_html_e( 'Real submissions · 30 days', 'botsnare-anti-spam' ); ?></span><strong><?php echo esc_html( number_format_i18n( $passed_30 ) ); ?></strong></div>
			<div class="botsnare-kpi botsnare-kpi-accent"><span><?php esc_html_e( 'Spam share', 'botsnare-anti-spam' ); ?></span><strong><?php echo esc_html( $ratio ); ?>%</strong></div>
		</div>

		<div class="botsnare-grid">
			<div class="botsnare-panel botsnare-panel-wide">
				<h2><?php esc_html_e( 'Blocked per day (14 days)', 'botsnare-anti-spam' ); ?></h2>
				<div class="botsnare-bars" role="img" aria-label="<?php esc_attr_e( 'Blocked submissions per day', 'botsnare-anti-spam' ); ?>">
					<?php foreach ( $daily as $day => $n ) : ?>
						<div class="botsnare-bar" title="<?php echo esc_attr( $day . ': ' . $n ); ?>">
							<span class="botsnare-bar-fill" style="height:<?php echo esc_attr( (string) max( 2, round( 100 * $n / $max ) ) ); ?>%"></span>
							<span class="botsnare-bar-n"><?php echo esc_html( (string) $n ); ?></span>
							<span class="botsnare-bar-d"><?php echo esc_html( wp_date( 'j M', strtotime( $day . ' 12:00:00 UTC' ) ) ); ?></span>
						</div>
					<?php endforeach; ?>
				</div>
			</div>
			<div class="botsnare-panel">
				<h2><?php esc_html_e( 'Why they were blocked', 'botsnare-anti-spam' ); ?></h2>
				<?php self::breakdown_list( $by_reason, array( Shield::class, 'reason_label' ) ); ?>
			</div>
			<div class="botsnare-panel">
				<h2><?php esc_html_e( 'Where', 'botsnare-anti-spam' ); ?></h2>
				<?php
				self::breakdown_list(
					$by_context,
					static function ( $k ) use ( $labels ) {
						return isset( $labels[ $k ] ) ? $labels[ $k ] : $k;
					}
				);
				?>
			</div>
			<div class="botsnare-panel">
				<h2><?php esc_html_e( 'Protected forms', 'botsnare-anti-spam' ); ?></h2>
				<ul class="botsnare-integrations">
					<?php
					$o = Options::all();
					foreach ( Integrations::catalog() as $key => $row ) :
						$on    = ! empty( $o[ 'protect_' . $key ] );
						$state = ! $row[1] ? 'na' : ( $on ? 'on' : 'off' );
						?>
						<li class="botsnare-int-<?php echo esc_attr( $state ); ?>">
							<span class="dashicons <?php echo 'on' === $state ? 'dashicons-yes-alt' : ( 'off' === $state ? 'dashicons-dismiss' : 'dashicons-minus' ); ?>" aria-hidden="true"></span>
							<?php echo esc_html( $row[0] ); ?>
							<em>
							<?php
							if ( 'na' === $state ) {
								esc_html_e( 'not detected', 'botsnare-anti-spam' );
							} elseif ( 'on' === $state ) {
								esc_html_e( 'protected', 'botsnare-anti-spam' );
							} else {
								esc_html_e( 'off', 'botsnare-anti-spam' );
							}
							?>
							</em>
						</li>
					<?php endforeach; ?>
					<?php do_action( 'botsnare_integrations_list' ); ?>
				</ul>
			</div>
		</div>
		<?php
		if ( ! class_exists( '\MD5TO\BotSnare\Pro\Pro' ) ) {
			echo '<div class="botsnare-upsell"><strong>' . esc_html__( 'BotSnare Pro add-on', 'botsnare-anti-spam' ) . '</strong> ' . esc_html__( '(a separate plugin) adds a content firewall (links, keywords, foreign scripts), disposable-email blocking, IP allow/deny lists with CIDR, Gravity Forms protection, weekly email digest and CSV export.', 'botsnare-anti-spam' ) . ' <a href="' . esc_url( 'https://md5to.com/plugins/' ) . '" target="_blank" rel="noopener noreferrer">' . esc_html__( 'Learn more', 'botsnare-anti-spam' ) . '</a></div>';
		}
	}

	/**
	 * Render a breakdown list with bars.
	 *
	 * @param array    $rows  key => count.
	 * @param callable $label Label callback.
	 */
	private static function breakdown_list( $rows, $label ) {
		if ( empty( $rows ) ) {
			echo '<p class="botsnare-empty">' . esc_html__( 'Nothing blocked yet. Quiet is good.', 'botsnare-anti-spam' ) . '</p>';
			return;
		}
		$total = max( 1, array_sum( $rows ) );
		echo '<ul class="botsnare-breakdown">';
		foreach ( $rows as $key => $n ) {
			$pct = round( 100 * $n / $total );
			echo '<li><span class="botsnare-bd-label">' . esc_html( call_user_func( $label, $key ) ) . '</span><span class="botsnare-bd-n">' . esc_html( number_format_i18n( $n ) ) . '</span><span class="botsnare-bd-bar"><i style="width:' . esc_attr( (string) $pct ) . '%"></i></span></li>';
		}
		echo '</ul>';
	}

	/**
	 * Checkbox helper.
	 *
	 * @param string $key   Option key.
	 * @param string $label Label.
	 * @param string $help  Help text.
	 */
	private static function checkbox( $key, $label, $help = '' ) {
		$o = Options::all();
		printf(
			'<label class="botsnare-check"><input type="checkbox" name="%1$s[%2$s]" value="1" %3$s /> %4$s</label>%5$s',
			esc_attr( Options::KEY ),
			esc_attr( $key ),
			checked( ! empty( $o[ $key ] ), true, false ),
			esc_html( $label ),
			$help ? '<p class="description">' . esc_html( $help ) . '</p>' : ''
		);
	}

	/**
	 * Number helper.
	 *
	 * @param string $key Option key.
	 * @param int    $min Min.
	 * @param int    $max Max.
	 */
	private static function number( $key, $min, $max ) {
		printf(
			'<input type="number" class="small-text" name="%1$s[%2$s]" value="%3$s" min="%4$d" max="%5$d" />',
			esc_attr( Options::KEY ),
			esc_attr( $key ),
			esc_attr( (string) Options::get( $key ) ),
			(int) $min,
			(int) $max
		);
	}

	/**
	 * Settings tab.
	 */
	private static function tab_settings() {
		$o = Options::all();
		?>
		<?php settings_errors(); ?>
		<form method="post" action="options.php" class="botsnare-settings">
			<?php settings_fields( 'botsnare_options_group' ); ?>
			<table class="form-table" role="presentation">
				<tr>
					<th scope="row"><?php esc_html_e( 'Protect these forms', 'botsnare-anti-spam' ); ?></th>
					<td>
						<?php foreach ( Integrations::catalog() as $key => $row ) : ?>
							<?php self::checkbox( 'protect_' . $key, $row[0] . ( $row[1] ? '' : ' — ' . __( 'not detected', 'botsnare-anti-spam' ) ) ); ?><br />
						<?php endforeach; ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Protection layers', 'botsnare-anti-spam' ); ?></th>
					<td>
						<?php self::checkbox( 'check_honeypot', __( 'Honeypot field', 'botsnare-anti-spam' ), __( 'An invisible field that only bots fill in.', 'botsnare-anti-spam' ) ); ?>
						<?php self::checkbox( 'check_time', __( 'Time trap', 'botsnare-anti-spam' ), __( 'Signed timestamp: blocks forms submitted faster than a human can type.', 'botsnare-anti-spam' ) ); ?>
						<?php self::checkbox( 'check_js', __( 'JavaScript token', 'botsnare-anti-spam' ), __( 'The browser must compute a token after real interaction (mouse, keyboard, touch).', 'botsnare-anti-spam' ) ); ?>
						<?php self::checkbox( 'check_rate', __( 'Rate limit per IP', 'botsnare-anti-spam' ), __( 'Limits how often one visitor can submit the same kind of form.', 'botsnare-anti-spam' ) ); ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Timing', 'botsnare-anti-spam' ); ?></th>
					<td>
						<p><?php esc_html_e( 'Minimum seconds before submit', 'botsnare-anti-spam' ); ?> <?php self::number( 'min_seconds', 0, 60 ); ?></p>
						<p><?php esc_html_e( 'Form expires after (hours, 0 = never)', 'botsnare-anti-spam' ); ?> <?php self::number( 'max_age_hours', 0, 720 ); ?></p>
						<p class="description"><?php esc_html_e( 'If you use full-page caching longer than this, raise it or set it to 0.', 'botsnare-anti-spam' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Rate limit', 'botsnare-anti-spam' ); ?></th>
					<td>
						<?php self::number( 'rate_count', 1, 100 ); ?> <?php esc_html_e( 'submissions per', 'botsnare-anti-spam' ); ?> <?php self::number( 'rate_minutes', 1, 1440 ); ?> <?php esc_html_e( 'minutes, per IP and form type', 'botsnare-anti-spam' ); ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Blocked comments', 'botsnare-anti-spam' ); ?></th>
					<td>
						<label><input type="radio" name="<?php echo esc_attr( Options::KEY ); ?>[comment_action]" value="spam" <?php checked( $o['comment_action'], 'spam' ); ?> /> <?php esc_html_e( 'Send to the Spam folder (reviewable)', 'botsnare-anti-spam' ); ?></label><br />
						<label><input type="radio" name="<?php echo esc_attr( Options::KEY ); ?>[comment_action]" value="block" <?php checked( $o['comment_action'], 'block' ); ?> /> <?php esc_html_e( 'Reject immediately (nothing is stored)', 'botsnare-anti-spam' ); ?></label>
						<?php self::checkbox( 'skip_logged_in', __( 'Never check logged-in users', 'botsnare-anti-spam' ) ); ?>
					</td>
				</tr>
				<tr>
					<th scope="row"><label for="botsnare-msg"><?php esc_html_e( 'Message shown when blocked', 'botsnare-anti-spam' ); ?></label></th>
					<td><input id="botsnare-msg" type="text" class="large-text" name="<?php echo esc_attr( Options::KEY ); ?>[block_message]" value="<?php echo esc_attr( $o['block_message'] ); ?>" placeholder="<?php echo esc_attr( Options::message() ); ?>" /></td>
				</tr>
				<tr>
					<th scope="row"><label for="botsnare-ip"><?php esc_html_e( 'Visitor IP comes from', 'botsnare-anti-spam' ); ?></label></th>
					<td>
						<select id="botsnare-ip" name="<?php echo esc_attr( Options::KEY ); ?>[ip_source]">
							<?php foreach ( Options::ip_sources() as $key => $label ) : ?>
								<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $o['ip_source'], $key ); ?>><?php echo esc_html( $label ); ?></option>
							<?php endforeach; ?>
						</select>
						<p class="description"><?php esc_html_e( 'Only change this if your site is behind Cloudflare or a proxy. IPs are stored hashed and masked.', 'botsnare-anti-spam' ); ?></p>
					</td>
				</tr>
				<tr>
					<th scope="row"><?php esc_html_e( 'Keep log for', 'botsnare-anti-spam' ); ?></th>
					<td><?php self::number( 'log_days', 1, 365 ); ?> <?php esc_html_e( 'days', 'botsnare-anti-spam' ); ?></td>
				</tr>
			</table>
			<?php do_action( 'botsnare_settings_after' ); ?>
			<?php submit_button(); ?>
		</form>
		<?php
	}

	/**
	 * Journal tab.
	 */
	private static function tab_journal() {
		$per     = 30;
		$paged   = isset( $_GET['paged'] ) ? max( 1, absint( $_GET['paged'] ) ) : 1; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$context = isset( $_GET['context'] ) ? sanitize_key( wp_unslash( $_GET['context'] ) ) : ''; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$labels  = self::contexts();
		$context = isset( $labels[ $context ] ) ? $context : '';
		$total   = Journal::count( $context );
		$rows    = Journal::recent( $per, ( $paged - 1 ) * $per, $context );
		$pages   = max( 1, (int) ceil( $total / $per ) );

		if ( isset( $_GET['botsnare_cleared'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			echo '<div class="notice notice-success botsnare-keep"><p>' . esc_html__( 'Log cleared.', 'botsnare-anti-spam' ) . '</p></div>';
		}
		?>
		<div class="botsnare-journal-tools">
			<form method="get">
				<input type="hidden" name="page" value="<?php echo esc_attr( self::PAGE ); ?>" />
				<input type="hidden" name="tab" value="journal" />
				<label class="screen-reader-text" for="botsnare-context"><?php esc_html_e( 'Form', 'botsnare-anti-spam' ); ?></label>
				<select id="botsnare-context" name="context">
					<option value=""><?php esc_html_e( 'All forms', 'botsnare-anti-spam' ); ?></option>
					<?php foreach ( $labels as $key => $label ) : ?>
						<option value="<?php echo esc_attr( $key ); ?>" <?php selected( $context, $key ); ?>><?php echo esc_html( $label ); ?></option>
					<?php endforeach; ?>
				</select>
				<?php submit_button( __( 'Filter', 'botsnare-anti-spam' ), 'secondary', '', false ); ?>
			</form>
			<?php do_action( 'botsnare_journal_tools' ); ?>
			<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" onsubmit="return confirm('<?php echo esc_js( __( 'Delete all log entries?', 'botsnare-anti-spam' ) ); ?>');">
				<input type="hidden" name="action" value="botsnare_clear_journal" />
				<?php wp_nonce_field( 'botsnare_clear_journal' ); ?>
				<?php submit_button( __( 'Clear log', 'botsnare-anti-spam' ), 'delete', '', false ); ?>
			</form>
		</div>
		<table class="widefat striped botsnare-journal">
			<thead><tr>
				<th><?php esc_html_e( 'When', 'botsnare-anti-spam' ); ?></th>
				<th><?php esc_html_e( 'Form', 'botsnare-anti-spam' ); ?></th>
				<th><?php esc_html_e( 'Reason', 'botsnare-anti-spam' ); ?></th>
				<th><?php esc_html_e( 'IP (masked)', 'botsnare-anti-spam' ); ?></th>
				<th><?php esc_html_e( 'Sample', 'botsnare-anti-spam' ); ?></th>
			</tr></thead>
			<tbody>
			<?php if ( empty( $rows ) ) : ?>
				<tr><td colspan="5"><?php esc_html_e( 'No blocked submissions recorded.', 'botsnare-anti-spam' ); ?></td></tr>
			<?php endif; ?>
			<?php foreach ( $rows as $row ) : ?>
				<tr>
					<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), strtotime( $row->created_at . ' UTC' ) ) ); ?></td>
					<td><?php echo esc_html( isset( $labels[ $row->context ] ) ? $labels[ $row->context ] : $row->context ); ?></td>
					<td><span class="botsnare-reason botsnare-reason-<?php echo esc_attr( $row->reason ); ?>"><?php echo esc_html( Shield::reason_label( $row->reason ) ); ?></span></td>
					<td><code><?php echo esc_html( $row->ip_masked ); ?></code></td>
					<td class="botsnare-sample" title="<?php echo esc_attr( $row->agent ); ?>"><?php echo esc_html( wp_trim_words( (string) $row->sample, 14 ) ); ?></td>
				</tr>
			<?php endforeach; ?>
			</tbody>
		</table>
		<?php
		if ( $pages > 1 ) {
			echo '<div class="tablenav"><div class="tablenav-pages">';
			echo wp_kses_post(
				paginate_links(
					array(
						'base'    => add_query_arg( 'paged', '%#%' ),
						'format'  => '',
						'current' => $paged,
						'total'   => $pages,
					)
				)
			);
			echo '</div></div>';
		}
	}

	/**
	 * WP dashboard widget.
	 */
	public static function dashboard_widget() {
		if ( current_user_can( self::CAP ) ) {
			wp_add_dashboard_widget( 'botsnare_widget', __( 'BotSnare Anti-Spam', 'botsnare-anti-spam' ), array( __CLASS__, 'render_widget' ) );
		}
	}

	/**
	 * Widget body.
	 */
	public static function render_widget() {
		$week = Journal::blocked_total( 7 );
		$day  = Journal::blocked_total( 1 );
		echo '<div class="botsnare-widget"><p><strong>' . esc_html( number_format_i18n( $day ) ) . '</strong> ' . esc_html__( 'spam submissions blocked in the last 24 hours', 'botsnare-anti-spam' ) . '</p>';
		echo '<p><strong>' . esc_html( number_format_i18n( $week ) ) . '</strong> ' . esc_html__( 'in the last 7 days', 'botsnare-anti-spam' ) . '</p>';
		echo '<p><a href="' . esc_url( self::url() ) . '">' . esc_html__( 'Open BotSnare dashboard', 'botsnare-anti-spam' ) . ' &rarr;</a></p></div>';
	}
}
