// this script is for the create announcements page. the list itself is printed by
// php, so this file only does three small things:
//   1. keeps the "0 / 255" counter in step with the text box
//   2. hides announcements that do not match the search box
//   3. empties the text box when cancel is pressed
// sending and deleting are normal form posts to app/actions/createnotification.php.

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

    if (searchBox) {
        // runs on every keypress in the search box.
        searchBox.addEventListener("input", function () {
            const text = searchBox.value.trim().toLowerCase();

            rows.forEach(function (row) {
                // the row stays when the typed text is empty or is found in the announcement text.
                const content = (row.dataset.title || "").toLowerCase();
                const matches = text === "" || content.indexOf(text) !== -1;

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
