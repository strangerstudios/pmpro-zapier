<?php
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Add PMPro Zapier Settings page to the admin menu at Memberships > PMPro Zapier.
 * Uses admin_menu hook
 */
function pmproz_admin_menu() {
	add_submenu_page( 'pmpro-membershiplevels', __( 'Zapier Settings - Paid Memberships Pro', 'pmpro-zapier' ), __( 'PMPro Zapier', 'pmpro-zapier' ), 'manage_options', 'pmpro-zapier', 'pmproz_add_submenu_page' );
}
add_action( 'admin_menu', 'pmproz_admin_menu' );

/**
 * Load the Zapier Settings page when the menu item is clicked on
 */
function pmproz_add_submenu_page() {
	require_once PMPRO_DIR . '/adminpages/admin_header.php';
	?>
	<div class="wrap">
		<?php settings_errors(); ?>
		<form action="options.php" method="POST">
			<h1><?php esc_html_e( 'Paid Memberships Pro - Zapier Add On', 'pmpro-zapier' ); ?></h1>
			<p><?php echo wp_kses_post( sprintf( __( 'Integrate activity on your membership site with thousands of other apps via Zapier. <a href="%s" target="_blank">Read the documentation</a> for more information about this Add On.', 'pmpro-zapier' ), esc_url( 'https://www.paidmembershipspro.com/add-ons/pmpro-zapier/' ) ) ); ?></p>
			<?php
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab switch, cast to bool.
			if ( isset( $_REQUEST['account_settings'] ) ) {
				$account = (bool)$_REQUEST['account_settings']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab switch, cast to bool.
			} else {
				$account = false;
			}
			?>
			<h2 class="nav-tab-wrapper">
				<a href="admin.php?page=pmpro-zapier" class="nav-tab
				<?php
				if ( empty( $account ) ) {
?>
 nav-tab-active<?php } ?>"><?php esc_html_e( 'Send Data to Zapier (Triggers)', 'pmpro-zapier' ); ?></a>
				<a href="admin.php?page=pmpro-zapier&account_settings=1" class="nav-tab
				<?php
				if ( ! empty( $account ) ) {
?>
 nav-tab-active<?php } ?>"><?php esc_html_e( 'Receive Data From Zapier (Actions)', 'pmpro-zapier' ); ?></a>
			</h2>
			<?php do_settings_sections( 'pmproz_options' ); ?>
			<?php settings_fields( 'pmproz_options' ); ?>
			<?php
			if ( ! $account ) {
				submit_button();
			}
			?>
		</form>
	</div>
	<?php
	require_once PMPRO_DIR . '/adminpages/admin_footer.php';
}

/**
 * Register the settings sections and options
 */
