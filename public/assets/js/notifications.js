
const container = document.getElementById("notificationsContainer");

const overlay = document.getElementById("announcementOverlay");

const popupTitle = document.getElementById("popupTitle");
const popupDate = document.getElementById("popupDate");
const popupContent = document.getElementById("popupContent");

const closePopup = document.getElementById("closePopup");
const closePopupBtn = document.getElementById("closePopupBtn");

const markAllRead = document.getElementById("markAllRead");
const filterButtons = document.querySelectorAll(".filter-btn");

const actionURL = "/RWDD2507/public/?page=readnotification";


// Open notification
container.addEventListener("click", async (event) => {

    const card = event.target.closest(".notification-card");

    if (!card) return;

    // Display announcement
    popupTitle.textContent = card.dataset.title;
    popupDate.textContent = card.dataset.date;
    popupContent.textContent = card.dataset.content;

    overlay.classList.add("show");

    // Already read
    if (!card.classList.contains("unread")) {
        return;
    }

    const formData = new FormData();

    formData.append("action", "mark_one");
    formData.append("notifId", card.dataset.id);

    try {

        const response = await fetch(actionURL, {
            method: "POST",
            body: formData
        });

        if (!response.ok) {
            throw new Error("Update failed");
        }

        card.classList.remove("unread");

        applyFilter();

    } catch (error) {

        console.error(error);

    }

});


// Close popup
function hidePopup() {
    overlay.classList.remove("show");
}

closePopup.addEventListener("click", hidePopup);

closePopupBtn.addEventListener("click", hidePopup);


// Click outside popup
overlay.addEventListener("click", (event) => {

    if (event.target === overlay) {
        hidePopup();
    }

});


// Filter notifications
function applyFilter() {

    const activeFilter = document.querySelector(".filter-btn.active").dataset.filter;

    const cards = container.querySelectorAll(".notification-card");

    cards.forEach(card => {

        if (activeFilter === "all") {
            card.style.display = "flex";
        }
        else {
            card.style.display = card.classList.contains("unread")
                ? "flex"
                : "none";
        }

    });

}


// Filter buttons
filterButtons.forEach(button => {

    button.addEventListener("click", () => {

        filterButtons.forEach(btn => {
            btn.classList.remove("active");
        });

        button.classList.add("active");

        applyFilter();

    });

});


// Mark all as read
markAllRead.addEventListener("click", async () => {

    const formData = new FormData();

    formData.append("action", "mark_all");

    try {

        const response = await fetch(actionURL, {
            method: "POST",
            body: formData
        });

        if (!response.ok) {
            throw new Error("Update failed");
        }

        const cards = container.querySelectorAll(".notification-card");

        cards.forEach(card => { card.classList.remove("unread"); });

        applyFilter();

    } catch (error) {

        console.error(error);

    }

});
