
document.addEventListener("DOMContentLoaded", function () {

    // ---- 1. the character counter ----

    const message = document.getElementById("notifyMessage");
    const count = document.getElementById("notifyCount");
    const max = message.getAttribute("maxlength") || 255;

    // writes "34 / 255" under the box.
    function updateCount() {
        count.textContent = message.value.length + " / " + max;
    }

    message.addEventListener("input", updateCount);

    updateCount();
});
