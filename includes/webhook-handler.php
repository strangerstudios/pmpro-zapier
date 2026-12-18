<?php
// Don't access directly
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

global $pmpro_error, $logstr;

// Log string for debugging.
$logstr = '';

// phpcs:disable WordPress.Security.NonceVerification.Recommended -- Zapier webhook requests are authenticated by the API key check below, not a nonce.
$pmproz_options = PMPro_Zapier::get_options();
$api_key        = ! empty( $_REQUEST['api_key'] ) ? sanitize_key( $_REQUEST['api_key'] ) : '';
$action         = ! empty( $_REQUEST['action'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['action'] ) ) : '';

header( 'Content-Type: application/json' );

// Stored keys may be mixed-case, while sanitize_key() lowercases the incoming key.
if ( ! hash_equals( strtolower( (string) $pmproz_options['api_key'] ), $api_key ) ) {
	status_header( 403 );
	echo json_encode( __( 'A valid API key is required.', 'pmpro-zapier' ) );
	exit;
}

// Leave the API key and password out of the log.
pmproz_webhook_log( __( 'Data Received', 'pmpro-zapier' ) . ': ' . var_export( array_diff_key( $_REQUEST, array( 'api_key' => '', 'user_pass' => '' ) ), true ) );

// Bail if PMPro is not loaded
if ( ! function_exists( 'pmpro_getParam' ) ) {
	pmproz_webhook_log( __( 'Paid Memberships Pro must be activated.', 'pmpro-zapier' ) );
	pmproz_webhook_exit();
}

