<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class VTC_Shortcodes {

    private static $modals_hooked = false;

    public function __construct() {
        add_shortcode( 'veriftools_form', array( $this, 'render_form_shortcode' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_frontend_assets' ) );
    }

    public function enqueue_frontend_assets() {
        wp_register_style( 'vtc-frontend-style', VTC_PLUGIN_URL . 'assets/css/vtc-frontend.css', array(), time() );
        wp_register_script( 'vtc-frontend-js', VTC_PLUGIN_URL . 'assets/js/vtc-frontend.js', array(), time(), true );
        wp_localize_script( 'vtc-frontend-js', 'vtc_ajax', array( 'url' => admin_url( 'admin-ajax.php' ), 'nonce' => wp_create_nonce( 'vtc_frontend_nonce' ), 'is_logged_in' => is_user_logged_in() ));
    }

    private function init_modals() {
        if ( ! self::$modals_hooked ) {
            add_action( 'wp_footer', array( $this, 'render_global_modals' ) );
            self::$modals_hooked = true;
        }
    }

    public function render_form_shortcode( $atts ) {
        $api_key = get_option( 'vtc_api_key' );
        if ( empty( $api_key ) ) return '<div class="vtc-alert vtc-alert-warning">⚠️ <strong>VerifTools Connect:</strong> API Key not configured.</div>';

        $atts = shortcode_atts( array( 'id' => 0, 'price' => '10' ), $atts, 'veriftools_form' );
        $template_id  = intval( $atts['id'] );
        $resell_price = floatval( $atts['price'] );

        if ( ! $template_id ) return '<div class="vtc-alert vtc-alert-danger">❌ Template ID is missing.</div>';

        $response = wp_remote_get( VTC_API_BASE_URL . '/template/' . $template_id, array( 'timeout' => 15 ) );
        if ( is_wp_error( $response ) || wp_remote_retrieve_response_code( $response ) !== 200 ) return '<div class="vtc-alert vtc-alert-danger">❌ Failed to fetch template from Engine.</div>';

        $template_data = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! $template_data || isset($template_data['error']) ) return '<div class="vtc-alert vtc-alert-danger">❌ Invalid template data received.</div>';

        $template_data_json = wp_json_encode( $template_data );

        $is_logged_in = is_user_logged_in();
        $balance = 0.00;
        $history = array();
        
        if ( $is_logged_in ) {
            if ( function_exists('woo_wallet') ) $balance = woo_wallet()->wallet->get_wallet_balance( get_current_user_id(), 'edit' );
            $history = get_user_meta(get_current_user_id(), 'vtc_purchase_history', true);
            if ( ! is_array($history) ) $history = array();
        }

        wp_enqueue_style( 'vtc-frontend-style' );
        wp_enqueue_script( 'vtc-frontend-js' );
        $this->init_modals();

        ob_start();
        ?>
        <div class="vtc-widget-container" data-id="<?php echo esc_attr($template_id); ?>" data-price="<?php echo esc_attr($resell_price); ?>" data-config='<?php echo esc_attr($template_data_json); ?>' dir="ltr">
            
            <div class="vtc-header-card">
                <div class="vtc-header-info">
                    <h3 class="vtc-title"><?php echo esc_html($template_data['title']); ?></h3>
                    <span class="vtc-price-badge">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><path d="M20.59 13.41l-7.17 7.17a2 2 0 0 1-2.83 0L2 12V2h10l8.59 8.59a2 2 0 0 1 0 2.82z"></path><line x1="7" y1="7" x2="7.01" y2="7"></line></svg>
                        Price: $<?php echo number_format($resell_price, 2); ?>
                    </span>
                </div>
                <div class="vtc-wallet-box">
                    <?php if ( $is_logged_in ) : ?>
                        <button type="button" class="vtc-btn vtc-btn-outline vtc-btn-sm vtc-trigger-dashboard" style="margin-right:15px;">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:6px;"><rect x="3" y="3" width="7" height="9"></rect><rect x="14" y="3" width="7" height="5"></rect><rect x="14" y="12" width="7" height="9"></rect><rect x="3" y="16" width="7" height="5"></rect></svg>
                            Dashboard
                        </button>
                        <div class="vtc-balance-wrapper">
                            <span class="vtc-balance-label">Your Balance</span>
                            <span class="vtc-balance-amount">$<span class="vtc-balance-val"><?php echo number_format($balance, 2); ?></span></span>
                        </div>
                        <button type="button" class="vtc-btn vtc-btn-primary vtc-trigger-topup">Top up</button>
                    <?php else : ?>
                        <div class="vtc-balance-wrapper">
                            <span class="vtc-balance-label">Secure Access</span>
                            <span class="vtc-balance-amount" style="color:#7e8299; font-size:14px;">Sign in to purchase</span>
                        </div>
                        <button type="button" class="vtc-btn vtc-btn-primary vtc-trigger-login">Login / Register</button>
                    <?php endif; ?>
                </div>
            </div>

            <div class="vtc-generator-view">
                <div class="vtc-grid-layout">
                    <div class="vtc-form-column">
                        <form class="vtc-dynamic-form" id="vtc-dynamic-form-<?php echo esc_attr($template_id); ?>">
                            <div class="vtc-fields-container"></div>
                            <button type="submit" class="vtc-btn vtc-btn-dark vtc-btn-full vtc-btn-lg" style="margin-top: 15px;">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px;"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                                Generate Free Preview
                            </button>
                        </form>
                    </div>

                    <div class="vtc-preview-column">
                        <div class="vtc-preview-box">
                            <?php if ( ! empty($template_data['featured_image_url']) ) : ?>
                                <img src="<?php echo esc_url($template_data['featured_image_url']); ?>" class="vtc-result-img">
                            <?php else: ?>
                                <div class="vtc-empty-state">
                                    <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:15px;"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                                    No Preview Available
                                </div>
                                <img src="" class="vtc-result-img" style="display:none;">
                            <?php endif; ?>
                            
                            <div class="vtc-loader-overlay" style="display:none;">
                                <div class="vtc-spinner"></div>
                                <span class="vtc-loader-text">AI is processing...</span>
                            </div>
                        </div>
                        
                        <div class="vtc-action-buttons" style="display:none; margin-top: 20px;">
                            <button type="button" class="vtc-btn vtc-btn-success vtc-btn-full vtc-btn-purchase vtc-btn-lg" style="display:none; margin-bottom:12px;">
                                <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:8px;"><rect x="1" y="4" width="22" height="16" rx="2" ry="2"></rect><line x1="1" y1="10" x2="23" y2="10"></line></svg>
                                Purchase High-Res ($<?php echo number_format($resell_price, 2); ?>)
                            </button>
                            <a href="#" download="Preview.png" class="vtc-btn vtc-btn-outline vtc-btn-full vtc-btn-download vtc-btn-lg">
                                ⬇️ Download Watermarked Preview
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <?php if ( $is_logged_in ) : ?>
            <div class="vtc-dashboard-view" style="display:none;">
                <div class="vtc-dash-header-inline" style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 25px; padding-bottom: 20px; border-bottom: 1px solid #e2e8f0;">
                    <div>
                        <h2 style="margin:0; font-size:22px; color:#0f172a; font-weight:800;">User Dashboard</h2>
                        <p style="margin:5px 0 0 0; color:#64748b; font-size:14px;">Manage your documents and account settings.</p>
                    </div>
                    <button type="button" class="vtc-btn vtc-btn-outline vtc-btn-sm vtc-trigger-generator">
                        <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:6px;"><line x1="19" y1="12" x2="5" y2="12"></line><polyline points="12 19 5 12 12 5"></polyline></svg>
                        Back to Generator
                    </button>
                </div>

                <div class="vtc-dash-tabs">
                    <button type="button" class="vtc-dash-tab-btn active" data-target="vtc-pane-docs">My Documents</button>
                    <button type="button" class="vtc-dash-tab-btn" data-target="vtc-pane-settings">Account Settings</button>
                </div>

                <div class="vtc-dash-content">
                    <div class="vtc-dash-pane vtc-pane-docs active">
                        <?php if ( empty($history) ) : ?>
                            <div class="vtc-empty-state" style="padding: 40px 0; border: 2px dashed #e2e8f0; border-radius: 12px; background:#f8fafc;">
                                <svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="#cbd5e1" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-bottom:15px;"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline><line x1="16" y1="13" x2="8" y2="13"></line><line x1="16" y1="17" x2="8" y2="17"></line><polyline points="10 9 9 9 8 9"></polyline></svg>
                                <p style="margin:0; font-size:15px; color:#64748b; font-weight:600;">You haven't purchased any documents yet.</p>
                            </div>
                        <?php else: ?>
                            <div class="vtc-history-grid">
                                <?php foreach($history as $item): ?>
                                    <div class="vtc-history-card">
                                        <div class="vtc-history-icon">
                                            <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="#3b82f6" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect><circle cx="8.5" cy="8.5" r="1.5"></circle><polyline points="21 15 16 10 5 21"></polyline></svg>
                                        </div>
                                        <div class="vtc-history-info">
                                            <strong class="vtc-history-title"><?php echo esc_html($item['title']); ?></strong>
                                            <span class="vtc-history-time"><?php echo esc_html($item['time']); ?></span>
                                        </div>
                                        <a href="<?php echo esc_url($item['image_url']); ?>" download class="vtc-btn vtc-btn-outline vtc-btn-sm">⬇️ Download</a>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>

                    <div class="vtc-dash-pane vtc-pane-settings" style="display:none;">
                        <div style="max-width: 400px; background:#f8fafc; padding:25px; border-radius:12px; border:1px solid #e2e8f0;">
                            <h3 style="margin-top:0; color:#0f172a; margin-bottom: 20px; font-size:18px;">Change Password</h3>
                            <form class="vtc-change-password-form">
                                <div class="vtc-form-group">
                                    <label>New Password</label>
                                    <input type="password" name="new_password" required class="vtc-form-control" placeholder="Enter new password">
                                </div>
                                <button type="submit" class="vtc-btn vtc-btn-dark vtc-btn-full">Update Password</button>
                                <div class="vtc-pwd-msg" style="margin-top:15px; font-weight:600; font-size:14px; display:none; padding:12px; border-radius:8px;"></div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_global_modals() {
        ?>
        <div id="vtc-modal-auth" class="vtc-modal-overlay" style="display:none;">
            <div class="vtc-modal-card">
                <button type="button" class="vtc-modal-close-icon vtc-close-modal">&times;</button>
                <div class="vtc-modal-tabs">
                    <button type="button" class="vtc-modal-tab-btn active" data-target="vtc-ajax-login-form">Login</button>
                    <button type="button" class="vtc-modal-tab-btn" data-target="vtc-ajax-register-form">Register</button>
                </div>
                <div id="vtc-auth-error-msg" class="vtc-alert vtc-alert-danger" style="display:none; margin-bottom:20px; font-weight:600;"></div>
                
                <form id="vtc-ajax-login-form" class="vtc-tab-content">
                    <div class="vtc-form-group"><input type="text" name="log" placeholder="Username or Email" required class="vtc-form-control"></div>
                    <div class="vtc-form-group"><input type="password" name="pwd" placeholder="Password" required class="vtc-form-control"></div>
                    <button type="submit" class="vtc-btn vtc-btn-dark vtc-btn-full vtc-btn-lg">Sign In</button>
                </form>
                
                <form id="vtc-ajax-register-form" class="vtc-tab-content" style="display:none;">
                    <div class="vtc-form-group"><input type="text" name="user_login" placeholder="Username" required class="vtc-form-control"></div>
                    <div class="vtc-form-group"><input type="email" name="user_email" placeholder="Email Address" required class="vtc-form-control"></div>
                    <div class="vtc-form-group"><input type="password" name="user_pass" placeholder="Password" required class="vtc-form-control"></div>
                    <button type="submit" class="vtc-btn vtc-btn-dark vtc-btn-full vtc-btn-lg">Create Account</button>
                </form>
            </div>
        </div>

        <div id="vtc-modal-topup" class="vtc-modal-overlay" style="display:none;">
            <div class="vtc-modal-card">
                <button type="button" class="vtc-modal-close-icon vtc-close-modal">&times;</button>
                <h3 class="vtc-modal-title">Add Funds</h3>
                <p class="vtc-modal-subtitle">Securely top up your balance to generate high-resolution documents.</p>
                <form id="vtc-ajax-topup-form">
                    <div class="vtc-form-group"><input type="number" name="amount" min="1" step="any" placeholder="Enter Amount ($)" required class="vtc-form-control vtc-input-lg"></div>
                    <button type="submit" class="vtc-btn vtc-btn-success vtc-btn-full vtc-btn-lg">Proceed to Secure Payment</button>
                </form>
            </div>
        </div>
        <?php
    }
}