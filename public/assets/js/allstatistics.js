/*
 * All statistics page: prints the numbers and draws the bar chart.
 *
 * The numbers do not live in this file any more. allstatistics.php runs the
 * COUNT(*) queries and prints them as window.gapsStats / window.gapsChart
 * just before this script loads, so the page always shows real data.
 * The old hardcoded values below are kept only as a fallback in case the
 * script is ever loaded on a page that forgot to set them.
 */

const postStats = window.gapsStats || {
    totalPosts: 0,
    totalComments: 0,
    reportedPosts: 0,
    userComments: 0,
    totalActivities: 0,
    totalCompleted: 0
};

const chartData = window.gapsChart || [];

document.addEventListener("DOMContentLoaded", function () {

    // Summary cards - one value per stat card in the HTML.
    document.getElementById("totalPosts").textContent = postStats.totalPosts;
    document.getElementById("totalComments").textContent = postStats.totalComments;
    document.getElementById("reportedPosts").textContent = postStats.reportedPosts;
    document.getElementById("userComments").textContent = postStats.userComments;
    document.getElementById("totalActivities").textContent = postStats.totalActivities;
    document.getElementById("totalCompleted").textContent = postStats.totalCompleted;

    // Bar chart
    const chart = document.getElementById("postChart");

    // Nothing to draw (or no chart container on the page): stop here.
    if (!chart || chartData.length === 0) {
        return;
    }

    // The tallest bar becomes 100%, every other bar is relative to it.
    const highest = Math.max.apply(null, chartData.map(function (item) {
        return item.value;
    }));

    chartData.forEach(function (item) {

        // the height of this bar as a % of the tallest one.
        const height = highest > 0 ? (item.value / highest) * 100 : 0;

        // one column: number on top, bar, then the month name.
        const col = document.createElement("div");
        col.className = "bar-col";

        // the label is set as plain text, so the month names stay safe.
        const valueSpan = document.createElement("span");
        valueSpan.className = "bar-value";
        valueSpan.textContent = item.value;

        const bar = document.createElement("div");
        bar.className = "bar";
        bar.style.height = height + "%";

        const labelSpan = document.createElement("span");
        labelSpan.className = "bar-label";
        labelSpan.textContent = item.label;

        col.appendChild(valueSpan);
        col.appendChild(bar);
        col.appendChild(labelSpan);

        chart.appendChild(col);
    });

});
