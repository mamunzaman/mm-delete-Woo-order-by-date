# WooCommerce Order Manager (Bulk Delete)

A powerful WordPress plugin to manage and bulk delete WooCommerce orders by date range with advanced filtering options and comprehensive audit logging.

## Features

### Core Functionality

- **Date Range Filtering**: Delete orders within specific date ranges with smart defaults
- **Advanced Filters**: Filter by order status and sales channel
- **Bulk Operations**: Select and delete multiple orders at once
- **Physical Search**: Uses URL parameters for better performance and bookmarking
- **Pagination Support**: Navigate through large result sets efficiently
- **Sorting Options**: Sort results by Date, Order, or Total in ascending or descending order
- **Results Count Display**: Shows exact number of results found
- **Enhanced Deletion Flow**: Processing and completion feedback modals

### New Features (v1.0.0)

- **Physical Search System**: Replaced AJAX search with URL-based search for better performance
- **Sorting Options**: Sort results by Date, Order, or Total in ascending or descending order
- **Improved Deletion Notices**: Shows count and IDs of deleted orders after deletion
- **Fixed Checkbox Selection**: Resolved issues with order selection and deletion

## Installation

1. Upload the plugin files to `/wp-content/plugins/mm-delete-woo-order-by-date/`
2. Activate the plugin through the 'Plugins' screen in WordPress
3. Ensure WooCommerce is installed and activated
4. Navigate to WooCommerce > Order Manager (Bulk Delete)

## Usage

### Deleting Orders

1. Go to **WooCommerce > Order Manager (Bulk Delete)**
2. Set your search criteria (date range, status, payment method, etc.)
3. Click "Search Orders" to find matching orders
4. Select the orders you want to delete using checkboxes
5. Click "Delete Selected Orders" and confirm

### Search Options

- **Date Range**: Select from and to dates
- **Order Status**: Filter by order status (completed, pending, etc.)
- **Sales Channel**: Filter by how the order was created
- **Results per Page**: Set how many orders to display per page (-1 for all results, 1-500 for pagination)

### Sorting Options

- **Clickable Column Headers**: Click on Order, Date, or Total column headers to sort
- **Automatic Direction Toggle**: Click again to reverse sort order
- **Visual Indicators**: Clear visual feedback showing current sort column and direction

## Requirements

- WordPress 5.0 or higher
- WooCommerce 5.0 or higher
- PHP 7.4 or higher

## Security

- Requires `manage_woocommerce` capability
- Nonce verification on all forms
- Input sanitization and validation
- Comprehensive error handling

## Technical Details

### Search System

- Physical search using URL parameters instead of AJAX
- Better performance for large datasets
- Bookmarkable search results
- Proper pagination support

### Order Deletion

- Handles errors gracefully
- Provides detailed feedback on operation results
- Maintains data integrity

## Changelog

### Version 1.0.0

- Initial release
- Physical search system with URL parameters
- Comprehensive order deletion logging
- Dedicated deletion logs page
- Fixed checkbox selection issues
- Enhanced pagination support
- Improved error handling and user feedback
- Added clickable column sorting for Order, Date, and Total columns
- Added dynamic results per page configuration (1-500)
- Added search results count display
- Added deletion processing and completion modals
- Removed Payment Method column and order limit filters
- Removed deletion logs functionality
- Improved plugin notice positioning
- Fixed menu positioning to appear after WooCommerce Settings
- Fixed "To Date" search query functionality
- Fixed PHP Fatal error with date filtering in WooCommerce
- Added smart default dates (1 month ago to today)
- Fixed "Deletion Complete" popup appearing after search operations
- Added option to show all results (-1) with persistent performance warning
- Enhanced modal close functionality with manual close buttons
- Removed auto-hide from completion popup for better user control
- Removed unnecessary "Active Filters" notice for cleaner interface
- Enhanced warning message visibility and styling for -1 results option
- Fixed warning message disappearing issue for persistent visibility
- Moved "Total Orders" display to top of page showing all orders count

## Support

For support and feature requests, please visit our website or contact our development team.

## License

This plugin is licensed under the GPL v2 or later.

## Disclaimer

**WARNING**: This plugin permanently deletes WooCommerce orders. Deleted orders cannot be recovered. Always backup your database before using this plugin and test thoroughly in a development environment.

## Credits

Developed by Mamunuzzaman for Miraculix Lab.
