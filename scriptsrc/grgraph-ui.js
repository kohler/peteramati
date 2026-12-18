// grgraph-ui.js -- Peteramati JavaScript library
// Peteramati is Copyright (c) 2006-2024 Eddie Kohler
// See LICENSE for open-source distribution terms

import { hasClass, addClass, removeClass, handle_ui, $e } from "./ui.js";
import { hoturl } from "./hoturl.js";
import { wstorage } from "./utils.js";
import { GradeGraph } from "./grgraph.js";
import { GradeKde, GradeStats } from "./gradestats.js";
import { grgraph_profile } from "./grgraph-profile.js";


function mksvg(tag) {
    return document.createElementNS("http://www.w3.org/2000/svg", tag);
}

function grgraph_set_types(self) {
    const d = self.pa__gradedata;
    if (!d) {
        self.removeAttribute("data-pa-gg-types");
        return;
    }
    const pi = self.closest(".pa-psetinfo"),
        user_extension = !pi || pi.hasAttribute("data-pa-user-extension"),
        want_pdf = !d.entry || d.entry.type !== "select",
        plot_types = [];
    function add(suffix) {
        plot_types.push("cdf" + suffix);
        want_pdf && plot_types.push("pdf" + suffix);
    }
    if (d.series.extension && pi && user_extension) {
        add("-extension");
    }
    add("");
    if (d.series.extension && !pi) {
        add("-extension");
    }
    if (d.series.noextra) {
        add("-noextra");
    }
    plot_types.push("all");
    self.setAttribute("data-pa-gg-types", plot_types.join(" "));
}

function grgraph_type(self) {
    const old_plot_type = self.getAttribute("data-pa-gg-type");
    let plot_type = old_plot_type;
    if (!plot_type) {
        plot_type = wstorage(true, "pa-gg-type");
    }
    if (!plot_type) {
        let plotarg = wstorage(false, "pa-gg-type");
        if (plotarg && plotarg[0] === "{") {
            try {
                plotarg = JSON.parse(plotarg);
                // remember previous plot choice for up to two hours
                if (typeof plotarg.type === "string"
                    && typeof plotarg.at === "number"
                    && plotarg.at >= new Date().getTime() - 7200000) {
                    plot_type = plotarg.type;
                }
            } catch {
            }
        }
    }
    const plot_types = self.getAttribute("data-pa-gg-types").split(" ");
    if (!plot_type || plot_type === "default") {
        plot_type = plot_types[0];
    }
    if (plot_types.indexOf(plot_type) < 0) {
        const pdf = plot_type.startsWith("pdf");
        plot_type = plot_types.find(t => t.startsWith("pdf") === pdf) || plot_types[0];
    }
    if (plot_type !== old_plot_type) {
        self.setAttribute("data-pa-gg-type", plot_type);
        removeClass(self, old_plot_type);
        addClass(self, plot_type);
    }
    return plot_type;
}

