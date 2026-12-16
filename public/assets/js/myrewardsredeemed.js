
document.addEventListener("DOMContentLoaded", () => {

    // =====================================
    // Available / Used Tabs
    // =====================================

    const tabButtons = document.querySelectorAll(".tab-btn");
    const containers = document.querySelectorAll(".my-rewards-container");

    tabButtons.forEach(button => {

        button.addEventListener("click", () => {

            const selectedTab = button.dataset.tab;

            tabButtons.forEach(btn => {
                btn.classList.remove("active");
            });

            containers.forEach(container => {
                container.classList.remove("active");
            });

            button.classList.add("active");

            document.getElementById(selectedTab).classList.add("active");

        });

    });


    // =====================================
    // Reward Details Popup
    // =====================================

    const modal = document.getElementById("myRewardModal");
    const closeBtn = document.getElementById("closeMyRewardBtn");

    const codeSection = document.getElementById("redemptionCodeSection");

    const modalImage = document.getElementById("myModalImage");
    const modalTitle = document.getElementById("myModalTitle");

    // Open popup when clicking reward details
    document.querySelectorAll(".my-reward-details").forEach(link => {

        link.addEventListener("click", event => {

            event.preventDefault();

            const data = link.dataset;

            // Display reward information
            modalImage.src = data.image;
            modalImage.alt = data.title;

            modalTitle.textContent = data.title;

            document.getElementById("myModalDiscount").textContent =
                data.discount;

            document.getElementById("myModalRebate").textContent =
                data.rebate;

            document.getElementById("myModalPoints").textContent =
                data.points;

            document.getElementById("myModalExpiry").textContent =
                data.expiry;

            document.getElementById("myModalTerms").textContent =
                data.terms;

            // Redemption code
            document.getElementById("myModalCode").textContent =
                data.code;

            // Show code only for available rewards
            codeSection.style.display =
                data.status === "Available" ? "block" : "none";

            // Reset copy button icon
            document.getElementById("copyCodeBtn").innerHTML =
                '<i class="fa-regular fa-copy"></i>';

            modal.classList.add("open");

        });

    });


    // =====================================
    // Close Popup
    // =====================================

    closeBtn.addEventListener("click", () => {
        modal.classList.remove("open");
    });

    modal.addEventListener("click", event => {

        if (event.target === modal) {
            modal.classList.remove("open");
        }

    });


    // =====================================
    // Copy Redemption Code
    // =====================================

    document.getElementById("copyCodeBtn").addEventListener("click", async () => {

        const code = document.getElementById("myModalCode").textContent;

        try {

            await navigator.clipboard.writeText(code);

            document.getElementById("copyCodeBtn").innerHTML =
                '<i class="fa-solid fa-check"></i>';

        } catch (error) {

            alert("Unable to copy code. Please copy it manually.");

        }

    });

});
