
// ==========================================
// MY ACTIVITIES PAGE
// ==========================================


// ---------- Elements ----------

const activityList = document.getElementById("activityList");
const searchBox = document.getElementById("activitySearch");
const statusBox = document.getElementById("activityStatus");
const sortBox = document.getElementById("activitySort");
const emptyNote = document.getElementById("activityEmpty");


// Original PHP order
const cardsInOrder = activityList
    ? Array.from(activityList.querySelectorAll(".activity-card"))
    : [];


// ==========================================
// SEARCH AND FILTER
// ==========================================

function filterActivities() {

    const word = searchBox
        ? searchBox.value.trim().toLowerCase()
        : "";

    const status = statusBox
        ? statusBox.value
        : "all";

    let shown = 0;

    cardsInOrder.forEach(function (card) {

        // Search title and description
        const text = card.dataset.title + " " + card.dataset.text;

        const matchesSearch = word === "" || text.includes(word);

        // Filter by activity status
        const matchesStatus = status === "all"
            || card.dataset.status === status;

        const matches = matchesSearch && matchesStatus;

        card.hidden = !matches;

        if (matches) {
            shown++;
        }

    });


    // Empty message
    if (emptyNote) {
        emptyNote.hidden = shown > 0;
    }

}


// ==========================================
// SORT ACTIVITIES
// ==========================================

function sortActivities() {

    if (!activityList || !sortBox) return;

    const mode = sortBox.value;

    // Always start from original PHP order
    const sorted = cardsInOrder.slice();

    sorted.sort(function (a, b) {

        if (mode === "points") {

            return Number(b.dataset.points) - Number(a.dataset.points);

        }

        if (mode === "latest") {

            return b.dataset.start.localeCompare(a.dataset.start);

        }

        if (mode === "name") {

            return a.dataset.title.localeCompare(b.dataset.title);

        }

        // Soonest
        return a.dataset.start.localeCompare(b.dataset.start);

    });


    // Reorder cards without reloading the page
    sorted.forEach(function (card) {
        activityList.appendChild(card);
    });

}


// ---------- Event listeners ----------

if (activityList) {

    if (searchBox) {
        searchBox.addEventListener("input", filterActivities);
    }

    if (statusBox) {
        statusBox.addEventListener("change", filterActivities);
    }

    if (sortBox) {
        sortBox.addEventListener("change", sortActivities);
    }

}


// ==========================================
// MODAL FUNCTIONS
// ==========================================

const detailsModal = document.getElementById("detailsModal");
const completeModal = document.getElementById("completeModal");


// Open modal
function openModal(box) {

    if (box) {
        box.classList.add("open");
    }

}


// Close modal
function closeModal(box) {

    if (box) {
        box.classList.remove("open");
    }

}


// ==========================================
// DETAILS POPUP
// ==========================================

document.querySelectorAll(".js-details").forEach(function (button) {

    button.addEventListener("click", function () {

        document.getElementById("detailState").textContent =
            button.dataset.state;

        document.getElementById("detailTitle").textContent =
            button.dataset.title;

        document.getElementById("detailContent").textContent =
            button.dataset.content;

        document.getElementById("detailWhen").textContent =
            button.dataset.when;

        document.getElementById("detailPoints").textContent =
            button.dataset.points;

        document.getElementById("detailJoined").textContent =
            button.dataset.joined;

        openModal(detailsModal);

    });

});


// Close details popup
if (detailsModal) {

    const closeDetails = document.getElementById("closeDetails");

    if (closeDetails) {

        closeDetails.addEventListener("click", function () {
            closeModal(detailsModal);
        });

    }

    detailsModal.addEventListener("click", function (event) {

        if (event.target === detailsModal) {
            closeModal(detailsModal);
        }

    });

}


// ==========================================
// COMPLETE ACTIVITY POPUP
// ==========================================

document.querySelectorAll(".js-complete").forEach(function (button) {

    button.addEventListener("click", function () {

        // Set activity information
        document.getElementById("completeActivityId").value =
            button.dataset.id;

        document.getElementById("completeActivityTitle").value =
            button.dataset.title;


        // Reset previous form values
        document.getElementById("completionContent").value = "";

        document.getElementById("proofImage").value = "";


        // Open popup
        openModal(completeModal);

    });

});


// Close completion popup
if (completeModal) {

    const closeComplete = document.getElementById("closeComplete");

    if (closeComplete) {

        closeComplete.addEventListener("click", function () {
            closeModal(completeModal);
        });

    }


    // Close when clicking outside popup
    completeModal.addEventListener("click", function (event) {

        if (event.target === completeModal) {
            closeModal(completeModal);
        }

    });

}


// ==========================================
// ESCAPE KEY CLOSES POPUPS
// ==========================================

document.addEventListener("keydown", function (event) {

    if (event.key === "Escape") {

        closeModal(detailsModal);
        closeModal(completeModal);

    }

});
