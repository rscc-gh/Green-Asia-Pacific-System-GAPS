/*
|--------------------------------------------------------------------------
| Manage Accounts - filter row + create / edit popups
|--------------------------------------------------------------------------
| The table itself is printed by PHP, so this file only:
|   1. hides rows that do not match the search box / dropdowns
|   2. opens and closes the two popups
|   3. copies a row's details into the Edit popup
| Deleting an account is a normal link to the Delete Account page, so it
| needs no JavaScript at all.
*/

document.addEventListener("DOMContentLoaded", function () {

    /* ---------------- 1. Filter row ---------------- */

    var searchBox    = document.getElementById("accountSearch");
    var roleFilter   = document.getElementById("roleFilter");
    var statusFilter = document.getElementById("statusFilter");
    var rows         = document.querySelectorAll("#accountsBody .data-row");

    // Runs on every keypress / dropdown change.
    function applyFilters() {
        var text   = (searchBox.value || "").trim().toLowerCase();
        var role   = roleFilter.value;
        var status = statusFilter.value;

        rows.forEach(function (row) {
            var matchesText   = text === "" || row.textContent.toLowerCase().indexOf(text) !== -1;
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

    /* ---------------- 2. Popup open / close ---------------- */

    var createModal = document.getElementById("createModal");
    var editModal   = document.getElementById("editModal");

    /*
     * The sticky header wraps onto two rows on a narrow window, so its height
     * is not a fixed number. Measure it and pass it to the CSS as --modal-top:
     * the popup uses that as its top padding, which means the card always
     * starts below the header (with a gap) instead of touching it, and is
     * centred in whatever space is left underneath.
     */
    var siteHeader = document.querySelector(".main-header");

    function syncModalOffset() {
        var headerHeight = siteHeader ? siteHeader.getBoundingClientRect().height : 0;
        document.documentElement.style.setProperty("--modal-top", headerHeight + "px");
    }

    syncModalOffset();
    window.addEventListener("resize", syncModalOffset);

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

    // "Create Account" button in the page header.
    var openCreate = document.getElementById("openCreate");
    if (openCreate) {
        openCreate.addEventListener("click", function () {
            openModal(createModal);
        });
    }

    // Every close button (X and Cancel) and the dark backdrop close its popup.
    document.querySelectorAll("[data-close]").forEach(function (button) {
        button.addEventListener("click", function () {
            closeModal(button.closest(".modal-overlay"));
        });
    });

    [createModal, editModal].forEach(function (modal) {
        if (!modal) {
            return;
        }
        // Only a click on the backdrop itself closes it, not on the card.
        modal.addEventListener("click", function (event) {
            if (event.target === modal) {
                closeModal(modal);
            }
        });
    });

    // Escape also closes whichever popup is open.
    document.addEventListener("keydown", function (event) {
        if (event.key === "Escape") {
            closeModal(createModal);
            closeModal(editModal);
        }
    });

    /* ---------------- 3. Fill the Edit popup ---------------- */

    document.querySelectorAll(".js-edit").forEach(function (button) {
        button.addEventListener("click", function () {
            if (!editModal) {
                return;
            }

            var form = editModal.querySelector("form");

            /*
             * The Edit buttons carry the row's current values in data-*
             * attributes (printed by PHP), so nothing has to be fetched from
             * the server again. [name=...] finds the matching input.
             */
            form.querySelector("[name='user_id']").value   = button.dataset.id || "";
            form.querySelector("[name='username']").value  = button.dataset.username || "";
            form.querySelector("[name='full_name']").value = button.dataset.fullName || "";
            form.querySelector("[name='email']").value     = button.dataset.email || "";
            form.querySelector("[name='mob_num']").value   = button.dataset.mobNum || "";
            form.querySelector("[name='user_role']").value = button.dataset.role || "member";
            form.querySelector("[name='status']").value    = button.dataset.status || "Active";

            // Password is never printed into the page; leaving it blank keeps it.
            form.querySelector("[name='password']").value = "";

            // Any error list from a previous attempt no longer applies.
            var errors = editModal.querySelector(".form-errors");
            if (errors) {
                errors.remove();
            }

            // Show which account is being edited in the popup title.
            var title = editModal.querySelector("[data-edit-name]");
            if (title) {
                title.textContent = button.dataset.username || "";
            }

            openModal(editModal);
        });
    });
});
