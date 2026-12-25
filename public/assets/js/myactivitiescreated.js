// this script is for the my activities created page. the rows come from php, so
// the js only filters them: it looks at the search box and the status dropdown and
// hides the rows that do not match, then shows a "no results" line when none are left.

document.addEventListener("DOMContentLoaded", function () {

    // the pieces of the page this script works with.
    const search = document.getElementById("createdSearch");
    const status = document.getElementById("createdStatus");
    const reset = document.getElementById("createdReset");
    const body = document.getElementById("createdBody");

    // every activity row, as a normal array so it can be filtered.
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

    // ---- the create activity popup ----

    const createModal = document.getElementById("createActivityModal");
    const openCreate = document.getElementById("openCreateActivity");

    if (createModal && openCreate) {
        // the Create Activity button in the page header opens the popup.
        openCreate.addEventListener("click", function () {
            createModal.classList.add("open");
        });

        // the x button and the cancel button close it.
        createModal.querySelectorAll("[data-activity-close]").forEach(function (button) {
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

    // run the filter once on load, so the table starts in the right state.
    applyFilters();
});