switch ( $action ) {

	case 'add_member':
		pmproz_webhook_log( __( 'add member called successfully', 'pmpro-zapier' ) );

		// check for existing user
		$user = pmproz_get_user_data();

		$level_id    = pmpro_getParam( 'level_id' );
		$user_id     = 0;
		$pmpro_error = '';

		// check the level before creating a user so that a bad request doesn't leave behind a user with no level
		if ( ! ctype_digit( (string) $level_id ) || empty( pmpro_getLevel( $level_id ) ) ) {
			$pmpro_error .= __( 'You must pass in a valid level_id.', 'pmpro-zapier' );
		} elseif ( empty( $user ) ) {
			// only update user data if this is a new user
			$user_email = pmpro_getParam( 'user_email' );
			$user_login = pmpro_getParam( 'user_login' );
			$user_pass  = pmpro_getParam( 'user_pass' );
			$full_name  = pmpro_getParam( 'full_name' );
			$first_name = pmpro_getParam( 'first_name' );
			$last_name  = pmpro_getParam( 'last_name' );

			// we need an email address at least
			if ( empty( $user_email ) ) {
				$pmpro_error = __( 'You must pass the user_email parameter to the add_member method.', 'pmpro-zapier' );
			} else {
				// if a full name is passed, maybe use it to get first and last name
				if ( ! empty( $full_name ) && empty( $first_name ) && empty( $last_name ) ) {
					$name_parts = pnp_split_full_name( $full_name );
					$first_name = $name_parts['fname'];
					$last_name  = $name_parts['lname'];
				}

				// if no user name is passed, make one
				if ( empty( $user_login ) ) {
					$user_login = pmpro_generateUsername( $first_name, $last_name, $user_email );
				}

				// generate a password
				if ( empty( $user_pass ) ) {
					$user_pass = wp_generate_password( 20, true, false );
				}

				// insert user
				$new_user_array = array(
					'user_login' => $user_login,
					'user_pass'  => $user_pass,
					'user_email' => $user_email,
					'first_name' => $first_name,
					'last_name'  => $last_name,
				);
				$user_id        = apply_filters( 'pmpro_new_user', '', $new_user_array );
				if ( empty( $user_id ) ) {
					$user_id = wp_insert_user( $new_user_array );

					if ( ! is_wp_error( $user_id ) ) {
						// email the user and admin if we create the user.
						wp_new_user_notification( $user_id, null, 'both' );
					}
				}

				if ( is_wp_error( $user_id ) ) {
					// e.g. the email address is already used by a user with a different user_login.
					$pmpro_error .= $user_id->get_error_message();
					$user_id      = 0;
				}
			}
		} else {
			$user_id = $user->ID;
		}
		$level_id = (int) $level_id;

		// make sure we have a user and he or she doesn't have the membership level already
		if ( empty( $pmpro_error ) && empty( $user_id ) ) {
			$pmpro_error .= __( 'User creation failed.', 'pmpro-zapier' );
		} elseif ( ! empty( $user_id ) && pmpro_hasMembershipLevel( $level_id, $user_id ) ) {
			$pmpro_error .= __( 'This user already has the membership level.', 'pmpro-zapier' );
		}

		// add membership level
		if ( empty( $pmpro_error ) && pmpro_changeMembershipLevel( $level_id, $user_id, 'zapier_changed' ) ) {
			echo json_encode(
				array(
					'status' => 'success',
					'user_id' => $user_id,
				)
			);
			pmproz_webhook_log( __( 'changed level' , 'pmpro-zapier' ) );

			/**
			 * Fires after a user has been assigned a membership level by the webhook handler.
			 *
			 * @since 1.2.4
			 *
			 * @param int   $user_id  The ID of the user that was given a membership level.
			 * @param int   $level_id The ID of the membership level that was given to the user.
			 */
			do_action( 'pmproz_after_add_member', $user_id, $level_id );
		} else {
			echo json_encode(
				array(
					'status'  => 'failed',
					'message' => $pmpro_error,
				)
			);
			pmproz_webhook_log( $pmpro_error );
		}

		break;

	case 'change_membership_level':
		pmproz_webhook_log( 'change membership level called successfully.' );

		// need a user id, login, or email address and a membership level id
		$user     = pmproz_get_user_data();
		$user_id  = ! empty( $user ) ? $user->ID : 0;

		// pmpro_getParam() returns '' for both a missing level_id and level_id=0, so check the raw value.
		// Only accept whole numbers so that values like 0.5 are not truncated to 0 and cancel the membership.
		$level_id = ( isset( $_REQUEST['level_id'] ) && is_scalar( $_REQUEST['level_id'] ) && ctype_digit( trim( (string) $_REQUEST['level_id'] ) ) ) ? intval( $_REQUEST['level_id'] ) : null;

		// old level status
		$old_level_status = pmpro_getParam( 'old_level_status', 'REQUEST', 'zapier_changed' );

		$pmpro_error   = '';
		$level_changed = false;

		// failed to get the user object.
		if ( empty( $user ) ) {
			$pmpro_error .= __( 'You must pass in a user_id, user_login, or user_email.', 'pmpro-zapier' );
		}

		// check the level
		if ( null === $level_id ) {
			$pmpro_error .= ( empty( $pmpro_error ) ? '' : ' ' ) . __( 'You must pass in a new level_id or 0.', 'pmpro-zapier' );
		} elseif ( empty( $pmpro_error ) && ! empty( $level_id ) && pmpro_hasMembershipLevel( $level_id, $user_id ) ) {
			$pmpro_error .= __( 'This user already has the membership level.', 'pmpro-zapier' );
		}

		if ( empty( $pmpro_error ) ) {
			if ( empty( $level_id ) ) {
				// level_id 0 cancels all of the user's levels. Cancel each one, since pmpro_changeMembershipLevel( 0 ) is deprecated.
				$level_changed = true;
				foreach ( pmpro_getMembershipLevelsForUser( $user_id ) as $user_level ) {
					if ( ! pmpro_cancelMembershipLevel( $user_level->id, $user_id, 'zapier_changed' ) ) {
						$level_changed = false;
					}
				}
			} else {
				$level_changed = pmpro_changeMembershipLevel( $level_id, $user_id, 'zapier_changed' );
			}
		}

		if ( empty( $pmpro_error ) && $level_changed ) {
			echo json_encode( array( 'status' => 'success' ) );
			pmproz_webhook_log( __( 'changed level', 'pmpro-zapier' ) );
			$pmpro_email = new PMProEmail();
			$pmpro_email->sendAdminChangeEmail( $user );

			/**
			 * Fires after a user's membership level is changed by the webhook handler.
			 *
			 * @since 1.2.4
			 *
			 * @param int   $user_id  The ID of the user whose membership level was changed.
			 * @param int   $level_id The ID of the membership level that was given to the user.
			 */
			do_action( 'pmproz_after_change_membership_level', $user_id, $level_id );

		} else {

			echo json_encode(
				array(
					'status'  => 'failed',
					'message' => $pmpro_error,
				)
			);
			pmproz_webhook_log( $pmpro_error );
		}

		break;

	case 'add_order':
		$user = pmproz_get_user_data();

		// don't save an order that isn't attached to a user.
		if ( empty( $user ) ) {
			$pmpro_error = __( 'You must pass in a user_id, user_login, or user_email.', 'pmpro-zapier' );
			echo json_encode(
				array(
					'status'  => 'failed',
					'message' => $pmpro_error,
				)
			);
			pmproz_webhook_log( $pmpro_error );
			break;
		}

		$order                = new MemberOrder();
		$order->user_id       = $user->ID;
		$order->membership_id = intval( pmpro_getParam( 'level_id' ) );

		$order->code                        = $order->getRandomCode();
		$order->subtotal                    = pmpro_getParam( 'subtotal' );
		$order->tax                         = pmpro_getParam( 'tax' );
		$order->couponamount                = pmpro_getParam( 'couponamount' );
		$order->total                       = pmpro_getParam( 'total' );
		$order->payment_type                = pmpro_getParam( 'payment_type' );
		$order->cardtype                    = pmpro_getParam( 'cardtype' );
		$order->accountnumber               = pmpro_getParam( 'accountnumber' );
		$order->expirationmonth             = pmpro_getParam( 'expirationmonth' );
		$order->expirationyear              = pmpro_getParam( 'expirationyear' );
		$order->status                      = pmpro_getParam( 'status' );
		$order->gateway                     = pmpro_getParam( 'gateway' );
		$order->gateway_environment         = pmpro_getParam( 'gateway_environment' );
		$order->payment_transaction_id      = pmpro_getParam( 'payment_transaction_id' );
		$order->subscription_transaction_id = pmpro_getParam( 'subscription_transaction_id' );
		$order->affiliate_id                = pmpro_getParam( 'affiliate_id' );
		$order->affiliate_subid             = pmpro_getParam( 'affiliate_subid' );
		$order->notes                       = pmpro_getParam( 'notes' );
		$order->checkout_id                 = pmpro_getParam( 'checkout_id' );
		$order->billing                     = new stdClass();
		$order->billing->name               = pmpro_getParam( 'billing_name' );
		$order->billing->street             = pmpro_getParam( 'billing_street' );
		$order->billing->city               = pmpro_getParam( 'billing_city' );
		$order->billing->state              = pmpro_getParam( 'billing_state' );
		$order->billing->zip                = pmpro_getParam( 'billing_zip' );
		$order->billing->country            = pmpro_getParam( 'billing_country' );
		$order->billing->phone              = pmpro_getParam( 'billing_phone' );

		if ( $order->saveOrder() ) {
			// Send an invoice email when an order is created.
			$pmpro_email = new PMProEmail();
			$pmpro_email->sendInvoiceEmail( $user, $order );
			echo json_encode( 
				array( 
					'status' => 'success',
					'order_code' => $order->code
				) 
			);

			/**
			 * Fires after an order is added by the webhook handler.
			 *
			 * @since 1.2.4
			 *
			 * @param MemberOrder $order    The order object.
			 */
			do_action( 'pmproz_after_add_order', $order );
		} else {
			$pmpro_error = __( 'The order could not be saved.', 'pmpro-zapier' );
			echo json_encode(
				array(
					'status'  => 'failed',
					'message' => $pmpro_error,
				)
			);
			pmproz_webhook_log( $pmpro_error );
		}

		break;

	case 'update_order':
		// figure out which kind of id was passed
		if ( ! empty( $_REQUEST['order'] ) ) {
			$order = new MemberOrder( pmpro_getParam( 'order' ) );
		} elseif ( ! empty( $_REQUEST['order_id'] ) ) {
			$order = new MemberOrder( pmpro_getParam( 'order_id' ) );
		} elseif ( ! empty( $_REQUEST['code'] ) ) {
			$order = new MemberOrder( pmpro_getParam( 'code' ) );
		} elseif ( ! empty( $_REQUEST['id'] ) ) {
			$order = new MemberOrder( pmpro_getParam( 'id' ) );
		}

		// Don't create a new order when none matches. update_order doesn't read a user or level, so the new order had neither. Use add_order to create orders.
		if ( empty( $order ) || empty( $order->id ) ) {
			$pmpro_error = __( 'No order was found for the order, order_id, code, or id passed in. Use the add_order action to create a new order.', 'pmpro-zapier' );
			echo json_encode(
				array(
					'status'  => 'failed',
					'message' => $pmpro_error,
				)
			);
			pmproz_webhook_log( $pmpro_error );
			break;
		}

		// defaults to the existing order values if getParam is empty
		$order->subtotal                    = pmpro_getParam( 'subtotal', 'REQUEST', $order->subtotal );
		$order->tax                         = pmpro_getParam( 'tax', 'REQUEST', $order->tax );
		$order->couponamount                = pmpro_getParam( 'couponamount', 'REQUEST', $order->couponamount );
		$order->total                       = pmpro_getParam( 'total', 'REQUEST', $order->total );
		$order->payment_type                = pmpro_getParam( 'payment_type', 'REQUEST', $order->payment_type );
		$order->cardtype                    = pmpro_getParam( 'cardtype', 'REQUEST', $order->cardtype );
		$order->accountnumber               = pmpro_getParam( 'accountnumber', 'REQUEST', $order->accountnumber );
		$order->expirationmonth             = pmpro_getParam( 'expirationmonth', 'REQUEST', $order->expirationmonth );
		$order->expirationyear              = pmpro_getParam( 'expirationyear', 'REQUEST', $order->expirationyear );
		$order->status                      = pmpro_getParam( 'status', 'REQUEST', $order->status );
		$order->gateway                     = pmpro_getParam( 'gateway', 'REQUEST', $order->gateway );
		$order->gateway_environment         = pmpro_getParam( 'gateway_environment', 'REQUEST', $order->gateway_environment );
		$order->payment_transaction_id      = pmpro_getParam( 'payment_transaction_id', 'REQUEST', $order->payment_transaction_id );
		$order->subscription_transaction_id = pmpro_getParam( 'subscription_transaction_id', 'REQUEST', $order->subscription_transaction_id );
		$order->affiliate_id                = pmpro_getParam( 'affiliate_id', 'REQUEST', $order->affiliate_id );
		$order->affiliate_subid             = pmpro_getParam( 'affiliate_subid', 'REQUEST', $order->affiliate_subid );
		$order->notes                       = pmpro_getParam( 'notes', 'REQUEST', $order->notes );
		$order->checkout_id                 = pmpro_getParam( 'checkout_id', 'REQUEST', $order->checkout_id );
		if ( empty( $order->billing ) ) {
			$order->billing = new stdClass();
		}
		$order->billing->name    = pmpro_getParam( 'billing_name', 'REQUEST', $order->billing->name );
		$order->billing->street  = pmpro_getParam( 'billing_street', 'REQUEST', $order->billing->street );
		$order->billing->city    = pmpro_getParam( 'billing_city', 'REQUEST', $order->billing->city );
		$order->billing->state   = pmpro_getParam( 'billing_state', 'REQUEST', $order->billing->state );
		$order->billing->zip     = pmpro_getParam( 'billing_zip', 'REQUEST', $order->billing->zip );
		$order->billing->country = pmpro_getParam( 'billing_country', 'REQUEST', $order->billing->country );
		$order->billing->phone   = pmpro_getParam( 'billing_phone', 'REQUEST', $order->billing->phone );

		if ( $order->saveOrder() ) {
			echo json_encode(
				array(
					'status'     => 'success',
					'order_code' => $order->code,
				)
			);

			/**
			 * Fires after an order is updated by the webhook handler.
			 * 
			 * @since 1.2.4
			 * 
			 * @param array       $_REQUEST The request data received.
			 * @param MemberOrder $order    The order object.
			 */			
			do_action( 'pmproz_after_update_order', $order );
		} else {
			$pmpro_error = __( 'The order could not be saved.', 'pmpro-zapier' );
			echo json_encode(
				array(
					'status'  => 'failed',
					'message' => $pmpro_error,
				)
			);
			pmproz_webhook_log( $pmpro_error );
		}

		break;

	case 'has_membership_level':
		$user = pmproz_get_user_data();

		// pmpro_hasMembershipLevel() treats level 0 as "has no level", so a missing or non-numeric level_id must not become 0. An explicit level_id=0 still checks for no level.
		$raw_level_id = isset( $_REQUEST['level_id'] ) && is_scalar( $_REQUEST['level_id'] ) ? trim( (string) $_REQUEST['level_id'] ) : '';
		$level_id     = intval( $raw_level_id );
		$has_level_id = 0 !== $level_id || '0' === $raw_level_id;

		if ( ! empty( $user ) && $has_level_id && pmpro_hasMembershipLevel( $level_id, $user->ID ) ) {
			echo json_encode( 'true' );
		} else {
			echo json_encode( 'false' );
		}

		break;

	default:
		// testing connection
		break;
}
// write debug info to the text file.
pmproz_webhook_exit();