function grgraph_draw() {
    const self = this, d = self.pa__gradedata;
    if (!d) {
        addClass(self, "hidden");
        $(self).removeData("paGradeGraph").off("redrawgraph");
        return;
    }
    removeClass(self, "hidden");

    const pi = self.closest(".pa-psetinfo"),
        form = self.closest("form"),
        ptconf = form ? form.pa__ptconf : null,
        user_extension = !pi || pi.hasAttribute("data-pa-user-extension"),
        plot_type = grgraph_type(self),
        want_all = plot_type.substring(0, 3) === "all",
        want_extension = plot_type.indexOf("-extension") >= 0
            || (want_all && user_extension && d.extension),
        want_noextra = plot_type.indexOf("-noextra") >= 0
            || (want_all && d.series.noextra && !want_extension);

    let $plot = $(self).find(".pa-plot");
    if (!$plot.length) {
        $plot = $(self);
    }

    const grgr = new GradeGraph($plot[0], d, plot_type);
    self.pa__gradegraph = grgr;

    if (grgr.total && grgr.total < grgr.max) {
        let total = mksvg("line");
        total.setAttribute("x1", grgr.xax(grgr.total));
        total.setAttribute("y1", grgr.yax(0));
        total.setAttribute("x2", grgr.xax(grgr.total));
        total.setAttribute("y2", grgr.yax(1));
        total.setAttribute("class", "pa-gg-anno-total");
        grgr.gg.appendChild(total);
    }

    // series
    let filtered = null;
    if (ptconf && ptconf.has_hidden) {
        filtered = d.series.all.filter((x, u) => {
            const user = ptconf.uidmap[u];
            return user && !user.hidden;
        });
    }

    const kde_nbins = Math.ceil((grgr.max - grgr.min) / 2), kde_hfactor = 0.08, kdes = {};
    if (plot_type === "pdf-extension") {
        kdes.extension = new GradeKde(d.series.extension, grgr, kde_hfactor, kde_nbins);
    } else if (plot_type === "pdf-noextra") {
        kdes.noextra = new GradeKde(d.series.noextra, grgr, kde_hfactor, kde_nbins);
    } else if (plot_type === "pdf") {
        kdes.main = new GradeKde(d.series.all, grgr, kde_hfactor, kde_nbins);
    }
    if (filtered && plot_type.startsWith("pdf")) {
        kdes.filtered = new GradeKde(filtered, grgr, kde_hfactor, kde_nbins);
    }
    for (let i in kdes) {
        grgr.maxp = Math.max(grgr.maxp, kdes[i].maxp);
    }

    if (filtered && plot_type.startsWith("pdf")) {
        grgr.append_pdf(kdes.filtered, "pa-gg-pdf pa-gg-filtered");
    }
    if (plot_type === "pdf-noextra") {
        grgr.append_pdf(kdes.noextra, "pa-gg-pdf pa-gg-noextra");
    } else if (plot_type === "pdf") {
        grgr.append_pdf(kdes.main, "pa-gg-pdf");
    } else if (plot_type === "pdf-extension") {
        grgr.append_pdf(kdes.extension, "pa-gg-pdf pa-gg-extension");
    }
    if (filtered && !plot_type.startsWith("pdf")) {
        grgr.append_cdf(filtered, "pa-gg-cdf pa-gg-filtered");
    }
    if (plot_type === "cdf-noextra"
        || (plot_type === "all" && d.series.noextra)) {
        grgr.append_cdf(d.series.noextra, "pa-gg-cdf pa-gg-noextra");
    }
    if (plot_type === "cdf"
        || plot_type === "all") {
        grgr.append_cdf(d.series.all, "pa-gg-cdf", 1);
    }
    if (plot_type === "cdf-extension"
        || (plot_type === "all" && d.series.extension && user_extension)) {
        grgr.append_cdf(d.series.extension, "pa-gg-cdf pa-gg-extension");
    }

    // cutoff block (currently showing it another way)
    // if (grgr.cutoff && plot_type.substring(0, 3) !== "pdf") {
    //     const cutoff = mksvg("rect");
    //     cutoff.setAttribute("x", grgr.xax(0));
    //     cutoff.setAttribute("y", grgr.yax(grgr.cutoff));
    //     cutoff.setAttribute("width", grgr.xax(grgr.max));
    //     cutoff.setAttribute("height", grgr.yax(0) - grgr.yax(grgr.cutoff));
    //     cutoff.setAttribute("fill", "rgba(255,0,0,0.1)");
    //     grgr.gg.appendChild(cutoff);
    // }

    // load user grade
    const sheet = pi ? pi.pa__gradesheet : null,
        total = sheet ? sheet.grade_total(want_noextra && !want_all) : null;
    if (total != null) {
        grgr.annotate(total);
    }

    // axes
    grgr.xaxis();
    grgr.yaxis();

    if (self.hasAttribute("data-pa-highlight")) {
        grgr.highlight_users();
    }

    grgr.hover();

    // summary
    $(self).find(".statistics").each(function () {
        const dd = grgr.hlcurve_series, stt = [];
        if (dd && dd.mean) {
            stt.push("mean " + dd.mean.toFixed(1));
        }
        if (dd && dd.median) {
            stt.push("median " + (grgr.xlabel(dd.median) ?? dd.median.toFixed(1)));
        }
        if (dd && dd.stddev) {
            stt.push("stddev " + dd.stddev.toFixed(1));
        }
        const t = [stt.join(", ")];
        if (dd && total != null) {
            const y = dd.count_at(total);
            if (dd.cutoff && y < dd.cutoff * dd.n) {
                t.push("≤" + Math.round(dd.cutoff * 100) + " %ile");
            } else {
                t.push(Math.round(Math.min(Math.max(1, y * 100 / dd.n), 99)) + " %ile");
            }
        }
        if (t.length) {
            removeClass(this, "hidden");
            this.innerHTML = t.join(" · ");
        } else {
            addClass(this, "hidden");
            this.innerHTML = "";
        }
    });

    $(self).find(".pa-grgraph-type").each(function () {
        const spec = [];
        if (plot_type.startsWith("cdf")) {
            spec.push("CDF");
        } else if (plot_type.startsWith("pdf")) {
            spec.push("PDF");
        }
        if (want_extension && !want_all) {
            spec.push("ext");
        }
        if (want_noextra && !want_all) {
            spec.push("no EC");
        }
        if (spec.length === 0) {
            if (this.lastChild && this.lastChild.nodeType === 1 && this.lastChild.className === "pa-grgraph-subtype")
                this.lastChild.remove();
        } else {
            if (!this.lastChild || this.lastChild.nodeType !== 1 || this.lastChild.className !== "pa-grgraph-subtype")
                this.append($e("span", "pa-grgraph-subtype"));
            this.lastChild.textContent = "(" + spec.join(", ") + ")";
        }
    });

    grgr.highlight_users();
    $(self).off("redrawgraph").on("redrawgraph", grgraph_draw);
}

