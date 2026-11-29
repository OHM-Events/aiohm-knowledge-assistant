<?php
/**
 * Admin settings template
 * Configuration interface for AI providers, plugin options, and access controls
 */
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

$aiohm_settings            = class_exists( 'AIOHM_KB_Assistant' ) ? wp_parse_args( AIOHM_KB_Assistant::get_settings(), array() ) : array();
$aiohm_can_access_settings = true; // All users can access settings in free version
$aiohm_has_private_access  = false; // Private features removed for WordPress.org compliance
$aiohm_default_ai_provider = $aiohm_settings['default_ai_provider'] ?? '';
if ( function_exists( 'aiohm_kb_normalize_wp_ai_provider_id' ) ) {
	$aiohm_default_ai_provider = aiohm_kb_normalize_wp_ai_provider_id( $aiohm_default_ai_provider );
}
?>

<div class="wrap aiohm-settings-page">
	<h1 class="aiohm-settings-title"><?php esc_html_e( 'AIOHM Settings - Scan & Manage', 'aiohm-knowledge-assistant' ); ?></h1>
	
	<div id="aiohm-admin-notice" class="notice is-dismissible aiohm-hidden" tabindex="-1" role="alert" aria-live="polite">
		<p></p>
	</div>

	<?php include AIOHM_KB_PLUGIN_DIR . 'templates/admin-shareai-connect.php'; ?>

	<form id="aiohm-settings-form" method="post" action="options.php">
		<?php settings_fields( 'aiohm_kb_settings' ); ?>

		<div class="aiohm-card">
			<h2><?php esc_html_e( 'Configuration & Privacy Settings', 'aiohm-knowledge-assistant' ); ?></h2>
			<p class="aiohm-section-description"><?php esc_html_e( 'Configure your primary AI provider and privacy consent preferences.', 'aiohm-knowledge-assistant' ); ?></p>
			
			<div class="aiohm-shareai-two-column-layout">
				<div class="aiohm-shareai-settings-column">
					<div class="aiohm-shareai-settings-box">
						<?php
						$aiohm_has_shareai   = aiohm_kb_shareai_available( $aiohm_settings );
						$aiohm_has_gemini    = aiohm_kb_gemini_available( $aiohm_settings );
						$aiohm_has_openai    = aiohm_kb_wp_connector_provider_available( 'openai' );
						$aiohm_has_anthropic = aiohm_kb_wp_connector_provider_available( 'anthropic' );

						// Check for Ollama
						$aiohm_pro_features = $aiohm_settings['pro_features'] ?? array();
						$aiohm_has_ollama   = ! empty( $aiohm_pro_features['ollama_enabled'] );

						// ShareAI and Ollama are always offered. Other providers appear
						// only once the site connects them (WordPress Connectors or a key).
						$aiohm_has_any_api = true;
						$aiohm_enabled_provider_values = array();
						foreach (
							array(
								'shareai' => $aiohm_has_shareai,
								'gemini'  => $aiohm_has_gemini,
								'ollama'  => $aiohm_has_ollama,
								'openai'    => $aiohm_has_openai,
								'anthropic' => $aiohm_has_anthropic,
							) as $aiohm_provider_value => $aiohm_provider_enabled
						) {
							if ( $aiohm_provider_enabled ) {
								$aiohm_enabled_provider_values[] = $aiohm_provider_value;
							}
						}
						if ( ! in_array( $aiohm_default_ai_provider, $aiohm_enabled_provider_values, true ) ) {
							$aiohm_default_ai_provider = '';
						}
						?>
						
						<?php if ( $aiohm_has_any_api ) : ?>
						<h3 class="aiohm-service-title">
							<?php esc_html_e( 'Default AI Provider', 'aiohm-knowledge-assistant' ); ?>
						</h3>
						
						<p class="aiohm-settings-field-description"><?php esc_html_e( 'Choose your preferred AI provider for processing requests.', 'aiohm-knowledge-assistant' ); ?></p>
						
						<button type="button" class="button button-primary aiohm-save-default-provider aiohm-hidden aiohm-save-btn-spacing"><?php esc_html_e( 'Save Selection', 'aiohm-knowledge-assistant' ); ?></button>
						
						<div class="shareai-setting-row">
							
							<!-- All AI Providers (3-column grid) -->
							<div class="aiohm-provider-selection aiohm-provider-grid">
								<label class="aiohm-provider-option <?php echo ! $aiohm_has_shareai ? 'disabled' : ''; ?>" data-provider="shareai">
									<input type="radio" name="aiohm_kb_settings[default_ai_provider]" value="shareai" <?php checked( $aiohm_default_ai_provider, 'shareai' ); ?> <?php echo ! $aiohm_has_shareai ? 'disabled' : ''; ?>>
									<div class="aiohm-provider-icon">
										<img src="<?php echo esc_url( AIOHM_KB_PLUGIN_URL . 'assets/images/shareai-icon-64.png' ); ?>" alt="ShareAI">
									</div>
									<div class="aiohm-provider-info">
										<div class="aiohm-provider-name">ShareAI</div>
										<div class="aiohm-provider-description"><?php echo $aiohm_has_shareai ? esc_html__( 'Affordable AI', 'aiohm-knowledge-assistant' ) : esc_html__( 'Connect ShareAI above', 'aiohm-knowledge-assistant' ); ?></div>
									</div>
									<?php if ( ! $aiohm_has_shareai ) : ?>
									<div class="aiohm-provider-overlay">🔒</div>
									<?php endif; ?>
								</label>
								
								<label class="aiohm-provider-option <?php echo ! $aiohm_has_ollama ? 'disabled' : ''; ?>" data-provider="ollama">
									<input type="radio" name="aiohm_kb_settings[default_ai_provider]" value="ollama" <?php checked( $aiohm_default_ai_provider, 'ollama' ); ?> <?php echo ! $aiohm_has_ollama ? 'disabled' : ''; ?>>
									<div class="aiohm-provider-icon">
										<img src="<?php echo esc_url( AIOHM_KB_PLUGIN_URL . 'assets/images/ollama-icon.png' ); ?>" alt="Ollama">
									</div>
									<div class="aiohm-provider-info">
										<div class="aiohm-provider-name">Ollama</div>
										<div class="aiohm-provider-description"><?php echo $aiohm_has_ollama ? esc_html__( 'Local AI', 'aiohm-knowledge-assistant' ) : esc_html__( 'Set up in Advanced', 'aiohm-knowledge-assistant' ); ?></div>
									</div>
									<?php if ( ! $aiohm_has_ollama ) : ?>
									<div class="aiohm-provider-overlay">🔒</div>
									<?php endif; ?>
								</label>

								<?php if ( $aiohm_has_gemini ) : ?>
								<label class="aiohm-provider-option" data-provider="google">
									<input type="radio" name="aiohm_kb_settings[default_ai_provider]" value="gemini" <?php checked( $aiohm_default_ai_provider, 'gemini' ); ?>>
									<div class="aiohm-provider-icon">
										<img src="<?php echo esc_url( AIOHM_KB_PLUGIN_URL . 'assets/images/gemini-icon.svg' ); ?>" alt="Google Gemini">
									</div>
									<div class="aiohm-provider-info">
										<div class="aiohm-provider-name">Gemini</div>
										<div class="aiohm-provider-description"><?php esc_html_e( 'Google AI', 'aiohm-knowledge-assistant' ); ?></div>
									</div>
								</label>
								<?php endif; ?>

								<?php if ( $aiohm_has_openai ) : ?>
								<label class="aiohm-provider-option" data-provider="openai">
									<input type="radio" name="aiohm_kb_settings[default_ai_provider]" value="openai" <?php checked( $aiohm_default_ai_provider, 'openai' ); ?>>
									<div class="aiohm-provider-icon">
										<img src="<?php echo esc_url( AIOHM_KB_PLUGIN_URL . 'assets/images/openai-icon.svg' ); ?>" alt="OpenAI">
									</div>
									<div class="aiohm-provider-info">
										<div class="aiohm-provider-name">OpenAI</div>
										<div class="aiohm-provider-description"><?php esc_html_e( 'WordPress Connectors', 'aiohm-knowledge-assistant' ); ?></div>
									</div>
								</label>
								<?php endif; ?>

								<?php if ( $aiohm_has_anthropic ) : ?>
								<label class="aiohm-provider-option" data-provider="anthropic">
									<input type="radio" name="aiohm_kb_settings[default_ai_provider]" value="anthropic" <?php checked( $aiohm_default_ai_provider, 'anthropic' ); ?>>
									<div class="aiohm-provider-icon">
										<img src="<?php echo esc_url( AIOHM_KB_PLUGIN_URL . 'assets/images/claude-icon.svg' ); ?>" alt="Anthropic Claude">
									</div>
									<div class="aiohm-provider-info">
										<div class="aiohm-provider-name">Claude</div>
										<div class="aiohm-provider-description"><?php esc_html_e( 'WordPress Connectors', 'aiohm-knowledge-assistant' ); ?></div>
									</div>
								</label>
								<?php endif; ?>

							</div>
						</div>
						<?php else : ?>
						<div class="aiohm-notice-box">
							<h3><?php esc_html_e( 'No AI Providers Configured', 'aiohm-knowledge-assistant' ); ?></h3>
							<p><?php esc_html_e( 'Please configure at least one AI provider below to select a default service.', 'aiohm-knowledge-assistant' ); ?></p>
						</div>
						<?php endif; ?>
					</div>
				</div>
				
				<!-- Right Column: Privacy & Consent -->
				<div class="aiohm-shareai-info-column">
					<div class="aiohm-model-info-box aiohm-wp-connectors-quick-card">
						<h3 class="aiohm-service-title">
							<span class="dashicons dashicons-admin-links"></span>
							<?php esc_html_e( 'WordPress 7.0 Connectors', 'aiohm-knowledge-assistant' ); ?>
						</h3>
						<a href="<?php echo esc_url( admin_url( 'options-connectors.php' ) ); ?>" class="button button-secondary aiohm-wp-connectors-button">
							<?php esc_html_e( 'Open Connectors', 'aiohm-knowledge-assistant' ); ?>
						</a>
					</div>

					<div class="aiohm-model-info-box">
						<h3 class="aiohm-service-title">
							🔒 <?php esc_html_e( 'Privacy & Consent', 'aiohm-knowledge-assistant' ); ?>
						</h3>
						
						<div class="shareai-setting-row">
							<label for="external_api_consent">
								<input type="checkbox" id="external_api_consent" name="aiohm_kb_settings[external_api_consent]" value="1" <?php checked( $aiohm_settings['external_api_consent'] ?? false ); ?> />
								<span>
									<strong><?php esc_html_e( 'I consent to making external API calls to AI providers', 'aiohm-knowledge-assistant' ); ?></strong>
								</span>
							</label>
						</div>
						
						<div class="shareai-setting-row">
							<button type="button" class="button aiohm-shareai-btn aiohm-save-privacy-consent"><?php esc_html_e( 'Save Settings', 'aiohm-knowledge-assistant' ); ?></button>
						</div>
						
						<div class="aiohm-privacy-notice">
							<p><strong><?php esc_html_e( 'Data Processing Notice:', 'aiohm-knowledge-assistant' ); ?></strong></p>
							<p><?php esc_html_e( 'This plugin sends requests to the AI service you choose (ShareAI, or Google Gemini, OpenAI or Anthropic when your site connects them) to process your content and write AI responses. A local Ollama server keeps requests on your own server.', 'aiohm-knowledge-assistant' ); ?></p>
						</div>
					</div>
				</div>
			</div>
		</div>

		<?php $aiohm_uses_wp_connectors = function_exists( 'wp_get_connectors' ); ?>

		<?php if ( ! $aiohm_uses_wp_connectors ) : ?>
		<div class="aiohm-premium-services-columns aiohm-single-premium-column">
			<div class="aiohm-premium-column">
				<!-- Gemini -->
				<h3 class="aiohm-service-title"><?php esc_html_e( 'Gemini API Key', 'aiohm-knowledge-assistant' ); ?></h3>
				<div class="aiohm-service-content">
					<div class="aiohm-api-key-wrapper">
						<div class="aiohm-key-input-group">
							<input type="password" id="gemini_api_key" name="aiohm_kb_settings[gemini_api_key]" value="<?php echo esc_attr( $aiohm_settings['gemini_api_key'] ?? '' ); ?>" class="regular-text">
							<button type="button" class="aiohm-show-hide-key" data-target="gemini_api_key"><span class="dashicons dashicons-visibility"></span></button>
						</div>
						<div class="aiohm-api-key-actions">
							<button type="button" class="button button-secondary aiohm-test-api-key" data-target="gemini_api_key" data-type="gemini"><?php esc_html_e( 'Test API', 'aiohm-knowledge-assistant' ); ?></button>
							<button type="button" class="button button-secondary aiohm-save-api-key" data-target="gemini_api_key" data-type="gemini"><?php esc_html_e( 'Save', 'aiohm-knowledge-assistant' ); ?></button>
						</div>
					</div>
					<p class="description">
					<?php
						printf(
							wp_kses(
								/* translators: %s: Google AI Studio URL */
								__( 'You can get your Gemini API key from the <a href="%s" target="_blank">Google AI Studio</a>.', 'aiohm-knowledge-assistant' ),
								array(
									'a' => array(
										'href' => array(),
										'target' => array(),
									),
								)
							),
							esc_url( 'https://aistudio.google.com/app/apikey' )
						);
					?>
					</p>
				</div>
			</div>
		</div>
		<?php endif; ?>

        <div class="aiohm-card">
            <h3 class="aiohm-service-title">
                <img src="<?php echo esc_url( AIOHM_KB_PLUGIN_URL . 'assets/images/ollama-icon.png' ); ?>" alt="Ollama" class="aiohm-service-icon" />
                <?php esc_html_e( 'Ollama', 'aiohm-knowledge-assistant' ); ?>
            </h3>
            <div class="aiohm-shareai-two-column-layout">
                <div class="aiohm-shareai-settings-column">
                    <div class="aiohm-shareai-settings-box">
                        <div class="shareai-setting-row">
                            <label for="private_llm_server_url" class="shareai-inline-label"><?php esc_html_e( 'Ollama Server URL:', 'aiohm-knowledge-assistant' ); ?></label>
                            <div class="aiohm-api-key-wrapper">
                                <input type="text" id="private_llm_server_url" name="aiohm_kb_settings[pro_features][ollama_server_url]" value="<?php echo esc_attr( $aiohm_settings['pro_features']['ollama_server_url'] ?? 'http://localhost:11434' ); ?>" placeholder="http://localhost:11434" class="regular-text">
                                <div class="aiohm-api-key-actions">
                                    <button type="button" class="button aiohm-shareai-btn aiohm-detect-ollama"><?php esc_html_e( 'Detect Local', 'aiohm-knowledge-assistant' ); ?></button>
                                    <button type="button" class="button aiohm-shareai-btn aiohm-test-api-key" data-type="ollama"><?php esc_html_e( 'Test Connection', 'aiohm-knowledge-assistant' ); ?></button>
                                    <button type="button" class="button aiohm-shareai-btn aiohm-save-api-key" data-target="private_llm_server_url" data-type="ollama"><?php esc_html_e( 'Save', 'aiohm-knowledge-assistant' ); ?></button>
                                </div>
                            </div>
                        </div>

                        <div class="shareai-setting-row">
                            <label for="private_llm_model" class="shareai-inline-label"><?php esc_html_e( 'Model:', 'aiohm-knowledge-assistant' ); ?></label>
                            <select id="private_llm_model" name="aiohm_kb_settings[pro_features][ollama_model]" class="regular-text">
                                <option value="llama3.2:latest" <?php selected( $aiohm_settings['pro_features']['ollama_model'] ?? '', 'llama3.2:latest' ); ?>>Llama 3.2 (Latest)</option>
                                <option value="llama3.2:3b" <?php selected( $aiohm_settings['pro_features']['ollama_model'] ?? '', 'llama3.2:3b' ); ?>>Llama 3.2 3B</option>
                                <option value="llama3.2:1b" <?php selected( $aiohm_settings['pro_features']['ollama_model'] ?? '', 'llama3.2:1b' ); ?>>Llama 3.2 1B</option>
                                <option value="mistral:latest" <?php selected( $aiohm_settings['pro_features']['ollama_model'] ?? '', 'mistral:latest' ); ?>>Mistral (Latest)</option>
                                <option value="codellama:latest" <?php selected( $aiohm_settings['pro_features']['ollama_model'] ?? '', 'codellama:latest' ); ?>>Code Llama</option>
                            </select>
                        </div>
                        <div id="ollama-model-notice" class="aiohm-model-notice"></div>

                        <div class="shareai-usage-notice">
                            <p><strong><?php esc_html_e( 'Ollama Local Access', 'aiohm-knowledge-assistant' ); ?></strong><br>
                            <?php esc_html_e( 'No cloud API key is required for Ollama. AIOHM can connect directly to a local Ollama server when it is installed and running.', 'aiohm-knowledge-assistant' ); ?></p>
                            <p><strong><?php esc_html_e( 'To get started:', 'aiohm-knowledge-assistant' ); ?></strong><br>
                            <?php
                                printf(
                                    wp_kses(
                                        /* translators: %s is the URL to the Ollama website */
                                        __( 'If Ollama is installed locally, run it and use the URL <code>http://localhost:11434</code>, then click <strong>Detect Local</strong> or test the connection. Learn more at <a href="%s" target="_blank">Ollama</a>.', 'aiohm-knowledge-assistant' ),
                                        array(
                                            'code' => array(),
                                            'strong' => array(),
                                            'a' => array(
                                                'href' => array(),
                                                'target' => array(),
                                            ),
                                        )
                                    ),
                                    esc_url( 'https://ollama.ai/' )
                                );
                            ?></p>
                        </div>
                    </div>
                </div>

                <div class="aiohm-shareai-info-column">
                    <div class="aiohm-model-info-box">
                        <h4 class="aiohm-model-info-title"><?php esc_html_e( 'Ollama Model Information', 'aiohm-knowledge-assistant' ); ?></h4>
                        <div class="aiohm-model-info-content">
                            <div class="aiohm-model-placeholder">
                                <div class="aiohm-placeholder-icon">🐙</div>
                                <h5><?php esc_html_e( 'Save your Ollama API key first', 'aiohm-knowledge-assistant' ); ?></h5>
                                <p><?php esc_html_e( 'Enter and save your Ollama key to access model details and environment recommendations.', 'aiohm-knowledge-assistant' ); ?></p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
