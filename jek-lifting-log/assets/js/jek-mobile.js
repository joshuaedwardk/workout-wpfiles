jQuery(function ($) {
	// Open panel when clicking any select
	$(document).on("focus", ".jek-workout-select", function () {
		$("#jek-mobile-select-panel").removeClass("hidden");
		window.jekActiveSelect = this;
	});

	// Close panel
	$("#jek-mobile-close").on("click", function () {
		$("#jek-mobile-select-panel").addClass("hidden");
	});

	// Selecting an exercise
	$(document).on("click", ".jek-mobile-exercise-item", function () {
		const id = $(this).data("id");
		const title = $(this).data("title");

		if (window.jekActiveSelect) {
			$(window.jekActiveSelect).val(id).trigger("change");
		}

		$("#jek-mobile-select-panel").addClass("hidden");
	});
});