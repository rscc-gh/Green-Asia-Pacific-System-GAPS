// opens and closes the sidebar. the css does the sliding, this only flips
// the "closed" class on when the menu button is pressed.
function toggleSidebar() {
    const sidebar = document.getElementById("sidebar");
    sidebar.classList.toggle("closed");
}
