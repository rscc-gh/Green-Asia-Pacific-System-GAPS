/*
|--------------------------------------------------------------------------
| Create Announcements - character counter, search filter, Cancel button
|--------------------------------------------------------------------------
| The list itself is printed by PHP, so this file only:
|   1. keeps the "0 / 255" counter in step with the textarea
|   2. hides announcements that do not match the search box
|   3. empties the textarea when Cancel is pressed
| Sending and deleting are normal form posts to app/actions/createnotification.php.
*/

document.addEventListener("DOMContentLoaded", function () {

    /* ---------------- 1. Character counter ---------------- */

    const message = document.getElementById("notifyMessage");
    const count = document.getElementById("notifyCount");

    // max is read from the textarea itself (maxlength), not hard-coded.
    const max = message.getAttribute("maxlength") || 255;

    function updateCount() {
        count.textContent = message.value.length + " / " + max;
    }

    message.addEventListener("input", updateCount);

    // Runs once on load too, so restored text shows the right count.
    updateCount();

    /* ---------------- 2. Search filter ---------------- */

    const searchBox = document.getElementById("announcementSearch");
    const rows = document.querySelectorAll("#announcementsBody .data-row");

    if (searchBox) {
        searchBox.addEventListener("input", function () {
            const text = searchBox.value.trim().toLowerCase();

            rows.forEach(function (row) {
                const matches = text === "" || row.textContent.toLowerCase().indexOf(text) !== -1;

                // "" puts the row back to its normal table display.
                row.style.display = matches ? "" : "none";
            });
        });
    }

    /* ---------------- 3. Cancel ---------------- */

    const cancel = document.getElementById("notifyCancel");

    if (cancel) {
        cancel.addEventListener("click", function () {
            // Clearing the box also resets the counter underneath it.
            message.value = "";
            updateCount();
            message.focus();
        });
    }
});
