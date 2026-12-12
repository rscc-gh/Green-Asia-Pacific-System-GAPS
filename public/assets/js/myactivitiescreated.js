<<<<<<< HEAD
// this script is for the my activities created page. the rows come from php, so
// the js only filters them: it looks at the search box and the status dropdown and
// hides the rows that do not match, then shows a "no results" line when none are left.

document.addEventListener("DOMContentLoaded", function () {

    // the pieces of the page this script works with.
=======
// my activities created page. php prints the rows, so the script only filters
// them: it reads the search box and the status dropdown, hides the rows that do
// not match, and shows a "no results" line when nothing is left.

document.addEventListener("DOMContentLoaded", function () {

    // the page pieces this script uses.
>>>>>>> origin/rwdd2507tj11
    const search = document.getElementById("createdSearch");
    const status = document.getElementById("createdStatus");
    const reset = document.getElementById("createdReset");
    const body = document.getElementById("createdBody");

<<<<<<< HEAD
    // every activity row, as a normal array so it can be filtered.
=======
    // all activity rows, as an array so they can be filtered.
>>>>>>> origin/rwdd2507tj11
    function getRows() {
        return Array.from(body.querySelectorAll("tr.data-row"));
    }

<<<<<<< HEAD
    // hides the rows that do not match, and shows the empty line when nothing is left.
=======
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
>>>>>>> origin/rwdd2507tj11
    function applyFilters() {
        const term = search.value.trim().toLowerCase();
        const pick = status.value;
        const rows = getRows();

        rows.forEach(function (row) {
            // the row stays when the search is empty and the status matches.
<<<<<<< HEAD
            const matchesText = !term || row.textContent.toLowerCase().indexOf(term) !== -1;
=======
            const matchesText = !term || rowText(row).indexOf(term) !== -1;
>>>>>>> origin/rwdd2507tj11
            const matchesStatus = !pick || row.dataset.status === pick;
            row.hidden = !(matchesText && matchesStatus);
        });

        const empty = body.querySelector(".no-results");

<<<<<<< HEAD
        // how many rows are still showing.
        const visible = rows.filter(function (row) { return !row.hidden; }).length;

        if (empty) {
            // the line only shows when there are rows but none of them match.
=======
        // how many rows are still visible.
        const visible = rows.filter(function (row) { return !row.hidden; }).length;

        if (empty) {
            // the line shows only when rows exist but none match.
>>>>>>> origin/rwdd2507tj11
            empty.hidden = visible > 0 || rows.length === 0;
        }
    }

<<<<<<< HEAD
    // runs on every keypress and on every status change.
    search.addEventListener("input", applyFilters);
    status.addEventListener("change", applyFilters);

    // "reset" clears both filters and puts every row back.
=======
    // runs on each keypress and each status change.
    search.addEventListener("input", applyFilters);
    status.addEventListener("change", applyFilters);

    // reset clears both filters and puts every row back.
>>>>>>> origin/rwdd2507tj11
    reset.addEventListener("click", function () {
        search.value = "";
        status.value = "";
        applyFilters();
    });

<<<<<<< HEAD
    // the page number buttons under the table are only a look for now.
    document.querySelectorAll(".pager-btn").forEach(function (button) {
        button.addEventListener("click", function () {
            // arrows like < and > are ignored, only real numbers are page buttons.
=======
    // the page buttons are only a look for now.
    document.querySelectorAll(".pager-btn").forEach(function (button) {
        button.addEventListener("click", function () {
            // arrows like < and > are ignored, only numbers are page buttons.
>>>>>>> origin/rwdd2507tj11
            if (!button.textContent.trim().match(/^\d+$/)) {
                return;
            }

<<<<<<< HEAD
            // take the highlight off the old page number.
=======
            // move the highlight off the old number.
>>>>>>> origin/rwdd2507tj11
            document.querySelectorAll(".pager-btn").forEach(function (other) {
                other.classList.remove("is-current");
            });

<<<<<<< HEAD
            // put it on the one that was clicked.
=======
            // and onto the one clicked.
>>>>>>> origin/rwdd2507tj11
            button.classList.add("is-current");
        });
    });

<<<<<<< HEAD
    // run the filter once on load, so the table starts in the right state.
=======
    // run it once on load, so the table starts right.
>>>>>>> origin/rwdd2507tj11
    applyFilters();
});
