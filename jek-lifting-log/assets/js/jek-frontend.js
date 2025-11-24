(function ($) {
	$(document).ready(function () {
		// Get Last Row Helper
		function getLastRow() {
			return $(".jek-set-row").last();
		}

		function getNextSetNumber() {
			var last = getLastRow();
			var lastNum = parseInt(last.find(".jek-set-number").val(), 10);
			if (isNaN(lastNum)) lastNum = 0;
			return lastNum + 1;
		}

		function cloneRow(copyExercise = true) {
			var last = getLastRow();
			var newRow = last.clone(false); // copy markup only, no events

			// ---- CLEAN DUPLICATE IDS ----
			newRow.find("[id]").each(function () {
				$(this).removeAttr("id"); // IDs must never be duplicated
			});

			// ---- GET LAST SET DATA ----
			var lastExercise = last.find(".jek-workout-select").val();
			var lastWeight = last.find(".jek-weight").val();
			var lastReps = last.find(".jek-reps").val();

			// ---- DETERMINE NEXT SET NUMBER ----
			var nextSetNumber = getNextSetNumber();

			// ---- SET EXERCISE FIELD ----
			if (copyExercise) {
				newRow.find(".jek-workout-select").val(lastExercise);
			} else {
				newRow.find(".jek-workout-select").val("");
			}

			// ---- SET WEIGHT + REPS ----
			if (copyExercise) {
				newRow.find(".jek-weight").val(lastWeight);
				newRow.find(".jek-reps").val(lastReps);
			} else {
				newRow.find(".jek-weight").val("");
				newRow.find(".jek-reps").val("");
			}

			// ---- SET NUMBER ----
			if (copyExercise) {
				newRow.find(".jek-set-number").val(nextSetNumber);
				newRow.attr("data-row-index", nextSetNumber);
			} else {
				newRow.find(".jek-set-number").val("1");
				newRow.attr("data-row-index", 1);
			}

			// ---- CLEAN CSS / STATE ----
			newRow.removeClass("error highlighted editing");

			// ---- APPEND ROW ----
			$("#jek-sets-wrapper").append(newRow);

			// ---- OPTIONAL INITIALIZATION ----
			if (typeof initNewSetRow === "function") {
				initNewSetRow(newRow);
			}
			return newRow;
		}

		// Add Set (Same Exercise)
		$("#jek-add-set").on("click", function (e) {
			e.preventDefault();
			let row = cloneRow(true);
			row.find(".jek-weight").focus();
		});

		// Add New Exercise (same logic except blank exercise)
		$("#jek-add-new-exercise").on("click", function (e) {
			e.preventDefault();
			let row = cloneRow(false); // per your instruction, keep same exercise
			row.find(".jek-workout-select").focus();
		});

		// Remove button
		$(document).on("click", ".jek-remove-set", function () {
			if ($(".jek-set-row").length > 1) {
				$(this).closest(".jek-set-row").remove();
			} else {
				// reset instead of remove last row
				var r = $(this).closest(".jek-set-row");
				r.find("input").val("");
				r.find("select").val("");
				r.find(".jek-set-number").val(1);
			}
		});
	});
})(jQuery);