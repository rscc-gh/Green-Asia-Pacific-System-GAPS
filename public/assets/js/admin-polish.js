// this script is for the admin pages only. it does two small things:
//   1. reveals cards, tables and headings as they scroll into view
//   2. counts the numbers in the stat cards up from zero
// both are skipped when the system asks for reduced motion, so nothing moves
// for those users. the real styles are in admin-polish.css.

document.addEventListener("DOMContentLoaded", function () {

    // the system setting that says "do not animate".
    var reduce = window.matchMedia
        && window.matchMedia("(prefers-reduced-motion: reduce)").matches;

    // ---- 1. reveal on scroll ----

    if (!reduce && "IntersectionObserver" in window) {

        var root = document.documentElement;

        // the css hides these only when this class is present, so a page
        // without this script just shows everything straight away.
        root.classList.add("admin-motion");

        var selector = ".page-head, .filter-row, .section-title, .stat-card, "
            + ".chart-card, .table-card, .compose-card, .delete-card, .notice, "
            + ".review-head, .review-strip, .review-layout, .strip-stat";

        var items = document.querySelectorAll(selector);

        // the delay for each element that takes part in a stagger.
        var delays = [];

        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) {
                    return;
                }

                var el = entry.target;
                var delay = delays.indexOf(el) !== -1 ? 55 * Array.prototype.indexOf.call(el.parentElement.children, el) : 0;

                observer.unobserve(el);

                if (delay > 0) {
                    el.style.transitionDelay = delay + "ms";
                }

                el.classList.add("is-visible");

                // clear the delay after the reveal, so hover effects stay quick.
                window.setTimeout(function () {
                    el.style.transitionDelay = "";
                }, 800 + delay);
            });
        }, {
            rootMargin: "0px 0px -30px 0px",
            threshold: 0.05
        });

        Array.prototype.forEach.call(items, function (el) {
            el.classList.add("reveal");

            // the cards inside one stat-cards row come in one after the other.
            if (el.classList.contains("stat-card")
                && el.parentElement
                && el.parentElement.classList.contains("stat-cards")) {
                delays.push(el);
            }

            observer.observe(el);
        });
    }

    // ---- 2. count the stat numbers up from zero ----

    if (!reduce) {
        var numbers = document.querySelectorAll(".page-main .stat-value");

        Array.prototype.forEach.call(numbers, function (el) {
            var target = parseInt((el.textContent || "").trim(), 10);

            // only whole numbers above zero are worth a count up.
            if (isNaN(target) || target <= 0) {
                return;
            }

            var duration = 600;
            var started = null;

            el.textContent = "0";

            function step(now) {
                if (started === null) {
                    started = now;
                }

                var progress = Math.min((now - started) / duration, 1);

                // the same easing curve the reveal uses: quick start, soft stop.
                var eased = 1 - Math.pow(1 - progress, 3);

                el.textContent = String(Math.round(target * eased));

                if (progress < 1) {
                    window.requestAnimationFrame(step);
                } else {
                    el.textContent = String(target);
                }
            }

            window.requestAnimationFrame(step);
        });
    }

});
