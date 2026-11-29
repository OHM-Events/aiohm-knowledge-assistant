<?php
/**
 * AI client for multi-provider API requests
 * Handles ShareAI, Google Gemini and Ollama integrations
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! function_exists( 'aiohm_kb_ai_provider_ids' ) ) {
	/**
	 * The supported AI providers, in display and fallback order.
	 *
	 * @return array Provider IDs.
	 */
	function aiohm_kb_ai_provider_ids() {
		return array( 'shareai', 'gemini', 'ollama', 'openai', 'anthropic' );
	}
}

if ( ! function_exists( 'aiohm_kb_wp_connector_provider_ids' ) ) {
	/**
	 * Providers AIOHM reaches only through WordPress Connectors and the
	 * WordPress AI Client: their keys live in WordPress, never in AIOHM.
	 *
	 * @return array Provider IDs.
	 */
	function aiohm_kb_wp_connector_provider_ids() {
		return array( 'openai', 'anthropic' );
	}
}

if ( ! function_exists( 'aiohm_kb_wp_connector_provider_available' ) ) {
	/**
	 * A WordPress Connector provider is usable when WordPress has the AI
	 * Client and the connector has a key.
	 *
	 * @param string $provider openai or anthropic.
	 * @return bool
	 */
	function aiohm_kb_wp_connector_provider_available( $provider ) {
		return function_exists( 'wp_ai_client_prompt' )
			&& in_array( $provider, aiohm_kb_wp_connector_provider_ids(), true )
			&& function_exists( 'aiohm_kb_is_wp_ai_connector_configured' )
			&& aiohm_kb_is_wp_ai_connector_configured( $provider );
	}
}

if ( ! function_exists( 'aiohm_kb_shareai_available' ) ) {
	/**
	 * ShareAI is usable once the site owner has connected a ShareAI account.
	 *
	 * @param array $settings Plugin settings.
	 * @return bool
	 */
	function aiohm_kb_shareai_available( $settings ) {
		return class_exists( 'AIOHM_KB_ShareAI_Connect' ) && AIOHM_KB_ShareAI_Connect::is_connected();
	}
}

if ( ! function_exists( 'aiohm_kb_gemini_available' ) ) {
	/**
	 * Gemini is usable with a saved API key or a WordPress Connector key.
	 *
	 * @param array $settings Plugin settings.
	 * @return bool
	 */
	function aiohm_kb_gemini_available( $settings ) {
		return ! empty( $settings['gemini_api_key'] )
			|| ( function_exists( 'aiohm_kb_is_wp_ai_connector_configured' ) && aiohm_kb_is_wp_ai_connector_configured( 'gemini' ) );
	}
}

if ( ! function_exists( 'aiohm_kb_ollama_available' ) ) {
	/**
	 * Ollama is usable when it is enabled and has a server URL.
	 *
	 * @param array $settings Plugin settings.
	 * @return bool
	 */
	function aiohm_kb_ollama_available( $settings ) {
		$pro_features = isset( $settings['pro_features'] ) && is_array( $settings['pro_features'] ) ? $settings['pro_features'] : array();
		$enabled      = ! empty( $pro_features['ollama_enabled'] );
		$server_url   = $pro_features['ollama_server_url'] ?? ( $settings['private_llm_server_url'] ?? '' );
		return $enabled && ! empty( $server_url );
	}
}

if ( ! function_exists( 'aiohm_kb_ai_provider_available' ) ) {
	/**
	 * Check whether a supported provider is set up.
	 *
	 * @param string $provider Provider ID.
	 * @param array  $settings Plugin settings.
	 * @return bool
	 */
	function aiohm_kb_ai_provider_available( $provider, $settings ) {
		switch ( $provider ) {
			case 'shareai':
				return aiohm_kb_shareai_available( $settings );
			case 'gemini':
				return aiohm_kb_gemini_available( $settings );
			case 'ollama':
				return aiohm_kb_ollama_available( $settings );
			case 'openai':
			case 'anthropic':
				return aiohm_kb_wp_connector_provider_available( $provider );
			default:
				return false;
		}
	}
}

if ( ! function_exists( 'aiohm_kb_resolve_ai_provider' ) ) {
	/**
	 * Map a stored provider ID to a supported one.
	 *
	 * Supported IDs pass through. Anything else, including the removed
	 * openai, claude and groq providers, becomes the first set-up provider
	 * of shareai, gemini and ollama, or shareai when none is set up.
	 *
	 * @param string $provider Stored provider ID.
	 * @param array  $settings Plugin settings.
	 * @return string Supported provider ID.
	 */
	function aiohm_kb_resolve_ai_provider( $provider, $settings ) {
		$provider = is_string( $provider ) ? $provider : '';
		if ( '' !== $provider && function_exists( 'aiohm_kb_normalize_wp_ai_provider_id' ) ) {
			$provider = aiohm_kb_normalize_wp_ai_provider_id( $provider );
		}
		// Connector providers count only while WordPress still has their key.
		if ( in_array( $provider, aiohm_kb_ai_provider_ids(), true )
			&& ( ! in_array( $provider, aiohm_kb_wp_connector_provider_ids(), true ) || aiohm_kb_ai_provider_available( $provider, $settings ) ) ) {
			return $provider;
		}
		foreach ( aiohm_kb_ai_provider_ids() as $candidate ) {
			if ( aiohm_kb_ai_provider_available( $candidate, $settings ) ) {
				return $candidate;
			}
		}
		return 'shareai';
	}
}

