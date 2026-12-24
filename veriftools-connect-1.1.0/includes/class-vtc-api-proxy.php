<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class VTC_API_Proxy {
    
    public function __construct() {
        add_action( 'wp_ajax_vtc_proxy_generate', array( $this, 'proxy_generate' ) );
        add_action( 'wp_ajax_nopriv_vtc_proxy_generate', array( $this, 'proxy_generate' ) );

        add_action( 'wp_ajax_vtc_proxy_status', array( $this, 'proxy_status' ) );
        add_action( 'wp_ajax_nopriv_vtc_proxy_status', array( $this, 'proxy_status' ) );
    }

    private function get_api_key() {
        $api_key = get_option( 'vtc_api_key' );
        if ( empty( $api_key ) ) { wp_send_json_error( array( 'error' => 'API Key is not configured.' ), 401 ); exit; }
        return $api_key;
    }

    private function verify_security() {
        if ( ! isset( $_POST['vtc_nonce'] ) || ! wp_verify_nonce( $_POST['vtc_nonce'], 'vtc_frontend_nonce' ) ) {
            wp_send_json_error( array( 'error' => 'Security token expired.' ), 403 ); exit;
        }
    }

    public function proxy_generate() {
        $this->verify_security();
        $api_key = $this->get_api_key();
        
        $template_id  = isset( $_POST['template_id'] ) ? intval( $_POST['template_id'] ) : 0;
        $request_mode = isset( $_POST['request_mode'] ) ? sanitize_text_field( $_POST['request_mode'] ) : 'preview';
        $output_style = isset( $_POST['output_style'] ) ? sanitize_text_field( $_POST['output_style'] ) : 'scanned';
        $scene_bg_url = isset( $_POST['scene_bg_url'] ) ? esc_url_raw( $_POST['scene_bg_url'] ) : '';
        $resell_price = isset( $_POST['resell_price'] ) ? floatval( $_POST['resell_price'] ) : 0;
        
        $raw_data = isset( $_POST['payload_data'] ) ? stripslashes($_POST['payload_data']) : '{}';
        $payload_data = json_decode( $raw_data, true );

        if( ! $template_id ) wp_send_json_error( array( 'error' => 'Invalid Template ID.' ), 400 );

        if ( $request_mode === 'final' ) {
            if ( ! is_user_logged_in() ) wp_send_json_error( array( 'error' => 'auth_required' ), 401 );
            if ( ! function_exists('woo_wallet') ) wp_send_json_error( array( 'error' => 'Wallet system is not active on this site.' ), 500 );

            $user_id = get_current_user_id();
            $balance = woo_wallet()->wallet->get_wallet_balance( $user_id, 'edit' );
            
            if ( $balance < $resell_price ) wp_send_json_error( array( 'error' => 'insufficient_funds' ), 402 );

            add_filter( 'woo_wallet_send_email_notification', '__return_false' );
            woo_wallet()->wallet->debit( $user_id, $resell_price, 'Document Purchase: Template #' . $template_id );
            remove_filter( 'woo_wallet_send_email_notification', '__return_false' );
        }

        $api_payload = array(
            'api_key'      => $api_key, 
            'template_id'  => $template_id,
            'request_mode' => $request_mode,
            'output_style' => $output_style,
            'source'       => 'vtc_wp_plugin', 
            'data'         => is_array($payload_data) ? $payload_data : array()
        );

        if ( ! empty( $scene_bg_url ) ) $api_payload['scene_bg_url'] = $scene_bg_url;

        $response = wp_remote_post( VTC_API_BASE_URL . '/generate', array(
            'headers' => array( 'Content-Type' => 'application/json' ),
            'body'    => wp_json_encode( $api_payload ),
            'timeout' => 20
        ));

        if ( is_wp_error( $response ) ) {
            if ( $request_mode === 'final' && $resell_price > 0 ) woo_wallet()->wallet->credit( get_current_user_id(), $resell_price, 'Refund: Engine connection lost.' );
            wp_send_json_error( array( 'error' => 'Connection to VerifTools API failed.' ), 503 );
        }

        $status_code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        $body_decoded = json_decode($body, true);

        if ( $request_mode === 'final' && $resell_price > 0 && ($status_code !== 200 || isset($body_decoded['error'])) ) {
            woo_wallet()->wallet->credit( get_current_user_id(), $resell_price, 'Refund: Processing failed at the main engine.' );
        }
        
        status_header( $status_code ); header( 'Content-Type: application/json' ); echo $body; wp_die();
    }

    public function proxy_status() {
        $this->verify_security();
        
        if ( function_exists('ini_set') ) {
            @ini_set( 'memory_limit', '512M' );
        }
        
        $api_key = $this->get_api_key();
        
        $task_id = isset( $_POST['task_id'] ) ? sanitize_text_field( $_POST['task_id'] ) : '';
        $template_id = isset( $_POST['template_id'] ) ? intval( $_POST['template_id'] ) : 0;
        $template_title = isset( $_POST['template_title'] ) ? sanitize_text_field( $_POST['template_title'] ) : 'Document #' . $template_id;

        $api_payload = array( 'api_key' => $api_key, 'task_id' => $task_id, 'template_id' => $template_id );
        
        $response = wp_remote_post( VTC_API_BASE_URL . '/task-status', array(
            'headers' => array( 'Content-Type' => 'application/json' ), 'body' => wp_json_encode( $api_payload ), 'timeout' => 120
        ));
        
        if ( is_wp_error( $response ) ) wp_send_json_error( array( 'error' => 'Connection failed or timeout.' ), 503 );
        
        $status_code = wp_remote_retrieve_response_code( $response );
        $body = wp_remote_retrieve_body( $response );
        
        if ( $status_code === 200 ) {
            $data = json_decode($body, true);
            
            unset($body);
            
            if ( isset($data['status']) && $data['status'] === 'success' ) {
                $is_preview = isset($data['data']['is_preview']) ? (bool)$data['data']['is_preview'] : true;
                
                if ( ! $is_preview && is_user_logged_in() ) {
                    $user_id = get_current_user_id();
                    $transient_key = 'vtc_saved_task_' . $task_id;
                    
                    if ( ! get_transient($transient_key) ) {
                        $history = get_user_meta($user_id, 'vtc_purchase_history', true);
                        if ( ! is_array($history) ) $history = array();
                        
                        $upload_dir = wp_upload_dir();
                        $vt_dir = $upload_dir['basedir'] . '/vtc_history';
                        if (!file_exists($vt_dir)) wp_mkdir_p($vt_dir);
                        
                        $file_ext = isset($data['data']['file_ext']) ? $data['data']['file_ext'] : 'png';
                        $filename = 'doc_' . $user_id . '_' . time() . '_' . wp_generate_password(6, false) . '.' . $file_ext;
                        $filepath = $vt_dir . '/' . $filename;
                        $file_url = $upload_dir['baseurl'] . '/vtc_history/' . $filename;
                        
                        file_put_contents($filepath, base64_decode($data['data']['image_base64']));
                        
                        $data['data']['image_base64'] = ''; 
                        
                        array_unshift($history, array(
                            'template_id' => $template_id,
                            'title'       => $template_title,
                            'time'        => current_time('Y-m-d H:i'),
                            'image_url'   => $file_url,
                            'file_ext'    => $file_ext 
                        ));
                        
                        $history = array_slice($history, 0, 50); 
                        update_user_meta($user_id, 'vtc_purchase_history', $history);
                        set_transient($transient_key, true, 24 * HOUR_IN_SECONDS);
                        
                        $data['data']['image_base64'] = base64_encode(file_get_contents($filepath));
                    }
                }
            }
            
            status_header( $status_code ); 
            header( 'Content-Type: application/json' );
            echo wp_json_encode($data); 
            wp_die();
        }

        status_header( $status_code ); 
        header( 'Content-Type: application/json' );
        echo $body; 
        wp_die();
    }
}