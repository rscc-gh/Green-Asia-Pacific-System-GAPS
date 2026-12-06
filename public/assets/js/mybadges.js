
/* Filter badges */

document.getElementById("categoryFilter").addEventListener("change", function () {

    const selectedCategory = this.value;

    document.querySelectorAll(".my-badge-card").forEach(card => {

        const category = card.dataset.category;

        if (selectedCategory === "All" || category === selectedCategory) {
            card.style.display = "flex";
        } else {
            card.style.display = "none";
        }

    });

});


/* Show earned badge details */

function showEarnedBadgeDetails(event, element) {

    event.preventDefault();

    const name = element.dataset.name;
    const events = parseInt(element.dataset.events);
    const goals = parseInt(element.dataset.goals);
    const streak = parseInt(element.dataset.streak);

    let requirement = "";

    if (events > 0) {
        requirement = `Requirement fulfilled: You participated in ${events} event${events > 1 ? "s" : ""}.`;
    }
    else if (goals > 0) {
        requirement = `Requirement fulfilled: You completed ${goals} goal${goals > 1 ? "s" : ""}.`;
    }
    else if (streak > 0) {
        requirement = `Requirement fulfilled: You maintained a ${streak}-day streak.`;
    }

    document.getElementById("earnedModalBadgeName").textContent = name;

    document.getElementById("earnedModalRequirement").textContent = requirement;

    document.getElementById("earnedBadgeModal").style.display = "flex";
}


/* Close modal */

function closeEarnedBadgeDetails() {

    document.getElementById("earnedBadgeModal").style.display = "none";

}


/* Close modal when clicking outside */

window.addEventListener("click", function (event) {

    const modal = document.getElementById("earnedBadgeModal");

    if (event.target === modal) {
        closeEarnedBadgeDetails();
    }

});
