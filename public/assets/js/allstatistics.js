// all statistics page: fills the six cards and draws the bar chart.
// the numbers come from allstatistics.php, which counts them in the database
// and writes them into the page before this file runs.
// the zeroes below only cover a page that forgot to set them.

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

    // one card per id from the html.
    document.getElementById("totalPosts").textContent = postStats.totalPosts;
    document.getElementById("totalComments").textContent = postStats.totalComments;
    document.getElementById("reportedPosts").textContent = postStats.reportedPosts;
    document.getElementById("userComments").textContent = postStats.userComments;
    document.getElementById("totalActivities").textContent = postStats.totalActivities;
    document.getElementById("totalCompleted").textContent = postStats.totalCompleted;

    // the empty box that the bars go into.
    const chart = document.getElementById("postChart");

    // nothing to draw, so stop here.
    if (!chart || chartData.length === 0) {
        return;
    }

    // the tallest bar is 100%, the rest are measured against it.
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
