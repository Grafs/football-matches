/**
 * Frontend Scripts
 *
 * JavaScript for frontend functionality.
 *
 * @package FootballData
 */

(function($) {
	'use strict';

	$(document).ready(function() {

		/**
		 * Initialize tooltips if needed
		 */
		function initTooltips() {
			// Add any tooltip functionality here if needed in future
		}

		/**
		 * Handle responsive table behavior
		 */
		function handleResponsiveTables() {
			$('.football-table').each(function() {
				var $table = $(this);
				var $wrapper = $table.closest('.football-table-wrapper');

				// Check if table overflows
				if ($table.width() > $wrapper.width()) {
					$wrapper.addClass('has-scroll');
				}
			});
		}

		/**
		 * Add data labels for mobile card layout
		 */
		function addMobileLabels() {
			if ($(window).width() <= 480) {
				$('.matches-table tbody tr').each(function() {
					$(this).find('td').each(function(index) {
						var $th = $(this).closest('table').find('thead th').eq(index);
						var label = $th.text();
						$(this).attr('data-label', label);
					});
				});
			}
		}

		/**
		 * Highlight live matches
		 */
		function highlightLiveMatches() {
			$('.match-status-live, .match-status-in_play').addClass('is-live');
		}

		/**
		 * Initialize all functions
		 */
		function init() {
			initTooltips();
			handleResponsiveTables();
			addMobileLabels();
			highlightLiveMatches();
		}

		// Run on load
		init();

		// Re-run on window resize (debounced)
		var resizeTimer;
		$(window).on('resize', function() {
			clearTimeout(resizeTimer);
			resizeTimer = setTimeout(function() {
				handleResponsiveTables();
				addMobileLabels();
			}, 250);
		});

	});

})(jQuery);
