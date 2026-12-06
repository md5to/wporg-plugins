<?php
/**
 * Form integrations: comments, Contact Form 7, WPForms, WooCommerce and core registration.
 *
 * @package BotSnare
 */

namespace MD5TO\BotSnare;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Integrations.
 */
final class Integrations {

	/**
	 * Hooks.
	 */
	public static function boot() {
		$o = Options::all();

		if ( $o['protect_comments'] ) {
			add_action( 'comment_form', array( __CLASS__, 'comment_fields' ) );
			add_filter( 'pre_comment_approved', array( __CLASS__, 'check_comment' ), 20, 2 );
			add_action( 'comment_post', array( __CLASS__, 'tag_comment' ), 10, 2 );
		}
		if ( $o['protect_cf7'] ) {
			add_filter( 'wpcf7_form_elements', array( __CLASS__, 'cf7_fields' ) );
			add_filter( 'wpcf7_spam', array( __CLASS__, 'cf7_check' ), 20, 2 );
		}
		if ( $o['protect_wpforms'] ) {
			add_action( 'wpforms_display_submit_before', array( __CLASS__, 'wpforms_fields' ) );
			add_action( 'wpforms_process_before', array( __CLASS__, 'wpforms_check' ), 5, 2 );
		}
		if ( $o['protect_woo_register'] ) {
			add_action( 'woocommerce_register_form', array( __CLASS__, 'woo_fields' ) );
			add_filter( 'woocommerce_process_registration_errors', array( __CLASS__, 'woo_check' ), 20, 4 );
		}
		if ( $o['protect_wp_register'] ) {
			add_action( 'register_form', array( __CLASS__, 'register_fields' ) );
			add_filter( 'registration_errors', array( __CLASS__, 'register_check' ), 20, 3 );
		}
	}

	/**
	 * List of supported integrations and whether the host plugin is active.
	 *
	 * @return array key => [label, available]
	 */
	public static function catalog() {
		return array(
			'comments'     => array( __( 'WordPress comments', 'botsnare-anti-spam' ), true ),
			'cf7'          => array( __( 'Contact Form 7', 'botsnare-anti-spam' ), defined( 'WPCF7_VERSION' ) ),
			'wpforms'      => array( __( 'WPForms', 'botsnare-anti-spam' ), function_exists( 'wpforms' ) ),
			'woo_register' => array( __( 'WooCommerce registration', 'botsnare-anti-spam' ), class_exists( 'WooCommerce' ) ),
			'wp_register'  => array( __( 'WordPress registration', 'botsnare-anti-spam' ), (bool) get_option( 'users_can_register' ) ),
		);
	}

	/**
	 * Skip checks for logged-in users?
	 *
	 * @return bool
	 */
	private static function trusted_user() {
		if ( ! is_user_logged_in() ) {
			return false;
		}
		// Moderators replying from wp-admin or the REST API never carry the hidden fields.
		return Options::get( 'skip_logged_in' ) || current_user_can( 'moderate_comments' );
	}

	/* ---------- Comments ---------- */

	/**
	 * Comment form fields.
	 */
	public static function comment_fields() {
		if ( ! self::trusted_user() ) {
			Shield::print_fields( 'comments' );
		}
	}

	/**
	 * Check a new comment.
	 *
	 * @param int|string|\WP_Error $approved    Approval status.
	 * @param array                $commentdata Comment data.
	 * @return int|string|\WP_Error
	 */
	public static function check_comment( $approved, $commentdata ) {
		if ( is_wp_error( $approved ) || 'spam' === $approved || 'trash' === $approved ) {
			return $approved;
		}
		$type = isset( $commentdata['comment_type'] ) ? $commentdata['comment_type'] : '';
		if ( in_array( $type, array( 'pingback', 'trackback' ), true ) || self::trusted_user() ) {
			return $approved;
		}
		$content = isset( $commentdata['comment_content'] ) ? (string) $commentdata['comment_content'] : '';
		$reason  = Shield::verify( 'comments', null, $content );
		if ( '' === $reason ) {
			return $approved;
		}
		if ( 'block' === Options::get( 'comment_action' ) ) {
			wp_die(
				esc_html( Options::message() ),
				esc_html__( 'Comment blocked', 'botsnare-anti-spam' ),
				array(
					'response'  => 403,
					'back_link' => true,
				)
			);
		}
		return 'spam';
	}

