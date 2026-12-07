// this script is for the create announcements page. the list itself is printed by
// php, so this file only does three small things:
//   1. keeps the "0 / 255" counter in step with the text box
//   2. hides announcements that do not match the search box
//   3. empties the text box when cancel is pressed
// sending and deleting are normal form posts back to the page itself.

document.addEventListener("DOMContentLoaded", function () {

    // ---- 1. the character counter ----

    const message = document.getElementById("notifyMessage");
    const count = document.getElementById("notifyCount");

    // the limit is read from the text box itself (maxlength), it is not typed here.
    const max = message.getAttribute("maxlength") || 255;

    // writes "34 / 255" under the box.
    function updateCount() {
        count.textContent = message.value.length + " / " + max;
    }

    message.addEventListener("input", updateCount);

    // run it once on load too, so text that came back from php shows the right count.
    updateCount();

    // ---- 2. the search filter ----

    const searchBox = document.getElementById("announcementSearch");
    const rows = document.querySelectorAll("#announcementsBody .data-row");

    // reads only the text cells of a row, skipping the action cell with the
    // delete button, so typing a letter like d does not match every row.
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
        // runs on every keypress in the search box.
        searchBox.addEventListener("input", function () {
            const text = searchBox.value.trim().toLowerCase();

            rows.forEach(function (row) {
                // the row stays when the typed text is empty or is found in the row.
                const matches = text === "" || rowText(row).indexOf(text) !== -1;

                // "" puts the row back to its normal table display.
                row.style.display = matches ? "" : "none";
            });
        });
    }

    // ---- 3. the cancel button ----

    const cancel = document.getElementById("notifyCancel");

    if (cancel) {
        cancel.addEventListener("click", function () {
            // emptying the box also resets the counter under it.
            message.value = "";
            updateCount();
            message.focus();
        });
    }
});