<!-- Plugin Features Section -->
		<div class="aiohm-card">
			<h2><?php esc_html_e( 'Plugin Features & Shortcodes', 'aiohm-knowledge-assistant' ); ?></h2>
			<p class="aiohm-section-description"><?php esc_html_e( 'Enable and configure shortcodes for your WordPress site.', 'aiohm-knowledge-assistant' ); ?></p>
			
			<div class="aiohm-shareai-two-column-layout">
				<!-- Left Column: Search Shortcode Features -->
				<div class="aiohm-shareai-settings-column">
					<div class="aiohm-shareai-settings-box">
						<h3 class="aiohm-service-title">
							<?php esc_html_e( 'Search Shortcode Features', 'aiohm-knowledge-assistant' ); ?>
						</h3>
						<p class="aiohm-section-description"><?php esc_html_e( 'Available to all users without membership requirements.', 'aiohm-knowledge-assistant' ); ?></p>
						
						<table class="form-table">
							<tr>
								<th scope="row"><?php esc_html_e( 'Enable Search Shortcode', 'aiohm-knowledge-assistant' ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="aiohm_kb_settings[enable_search_shortcode]" value="1" <?php checked( $aiohm_settings['enable_search_shortcode'] ?? false ); ?> />
										<?php
										// translators: %s is the shortcode for knowledge base search
										printf( esc_html__( 'Enable the %s shortcode for knowledge base search.', 'aiohm-knowledge-assistant' ), '<code>[aiohm_search]</code>' );
										?>
									</label>
								</td>
							</tr>
							
							<tr>
								<th scope="row"><?php esc_html_e( 'Enable Q&A Generator Shortcode', 'aiohm-knowledge-assistant' ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="aiohm_kb_settings[enable_qa_shortcode]" value="1" <?php checked( $aiohm_settings['enable_qa_shortcode'] ?? false ); ?> />
										<?php
										// translators: %s is the shortcode for Q&A generator
										printf( esc_html__( 'Enable the %s shortcode for Q&A generation from your knowledge base.', 'aiohm-knowledge-assistant' ), '<code>[aiohm_qa_generator]</code>' );
										?>
									</label>
								</td>
							</tr>
						</table>
					</div>
				</div>

				<!-- Right Column: Chatbot Shortcode Features -->
				<div class="aiohm-shareai-settings-column">
					<div class="aiohm-shareai-settings-box">
						<h3 class="aiohm-service-title">
							<?php esc_html_e( 'Chatbot Shortcode Features', 'aiohm-knowledge-assistant' ); ?>
						</h3>
						<p class="aiohm-section-description"><?php esc_html_e( 'Additional shortcode features for your WordPress site.', 'aiohm-knowledge-assistant' ); ?></p>
						
						<table class="form-table">
							<tr>
								<th scope="row"><?php esc_html_e( 'Enable Q&A Chatbot', 'aiohm-knowledge-assistant' ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="aiohm_kb_settings[chat_enabled]" value="1" <?php checked( $aiohm_settings['chat_enabled'] ?? false ); ?> />
										<?php
										// translators: %s is the shortcode for the Q&A chatbot
										printf( esc_html__( 'Enable the %s shortcode.', 'aiohm-knowledge-assistant' ), '<code>[aiohm_chat]</code>' );
										?>
									</label>
									<p class="description"><?php esc_html_e( 'Public-facing chatbot for website visitors.', 'aiohm-knowledge-assistant' ); ?></p>
								</td>
							</tr>
							
							<tr>
								<th scope="row"><?php esc_html_e( 'Enable Private Assistant', 'aiohm-knowledge-assistant' ); ?></th>
								<td>
									<label>
										<input type="checkbox" name="aiohm_kb_settings[enable_private_assistant]" value="1" <?php checked( $aiohm_settings['enable_private_assistant'] ?? false ); ?> />
										<?php
										// translators: %s is the shortcode for the private brand assistant
										printf( esc_html__( 'Enable the %s shortcode.', 'aiohm-knowledge-assistant' ), '<code>[aiohm_private_assistant]</code>' );
										?>
									</label>
									<p class="description"><?php esc_html_e( 'Private AI assistant with private knowledge base.', 'aiohm-knowledge-assistant' ); ?></p>
								</td>
							</tr>
						</table>
					</div>
				</div>
			</div>
		</div>

		<!-- Plugin Data Management -->
		<div class="aiohm-card">
			<h2><?php esc_html_e( 'Plugin Data Management', 'aiohm-knowledge-assistant' ); ?></h2>
			<p class="aiohm-section-description"><?php esc_html_e( 'Control how your plugin data is handled during uninstallation.', 'aiohm-knowledge-assistant' ); ?></p>
			
			<table class="form-table">
				<tr>
					<th scope="row"><?php esc_html_e( 'Uninstall Behavior', 'aiohm-knowledge-assistant' ); ?></th>
					<td>
						<fieldset>
							<label for="delete_data_on_uninstall">
								<input type="checkbox" id="delete_data_on_uninstall" name="aiohm_kb_settings[delete_data_on_uninstall]" value="1" <?php checked( $aiohm_settings['delete_data_on_uninstall'] ?? false ); ?>>
								<?php esc_html_e( 'Delete all plugin data when uninstalling', 'aiohm-knowledge-assistant' ); ?>
							</label>
							<p class="description">
								<?php esc_html_e( 'When checked, all plugin data will be permanently deleted when you uninstall the plugin. This includes:', 'aiohm-knowledge-assistant' ); ?>
								<br>• <?php esc_html_e( 'All API keys and settings', 'aiohm-knowledge-assistant' ); ?>
								<br>• <?php esc_html_e( 'Knowledge base entries and vector embeddings', 'aiohm-knowledge-assistant' ); ?>
								<br>• <?php esc_html_e( 'Chat conversations and messages', 'aiohm-knowledge-assistant' ); ?>
								<br>• <?php esc_html_e( 'Project data and custom database tables', 'aiohm-knowledge-assistant' ); ?>
								<br><strong><?php esc_html_e( 'Warning: This action cannot be undone!', 'aiohm-knowledge-assistant' ); ?></strong>
							</p>
						</fieldset>
					</td>
				</tr>
			</table>
		</div>
		
		<?php submit_button( 'Save All Settings' ); ?>
	</form>
</div>