/**
 * Helper function to retrieve the user object.
 *
 * @return user (object)
 */
function pmproz_get_user_data() {

	$user       = false;
	$user_id    = intval( pmpro_getParam( 'user_id' ) );
	$user_login = sanitize_user( pmpro_getParam( 'user_login' ) );
	$user_email = sanitize_email( pmpro_getParam( 'user_email' ) );

	if ( ! empty( $user_id ) ) {
		$user = get_userdata( $user_id );
	} elseif ( ! empty( $user_login ) ) {
		$user = get_user_by( 'login', $user_login );
	} elseif ( ! empty( $user_email ) ) {
		$user = get_user_by( 'email', $user_email );
	}

	return $user;
}

/**
 * Serves as a buffer for logging details to text file.
 *
 * @param string $s string to log to log file.
 */
function pmproz_webhook_log( $s ) {
	global $logstr;
	$logstr .= "\t" . $s . "\n";
}

/**
 * Output the log string to the text file and log what details are received.
 * Ensure PMPRO_ZAPIER_DEBUG_LOG is set to true
 */
function pmproz_webhook_exit() {
	global $logstr;

	if ( $logstr ) {
		$logstr = __('Logged On', 'pmpro-zapier' ) . ': ' . date( 'm/d/Y H:i:s' ) . "\n" . $logstr . "\n-------------\n";

		// save to log
		if ( defined( 'PMPRO_ZAPIER_DEBUG_LOG' ) && true === PMPRO_ZAPIER_DEBUG_LOG ) {			
			// Use the PMPro restricted files directory when available (PMPro 3.5+).
			$logfile = PMPRO_ZAPIER_DIR . '/logs/zapier-logs.txt';
			if ( function_exists( 'pmpro_get_restricted_file_path' ) ) {
				$restricted_logfile = pmpro_get_restricted_file_path( 'logs', 'zapier-logs.txt' );
				if ( ! empty( $restricted_logfile ) ) {
					$logfile = $restricted_logfile;
				}
			}

			$loghandle = fopen( $logfile, 'a+' );
			if ( $loghandle ) {
				fwrite( $loghandle, $logstr );
				fclose( $loghandle );
			}
		}
		
		if( defined( 'PMPRO_ZAPIER_DEBUG' ) && PMPRO_ZAPIER_DEBUG !== false ) {
			// output to screen
			if ( current_user_can( 'manage_options' ) ) {
				echo $logstr; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Debug-only log for admins, sent in an application/json response.
			}
			
			// send email
			if ( strpos( PMPRO_ZAPIER_DEBUG, '@' ) ) {
				$log_email = PMPRO_ZAPIER_DEBUG;
			} else {
				$log_email = get_option( 'admin_email' );
			}			
			wp_mail( $log_email, get_option( 'blogname' ) . ' ' . __( 'Zapier Log', 'pmpro-zapier' ), nl2br( $logstr ) );
		}					
	}
	exit;
}
