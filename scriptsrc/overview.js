// overview.js -- Peteramati JavaScript library
// Peteramati is Copyright (c) 2006-2026 Eddie Kohler
// See LICENSE for open-source distribution terms

// The overview's student column is sticky. Fit it to the visible part of
// its grid so the whole list can be scrolled into view.

let fit_scheduled = false;

function fit_users() {
    fit_scheduled = false;
    for (const u of document.querySelectorAll(".pa-grade-overview-users")) {
        if (getComputedStyle(u).position !== "sticky") {
            u.style.height = "";
            continue;
        }
        const gr = u.parentElement.getBoundingClientRect(),
            top = Math.max(0, gr.top),
            bottom = Math.min(window.innerHeight, gr.bottom);
        u.style.height = Math.max(bottom - top, 0) + "px";
    }
}

function schedule_fit_users() {
    if (!fit_scheduled) {
        fit_scheduled = true;
        requestAnimationFrame(fit_users);
    }
}

$(function () {
    if (document.querySelector(".pa-grade-overview-users")) {
        fit_users();
        window.addEventListener("scroll", schedule_fit_users, {passive: true});
        window.addEventListener("resize", schedule_fit_users);
    }
});
