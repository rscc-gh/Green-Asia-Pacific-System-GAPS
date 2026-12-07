// activities page, the search box and sort box only shuffle the cards that php already rendered, nothing is reloaded

const activityList = document.getElementById("activityList");
const searchBox = document.getElementById("activitySearch");
const sortBox = document.getElementById("activitySort");
const emptyNote = document.getElementById("activityEmpty");

// the order php gave us, used as the base so sorting is always from the same start
const cardsInOrder = activityList ? Array.from(activityList.querySelectorAll(".activity-card")) : [];

// hides the cards that dont match what was typed
function showMatchingCards() {
    const word = (searchBox ? searchBox.value : "").trim().toLowerCase();
    let shown = 0;

    cardsInOrder.forEach(function (card) {
        const text = card.dataset.title + " " + card.dataset.organiser + " " + card.dataset.text;
        const hit = word === "" || text.includes(word);
        card.hidden = !hit;
        if (hit) shown++;
    });

    // no cards at all means the "nothing here yet" note should stay visible
    if (emptyNote && cardsInOrder.length > 0) {
        emptyNote.hidden = shown > 0;
    }
}

// moves the cards around for the sort choice
function sortCards() {
    const mode = sortBox.value;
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
        return a.dataset.start.localeCompare(b.dataset.start);
    });

    sorted.forEach(function (card) {
        activityList.appendChild(card);
    });
}

if (activityList && searchBox) {
    searchBox.addEventListener("input", showMatchingCards);
}

if (activityList && sortBox) {
    sortBox.addEventListener("change", sortCards);
}


// details popup, the button already carries all the text so nothing has to be fetched
const detailsModal = document.getElementById("detailsModal");

document.querySelectorAll(".js-details").forEach(function (button) {
    button.addEventListener("click", function () {
        document.getElementById("detailState").textContent = button.dataset.state;
        document.getElementById("detailTitle").textContent = button.dataset.title;
        document.getElementById("detailOrganiser").textContent = "Organiser : " + button.dataset.organiser;
        document.getElementById("detailContent").textContent = button.dataset.content;
        document.getElementById("detailWhen").textContent = button.dataset.when;
        document.getElementById("detailPoints").textContent = button.dataset.points;
        document.getElementById("detailJoined").textContent = button.dataset.joined;
        detailsModal.classList.add("open");
    });
});

function closeModal(box) {
    if (box) {
        box.classList.remove("open");
    }
}

if (detailsModal) {
    document.getElementById("closeDetails").addEventListener("click", function () {
        closeModal(detailsModal);
    });

    detailsModal.addEventListener("click", function (event) {
        if (event.target === detailsModal) {
            closeModal(detailsModal);
        }
    });
}

// create popup, only on the screen for admin and business so the button might not exist
const createModal = document.getElementById("createModal");
const openCreate = document.getElementById("openCreate");

if (createModal && openCreate) {
    openCreate.addEventListener("click", function () {
        createModal.classList.add("open");
        document.getElementById("newTitle").focus();
    });

    document.getElementById("closeCreate").addEventListener("click", function () {
        closeModal(createModal);
    });

    createModal.addEventListener("click", function (event) {
        if (event.target === createModal) {
            closeModal(createModal);
        }
    });
}

// esc closes whichever popup is open
document.addEventListener("keydown", function (event) {
    if (event.key === "Escape") {
        closeModal(detailsModal);
        closeModal(createModal);
    }
});