function pmproz_admin_init() {
	// check to see if the account_settings tab is being displayed.
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab switch, cast to bool.
	if ( isset( $_REQUEST['account_settings'] ) ) {
		$account = (bool)$_REQUEST['account_settings']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only tab switch, cast to bool.
	} else {
		$account = false;
	}

	// Register setting.
	register_setting( 'pmproz_options', 'pmproz_options', 'pmproz_options_validate' );

	// Load settings for triggers.
	if ( ! $account ) {
		add_settings_section( 'pmproz_settings_triggers', __( 'Triggers', 'pmpro-zapier' ), 'pmproz_settings_triggers', 'pmproz_options' );
		// Add trigger fields.
		add_settings_field( 'pmproz_settings_field_pmpro_added_order', __( 'New Order', 'pmpro-zapier' ), 'pmproz_settings_field_pmpro_added_order', 'pmproz_options', 'pmproz_settings_triggers' );
		add_settings_field( 'pmproz_settings_field_pmpro_added_order_url', __( 'New Order Webhook URL', 'pmpro-zapier' ), 'pmproz_settings_field_pmpro_added_order_url', 'pmproz_options', 'pmproz_settings_triggers' );
		add_settings_field( 'pmproz_settings_field_pmpro_updated_order', __( 'Updated Order', 'pmpro-zapier' ), 'pmproz_settings_field_pmpro_updated_order', 'pmproz_options', 'pmproz_settings_triggers' );
		add_settings_field( 'pmproz_settings_field_pmpro_updated_order_url', __( 'Updated Order Webhook URL', 'pmpro-zapier' ), 'pmproz_settings_field_pmpro_updated_order_url', 'pmproz_options', 'pmproz_settings_triggers' );
		add_settings_field( 'pmproz_settings_field_pmpro_after_change_membership_level', __( 'Changed Membership Level', 'pmpro-zapier' ), 'pmproz_settings_field_pmpro_after_change_membership_level', 'pmproz_options', 'pmproz_settings_triggers' );
		add_settings_field( 'pmproz_settings_field_pmpro_after_change_membership_level_url', __( 'Changed Membership Level Webhook URL', 'pmpro-zapier' ), 'pmproz_settings_field_pmpro_after_change_membership_level_url', 'pmproz_options', 'pmproz_settings_triggers' );
		add_settings_field( 'pmproz_settings_field_pmpro_after_checkout', __( 'After Checkout', 'pmpro-zapier' ), 'pmproz_settings_field_pmpro_after_checkout', 'pmproz_options', 'pmproz_settings_triggers' );
		add_settings_field( 'pmproz_settings_field_pmpro_after_checkout_url', __( 'After Checkout Webhook URL', 'pmpro-zapier' ), 'pmproz_settings_field_pmpro_after_checkout_url', 'pmproz_options', 'pmproz_settings_triggers' );
	}

	// Load settings for account settings
	if ( $account ) {
		// Add sections.
		add_settings_section( 'pmproz_settings_general', __( 'Account Settings', 'pmpro-zapier' ), 'pmproz_settings_general', 'pmproz_options' );
		// Add general fields.
		add_settings_field( 'pmproz_settings_field_api_key', __( 'API Key', 'pmpro-zapier' ), 'pmproz_settings_field_api_key', 'pmproz_options', 'pmproz_settings_general' );
		add_settings_section( 'pmproz_list_of_available_actions', __( 'Available Actions', 'pmpro-zapier' ), 'pmproz_list_of_available_actions', 'pmproz_options' );
	}
}
add_action( 'admin_init', 'pmproz_admin_init' );

/**
 * Regenerate the API key when the Regenerate API Key button is clicked.
 */
function pmproz_regenerate_api_key() {
	// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Presence check only; check_admin_referer() runs below.
	if ( empty( $_REQUEST['pmproz_generate_api_key'] ) || ! current_user_can( 'manage_options' ) ) {
		return;
	}

	check_admin_referer( 'pmproz_generate_api_key' );

	$options            = PMPro_Zapier::get_options();
	$options['api_key'] = bin2hex( random_bytes( 16 ) );
	PMPro_Zapier::update_options( $options );

	// Show a notice on the settings page after the redirect.
	add_settings_error( 'pmproz_options', 'pmproz_api_key_regenerated', __( 'API key regenerated. Update your Zaps with the new webhook URL.', 'pmpro-zapier' ), 'updated' );
	set_transient( 'settings_errors', get_settings_errors(), 30 );

	wp_safe_redirect( admin_url( 'admin.php?page=pmpro-zapier&account_settings=1&settings-updated=true' ) );
	exit;
}
add_action( 'admin_init', 'pmproz_regenerate_api_key' );

/**
 * Validate PMPro Zapier settings/options
 */
