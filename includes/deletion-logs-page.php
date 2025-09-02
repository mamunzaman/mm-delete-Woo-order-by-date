<?php
/**
 * Deletion logs page template for MM Delete WooCommerce Orders by Date
 *
 * @package MM_Delete_Woo_Order_By_Date
 */

// Prevent direct access
if (!defined('ABSPATH')) {
    exit;
}

// Get current page for pagination
$current_page = isset($_GET['paged']) ? max(1, intval($_GET['paged'])) : 1;
$per_page = 20;

// Get plugin instance to access methods
global $mm_delete_woo_order_plugin;
if (!$mm_delete_woo_order_plugin) {
    $mm_delete_woo_order_plugin = new MM_Delete_Woo_Order_By_Date();
}

// Get deletion logs
$logs_data = $mm_delete_woo_order_plugin->get_deletion_logs($current_page, $per_page);
$logs = $logs_data['logs'];
$total_logs = $logs_data['total'];
$total_pages = $logs_data['pages'];

// Display page title and description
?>
<div class="wrap">
    <h1><?php echo esc_html(get_admin_page_title()); ?></h1>
    
    <div class="notice notice-info">
        <p>
            <strong><?php _e('Audit Trail:', 'mm-delete-woo-order-by-date'); ?></strong>
            <?php _e('This page displays a complete log of all WooCommerce orders that have been deleted using this plugin. Each entry shows what was deleted, when it was deleted, and who deleted it.', 'mm-delete-woo-order-by-date'); ?>
        </p>
    </div>
    
    <?php if (empty($logs)): ?>
        <!-- No Logs Message -->
        <div class="mm-no-logs">
            <div class="mm-no-logs-content">
                <div class="mm-no-logs-icon">
                    <span class="dashicons dashicons-clipboard"></span>
                </div>
                <h3><?php _e('No Deletion Logs Found', 'mm-delete-woo-order-by-date'); ?></h3>
                <p><?php _e('No orders have been deleted yet, or the deletion logs table has not been created.', 'mm-delete-woo-order-by-date'); ?></p>
                <a href="<?php echo admin_url('admin.php?page=mm-delete-woo-order-by-date'); ?>" class="button button-primary">
                    <?php _e('Go to Delete Orders Page', 'mm-delete-woo-order-by-date'); ?>
                </a>
            </div>
        </div>
    <?php else: ?>
        <!-- Logs Summary -->
        <div class="mm-logs-summary">
            <div class="mm-summary-item">
                <span class="mm-summary-number"><?php echo number_format($total_logs); ?></span>
                <span class="mm-summary-label"><?php _e('Total Deleted Orders', 'mm-delete-woo-order-by-date'); ?></span>
            </div>
            <div class="mm-summary-item">
                <span class="mm-summary-number"><?php echo count(array_unique(array_column($logs, 'deleted_by'))); ?></span>
                <span class="mm-summary-label"><?php _e('Users Who Deleted Orders', 'mm-delete-woo-order-by-date'); ?></span>
            </div>
            <div class="mm-summary-item">
                <span class="mm-summary-number"><?php echo count(array_unique(array_column($logs, 'payment_method'))); ?></span>
                <span class="mm-summary-label"><?php _e('Payment Methods Affected', 'mm-delete-woo-order-by-date'); ?></span>
            </div>
        </div>
        
        <!-- Logs Table -->
        <div class="mm-logs-container">
            <div class="mm-logs-header">
                <h2><?php _e('Deletion Logs', 'mm-delete-woo-order-by-date'); ?></h2>
                <div class="mm-logs-actions">
                    <a href="<?php echo admin_url('admin.php?page=mm-delete-woo-order-by-date'); ?>" class="button">
                        <?php _e('Back to Delete Orders', 'mm-delete-woo-order-by-date'); ?>
                    </a>
                </div>
            </div>
            
            <div class="mm-logs-info">
                <span><?php printf(__('Showing %d-%d of %d logs', 'mm-delete-woo-order-by-date'), 
                    (($current_page - 1) * $per_page) + 1, 
                    min($current_page * $per_page, $total_logs), 
                    $total_logs); ?></span>
            </div>
            
            <div class="mm-logs-table-container">
                <table class="wp-list-table widefat fixed striped" id="mm-logs-table">
                    <thead>
                        <tr>
                            <th scope="col" class="manage-column column-order-number">
                                <?php _e('Order', 'mm-delete-woo-order-by-date'); ?>
                            </th>
                            <th scope="col" class="manage-column column-order-date">
                                <?php _e('Order Date', 'mm-delete-woo-order-by-date'); ?>
                            </th>
                            <th scope="col" class="manage-column column-order-status">
                                <?php _e('Status', 'mm-delete-woo-order-by-date'); ?>
                            </th>
                            <th scope="col" class="manage-column column-order-total">
                                <?php _e('Total', 'mm-delete-woo-order-by-date'); ?>
                            </th>
                            <th scope="col" class="manage-column column-customer">
                                <?php _e('Customer', 'mm-delete-woo-order-by-date'); ?>
                            </th>
                            <th scope="col" class="manage-column column-payment-method">
                                <?php _e('Payment Method', 'mm-delete-woo-order-by-date'); ?>
                            </th>
                            <th scope="col" class="manage-column column-sales-channel">
                                <?php _e('Sales Channel', 'mm-delete-woo-order-by-date'); ?>
                            </th>
                            <th scope="col" class="manage-column column-deleted-by">
                                <?php _e('Deleted By', 'mm-delete-woo-order-by-date'); ?>
                            </th>
                            <th scope="col" class="manage-column column-deleted-at">
                                <?php _e('Deleted At', 'mm-delete-woo-order-by-date'); ?>
                            </th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($logs as $log): ?>
                            <tr>
                                <td>
                                    <strong>#<?php echo esc_html($log['order_number']); ?></strong>
                                    <br>
                                    <small class="mm-order-id">ID: <?php echo esc_html($log['order_id']); ?></small>
                                </td>
                                <td>
                                    <?php 
                                    if (!empty($log['order_date'])) {
                                        $order_date = new DateTime($log['order_date']);
                                        echo esc_html($order_date->format('M j, Y'));
                                        echo '<br><small>' . esc_html($order_date->format('g:i A')) . '</small>';
                                    } else {
                                        echo '<em>' . __('N/A', 'mm-delete-woo-order-by-date') . '</em>';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <span class="mm-order-status mm-status-<?php echo esc_attr(strtolower(str_replace(' ', '-', $log['order_status']))); ?>">
                                        <?php echo esc_html($log['order_status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <strong><?php echo esc_html(wc_price($log['order_total'])); ?></strong>
                                </td>
                                <td>
                                    <div class="mm-customer-info">
                                        <strong><?php echo esc_html($log['customer_name']); ?></strong>
                                        <br>
                                        <small><?php echo esc_html($log['customer_email']); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <?php echo esc_html($log['payment_method']); ?>
                                </td>
                                <td>
                                    <?php 
                                    $channel_labels = array(
                                        'checkout' => __('Checkout', 'mm-delete-woo-order-by-date'),
                                        'rest-api' => __('REST API', 'mm-delete-woo-order-by-date'),
                                        'admin' => __('Admin', 'mm-delete-woo-order-by-date'),
                                        'import' => __('Import', 'mm-delete-woo-order-by-date')
                                    );
                                    $channel = $log['sales_channel'];
                                    echo esc_html(isset($channel_labels[$channel]) ? $channel_labels[$channel] : $channel);
                                    ?>
                                </td>
                                <td>
                                    <div class="mm-user-info">
                                        <strong><?php echo esc_html($log['deleted_by_user']); ?></strong>
                                        <br>
                                        <small><?php echo esc_html(sprintf(__('User ID: %d', 'mm-delete-woo-order-by-date'), $log['deleted_by'])); ?></small>
                                    </div>
                                </td>
                                <td>
                                    <?php 
                                    $deleted_date = new DateTime($log['deleted_at']);
                                    echo esc_html($deleted_date->format('M j, Y'));
                                    echo '<br><small>' . esc_html($deleted_date->format('g:i A')) . '</small>';
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <!-- Pagination -->
            <?php if ($total_pages > 1): ?>
                <div class="mm-pagination" id="mm-pagination">
                    <div class="mm-pagination-info">
                        <span><?php printf(__('Page %d of %d', 'mm-delete-woo-order-by-date'), $current_page, $total_pages); ?></span>
                    </div>
                    <div class="mm-pagination-links" id="mm-pagination-links">
                        <?php
                        // Previous page
                        if ($current_page > 1) {
                            $prev_url = add_query_arg('paged', $current_page - 1, $_SERVER['REQUEST_URI']);
                            echo '<a href="' . esc_url($prev_url) . '" class="mm-page-link">&laquo; ' . __('Previous', 'mm-delete-woo-order-by-date') . '</a>';
                        }
                        
                        // Page numbers
                        for ($i = 1; $i <= $total_pages; $i++) {
                            if ($i === $current_page) {
                                echo '<span class="mm-current-page">' . $i . '</span>';
                            } elseif ($i === 1 || $i === $total_pages || ($i >= $current_page - 2 && $i <= $current_page + 2)) {
                                $page_url = add_query_arg('paged', $i, $_SERVER['REQUEST_URI']);
                                echo '<a href="' . esc_url($page_url) . '" class="mm-page-link">' . $i . '</a>';
                            } elseif ($i === $current_page - 3 || $i === $current_page + 3) {
                                echo '<span class="mm-ellipsis">...</span>';
                            }
                        }
                        
                        // Next page
                        if ($current_page < $total_pages) {
                            $next_url = add_query_arg('paged', $current_page + 1, $_SERVER['REQUEST_URI']);
                            echo '<a href="' . esc_url($next_url) . '" class="mm-page-link">' . __('Next', 'mm-delete-woo-order-by-date') . ' &raquo;</a>';
                        }
                        ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</div>