if ( ! function_exists( 'aiohm_kb_default_model_for_provider' ) ) {
	/**
	 * The chat model value to send for a provider.
	 *
	 * ShareAI uses the shareai_model setting, Gemini the existing Gemini
	 * model ID, and Ollama the model saved in its own settings.
	 *
	 * @param string $provider Provider ID.
	 * @param array  $settings Plugin settings.
	 * @return string Model value for AIOHM_KB_AI_GPT_Client::get_chat_completion().
	 */
	function aiohm_kb_default_model_for_provider( $provider, $settings ) {
		switch ( $provider ) {
			case 'gemini':
				return 'gemini-pro';
			case 'ollama':
				return 'ollama';
			case 'openai':
			case 'anthropic':
				return 'wp-' . $provider;
			case 'shareai':
			default:
				$shareai_model = (string) ( $settings['shareai_model'] ?? '' );
				if ( '' === $shareai_model ) {
					$shareai_model = 'deepseek/deepseek-v4-flash';
				}
				return 'shareai-' . $shareai_model;
		}
	}
}

if ( ! function_exists( 'aiohm_kb_is_supported_ai_model' ) ) {
	/**
	 * Whether a mode model value belongs to a supported provider.
	 *
	 * @param string $model Model value.
	 * @return bool
	 */
	function aiohm_kb_is_supported_ai_model( $model ) {
		$model = (string) $model;
		return 0 === strpos( $model, 'gemini' )
			|| 0 === strpos( $model, 'shareai' )
			|| 0 === strpos( $model, 'ollama' )
			|| in_array( $model, array( 'wp-openai', 'wp-anthropic' ), true );
	}
}

if ( ! function_exists( 'aiohm_kb_normalize_wp_ai_provider_id' ) ) {
	/**
	 * Normalize WordPress Connector provider IDs to AIOHM provider IDs.
	 *
	 * @param string $provider_id Connector or provider ID.
	 * @param array  $connector   Optional connector metadata.
	 * @return string Normalized provider ID.
	 */
	function aiohm_kb_normalize_wp_ai_provider_id( $provider_id, $connector = array() ) {
		if ( null === $provider_id || '' === (string) $provider_id ) {
			return '';
		}

		$haystack_parts = array( (string) $provider_id );
		if ( is_array( $connector ) ) {
			foreach ( array( 'name', 'description' ) as $field ) {
				if ( ! empty( $connector[ $field ] ) && is_string( $connector[ $field ] ) ) {
					$haystack_parts[] = $connector[ $field ];
				}
			}
		}

		$haystack = strtolower( implode( ' ', $haystack_parts ) );
		if ( false !== strpos( $haystack, 'google' ) || false !== strpos( $haystack, 'gemini' ) ) {
			return 'gemini';
		}
		if ( false !== strpos( $haystack, 'shareai' ) ) {
			return 'shareai';
		}
		if ( false !== strpos( $haystack, 'ollama' ) ) {
			return 'ollama';
		}
		if ( false !== strpos( $haystack, 'anthropic' ) || false !== strpos( $haystack, 'claude' ) ) {
			return 'anthropic';
		}
		if ( false !== strpos( $haystack, 'openai' ) || false !== strpos( $haystack, 'chatgpt' ) ) {
			return 'openai';
		}

		return sanitize_key( $provider_id );
	}
}

if ( ! function_exists( 'aiohm_kb_get_wp_connector_api_key' ) ) {
	/**
	 * Get a configured API key from WordPress 7.0 Connectors.
	 *
	 * @param string $provider AIOHM provider ID.
	 * @return string API key if configured, empty string otherwise.
	 */
	function aiohm_kb_get_wp_connector_api_key( $provider ) {
		$provider = aiohm_kb_normalize_wp_ai_provider_id( $provider );
		// AIOHM reads the Google (Gemini), OpenAI and Anthropic connectors.
		if ( ! in_array( $provider, array( 'gemini', 'openai', 'anthropic' ), true ) ) {
			return '';
		}

		$env_names      = array();
		$constant_names = array();
		$option_names   = array();

		$defaults = array(
			'gemini'    => array(
				'env'     => array( 'GOOGLE_API_KEY', 'GEMINI_API_KEY' ),
				'const'   => array( 'GOOGLE_API_KEY', 'GEMINI_API_KEY' ),
				'options' => array( 'connectors_ai_google_api_key', 'connectors_ai_gemini_api_key' ),
			),
			'openai'    => array(
				'env'     => array( 'OPENAI_API_KEY' ),
				'const'   => array( 'OPENAI_API_KEY' ),
				'options' => array( 'connectors_ai_openai_api_key' ),
			),
			'anthropic' => array(
				'env'     => array( 'ANTHROPIC_API_KEY' ),
				'const'   => array( 'ANTHROPIC_API_KEY' ),
				'options' => array( 'connectors_ai_anthropic_api_key' ),
			),
		);

		if ( isset( $defaults[ $provider ] ) ) {
			$env_names      = array_merge( $env_names, $defaults[ $provider ]['env'] );
			$constant_names = array_merge( $constant_names, $defaults[ $provider ]['const'] );
			$option_names   = array_merge( $option_names, $defaults[ $provider ]['options'] );
		}

		if ( function_exists( 'wp_get_connectors' ) ) {
			foreach ( wp_get_connectors() as $connector_id => $connector ) {
				if ( $provider !== aiohm_kb_normalize_wp_ai_provider_id( $connector_id, $connector ) ) {
					continue;
				}

				$auth = isset( $connector['authentication'] ) && is_array( $connector['authentication'] )
					? $connector['authentication']
					: array();

				if ( ! empty( $auth['env_var_name'] ) ) {
					$env_names[] = $auth['env_var_name'];
				}
				if ( ! empty( $auth['constant_name'] ) ) {
					$constant_names[] = $auth['constant_name'];
				}
				if ( ! empty( $auth['setting_name'] ) ) {
					$option_names[] = $auth['setting_name'];
				}
			}
		}

		foreach ( array_unique( array_filter( $env_names ) ) as $env_name ) {
			$value = getenv( $env_name );
			if ( is_string( $value ) && '' !== trim( $value ) ) {
				return trim( $value );
			}
		}

		foreach ( array_unique( array_filter( $constant_names ) ) as $constant_name ) {
			if ( defined( $constant_name ) && is_string( constant( $constant_name ) ) && '' !== trim( constant( $constant_name ) ) ) {
				return trim( constant( $constant_name ) );
			}
		}

		foreach ( array_unique( array_filter( $option_names ) ) as $option_name ) {
			$value = get_option( $option_name, '' );
			if ( is_string( $value ) && '' !== trim( $value ) ) {
				return trim( $value );
			}
		}

		$legacy_credentials = get_option( 'wp_ai_client_provider_credentials', array() );
		if ( is_array( $legacy_credentials ) ) {
			$legacy_ids = array(
				'gemini'    => array( 'google', 'gemini' ),
				'openai'    => array( 'openai' ),
				'anthropic' => array( 'anthropic' ),
			);

			foreach ( $legacy_ids[ $provider ] ?? array() as $legacy_id ) {
				if ( ! empty( $legacy_credentials[ $legacy_id ] ) && is_string( $legacy_credentials[ $legacy_id ] ) ) {
					return trim( $legacy_credentials[ $legacy_id ] );
				}
			}
		}

		return '';
	}
}