function pmproz_options_validate( $input ) {
	$options = get_option( 'pmproz_options' );
	$new_input                                        = array();
	$new_input['api_key']                             = ! empty( $input['api_key'] ) ? sanitize_key( $input['api_key'] ) : $options['api_key'];
	$new_input['pmpro_added_order']                   = ! empty( $input['pmpro_added_order'] ) ? intval( $input['pmpro_added_order'] ) : '';
	$new_input['pmpro_updated_order']                 = ! empty( $input['pmpro_updated_order'] ) ? intval( $input['pmpro_updated_order'] ) : '';
	$new_input['pmpro_after_change_membership_level'] = ! empty( $input['pmpro_after_change_membership_level'] ) ? intval( $input['pmpro_after_change_membership_level'] ) : '';
	$new_input['pmpro_added_order_url']               = ! empty( $input['pmpro_added_order_url'] ) ? esc_url( $input['pmpro_added_order_url'] ) : '';
	$new_input['pmpro_updated_order_url']             = ! empty( $input['pmpro_updated_order_url'] ) ? esc_url( $input['pmpro_updated_order_url'] ) : '';
	$new_input['pmpro_after_change_membership_level_url'] = ! empty( $input['pmpro_after_change_membership_level_url'] ) ? esc_url( $input['pmpro_after_change_membership_level_url'] ) : '';
	$new_input['pmpro_after_checkout']= ! empty( $input['pmpro_after_checkout'] ) ? intval( $input['pmpro_after_checkout'] ) : '';
	$new_input['pmpro_after_checkout_url'] = ! empty( $input['pmpro_after_checkout_url'] ) ? esc_url( $input['pmpro_after_checkout_url'] ) : '';

	return $new_input;
}

/**
 * Settings on the From Zapier Tab
 */
function pmproz_settings_general() {
	$pmproz_options = PMPro_Zapier::get_options();
	?>
	<p><?php esc_html_e( 'This information will be used when connecting to a Paid Memberships Pro account in Zapier.', 'pmpro-zapier' ); ?></p>
	<table class="form-table">
		<tr>
			<th scope="row"><?php esc_html_e( 'Webhook Handler', 'pmpro-zapier' ); ?></th>
			<td>
				<input type="text" readonly size="80" value="<?php echo esc_attr( PMPro_Zapier::get_webhook_url() ); ?>"><br/>
				<small><?php esc_html_e( 'This is the Webhook URL used when passing data from Zapier to Paid Memberships Pro.', 'pmpro-zapier' ); ?></small>
			</td>
		</tr>
	</table>
	<?php
}

function pmproz_list_of_available_actions(){
	?>
	<p><?php esc_attr_e( 'This is a list of available actions when sending data from Zapier to Paid Memberships Pro', 'pmpro-zapier' ); ?></p>
	<table class="form-table">
		<!-- add_member -->
		<tr>
			<th scope="row"><?php esc_attr_e( 'add_member', 'pmpro-zapier' ); ?></th>
			<td>
				<p><strong><?php echo esc_html__( 'Accepted Data', 'pmpro-zapier' ) . ': ' . 'first_name, last_name, full_name, user_login, user_email, level_id.'; ?></strong></p>
				<p><?php esc_html_e( 'Creates a new user if an account does not exist and assigns a membership level.', 'pmpro-zapier' ); ?></p>
				<p><?php esc_html_e( 'If the user exists and does not already have this membership level, assign it to their account. This may replace a level they already have in the same level group.', 'pmpro-zapier' ); ?></p>
				<p><?php esc_html_e( 'If the user exists and already has this membership level, no changes will be made to the user.', 'pmpro-zapier' ); ?></p>
			</td>
		</tr>
		<!-- change_membership_level -->
		<tr>
			<th scope="row"><?php esc_attr_e( 'change_membership_level', 'pmpro-zapier' ); ?></th>
			<td>
				<p><strong><?php echo esc_html__( 'Accepted Data', 'pmpro-zapier' ) . ': ' . 'user_email, level_id.'; ?></strong></p>
				<p><?php esc_html_e( "This requires the user to exist on your WordPress site. This will change the user's membership level or assign a level if they do not have an active level.", 'pmpro-zapier' ); ?></p>
			</td>
		</tr>

		<!-- add_order -->
		<tr>
			<th scope="row"><?php esc_attr_e( 'add_order', 'pmpro-zapier' ); ?></th>
			<td>
				<p><strong><?php echo esc_html__( 'Accepted Data', 'pmpro-zapier' ) . ': ' . 'user_id, user_login, user_email, level_id, subtotal, tax, total, payment_type, cardtype, accountnumber, expirationmonth, expirationyear, status, gateway, gateway_environment, payment_transaction_id, subscription_transaction_id, affiliate_id, affiliate_subid, notes, checkout_id, billing_name, billing_street, billing_city, billing_state, billing_zip, billing_country, billing_phone.'; ?></strong></p>
				<p><?php esc_html_e( "This will create a new Paid Memberships Pro order for a user.", 'pmpro-zapier' ); ?></p>
			</td>
		</tr>

		<!-- update order -->
		<tr>
			<th scope="row"><?php esc_attr_e( 'update_order', 'pmpro-zapier' ); ?></th>
			<td>
				<p><strong><?php echo esc_html__( 'Accepted Data', 'pmpro-zapier' ) . ': ' . 'order (or order_id, code, id),  subtotal, tax, total, payment_type, cardtype, accountnumber, expirationmonth, expirationyear, status, gateway, gateway_environment, payment_transaction_id, subscription_transaction_id, affiliate_id, affiliate_subid, notes, checkout_id, billing_name, billing_street, billing_city, billing_state, billing_zip, billing_country, billing_phone.'; ?></strong></p>
				<p><?php esc_html_e( 'This will update an existing Paid Memberships Pro order.', 'pmpro-zapier' ); ?></p>
			</td>
		</tr>

		<!-- has_membership_level -->
		<tr>
			<th scope="row"><?php esc_attr_e( 'has_membership_level', 'pmpro-zapier' ); ?></th>
			<td>
				<p><strong><?php esc_html_e( 'Accepted Data: user_email, level_id.', 'pmpro-zapier' ); ?></strong></p>
				<p><?php esc_html_e( 'Check if an existing user currently has an active membership level.', 'pmpro-zapier' ); ?></p>
			</td>
		</tr>
	</table>
	<?php
}

