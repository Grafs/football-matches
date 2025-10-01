/**
 * Admin Scripts
 *
 * JavaScript for plugin admin settings page.
 *
 * @package FootballData
 */

(function($) {
	'use strict';

	$(document).ready(function() {

		/**
		 * Test API connection
		 */
		$('#football-data-test-connection').on('click', function(e) {
			e.preventDefault();

			var $button = $(this);
			var $message = $('#connection-test-message');
			var apiKey = $('#football_data_api_key').val();

			if (!apiKey) {
				$message
					.removeClass('success loading')
					.addClass('error')
					.text(footballDataAdmin.connectionFailed + 'API key is required.')
					.show();
				return;
			}

			// Show loading state
			$button.addClass('loading').prop('disabled', true);
			$message
				.removeClass('success error')
				.addClass('loading')
				.text(footballDataAdmin.testingConnection)
				.show();

			// Make AJAX request
			$.ajax({
				url: footballDataAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'football_data_test_connection',
					nonce: footballDataAdmin.nonce,
					api_key: apiKey
				},
				success: function(response) {
					$button.removeClass('loading').prop('disabled', false);

					if (response.success) {
						$message
							.removeClass('error loading')
							.addClass('success')
							.text(footballDataAdmin.connectionSuccess);
					} else {
						$message
							.removeClass('success loading')
							.addClass('error')
							.text(footballDataAdmin.connectionFailed + response.data.message);
					}
				},
				error: function() {
					$button.removeClass('loading').prop('disabled', false);
					$message
						.removeClass('success loading')
						.addClass('error')
						.text(footballDataAdmin.connectionFailed + 'Network error.');
				}
			});
		});

		/**
		 * Clear cache
		 */
		$('#football-data-clear-cache').on('click', function(e) {
			e.preventDefault();

			if (!confirm('Are you sure you want to clear all cached data?')) {
				return;
			}

			var $button = $(this);
			var $message = $('#cache-clear-message');

			// Show loading state
			$button.addClass('loading').prop('disabled', true);
			$message
				.removeClass('success error')
				.addClass('loading')
				.text(footballDataAdmin.clearingCache)
				.show();

			// Make AJAX request
			$.ajax({
				url: footballDataAdmin.ajaxUrl,
				type: 'POST',
				data: {
					action: 'football_data_clear_cache',
					nonce: footballDataAdmin.nonce
				},
				success: function(response) {
					$button.removeClass('loading').prop('disabled', false);

					if (response.success) {
						$message
							.removeClass('error loading')
							.addClass('success')
							.text(response.data.message);

						// Reload page after 2 seconds to update cache stats
						setTimeout(function() {
							location.reload();
						}, 2000);
					} else {
						$message
							.removeClass('success loading')
							.addClass('error')
							.text(footballDataAdmin.cacheClearFailed + response.data.message);
					}
				},
				error: function() {
					$button.removeClass('loading').prop('disabled', false);
					$message
						.removeClass('success loading')
						.addClass('error')
						.text(footballDataAdmin.cacheClearFailed);
				}
			});
		});

		/**
		 * Auto-hide success messages after 5 seconds
		 */
		setTimeout(function() {
			$('.notice.is-dismissible').fadeOut();
		}, 5000);

	});

})(jQuery);
