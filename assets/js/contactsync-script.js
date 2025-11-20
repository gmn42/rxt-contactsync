/*!
 CONTACTSYNC Script
*/

jQuery(document).ready(function ($) {

  $("#contactsync_load_more_button").click(function () {
    var currentPage = $(this).data("current-page");
    var maxPages = $(this).data("max-pages");
    var records_per_page = $(this).data("records-per-page");
    var nextPage = currentPage + 1;
    var nonce = $(this).data("nonce");
    $.ajax({
      url: contactsync_ajax.ajax_url,
      type: "POST",
      data: {
        action: "contactsync_load_more_contacts",
        page: nextPage,
        contactsync_load_more_nonce: nonce,
        records_per_page:records_per_page
      },
      success: function (response) {
        $(".contactsync_contacts_table tbody").append(response);
        if (nextPage >= maxPages) {
          $("#contactsync_load_more_button").hide();
        } else {
          $("#contactsync_load_more_button").data("current-page", nextPage);
        }
      },
    });
  });

  if (
    window.location.href.indexOf("admin.php?page=contactsync-main-menu") !== -1 &&
    contactsync_ajax.cron_running === "yes"
  ) {
    setTimeout(function () {
      location.reload();
    }, 60000);
  }

  if (contactsync_ajax.cron_running === "yes") {
    $("#contactsync_sync_button").html(
      "Syncing... <span class='contactsync_btn_ring'></span>"
    );
    $("#contactsync_sync_button").prop("disabled", true);
    $(".contactsync_btn_ring").show();
  }

  $("#contactsync_sync_button").click(function () {
    // Check if cron is running
    if (contactsync_ajax.cron_running === "no") {
      $.ajax({
        url: contactsync_ajax.ajax_url,
        method: "POST",
        data: {
          action: "contactsync_start_cron",
        },
        success: function (response) {
          if (response.success) {
            alert(response.data);
            $("#contactsync_sync_button").prop("disabled", true);
            $("#contactsync_sync_button").html(
              "Syncing... <span class='contactsync_btn_ring'></span>"
            );
            $(".contactsync_btn_ring").show();
            location.reload();
          } else {
            alert("Failed to start contact synchronization.");
          }
        },
        error: function () {
          alert("An error occurred while starting the synchronization.");
        },
      });
    } else {
      alert("Contact synchronization is already running.");
    }
  });

  $('.contactsync-order-sync').on('click', function(e) {
    e.preventDefault();
    
    const button = $(this);
    const orderId = button.data('order-id');
    
    button.prop('disabled', true);
    button.text('Syncing...');
    
    $.ajax({
        url: contactsync_ajax.ajax_url,
        type: 'POST',
        data: {
            action: 'contactsync_order_sync_contact',
            order_id: orderId,
            nonce: contactsync_ajax.nonce
        },
        success: function(response) {
            if (response.success) {
                button.text('Synced');
                button.addClass('button-primary').prop('disabled', false);
            } else {
                button.text('Retry Sync');
                button.removeClass('button-disabled').prop('disabled', false);
                button.addClass('button-secondary');
                alert(response.data);
            }
        },
        error: function() {
            button.text('Retry Sync');
            button.removeClass('button-disabled').prop('disabled', false);
            button.addClass('button-secondary');
            alert('Error occurred while syncing contact');
        }
    });
  });
});
