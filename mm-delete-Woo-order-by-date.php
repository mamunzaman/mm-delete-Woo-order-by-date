<?php
/**
 * Plugin Name: WooCommerce Order Manager (Bulk Delete)
 * Plugin URI: https://miraculix-lab.de
 * Description: A powerful tool to delete WooCommerce orders by date range with advanced filtering options.
 * Version: 1.0.0
 * Author: Mamunuzzaman
 * Author URI: https://miraculix-lab.de
 * Text Domain: mm-delete-woo-order-by-date
 * Domain Path: /languages
 * Requires at least: 5.0
 * Tested up to: 6.4
 * Requires PHP: 7.4
 * WC requires at least: 5.0
 * WC tested up to: 8.0
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package MM_Delete_Woo_Order_By_Date
 * @author Mamunuzzaman
 * @version 1.0.0
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Define plugin constants
define('MM_DELETE_WOO_ORDER_VERSION', '1.0.0');
define('MM_DELETE_WOO_ORDER_PLUGIN_URL', plugin_dir_url(__FILE__));
define('MM_DELETE_WOO_ORDER_PLUGIN_PATH', plugin_dir_path(__FILE__));
define('MM_DELETE_WOO_ORDER_PLUGIN_BASENAME', plugin_basename(__FILE__));

/**
 * Main plugin class
 */
class MM_Delete_Woo_Order_By_Date {
    
    /**
     * Constructor
     */
    public function __construct() {
        add_action('plugins_loaded', array($this, 'init'));
    }
    
    /**
     * Initialize the plugin
     */
    public function init() {
        // Check if WooCommerce is active
        if (!class_exists('WooCommerce')) {
            add_action('admin_notices', array($this, 'woocommerce_missing_notice'));
            return;
        }
        
        // Check WooCommerce version compatibility
        if (!$this->is_woocommerce_compatible()) {
            add_action('admin_notices', array($this, 'woocommerce_version_notice'));
            return;
        }
        
        // Load text domain
        load_plugin_textdomain('mm-delete-woo-order-by-date', false, dirname(plugin_basename(__FILE__)) . '/languages');
        
        // Initialize hooks
        $this->init_hooks();
        
        // Filter page title
        add_filter('admin_title', array($this, 'filter_admin_title'));
    }
    
    /**
     * Initialize hooks
     */
    private function init_hooks() {
        // Admin hooks
        add_action('admin_menu', array($this, 'add_admin_menu'));
        add_action('admin_enqueue_scripts', array($this, 'enqueue_admin_scripts'));
        add_action('wp_ajax_mm_delete_woo_orders', array($this, 'ajax_delete_orders'));
        add_action('wp_ajax_mm_get_woo_orders', array($this, 'ajax_get_orders'));
        
        // Handle form submissions for physical search
        add_action('admin_post_mm_delete_woo_orders', array($this, 'handle_order_deletion'));
        add_action('admin_post_mm_search_woo_orders', array($this, 'handle_order_search'));
        
        // Activation and deactivation hooks
        register_activation_hook(__FILE__, array($this, 'activate'));
        register_deactivation_hook(__FILE__, array($this, 'deactivate'));
    }
    
    /**
     * Add admin menu
     */
    public function add_admin_menu() {
        // Main page - positioned after WooCommerce Settings
        add_submenu_page(
            'woocommerce',
            __('Order Manager (Bulk Delete)', 'mm-delete-woo-order-by-date'),
            __('Order Manager (Bulk Delete)', 'mm-delete-woo-order-by-date'),
            'manage_woocommerce',
            'mm-delete-woo-order-by-date',
            array($this, 'admin_page'),
            60 // Position after Settings (which is typically at 50)
        );
    }
    
