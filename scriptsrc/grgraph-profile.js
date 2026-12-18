// grgraph-profile.js -- Peteramati JavaScript library
// Peteramati is Copyright (c) 2006-2026 Eddie Kohler
// See LICENSE for open-source distribution terms

import { hasClass, addClass, removeClass, handle_ui, $e } from "./ui.js";
import { hoturl } from "./hoturl.js";
import { sprintf } from "./utils.js";
import { event_to_point } from "./svgpathutil.js";
import { GradeStats } from "./gradestats.js";


// A profile graph draws one polyline per student across several grades.
// Each grade is a vertical axis; the y coordinate is the student's rank,
// CDF position, or raw score on that grade, with better grades on top.

const YMODES = ["rank", "cdf", "norm", "raw"],
    stats_cache = new Map;

function mksvg(tag, attrs) {
    const e = document.createElementNS("http://www.w3.org/2000/svg", tag);
    for (const k in attrs || {}) {
        e.setAttribute(k, attrs[k]);
    }
    return e;
}

function load_stats(pos) {
    const arg = {pset: pos.pset};
    if (pos.grade) {
        arg.grade = pos.grade;
    }
    const url = hoturl("=api/gradestatistics", arg);
    let p = stats_cache.get(url);
    if (!p) {
        p = new Promise(resolve => {
            $.ajax(url, {
                type: "GET", cache: true, dataType: "json",
                success: d => resolve(d && d.series && d.series.all ? new GradeStats(d) : null),
                error: () => resolve(null)
            });
        });
        stats_cache.set(url, p);
    }
    return p;
}


class ProfileAxis {
    constructor(pos, gs) {
        this.title = pos.title;
        this.entry = gs ? gs.entry : null;
        this.series = gs ? gs.series.all : null;
        this.n = this.series && this.series.cdfu ? this.series.n : 0;
        this.values = new Map;
        if (this.n) {
            const cdf = this.series.cdf, cdfu = this.series.cdfu;
            let ci = 0;
            for (let ui = 0; ui !== cdfu.length; ++ui) {
                while (ui >= cdf[ci + 1]) {
                    ci += 2;
                }
                this.values.set(cdfu[ui], cdf[ci]);
            }
        }
        const gc = this.entry ? this.entry.gc : null;
        if (gc && gc.graph_range) {
            [this.min, this.max] = gc.graph_range.call(this.entry);
        } else if (this.n) {
            const smin = this.series.min();
            if (this.entry && this.entry.type === "letter") {
                this.min = Math.min(65, smin);
            } else {
                this.min = Math.min(0, smin);
            }
            this.max = Math.max(this.series.max(), gs.maxtotal || 0);
        } else {
            this.min = 0;
            this.max = 1;
        }
        if (this.min >= this.max) {
            this.max = this.min + 1;
        }
        // `norm` divides by possible points; select option k of N is k/N
        if (this.entry && this.entry.type === "select") {
            this.possible = this.entry.options.length;
        } else {
            this.possible = (gs && gs.maxtotal) || (this.n ? this.series.max() : 0) || 1;
        }
    }

    norm(v) {
        return v / this.possible;
    }

    rank(v) {
        return this.n - this.series.count_at(v) + 1;
    }

    /** @return {?number} */
    frac(uid, pg) {
        const v = this.values.get(uid);
        if (v == null) {
            return null;
        } else if (pg.ymode === "rank") {
            return pg.nrank > 1 ? 1 - (this.rank(v) - 1) / (pg.nrank - 1) : 1;
        } else if (pg.ymode === "cdf") {
            return this.series.count_at(v) / this.n;
        } else if (pg.ymode === "norm") {
            return (this.norm(v) - pg.nlo) / (pg.nhi - pg.nlo);
        }
        return (v - this.min) / (this.max - this.min);
    }

    text(v) {
        const gc = this.entry ? this.entry.gc : null;
        if (gc && gc.graph_text) {
            return gc.graph_text.call(this.entry, v);
        }
        return sprintf("%.1r", v);
    }

    raw_tics() {
        const gc = this.entry ? this.entry.gc : null;
        if (gc && gc.tics) {
            return gc.tics.call(this.entry).filter(t => !t.notic);
        }
        return [{x: this.min, text: this.text(this.min)},
                {x: this.max, text: this.text(this.max)}];
    }
}


class ProfileGraph {
    constructor(elt, spec, gss) {
        this.elt = elt;
        this.axes = spec.positions.map((pos, i) => new ProfileAxis(pos, gss[i]));
        this.ymode = YMODES.includes(spec.y) ? spec.y : "rank";
        this.nrank = Math.max(1, ...this.axes.map(a => a.n));
        // `norm` range: 0–100%, extended to cover extra credit or negatives
        const axn = this.axes.filter(a => a.n);
        this.nlo = Math.min(0, ...axn.map(a => a.norm(a.series.min())));
        this.nhi = Math.max(1, ...axn.map(a => a.norm(a.series.max())));
        this.lines = new Map;
        this.hover_uid = null;
    }

