/**
 * Admin JavaScript for MM Delete WooCommerce Orders by Date
 *
 * @package MM_Delete_Woo_Order_By_Date
 */

jQuery(document).ready(function ($) {
  "use strict";

  // Initialize date pickers
  $(".mm-datepicker").datepicker({
    dateFormat: "yy-mm-dd",
    changeMonth: true,
    changeYear: true,
    yearRange: "-10:+1",
    showButtonPanel: true,
    closeText: "Clear",
    currentText: "Today",
    monthNames: [
      "January",
      "February",
      "March",
      "April",
      "May",
      "June",
      "July",
      "August",
      "September",
      "October",
      "November",
      "December",
    ],
    monthNamesShort: [
      "Jan",
      "Feb",
      "Mar",
      "Apr",
      "May",
      "Jun",
      "Jul",
      "Aug",
      "Sep",
      "Oct",
      "Nov",
      "Dec",
    ],
    dayNames: [
      "Sunday",
      "Monday",
      "Tuesday",
      "Wednesday",
      "Thursday",
      "Friday",
      "Saturday",
    ],
    dayNamesShort: ["Sun", "Mon", "Tue", "Wed", "Thu", "Fri", "Sat"],
    dayNamesMin: ["Su", "Mo", "Tu", "We", "Th", "Fr", "Sa"],
  });

  // Variables
  let selectedOrders = [];

  // Select all orders
  $("#mm-select-all").on("click", function () {
    $(".mm-order-checkbox").prop("checked", true);
    updateSelectedCount();
    updateDeleteButton();
  });

  // Deselect all orders
  $("#mm-deselect-all").on("click", function () {
    $(".mm-order-checkbox").prop("checked", false);
    updateSelectedCount();
    updateDeleteButton();
  });

  // Select all checkbox
  $("#mm-select-all-checkbox").on("change", function () {
    $(".mm-order-checkbox").prop("checked", this.checked);
    updateSelectedCount();
    updateDeleteButton();
  });

  // Individual order checkbox
  $(document).on("change", ".mm-order-checkbox", function () {
    updateSelectedCount();
    updateDeleteButton();
    updateSelectAllCheckbox();
  });

  // Delete selected orders
  $("#mm-delete-selected").on("click", function () {
    if (selectedOrders.length === 0) {
      alert(mmDeleteWooOrder.strings.no_orders_selected);
      return;
    }
    showDeleteModal();
  });

  // Confirm delete
  $("#mm-confirm-delete").on("click", function () {
    showProcessingModal();
    deleteSelectedOrders();
  });

  // Cancel delete
  $("#mm-cancel-delete").on("click", function () {
    hideDeleteModal();
  });

  // Close completion modal
  $("#mm-close-completion").on("click", function () {
    hideCompletionModal();
  });

  // Close modal on outside click
  $(window).on("click", function (e) {
    if ($(e.target).hasClass("mm-modal")) {
      hideDeleteModal();
    }
  });

  /**
   * Delete selected orders using form submission
   */
  function deleteSelectedOrders() {
    if (selectedOrders.length === 0) {
      alert(mmDeleteWooOrder.strings.no_orders_selected);
      return;
    }

    // Update the form with selected order IDs
    const form = $("#mm-delete-orders-form");
    const orderIdsInput = form.find('input[name="order_ids[]"]');

    // Uncheck all checkboxes first
    orderIdsInput.prop("checked", false);

    // Check only the selected ones
    selectedOrders.forEach(function (orderId) {
      form
        .find(`input[name="order_ids[]"][value="${orderId}"]`)
        .prop("checked", true);
    });

    // Submit the form
    form.submit();
  }

  /**
   * Update selected count
   */
  function updateSelectedCount() {
    selectedOrders = [];
    $(".mm-order-checkbox:checked").each(function () {
      selectedOrders.push($(this).val());
    });

    $("#mm-selected-count").text(` | Selected: ${selectedOrders.length}`);
    $("#mm-selected-orders-count").text(selectedOrders.length);
  }

  /**
   * Update delete button state
   */
  function updateDeleteButton() {
    $("#mm-delete-selected").prop("disabled", selectedOrders.length === 0);
  }

  /**
   * Update select all checkbox state
   */
  function updateSelectAllCheckbox() {
    const totalCheckboxes = $(".mm-order-checkbox").length;
    const checkedCheckboxes = $(".mm-order-checkbox:checked").length;

    if (checkedCheckboxes === 0) {
      $("#mm-select-all-checkbox")
        .prop("indeterminate", false)
        .prop("checked", false);
    } else if (checkedCheckboxes === totalCheckboxes) {
      $("#mm-select-all-checkbox")
        .prop("indeterminate", false)
        .prop("checked", true);
    } else {
      $("#mm-select-all-checkbox").prop("indeterminate", true);
    }
  }

  /**
   * Show delete confirmation modal
   */
  function showDeleteModal() {
    $("#mm-delete-modal").show();
  }

  /**
   * Hide delete confirmation modal
   */
  function hideDeleteModal() {
    $("#mm-delete-modal").hide();
  }

  /**
   * Show processing modal
   */
  function showProcessingModal() {
    hideDeleteModal();
    $("#mm-processing-modal").show();
  }

  /**
   * Hide processing modal
   */
  function hideProcessingModal() {
    $("#mm-processing-modal").hide();
  }

  /**
   * Show completion modal
   */
  function showCompletionModal(message) {
    hideProcessingModal();
    if (message) {
      $("#mm-completion-message").text(message);
    }
    $("#mm-completion-modal").show();

    // No auto-hide - user must close manually
  }

  /**
   * Hide completion modal
   */
  function hideCompletionModal() {
    $("#mm-completion-modal").hide();
  }

  // Initialize on page load
  updateSelectedCount();
  updateDeleteButton();
  updateSelectAllCheckbox();

  // Handle per_page warning message - always show when -1 is used
  $("#per_page").on("input", function () {
    const value = parseInt($(this).val());
    const warning = $("#per-page-warning");

    if (value === -1) {
      warning.show();
      // Force display and prevent hiding
      warning.css("display", "block");
      warning.css("visibility", "visible");
      warning.css("opacity", "1");
      warning.attr("data-visible", "true");
    } else {
      warning.hide();
      warning.attr("data-visible", "false");
    }
  });

  // Check initial value on page load and ensure warning is visible if -1
  $(document).ready(function () {
    // Small delay to ensure DOM is fully loaded
    setTimeout(function () {
      const initialValue = parseInt($("#per_page").val());
      const warning = $("#per-page-warning");

      if (initialValue === -1 && warning.length > 0) {
        warning.show();
        // Force display to ensure visibility
        warning.css("display", "block");
        warning.css("visibility", "visible");
        warning.css("opacity", "1");
        warning.attr("data-visible", "true");
      }
    }, 100);

    // Set up a continuous check to ensure warning stays visible
    if (parseInt($("#per_page").val()) === -1) {
      setInterval(function () {
        const warning = $("#per-page-warning");
        const currentValue = parseInt($("#per_page").val());

        if (currentValue === -1 && warning.length > 0) {
          if (warning.is(":hidden") || warning.css("display") === "none") {
            warning.show();
            warning.css("display", "block");
            warning.css("visibility", "visible");
            warning.css("opacity", "1");
            warning.attr("data-visible", "true");
          }
        }
      }, 1000); // Check every second
    }

    // Set up mutation observer to detect if warning is removed or modified
    if (parseInt($("#per_page").val()) === -1) {
      const warning = $("#per-page-warning")[0];
      if (warning) {
        const observer = new MutationObserver(function (mutations) {
          mutations.forEach(function (mutation) {
            if (
              mutation.type === "attributes" &&
              (mutation.attributeName === "style" ||
                mutation.attributeName === "class")
            ) {
              const currentValue = parseInt($("#per_page").val());
              if (currentValue === -1) {
                const warningElement = $("#per-page-warning");
                if (warningElement.length > 0) {
                  warningElement.show();
                  warningElement.css("display", "block");
                  warningElement.css("visibility", "visible");
                  warningElement.css("opacity", "1");
                  warningElement.attr("data-visible", "true");
                }
              }
            }
          });
        });

        observer.observe(warning, {
          attributes: true,
          attributeFilter: ["style", "class"],
        });
      }
    }
  });

  // Handle close buttons for all modals
  $(".mm-modal-close").on("click", function () {
    $(this).closest(".mm-modal").hide();
  });

  // Check for success messages and show completion modal
  function checkForSuccessMessages() {
    const successNotice = $(".notice.notice-success");
    if (successNotice.length > 0) {
      // Only show completion modal for deletion success, not search success
      const noticeText = successNotice.find("p:first").text();
      if (
        noticeText.includes("deleted successfully") ||
        noticeText.includes("Deleted Order IDs")
      ) {
        showCompletionModal(noticeText);
        successNotice.hide(); // Hide the notice since we're showing the modal
      }
    }
  }

  // Check for success messages on page load
  checkForSuccessMessages();

  // Auto-dismiss notices after 5 seconds (excluding important notice)
  setTimeout(function () {
    $(".notice:not(.notice-info)").fadeOut();
  }, 5000);
});
