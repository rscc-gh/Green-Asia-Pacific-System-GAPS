// Reward Card/List View
document.addEventListener("DOMContentLoaded", function () {

    const toggleButtons = document.querySelectorAll(".view-toggle button");
    const rewardsContainer = document.querySelector(".rewards");

    toggleButtons.forEach(button => {

        button.addEventListener("click", function () {

            const selectedView = this.dataset.view;

            // Update active button
            toggleButtons.forEach(btn => {
                btn.classList.remove("active");
            });

            this.classList.add("active");

            // Update rewards layout
            rewardsContainer.classList.remove("list-view", "grid-view");
            rewardsContainer.classList.add(selectedView + "-view");

        });

    });

});



// Reward Popup Modal
const modal = document.getElementById('modal');
const closeBtn = document.getElementById('closeBtn');
const redeemBtn = document.getElementById('redeemBtn'); // null for non-members

document.querySelectorAll('.reward-details').forEach(function (link) {
    link.addEventListener('click', function (e) {
        e.preventDefault();

        const discount = Number(link.dataset.discount);
        const rebate = Number(link.dataset.rebate);
        const terms = link.dataset.terms.trim();

        document.getElementById('modalImage').src = link.dataset.image;
        document.getElementById('modalImage').alt = link.dataset.title;
        document.getElementById('modalTitle').textContent = link.dataset.title;
        document.getElementById('modalDiscount').textContent = discount;
        document.getElementById('modalRebate').textContent = rebate;
        document.getElementById('modalPoints').textContent = link.dataset.points;
        document.getElementById('modalExpiry').textContent = link.dataset.expiry_date;
        document.getElementById('modalQty').textContent = link.dataset.quantity;
        document.getElementById('modalTerms').textContent = terms;

        // Hide rows/sections that have nothing to show
        document.getElementById('rowDiscount').style.display = discount > 0 ? '' : 'none';
        document.getElementById('rowRebate').style.display = rebate > 0 ? '' : 'none';
        document.getElementById('termsLabel').style.display = terms ? '' : 'none';
        document.getElementById('modalTerms').style.display = terms ? '' : 'none';

        if (redeemBtn) {
            document.getElementById('modalRewardId').value = link.dataset.id;

            // Disable if not enough points
            const cost = Number(link.dataset.points);
            const enough = userPoints >= cost;

            redeemBtn.disabled = !enough;
            redeemBtn.textContent = enough
                ? 'Redeem'
                : 'Need ' + (cost - userPoints) + ' more points';
        }

        modal.classList.add('open');
    });
});

closeBtn.addEventListener('click', function () {
    modal.classList.remove('open');
});

// Close when clicking the dark backdrop or pressing Escape
modal.addEventListener('click', function (e) {
    if (e.target === modal) {
        modal.classList.remove('open');
    }
});

document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
        modal.classList.remove('open');
    }
});
