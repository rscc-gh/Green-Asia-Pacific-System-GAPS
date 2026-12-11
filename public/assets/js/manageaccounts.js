// manage accounts page. the rows come from php, so the script only does this:
//   1. hides rows that do not match the search or the dropdowns
//   2. opens and closes the create and edit popups
//   3. copies a clicked row into the edit popup
// delete is a plain link to the delete account page, so it needs no script.

document.addEventListener("DOMContentLoaded", function () {

    // ---- 1. the filter row ----

    var searchBox    = document.getElementById("accountSearch");
    var roleFilter   = document.getElementById("roleFilter");
    var statusFilter = document.getElementById("statusFilter");
    var rows         = document.querySelectorAll("#accountsBody .data-row");

    // reads the text cells only and skips the buttons, so a letter like d
    // does not match every row.
    function rowText(row) {
        var text = "";
        row.querySelectorAll("td").forEach(function (cell) {
            if (cell.querySelector("a, button")) {
                return;
            }
            text += " " + cell.textContent;
        });
        return text.toLowerCase();
    }

    // runs on each keypress and on each dropdown change.
    function applyFilters() {
        var text   = (searchBox.value || "").trim().toLowerCase();
        var role   = roleFilter.value;
        var status = statusFilter.value;

        rows.forEach(function (row) {
            // each row keeps its role and status in data-* attributes.
            var matchesText   = text === "" || rowText(row).indexOf(text) !== -1;
            var matchesRole   = role === "" || row.dataset.role === role;
            var matchesStatus = status === "" || row.dataset.status === status;

            // an empty string puts the row back to normal.
            row.style.display = (matchesText && matchesRole && matchesStatus) ? "" : "none";
        });
    }

    if (searchBox && roleFilter && statusFilter) {
        searchBox.addEventListener("input", applyFilters);
        roleFilter.addEventListener("change", applyFilters);
        statusFilter.addEventListener("change", applyFilters);
    }

    // ---- 2. opening and closing the popups ----

    var createModal = document.getElementById("createModal");
    var editModal   = document.getElementById("editModal");

    // the header wraps to two rows on a narrow window, so its height is not
    // fixed. measure it, pass it to the css as --modal-top, and the popup starts
    // below the header and centres in what is left.
    var siteHeader = document.querySelector(".main-header");

    function syncModalOffset() {
        var headerHeight = siteHeader ? siteHeader.getBoundingClientRect().height : 0;
        document.documentElement.style.setProperty("--modal-top", headerHeight + "px");
    }

    syncModalOffset();
    window.addEventListener("resize", syncModalOffset);

    // the css shows a popup when it has the "open" class.
    function openModal(modal) {
        if (modal) {
            modal.classList.add("open");
        }
    }

    function closeModal(modal) {
        if (modal) {
            modal.classList.remove("open");
        }
    }

    // the create account button opens the create popup.
    var openCreate = document.getElementById("openCreate");
    if (openCreate) {
        openCreate.addEventListener("click", function () {
            openModal(createModal);
        });
    }

    // the x, cancel and the dark backdrop close the popup.
    document.querySelectorAll("[data-close]").forEach(function (button) {
        button.addEventListener("click", function () {
            closeModal(button.closest(".modal-overlay"));
        });
    });

    [createModal, editModal].forEach(function (modal) {
        if (!modal) {
            return;
        }
        // only the dark backdrop closes it, not a click on the card.
        modal.addEventListener("click", function (event) {
            if (event.target === modal) {
                closeModal(modal);
            }
        });
    });

    // escape closes whichever popup is open.
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeModal(createModal);
            closeModal(editModal);
        }
    });

    // ---- 3. filling the edit popup ----

    document.querySelectorAll(".js-edit").forEach(function (button) {
        button.addEventListener("click", function () {
            if (!editModal) {
                return;
            }

            var form = editModal.querySelector("form");

            // php prints the row values into data-* attributes, so the server
            // is not asked again. [name=...] finds the matching input.
            form.querySelector("[name='user_id']").value   = button.dataset.id || "";
            form.querySelector("[name='username']").value  = button.dataset.username || "";
            form.querySelector("[name='full_name']").value = button.dataset.fullName || "";
            form.querySelector("[name='email']").value     = button.dataset.email || "";
            form.querySelector("[name='mob_num']").value   = button.dataset.mobNum || "";
            form.querySelector("[name='user_role']").value = button.dataset.role || "member";
            form.querySelector("[name='status']").value    = button.dataset.status || "Active";

            // the password is never printed, so a blank box keeps the old one.
            form.querySelector("[name='password']").value = "";

            // old errors no longer apply.
            var errors = editModal.querySelector(".form-errors");
            if (errors) {
                errors.remove();
            }

            // show the account name in the popup title.
            var title = editModal.querySelector("[data-edit-name]");
            if (title) {
                title.textContent = button.dataset.username || "";
            }

            openModal(editModal);
        });
    });
});