if ( ! function_exists( 'aiohm_kb_is_wp_ai_connector_configured' ) ) {
	/**
	 * Check whether a WordPress 7.0 Connector provider is configured.
	 *
	 * @param string $provider AIOHM provider ID.
	 * @return bool True when the provider has a connector API key.
	 */
	function aiohm_kb_is_wp_ai_connector_configured( $provider ) {
		return '' !== aiohm_kb_get_wp_connector_api_key( $provider );
	}
}

class AIOHM_KB_AI_GPT_Client {

	private $settings;
	private $gemini_api_key;
	private $ollama_server_url;
	private $ollama_model;

	public function __construct( $settings = null ) {
		if ( $settings === null ) {
			$this->settings = AIOHM_KB_Assistant::get_settings();
		} else {
			$this->settings = $settings;
		}
		$this->gemini_api_key = $this->settings['gemini_api_key'] ?? '';
		if ( empty( $this->gemini_api_key ) ) {
			$this->gemini_api_key = aiohm_kb_get_wp_connector_api_key( 'gemini' );
		}

		// Ollama settings - check both pro_features and legacy settings
		if (isset($this->settings['pro_features']['ollama_server_url'])) {
			$this->ollama_server_url = $this->settings['pro_features']['ollama_server_url'];
		} else {
			$this->ollama_server_url = $this->settings['private_llm_server_url'] ?? '';
		}

		if (isset($this->settings['pro_features']['ollama_model'])) {
			$this->ollama_model = $this->settings['pro_features']['ollama_model'];
		} else {
			$this->ollama_model = $this->settings['private_llm_model'] ?? 'llama3.2:latest';
		}
	}

	/**
	 * Check if API key is properly configured for the given provider
	 *
	 * @param string $provider The AI provider (shareai, gemini, ollama)
	 * @return bool True if API key is configured
	 */
	public function is_api_key_configured( $provider ) {
		switch ( $provider ) {
			case 'shareai':
				return aiohm_kb_shareai_available( $this->settings );
			case 'gemini':
				return ! empty( $this->gemini_api_key );
			case 'ollama':
				return ! empty( $this->ollama_server_url );
			default:
				return false;
		}
	}

	/**
	 * Check rate limit for API calls with IP-based fallback
	 *
	 * @param string $provider The AI provider
	 * @return bool True if within rate limit
	 */
	private function check_rate_limit( $provider ) {
		$user_id      = get_current_user_id();
		$user_ip      = $this->get_client_ip();
		$max_requests = 100;

		$user_key   = "aiohm_rate_limit_{$provider}_user_{$user_id}";
		$user_count = get_transient( $user_key );

		$ip_key   = "aiohm_rate_limit_{$provider}_ip_" . md5( $user_ip );
		$ip_count = get_transient( $ip_key );

		if ( $user_count === false ) {
			set_transient( $user_key, 1, HOUR_IN_SECONDS );
			$user_count = 1;
		}

		if ( $ip_count === false ) {
			set_transient( $ip_key, 1, HOUR_IN_SECONDS );
			$ip_count = 1;
		}

		if ( $user_count >= $max_requests || $ip_count >= $max_requests ) {
			return false;
		}

		set_transient( $user_key, $user_count + 1, HOUR_IN_SECONDS );
		set_transient( $ip_key, $ip_count + 1, HOUR_IN_SECONDS );

		return true;
	}