    get ptconf() {
        const form = this.elt.closest("form");
        return form ? form.pa__ptconf : null;
    }

    draw() {
        const plot = this.elt.querySelector(".pa-plot");
        this.tw = plot.clientWidth;
        this.th = plot.clientHeight;
        this.svg = mksvg("svg", {width: this.tw, height: this.th, overflow: "visible"});
        this.gg = mksvg("g");
        this.gx = mksvg("g", {class: "pa-gg-axis pa-gg-xaxis"});
        this.gy = mksvg("g", {class: "pa-gg-axis pa-gg-yaxis"});
        this.svg.append(this.gg, this.gx, this.gy);
        plot.replaceChildren(this.svg);
        this.hover_uid = null;
        this.hoveranno = null;

        this.#layout();
        this.#draw_axes();
        this.#draw_lines();
        this.highlight_users();
        this.#update_subtype();

        this.svg.addEventListener("mousemove", ev => this.#handle_hover(ev));
        this.svg.addEventListener("mouseleave", () => this.#set_hover(null));
        this.svg.addEventListener("click", ev => this.#handle_click(ev));
    }

    #text_width(text) {
        const t = mksvg("text");
        t.append(text);
        this.gx.append(t);
        const w = t.getBBox().width;
        t.remove();
        return w;
    }

    #layout() {
        const t = mksvg("text");
        t.append("888");
        this.gx.append(t);
        const bb = t.getBBox();
        t.remove();
        this.xdw = bb.width / 3;
        this.xdh = bb.height;

        const tws = this.axes.map(ax => this.#text_width(ax.title)),
            tw0 = tws[0], twn = tws[tws.length - 1];
        let ylw = 0;
        if (this.ymode === "rank") {
            ylw = this.xdw * (String(this.nrank).length + 1);
        } else if (this.ymode === "cdf" || this.ymode === "norm") {
            ylw = this.xdw * 4.5;
        }
        this.ml = Math.ceil(Math.max(ylw + 8, tw0 / 2 + 2));
        this.mr = Math.ceil(Math.max(twn / 2 + 2, this.ymode === "raw" ? this.xdw * 6 : 0));
        this.mt = Math.ceil(this.xdh / 2 + 2);
        this.gw = Math.max(this.tw - this.ml - this.mr, 1);
        // stagger axis labels onto two rows if neighbors would overlap
        const spacing = this.gw / Math.max(this.axes.length - 1, 1);
        this.stagger = tws.some((w, i) => i > 0 && (w + tws[i - 1]) / 2 + 6 > spacing);
        this.mb = Math.ceil(this.xdh * (this.stagger ? 2 : 1) + 8);
        this.gh = Math.max(this.th - this.mt - this.mb, 1);
        this.gg.setAttribute("transform", `translate(${this.ml},${this.mt})`);
        this.gx.setAttribute("transform", `translate(${this.ml},${this.mt + this.gh})`);
        this.gy.setAttribute("transform", `translate(${this.ml},${this.mt})`);
    }

    xax(i) {
        const na = this.axes.length;
        return na > 1 ? i * this.gw / (na - 1) : this.gw / 2;
    }

    yax(frac) {
        return (1 - frac) * this.gh;
    }

    #draw_axes() {
        const d = [];
        this.axes.forEach((ax, i) => {
            const x = this.xax(i);
            d.push(`M${x},0V${this.gh}`);
            const t = mksvg("text", {x: x, y: this.xdh * (this.stagger && i % 2 ? 2 : 1) + 4});
            t.append(ax.title);
            this.gx.append(t);
            if (this.ymode === "raw") {
                let lasty = -Infinity;
                for (const tic of ax.raw_tics()) {
                    const y = this.yax((tic.x - ax.min) / (ax.max - ax.min));
                    if (Math.abs(y - lasty) >= this.xdh) {
                        const tt = mksvg("text", {x: x + 4, y: y + 0.3 * this.xdh, class: "pa-gg-profile-tic"});
                        tt.append(tic.text);
                        this.gy.append(tt);
                        d.push(`M${x},${y}h3`);
                        lasty = y;
                    }
                }
            }
        });
        if (this.ymode !== "raw") {
            for (const [frac, text] of this.#ylabels()) {
                const y = this.yax(frac), t = mksvg("text", {x: -6, y: y + 0.3 * this.xdh});
                t.append(text);
                this.gy.append(t);
                d.push(`M-3,${y}h3`);
            }
        }
        this.gg.append(mksvg("path", {d: d.join(""), class: "pa-gg-profile-axis"}));
    }

    #ylabels() {
        const nlabels = Math.max(2, Math.floor(this.gh / (this.xdh * 1.5))), a = [];
        if (this.ymode === "cdf" || this.ymode === "norm") {
            const lo = this.ymode === "norm" ? this.nlo : 0,
                hi = this.ymode === "norm" ? this.nhi : 1;
            let step = 100;
            for (const s of [10, 20, 25, 50, 100]) {
                step = s;
                if ((hi - lo) * 100 / s < nlabels) {
                    break;
                }
            }
            for (let p = Math.ceil(lo * 100 / step) * step; p <= hi * 100 + 1e-9; p += step) {
                a.push([(p / 100 - lo) / (hi - lo), p + "%"]);
            }
            return a;
        }
        const n = this.nrank;
        let step = 1;
        for (const s of [1, 2, 5, 10, 20, 25, 50, 100, 200, 250, 500, 1000]) {
            step = s;
            if ((n - 1) / s < nlabels) {
                break;
            }
        }
        const frac = r => n > 1 ? 1 - (r - 1) / (n - 1) : 1;
        a.push([1, "1"]);
        for (let r = step; r < n; r += step) {
            if ((r - 1) / (n - 1) * this.gh >= this.xdh
                && (n - r) / (n - 1) * this.gh >= this.xdh) {
                a.push([frac(r), String(r)]);
            }
        }
        n > 1 && a.push([0, String(n)]);
        return a;
    }

