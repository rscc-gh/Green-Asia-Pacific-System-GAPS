// create announcements page. php prints the list, so this file only:
//   1. keeps the "0 / 255" counter in step with the box
//   2. hides announcements that do not match the search
//   3. empties the box when cancel is pressed
// send and delete are normal form posts back to the page.

document.addEventListener("DOMContentLoaded", function () {

    // ---- 1. the character counter ----

    const message = document.getElementById("notifyMessage");
    const count = document.getElementById("notifyCount");

    // the limit comes from the box (maxlength), not from here.
    const max = message.getAttribute("maxlength") || 255;

    // writes "34 / 255" under the box.
    function updateCount() {
        count.textContent = message.value.length + " / " + max;
    }

    message.addEventListener("input", updateCount);

    // run it on load too, so text sent back by php shows the right count.
    updateCount();

    // ---- 2. the search filter ----

    const searchBox = document.getElementById("announcementSearch");
    const rows = document.querySelectorAll("#announcementsBody .data-row");

    // reads the text cells only and skips the delete button, so a letter like
    // d does not match every row.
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

    if (searchBox) {
        // runs on each keypress in the search box.
        searchBox.addEventListener("input", function () {
            const text = searchBox.value.trim().toLowerCase();

            rows.forEach(function (row) {
                // the row stays when the text is empty or is in the row.
                const matches = text === "" || rowText(row).indexOf(text) !== -1;

                // an empty string puts the row back to normal.
                row.style.display = matches ? "" : "none";
            });
        });
    }

    // ---- 3. the cancel button ----

    const cancel = document.getElementById("notifyCancel");

    if (cancel) {
        cancel.addEventListener("click", function () {
            // an empty box also resets the counter.
            message.value = "";
            updateCount();
            message.focus();
        });
    }
});