    /**
     * Enqueue admin scripts and styles
     */
    public function enqueue_admin_scripts($hook) {
        if ($hook !== 'woocommerce_page_mm-delete-woo-order-by-date') {
            return;
        }
        
        wp_enqueue_script('jquery-ui-datepicker');
        wp_enqueue_style('jquery-ui', 'https://code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css');
        
        wp_enqueue_script(
            'mm-delete-woo-order-admin',
            MM_DELETE_WOO_ORDER_PLUGIN_URL . 'assets/js/admin.js',
            array('jquery', 'jquery-ui-datepicker'),
            MM_DELETE_WOO_ORDER_VERSION,
            true
        );
        
        wp_enqueue_style(
            'mm-delete-woo-order-admin',
            MM_DELETE_WOO_ORDER_PLUGIN_URL . 'assets/css/admin.css',
            array(),
            MM_DELETE_WOO_ORDER_VERSION
        );
        
        // Localize script
        wp_localize_script('mm-delete-woo-order-admin', 'mmDeleteWooOrder', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('mm_delete_woo_order_nonce'),
            'strings' => array(
                'confirm_delete' => __('Are you sure you want to delete the selected orders? This action cannot be undone.', 'mm-delete-woo-order-by-date'),
                'no_orders_selected' => __('Please select at least one order to delete.', 'mm-delete-woo-order-by-date'),
                'deleting' => __('Deleting orders...', 'mm-delete-woo-order-by-date'),
                'success' => __('Orders deleted successfully!', 'mm-delete-woo-order-by-date'),
                'error' => __('An error occurred while deleting orders.', 'mm-delete-woo-order-by-date')
            )
        ));
    }
    
    /**
     * Admin page content
     */
    public function admin_page() {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('You do not have sufficient permissions to access this page.', 'mm-delete-woo-order-by-date'));
        }
        
        // Check if WooCommerce is still compatible
        if (!$this->is_woocommerce_compatible()) {
            echo '<div class="wrap">';
            echo '<h1>' . __('WooCommerce Order Manager (Bulk Delete)', 'mm-delete-woo-order-by-date') . '</h1>';
            echo '<div class="notice notice-error"><p>' . 
                 __('WooCommerce is not properly configured or compatible with this plugin. Please ensure WooCommerce is properly configured and all required features are enabled.', 'mm-delete-woo-order-by-date') . 
                 '</p></div>';
            echo '</div>';
            return;
        }
        
        include MM_DELETE_WOO_ORDER_PLUGIN_PATH . 'includes/admin-page.php';
    }
    
    /**
     * Handle order search form submission
     */
    public function handle_order_search() {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('You do not have sufficient permissions to perform this action.', 'mm-delete-woo-order-by-date'));
        }
        
        check_admin_referer('mm_search_woo_orders', 'mm_search_nonce');
        
        $from_date = sanitize_text_field($_POST['from_date']);
        $to_date = sanitize_text_field($_POST['to_date']);
        $order_type = sanitize_text_field($_POST['order_type']);
        $sales_channel = sanitize_text_field($_POST['sales_channel']);
        $order_status = sanitize_text_field($_POST['order_status']);
        $per_page = intval($_POST['per_page']);
        
        // Validate per_page: -1 for all results, or 1-500 for pagination
        if ($per_page !== -1 && ($per_page < 1 || $per_page > 500)) {
            $per_page = 20; // Default to 20 if invalid value
        }
        
        // Validate and format dates for WooCommerce compatibility
        if (!empty($from_date)) {
            $from_date = date('Y-m-d', strtotime($from_date));
        }
        if (!empty($to_date)) {
            $to_date = date('Y-m-d', strtotime($to_date)); // Keep as Y-m-d for WooCommerce
        }
        
        $params = array();
        if (!empty($from_date)) $params['from_date'] = $from_date;
        if (!empty($to_date)) $params['to_date'] = $to_date;
        if (!empty($order_type) && $order_type !== 'all') $params['order_type'] = $order_type;
        if (!empty($sales_channel) && $sales_channel !== 'all') $params['sales_channel'] = $sales_channel;
        if (!empty($order_status) && $order_status !== 'all') $params['order_status'] = $order_status;
        if ($per_page !== 0) $params['per_page'] = $per_page; // Include -1 and positive values
        
        $redirect_url = add_query_arg($params, admin_url('admin.php?page=mm-delete-woo-order-by-date'));
        wp_redirect($redirect_url);
        exit;
    }
    
    /**
     * Handle order deletion form submission
     */
    public function handle_order_deletion() {
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('You do not have sufficient permissions to perform this action.', 'mm-delete-woo-order-by-date'));
        }
        
        check_admin_referer('mm_delete_woo_orders', 'mm_delete_nonce');
        
        $order_ids = array_map('intval', $_POST['order_ids']);
        
        if (empty($order_ids)) {
            wp_redirect(add_query_arg('error', 'no_orders_selected', wp_get_referer()));
            exit;
        }
        
        $deleted_count = 0;
        $deleted_order_ids = array();
        $errors = array();
        
        try {
            foreach ($order_ids as $order_id) {
                $order = wc_get_order($order_id);
                if ($order) {
                    try {
                        $order->delete(true);
                        $deleted_count++;
                        $deleted_order_ids[] = $order_id;
                    } catch (Exception $e) {
                        $errors[] = sprintf(__('Failed to delete order #%d: %s', 'mm-delete-woo-order-by-date'), $order_id, $e->getMessage());
                    }
                }
            }
            
            if (empty($errors)) {
                wp_redirect(add_query_arg(array(
                    'success' => $deleted_count,
                    'deleted_ids' => implode(',', $deleted_order_ids)
                ), wp_get_referer()));
            } else {
                wp_redirect(add_query_arg(array(
                    'success' => $deleted_count,
                    'deleted_ids' => implode(',', $deleted_order_ids),
                    'errors' => urlencode(implode('|', $errors))
                ), wp_get_referer()));
            }
        } catch (Exception $e) {
            wp_redirect(add_query_arg('error', urlencode($e->getMessage()), wp_get_referer()));
        }
        exit;
    }
    
    /**
     * AJAX handler for getting orders (kept for backward compatibility)
     */
    public function ajax_get_orders() {
        check_ajax_referer('mm_delete_woo_order_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('You do not have sufficient permissions to perform this action.', 'mm-delete-woo-order-by-date'));
        }
        
        // Check if WooCommerce is still compatible
        if (!$this->is_woocommerce_compatible()) {
            wp_send_json_error(__('WooCommerce is not properly configured or compatible.', 'mm-delete-woo-order-by-date'));
        }
        
        $from_date = sanitize_text_field($_POST['from_date']);
        $to_date = sanitize_text_field($_POST['to_date']);
        $order_type = sanitize_text_field($_POST['order_type']);
        $sales_channel = sanitize_text_field($_POST['sales_channel']);
        $order_status = sanitize_text_field($_POST['order_status']);
        $page = intval($_POST['page']) ?: 1;
        $per_page = 20;
        
        try {
            $orders = $this->get_filtered_orders($from_date, $to_date, $order_type, $sales_channel, $order_status, $page, $per_page);
            $total_orders = $this->get_total_filtered_orders($from_date, $to_date, $order_type, $sales_channel, $order_status);
            
            wp_send_json_success(array(
                'orders' => $orders,
                'total' => $total_orders,
                'pages' => ceil($total_orders / $per_page),
                'current_page' => $page
            ));
        } catch (Exception $e) {
            wp_send_json_error(__('An error occurred while fetching orders: ', 'mm-delete-woo-order-by-date') . $e->getMessage());
        }
    }
    
    /**
     * AJAX handler for deleting orders (kept for backward compatibility)
     */
    public function ajax_delete_orders() {
        check_ajax_referer('mm_delete_woo_order_nonce', 'nonce');
        
        if (!current_user_can('manage_woocommerce')) {
            wp_die(__('You do not have sufficient permissions to perform this action.', 'mm-delete-woo-order-by-date'));
        }
        
        // Check if WooCommerce is still compatible
        if (!$this->is_woocommerce_compatible()) {
            wp_send_json_error(__('WooCommerce is not properly configured or compatible.', 'mm-delete-woo-order-by-date'));
        }
        
        $order_ids = array_map('intval', $_POST['order_ids']);
        
        if (empty($order_ids)) {
            wp_send_json_error(__('No orders selected for deletion.', 'mm-delete-woo-order-by-date'));
        }
        
        $deleted_count = 0;
        $errors = array();
        
        try {
            foreach ($order_ids as $order_id) {
                $order = wc_get_order($order_id);
                if ($order) {
                    try {
                        $order->delete(true);
                        $deleted_count++;
                    } catch (Exception $e) {
                        $errors[] = sprintf(__('Failed to delete order #%d: %s', 'mm-delete-woo-order-by-date'), $order_id, $e->getMessage());
                    }
                }
            }
            
            if (empty($errors)) {
                wp_send_json_success(array(
                    'message' => sprintf(__('%d orders deleted successfully.', 'mm-delete-woo-order-by-date'), $deleted_count),
                    'deleted_count' => $deleted_count
                ));
            } else {
                wp_send_json_error(array(
                    'message' => sprintf(__('%d orders deleted, but some errors occurred.', 'mm-delete-woo-order-by-date'), $deleted_count),
                    'errors' => $errors,
                    'deleted_count' => $deleted_count
                ));
            }
        } catch (Exception $e) {
            wp_send_json_error(__('An error occurred while deleting orders: ', 'mm-delete-woo-order-by-date') . $e->getMessage());
        }
    }
    
    /**
     * Get filtered orders
     */
    public function get_filtered_orders($from_date, $to_date, $order_type, $sales_channel, $order_status, $page, $per_page, $sort_by = 'date', $sort_order = 'desc') {
        // Check if wc_get_orders function exists
        if (!function_exists('wc_get_orders')) {
            return array();
        }
        
        // Map sort_by to WooCommerce orderby values
        $orderby_mapping = array(
            'date' => 'date',
            'order' => 'ID',
            'total' => 'total'
        );
        
        $orderby = isset($orderby_mapping[$sort_by]) ? $orderby_mapping[$sort_by] : 'date';
        $order = strtoupper($sort_order) === 'ASC' ? 'ASC' : 'DESC';
        
        $args = array(
            'limit' => $per_page === -1 ? -1 : $per_page,
            'offset' => $per_page === -1 ? 0 : ($page - 1) * $per_page,
            'orderby' => $orderby,
            'order' => $order,
            'return' => 'objects'
        );
        
        // Add date filters
        if (!empty($from_date) || !empty($to_date)) {
            if (!empty($from_date) && !empty($to_date)) {
                // Both dates specified
                $args['date_created'] = $from_date . '...' . $to_date;
            } elseif (!empty($from_date)) {
                // Only from date specified
                $args['date_created'] = '>=' . $from_date;
            } elseif (!empty($to_date)) {
                // Only to date specified
                $args['date_created'] = '<=' . $to_date;
            }
            
            // Debug logging for date filters
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('WooCommerce Order Manager - Date filter: ' . $args['date_created']);
            }
        }
        
        // Add status filter
        if (!empty($order_status) && $order_status !== 'all') {
            $args['status'] = $order_status;
        }
        
        try {
            // Ensure date_created is a string if it exists
            if (isset($args['date_created']) && !is_string($args['date_created'])) {
                unset($args['date_created']);
            }
            
            $orders = wc_get_orders($args);
        } catch (Exception $e) {
            error_log('WooCommerce Order Manager Error: ' . $e->getMessage());
            return array();
        }
        
        if (!is_array($orders)) {
            return array();
        }
        
        // Filter by order type and sales channel if needed
        $filtered_orders = array();
        foreach ($orders as $order) {
            if (!is_object($order) || !method_exists($order, 'get_payment_method') || !method_exists($order, 'get_meta')) {
                continue;
            }
            
            $include_order = true;
            
            // Filter by order type (payment method)
            if (!empty($order_type) && $order_type !== 'all') {
                try {
                    if ($order->get_payment_method() !== $order_type) {
                        $include_order = false;
                    }
                } catch (Exception $e) {
                    $include_order = false;
                }
            }
            
            // Filter by sales channel (meta field)
            if (!empty($sales_channel) && $sales_channel !== 'all') {
                try {
                    $channel = $order->get_meta('_created_via');
                    if ($channel !== $sales_channel) {
                        $include_order = false;
                    }
                } catch (Exception $e) {
                    $include_order = false;
                }
            }
            
            if ($include_order) {
                $filtered_orders[] = $this->format_order_data($order);
            }
        }
        
        return $filtered_orders;
    }
    
    /**
     * Get total filtered orders count
     */
    public function get_total_filtered_orders($from_date, $to_date, $order_type, $sales_channel, $order_status) {
        // Check if wc_get_orders function exists
        if (!function_exists('wc_get_orders')) {
            return 0;
        }
        
        $args = array(
            'limit' => -1,
            'return' => 'ids'
        );
        
        // Add date filters
        if (!empty($from_date) || !empty($to_date)) {
            if (!empty($from_date) && !empty($to_date)) {
                // Both dates specified
                $args['date_created'] = $from_date . '...' . $to_date;
            } elseif (!empty($from_date)) {
                // Only from date specified
                $args['date_created'] = '>=' . $from_date;
            } elseif (!empty($to_date)) {
                // Only to date specified
                $args['date_created'] = '<=' . $to_date;
            }
        }
        
        // Add status filter
        if (!empty($order_status) && $order_status !== 'all') {
            $args['status'] = $order_status;
        }
        
        try {
            // Ensure date_created is a string if it exists
            if (isset($args['date_created']) && !is_string($args['date_created'])) {
                unset($args['date_created']);
            }
            
            $order_ids = wc_get_orders($args);
        } catch (Exception $e) {
            error_log('WooCommerce Order Manager Error: ' . $e->getMessage());
            return 0;
        }
        
        if (!is_array($order_ids)) {
            return 0;
        }
        
        // Filter by order type and sales channel
        $filtered_count = 0;
        foreach ($order_ids as $order_id) {
            try {
                $order = wc_get_order($order_id);
                if ($order && is_object($order) && method_exists($order, 'get_payment_method') && method_exists($order, 'get_meta')) {
                    $include_order = true;
                    
                    if (!empty($order_type) && $order_type !== 'all') {
                        try {
                            if ($order->get_payment_method() !== $order_type) {
                                $include_order = false;
                            }
                        } catch (Exception $e) {
                            $include_order = false;
                        }
                    }
                    
                    if (!empty($sales_channel) && $sales_channel !== 'all') {
                        try {
                            $channel = $order->get_meta('_created_via');
                            if ($channel !== $sales_channel) {
                                $include_order = false;
                            }
                        } catch (Exception $e) {
                            $include_order = false;
                        }
                    }
                    
                    if ($include_order) {
                        $filtered_count++;
                    }
                }
            } catch (Exception $e) {
                continue;
            }
        }
        
        return $filtered_count;
    }
    
    /**
     * Get total count of all orders in the system (not affected by filters)
     */
    public function get_total_all_orders() {
        try {
            $args = array(
                'limit' => -1,
                'return' => 'ids',
                'status' => array_keys(wc_get_order_statuses())
            );
            
            $orders = wc_get_orders($args);
            return is_array($orders) ? count($orders) : 0;
            
        } catch (Exception $e) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                error_log('Error getting total all orders: ' . $e->getMessage());
            }
            return 0;
        }
    }
    
    /**
     * Format order data for display
     */
    private function format_order_data($order) {
        if (!is_object($order)) {
            return array();
        }
        
        try {
            $order_id = method_exists($order, 'get_id') ? $order->get_id() : 0;
            $order_number = method_exists($order, 'get_order_number') ? $order->get_order_number() : $order_id;
            
            $date_created = method_exists($order, 'get_date_created') ? $order->get_date_created() : null;
            $date_string = $date_created && method_exists($date_created, 'format') ? $date_created->format('Y-m-d H:i:s') : '';
            
            $status = method_exists($order, 'get_status') ? $order->get_status() : '';
            $status_name = function_exists('wc_get_order_status_name') ? wc_get_order_status_name($status) : $status;
            
            $total = method_exists($order, 'get_formatted_order_total') ? $order->get_formatted_order_total() : '';
            $customer = method_exists($order, 'get_formatted_billing_full_name') ? $order->get_formatted_billing_full_name() : '';
            $email = method_exists($order, 'get_billing_email') ? $order->get_billing_email() : '';
            $payment_method = method_exists($order, 'get_payment_method_title') ? $order->get_payment_method_title() : '';
            $created_via = method_exists($order, 'get_meta') ? $order->get_meta('_created_via') : '';
            
            return array(
                'id' => $order_id,
                'number' => $order_number,
                'date' => $date_string,
                'status' => $status_name,
                'total' => $total,
                'customer' => $customer,
                'email' => $email,
                'payment_method' => $payment_method,
                'created_via' => $created_via ?: __('Checkout', 'mm-delete-woo-order-by-date')
            );
        } catch (Exception $e) {
            return array();
        }
    }
    
    /**
     * Filter admin page title
     */
    public function filter_admin_title($title) {
        if (isset($_GET['page']) && $_GET['page'] === 'mm-delete-woo-order-by-date') {
            return __('WooCommerce Order Manager (Bulk Delete)', 'mm-delete-woo-order-by-date') . ' - ' . get_bloginfo('name');
        }
        return $title;
    }
    
    /**
     * Check if WooCommerce is compatible
     */
    private function is_woocommerce_compatible() {
        // Check if WooCommerce is loaded and has required methods
        if (!function_exists('WC') || !is_object(WC())) {
            return false;
        }
        
        // Check if required WooCommerce classes exist
        if (!class_exists('WC_Order') || !class_exists('WC_Payment_Gateways')) {
            return false;
        }
        
        // Check if WooCommerce is properly initialized
        try {
            if (!method_exists(WC(), 'payment_gateways')) {
                return false;
            }
        } catch (Exception $e) {
            return false;
        }
        
        return true;
    }
    
    /**
     * WooCommerce missing notice
     */
    public function woocommerce_missing_notice() {
        echo '<div class="notice notice-error"><p>' . 
             __('WooCommerce Order Manager (Bulk Delete) requires WooCommerce to be installed and activated.', 'mm-delete-woo-order-by-date') . 
             '</p></div>';
    }
    
    /**
     * WooCommerce version compatibility notice
     */
    public function woocommerce_version_notice() {
        echo '<div class="notice notice-error"><p>' . 
             __('WooCommerce Order Manager (Bulk Delete) is incompatible with your current WooCommerce configuration. Please ensure WooCommerce is properly configured and all required features are enabled.', 'mm-delete-woo-order-by-date') . 
             '</p></div>';
    }
    
    /**
     * Plugin activation
     */
    public function activate() {
        // Create necessary directories
        $upload_dir = wp_upload_dir();
        $plugin_dir = $upload_dir['basedir'] . '/mm-delete-woo-order-by-date';
        
        if (!file_exists($plugin_dir)) {
            wp_mkdir_p($plugin_dir);
        }
        
        // Flush rewrite rules
        flush_rewrite_rules();
    }
    
    /**
     * Plugin deactivation
     */
    public function deactivate() {
        // Flush rewrite rules
        flush_rewrite_rules();
    }
}

// Initialize the plugin
new MM_Delete_Woo_Order_By_Date(); 