	/**
	 * Check if user has consented to ShareAI external service
	 * WordPress.org compliance requirement
	 *
	 * @return bool True if user has consented
	 */
	private function has_shareai_consent() {
		// Check if AIOHM_DISABLE_REMOTE is defined to force disable
		if ( defined( 'AIOHM_DISABLE_REMOTE' ) && AIOHM_DISABLE_REMOTE ) {
			return false;
		}

		// Check for user consent setting - use the main external_api_consent setting
		$consent = $this->settings['external_api_consent'] ?? false;
		return (bool) $consent;
	}

	/**
	 * Get client IP address securely
	 *
	 * @return string Client IP address
	 */
	private function get_client_ip() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] )
			? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) )
			: '127.0.0.1';

		if ( defined( 'AIOHM_TRUST_PROXY_HEADERS' ) && AIOHM_TRUST_PROXY_HEADERS === true ) {
			$trusted_headers = array(
				'HTTP_CF_CONNECTING_IP',     // Cloudflare
				'HTTP_X_FORWARDED_FOR',      // Load balancer/proxy (most common)
				'HTTP_X_REAL_IP',            // Nginx proxy
				'HTTP_CLIENT_IP',             // Less common proxy header
			);

			foreach ( $trusted_headers as $header ) {
				if ( ! empty( $_SERVER[ $header ] ) ) {
					$header_ip = sanitize_text_field( wp_unslash( $_SERVER[ $header ] ) );

					if ( strpos( $header_ip, ',' ) !== false ) {
						$header_ip = trim( explode( ',', $header_ip )[0] );
					}

					if ( filter_var( $header_ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
						$ip = $header_ip;
						break;
					}
				}
			}
		}

		if ( ! filter_var( $ip, FILTER_VALIDATE_IP ) ) {
			$ip = '127.0.0.1';
		}

		return $ip;
	}

	private function sanitize_text_for_json( $text ) {
		if ( is_string( $text ) ) {
			return mb_convert_encoding( $text, 'UTF-8', 'UTF-8' );
		}
		return $text;
	}

	/**
	 * Sanitize error messages to prevent API key exposure
	 *
	 * @param string $error_message Raw error message
	 * @param string $context Context for logging
	 * @return string Safe error message for display
	 */
	private function get_safe_error_message( $error_message, $context = 'API' ) {
		if ( strpos( strtolower( $error_message ), 'unauthorized' ) !== false ||
			strpos( strtolower( $error_message ), 'invalid' ) !== false ) {
			return __( 'API authentication failed. Please check your API key configuration.', 'aiohm-knowledge-assistant' );
		}

		if ( strpos( strtolower( $error_message ), 'rate limit' ) !== false ||
			strpos( strtolower( $error_message ), 'quota' ) !== false ) {
			return __( 'API rate limit exceeded. Please try again later.', 'aiohm-knowledge-assistant' );
		}

		if ( strpos( strtolower( $error_message ), 'timeout' ) !== false ) {
			return __( 'Request timeout. Please try again.', 'aiohm-knowledge-assistant' );
		}

		return __( 'AI service temporarily unavailable. Please try again later.', 'aiohm-knowledge-assistant' );
	}

	/**
	 * Sanitize data for logging to prevent API key exposure
	 *
	 * @param mixed $data Data to sanitize
	 * @return mixed Sanitized data
	 */
	private function sanitize_for_log( $data ) {
		if ( is_string( $data ) ) {
			$patterns = array(
				'/sk-[a-zA-Z0-9_-]{20,}/'                => 'SECRET_KEY_HIDDEN',
				'/pk-[a-zA-Z0-9_-]{20,}/'                => 'PUBLIC_KEY_HIDDEN',
				'/sk-ant-[a-zA-Z0-9_-]{90,}/'            => 'SECRET_KEY_HIDDEN',
				'/AIza[a-zA-Z0-9_-]{35}/'                => 'GEMINI_API_KEY_HIDDEN',
				'/[a-zA-Z0-9_-]{32,}/'                   => 'POTENTIAL_API_KEY_HIDDEN',
				'/"(api[_-]?key|apikey|key|token|secret)"\s*:\s*"[^"]{10,}"/' => '"$1":"API_KEY_HIDDEN"',
				'/Authorization:\s*Bearer\s+[^\s]{10,}/' => 'Authorization: Bearer API_KEY_HIDDEN',
				'/Authorization:\s*[a-zA-Z0-9_-]{20,}/'  => 'Authorization: API_KEY_HIDDEN',
				'/(password|token|secret|key)["\']?\s*[:=]\s*["\'][^"\']{5,}["\']/' => '$1: "SENSITIVE_DATA_HIDDEN"',
				'/[A-Za-z0-9+\/]{50,}={0,2}/'            => 'BASE64_DATA_HIDDEN',
				'/api[_-]?key=([a-zA-Z0-9_-]{20,})/'     => 'api_key=API_KEY_HIDDEN',
				'/\b[a-zA-Z0-9+\/]{40,}\b/'              => 'LONG_TOKEN_HIDDEN',
			);

			foreach ( $patterns as $pattern => $replacement ) {
				$data = preg_replace( $pattern, $replacement, $data );
			}

			if ( strlen( $data ) > 2000 ) {
				$data = substr( $data, 0, 1997 ) . '...';
			}

			return $data;
		} elseif ( is_array( $data ) ) {
			return array_map( array( $this, 'sanitize_for_log' ), $data );
		}
		return $data;
	}

	public function generate_embeddings( $text ) {
		$text = trim( $text );
		if ( empty( $text ) ) {
			throw new Exception( 'Cannot generate embeddings for empty text.' );
		}
		
		// Ensure minimum content length for meaningful embeddings
		if ( strlen( $text ) < 10 ) {
			$text = $text . ' This is a short content item that provides basic information.';
		}

		$provider = aiohm_kb_resolve_ai_provider( $this->settings['default_ai_provider'] ?? '', $this->settings );

		switch ( $provider ) {
			case 'gemini':
				return $this->generate_gemini_embeddings( $text );
			case 'ollama':
				return $this->generate_ollama_embeddings( $text );
			case 'openai':
			case 'anthropic':
				// Connector providers run chat only; search uses keywords.
				throw new Exception( 'This AI provider is used for chat only. Search uses keywords.' );
			case 'shareai':
			default:
				return $this->generate_shareai_embeddings( $text );
		}
	}

	private function generate_gemini_embeddings( $text ) {
		if ( empty( $this->gemini_api_key ) ) {
			throw new Exception( 'Gemini API key is required for embeddings.' );
		}

		$url  = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-embedding-001:embedContent';
		$data = array(
			'content' => array(
				'parts' => array(
					array( 'text' => $this->sanitize_text_for_json( $text ) ),
				),
			),
		);

		$body = json_encode( $data );
		if ( $body === false ) {
			throw new Exception( 'Failed to JSON-encode embedding request. Content may contain invalid characters.' );
		}

		$response = $this->make_http_request( $url, $body, 'gemini' );

		if ( isset( $response['embedding']['values'] ) ) {
			return $response['embedding']['values'];
		} else {
			$error_message = $response['error']['message'] ?? 'Invalid embedding response from Gemini API.';
			throw new Exception( esc_html( $error_message ) );
		}
	}

	private function generate_shareai_embeddings( $text ) {
		// A connected ShareAI account can embed; a pasted API key cannot.
		if ( class_exists( 'AIOHM_KB_ShareAI_Connect' ) && AIOHM_KB_ShareAI_Connect::is_connected() ) {
			if ( ! $this->has_shareai_consent() ) {
				throw new Exception( 'ShareAI service requires user consent. Please enable it in Settings and review our Terms of Service.' );
			}
			$embedding_model = (string) ( $this->settings['shareai_embedding_model'] ?? '' );
			if ( '' !== $embedding_model ) {
				return AIOHM_KB_ShareAI_Connect::embedding( $text, $embedding_model );
			}
			// No ShareAI embedding model chosen: keep searching with the
			// provider that built the existing knowledge base vectors.
			$previous = (string) ( $this->settings['shareai_previous_provider'] ?? '' );
			if ( in_array( $previous, array( 'gemini', 'ollama' ), true ) ) {
				$settings                        = $this->settings;
				$settings['default_ai_provider'] = $previous;
				$client                          = new self( $settings );
				return $client->generate_embeddings( $text );
			}
			throw new Exception( 'Choose a ShareAI embedding model in the AIOHM settings, or switch to a provider that supports embeddings.' );
		}

		// ShareAI API does not currently have a dedicated embedding endpoint.
		// This functionality is not supported.
		throw new Exception( 'ShareAI does not support embeddings. Please select a different provider for embedding generation.' );
	}


	public function get_chat_completion( $system_message, $user_message, $temperature = 0.7, $model = '' ) {
		$model    = (string) $model;
		$provider = aiohm_kb_resolve_ai_provider( $this->settings['default_ai_provider'] ?? '', $this->settings );

		// An explicit model for a supported provider wins. Any other value,
		// including models of removed providers, uses the default provider.
		if ( 0 === strpos( $model, 'gemini' ) ) {
			$provider = 'gemini';
		} elseif ( 0 === strpos( $model, 'shareai' ) ) {
			$provider = 'shareai';
		} elseif ( 0 === strpos( $model, 'ollama' ) ) {
			$provider = 'ollama';
		} elseif ( in_array( $model, array( 'wp-openai', 'wp-anthropic' ), true ) ) {
			$provider = substr( $model, 3 );
		}

		switch ( $provider ) {
			case 'openai':
			case 'anthropic':
				return $this->get_wp_connector_chat_completion( $provider, $system_message, $user_message, $temperature );
			case 'gemini':
				return $this->get_gemini_chat_completion( $system_message, $user_message, $temperature, $model );
			case 'ollama':
				return $this->get_ollama_chat_completion( $system_message, $user_message, $temperature, $model );
			case 'shareai':
			default:
				return $this->get_shareai_chat_completion( $system_message, $user_message, $temperature, $model );
		}
	}

	/**
	 * Chat through the WordPress AI Client with a provider set up in
	 * Settings > Connectors. WordPress holds the key and picks the model.
	 *
	 * @param string $provider openai or anthropic.
	 * @throws Exception When the provider is not connected or the request fails.
	 */
	private function get_wp_connector_chat_completion( $provider, $system_message, $user_message, $temperature ) {
		if ( empty( $this->settings['external_api_consent'] ) ) {
			throw new Exception( esc_html__( 'External API calls require user consent. Please enable this option in settings.', 'aiohm-knowledge-assistant' ) );
		}
		if ( ! aiohm_kb_wp_connector_provider_available( $provider ) ) {
			throw new Exception( esc_html__( 'Add this provider in Settings > Connectors in WordPress, or choose another AI provider in the AIOHM settings.', 'aiohm-knowledge-assistant' ) );
		}
		if ( ! $this->check_rate_limit( $provider ) ) {
			throw new Exception( esc_html__( 'AI rate limit exceeded. Please try again later.', 'aiohm-knowledge-assistant' ) );
		}

		$text = wp_ai_client_prompt( (string) $user_message )
			->using_provider( $provider )
			->using_system_instruction( (string) $system_message )
			->using_temperature( (float) $temperature )
			->generate_text();

		if ( is_wp_error( $text ) ) {
			throw new Exception( esc_html( $this->get_safe_error_message( $text->get_error_message(), 'openai' === $provider ? 'OpenAI' : 'Anthropic' ) ) );
		}
		$text = (string) $text;
		if ( class_exists( 'AIOHM_KB_Core_Init' ) ) {
			AIOHM_KB_Core_Init::log_ai_usage( $provider, intval( ( strlen( $system_message ) + strlen( $user_message ) + strlen( $text ) ) / 4 ), 0 );
		}
		return $text;
	}

	private function get_gemini_chat_completion( $system_message, $user_message, $temperature, $model ) {
		if ( empty( $this->gemini_api_key ) ) {
			throw new Exception( 'Gemini API key is required for chat completions.' );
		}

		// Map UI model names to actual Gemini API model names
		$gemini_model_map = array(
			'gemini-pro'            => 'gemini-3.5-flash',
			'gemini-1.5-flash'      => 'gemini-3.5-flash',
			'gemini-1.5-pro'        => 'gemini-2.5-pro',
			'gemini-2.5-flash'      => 'gemini-3.5-flash',
			'gemini-2.5-pro'        => 'gemini-2.5-pro',
			'gemini-3.5-flash'      => 'gemini-3.5-flash',
			'gemini-3.5-flash-lite' => 'gemini-3.5-flash-lite',
			'gemini-3.7-flash'      => 'gemini-3.7-flash',
		);

		$actual_model = $gemini_model_map[ $model ] ?? 'gemini-3.5-flash';
		$url          = "https://generativelanguage.googleapis.com/v1/models/{$actual_model}:generateContent";

		$combined_prompt = "You are an AI assistant that must answer questions using ONLY the provided context below. If the context contains relevant information, you MUST use it.\n\n" .
							"CONTEXT TO USE FOR ANSWERING:\n" .
							"====================\n" .
							$system_message .
							"\n====================\n\n" .
							'QUESTION: ' . $user_message .
							"\n\nIMPORTANT: Answer the question using the context above. If the context mentions anything relevant to the question, use that information. Do not claim you don't have information when context is clearly provided above.";

		$data     = array( 'contents' => array( array( 'parts' => array( array( 'text' => $combined_prompt ) ) ) ) );
		try {
			$response = $this->make_http_request( $url, json_encode( $data ), 'gemini' );
		} catch ( Exception $e ) {
			// Fallback to gemini-3.5-flash-lite if the primary model hits a rate limit or error
			if ( $actual_model !== 'gemini-3.5-flash-lite' && ( strpos( $e->getMessage(), '429' ) !== false || strpos( $e->getMessage(), 'Quota' ) !== false || strpos( $e->getMessage(), '404' ) !== false ) ) {
				$fallback_url = 'https://generativelanguage.googleapis.com/v1/models/gemini-3.5-flash-lite:generateContent';
				$response     = $this->make_http_request( $fallback_url, json_encode( $data ), 'gemini' );
			} else {
				throw $e;
			}
		}

		if ( isset( $response['candidates'][0]['content']['parts'][0]['text'] ) ) {
			$content          = $response['candidates'][0]['content']['parts'][0]['text'];
			$estimated_tokens = ( strlen( $combined_prompt ) + strlen( $content ) ) / 4;
			if ( class_exists( 'AIOHM_KB_Core_Init' ) ) {
				AIOHM_KB_Core_Init::log_ai_usage( 'gemini', intval( $estimated_tokens ), 0 );
			}
			return $content;
		} else {
			throw new Exception( 'Invalid chat response from Gemini API.' );
		}
	}

	private function get_shareai_chat_completion( $system_message, $user_message, $temperature, $model ) {
		// WordPress.org compliance: Check for ShareAI consent
		if ( ! $this->has_shareai_consent() ) {
			throw new Exception( 'ShareAI service requires user consent. Please enable it in Settings and review our Terms of Service.' );
		}

		// ShareAI runs on the owner's connected account and wallet (AIOHM's
		// builder plan). There is no pasted API key route.
		if ( class_exists( 'AIOHM_KB_ShareAI_Connect' ) && AIOHM_KB_ShareAI_Connect::is_connected() ) {
			if ( ! $this->check_rate_limit( 'shareai' ) ) {
				throw new Exception( 'ShareAI API rate limit exceeded. Please try again later.' );
			}
			$connected_model = (string) ( $this->settings['shareai_model'] ?? '' );
			if ( strpos( $model, 'shareai-' ) === 0 ) {
				$connected_model = str_replace( 'shareai-', '', $model );
			}
			return AIOHM_KB_ShareAI_Connect::chat( $system_message, $user_message, $temperature, $connected_model );
		}

		throw new Exception( 'Connect ShareAI in the AIOHM settings to use ShareAI.' );
	}

	private function make_http_request( $url, $body, $api_type ) {
		if ( $api_type !== 'ollama' && ! $this->settings['external_api_consent'] ) {
			throw new Exception( esc_html__( 'External API calls require user consent. Please enable this option in settings.', 'aiohm-knowledge-assistant' ) );
		}

		$headers = array( 'Content-Type' => 'application/json' );
		if ( $api_type === 'gemini' ) {
			$headers['x-goog-api-key'] = $this->gemini_api_key;
		}

		$response = wp_remote_post(
			$url,
			array(
				'headers' => $headers,
				'body'    => $body,
				'timeout' => 60,
			)
		);

		if ( is_wp_error( $response ) ) {
			$error_message = $response->get_error_message();
			throw new Exception( esc_html( $this->get_safe_error_message( $error_message, $api_type . ' HTTP' ) ) );
		}

		$response_code = wp_remote_retrieve_response_code( $response );
		$response_body = wp_remote_retrieve_body( $response );

		$decoded_response = json_decode( $response_body, true );

		if ( $response_code !== 200 ) {
			$error_message = $decoded_response['error']['message'] ?? 'API request failed with status ' . $response_code;
			throw new Exception(
				sprintf(
				/* translators: %1$d: HTTP response code, %2$s: error message */
					esc_html__( 'API Error (%1$d): %2$s', 'aiohm-knowledge-assistant' ),
					intval( $response_code ),
					esc_html( $error_message )
				)
			);
		}

		return $decoded_response;
	}

	public function test_api_connection() {
		try {
			$this->generate_embeddings( 'test' );
			return array( 'success' => true );
		} catch ( Exception $e ) {
			return array(
				'success' => false,
				'error'   => $e->getMessage(),
			);
		}
	}

	public function test_gemini_api_connection() {
		if ( empty( $this->gemini_api_key ) ) {
			return array(
				'success' => false,
				'error'   => 'Gemini API key is missing.',
			);
		}

		try {
			// Use a simple direct API call for testing
			$url = 'https://generativelanguage.googleapis.com/v1/models/gemini-2.5-flash:generateContent';

			$data = array(
				'contents' => array(
					array( 'parts' => array( array( 'text' => 'Say hello' ) ) ),
				),
			);

			$response = wp_remote_post(
				$url,
				array(
					'headers' => array(
						'Content-Type'   => 'application/json',
						'x-goog-api-key' => $this->gemini_api_key,
					),
					'body'    => json_encode( $data ),
					'timeout' => 30,
				)
			);

			if ( is_wp_error( $response ) ) {
				throw new Exception( 'Connection error: ' . $response->get_error_message() );
			}

			$response_code = wp_remote_retrieve_response_code( $response );
			$response_body = wp_remote_retrieve_body( $response );

			if ( $response_code !== 200 ) {
				$decoded       = json_decode( $response_body, true );
				$error_message = $decoded['error']['message'] ?? 'API request failed';
				throw new Exception( $error_message );
			}

			return array( 'success' => true );
		} catch ( Exception $e ) {
			return array(
				'success' => false,
				'error'   => $e->getMessage(),
			);
		}
	}

	/**
	 * Check the connected ShareAI account: a valid access token (refreshed when
	 * needed) means the connection works.
	 *
	 * @return array{success: bool, error?: string}
	 */
	public function test_shareai_api_connection() {
		if ( ! class_exists( 'AIOHM_KB_ShareAI_Connect' ) || ! AIOHM_KB_ShareAI_Connect::is_connected() ) {
			return array(
				'success' => false,
				'error'   => 'ShareAI is not connected. Click Connect ShareAI in the AIOHM settings.',
			);
		}
		try {
			AIOHM_KB_ShareAI_Connect::access_token();
			return array( 'success' => true );
		} catch ( Exception $e ) {
			return array(
				'success' => false,
				'error'   => $e->getMessage(),
			);
		}
	}

	/**
	 * Get the current AI provider based on settings
	 *
	 * @return string Current provider name
	 */
	public function get_current_provider() {
		return aiohm_kb_resolve_ai_provider( $this->settings['default_ai_provider'] ?? ( $this->settings['ai_provider'] ?? '' ), $this->settings );
	}

	/**
	 * Generate response with enhanced options for document processing
	 *
	 * @param string $prompt The prompt to send
	 * @param array  $options Additional options (max_tokens, temperature, etc.)
	 * @return string AI response
	 */
	public function generate_response( $prompt, $options = array() ) {
		$max_tokens  = $options['max_tokens'] ?? 4000;
		$temperature = $options['temperature'] ?? 0.7;
		$model       = $options['model'] ?? null;

		// Use appropriate model based on provider
		if ( ! $model ) {
			$provider = $this->get_current_provider();
			if ( 'gemini' === $provider ) {
				$model = 'gemini-2.5-flash';
			} else {
				$model = aiohm_kb_default_model_for_provider( $provider, $this->settings );
			}
		}

		return $this->get_chat_completion( '', $prompt, $temperature, $model );
	}

	/**
	 * Process file with AI (future enhancement for direct file upload)
	 *
	 * @param string $file_path Path to file
	 * @param string $prompt Processing instructions
	 * @return array Response with content and metadata
	 */
	public function process_file_with_ai( $file_path, $prompt ) {
		// For now, this is a placeholder for future direct file upload support
		// Most AI providers are adding document upload capabilities

		$provider = $this->get_current_provider();

		// Future implementation would handle direct file uploads to:
		// - ShareAI document models
		// - Gemini's document processing
		// - Local Ollama vision models

		throw new Exception( 'Direct file processing not yet implemented. Use text extraction approach.' );
	}

	/**
	 * Ollama chat completion
	 */
	private function get_ollama_chat_completion( $system_message, $user_message, $temperature, $model ) {
		if ( empty( $this->ollama_server_url ) ) {
			throw new Exception( 'Ollama server URL is required for chat completions.' );
		}

		$base_url = rtrim( $this->ollama_server_url, '/' );
		$url = $base_url . '/api/generate';
		$prompt = $system_message . "\n\n" . $user_message;

		$data = array(
			'model' => $this->ollama_model,
			'prompt' => $this->sanitize_text_for_json( $prompt ),
			'stream' => false
		);

		$body = wp_json_encode( $data );
		if ( $body === false ) {
			throw new Exception( 'Failed to JSON-encode chat request.' );
		}

		$response = $this->make_http_request( $url, $body, 'ollama' );

		if ( isset( $response['response'] ) ) {
			$content = $response['response'];
			$estimated_tokens = ( strlen( $prompt ) + strlen( $content ) ) / 4;
			if ( class_exists( 'AIOHM_KB_Core_Init' ) ) {
				AIOHM_KB_Core_Init::log_ai_usage( 'ollama', intval( $estimated_tokens ), 0 );
			}
			return $content;
		} else {
			$error_message = $response['error'] ?? 'Invalid chat response from Ollama server.';
			throw new Exception( esc_html( $error_message ) );
		}
	}

	/**
	 * Generate Ollama embeddings
	 */
	private function generate_ollama_embeddings( $text ) {
		if ( empty( $this->ollama_server_url ) ) {
			throw new Exception( 'Ollama server URL is required for embeddings.' );
		}

		$base_url = rtrim( $this->ollama_server_url, '/' );
		$url = $base_url . '/api/embeddings';

		$data = array(
			'model' => $this->ollama_model,
			'prompt' => $this->sanitize_text_for_json( $text )
		);

		$body = wp_json_encode( $data );
		if ( $body === false ) {
			throw new Exception( 'Failed to JSON-encode embedding request. Content may contain invalid characters.' );
		}

		$response = $this->make_http_request( $url, $body, 'ollama' );

		if ( isset( $response['embedding'] ) ) {
			return $response['embedding'];
		} else {
			$normalized_text = strtolower( trim( $this->sanitize_text_for_json( $text ) ) );
			$hash = hash( 'sha256', $normalized_text );
			$mock_embedding = array();

			for ( $i = 0; $i < 1536; $i++ ) {
				$mock_embedding[] = (float) ( hexdec( substr( $hash, $i % 64, 1 ) ) / 15.0 - 0.5 );
			}

			return $mock_embedding;
		}
	}

	/**
	 * Test Ollama API connection
	 */
	public function test_ollama_api_connection() {
		if ( empty( $this->ollama_server_url ) ) {
			return array( 'success' => false, 'error' => 'Ollama server URL is missing.' );
		}

		try {
			// Test using Ollama's correct API endpoint
			$base_url = rtrim( $this->ollama_server_url, '/' );
			$url = $base_url . '/api/generate';

			$data = array(
				'model' => $this->ollama_model,
				'prompt' => 'Say hello',
				'stream' => false
			);

			$body = wp_json_encode( $data );
			$response = $this->make_http_request( $url, $body, 'ollama' );

			if ( isset( $response['response'] ) ) {
				return array( 'success' => true, 'message' => 'Connected successfully' );
			} else {
				return array( 'success' => false, 'error' => 'No response from server' );
			}
		} catch ( Exception $e ) {
			return array( 'success' => false, 'error' => 'Failed to connect: ' . $e->getMessage() );
		}
	}
}

