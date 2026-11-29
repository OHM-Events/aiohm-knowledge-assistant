<?php
/**
 * Connect a ShareAI account with OAuth (authorization code + PKCE).
 *
 * The site owner signs in to ShareAI and approves the AIOHM Knowledge
 * Assistant plan. AI requests then run on the owner's ShareAI wallet at
 * network cost plus the builder markup ShareAI shows on its consent screen.
 *
 * ShareAI only accepts callback addresses that are registered exactly, and
 * every WordPress site has its own domain. So ShareAI returns to one
 * registered relay, and the relay hands the one-time code back to the site
 * that started the connection. The relay never sees a token: the code is
 * exchanged here, with a PKCE verifier that never leaves this site.
 *
 * @package AIOHM_KB_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * ShareAI OAuth connection, token storage and API calls.
 */
/**
 * An error whose message is written for site visitors (for example the daily
 * question limit), so the public chat may show it as it is.
 */
class AIOHM_KB_Visitor_Message_Exception extends Exception {}

class AIOHM_KB_ShareAI_Connect {

	const OPTION        = 'aiohm_kb_shareai_connection';
	const LOCK_OPTION   = 'aiohm_kb_shareai_refresh_lock';
	const USAGE_OPTION  = 'aiohm_kb_shareai_daily_usage';
	const NOTICE_KEY    = 'aiohm_kb_shareai_notice_';
	const PKCE_KEY      = 'aiohm_kb_shareai_pkce_';
	const MODELS_KEY    = 'aiohm_kb_shareai_models';
	const DEFAULT_CAP   = 300;

	const AUTHORIZE_URL = 'https://auth.shareai.now/oauth/authorize';
	const TOKEN_URL     = 'https://auth.shareai.now/oauth/token';
	const USERINFO_URL  = 'https://auth.shareai.now/oauth/userinfo';
	const REVOKE_URL    = 'https://auth.shareai.now/oauth/revoke';
	const API_URL       = 'https://api.shareai.now/api/v1';

	/** Public PKCE client of the "AIOHM Knowledge Assistant" ShareAI app. */
	const CLIENT_ID = '90bd7595f6bb64f73a28dc18e96b7a6d';

	/** The relay registered as this app's callback in ShareAI. */
	const RELAY_URL = 'https://www.ohm.events/wp-json/aiohm-kb/v1/shareai/relay';

	/**
	 * monetization_gateway is the scope AIOHM's 10% plan covers. Until
	 * ShareAI approves the Gateway for this app, a test site can set
	 * AIOHM_KB_SHAREAI_SCOPES to "openid profile inference".
	 */
	const SCOPES = 'openid profile monetization_gateway';

	/**
	 * Hook everything up.
	 */
	public static function init() {
		add_action( 'admin_post_aiohm_kb_shareai_connect', array( __CLASS__, 'handle_connect' ) );
		add_action( 'admin_post_aiohm_kb_shareai_callback', array( __CLASS__, 'handle_callback' ) );
		add_action( 'admin_post_aiohm_kb_shareai_disconnect', array( __CLASS__, 'handle_disconnect' ) );
		add_action( 'admin_post_aiohm_kb_shareai_save', array( __CLASS__, 'handle_save' ) );
		add_action( 'admin_notices', array( __CLASS__, 'show_notice' ) );

		if ( self::is_relay_host() ) {
			add_action( 'rest_api_init', array( __CLASS__, 'register_relay_route' ) );
		}
	}

	/* ------------------------------------------------------------------
	 * Configuration
	 * ------------------------------------------------------------------ */

	public static function client_id() {
		$id = defined( 'AIOHM_KB_SHAREAI_CLIENT_ID' ) ? AIOHM_KB_SHAREAI_CLIENT_ID : self::CLIENT_ID;
		return (string) apply_filters( 'aiohm_kb_shareai_client_id', $id );
	}

	public static function redirect_uri() {
		$url = defined( 'AIOHM_KB_SHAREAI_RELAY_URL' ) ? AIOHM_KB_SHAREAI_RELAY_URL : self::RELAY_URL;
		return (string) apply_filters( 'aiohm_kb_shareai_relay_url', $url );
	}

	public static function scopes() {
		$scopes = defined( 'AIOHM_KB_SHAREAI_SCOPES' ) ? AIOHM_KB_SHAREAI_SCOPES : self::SCOPES;
		return trim( (string) apply_filters( 'aiohm_kb_shareai_scopes', $scopes ) );
	}

	/** True on the one site that serves the relay (AIOHM's own host, or a local test site). */
	public static function is_relay_host() {
		return defined( 'AIOHM_KB_SHAREAI_RELAY' ) && AIOHM_KB_SHAREAI_RELAY;
	}

	/** A nonce-protected admin-post link for connect and disconnect. */
	public static function action_url( $action ) {
		return wp_nonce_url( admin_url( 'admin-post.php?action=' . $action ), $action, 'aiohm_shareai_nonce' );
	}

	public static function settings_url() {
		return admin_url( 'admin.php?page=aiohm-settings' );
	}