    #visible_uids() {
        const uids = new Set, ptconf = this.ptconf,
            filtered = ptconf && ptconf.has_hidden;
        for (const ax of this.axes) {
            for (const uid of ax.values.keys()) {
                if (!filtered
                    || (ptconf.uidmap[uid] && !ptconf.uidmap[uid].hidden)) {
                    uids.add(uid);
                }
            }
        }
        return uids;
    }

    #draw_lines() {
        this.lines.clear();
        for (const uid of this.#visible_uids()) {
            const pts = this.axes.map((ax, i) => {
                const f = ax.frac(uid, this);
                return f == null ? null : [this.xax(i), this.yax(f)];
            });
            const d = [], g = mksvg("g", {class: "pa-gg-profile", "data-pa-uid": uid});
            pts.forEach((pt, i) => {
                if (!pt) {
                    return;
                }
                const prev = i > 0 && pts[i - 1], next = i + 1 < pts.length && pts[i + 1];
                if (prev) {
                    d.push(`L${pt[0]},${pt[1]}`);
                } else if (next) {
                    d.push(`M${pt[0]},${pt[1]}`);
                } else {
                    g.append(mksvg("circle", {cx: pt[0], cy: pt[1], r: 2.5}));
                }
            });
            d.length && g.prepend(mksvg("path", {d: d.join("")}));
            this.gg.append(g);
            this.lines.set(uid, {elt: g, pts: pts});
        }
    }

    // Highlight types, in increasing drawing priority. `hover` comes from
    // the student table; `main` from checked students.
    static hltypes(attrs) {
        const types = [];
        for (const attr of attrs) {
            if (attr.name.startsWith("data-pa-highlight") && attr.value !== "") {
                types.push(attr.name === "data-pa-highlight" ? "main" : attr.name.substring(18));
            }
        }
        const prio = t => (t === "hover" ? 2 : (t === "main" ? 1 : 0));
        return types.sort((a, b) => prio(a) - prio(b) || a.localeCompare(b));
    }

    highlight_users() {
        if (!this.gg) {
            return;
        }
        const hl = new Map;
        for (const type of ProfileGraph.hltypes(this.elt.attributes)) {
            const attr = type === "main" ? "data-pa-highlight" : "data-pa-highlight-" + type;
            for (const uid of this.elt.getAttribute(attr).split(/\s+/)) {
                uid !== "" && hl.set(+uid, type);
            }
        }
        if (this.hover_uid != null) {
            hl.set(this.hover_uid, "hover");
        }
        const raised = [];
        for (const [uid, line] of this.lines) {
            const type = hl.get(uid);
            line.elt.setAttribute("class", type ? `pa-gg-profile pa-gg-profile-hl hl-${type}` : "pa-gg-profile");
            type && raised.push(line.elt);
        }
        const order = t => ["hover", "main"].indexOf(t);
        raised.sort((a, b) => order(hl.get(+a.getAttribute("data-pa-uid"))) - order(hl.get(+b.getAttribute("data-pa-uid"))));
        this.gg.append(...raised);
        if (this.hoveranno) {
            this.gg.append(this.hoveranno);
        }
        if (raised.length) {
            addClass(this.gg, "pa-gg-has-hl");
        } else {
            removeClass(this.gg, "pa-gg-has-hl");
        }
    }

    #nearest_uid(ev) {
        const pt = event_to_point(this.gg, ev), x = pt[0], y = pt[1],
            na = this.axes.length;
        let i0, t;
        if (na === 1) {
            i0 = 0;
            t = 0;
        } else {
            const ix = Math.max(0, Math.min(na - 1, x * (na - 1) / this.gw));
            i0 = Math.min(Math.floor(ix), na - 2);
            t = ix - i0;
        }
        let best = null, bestd = 6;
        const dists = [];
        for (const [uid, line] of this.lines) {
            const p0 = line.pts[i0], p1 = na > 1 ? line.pts[i0 + 1] : null;
            let ly;
            if (p0 && p1) {
                ly = p0[1] + t * (p1[1] - p0[1]);
            } else if (p0 && t < 0.25) {
                ly = p0[1];
            } else if (p1 && t > 0.75) {
                ly = p1[1];
            } else {
                continue;
            }
            const dist = Math.abs(ly - y);
            dists.push(dist);
            if (dist < bestd) {
                best = uid;
                bestd = dist;
            }
        }
        // number of other lines that coincide with the nearest one
        const nother = best == null ? 0 : dists.filter(d => d < bestd + 0.5).length - 1;
        return [best, pt, nother];
    }

    #handle_hover(ev) {
        const [uid, pt, nother] = this.#nearest_uid(ev);
        this.#set_hover(uid, pt, nother);
    }

    #set_hover(uid, pt, nother) {
        if (uid !== this.hover_uid) {
            this.hover_uid = uid;
            this.highlight_users();
        }
        if (uid == null) {
            this.hoveranno && this.hoveranno.remove();
            this.hoveranno = null;
            this.svg.style.cursor = "";
            return;
        }
        this.svg.style.cursor = "pointer";
        if (!this.hoveranno) {
            this.hoveranno = mksvg("g", {class: "pa-gg-profile-name"});
            this.hoveranno.append(mksvg("rect", {class: "pa-gg-hover-box", rx: 3}),
                                  mksvg("text", {class: "pa-gg-hover-text"}));
            this.gg.append(this.hoveranno);
        }
        const ptconf = this.ptconf, s = ptconf ? ptconf.uidmap[uid] : null,
            text = this.hoveranno.lastChild, rect = this.hoveranno.firstChild;
        text.textContent = (s ? ptconf.render_tooltip_name(s) : "#" + uid)
            + (nother ? ` +${nother}` : "");
        const bb = text.getBBox(),
            right = pt[0] + bb.width + 16 > this.gw,
            tx = right ? pt[0] - bb.width - 12 : pt[0] + 12,
            ty = Math.max(pt[1] - 8, this.xdh);
        text.setAttribute("x", tx);
        text.setAttribute("y", ty);
        rect.setAttribute("x", tx - 3);
        rect.setAttribute("y", ty - this.xdh * 0.8);
        rect.setAttribute("width", bb.width + 6);
        rect.setAttribute("height", this.xdh + 2);
    }

    #handle_click(ev) {
        const [uid] = this.#nearest_uid(ev), form = this.elt.closest("form");
        if (uid != null && form) {
            const cb = form.querySelector(`tr[data-pa-uid="${uid}"] input[type=checkbox].js-grgraph-highlight`);
            cb && cb.click();
        }
    }

    #update_subtype() {
        const title = this.elt.querySelector(".pa-grgraph-type");
        if (!title) {
            return;
        }
        let sub = title.querySelector(".pa-grgraph-subtype");
        if (!sub) {
            sub = $e("span", "pa-grgraph-subtype");
            title.append(sub);
        }
        sub.textContent = "(" + this.ymode + ")";
    }

    flip(delta) {
        const i = YMODES.indexOf(this.ymode);
        this.ymode = YMODES[(i + delta + YMODES.length) % YMODES.length];
        this.draw();
    }
}


export function grgraph_profile() {
    const elt = this;
    if (elt.pa__gradegraph instanceof ProfileGraph) {
        elt.pa__gradegraph.draw();
        return;
    }
    const spec = JSON.parse(elt.getAttribute("data-pa-profile"));
    Promise.all(spec.positions.map(load_stats)).then(gss => {
        if (!(elt.pa__gradegraph instanceof ProfileGraph)) {
            elt.pa__gradegraph = new ProfileGraph(elt, spec, gss);
            $(elt).on("redrawgraph", () => elt.pa__gradegraph.draw());
        }
        elt.pa__gradegraph.draw();
    });
}

handle_ui.on("js-grgraph-profile-flip", function () {
    const gg = this.closest(".pa-grgraph").pa__gradegraph;
    gg instanceof ProfileGraph && gg.flip(hasClass(this, "prev") ? -1 : 1);
});
