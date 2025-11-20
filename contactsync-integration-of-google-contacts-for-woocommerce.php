<?php
/*
Plugin Name: ContactSync : Integration of Google Contacts for WooCommerce
Requires Plugins: woocommerce
Description: A plugin to sync WooCommerce Contacts with Google Contacts using OAuth 2.0.
Version: 1.0.4
Requires at least: 6.2
Tested up to: 6.8.1
Contributors: weboccults, pratiweb, ronak3899, ashok251
License:        GPL v2 or later
License URI:    http://www.gnu.org/licenses/gpl-2.0.txt
Author:         WebOccult Technologies Pvt Ltd
Author URI:     https://www.weboccult.com
Text Domain:    contactsync-integration-of-google-contacts-for-woocommerce
Domain Path:    /languages
*/

// Exit if accessed directly
if (!defined('ABSPATH')) exit;

if (!defined('CONTACTSYNC_OPTION_GOOGLE_CLIENT_ID')) {
    define('CONTACTSYNC_OPTION_GOOGLE_CLIENT_ID', 'contactsync_google_client_id');
}
if (!defined('CONTACTSYNC_OPTION_GOOGLE_CLIENT_SECRET')) {
    define('CONTACTSYNC_OPTION_GOOGLE_CLIENT_SECRET', 'contactsync_google_client_secret');
}

// Add settings page
if (!function_exists('contactsync_add_settings_page')) {
    function contactsync_add_settings_page()
    {
        $svg = plugin_dir_url(__FILE__) . 'assets/images/contactsync.svg';
        add_menu_page(
            'Google Contacts',
            'Google Contacts',
            'manage_options',
            'contactsync-main-menu',
            'contactsync_render_main_page',
            $svg,
            30
        );

        add_submenu_page(
            'contactsync-main-menu',
            'Authentication Settings',
            'Authentication',
            'manage_options',
            'contactsync-auth-settings',
            'contactsync_render_auth_settings_page'
        );

        add_submenu_page(
            'contactsync-main-menu',
            'Setup Guide',
            'Setup Guide',
            'manage_options',
            'contactsync-guide',
            'contactsync_render_guide_page'
        );
    }
    add_action('admin_menu', 'contactsync_add_settings_page');
}

// Enqueue CSS and JS files
if (!function_exists('contactsync_enqueue_styles')) {
    function contactsync_enqueue_styles()
    {
        wp_enqueue_script('contactsync_script', plugin_dir_url(__FILE__) . 'assets/js/contactsync-script.js', array('jquery'), '1.0.0', true);
        wp_enqueue_style('contactsync_styles', plugin_dir_url(__FILE__) . 'assets/css/contactsync-styles.css', array(), '1.0.0');
        wp_localize_script('contactsync_script', 'contactsync_ajax', array(
            'cron_running' => get_option('contactsync_cron_processing', false) ? 'yes' : 'no',
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('contactsync_order_nonce')
        ));
    }
    add_action('admin_enqueue_scripts', 'contactsync_enqueue_styles');
}

