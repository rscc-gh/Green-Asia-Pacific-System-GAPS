// this script is for the my rewards created page. the rows come from php, so the
// js only filters them: it looks at the search box and the status dropdown and
// hides the rows that do not match, then shows a "no results" line when none are left.

document.addEventListener("DOMContentLoaded", function () {

    // the pieces of the page this script works with.
    const search = document.getElementById("rewardSearch");
    const status = document.getElementById("rewardStatus");
    const reset = document.getElementById("rewardReset");
    const body = document.getElementById("rewardBody");

    // every reward row, as a normal array so it can be filtered.
    function getRows() {
        return Array.from(body.querySelectorAll("tr.data-row"));
    }

    // hides the rows that do not match, and shows the empty line when nothing is left.
    function applyFilters() {
        const term = search.value.trim().toLowerCase();
        const pick = status.value;
        const rows = getRows();

        rows.forEach(function (row) {
            // the row stays when the search is empty and the status matches.
            const matchesText = !term || row.textContent.toLowerCase().indexOf(term) !== -1;
            const matchesStatus = !pick || row.dataset.status === pick;
            row.hidden = !(matchesText && matchesStatus);
        });

        const empty = body.querySelector(".no-results");

        // how many rows are still showing.
        const visible = rows.filter(function (row) { return !row.hidden; }).length;

        if (empty) {
            // the line only shows when there are rows but none of them match.
            empty.hidden = visible > 0 || rows.length === 0;
        }
    }

    // runs on every keypress and on every status change.
    search.addEventListener("input", applyFilters);
    status.addEventListener("change", applyFilters);

    // "reset" clears both filters and puts every row back.
    reset.addEventListener("click", function () {
        search.value = "";
        status.value = "";
        applyFilters();
    });

    // the page number buttons under the table are only a look for now.
    document.querySelectorAll(".pager-btn").forEach(function (button) {
        button.addEventListener("click", function () {
            // arrows like < and > are ignored, only real numbers are page buttons.
            if (!button.textContent.trim().match(/^\d+$/)) {
                return;
            }

            // take the highlight off the old page number.
            document.querySelectorAll(".pager-btn").forEach(function (other) {
                other.classList.remove("is-current");
            });

            // put it on the one that was clicked.
            button.classList.add("is-current");
        });
    });

    // ---- the create reward popup ----

    const createModal = document.getElementById("createRewardModal");
    const openCreate = document.getElementById("openCreateReward");

    if (createModal && openCreate) {
        // the Create Reward button in the page header opens the popup.
        openCreate.addEventListener("click", function () {
            createModal.classList.add("open");
        });

        // the x button and the cancel button close it.
        createModal.querySelectorAll("[data-reward-close]").forEach(function (button) {
            button.addEventListener("click", function () {
                createModal.classList.remove("open");
            });
        });

        // a click on the dark sheet outside the card closes it too.
        createModal.addEventListener("click", function (event) {
            if (event.target === createModal) {
                createModal.classList.remove("open");
            }
        });

        // escape closes it as well.
        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape") {
                createModal.classList.remove("open");
            }
        });
    }

    // ---- the picture box in the create reward popup ----

    const imageInput = document.getElementById("rewardImage");
    const fileName = document.getElementById("rewardFileName");
    const preview = document.getElementById("rewardPreview");
    const uploadBox = imageInput ? imageInput.closest(".reward-upload") : null;

    // holds the last preview link so it can be freed when a new file is picked.
    let previewUrl = "";

    if (imageInput && fileName && uploadBox) {
        imageInput.addEventListener("change", function () {
            const file = imageInput.files && imageInput.files[0];

            // the box is empty again, so put the default text back.
            if (!file) {
                fileName.textContent = "No picture chosen. PNG, JPEG or WebP, 2MB max.";
                uploadBox.classList.remove("has-file");

                if (preview) {
                    preview.hidden = true;
                    preview.removeAttribute("src");
                }
                return;
            }

            // show the picked file name in the box.
            fileName.textContent = file.name;
            uploadBox.classList.add("has-file");

            // show a small preview of the picture when the browser can draw it.
            if (preview) {
                if (previewUrl) {
                    URL.revokeObjectURL(previewUrl);
                }

                previewUrl = URL.createObjectURL(file);
                preview.src = previewUrl;
                preview.hidden = false;
            }
        });
    }

    // ---- the delete reward popup ----

    const deleteModal = document.getElementById("deleteRewardModal");
    const deleteId = document.getElementById("deleteRewardId");
    const deleteName = document.getElementById("deleteRewardName");

    if (deleteModal && deleteId && deleteName) {
        // each Delete button in the table sends its own reward id and title
        document.querySelectorAll(".js-delete-reward").forEach(function (button) {
            button.addEventListener("click", function () {
                deleteId.value = button.dataset.id;
                deleteName.textContent = button.dataset.title;
                deleteModal.classList.add("open");
            });
        });

        // the x button and the cancel button close it.
        deleteModal.querySelectorAll("[data-delete-close]").forEach(function (button) {
            button.addEventListener("click", function () {
                deleteModal.classList.remove("open");
            });
        });

        // a click on the dark sheet outside the card closes it too.
        deleteModal.addEventListener("click", function (event) {
            if (event.target === deleteModal) {
                deleteModal.classList.remove("open");
            }
        });

        // escape closes it as well.
        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape") {
                deleteModal.classList.remove("open");
            }
        });
    }

    // run the filter once on load, so the table starts in the right state.
    applyFilters();
});
