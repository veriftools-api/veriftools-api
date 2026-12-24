<?php
if ( ! defined( 'ABSPATH' ) ) exit;

class VTC_Settings {
    public function __construct() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    public function add_admin_menu() {
        add_menu_page(
            'VerifTools Connect',
            'VerifTools',
            'manage_options',
            'vtc-settings',
            array( $this, 'render_settings_page' ),
            'dashicons-superhero',
            80
        );
    }

    public function register_settings() {
        register_setting( 'vtc_options_group', 'vtc_api_key', 'sanitize_text_field' );
    }

    public function render_settings_page() {
        if ( ! current_user_can( 'manage_options' ) ) return;
        
        $api_key = get_option( 'vtc_api_key', '' );
        ?>
        <div class="wrap" style="max-width: 800px; font-family: sans-serif; margin-top: 20px;">
            <div style="background: #1e1e2d; padding: 25px 30px; border-radius: 12px; color: #fff; margin-bottom: 25px; display: flex; align-items: center; justify-content: space-between; box-shadow: 0 10px 30px rgba(0,0,0,0.1);">
                <div>
                    <h1 style="color: #d49a2a; margin: 0 0 8px 0; font-size: 26px;">🚀 VerifTools Connect</h1>
                    <p style="margin: 0; color: #a1a5b7; font-size: 15px;">Securely bridge your WordPress site to the VerifTools AI Engine.</p>
                </div>
            </div>

            <div style="background: #fff; padding: 35px; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.03);">
                <form method="post" action="options.php">
                    <?php settings_fields( 'vtc_options_group' ); ?>
                    
                    <h2 style="margin-top: 0; color: #1e1e2d; border-bottom: 1px solid #edf0f5; padding-bottom: 15px;">API Authentication</h2>
                    <p style="color: #7e8299; font-size: 15px; margin-bottom: 25px;">Enter your VerifTools API Key to authenticate your server requests. This key will be stored securely in your database and will <strong>never</strong> be exposed to frontend visitors.</p>
                    
                    <table class="form-table">
                        <tr valign="top">
                            <th scope="row" style="color: #3f4254; font-weight: bold; font-size: 15px;"><label for="vtc_api_key">Secret API Key</label></th>
                            <td>
                                <input type="password" id="vtc_api_key" name="vtc_api_key" value="<?php echo esc_attr( $api_key ); ?>" placeholder="live_sk_..." style="width: 100%; max-width: 450px; padding: 12px; border-radius: 6px; border: 1px solid #ccc; font-family: monospace; font-size: 15px;" />
                            </td>
                        </tr>
                    </table>
                    
                    <div style="margin-top: 30px;">
                        <?php submit_button( 'Save Integration', 'primary', 'submit', false, array('style' => 'background:#d49a2a; border-color:#d49a2a; color:#fff; font-weight:bold; padding: 8px 25px; font-size: 15px; border-radius: 6px;') ); ?>
                    </div>
                </form>

                <?php if ( ! empty( $api_key ) ) : ?>
                    <div style="margin-top: 35px; background: #e8fff3; border-left: 4px solid #50cd89; padding: 18px 20px; border-radius: 6px; color: #187c44; font-size: 15px;">
                        <strong>✅ Connection Secured:</strong> Your API key is saved safely. The Proxy Engine is actively protecting your credentials.
                    </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }
}