// Make each graph in `self`'s grid span `data-pa-columns` columns, or as
// many as the grid has. Spans are cleared while measuring, since a span wider
// than the grid adds implicit columns.
function grgraph_set_columns(self) {
    const grid = self.parentElement;
    if (!grid || !self.hasAttribute("data-pa-columns")) {
        return;
    }
    const spanned = grid.querySelectorAll(":scope > [data-pa-columns]");
    for (const e of spanned) {
        e.style.gridColumn = "";
    }
    const tracks = getComputedStyle(grid).gridTemplateColumns.split(/\s+/).length;
    for (const e of spanned) {
        const n = +e.getAttribute("data-pa-columns");
        n > 0 && (e.style.gridColumn = `span ${Math.min(n, tracks)}`);
    }
}

export function grgraph() {
    grgraph_set_columns(this);
    if (this.hasAttribute("data-pa-profile")) {
        return grgraph_profile.call(this);
    }
    const self = this, arg = {};
    if (self.hasAttribute("data-pa-pset")) {
        arg.pset = self.getAttribute("data-pa-pset");
    }
    if (self.hasAttribute("data-pa-grade")) {
        arg.grade = self.getAttribute("data-pa-grade");
    }
    $.ajax(hoturl("=api/gradestatistics", arg), {
        type: "GET", cache: true, dataType: "json",
        success: function (d) {
            if (d.series && d.series.all) {
                self.pa__gradedata = new GradeStats(d);
                grgraph_set_types(self);
                grgraph_draw.call(self);
            }
        }
    });
}

handle_ui.on("js-grgraph-flip", function () {
    const elt = this.closest(".pa-grgraph"),
        plot_types = (elt.getAttribute("data-pa-gg-types") || "").split(/ /),
        plot_type = elt.getAttribute("data-pa-gg-type");
    let i = plot_types.indexOf(plot_type);
    if (i >= 0) {
        i = (i + (hasClass(this, "prev") ? plot_types.length - 1 : 1)) % plot_types.length;
        elt.setAttribute("data-pa-gg-type", plot_types[i]);
        wstorage(true, "pa-gg-type", plot_types[i]);
        wstorage(false, "pa-gg-type", {type: plot_types[i], at: new Date().getTime()});
        grgraph_draw.call(elt);
    }
});