	/* ------------------------------------------------------------------
	 * Stored connection
	 * ------------------------------------------------------------------ */

	/** The stored connection without tokens, or an empty array. */
	public static function get() {
		$data = get_option( self::OPTION, array() );
		return is_array( $data ) ? $data : array();
	}

	public static function is_connected() {
		$data = self::get();
		return ! empty( $data['refresh_token'] ) || ( ! empty( $data['access_token'] ) && (int) ( $data['expires_at'] ?? 0 ) > time() );
	}

	/** Whether the approved grant carries AIOHM's builder plan. */
	public static function has_builder_plan() {
		$scopes = (array) ( self::get()['scopes'] ?? array() );
		return in_array( 'monetization_gateway', $scopes, true );
	}

	private static function save( array $data ) {
		// Not autoloaded: tokens are read only when a request needs them.
		update_option( self::OPTION, $data, false );
	}

	private static function enc( $value ) {
		return '' === (string) $value ? '' : AIOHM_KB_Assistant::encrypt_api_key( (string) $value );
	}

	private static function dec( $value ) {
		return '' === (string) $value ? '' : AIOHM_KB_Assistant::decrypt_api_key( (string) $value );
	}

	/* ------------------------------------------------------------------
	 * Connect
	 * ------------------------------------------------------------------ */

	/**
	 * Start the connection: create the PKCE pair and send the owner to ShareAI.
	 */
	public static function handle_connect() {
		self::require_admin( 'aiohm_kb_shareai_connect' );

		$settings = AIOHM_KB_Assistant::get_settings();
		if ( empty( $settings['external_api_consent'] ) ) {
			self::flash( 'error', __( 'Allow external AI services in the privacy settings first. Nothing is sent to ShareAI before you do.', 'aiohm-knowledge-assistant' ) );
			self::back();
		}

		$verifier = self::b64url( random_bytes( 48 ) );
		$nonce    = self::b64url( random_bytes( 18 ) );
		set_transient(
			self::PKCE_KEY . $nonce,
			array(
				'verifier' => $verifier,
				'user_id'  => get_current_user_id(),
			),
			15 * MINUTE_IN_SECONDS
		);

		$state = self::b64url(
			wp_json_encode(
				array(
					'r' => admin_url( 'admin-post.php?action=aiohm_kb_shareai_callback' ),
					'n' => $nonce,
				)
			)
		);

		$url = add_query_arg(
			array_map(
				'rawurlencode',
				array(
				'response_type'         => 'code',
				'client_id'             => self::client_id(),
				'redirect_uri'          => self::redirect_uri(),
				'scope'                 => self::scopes(),
				'state'                 => $state,
				'code_challenge'        => self::b64url( hash( 'sha256', $verifier, true ) ),
				'code_challenge_method' => 'S256',
				)
			),
			self::AUTHORIZE_URL
		);

		// Two hosts are involved (auth.shareai.now, then console.shareai.now).
		add_filter(
			'allowed_redirect_hosts',
			static function ( $hosts ) {
				$hosts[] = 'auth.shareai.now';
				$hosts[] = 'console.shareai.now';
				return $hosts;
			}
		);
		wp_safe_redirect( $url );
		exit;
	}

	/**
	 * The relay sent the owner back here with ShareAI's one-time code.
	 */
	public static function handle_callback() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Only an administrator can connect ShareAI.', 'aiohm-knowledge-assistant' ), 403 );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- OAuth state carries a single-use nonce checked below.
		$state = isset( $_GET['state'] ) ? sanitize_text_field( wp_unslash( $_GET['state'] ) ) : '';
		$code  = isset( $_GET['code'] ) ? sanitize_text_field( wp_unslash( $_GET['code'] ) ) : '';
		$error = isset( $_GET['error'] ) ? sanitize_key( wp_unslash( $_GET['error'] ) ) : '';
		$desc  = isset( $_GET['error_description'] ) ? sanitize_text_field( wp_unslash( $_GET['error_description'] ) ) : '';
		// phpcs:enable

		$decoded = json_decode( (string) self::b64url_decode( $state ), true );
		$nonce   = is_array( $decoded ) ? (string) ( $decoded['n'] ?? '' ) : '';
		$pkce    = '' !== $nonce ? get_transient( self::PKCE_KEY . $nonce ) : false;
		if ( '' !== $nonce ) {
			delete_transient( self::PKCE_KEY . $nonce );
		}

		if ( ! is_array( $pkce ) || (int) $pkce['user_id'] !== get_current_user_id() ) {
			self::flash( 'error', __( 'This ShareAI sign-in expired or was started elsewhere. Start the connection again.', 'aiohm-knowledge-assistant' ) );
			self::back();
		}

