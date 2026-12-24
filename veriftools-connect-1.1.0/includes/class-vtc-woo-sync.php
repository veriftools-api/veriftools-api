<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class VTC_Woo_Sync {
    
    public function __construct() {
        add_action( 'wp_ajax_vtc_ajax_login', array( $this, 'handle_login' ) );
        add_action( 'wp_ajax_nopriv_vtc_ajax_login', array( $this, 'handle_login' ) );
        
        add_action( 'wp_ajax_vtc_ajax_register', array( $this, 'handle_register' ) );
        add_action( 'wp_ajax_nopriv_vtc_ajax_register', array( $this, 'handle_register' ) );
        
        add_action( 'wp_ajax_vtc_ajax_topup', array( $this, 'handle_topup' ) );
        add_action( 'wp_ajax_nopriv_vtc_ajax_topup', array( $this, 'handle_topup' ) ); 
        
        add_action( 'wp_ajax_vtc_ajax_change_password', array( $this, 'handle_change_password' ) );
        
        add_action( 'woocommerce_before_calculate_totals', array( $this, 'apply_custom_wallet_price' ), 99, 1 );
    }

    private function verify_security() {
        if ( ! isset( $_POST['vtc_nonce'] ) || ! wp_verify_nonce( $_POST['vtc_nonce'], 'vtc_frontend_nonce' ) ) {
            wp_send_json_error( array( 'message' => 'Security token expired. Please refresh the page.' ) ); exit;
        }
    }

    public function handle_login() {
        $this->verify_security();
        $creds = array( 'user_login' => sanitize_user($_POST['log']), 'user_password' => $_POST['pwd'], 'remember' => true );
        $user = wp_signon( $creds, false );
        if ( is_wp_error($user) ) { wp_send_json_error( array('message' => 'Invalid username or password.') ); }
        wp_send_json_success();
    }

    public function handle_register() {
        $this->verify_security();
        $username = sanitize_user($_POST['user_login']);
        $email    = sanitize_email($_POST['user_email']);
        $password = $_POST['user_pass'];
        
        if ( username_exists($username) || email_exists($email) ) { wp_send_json_error( array('message' => 'Username or Email already exists.') ); }
        $user_id = wp_create_user( $username, $password, $email );
        if ( is_wp_error($user_id) ) { wp_send_json_error( array('message' => $user_id->get_error_message()) ); }
        
        wp_set_current_user($user_id); wp_set_auth_cookie($user_id); wp_send_json_success();
    }

    public function handle_topup() {
        $this->verify_security();
        if ( ! is_user_logged_in() ) wp_send_json_error( array('message' => 'auth_required') );
        if ( ! class_exists('WooCommerce') || ! function_exists('get_wallet_rechargeable_product') ) wp_send_json_error( array('message' => 'WooCommerce or TeraWallet is not active.') );
        
        $amount = isset($_POST['amount']) ? floatval($_POST['amount']) : 0;
        if ( $amount <= 0 ) wp_send_json_error( array('message' => 'Invalid amount.') );
        
        $product = get_wallet_rechargeable_product();
        if ( ! $product ) wp_send_json_error( array('message' => 'Wallet product not configured. Please save TeraWallet settings in admin.') );

        if ( is_null( WC()->cart ) ) wc_load_cart();
        WC()->cart->empty_cart();

        $added = WC()->cart->add_to_cart( $product->get_id(), 1, 0, array(), array( 'vtc_deposit_amount' => $amount ) );
        if ( $added ) wp_send_json_success( array('redirect_url' => wc_get_checkout_url()) ); else wp_send_json_error( array('message' => 'Could not add to cart.') );
    }

    public function handle_change_password() {
        $this->verify_security();
        if ( ! is_user_logged_in() ) wp_send_json_error( array('message' => 'Unauthorized.') );
        
        $new_pass = isset($_POST['new_password']) ? $_POST['new_password'] : '';
        if ( empty($new_pass) ) wp_send_json_error( array('message' => 'Password cannot be empty.') );
        
        $user_id = get_current_user_id();
        wp_set_password( $new_pass, $user_id );
        
        $user = get_user_by( 'id', $user_id );
        wp_set_current_user( $user_id, $user->user_login );
        wp_set_auth_cookie( $user_id );
        
        wp_send_json_success( array('message' => 'Password updated successfully!') );
    }

    public function apply_custom_wallet_price( $cart ) {
        if ( is_admin() && ! defined( 'DOING_AJAX' ) ) return;
        foreach ( $cart->get_cart() as $cart_item_key => $cart_item ) {
            if ( isset( $cart_item['vtc_deposit_amount'] ) ) {
                $cart_item['data']->set_price( $cart_item['vtc_deposit_amount'] );
            }
        }
    }
}