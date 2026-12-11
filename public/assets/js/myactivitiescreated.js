// my activities created page. php prints the rows, so the script only filters
// them: it reads the search box and the status dropdown, hides the rows that do
// not match, and shows a "no results" line when nothing is left.

document.addEventListener("DOMContentLoaded", function () {

    // the page pieces this script uses.
    const search = document.getElementById("createdSearch");
    const status = document.getElementById("createdStatus");
    const reset = document.getElementById("createdReset");
    const body = document.getElementById("createdBody");

    // all activity rows, as an array so they can be filtered.
    function getRows() {
        return Array.from(body.querySelectorAll("tr.data-row"));
    }

    // reads the text cells only, so a letter from a button label does not
    // match every row.
    function rowText(row) {
        let text = "";
        row.querySelectorAll("td").forEach(function (cell) {
            if (cell.querySelector("a, button")) {
                return;
            }
            text += " " + cell.textContent;
        });
        return text.toLowerCase();
    }

    // hides the rows that do not match, and shows the empty line when none are left.
    function applyFilters() {
        const term = search.value.trim().toLowerCase();
        const pick = status.value;
        const rows = getRows();

        rows.forEach(function (row) {
            // the row stays when the search is empty and the status matches.
            const matchesText = !term || rowText(row).indexOf(term) !== -1;
            const matchesStatus = !pick || row.dataset.status === pick;
            row.hidden = !(matchesText && matchesStatus);
        });

        const empty = body.querySelector(".no-results");

        // how many rows are still visible.
        const visible = rows.filter(function (row) { return !row.hidden; }).length;

        if (empty) {
            // the line shows only when rows exist but none match.
            empty.hidden = visible > 0 || rows.length === 0;
        }
    }

    // runs on each keypress and each status change.
    search.addEventListener("input", applyFilters);
    status.addEventListener("change", applyFilters);

    // reset clears both filters and puts every row back.
    reset.addEventListener("click", function () {
        search.value = "";
        status.value = "";
        applyFilters();
    });

    // the page buttons are only a look for now.
    document.querySelectorAll(".pager-btn").forEach(function (button) {
        button.addEventListener("click", function () {
            // arrows like < and > are ignored, only numbers are page buttons.
            if (!button.textContent.trim().match(/^\d+$/)) {
                return;
            }

            // move the highlight off the old number.
            document.querySelectorAll(".pager-btn").forEach(function (other) {
                other.classList.remove("is-current");
            });

            // and onto the one clicked.
            button.classList.add("is-current");
        });
    });

    // run it once on load, so the table starts right.
    applyFilters();
});