/**
 * Settings on the To Zapier Tab
 */
function pmproz_settings_triggers() {
	// no content above the settings registered above
}

/**
 * The API Key fields displayed in Memberships > PMPro Zapier.
 */
function pmproz_settings_field_api_key() {
	$pmproz_options = PMPro_Zapier::get_options();

	?>
	<input type="text" name="pmproz_options[api_key]" size=40 value="<?php echo esc_attr( $pmproz_options['api_key'] ); ?>" readonly>
	<a class="button" href="<?php echo esc_url( wp_nonce_url( admin_url( 'admin.php?page=pmpro-zapier&account_settings=1&pmproz_generate_api_key=1' ), 'pmproz_generate_api_key' ) ); ?>" onclick="return confirm( '<?php echo esc_js( __( 'Are you sure? Existing Zaps will stop working until you update them with the new webhook URL.', 'pmpro-zapier' ) ); ?>' );"><?php esc_html_e( 'Regenerate API Key', 'pmpro-zapier' ); ?></a>
	<?php

	
}

/**
 * The New Order Added checkbox field displayed in Memberships > PMPro Zapier.
 */
function pmproz_settings_field_pmpro_added_order() {
	$pmproz_options = PMPro_Zapier::get_options();
	$value          = ! empty( $pmproz_options['pmpro_added_order'] ) ? $pmproz_options['pmpro_added_order'] : '';
	?>
	<label for="pmpro_added_order">
		<input type="checkbox" value=1 name="pmproz_options[pmpro_added_order]" id="pmpro_added_order" <?php checked( $value ); ?>>
		<?php esc_html_e( 'Update Zapier when a new order is added.', 'pmpro-zapier' ); ?>
	</label>
	<?php
}

/**
 * The New Order Added URL field displayed in Memberships > PMPro Zapier.
 */
function pmproz_settings_field_pmpro_added_order_url() {
	$pmproz_options = PMPro_Zapier::get_options();
	$value          = ! empty( $pmproz_options['pmpro_added_order_url'] ) ? $pmproz_options['pmpro_added_order_url'] : '';
	?>
	<input type="text" name="pmproz_options[pmpro_added_order_url]" size=60 value="<?php echo esc_attr( $value ); ?>">
	<?php
}

