// this script is for the manage accounts page. the account rows come from php, so
// the js only does three things:
//   1. hides rows that do not match the search box or the two dropdowns
//   2. opens and closes the create and edit popups
//   3. copies a clicked row's details into the edit popup
// deleting an account is a normal link to the delete account page, so it needs no js.

document.addEventListener("DOMContentLoaded", function () {

    // ---- 1. the filter row ----

    var searchBox    = document.getElementById("accountSearch");
    var roleFilter   = document.getElementById("roleFilter");
    var statusFilter = document.getElementById("statusFilter");
    var rows         = document.querySelectorAll("#accountsBody .data-row");

    // reads only the text cells of a row, skipping the action cell with the
    // buttons, so typing a letter like d does not match every row.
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

    // runs on every keypress in the search box and on every dropdown change.
    function applyFilters() {
        var text   = (searchBox.value || "").trim().toLowerCase();
        var role   = roleFilter.value;
        var status = statusFilter.value;

        rows.forEach(function (row) {
            // each row carries its role and status in data-* attributes.
            var matchesText   = text === "" || rowText(row).indexOf(text) !== -1;
            var matchesRole   = role === "" || row.dataset.role === role;
            var matchesStatus = status === "" || row.dataset.status === status;

            // "" puts the row back to its normal table display.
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

    // the sticky header wraps onto two rows on a narrow window, so its height is
    // not a fixed number. measure it and pass it to the css as --modal-top, and the
    // popup starts below the header (with a gap) and is centred in what is left.
    var siteHeader = document.querySelector(".main-header");

    function syncModalOffset() {
        var headerHeight = siteHeader ? siteHeader.getBoundingClientRect().height : 0;
        document.documentElement.style.setProperty("--modal-top", headerHeight + "px");
    }

    syncModalOffset();
    window.addEventListener("resize", syncModalOffset);

    // the "open" class is what the css shows as a popup.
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

    // the "create account" button in the page header opens the create popup.
    var openCreate = document.getElementById("openCreate");
    if (openCreate) {
        openCreate.addEventListener("click", function () {
            openModal(createModal);
        });
    }

    // every close button (the x and cancel) and the dark backdrop close their popup.
    document.querySelectorAll("[data-close]").forEach(function (button) {
        button.addEventListener("click", function () {
            closeModal(button.closest(".modal-overlay"));
        });
    });

    [createModal, editModal].forEach(function (modal) {
        if (!modal) {
            return;
        }
        // only a click on the dark backdrop closes it, not a click on the card.
        modal.addEventListener("click", function (event) {
            if (event.target === modal) {
                closeModal(modal);
            }
        });
    });

    // escape also closes whichever popup is open.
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

            // the edit buttons carry the row's current values in data-* attributes
            // (printed by php), so nothing has to be asked from the server again.
            // [name=...] finds the matching input.
            form.querySelector("[name='user_id']").value   = button.dataset.id || "";
            form.querySelector("[name='username']").value  = button.dataset.username || "";
            form.querySelector("[name='full_name']").value = button.dataset.fullName || "";
            form.querySelector("[name='email']").value     = button.dataset.email || "";
            form.querySelector("[name='mob_num']").value   = button.dataset.mobNum || "";
            form.querySelector("[name='user_role']").value = button.dataset.role || "member";
            form.querySelector("[name='status']").value    = button.dataset.status || "Active";

            // the password is never printed into the page, so a blank box keeps it.
            form.querySelector("[name='password']").value = "";

            // an error list from an earlier attempt no longer applies.
            var errors = editModal.querySelector(".form-errors");
            if (errors) {
                errors.remove();
            }

            // show which account is being edited in the popup title.
            var title = editModal.querySelector("[data-edit-name]");
            if (title) {
                title.textContent = button.dataset.username || "";
            }

            openModal(editModal);
        });
    });
});
