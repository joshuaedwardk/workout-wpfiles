(function ($) {

	// ===============================
	//  TYPEAHEAD (INLINE SEARCH)
	// ===============================
	function attachTypeahead(row) {
		const $input = $(row).find(".jek-typeahead-input");
		const $hidden = $(row).find(".jek-selected-workout-id");
		const $results = $(row).find(".jek-typeahead-results");

		let debounceTimer = null;

		$input.on("input", function () {
			const q = $(this).val().trim();

			// hide if empty
			if (!q) {
				$results.empty().addClass("jek-hidden");
				return;
			}

			clearTimeout(debounceTimer);

			debounceTimer = setTimeout(function () {
				$.ajax({
					url: jek_frontend.ajax_url,
					method: "GET",
					data: {
						action: "jek_search_workouts",
						nonce: jek_frontend.nonce,
						q: q
					},
					success: function (res) {
						if (!res.success) return;

						const items = res.data;
						$results.empty().removeClass("jek-hidden");

						if (items.length === 0) {
							$results.append(`<div class="jek-no-results">No matches</div>`);
							return;
						}

						items.forEach(item => {
							const thumb = item.thumb ? `<img src="${item.thumb}" class="jek-thumb">` : "";
							$results.append(`
                                <div class="jek-type-item" data-id="${item.id}">
                                    ${thumb}
                                    <span>${item.title}</span>
                                </div>
                            `);
						});
					}
				});
			}, 200);
		});

		// result click
		$results.on("click", ".jek-type-item", function () {
			const id = $(this).data("id");
			const title = $(this).find("span").text();

			$input.val(title);
			$hidden.val(id);

			$results.empty().addClass("jek-hidden");
		});

		// click outside → close
		$(document).on("click", function (e) {
			if (!$(e.target).closest(".jek-typeahead-wrapper").length) {
				$results.empty().addClass("jek-hidden");
			}
		});
	}

	// Attach on load
	$(".jek-set-row").each(function () {
		attachTypeahead(this);
	});

	// Attach on dynamically added rows
	$(document).on("jek:newRow", function (e, newRow) {
		attachTypeahead(newRow);
	});

	// ===============================
	//  MODAL
	// ===============================
	const $modal = $("#jek-modal");
	const $searchInput = $("#jek-search-input");
	const $searchResults = $("#jek-search-results");

	let activeInput = null; // the input that opened modal

	// open modal
	$(document).on("focus", ".jek-typeahead-input", function () {
		if (window.innerWidth > 768) return; // mobile only

		activeInput = $(this);
		$modal.removeClass("hidden");
		$searchInput.val("").focus();
		$searchResults.empty();
	});

	// close modal
	$("#jek-modal-close").on("click", function () {
		$modal.addClass("hidden");
		activeInput = null;
	});

	// modal search events
	let modalDebounce = null;
	$searchInput.on("input", function () {
		const q = $(this).val().trim();

		if (!q) {
			$searchResults.empty();
			return;
		}

		clearTimeout(modalDebounce);

		modalDebounce = setTimeout(function () {
			$.ajax({
				url: jek_frontend.ajax_url,
				method: "GET",
				data: {
					action: "jek_search_workouts",
					nonce: jek_frontend.nonce,
					q: q
				},
				success: function (res) {
					if (!res.success) return;

					const items = res.data;
					$searchResults.empty();

					if (items.length === 0) {
						$searchResults.append(`<div class="jek-no-results">No matches found</div>`);
						return;
					}

					items.forEach(item => {
						const thumb = item.thumb ? `<img src="${item.thumb}" class="jek-thumb">` : "";
						$searchResults.append(`
							<div class="jek-modal-item" data-id="${item.id}" data-title="${item.title}">
								${thumb}
								<span>${item.title}</span>
							</div>
						`);
					});
				}
			});
		}, 200);
	});

	// picking an item in modal
	$searchResults.on("click", ".jek-modal-item", function () {
		if (!activeInput) return;

		const title = $(this).data("title");
		const id = $(this).data("id");

		const row = activeInput.closest(".jek-set-row");
		row.find(".jek-typeahead-input").val(title);
		row.find(".jek-selected-workout-id").val(id);

		$modal.addClass("hidden");
	});

})(jQuery);