/**
 * The Updated Order checkbox field displayed in Memberships > PMPro Zapier.
 */
function pmproz_settings_field_pmpro_updated_order() {
	$pmproz_options = PMPro_Zapier::get_options();
	$value          = ! empty( $pmproz_options['pmpro_updated_order'] ) ? $pmproz_options['pmpro_updated_order'] : '';
	?>
	<label for="pmpro_updated_order">
		<input type="checkbox" value=1 name="pmproz_options[pmpro_updated_order]" id="pmpro_updated_order" <?php checked( $value ); ?>>
		<?php esc_html_e( 'Update Zapier when an order is updated.', 'pmpro-zapier' ); ?>
	</label>
	<?php
}

/**
 * The Updated Order URL field displayed in Memberships > PMPro Zapier.
 */
function pmproz_settings_field_pmpro_updated_order_url() {
	$pmproz_options = PMPro_Zapier::get_options();
	$value          = ! empty( $pmproz_options['pmpro_updated_order_url'] ) ? $pmproz_options['pmpro_updated_order_url'] : '';
	?>
	<input type="text" name="pmproz_options[pmpro_updated_order_url]" size=60 value="<?php echo esc_attr( $value ); ?>">
	<?php
}

/**
 * The Change Membership Level checkbox field displayed in Memberships > PMPro Zapier.
 */
function pmproz_settings_field_pmpro_after_change_membership_level() {
	$pmproz_options = PMPro_Zapier::get_options();
	$value          = ! empty( $pmproz_options['pmpro_after_change_membership_level'] ) ? $pmproz_options['pmpro_after_change_membership_level'] : '';
	?>
	<label for="pmpro_after_change_membership_level">
		<input type="checkbox" value=1 name="pmproz_options[pmpro_after_change_membership_level]" id="pmpro_after_change_membership_level" <?php checked( $value ); ?>>
		<?php esc_html_e( 'Update Zapier when a user changes membership levels. The old level status will be added if available.', 'pmpro-zapier' ); ?>
	</label>
	<?php
}

/**
 * The Change Membership Level URL field displayed in Memberships > PMPro Zapier.
 */
function pmproz_settings_field_pmpro_after_change_membership_level_url() {
	$pmproz_options = PMPro_Zapier::get_options();
	$value          = ! empty( $pmproz_options['pmpro_after_change_membership_level_url'] ) ? $pmproz_options['pmpro_after_change_membership_level_url'] : '';
	?>
	<input type="text" name="pmproz_options[pmpro_after_change_membership_level_url]" size=60 value="<?php echo esc_attr( $value ); ?>">
	<?php 
}

/**
 * The New Order Added checkbox field displayed in Memberships > PMPro Zapier.
 */
function pmproz_settings_field_pmpro_after_checkout() {
	$pmproz_options = PMPro_Zapier::get_options();
	$value          = ! empty( $pmproz_options['pmpro_after_checkout'] ) ? $pmproz_options['pmpro_after_checkout'] : '';
	?>
	<label for="pmpro_after_checkout">
		<input type="checkbox" value=1 name="pmproz_options[pmpro_after_checkout]" id="pmpro_after_checkout" <?php checked( $value ); ?>>
		<?php esc_attr_e( 'Update Zapier after a user signs up. Occurs for initial signups / manual renewals only.', 'pmpro-zapier' ); ?>
	</label>
	<?php
}

/**
 * The New Order Added URL field displayed in Memberships > PMPro Zapier.
 */
function pmproz_settings_field_pmpro_after_checkout_url() {
	$pmproz_options = PMPro_Zapier::get_options();
	$value          = ! empty( $pmproz_options['pmpro_after_checkout_url'] ) ? $pmproz_options['pmpro_after_checkout_url'] : '';
	?>
	<input type="text" name="pmproz_options[pmpro_after_checkout_url]" size=60 value="<?php echo esc_attr( $value ); ?>">
	<?php
}