	/**
	 * Store the reason on comments sent to spam.
	 *
	 * @param int        $comment_id Comment ID.
	 * @param int|string $approved   Status.
	 */
	public static function tag_comment( $comment_id, $approved ) {
		if ( 'spam' === $approved && '' !== Shield::$last_reason ) {
			add_comment_meta( $comment_id, '_botsnare_reason', sanitize_key( Shield::$last_reason ), true );
		}
	}

	/* ---------- Contact Form 7 ---------- */

	/**
	 * Append fields to CF7 forms.
	 *
	 * @param string $html Form inner HTML.
	 * @return string
	 */
	public static function cf7_fields( $html ) {
		return $html . Shield::fields( 'cf7' );
	}

	/**
	 * CF7 spam filter.
	 *
	 * @param bool        $spam       Already spam.
	 * @param object|null $submission WPCF7_Submission.
	 * @return bool
	 */
	public static function cf7_check( $spam, $submission = null ) {
		if ( $spam ) {
			return $spam;
		}
		$reason = Shield::verify( 'cf7' );
		if ( '' === $reason ) {
			return false;
		}
		if ( is_object( $submission ) && method_exists( $submission, 'add_spam_log' ) ) {
			$submission->add_spam_log(
				array(
					'agent'  => 'botsnare-anti-spam',
					'reason' => Shield::reason_label( $reason ),
				)
			);
		}
		return true;
	}

	/* ---------- WPForms ---------- */

	/**
	 * WPForms fields before submit button.
	 *
	 * @param array $form_data Form data.
	 */
	public static function wpforms_fields( $form_data ) {
		unset( $form_data );
		Shield::print_fields( 'wpforms' );
	}

	/**
	 * WPForms validation.
	 *
	 * @param array $entry     Entry.
	 * @param array $form_data Form data.
	 */
	public static function wpforms_check( $entry, $form_data ) {
		$sample = '';
		if ( isset( $entry['fields'] ) && is_array( $entry['fields'] ) ) {
			$sample = Shield::sample( $entry['fields'] );
		}
		$reason = Shield::verify( 'wpforms', null, $sample );
		if ( '' !== $reason && function_exists( 'wpforms' ) && isset( $form_data['id'] ) ) {
			wpforms()->process->errors[ absint( $form_data['id'] ) ]['header'] = Options::message();
		}
	}

	/* ---------- WooCommerce registration ---------- */

	/**
	 * Fields on My Account registration form.
	 */
	public static function woo_fields() {
		Shield::print_fields( 'woo_register' );
	}

	/**
	 * Validate WooCommerce registration (My Account form only).
	 *
	 * @param \WP_Error $error    Errors.
	 * @param string    $username Username.
	 * @param string    $password Password.
	 * @param string    $email    Email.
	 * @return \WP_Error
	 */
	public static function woo_check( $error, $username, $password, $email ) {
		unset( $password );
		$reason = Shield::verify( 'woo_register', null, $username . ' ' . $email );
		if ( '' !== $reason && is_wp_error( $error ) ) {
			$error->add( 'botsnare_blocked', Options::message() );
		}
		return $error;
	}

	/* ---------- Core registration ---------- */

	/**
	 * Fields on wp-login.php?action=register.
	 */
	public static function register_fields() {
		Shield::print_fields( 'wp_register' );
	}

	/**
	 * Validate core registration.
	 *
	 * @param \WP_Error $errors Errors.
	 * @param string    $login  Login.
	 * @param string    $email  Email.
	 * @return \WP_Error
	 */
	public static function register_check( $errors, $login, $email ) {
		$reason = Shield::verify( 'wp_register', null, $login . ' ' . $email );
		if ( '' !== $reason ) {
			$errors->add( 'botsnare_blocked', '<strong>' . esc_html__( 'Error:', 'botsnare-anti-spam' ) . '</strong> ' . esc_html( Options::message() ) );
		}
		return $errors;
	}
}
