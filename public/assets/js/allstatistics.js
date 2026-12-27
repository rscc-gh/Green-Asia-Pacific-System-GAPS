// this script is for the all statistics page. it puts the numbers in the
// stat cards and draws the three bar charts: posts, activities and rewards.
// the numbers are not written here: allstatistics.php runs the count queries and
// prints them into the page before this file loads,
// so the page always shows the real numbers.
// the zeros below are only a fallback, for a page that forgot to set them.

const pageStats = window.gapsStats || {};
const charts = window.gapsCharts || {};

// every stat card on the page, by the id of its number element.
const statCardIds = [
    "totalPosts",
    "totalComments",
    "reportedPosts",
    "userComments",
    "totalActivities",
    "activeActivities",
    "pendingActivities",
    "totalCompletions",
    "totalRewards",
    "activeRewards",
    "totalClaims",
    "totalStock"
];

// draws one chart. elementId is the empty box on the page, data is a list of
// { label, value } points, one per month.
function renderChart(elementId, data) {

    const chart = document.getElementById(elementId);

    // no box on the page, or nothing to draw, so stop here.
    if (!chart || !data || data.length === 0) {
        return;
    }

    // the tallest bar becomes 100%, every other bar is relative to it.
    const highest = Math.max.apply(null, data.map(function (item) {
        return item.value;
    }));

    data.forEach(function (item) {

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
}

document.addEventListener("DOMContentLoaded", function () {

    // fill the summary cards, one id per card in the html. a missing number
    // shows 0 so the card is never empty.
    statCardIds.forEach(function (id) {
        const el = document.getElementById(id);

        if (el) {
            el.textContent = pageStats[id] ?? 0;
        }
    });

    // the posts chart uses the old single-chart value if gapsCharts is missing.
    renderChart("postChart", charts.posts || window.gapsChart || []);
    renderChart("activityChart", charts.activities || []);
    renderChart("rewardChart", charts.rewards || []);

});