// Render main page
if (!function_exists('contactsync_render_main_page')) {
    function contactsync_render_main_page()
    {
        $access_token = get_option('contactsync_access_token');
        if (!$access_token) {
            wp_redirect(admin_url('admin.php?page=contactsync-auth-settings'));
            exit;
        }
?>
        <div class="contactsync_main_container">
            <h1><?php esc_html_e('Google Contacts Saved List', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></h1>
            <?php
            global $wpdb;
            $table_name = $wpdb->prefix . 'contactsync_contacts';
            $contacts_count = $wpdb->get_var($wpdb->prepare("SELECT COUNT(*) FROM %i", $table_name)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery 
            $records_per_page = 100;
            $max_pages = ceil($contacts_count / $records_per_page);
            $nonce = wp_create_nonce('contactsync_load_more_nonce');

            if ($max_pages > 1) {

                $current_page = 1;

                if ( isset($_POST['page'], $_POST['contactsync_load_more_nonce'] ) ) {
                    if( wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['contactsync_load_more_nonce'])), 'contactsync_load_more_nonce')) {
                        $current_page = max( 1, intval( wp_unslash( $_POST['page'] ) ) );
                    }
                }

                $offset = max(0, ($current_page - 1) * $records_per_page);
                $contacts = $wpdb->get_results($wpdb->prepare("SELECT * FROM %i ORDER BY id DESC LIMIT %d, %d", $table_name, $offset, $records_per_page)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery 
            } else {
                $contacts = $wpdb->get_results($wpdb->prepare("SELECT * FROM %i ORDER BY id DESC", $table_name)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery 
            }

            if ($contacts) {
            ?>
                <div class="contactsync_contacts_container">
                    <table class="contactsync_contacts_table display">
                        <thead>
                            <tr>
                                <th><?php esc_html_e('Name', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></th>
                                <th><?php esc_html_e('Email', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></th>
                                <th><?php esc_html_e('Phone', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></th>
                                <th><?php esc_html_e('Status', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            foreach ($contacts as $contact) {
                            ?>
                                <tr>
                                    <td><?php echo esc_html($contact->first_name . ' ' . $contact->last_name); ?></td>
                                    <td><?php echo esc_html($contact->email); ?></td>
                                    <td><?php echo esc_html($contact->phone); ?></td>
                                    <td><?php echo esc_html($contact->status); ?></td>
                                </tr>
                            <?php
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
                <?php if ($max_pages > 1) { ?>
                    <div class="contactsync_load_more_container">
                        <button id="contactsync_load_more_button" class="contactsync_load_more_button" data-records-per-page="<?php echo esc_attr($records_per_page); ?>" data-current-page="<?php echo esc_attr($current_page); ?>" data-max-pages="<?php echo esc_attr($max_pages); ?>" data-nonce="<?php echo esc_attr($nonce); ?>">
                            <?php esc_html_e('Load More', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?>
                        </button>
                    </div>
                <?php } ?>
            <?php
            } else {
                echo '<p class="contactsync_error">' . esc_html__("No contacts found.", 'contactsync-integration-of-google-contacts-for-woocommerce') . '</p>';
            }
            ?>
            <div class="contactsync_sync_btn">
                <p><?php esc_html_e('Click on sync contacts button to create contacts from all orders.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></p>
                <button id="contactsync_sync_button" class="contactsync_sync_button"><?php esc_html_e('Sync Contacts', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></button>
            </div>
        </div>
    <?php
    }
}

// Render authentication page
if (!function_exists('contactsync_render_auth_settings_page')) {
    function contactsync_render_auth_settings_page()
    {
        if (isset($_POST['submit'])) {
            // Verify nonce
            if (!isset($_POST['contactsync_auth_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['contactsync_auth_nonce'])), 'contactsync_auth_action')) {
                wp_die('Security check failed.');
            }

            // Validate and sanitize input
            $contactsync_google_client_id = isset($_POST['contactsync_google_client_id']) ? sanitize_text_field(wp_unslash($_POST['contactsync_google_client_id'])) : '';
            $contactsync_google_client_secret = isset($_POST['contactsync_google_client_secret']) ? sanitize_text_field(wp_unslash($_POST['contactsync_google_client_secret'])) : '';

            // Update options
            update_option(CONTACTSYNC_OPTION_GOOGLE_CLIENT_ID, $contactsync_google_client_id);
            update_option(CONTACTSYNC_OPTION_GOOGLE_CLIENT_SECRET, $contactsync_google_client_secret);

            // Redirect to authentication URL
            $auth_url = contactsync_get_google_auth_url();
            wp_redirect($auth_url);
            exit;
        }

        if (isset($_POST['save'])) {
            // Verify nonce
            if (!isset($_POST['contactsync_auth_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['contactsync_auth_nonce'])), 'contactsync_auth_action')) {
                wp_die('Security check failed.');
            }

            // Validate and sanitize input
            $contactsync_google_client_id = isset($_POST['contactsync_google_client_id']) ? sanitize_text_field(wp_unslash($_POST['contactsync_google_client_id'])) : '';
            $contactsync_google_client_secret = isset($_POST['contactsync_google_client_secret']) ? sanitize_text_field(wp_unslash($_POST['contactsync_google_client_secret'])) : '';


            $current_client_id = get_option(CONTACTSYNC_OPTION_GOOGLE_CLIENT_ID);
            $current_client_secret = get_option(CONTACTSYNC_OPTION_GOOGLE_CLIENT_SECRET);

            if ($contactsync_google_client_id !== $current_client_id || $contactsync_google_client_secret !== $current_client_secret) {
                // Update options
                update_option(CONTACTSYNC_OPTION_GOOGLE_CLIENT_ID, $contactsync_google_client_id);
                update_option(CONTACTSYNC_OPTION_GOOGLE_CLIENT_SECRET, $contactsync_google_client_secret);

                // Disconnect if credentials have changed
                contactsync_disconnect();
                set_transient('contactsync_auth_notice', esc_html__('Credentials updated. Please authenticate again.', 'contactsync-integration-of-google-contacts-for-woocommerce'), 5);

                // Redirect to refresh the page
                wp_redirect(admin_url('admin.php?page=contactsync-auth-settings'));
                exit;
            } else {
                $access_token = get_option('contactsync_access_token');
                if ($access_token) {
                    set_transient('contactsync_auth_notice', esc_html__('Credentials saved successfully.', 'contactsync-integration-of-google-contacts-for-woocommerce'), 5);
                } else {
                    set_transient('contactsync_auth_notice', esc_html__('Credentials saved successfully. Please authenticate again.', 'contactsync-integration-of-google-contacts-for-woocommerce'), 5);
                }
            }
        }

        $access_token = get_option('contactsync_access_token');
        $button_text = ($access_token) ? __('Change Account', 'contactsync-integration-of-google-contacts-for-woocommerce') : __('Authenticate', 'contactsync-integration-of-google-contacts-for-woocommerce');

        // Handle disconnect
        if (isset($_POST['disconnect'])) {
            // Verify nonce
            if (!isset($_POST['contactsync_auth_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['contactsync_auth_nonce'])), 'contactsync_auth_action')) {
                wp_die('Security check failed.');
            }

            contactsync_disconnect();
            set_transient('contactsync_auth_notice', esc_html__('Disconnected from Google successfully!', 'contactsync-integration-of-google-contacts-for-woocommerce'), 5);
            wp_redirect(admin_url('admin.php?page=contactsync-auth-settings'));
            exit();
        }

        // Check if code is returned from Google
        if (isset($_GET['code'])) {
            $code = sanitize_text_field(wp_unslash($_GET['code']));
            $token_data = contactsync_exchange_code_for_token($code);
            if ($token_data && isset($token_data['access_token'])) {
                $access_token = $token_data['access_token'];
                $refresh_token = $token_data['refresh_token'];
                $expires_in = time() + $token_data['expires_in'];
                update_option('contactsync_access_token', $access_token);
                update_option('contactsync_refresh_token', $refresh_token);
                update_option('contactsync_token_expires_in', $expires_in);

                $user_info = contactsync_get_user_info($access_token);
                if ($user_info) {
                    update_option('contactsync_user_email', $user_info['email']);
                    update_option('contactsync_user_display_name', $user_info['name']);
                }

                // Set a transient notice message
                set_transient('contactsync_auth_notice', esc_html__('Authentication successful!', 'contactsync-integration-of-google-contacts-for-woocommerce'), 5);

                // Redirect to a different URL to remove the code parameter
                wp_redirect(admin_url('admin.php?page=contactsync-auth-settings'));
                exit();
            } else {
                // Show error message
                set_transient('contactsync_auth_notice', esc_html__('Failed to authenticate. Please try again.', 'contactsync-integration-of-google-contacts-for-woocommerce'), 5);
            }
        }

        // Check for and display the transient notice message
        $auth_notice = get_transient('contactsync_auth_notice');
        if ($auth_notice) {
            echo '<div class="notice notice-success is-dismissible"><p>' . esc_html($auth_notice) . '</p></div>';
            delete_transient('contactsync_auth_notice');
        }

        // Display authentication form
    ?>
        <div class="contactsync_settings_form">
            <div class="contactsync_settings_form_wrapper">
                <div class="contactsync_form_title">
                    <h1><?php esc_html_e('Authenticate with Google', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></h1>
                </div>
                <div class="contactsync_settings_form_inner">
                    <form method="post" action="">
                        <?php wp_nonce_field('contactsync_auth_action', 'contactsync_auth_nonce'); ?>
                        <div class="contactsync_form_group">
                            <label for="contactsync_google_client_id"><?php esc_html_e('Google Client ID', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></label>
                            <input type="text" id="contactsync_google_client_id" name="contactsync_google_client_id" value="<?php echo esc_attr(get_option(CONTACTSYNC_OPTION_GOOGLE_CLIENT_ID)); ?>" required>
                        </div>
                        <div class="contactsync_form_group">
                            <label for="contactsync_google_client_secret"><?php esc_html_e('Google Client Secret', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></label>
                            <input type="password" id="contactsync_google_client_secret" name="contactsync_google_client_secret" value="<?php echo esc_attr(get_option(CONTACTSYNC_OPTION_GOOGLE_CLIENT_SECRET)); ?>" required>
                        </div>
                        <div class="contactsync_form_group buttons">
                            <input type="submit" name="save" value="<?php esc_attr_e('Save', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?>">
                        </div>
                        <?php if (get_option('contactsync_user_email') && get_option('contactsync_user_display_name')) : ?>
                            <div class="contactsync_user_info">
                                <h2><?php esc_html_e('Authenticated User', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></h2>
                                <p><?php
                                    /* translators: %s: Display Name */
                                    printf(esc_html__('Display Name: %s', 'contactsync-integration-of-google-contacts-for-woocommerce'), esc_html(get_option('contactsync_user_display_name')));
                                    ?></p>
                                <p><?php
                                    /* translators: %s: Email */
                                    printf(esc_html__('Email: %s', 'contactsync-integration-of-google-contacts-for-woocommerce'), esc_html(get_option('contactsync_user_email')));
                                    ?></p>

                                <p><?php esc_html_e('All the customer\'s contacts will be saved on above email account.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></p>
                            </div>
                        <?php endif; ?>
                        <div class="contactsync_form_group buttons">
                            <?php if ($access_token) : ?>
                                <input type="submit" name="submit" value="<?php echo esc_attr($button_text); ?>">
                                <input type="submit" name="disconnect" value="<?php esc_attr_e('Disconnect', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?>">
                            <?php elseif (get_option(CONTACTSYNC_OPTION_GOOGLE_CLIENT_ID) && get_option(CONTACTSYNC_OPTION_GOOGLE_CLIENT_SECRET)) : ?>
                                <input type="submit" name="submit" value="<?php esc_attr_e('Authenticate', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?>">
                            <?php endif; ?>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php
    }
}

// Render guide page
if (!function_exists('contactsync_render_guide_page')) {
    function contactsync_render_guide_page()
    {
    ?>
        <div class="contactsync_guide_container">
            <div class="contactsync_guide_heading">
                <h1><?php esc_html_e('Google Contacts Setup Guide', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></h1>

                <h2><?php esc_html_e('Step-by-Step Process to Get Google People API Credentials', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></h2>
            </div>
            <div class="contactsync_guide_steps">
                <h3><?php esc_html_e('Step 1: Create a Google Cloud Project', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></h3>
                <ol>
                    <li><?php esc_html_e('Go to the', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <a href="https://console.cloud.google.com/home/dashboard" target="_blank"><?php esc_html_e('Google Cloud Console', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></a>.</li>
                    <li><?php esc_html_e('Click on the', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Project dropdown', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong> <?php esc_html_e('at the top of the page.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                    <li><?php esc_html_e('Select', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('New Project', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong>.</li>
                    <li><?php esc_html_e('Enter a name for your project and click', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Create', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong>.</li>
                </ol>

                <h3><?php esc_html_e('Step 2: Enable the Google People API', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></h3>
                <ol>
                    <li><?php esc_html_e('In the', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <a href="https://console.cloud.google.com/home/dashboard" target="_blank"><?php esc_html_e('Google Cloud Console', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></a>, <?php esc_html_e('navigate to the', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('API & Services', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong> <?php esc_html_e('dashboard.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                    <li><?php esc_html_e('Click on', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Enable APIs and Services', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong>.</li>
                    <li><?php esc_html_e('Search for', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Google People API', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong> <?php esc_html_e('and select it.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                    <li><?php esc_html_e('Click', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Enable', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong>.</li>
                </ol>

                <h3><?php esc_html_e('Step 3: Create Credentials', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></h3>
                <ol>
                    <li><?php esc_html_e('Click on', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Create Credentials', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong> <?php esc_html_e('and select', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('OAuth 2.0 Client IDs', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong>.</li>
                    <li><?php esc_html_e('Select user data and click on next.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                    <li><?php esc_html_e('Add proper App Name and select email and add that same email in developer contact information email then click on save and continue.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                    <li><?php esc_html_e('In Scopes click on save and continue.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                    <li><?php esc_html_e('Choose', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Web application', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong> <?php esc_html_e('as the application type.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                    <li><?php esc_html_e('In the', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Authorized redirect URIs', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong> <?php esc_html_e('section, add the URL:', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <code><?php echo esc_url(admin_url('admin.php?page=contactsync-auth-settings')); ?></code></li>
                    <li><?php esc_html_e('Click', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Done', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong>.</li>
                    <li><?php esc_html_e('Goto', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <a href="https://console.cloud.google.com/apis/credentials/consent" target="_blank"><?php esc_html_e('OAuth consent screen', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></a> <?php esc_html_e('and click on Publish App.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                </ol>

                <h3><?php esc_html_e('Step 4: Configure the Plugin', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></h3>
                <ol>
                    <li><?php esc_html_e('Goto credentials tab of API.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                    <li><?php esc_html_e('Click on edit icon of latest created Client ID.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                    <li><?php esc_html_e('Copy the', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Client ID', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong> <?php esc_html_e('and', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Client Secret', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong>.</li>
                    <li><?php esc_html_e('In your WordPress admin dashboard, go to', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Google Contacts > Authentication', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong>.</li>
                    <li><?php esc_html_e('Enter the', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Google Client ID', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong> <?php esc_html_e('and', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Google Client Secret', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong> <?php esc_html_e('you copied from the Google Cloud Console.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                    <li><?php esc_html_e('Click', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Save', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong>.</li>
                    <li><?php esc_html_e('Click', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Authenticate', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong> <?php esc_html_e('and follow the prompts to authenticate with your Google account and give permission to access contacts.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                    <li><?php esc_html_e('Once authenticated, the plugin will have access to your Google Contacts.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                </ol>

                <h3><?php esc_html_e('Step 5: Sync WooCommerce Contacts', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></h3>
                <ol>
                    <li><?php esc_html_e('Go to', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Google Contacts', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong> <?php esc_html_e('in your WordPress admin dashboard.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                    <li><?php esc_html_e('Click on the', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?> <strong><?php esc_html_e('Sync Contacts', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></strong> <?php esc_html_e('button to sync old orders contacts.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                    <li><?php esc_html_e('The plugin will now sync old orders customer\'s contacts with your Google Contacts.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                </ol>
            </div>
            <div class="contactsync_setup_video">
                <div class="contactsync_video_heading">
                    <h2><?php esc_html_e('Setup Video', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></h2>
                </div>
                <div class="contactsync_setup_video_iframe">
                    <iframe width="100%" height="100%" src="https://drive.google.com/file/d/1SyGtLAQIhw87XJ_aeye8jcXWk-Jb5Tdu/preview"></iframe>
                </div>
            </div>
            <div class="contactsync_troubleshoot">
                <h2><?php esc_html_e('Troubleshooting', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></h2>
                <p><?php esc_html_e('If you encounter any issues during the process, here are some common troubleshooting steps:', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></p>
                <ol>
                    <li><?php esc_html_e('Ensure you have enabled the Google People API in your Google Cloud project.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                    <li><?php esc_html_e('Double-check the redirect URI in your Google Cloud Console matches the plugin\'s redirect URI.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                    <li><?php esc_html_e('Ensure your Google account has the necessary permissions to access Google Contacts.', 'contactsync-integration-of-google-contacts-for-woocommerce'); ?></li>
                </ol>
            </div>
        </div>

<?php
    }
}

// Function to load more contacts from db
if (!function_exists('contactsync_load_more_contacts')) {
    function contactsync_load_more_contacts()
    {
        // Verify nonce
        if (!isset($_POST['contactsync_load_more_nonce']) || !wp_verify_nonce(sanitize_text_field(wp_unslash($_POST['contactsync_load_more_nonce'])), 'contactsync_load_more_nonce')) {
            wp_die('Security check failed.');
        }

        global $wpdb;
        $table_name = $wpdb->prefix . 'contactsync_contacts';
        $page = isset($_POST['page']) ? intval($_POST['page']) : 1;
        $records_per_page = isset($_POST['records_per_page']) ? intval($_POST['records_per_page']) : 100;
        $offset = ($page - 1) * $records_per_page;

        $contacts = $wpdb->get_results($wpdb->prepare("SELECT * FROM %i ORDER BY id DESC LIMIT %d, %d", $table_name, $offset, $records_per_page)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery 

        if ($contacts) {
            foreach ($contacts as $contact) {
                echo '<tr>';
                echo '<td>' . esc_html($contact->first_name) . ' ' . esc_html($contact->last_name) . '</td>';
                echo '<td>' . esc_html($contact->email) . '</td>';
                echo '<td>' . esc_html($contact->phone) . '</td>';
                echo '<td>' . esc_html($contact->status) . '</td>';
                echo '</tr>';
            }
        } else {
            echo '';
        }

        wp_die();
    }
    add_action('wp_ajax_contactsync_load_more_contacts', 'contactsync_load_more_contacts');
    add_action('wp_ajax_nopriv_contactsync_load_more_contacts', 'contactsync_load_more_contacts');
}

// Function to disconnect contact sync with google
if (!function_exists('contactsync_disconnect')) {
    function contactsync_disconnect()
    {

        delete_option('contactsync_access_token');
        delete_option('contactsync_refresh_token');
        delete_option('contactsync_token_expires_in');
        delete_option('contactsync_user_email');
        delete_option('contactsync_user_display_name');
        delete_option('contactsync_current_batch_page');
        delete_option('contactsync_cron_processing');
    }
}

// Function to get Google Authorization URL
if (!function_exists('contactsync_get_google_auth_url')) {
    function contactsync_get_google_auth_url()
    {
        $contactsync_google_client_id = get_option(CONTACTSYNC_OPTION_GOOGLE_CLIENT_ID);
        $contactsync_google_redirect_uri = admin_url('admin.php?page=contactsync-auth-settings');
        $contactsync_google_scope = 'https://www.googleapis.com/auth/contacts https://www.googleapis.com/auth/userinfo.profile https://www.googleapis.com/auth/userinfo.email';

        $params = array(
            'client_id' => $contactsync_google_client_id,
            'redirect_uri' => $contactsync_google_redirect_uri,
            'scope' => $contactsync_google_scope,
            'response_type' => 'code',
            'access_type' => 'offline',
            'approval_prompt' => 'force'
        );

        return 'https://accounts.google.com/o/oauth2/auth?' . http_build_query($params);
    }
}

// Function to get users name email and other info
if (!function_exists('contactsync_get_user_info')) {
    function contactsync_get_user_info($access_token)
    {
        $url = 'https://www.googleapis.com/oauth2/v1/userinfo?alt=json&access_token=' . $access_token;
        $response = wp_remote_get($url);

        if (is_wp_error($response)) {
            return false;
        }

        return json_decode(wp_remote_retrieve_body($response), true);
    }
}

// Function to exchange authorization code for access token
if (!function_exists('contactsync_exchange_code_for_token')) {
    function contactsync_exchange_code_for_token($code)
    {
        $contactsync_google_client_id = get_option(CONTACTSYNC_OPTION_GOOGLE_CLIENT_ID);
        $contactsync_google_client_secret = get_option(CONTACTSYNC_OPTION_GOOGLE_CLIENT_SECRET);
        $contactsync_google_redirect_uri = admin_url('admin.php?page=contactsync-auth-settings');

        $url = 'https://accounts.google.com/o/oauth2/token';
        $params = array(
            'code' => $code,
            'client_id' => $contactsync_google_client_id,
            'client_secret' => $contactsync_google_client_secret,
            'redirect_uri' => $contactsync_google_redirect_uri,
            'grant_type' => 'authorization_code'
        );

        $response = wp_remote_post($url, array(
            'body' => $params,
            'timeout' => 15
        ));

        if (is_wp_error($response)) {
            return false;
        }

        return json_decode(wp_remote_retrieve_body($response), true);
    }
}

// Function to refresh access token using refresh token
if (!function_exists('contactsync_refresh_access_token')) {
    function contactsync_refresh_access_token()
    {
        $contactsync_google_client_id = get_option(CONTACTSYNC_OPTION_GOOGLE_CLIENT_ID);
        $contactsync_google_client_secret = get_option(CONTACTSYNC_OPTION_GOOGLE_CLIENT_SECRET);
        $refresh_token = get_option('contactsync_refresh_token');

        $url = 'https://accounts.google.com/o/oauth2/token';
        $params = array(
            'client_id' => $contactsync_google_client_id,
            'client_secret' => $contactsync_google_client_secret,
            'refresh_token' => $refresh_token,
            'grant_type' => 'refresh_token'
        );

        $response = wp_remote_post($url, array(
            'body' => $params,
            'timeout' => 15
        ));

        if (is_wp_error($response)) {
            return false;
        }

        return json_decode(wp_remote_retrieve_body($response), true);
    }
}

// Function to check if access token is expired
if (!function_exists('contactsync_is_access_token_expired')) {
    function contactsync_is_access_token_expired()
    {
        $expires_in = get_option('contactsync_token_expires_in');
        return time() > $expires_in;
    }
}

// Function to create contacts table on plugin activation
if (!function_exists('contactsync_create_contacts_table')) {
    function contactsync_create_contacts_table()
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'contactsync_contacts';
        $charset_collate = $wpdb->get_charset_collate();

        $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        first_name varchar(255) NOT NULL,
        last_name varchar(255) NOT NULL,
        email varchar(255) NOT NULL,
        phone varchar(50) NOT NULL,
        status varchar(20) NOT NULL,
        PRIMARY KEY  (id),
        UNIQUE KEY email (email),
        UNIQUE KEY phone (phone)
    ) $charset_collate;";

        require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
        dbDelta($sql);
    }
    register_activation_hook(__FILE__, 'contactsync_create_contacts_table');
}

// Function to save contact to the database
if (!function_exists('contactsync_save_contact_to_db')) {
    function contactsync_save_contact_to_db($first_name, $last_name, $email, $phone, $status)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'contactsync_contacts';

        // Check if the table exists
        if ($wpdb->get_var($wpdb->prepare("SHOW TABLES LIKE %s", $table_name)) != $table_name) { // phpcs:ignore WordPress.DB.DirectDatabaseQuery 
            // Table does not exist, so create it
            contactsync_create_contacts_table();
        }
        $wpdb->insert($table_name, array( // phpcs:ignore WordPress.DB.DirectDatabaseQuery 
            'first_name' => $first_name,
            'last_name' => $last_name,
            'email' => $email,
            'phone' => $phone,
            'status' => $status
        ));
    }
}

// Function to sync contacts by checking their status
if (!function_exists('contactsync_process_contact')) {
    function contactsync_process_contact($first_name, $last_name, $email, $phone)
    {
        global $wpdb;
        $table_name = $wpdb->prefix . 'contactsync_contacts';

        // Skip processing if first name or phone number is empty
        if (empty($first_name) || empty($phone)) {
            return false;
        }

        // Check for existing contact with the given email or phone
        $existing_contact = $wpdb->get_row($wpdb->prepare("SELECT * FROM %i WHERE email = %s OR phone = %s", $table_name, $email, $phone)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery 

        if ($existing_contact) {
            if ($existing_contact->status == 'failed') {
                // Reattempt to save the contact if the previous status was 'failed'
                $result = contactsync_create_google_contact($first_name, $last_name, $email, $phone);
                $status = $result ? 'saved' : 'failed';
                $wpdb->update($table_name, array('status' => $status), array('id' => $existing_contact->id)); // phpcs:ignore WordPress.DB.DirectDatabaseQuery 
                return true;
            } else {
                return true;
            }
        } else {
            // Attempt to create a new Google contact and save the result in the database
            $result = contactsync_create_google_contact($first_name, $last_name, $email, $phone);
            $status = $result ? 'saved' : 'failed';
            contactsync_save_contact_to_db($first_name, $last_name, $email, $phone, $status);
            return true;
        }

        return false;
    }
}

// Function to create Google contact on WooCommerce order completion
if (!function_exists('contactsync_create_google_contact_on_order_completion')) {
    function contactsync_create_google_contact_on_order_completion($order_id)
    {
        // Get order details
        $order = wc_get_order($order_id);

        // Ensure order is valid and is an instance of WC_Order (OrderRefunds don't have billing info or methods to get it)
        if(!$order || !($order instanceof WC_Order)) {
            return;
        }

        $first_name = $order->get_billing_first_name();
        $last_name = $order->get_billing_last_name();
        $email = $order->get_billing_email();
        $phone = $order->get_billing_phone();

        // Process the contact sync
        contactsync_process_contact($first_name, $last_name, $email, $phone);
    }
    add_action('woocommerce_new_order', 'contactsync_create_google_contact_on_order_completion');
}

// Function to start the cron job via AJAX
if (!function_exists('contactsync_start_cron_on_ajax')) {
    function contactsync_start_cron_on_ajax()
    {
        if (!wp_next_scheduled('contactsync_process_next_batch')) {
            // Schedule the cron event if not already scheduled
            wp_schedule_event(time(), 'every_minute', 'contactsync_process_next_batch');
            // Initialize batch page number and set cron processing flag
            update_option('contactsync_current_batch_page', 1);
            update_option('contactsync_cron_processing', true);
        }

        // Send JSON success response
        wp_send_json_success('Contact synchronization has started.');
    }
    add_action('wp_ajax_contactsync_start_cron', 'contactsync_start_cron_on_ajax');
}

if (!function_exists('contactsync_sync_contacts_batch')) {
    function contactsync_sync_contacts_batch($page)
    {
        $batch_size = 10;
        $orders = wc_get_orders(array(
            'limit'   => $batch_size,
            'paged'   => $page,
            'orderby' => 'date',
            'order'   => 'ASC'
        ));
        $count_synced = 0; // Initialize the count of synced contacts

        foreach ($orders as $order) {

            if (!$order || !($order instanceof WC_Order)) {
                continue; // Skip if it's not a normal order (e.g., OrderRefund object)
            }

            $first_name = $order->get_billing_first_name();
            $last_name = $order->get_billing_last_name();
            $email = $order->get_billing_email();
            $phone = $order->get_billing_phone();

            // Process each contact sync
            if (contactsync_process_contact($first_name, $last_name, $email, $phone)) {
                $count_synced++;
            }
        }

        // If there are no more orders to process, clear the cron job and reset the flag
        if (empty($orders)) {
            wp_clear_scheduled_hook('contactsync_process_next_batch');
            delete_option('contactsync_current_batch_page'); // Clean up the stored page number
            delete_option('contactsync_cron_processing'); // Clear the cron processing flag
        }
    }
}

// Function to process the next batch of data
if (!function_exists('contactsync_process_next_batch_cron')) {
    function contactsync_process_next_batch_cron()
    {
        $page = get_option('contactsync_current_batch_page', 1);
        contactsync_sync_contacts_batch($page);
        update_option('contactsync_current_batch_page', $page + 1);
    }
    add_action('contactsync_process_next_batch', 'contactsync_process_next_batch_cron');
}

// Function to create Google contact
if (!function_exists('contactsync_create_google_contact')) {
    function contactsync_create_google_contact($first_name, $last_name, $email, $phone)
    {
        $access_token = get_option('contactsync_access_token');
        if (!$access_token) {
            return false;
        }

        // Check if access token is expired
        if (contactsync_is_access_token_expired()) {
            // If expired, refresh the token
            $new_token_data = contactsync_refresh_access_token();
            if ($new_token_data && isset($new_token_data['access_token'])) {
                // Update the access token
                $access_token = $new_token_data['access_token'];
                $expires_in = time() + $new_token_data['expires_in'];
                update_option('contactsync_access_token', $access_token);
                update_option('contactsync_token_expires_in', $expires_in);
            } else {
                return false;
            }
        }

        // Prepare contact data
        $contact_data = array(
            'names' => array(array('givenName' => $first_name, 'familyName' => $last_name)),
            'emailAddresses' => array(array('value' => $email)),
            'phoneNumbers' => array(array('value' => $phone))
        );

        // Create Google contact
        $url = 'https://people.googleapis.com/v1/people:createContact';
        $response = wp_remote_post($url, array(
            'headers' => array('Authorization' => 'Bearer ' . $access_token, 'Content-Type' => 'application/json'),
            'body' => wp_json_encode($contact_data),
            'timeout' => 15
        ));
        if (!is_wp_error($response)) {
            // Contact created successfully
            $response_body = json_decode(wp_remote_retrieve_body($response), true);
            if (isset($response_body['resourceName'])) {
                return true;
            } else {
                return false;
            }
        } else {
            return false;
        }
    }
}


// Add the sync button column to orders list
if (!function_exists('contactsync_add_sync_column')) {
    function contactsync_add_sync_column($columns)
    {
        $new_columns = array();
        foreach ($columns as $column_name => $column_info) {
            $new_columns[$column_name] = $column_info;
            if ($column_name === 'order_status') {
                $new_columns['contactsync'] = __('Contact Sync', 'contactsync-integration-of-google-contacts-for-woocommerce');
            }
        }
        return $new_columns;
    }

    // For legacy orders table
    add_filter('manage_edit-shop_order_columns', 'contactsync_add_sync_column', 20);
    // For HPOS-enabled orders table
    add_filter('manage_woocommerce_page_wc-orders_columns', 'contactsync_add_sync_column', 20);
}

// Populate the sync button column
if (!function_exists('contactsync_order_sync_column_content')) {
    function contactsync_order_sync_column_content($column, $order_id = null)
    {
        global $wpdb;

        // Check if we are populating the correct column
        if ($column === 'contactsync') {
            // Retrieve the order object
            $order = wc_get_order($order_id);

            if ($order) {
                $order_id = $order->get_id(); // Explicitly fetch the ID from the order object
            } else {
                return; // Exit if the order cannot be fetched
            }

            if (!$order || !($order instanceof WC_Order)) {
                return; // Skip if it's not a normal order (e.g., OrderRefund object)
            }

            $email = $order->get_billing_email();
            $phone = $order->get_billing_phone();

            // Check if contact already exists in the `contactsync_contacts` table
            $table_name = $wpdb->prefix . 'contactsync_contacts';
            $contact_status = $wpdb->get_var($wpdb->prepare(
                "SELECT status FROM $table_name WHERE email = %s OR phone = %s",
                $email,
                $phone
            ));
            $button_text = '';
            $button_class = '';

            if (!$contact_status) {
                $button_text = __('Sync Contact', 'contactsync-integration-of-google-contacts-for-woocommerce');
                $button_class = 'button-primary';
            } elseif ($contact_status === 'failed') {
                $button_text = __('Retry Sync', 'contactsync-integration-of-google-contacts-for-woocommerce');
                $button_class = 'button-secondary';
            } else {
                $button_text = __('Synced', 'contactsync-integration-of-google-contacts-for-woocommerce');
                $button_class = 'button-primary';
            }

            printf(
                '<button type="button" class="button %s contactsync-order-sync" data-order-id="%d">%s</button>',
                esc_attr($button_class),
                esc_attr($order_id),
                esc_html($button_text)
            );
        }
    }

    // For legacy orders table
    add_action('manage_shop_order_posts_custom_column', 'contactsync_order_sync_column_content', 10, 2);
    // For HPOS-enabled orders table
    add_action('manage_woocommerce_page_wc-orders_custom_column', 'contactsync_order_sync_column_content', 10, 2);
}


if (!function_exists('contactsync_order_sync_contact')) {
    function contactsync_order_sync_contact()
    {
        // Verify nonce
        if (!check_ajax_referer('contactsync_order_nonce', 'nonce', false)) {
            wp_send_json_error('Invalid nonce');
            return;
        }

        $order_id = isset($_POST['order_id']) ? intval($_POST['order_id']) : 0;
        if (!$order_id) {
            wp_send_json_error('Invalid order ID');
            return;
        }

        // Get order details
        $order = wc_get_order($order_id);
        if (!$order) {
            wp_send_json_error('Order not found');
            return;
        }

        // Ensure order is an instance of WC_Order (OrderRefunds don't have billing info or methods to get it)
        if (!($order instanceof WC_Order)) {
            wp_send_json_error('Invalid order type');
            return;
        }

        // Process contact sync
        $first_name = $order->get_billing_first_name();
        $last_name = $order->get_billing_last_name();
        $email = $order->get_billing_email();
        $phone = $order->get_billing_phone();

        $result = contactsync_process_contact($first_name, $last_name, $email, $phone);
        if ($result) {
            wp_send_json_success('Contact synced successfully');
        } else {
            wp_send_json_error('Failed to sync contact');
        }
    }
    add_action('wp_ajax_contactsync_order_sync_contact', 'contactsync_order_sync_contact');
}