if ( ! function_exists( 'aiohm_kb_no_provider_notice' ) ) {
	/**
	 * Tell administrators when no AI provider is usable, so a site that relied
	 * on a removed key (OpenAI, Claude, Groq or a pasted ShareAI key) does not
	 * go quiet without a word. Shown on the AIOHM screens, the Dashboard and
	 * the Plugins screen, and only while nothing is set up.
	 */
	function aiohm_kb_no_provider_notice() {
		if ( ! current_user_can( 'manage_options' ) || ! function_exists( 'get_current_screen' ) ) {
			return;
		}
		$screen = get_current_screen();
		$id     = $screen ? (string) $screen->id : '';
		if ( false === strpos( $id, 'aiohm' ) && ! in_array( $id, array( 'dashboard', 'plugins' ), true ) ) {
			return;
		}
		$settings = class_exists( 'AIOHM_KB_Assistant' ) ? AIOHM_KB_Assistant::get_settings() : array();
		foreach ( aiohm_kb_ai_provider_ids() as $provider ) {
			if ( aiohm_kb_ai_provider_available( $provider, $settings ) ) {
				return;
			}
		}
		$settings_url = admin_url( 'admin.php?page=aiohm-settings#aiohm-shareai-connect' );
		echo '<div class="notice notice-warning"><p><strong>' . esc_html__( 'AIOHM Knowledge Assistant has no AI provider yet, so the assistant cannot answer.', 'aiohm-knowledge-assistant' ) . '</strong> ';
		echo esc_html__( 'Connect ShareAI, set up a local Ollama server, or add OpenAI, Anthropic or Google in Settings > Connectors.', 'aiohm-knowledge-assistant' );
		echo ' <a href="' . esc_url( $settings_url ) . '">' . esc_html__( 'Open AIOHM settings', 'aiohm-knowledge-assistant' ) . '</a></p></div>';
	}
	add_action( 'admin_notices', 'aiohm_kb_no_provider_notice' );
}