		if ( '' !== $error ) {
			$message = 'access_denied' === $error
				? __( 'The ShareAI connection was cancelled. Nothing changed.', 'aiohm-knowledge-assistant' )
				: __( 'ShareAI could not authorize this site.', 'aiohm-knowledge-assistant' );
			if ( '' !== $desc ) {
				/* translators: %s: reason given by ShareAI */
				$message .= ' ' . sprintf( __( 'ShareAI says: "%s"', 'aiohm-knowledge-assistant' ), mb_substr( $desc, 0, 300 ) );
			}
			self::flash( 'error', $message );
			self::back();
		}

		$response = wp_remote_post(
			self::TOKEN_URL,
			array(
				'timeout' => 20,
				'body'    => array(
					'grant_type'    => 'authorization_code',
					'code'          => $code,
					'redirect_uri'  => self::redirect_uri(),
					'client_id'     => self::client_id(),
					'code_verifier' => $pkce['verifier'],
				),
			)
		);
		$tokens = self::json( $response );
		if ( empty( $tokens['access_token'] ) ) {
			self::flash( 'error', __( 'ShareAI did not return a token for this site. Start the connection again.', 'aiohm-knowledge-assistant' ) );
			self::back();
		}

		$data = array(
			'access_token'  => self::enc( $tokens['access_token'] ),
			'refresh_token' => self::enc( $tokens['refresh_token'] ?? '' ),
			'expires_at'    => time() + max( 60, (int) ( $tokens['expires_in'] ?? 900 ) ),
			'scopes'        => self::parse_scopes( $tokens['scope'] ?? self::scopes() ),
			'connected_at'  => time(),
			'connected_by'  => get_current_user_id(),
		);

		// User info names the account on the settings page (and exercises
		// the profile scope ShareAI checks before publication).
		$info = self::json(
			wp_remote_get(
				self::USERINFO_URL,
				array(
					'timeout' => 15,
					'headers' => array( 'Authorization' => 'Bearer ' . $tokens['access_token'] ),
				)
			)
		);
		$data['account'] = sanitize_text_field( (string) ( $info['name'] ?? $info['preferred_username'] ?? $info['email'] ?? '' ) );
		$data['subject'] = sanitize_text_field( (string) ( $info['sub'] ?? '' ) );

		self::save( $data );
		delete_transient( self::MODELS_KEY );
		self::use_shareai_as_default();

