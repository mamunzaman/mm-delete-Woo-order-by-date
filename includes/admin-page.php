<?php
/**
 * Admin page template for MM Delete WooCommerce Orders by Date
 *
 * @package MM_Delete_Woo_Order_By_Date
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get current search parameters from URL with defaults
$from_date = isset($_GET['from_date']) ? sanitize_text_field($_GET['from_date']) : date('Y-m-d', strtotime('-1 month'));
$to_date = isset($_GET['to_date']) ? sanitize_text_field($_GET['to_date']) : date('Y-m-d');
$order_type = isset($_GET['order_type']) ? sanitize_text_field($_GET['order_type']) : 'all';
$sales_channel = isset($_GET['sales_channel']) ? sanitize_text_field($_GET['sales_channel']) : 'all';
$order_status = isset($_GET['order_status']) ? sanitize_text_field($_GET['order_status']) : 'all';
$current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$sort_by = isset($_GET['sort_by']) ? sanitize_text_field($_GET['sort_by']) : 'date';
$sort_order = isset($_GET['sort_order']) ? sanitize_text_field($_GET['sort_order']) : 'desc';
$per_page = isset($_GET['per_page']) ? intval($_GET['per_page']) : 20;
// Validate per_page: -1 for all results, or 1-500 for pagination
if ($per_page !== -1 && ($per_page < 1 || $per_page > 500)) {
    $per_page = 20; // Default to 20 if invalid value
}

// Debug: Log search parameters (remove in production)
if (defined('WP_DEBUG') && WP_DEBUG) {
    error_log('Search Parameters - From: ' . $from_date . ', To: ' . $to_date . ', Status: ' . $order_status . ', Channel: ' . $sales_channel);
}

// Get available order statuses
$order_statuses = array();
$order_statuses['all'] = __('All Statuses', 'mm-delete-woo-order-by-date');

// Safely get order statuses
try {
    if (function_exists('wc_get_order_statuses')) {
        $available_statuses = wc_get_order_statuses();
        if (is_array($available_statuses)) {
            $order_statuses = array_merge($order_statuses, $available_statuses);
        }
    }
} catch (Exception $e) {
    // If order statuses can't be loaded, just use the default "all" option
}

// Get available payment methods
$payment_methods = array();
$payment_methods['all'] = __('All Payment Methods', 'mm-delete-woo-order-by-date');

// Safely get payment gateways
try {
    if (function_exists('WC') && is_object(WC()) && method_exists(WC(), 'payment_gateways')) {
        $available_gateways = WC()->payment_gateways()->payment_gateways();
        if (is_array($available_gateways)) {
            foreach ($available_gateways as $gateway) {
                if (is_object($gateway) && method_exists($gateway, 'enabled') && method_exists($gateway, 'get_title')) {
                    if ($gateway->enabled === 'yes') {
                        $payment_methods[$gateway->id] = $gateway->get_title();
                    }
                }
            }
        }
    }
} catch (Exception $e) {
    // If payment gateways can't be loaded, just use the default "all" option
}

// Get available sales channels
$sales_channels = array(
    'all' => __('All Sales Channels', 'mm-delete-woo-order-by-date'),
    'checkout' => __('Checkout', 'mm-delete-woo-order-by-date'),
    'rest-api' => __('REST API', 'mm-delete-woo-order-by-date'),
    'admin' => __('Admin', 'mm-delete-woo-order-by-date'),
    'import' => __('Import', 'mm-delete-woo-order-by-date')
);

// Get orders if search parameters are set (including default dates)
$orders = array();
$total_orders = 0;
$total_pages = 0;

// Always perform search when dates are set (either from URL or defaults)
if (!empty($from_date) || !empty($to_date) || $order_type !== 'all' || $sales_channel !== 'all' || $order_status !== 'all') {
    try {
        // Get plugin instance to access methods
        global $mm_delete_woo_order_plugin;
        if (!$mm_delete_woo_order_plugin) {
            $mm_delete_woo_order_plugin = new MM_Delete_Woo_Order_By_Date();
        }
        
        $orders = $mm_delete_woo_order_plugin->get_filtered_orders($from_date, $to_date, $order_type, $sales_channel, $order_status, $current_page, $per_page, $sort_by, $sort_order);
        $total_orders = $mm_delete_woo_order_plugin->get_total_filtered_orders($from_date, $to_date, $order_type, $sales_channel, $order_status);
        $total_pages = $per_page === -1 ? 1 : ceil($total_orders / $per_page);
    } catch (Exception $e) {
        $error_message = $e->getMessage();
    }
}

    // Display success/error messages
    if (isset($_GET['success'])) {
        $deleted_count = intval($_GET['success']);
        $deleted_ids = isset($_GET['deleted_ids']) ? explode(',', sanitize_text_field($_GET['deleted_ids'])) : array();
        
        echo '<div class="notice notice-success is-dismissible">';
        echo '<p><strong>' . sprintf(__('%d orders deleted successfully!', 'mm-delete-woo-order-by-date'), $deleted_count) . '</strong></p>';
        
        if (!empty($deleted_ids)) {
            echo '<p><strong>' . __('Deleted Order IDs:', 'mm-delete-woo-order-by-date') . '</strong> ';
            echo '<code>' . implode(', ', array_map('esc_html', $deleted_ids)) . '</code></p>';
        }
        
        echo '</div>';
    }

if (isset($_GET['error'])) {
    $error = sanitize_text_field($_GET['error']);
    if ($error === 'no_orders_selected') {
        echo '<div class="notice notice-error is-dismissible"><p>' . 
             __('No orders selected for deletion.', 'mm-delete-woo-order-by-date') . 
             '</p></div>';
    } else {
        echo '<div class="notice notice-error is-dismissible"><p>' . 
             sprintf(__('Error: %s', 'mm-delete-woo-order-by-date'), $error) . 
             '</p></div>';
    }
}

if (isset($_GET['errors'])) {
    $errors = explode('|', sanitize_text_field($_GET['errors']));
    if (!empty($errors)) {
        echo '<div class="notice notice-warning is-dismissible"><p>' . 
             __('Some orders were deleted, but errors occurred:', 'mm-delete-woo-order-by-date') . 
             '</p><ul>';
        foreach ($errors as $error) {
            echo '<li>' . esc_html($error) . '</li>';
        }
        echo '</ul></div>';
    }
}
?>

    <div class="wrap">
        <h1><?php _e('WooCommerce Order Manager (Bulk Delete)', 'mm-delete-woo-order-by-date'); ?></h1>
        
        <div class="notice notice-info">
            <p>
                <strong><?php _e('Important:', 'mm-delete-woo-order-by-date'); ?></strong>
                <?php _e('This tool allows you to delete WooCommerce orders based on date range and other filters. Deleted orders cannot be recovered. Use with caution.', 'mm-delete-woo-order-by-date'); ?>
            </p>
        </div>
        

    
    <!-- Total Orders Display -->
    <div class="mm-total-orders-display">
        <h3><?php 
            $total_all_orders = $mm_delete_woo_order_plugin->get_total_all_orders();
            printf(__('Total Orders: %d', 'mm-delete-woo-order-by-date'), $total_all_orders); 
        ?></h3>
        <p class="description"><?php _e('Total number of all orders in the system (not affected by date filters)', 'mm-delete-woo-order-by-date'); ?></p>
    </div>
    
    <!-- Search Form -->
    <div class="mm-search-form-container">
        <h2><?php _e('Search Orders', 'mm-delete-woo-order-by-date'); ?></h2>
        
        <form id="mm-order-search-form" class="mm-search-form" method="post" action="<?php echo admin_url('admin-post.php'); ?>">
            <?php wp_nonce_field('mm_search_woo_orders', 'mm_search_nonce'); ?>
            <input type="hidden" name="action" value="mm_search_woo_orders">
            
            <div class="mm-form-row">
                <div class="mm-form-group">
                    <label for="from_date"><?php _e('From Date:', 'mm-delete-woo-order-by-date'); ?></label>
                    <input type="text" id="from_date" name="from_date" class="mm-datepicker" placeholder="<?php _e('Select start date', 'mm-delete-woo-order-by-date'); ?>" value="<?php echo esc_attr($from_date); ?>" />
                    <small><?php _e('Default: 1 month ago', 'mm-delete-woo-order-by-date'); ?></small>
                </div>
                
                <div class="mm-form-group">
                    <label for="to_date"><?php _e('To Date:', 'mm-delete-woo-order-by-date'); ?></label>
                    <input type="text" id="to_date" name="to_date" class="mm-datepicker" placeholder="<?php _e('Select end date', 'mm-delete-woo-order-by-date'); ?>" value="<?php echo esc_attr($to_date); ?>" />
                    <small><?php _e('Default: Today', 'mm-delete-woo-order-by-date'); ?></small>
                </div>
            </div>
            
            <div class="mm-form-row">
                <div class="mm-form-group">
                    <label for="sales_channel"><?php _e('Sales Channel:', 'mm-delete-woo-order-by-date'); ?></label>
                    <select id="sales_channel" name="sales_channel">
                        <?php foreach ($sales_channels as $key => $label): ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected($sales_channel, $key); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mm-form-group">
                    <label for="order_status"><?php _e('Order Status:', 'mm-delete-woo-order-by-date'); ?></label>
                    <select id="order_status" name="order_status">
                        <?php foreach ($order_statuses as $key => $label): ?>
                            <option value="<?php echo esc_attr($key); ?>" <?php selected($order_status, $key); ?>><?php echo esc_html($label); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="mm-form-group">
                    <label for="per_page"><?php _e('Results per Page:', 'mm-delete-woo-order-by-date'); ?></label>
                    <input type="number" id="per_page" name="per_page" min="-1" max="500" placeholder="20" value="<?php echo esc_attr($per_page); ?>" />
                    <small><?php _e('-1 to show all results, 1-500 for pagination', 'mm-delete-woo-order-by-date'); ?></small>
                    <?php if ($per_page === -1): ?>
                        <div id="per-page-warning" class="notice notice-warning" style="margin-top: 5px;">
                            <p><strong><?php _e('Warning:', 'mm-delete-woo-order-by-date'); ?></strong> <?php _e('Showing all results (-1) may cause performance issues with very large datasets and could potentially cause database deletion processes to hang. Use with caution.', 'mm-delete-woo-order-by-date'); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="mm-form-actions">
                <button type="submit" class="button button-primary">
                    <?php _e('Search Orders', 'mm-delete-woo-order-by-date'); ?>
                </button>
                <a href="<?php echo admin_url('admin.php?page=mm-delete-woo-order-by-date'); ?>" class="button">
                    <?php _e('Clear Filters', 'mm-delete-woo-order-by-date'); ?>
                </a>
            </div>
        </form>
    </div>
    
    <?php if (!empty($orders) || (isset($error_message) && !empty($error_message))): ?>
        <!-- Results Container -->
        <div id="mm-results-container" class="mm-results-container">
            <div class="mm-results-header">
                <h2><?php printf(__('Search Results: %d', 'mm-delete-woo-order-by-date'), count($orders)); ?></h2>
                <div class="mm-results-actions">
                    <?php if (!empty($orders)): ?>
                        <div class="mm-action-buttons">
                            <button type="button" class="button button-danger" id="mm-delete-selected">
                                <?php _e('Delete Selected Orders', 'mm-delete-woo-order-by-date'); ?>
                            </button>
                            <button type="button" class="button" id="mm-select-all">
                                <?php _e('Select All', 'mm-delete-woo-order-by-date'); ?>
                            </button>
                            <button type="button" class="button" id="mm-deselect-all">
                                <?php _e('Deselect All', 'mm-delete-woo-order-by-date'); ?>
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (!empty($orders)): ?>
                <div class="mm-results-info">
                    <span><?php printf(__('Filtered Results: %d', 'mm-delete-woo-order-by-date'), $total_orders); ?></span>
                    <span id="mm-selected-count"> | <?php _e('Selected: 0', 'mm-delete-woo-order-by-date'); ?></span>
                </div>
                
                <div id="mm-orders-table-container">
                    <form id="mm-delete-orders-form" method="post" action="<?php echo admin_url('admin-post.php'); ?>">
                        <?php wp_nonce_field('mm_delete_woo_orders', 'mm_delete_nonce'); ?>
                        <input type="hidden" name="action" value="mm_delete_woo_orders">
                        
                        <table class="wp-list-table widefat fixed striped" id="mm-orders-table">
                            <thead>
                                <tr>
                                    <td class="manage-column column-cb check-column">
                                        <input type="checkbox" id="mm-select-all-checkbox" />
                                    </td>
                                    <th scope="col" class="manage-column column-order-number sortable <?php echo ($sort_by === 'order') ? 'sorted ' . $sort_order : ''; ?>">
                                        <a href="<?php echo add_query_arg(array('sort_by' => 'order', 'sort_order' => ($sort_by === 'order' && $sort_order === 'asc') ? 'desc' : 'asc'), remove_query_arg('paged')); ?>">
                                            <?php _e('Order', 'mm-delete-woo-order-by-date'); ?>
                                            <span class="sorting-indicator"></span>
                                        </a>
                                    </th>
                                    <th scope="col" class="manage-column column-date sortable <?php echo ($sort_by === 'date') ? 'sorted ' . $sort_order : ''; ?>">
                                        <a href="<?php echo add_query_arg(array('sort_by' => 'date', 'sort_order' => ($sort_by === 'date' && $sort_order === 'asc') ? 'desc' : 'asc'), remove_query_arg('paged')); ?>">
                                            <?php _e('Date', 'mm-delete-woo-order-by-date'); ?>
                                            <span class="sorting-indicator"></span>
                                        </a>
                                    </th>
                                    <th scope="col" class="manage-column column-status">
                                        <?php _e('Status', 'mm-delete-woo-order-by-date'); ?>
                                    </th>
                                    <th scope="col" class="manage-column column-total sortable <?php echo ($sort_by === 'total') ? 'sorted ' . $sort_order : ''; ?>">
                                        <a href="<?php echo add_query_arg(array('sort_by' => 'total', 'sort_order' => ($sort_by === 'total' && $sort_order === 'asc') ? 'desc' : 'asc'), remove_query_arg('paged')); ?>">
                                            <?php _e('Total', 'mm-delete-woo-order-by-date'); ?>
                                            <span class="sorting-indicator"></span>
                                        </a>
                                    </th>
                                    <th scope="col" class="manage-column column-customer">
                                        <?php _e('Customer', 'mm-delete-woo-order-by-date'); ?>
                                    </th>
                                    <th scope="col" class="manage-column column-email">
                                        <?php _e('Email', 'mm-delete-woo-order-by-date'); ?>
                                    </th>
                                    <th scope="col" class="manage-column column-sales-channel">
                                        <?php _e('Sales Channel', 'mm-delete-woo-order-by-date'); ?>
                                    </th>
                                </tr>
                            </thead>
                            <tbody id="mm-orders-tbody">
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td class="check-column">
                                            <input type="checkbox" class="mm-order-checkbox" name="order_ids[]" value="<?php echo esc_attr($order['id']); ?>" />
                                        </td>
                                        <td>
                                            <strong>#<?php echo esc_html($order['number']); ?></strong>
                                        </td>
                                        <td><?php echo esc_html($order['date']); ?></td>
                                        <td>
                                            <span class="mm-order-status mm-status-<?php echo esc_attr(strtolower(str_replace(' ', '-', $order['status']))); ?>">
                                                <?php echo esc_html($order['status']); ?>
                                            </span>
                                        </td>
                                        <td><?php echo wp_kses_post($order['total']); ?></td>
                                        <td><?php echo esc_html($order['customer']); ?></td>
                                        <td><?php echo esc_html($order['email']); ?></td>
                                        <td><?php echo esc_html($order['created_via']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </form>
                </div>
                
                <!-- Pagination -->
                <?php if ($total_pages > 1 && $per_page !== -1): ?>
                    <div class="mm-pagination" id="mm-pagination">
                        <div class="mm-pagination-info">
                            <span><?php printf(__('Page %d of %d', 'mm-delete-woo-order-by-date'), $current_page, $total_pages); ?></span>
                        </div>
                        <div class="mm-pagination-links" id="mm-pagination-links">
                            <?php
                                                    // Previous page
                        if ($current_page > 1) {
                            $prev_url = add_query_arg(array('paged' => $current_page - 1, 'sort_by' => $sort_by, 'sort_order' => $sort_order, 'per_page' => $per_page), $_SERVER['REQUEST_URI']);
                            echo '<a href="' . esc_url($prev_url) . '" class="mm-page-link">&laquo; ' . __('Previous', 'mm-delete-woo-order-by-date') . '</a>';
                        }
                        
                        // Page numbers
                        for ($i = 1; $i <= $total_pages; $i++) {
                            if ($i === $current_page) {
                                echo '<span class="mm-current-page">' . $i . '</span>';
                            } elseif ($i === 1 || $i === $total_pages || ($i >= $current_page - 2 && $i <= $current_page + 2)) {
                                $page_url = add_query_arg(array('paged' => $i, 'sort_by' => $sort_by, 'sort_order' => $sort_order, 'per_page' => $per_page), $_SERVER['REQUEST_URI']);
                                echo '<a href="' . esc_url($page_url) . '" class="mm-page-link">' . $i . '</a>';
                            } elseif ($i === $current_page - 3 || $i === $current_page + 3) {
                                echo '<span class="mm-ellipsis">...</span>';
                            }
                        }
                        
                        // Next page
                        if ($current_page < $total_pages) {
                            $next_url = add_query_arg(array('paged' => $current_page + 1, 'sort_by' => $sort_by, 'sort_order' => $sort_order, 'per_page' => $per_page), $_SERVER['REQUEST_URI']);
                            echo '<a href="' . esc_url($next_url) . '" class="mm-page-link">' . __('Next', 'mm-delete-woo-order-by-date') . ' &raquo;</a>';
                        }
                            ?>
                        </div>
                    </div>
                <?php elseif ($per_page === -1): ?>
                    <div class="mm-pagination-info">
                        <p><strong><?php _e('Showing all results (no pagination)', 'mm-delete-woo-order-by-date'); ?></strong></p>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    <?php elseif (!empty($from_date) || !empty($to_date) || $order_type !== 'all' || $sales_channel !== 'all' || $order_status !== 'all'): ?>
        <!-- No Results Message -->
        <div id="mm-no-results" class="mm-no-results">
            <p><?php _e('No orders found matching your criteria.', 'mm-delete-woo-order-by-date'); ?></p>
        </div>
    <?php endif; ?>
</div>

<!-- Delete Confirmation Modal -->
<div id="mm-delete-modal" class="mm-modal" style="display: none;">
    <div class="mm-modal-content">
        <div class="mm-modal-header">
            <h3><?php _e('Confirm Order Deletion', 'mm-delete-woo-order-by-date'); ?></h3>
            <button type="button" class="mm-modal-close" aria-label="<?php _e('Close', 'mm-delete-woo-order-by-date'); ?>">&times;</button>
        </div>
        <div class="mm-modal-body">
            <p><?php _e('Are you sure you want to delete the selected orders? This action cannot be undone.', 'mm-delete-woo-order-by-date'); ?></p>
            <p><strong><?php _e('Selected Orders:', 'mm-delete-woo-order-by-date'); ?></strong> <span id="mm-selected-orders-count"></span></p>
        </div>
        <div class="mm-modal-footer">
            <button type="button" class="button" id="mm-cancel-delete">
                <?php _e('Cancel', 'mm-delete-woo-order-by-date'); ?>
            </button>
            <button type="button" class="button button-danger" id="mm-confirm-delete">
                <?php _e('Delete Orders', 'mm-delete-woo-order-by-date'); ?>
            </button>
        </div>
    </div>
</div>

<!-- Processing Modal -->
<div id="mm-processing-modal" class="mm-modal" style="display: none;">
    <div class="mm-modal-content">
        <div class="mm-modal-header">
            <h3><?php _e('Processing Deletion', 'mm-delete-woo-order-by-date'); ?></h3>
            <button type="button" class="mm-modal-close" aria-label="<?php _e('Close', 'mm-delete-woo-order-by-date'); ?>">&times;</button>
        </div>
        <div class="mm-modal-body">
            <div class="mm-processing-content">
                <div class="spinner is-active"></div>
                <p id="mm-processing-message"><?php _e('Deleting selected orders...', 'mm-delete-woo-order-by-date'); ?></p>
            </div>
        </div>
    </div>
</div>

<!-- Completion Modal -->
<div id="mm-completion-modal" class="mm-modal" style="display: none;">
    <div class="mm-modal-content">
        <div class="mm-modal-header">
            <h3><?php _e('Deletion Complete', 'mm-delete-woo-order-by-date'); ?></h3>
            <button type="button" class="mm-modal-close" aria-label="<?php _e('Close', 'mm-delete-woo-order-by-date'); ?>">&times;</button>
        </div>
        <div class="mm-modal-body">
            <div class="mm-completion-content">
                <div class="mm-completion-icon">✓</div>
                <p id="mm-completion-message"><?php _e('Orders deleted successfully!', 'mm-delete-woo-order-by-date'); ?></p>
            </div>
        </div>
        <div class="mm-modal-footer">
            <button type="button" class="button button-primary" id="mm-close-completion">
                <?php _e('Close', 'mm-delete-woo-order-by-date'); ?>
            </button>
        </div>
    </div>
</div>
