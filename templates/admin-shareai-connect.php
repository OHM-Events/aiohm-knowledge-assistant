<?php
/**
 * "Run on ShareAI" card at the top of the settings page.
 *
 * It sits outside the main settings form so its own buttons post to
 * admin-post.php without the form's fields.
 *
 * @package AIOHM_KB_Assistant
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! class_exists( 'AIOHM_KB_ShareAI_Connect' ) ) {
	return;
}

$aiohm_sai           = AIOHM_KB_ShareAI_Connect::get();
$aiohm_sai_connected = AIOHM_KB_ShareAI_Connect::is_connected();
$aiohm_sai_ended     = ! $aiohm_sai_connected && ! empty( $aiohm_sai['ended_at'] );
$aiohm_sai_settings  = AIOHM_KB_Assistant::get_settings();
$aiohm_sai_consent   = ! empty( $aiohm_sai_settings['external_api_consent'] );
$aiohm_sai_stop      = $aiohm_sai['last_stop']['code'] ?? '';
$aiohm_sai_models    = $aiohm_sai_connected ? AIOHM_KB_ShareAI_Connect::models() : array(
	'chat'      => array(),
	'embedding' => array(),
);
$aiohm_sai_chat      = (string) ( $aiohm_sai_settings['shareai_model'] ?? '' );
$aiohm_sai_embed     = (string) ( $aiohm_sai_settings['shareai_embedding_model'] ?? '' );
$aiohm_sai_cap       = AIOHM_KB_ShareAI_Connect::daily_cap();
$aiohm_sai_used      = AIOHM_KB_ShareAI_Connect::used_today();
?>
<div class="aiohm-card aiohm-shareai-connect" id="aiohm-shareai-connect">
	<div class="aiohm-shareai-connect__head">
		<img src="<?php echo esc_url( AIOHM_KB_PLUGIN_URL . 'assets/images/shareai-icon-64.png' ); ?>" width="40" height="40" alt="" class="aiohm-shareai-connect__icon" />
		<div>
			<h2><?php esc_html_e( 'Run your assistant on ShareAI', 'aiohm-knowledge-assistant' ); ?></h2>
			<p class="aiohm-section-description">
				<?php esc_html_e( 'Connect your ShareAI account once. Your assistant\'s chat then runs on your ShareAI wallet, with no API key to copy.', 'aiohm-knowledge-assistant' ); ?>
			</p>
		</div>
		<?php if ( $aiohm_sai_connected ) : ?>
			<span class="aiohm-shareai-connect__status is-on"><?php esc_html_e( 'Connected', 'aiohm-knowledge-assistant' ); ?></span>
		<?php elseif ( $aiohm_sai_ended ) : ?>
			<span class="aiohm-shareai-connect__status is-off"><?php esc_html_e( 'Needs reconnection', 'aiohm-knowledge-assistant' ); ?></span>
		<?php else : ?>
			<span class="aiohm-shareai-connect__status"><?php esc_html_e( 'Not connected', 'aiohm-knowledge-assistant' ); ?></span>
		<?php endif; ?>
	</div>

	<?php if ( ! $aiohm_sai_connected ) : ?>
		<ul class="aiohm-shareai-connect__facts">
			<li><?php esc_html_e( 'You sign in to ShareAI and approve the AIOHM Knowledge Assistant plan.', 'aiohm-knowledge-assistant' ); ?></li>
			<li><?php esc_html_e( 'You pay ShareAI for what your assistant uses, at the model price plus a 10% builder markup that goes to AIOHM, the plugin\'s maker. ShareAI shows the markup before you approve.', 'aiohm-knowledge-assistant' ); ?></li>
			<li><?php esc_html_e( 'You set a monthly spending limit in ShareAI, and a daily question limit here.', 'aiohm-knowledge-assistant' ); ?></li>
		</ul>
		<?php if ( $aiohm_sai_consent ) : ?>
			<?php // ShareAI's button pattern (shareai.now/application-guidance): official icon beside an accurate label, 50px tall, visible focus. ?>
			<a class="aiohm-shareai-btn-official aiohm-shareai-connect__cta" href="<?php echo esc_url( AIOHM_KB_ShareAI_Connect::action_url( 'aiohm_kb_shareai_connect' ) ); ?>">
				<img src="<?php echo esc_url( AIOHM_KB_PLUGIN_URL . 'assets/images/shareai-icon-64.png' ); ?>" width="32" height="32" alt="" />
				<span><?php echo $aiohm_sai_ended ? esc_html__( 'Reconnect ShareAI', 'aiohm-knowledge-assistant' ) : esc_html__( 'Connect ShareAI', 'aiohm-knowledge-assistant' ); ?></span>
			</a>
		<?php else : ?>
			<p class="aiohm-shareai-connect__warn"><?php esc_html_e( 'First allow external AI services in the privacy section of this page. Nothing is sent to ShareAI before you do.', 'aiohm-knowledge-assistant' ); ?></p>
		<?php endif; ?>
	<?php else : ?>
		<dl class="aiohm-shareai-connect__stats">
			<div>
				<dt><?php esc_html_e( 'Account', 'aiohm-knowledge-assistant' ); ?></dt>
				<dd><?php echo esc_html( '' !== ( $aiohm_sai['account'] ?? '' ) ? $aiohm_sai['account'] : __( 'ShareAI account', 'aiohm-knowledge-assistant' ) ); ?></dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Plan', 'aiohm-knowledge-assistant' ); ?></dt>
				<dd>
					<?php
					echo AIOHM_KB_ShareAI_Connect::has_builder_plan()
						? esc_html__( 'AIOHM Knowledge Assistant, 10% builder markup', 'aiohm-knowledge-assistant' )
						: esc_html__( 'Network cost, no builder markup', 'aiohm-knowledge-assistant' );
					?>
				</dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Credit', 'aiohm-knowledge-assistant' ); ?></dt>
				<dd>
					<?php
					if ( 'insufficient_credits' === $aiohm_sai_stop ) {
						esc_html_e( 'Out of credit. Add credit in ShareAI Wallet.', 'aiohm-knowledge-assistant' );
					} elseif ( 'application_spending_limit_exceeded' === $aiohm_sai_stop ) {
						esc_html_e( 'Monthly limit reached. Raise it in the ShareAI Console.', 'aiohm-knowledge-assistant' );
					} elseif ( 'consent_required' === $aiohm_sai_stop ) {
						esc_html_e( 'ShareAI needs you to reconnect.', 'aiohm-knowledge-assistant' );
					} elseif ( $aiohm_sai_used > 0 ) {
						esc_html_e( 'Working. The balance itself is in ShareAI Wallet.', 'aiohm-knowledge-assistant' );
					} else {
						esc_html_e( 'Not checked yet. The balance itself is in ShareAI Wallet.', 'aiohm-knowledge-assistant' );
					}
					?>
				</dd>
			</div>
			<div>
				<dt><?php esc_html_e( 'Today', 'aiohm-knowledge-assistant' ); ?></dt>
				<dd>
					<?php
					echo esc_html(
						$aiohm_sai_cap > 0
							/* translators: 1: questions answered today, 2: daily limit */
							? sprintf( __( '%1$d of %2$d questions', 'aiohm-knowledge-assistant' ), $aiohm_sai_used, $aiohm_sai_cap )
							/* translators: %d: questions answered today */
							: sprintf( __( '%d questions, no daily limit', 'aiohm-knowledge-assistant' ), $aiohm_sai_used )
					);
					?>
				</dd>
			</div>
		</dl>

		<form method="post" action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" class="aiohm-shareai-connect__form">
			<input type="hidden" name="action" value="aiohm_kb_shareai_save" />
			<?php wp_nonce_field( 'aiohm_kb_shareai_save', 'aiohm_shareai_nonce' ); ?>
			<p>
				<label for="aiohm-sai-chat"><?php esc_html_e( 'Chat model', 'aiohm-knowledge-assistant' ); ?></label>
				<select id="aiohm-sai-chat" name="shareai_model">
					<?php if ( empty( $aiohm_sai_models['chat'] ) ) : ?>
						<option value=""><?php esc_html_e( 'ShareAI did not list models. Reload in a minute.', 'aiohm-knowledge-assistant' ); ?></option>
					<?php endif; ?>
					<?php foreach ( $aiohm_sai_models['chat'] as $aiohm_sai_id ) : ?>
						<option value="<?php echo esc_attr( $aiohm_sai_id ); ?>" <?php selected( $aiohm_sai_chat, $aiohm_sai_id ); ?>><?php echo esc_html( $aiohm_sai_id ); ?></option>
					<?php endforeach; ?>
				</select>
			</p>
			<p>
				<label for="aiohm-sai-embed"><?php esc_html_e( 'Embedding model', 'aiohm-knowledge-assistant' ); ?></label>
				<select id="aiohm-sai-embed" name="shareai_embedding_model">
					<option value=""><?php esc_html_e( 'None (search uses keywords)', 'aiohm-knowledge-assistant' ); ?></option>
					<?php foreach ( $aiohm_sai_models['embedding'] as $aiohm_sai_id ) : ?>
						<option value="<?php echo esc_attr( $aiohm_sai_id ); ?>" <?php selected( $aiohm_sai_embed, $aiohm_sai_id ); ?>><?php echo esc_html( $aiohm_sai_id ); ?></option>
					<?php endforeach; ?>
				</select>
				<span class="description"><?php esc_html_e( 'Embeddings let search find answers by meaning. If ShareAI cannot embed for your account yet, search uses keywords until it can. Changing the model means scanning your content again, because old and new vectors cannot be compared.', 'aiohm-knowledge-assistant' ); ?></span>
			</p>
			<p>
				<label for="aiohm-sai-cap"><?php esc_html_e( 'Daily question limit for visitors', 'aiohm-knowledge-assistant' ); ?></label>
				<input id="aiohm-sai-cap" type="number" min="0" step="1" name="shareai_daily_cap" value="<?php echo esc_attr( (string) $aiohm_sai_cap ); ?>" />
				<span class="description"><?php esc_html_e( 'Visitors spend your ShareAI wallet. 0 means no daily limit. Administrators are never stopped.', 'aiohm-knowledge-assistant' ); ?></span>
			</p>
			<p class="aiohm-shareai-connect__actions">
				<button type="submit" class="button button-primary"><?php esc_html_e( 'Save ShareAI settings', 'aiohm-knowledge-assistant' ); ?></button>
				<a class="aiohm-shareai-btn-official" href="https://console.shareai.now/app/billing/" target="_blank" rel="noopener noreferrer"><img src="<?php echo esc_url( AIOHM_KB_PLUGIN_URL . 'assets/images/shareai-icon-64.png' ); ?>" width="32" height="32" alt="" /><span><?php esc_html_e( 'ShareAI Wallet', 'aiohm-knowledge-assistant' ); ?></span></a>
				<a class="button aiohm-shareai-connect__disconnect" onclick="return window.confirm('<?php echo esc_js( __( 'Disconnect ShareAI? Your assistant stops using ShareAI until you connect again.', 'aiohm-knowledge-assistant' ) ); ?>');" href="<?php echo esc_url( AIOHM_KB_ShareAI_Connect::action_url( 'aiohm_kb_shareai_disconnect' ) ); ?>"><?php esc_html_e( 'Disconnect', 'aiohm-knowledge-assistant' ); ?></a>
			</p>
		</form>
	<?php endif; ?>
</div>
