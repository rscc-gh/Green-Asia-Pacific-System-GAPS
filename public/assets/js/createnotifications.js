<<<<<<< HEAD
// this script is for the create announcements page. the list itself is printed by
// php, so this file only does three small things:
//   1. keeps the "0 / 255" counter in step with the text box
//   2. hides announcements that do not match the search box
//   3. empties the text box when cancel is pressed
// sending and deleting are normal form posts to app/actions/createnotification.php.
=======
// create announcements page. php prints the list, so this file only:
//   1. keeps the "0 / 255" counter in step with the box
//   2. hides announcements that do not match the search
//   3. empties the box when cancel is pressed
// send and delete are normal form posts back to the page.
>>>>>>> origin/rwdd2507tj11

document.addEventListener("DOMContentLoaded", function () {

    // ---- 1. the character counter ----

    const message = document.getElementById("notifyMessage");
    const count = document.getElementById("notifyCount");

<<<<<<< HEAD
    // the limit is read from the text box itself (maxlength), it is not typed here.
=======
    // the limit comes from the box (maxlength), not from here.
>>>>>>> origin/rwdd2507tj11
    const max = message.getAttribute("maxlength") || 255;

    // writes "34 / 255" under the box.
    function updateCount() {
        count.textContent = message.value.length + " / " + max;
    }

    message.addEventListener("input", updateCount);

<<<<<<< HEAD
    // run it once on load too, so text that came back from php shows the right count.
=======
    // run it on load too, so text sent back by php shows the right count.
>>>>>>> origin/rwdd2507tj11
    updateCount();

    // ---- 2. the search filter ----

    const searchBox = document.getElementById("announcementSearch");
    const rows = document.querySelectorAll("#announcementsBody .data-row");

<<<<<<< HEAD
    if (searchBox) {
        // runs on every keypress in the search box.
=======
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
>>>>>>> origin/rwdd2507tj11
        searchBox.addEventListener("input", function () {
            const text = searchBox.value.trim().toLowerCase();

            rows.forEach(function (row) {
<<<<<<< HEAD
                // the row stays when the typed text is empty or is found in the row.
                const matches = text === "" || row.textContent.toLowerCase().indexOf(text) !== -1;

                // "" puts the row back to its normal table display.
=======
                // the row stays when the text is empty or is in the row.
                const matches = text === "" || rowText(row).indexOf(text) !== -1;

                // an empty string puts the row back to normal.
>>>>>>> origin/rwdd2507tj11
                row.style.display = matches ? "" : "none";
            });
        });
    }

    // ---- 3. the cancel button ----

    const cancel = document.getElementById("notifyCancel");

    if (cancel) {
        cancel.addEventListener("click", function () {
<<<<<<< HEAD
            // emptying the box also resets the counter under it.
=======
            // an empty box also resets the counter.
>>>>>>> origin/rwdd2507tj11
            message.value = "";
            updateCount();
            message.focus();
        });
    }
});