		self::flash( 'success', __( 'ShareAI is connected. Your assistant now runs on your ShareAI wallet.', 'aiohm-knowledge-assistant' ) );
		self::back();
	}

	/** Make ShareAI the default provider after a successful connect. */
	private static function use_shareai_as_default() {
		$settings = get_option( 'aiohm_kb_settings', array() );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}
		$previous = (string) ( $settings['default_ai_provider'] ?? '' );
		if ( '' !== $previous && 'shareai' !== $previous ) {
			// Existing knowledge base vectors came from this provider. Search
			// keeps using it until a ShareAI embedding model is chosen.
			$settings['shareai_previous_provider'] = $previous;
		}
		$settings['default_ai_provider'] = 'shareai';
		if ( empty( $settings['shareai_model'] ) || 0 === strpos( (string) $settings['shareai_model'], 'llama4:' ) ) {
			$models = self::models();
			if ( ! empty( $models['chat'] ) ) {
				// A fast, low-cost default; the owner can change it on the card.
				$preferred                 = (string) apply_filters( 'aiohm_kb_shareai_default_model', 'deepseek/deepseek-v4-flash' );
				$settings['shareai_model'] = in_array( $preferred, $models['chat'], true ) ? $preferred : (string) reset( $models['chat'] );
			}
		}
		if ( empty( $settings['shareai_embedding_model'] ) ) {
			$models = self::models();
			// The low-cost default. Until ShareAI enables embeddings for an
			// account, calls are refused and search falls back to keywords.
			$preferred = (string) apply_filters( 'aiohm_kb_shareai_default_embedding_model', 'openai/text-embedding-3-small' );
			if ( in_array( $preferred, (array) ( $models['embedding'] ?? array() ), true ) ) {
				$settings['shareai_embedding_model'] = $preferred;
			}
		}
		update_option( 'aiohm_kb_settings', $settings );
	}

	/**
	 * Disconnect: revoke the grant at ShareAI, then forget the tokens here.
	 */
	public static function handle_disconnect() {
		self::require_admin( 'aiohm_kb_shareai_disconnect' );
		self::disconnect();
		self::flash( 'success', __( 'ShareAI is disconnected. Its tokens were revoked and removed from this site.', 'aiohm-knowledge-assistant' ) );
		self::back();
	}

	public static function disconnect() {
		$data = self::get();
		foreach ( array( 'refresh_token', 'access_token' ) as $type ) {
			$token = self::dec( $data[ $type ] ?? '' );
			if ( '' !== $token ) {
				wp_remote_post(
					self::REVOKE_URL,
					array(
						'timeout' => 10,
						'body'    => array(
							'token'           => $token,
							'token_type_hint' => $type,
							'client_id'       => self::client_id(),
						),
					)
				);
			}
		}
		delete_option( self::OPTION );
		delete_option( self::LOCK_OPTION );
		delete_transient( self::MODELS_KEY );
		delete_transient( self::EMBED_PAUSE_KEY );
	}

	/**
	 * Save the ShareAI model choices and the daily request cap.
	 */
	public static function handle_save() {
		self::require_admin( 'aiohm_kb_shareai_save' );
		$settings = get_option( 'aiohm_kb_settings', array() );
		if ( ! is_array( $settings ) ) {
			$settings = array();
		}
		$models = self::models();
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- checked in require_admin().
		$chat  = isset( $_POST['shareai_model'] ) ? sanitize_text_field( wp_unslash( $_POST['shareai_model'] ) ) : '';
		$embed = isset( $_POST['shareai_embedding_model'] ) ? sanitize_text_field( wp_unslash( $_POST['shareai_embedding_model'] ) ) : '';
		$cap   = isset( $_POST['shareai_daily_cap'] ) ? absint( $_POST['shareai_daily_cap'] ) : self::DEFAULT_CAP;
		// phpcs:enable
		if ( '' !== $chat && in_array( $chat, $models['chat'], true ) ) {
			$settings['shareai_model'] = $chat;
		}
		if ( '' === $embed || in_array( $embed, $models['embedding'], true ) ) {
			if ( $embed !== (string) ( $settings['shareai_embedding_model'] ?? '' ) ) {
				// A new model gets a fresh try.
				delete_transient( self::EMBED_PAUSE_KEY );
			}
			$settings['shareai_embedding_model'] = $embed;
		}
		$settings['shareai_daily_cap'] = $cap;
		update_option( 'aiohm_kb_settings', $settings );
		self::flash( 'success', __( 'ShareAI settings saved.', 'aiohm-knowledge-assistant' ) );
		self::back();
	}

	/* ------------------------------------------------------------------
	 * Tokens
	 * ------------------------------------------------------------------ */

	/**
	 * A valid access token, refreshed when it is about to expire.
	 *
	 * ShareAI rotates refresh tokens: each one works once. Visitor chats can
	 * arrive at the same moment, so only one request refreshes (an atomic
	 * add_option lock) and the others wait for the new token.
	 *
	 * @throws Exception When the site must reconnect.
	 */
	public static function access_token( $force_refresh = false ) {
		$data = self::get();
		if ( ! $force_refresh && ! empty( $data['access_token'] ) && (int) ( $data['expires_at'] ?? 0 ) > time() + 60 ) {
			return self::dec( $data['access_token'] );
		}
		if ( empty( $data['refresh_token'] ) ) {
			throw new Exception( esc_html__( 'Your ShareAI connection has ended. Reconnect ShareAI in the AIOHM settings.', 'aiohm-knowledge-assistant' ) );
		}

		$seen = (string) $data['access_token'];
		if ( ! self::take_lock() ) {
			return self::wait_for_refresh( $seen );
		}

		try {
			// Another request may have refreshed while this one waited for
			// the lock. Its refresh token is already used, so read again.
			$data = self::fresh();
			if ( ! $force_refresh && ! empty( $data['access_token'] ) && $data['access_token'] !== $seen && (int) ( $data['expires_at'] ?? 0 ) > time() + 60 ) {
				return self::dec( $data['access_token'] );
			}
			if ( empty( $data['refresh_token'] ) ) {
				throw new Exception( esc_html__( 'Your ShareAI connection has ended. Reconnect ShareAI in the AIOHM settings.', 'aiohm-knowledge-assistant' ) );
			}

			$response = wp_remote_post(
				self::TOKEN_URL,
				array(
					'timeout' => 20,
					'body'    => array(
						'grant_type'    => 'refresh_token',
						'refresh_token' => self::dec( $data['refresh_token'] ),
						'client_id'     => self::client_id(),
					),
				)
			);
			$tokens = self::json( $response );
			if ( empty( $tokens['access_token'] ) ) {
				$code = (string) ( $tokens['error'] ?? '' );
				if ( in_array( $code, array( 'invalid_grant', 'invalid_client', 'unauthorized_client' ), true ) ) {
					$data['access_token']  = '';
					$data['refresh_token'] = '';
					$data['ended_at']      = time();
					self::save( $data );
					throw new Exception( esc_html__( 'ShareAI ended this connection. Reconnect ShareAI in the AIOHM settings.', 'aiohm-knowledge-assistant' ) );
				}
				throw new Exception( esc_html__( 'ShareAI could not renew the connection just now. Try again in a moment.', 'aiohm-knowledge-assistant' ) );
			}

			// Save the rotated refresh token before anything else uses it.
			$data['access_token'] = self::enc( $tokens['access_token'] );
			if ( ! empty( $tokens['refresh_token'] ) ) {
				$data['refresh_token'] = self::enc( $tokens['refresh_token'] );
			}
			$data['expires_at'] = time() + max( 60, (int) ( $tokens['expires_in'] ?? 900 ) );
			if ( ! empty( $tokens['scope'] ) ) {
				// A refresh can narrow a grant but never widen it.
				$data['scopes'] = array_values( array_intersect( (array) $data['scopes'], self::parse_scopes( $tokens['scope'] ) ) );
			}
			self::save( $data );
			return (string) $tokens['access_token'];
		} finally {
			delete_option( self::LOCK_OPTION );
		}
	}

	/**
	 * One refresh at a time. INSERT IGNORE is atomic, unlike add_option(),
	 * which checks and then inserts. A lock older than 30 seconds is stale.
	 */
	private static function take_lock() {
		global $wpdb;
		$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name = %s AND option_value < %d", self::LOCK_OPTION, time() - 30 ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$inserted = $wpdb->query( $wpdb->prepare( "INSERT IGNORE INTO {$wpdb->options} (option_name, option_value, autoload) VALUES (%s, %s, 'no')", self::LOCK_OPTION, (string) time() ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery
		wp_cache_delete( self::LOCK_OPTION, 'options' );
		return 1 === (int) $inserted;
	}

	/** The stored connection read from the database, not the object cache. */
	private static function fresh() {
		wp_cache_delete( self::OPTION, 'options' );
		wp_cache_delete( 'alloptions', 'options' );
		wp_cache_delete( 'notoptions', 'options' );
		return self::get();
	}

	private static function wait_for_refresh( $seen ) {
		for ( $i = 0; $i < 20; $i++ ) {
			usleep( 250000 );
			$data = self::fresh();
			if ( ! empty( $data['access_token'] ) && $data['access_token'] !== $seen && (int) $data['expires_at'] > time() ) {
				return self::dec( $data['access_token'] );
			}
		}
		throw new Exception( esc_html__( 'ShareAI is renewing the connection. Try again in a moment.', 'aiohm-knowledge-assistant' ) );
	}

	/* ------------------------------------------------------------------
	 * API
	 * ------------------------------------------------------------------ */

	/**
	 * POST to the ShareAI API with the site's token. Retries once after a 401.
	 *
	 * @throws Exception With a message the site owner can act on.
	 */
	/** Error code of the last failed API call (for example model_capability_unavailable). */
	private static $last_error_code = '';

	/** While set, embedding calls are skipped: ShareAI refused embeddings for this account. */
	const EMBED_PAUSE_KEY = 'aiohm_kb_shareai_embeddings_paused';

	public static function api_post( $path, array $payload ) {
		$token    = self::access_token();
		$response = self::raw_post( $path, $payload, $token );
		if ( 401 === (int) wp_remote_retrieve_response_code( $response ) ) {
			$response = self::raw_post( $path, $payload, self::access_token( true ) );
		}
		return self::result( $response );
	}

	private static function raw_post( $path, array $payload, $token ) {
		return wp_remote_post(
			self::API_URL . '/' . ltrim( $path, '/' ),
			array(
				'timeout' => 60,
				'headers' => array(
					'Authorization' => 'Bearer ' . $token,
					'Content-Type'  => 'application/json',
					'Accept'        => 'application/json',
				),
				'body'    => wp_json_encode( $payload ),
			)
		);
	}

	private static function result( $response ) {
		if ( is_wp_error( $response ) ) {
			throw new Exception( esc_html__( 'ShareAI could not be reached. Try again in a moment.', 'aiohm-knowledge-assistant' ) );
		}
		$status = (int) wp_remote_retrieve_response_code( $response );
		$body   = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		if ( $status >= 200 && $status < 300 && is_array( $body ) ) {
			return $body;
		}

		$error = is_array( $body ) && is_array( $body['error'] ?? null ) ? $body['error'] : array();
		$code  = (string) ( $error['code'] ?? '' );
		if ( '' === $code ) {
			$code = 402 === $status ? 'insufficient_credits' : ( 429 === $status ? 'oauth_rate_limit' : 'http_' . $status );
		}
		self::remember_stop( $code, $error );
		self::$last_error_code = $code;

		switch ( $code ) {
			case 'insufficient_credits':
				$message = __( 'Your ShareAI wallet is out of credit. Add credit in ShareAI Wallet, then try again.', 'aiohm-knowledge-assistant' );
				break;
			case 'application_spending_limit_exceeded':
				$message = __( 'This site reached the monthly limit you set for it in ShareAI. Raise it in the ShareAI Console, or wait for the reset.', 'aiohm-knowledge-assistant' );
				break;
			case 'oauth_rate_limit':
				$message = __( 'ShareAI is receiving too many requests from this site. Try again in a minute.', 'aiohm-knowledge-assistant' );
				break;
			case 'model_capability_unavailable':
				$message = __( 'ShareAI does not offer this model for this kind of request yet. Choose another model in the AIOHM settings.', 'aiohm-knowledge-assistant' );
				break;
			case 'consent_required':
				$message = __( 'ShareAI needs you to approve this connection again. Reconnect ShareAI in the AIOHM settings.', 'aiohm-knowledge-assistant' );
				break;
			default:
				$message = __( 'ShareAI could not answer this request.', 'aiohm-knowledge-assistant' );
		}
		throw new Exception( esc_html( $message ) );
	}

	/** Keep the last billing stop for the settings page (never the short-lived billing link). */
	private static function remember_stop( $code, array $error ) {
		if ( ! in_array( $code, array( 'insufficient_credits', 'application_spending_limit_exceeded', 'consent_required' ), true ) ) {
			return;
		}
		$data = self::get();
		if ( empty( $data ) ) {
			return;
		}
		$data['last_stop'] = array(
			'code'          => $code,
			'monthly_limit' => isset( $error['monthly_limit'] ) ? sanitize_text_field( (string) $error['monthly_limit'] ) : '',
			'reset_at'      => isset( $error['reset_at'] ) ? sanitize_text_field( (string) $error['reset_at'] ) : '',
			'seen_at'       => time(),
		);
		self::save( $data );
	}

	private static function clear_stop() {
		$data = self::get();
		if ( ! empty( $data['last_stop'] ) ) {
			unset( $data['last_stop'] );
			self::save( $data );
		}
	}

	/**
	 * One chat answer.
	 *
	 * @throws Exception On any failure.
	 */
	public static function chat( $system, $user, $temperature, $model ) {
		self::count_request();
		$body = self::api_post(
			'chat/completions',
			array(
				'model'       => $model,
				'messages'    => array(
					array(
						'role'    => 'system',
						'content' => (string) $system,
					),
					array(
						'role'    => 'user',
						'content' => (string) $user,
					),
				),
				'temperature' => (float) $temperature,
				'max_tokens'  => 2000,
				'stream'      => false,
			)
		);
		self::clear_stop();
		// OpenAI shape (choices) or ShareAI's native shape (message.content).
		$content = $body['choices'][0]['message']['content'] ?? ( $body['message']['content'] ?? null );
		if ( ! is_string( $content ) || '' === trim( $content ) ) {
			throw new Exception( esc_html__( 'ShareAI returned an empty answer.', 'aiohm-knowledge-assistant' ) );
		}
		$tokens = (int) ( $body['usage']['total_tokens'] ?? ( (int) ( $body['prompt_eval_count'] ?? 0 ) + (int) ( $body['eval_count'] ?? 0 ) ) );
		if ( class_exists( 'AIOHM_KB_Core_Init' ) ) {
			AIOHM_KB_Core_Init::log_ai_usage( 'shareai', $tokens, 0 );
		}
		return $content;
	}

	/**
	 * One embedding vector.
	 *
	 * @throws Exception On any failure.
	 */
	public static function embedding( $text, $model ) {
		if ( '' === (string) $model ) {
			throw new Exception( esc_html__( 'Choose a ShareAI embedding model in the AIOHM settings first.', 'aiohm-knowledge-assistant' ) );
		}
		// ShareAI refused embeddings recently: skip the call, so a site scan
		// does not wait on one refused request per chunk. Search uses keywords.
		if ( get_transient( self::EMBED_PAUSE_KEY ) ) {
			throw new Exception( esc_html__( 'ShareAI embeddings are not available for this account right now. Search uses keywords instead.', 'aiohm-knowledge-assistant' ) );
		}
		self::$last_error_code = '';
		try {
			$body = self::api_post(
				'embeddings',
				array(
					'model' => $model,
					'input' => (string) $text,
				)
			);
		} catch ( Exception $e ) {
			if ( 'model_capability_unavailable' === self::$last_error_code ) {
				set_transient( self::EMBED_PAUSE_KEY, $model, 6 * HOUR_IN_SECONDS );
			}
			throw $e;
		}
		delete_transient( self::EMBED_PAUSE_KEY );
		self::clear_stop();
		$vector = $body['data'][0]['embedding'] ?? null;
		if ( ! is_array( $vector ) || array() === $vector ) {
			throw new Exception( esc_html__( 'ShareAI returned no embedding.', 'aiohm-knowledge-assistant' ) );
		}
		return array_map( 'floatval', $vector );
	}

	/**
	 * Chat and embedding models this connection may use, cached for a day.
	 *
	 * @return array{chat: string[], embedding: string[]}
	 */
	public static function models( $refresh = false ) {
		$empty = array(
			'chat'      => array(),
			'embedding' => array(),
		);
		if ( ! self::is_connected() ) {
			return $empty;
		}
		$cached = get_transient( self::MODELS_KEY );
		if ( ! $refresh && is_array( $cached ) ) {
			return $cached;
		}
		try {
			$response = wp_remote_get(
				self::API_URL . '/models',
				array(
					'timeout' => 20,
					'headers' => array(
						'Authorization' => 'Bearer ' . self::access_token(),
						'Accept'        => 'application/json',
					),
				)
			);
			$body = self::json( $response );
		} catch ( Exception $e ) {
			return $empty;
		}
		$rows   = is_array( $body['data'] ?? null ) ? $body['data'] : ( is_array( $body ) && isset( $body[0] ) ? $body : array() );
		$result = $empty;
		foreach ( $rows as $row ) {
			if ( ! is_array( $row ) || empty( $row['id'] ) || false === ( $row['enabled'] ?? true ) || false === ( $row['available'] ?? true ) ) {
				continue;
			}
			$tags = array();
			foreach ( array_merge( (array) ( $row['capabilities'] ?? array() ), (array) ( $row['supported_endpoints'] ?? array() ) ) as $name => $value ) {
				if ( is_string( $value ) ) {
					$tags[] = strtolower( $value );
				} elseif ( true === $value && is_string( $name ) ) {
					$tags[] = strtolower( $name );
				}
			}
			if ( is_string( $row['type'] ?? null ) ) {
				$tags[] = strtolower( $row['type'] );
			}
			$id = sanitize_text_field( (string) $row['id'] );
			foreach ( $tags as $tag ) {
				if ( preg_match( '#(^|/)embeddings?$#', $tag ) ) {
					$result['embedding'][ $id ] = $id;
				} elseif ( preg_match( '#^(chat|text|chat_completions)$|chat/completions$#', $tag ) ) {
					$result['chat'][ $id ] = $id;
				}
			}
			if ( array() === $tags ) {
				// ShareAI's OAuth model list may carry no capability tags.
				// Embedding models name themselves.
				if ( preg_match( '/embed/i', $id ) ) {
					$result['embedding'][ $id ] = $id;
				} else {
					$result['chat'][ $id ] = $id;
				}
			}
		}
		$result['chat']      = array_values( $result['chat'] );
		$result['embedding'] = array_values( $result['embedding'] );
		sort( $result['chat'] );
		sort( $result['embedding'] );
		set_transient( self::MODELS_KEY, $result, empty( $result['chat'] ) ? MINUTE_IN_SECONDS : DAY_IN_SECONDS );
		return $result;
	}

	/* ------------------------------------------------------------------
	 * Daily cap: visitors spend the owner's wallet
	 * ------------------------------------------------------------------ */

	public static function daily_cap() {
		$settings = AIOHM_KB_Assistant::get_settings();
		return isset( $settings['shareai_daily_cap'] ) ? absint( $settings['shareai_daily_cap'] ) : self::DEFAULT_CAP;
	}

	public static function used_today() {
		$usage = get_option( self::USAGE_OPTION, array() );
		return ( is_array( $usage ) && ( $usage['day'] ?? '' ) === gmdate( 'Y-m-d' ) ) ? (int) $usage['count'] : 0;
	}

	/**
	 * Count one chat request. Administrators are never stopped, visitors are
	 * stopped at the cap (0 means no cap).
	 *
	 * @throws Exception When the cap is reached.
	 */
	private static function count_request() {
		$cap  = self::daily_cap();
		$used = self::used_today();
		if ( $cap > 0 && $used >= $cap && ! current_user_can( 'manage_options' ) ) {
			throw new AIOHM_KB_Visitor_Message_Exception( esc_html__( 'The assistant has answered its daily limit of questions. Please try again tomorrow.', 'aiohm-knowledge-assistant' ) );
		}
		update_option(
			self::USAGE_OPTION,
			array(
				'day'   => gmdate( 'Y-m-d' ),
				'count' => $used + 1,
			),
			false
		);
	}

	/* ------------------------------------------------------------------
	 * Relay (only on the host that ShareAI returns to)
	 * ------------------------------------------------------------------ */

	public static function register_relay_route() {
		register_rest_route(
			'aiohm-kb/v1',
			'/shareai/relay',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'relay' ),
				'permission_callback' => '__return_true',
			)
		);
	}

	/**
	 * Hand ShareAI's answer back to the site that asked for it.
	 *
	 * The destination comes from the state, so anyone could craft one. The
	 * code alone is worthless without that site's PKCE verifier, and the
	 * person sees which site they are sending it to and must confirm it.
	 */
	public static function relay( WP_REST_Request $request ) {
		$query   = (array) $request->get_query_params();
		$state   = is_string( $query['state'] ?? null ) ? $query['state'] : '';
		$decoded = json_decode( (string) self::b64url_decode( $state ), true );
		$target  = is_array( $decoded ) ? (string) ( $decoded['r'] ?? '' ) : '';

		if ( ! self::is_valid_return_url( $target ) ) {
			self::relay_page( '', '', __( 'This link does not lead back to a WordPress site. Start the connection again from your AIOHM settings.', 'aiohm-knowledge-assistant' ) );
		}

		$args = array( 'state' => $state );
		foreach ( array( 'code', 'error', 'error_description' ) as $key ) {
			$value = $query[ $key ] ?? null;
			if ( is_string( $value ) && '' !== $value ) {
				$args[ $key ] = $value;
			}
		}
		$url  = add_query_arg( array_map( 'rawurlencode', $args ), $target );
		$host = (string) wp_parse_url( $target, PHP_URL_HOST );
		self::relay_page( $url, $host, '', isset( $args['error'] ) );
	}

	/** Only https://<host>/<path>/wp-admin/admin-post.php?action=aiohm_kb_shareai_callback. */
	public static function is_valid_return_url( $url ) {
		$parts = wp_parse_url( (string) $url );
		if ( ! is_array( $parts ) || 'https' !== ( $parts['scheme'] ?? '' ) || empty( $parts['host'] ) || isset( $parts['user'] ) || isset( $parts['fragment'] ) ) {
			return false;
		}
		if ( ! preg_match( '#/wp-admin/admin-post\.php$#', (string) ( $parts['path'] ?? '' ) ) ) {
			return false;
		}
		parse_str( (string) ( $parts['query'] ?? '' ), $query );
		return array( 'action' => 'aiohm_kb_shareai_callback' ) === $query;
	}

	private static function relay_page( $url, $host, $error, $refused = false ) {
		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		header( 'X-Frame-Options: DENY' );
		header( 'Referrer-Policy: no-referrer' );
		$title = __( 'Finish connecting ShareAI', 'aiohm-knowledge-assistant' );
		?>
<!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( $title ); ?></title>
<style>
body{margin:0;background:#f6f6f4;color:#2b2b2b;font:16px/1.6 Montserrat,Arial,sans-serif;display:flex;min-height:100vh;align-items:center;justify-content:center;padding:16px;box-sizing:border-box}
main{background:#fff;border:1px solid #ddd;border-radius:16px;max-width:460px;width:100%;padding:32px;box-sizing:border-box}
h1{color:#193f10;font-size:22px;margin:0 0 12px}
.site{font-weight:700;color:#193f10;word-break:break-all}
a.btn{display:inline-block;background:#193f10;color:#fff;text-decoration:none;padding:12px 20px;border-radius:8px;font-weight:700;margin-top:16px}
.note{font-size:14px;color:#555;margin-top:20px}
</style>
</head>
<body>
<main>
	<h1><?php echo esc_html( $title ); ?></h1>
	<?php if ( '' !== $error ) : ?>
		<p><?php echo esc_html( $error ); ?></p>
	<?php else : ?>
		<?php if ( $refused ) : ?>
			<p><?php esc_html_e( 'ShareAI did not connect. Go back to your site to see the reason:', 'aiohm-knowledge-assistant' ); ?></p>
		<?php else : ?>
			<p><?php esc_html_e( 'ShareAI is ready to connect to this WordPress site:', 'aiohm-knowledge-assistant' ); ?></p>
		<?php endif; ?>
		<p class="site"><?php echo esc_html( $host ); ?></p>
		<a class="btn" href="<?php echo esc_url( $url ); ?>" rel="noreferrer"><?php esc_html_e( 'Continue to my site', 'aiohm-knowledge-assistant' ); ?></a>
		<?php if ( ! $refused ) : ?>
			<p class="note"><?php esc_html_e( 'Continue only if this is your site and you just clicked "Connect ShareAI" there. If not, close this page and nothing will be connected.', 'aiohm-knowledge-assistant' ); ?></p>
		<?php endif; ?>
	<?php endif; ?>
</main>
</body>
</html>
		<?php
		exit;
	}

	/* ------------------------------------------------------------------
	 * Helpers
	 * ------------------------------------------------------------------ */

	private static function require_admin( $action ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( esc_html__( 'Only an administrator can manage the ShareAI connection.', 'aiohm-knowledge-assistant' ), 403 );
		}
		check_admin_referer( $action, 'aiohm_shareai_nonce' );
	}

	private static function json( $response ) {
		if ( is_wp_error( $response ) ) {
			return array();
		}
		$body = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		return is_array( $body ) ? $body : array();
	}

	private static function parse_scopes( $scope ) {
		$list = is_array( $scope ) ? $scope : preg_split( '/[\s,]+/', (string) $scope );
		return array_values( array_filter( array_map( 'sanitize_key', (array) $list ) ) );
	}

	private static function b64url( $raw ) {
		return rtrim( strtr( base64_encode( $raw ), '+/', '-_' ), '=' ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_encode -- PKCE and OAuth state encoding.
	}

	private static function b64url_decode( $value ) {
		$value = strtr( (string) $value, '-_', '+/' );
		return base64_decode( $value . str_repeat( '=', ( 4 - strlen( $value ) % 4 ) % 4 ), true ); // phpcs:ignore WordPress.PHP.DiscouragedPHPFunctions.obfuscation_base64_decode -- OAuth state decoding.
	}

	private static function flash( $type, $message ) {
		set_transient(
			self::NOTICE_KEY . get_current_user_id(),
			array(
				'type'    => $type,
				'message' => $message,
			),
			5 * MINUTE_IN_SECONDS
		);
	}

	private static function back() {
		wp_safe_redirect( self::settings_url() . '#aiohm-shareai-connect' );
		exit;
	}

	public static function show_notice() {
		$key    = self::NOTICE_KEY . get_current_user_id();
		$notice = get_transient( $key );
		if ( ! is_array( $notice ) ) {
			return;
		}
		delete_transient( $key );
		$class = 'success' === $notice['type'] ? 'notice-success' : 'notice-error';
		printf( '<div class="notice %1$s is-dismissible"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $notice['message'] ) );
	}
}
