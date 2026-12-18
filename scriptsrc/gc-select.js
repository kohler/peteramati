// gc-select.js -- Peteramati JavaScript library
// Peteramati is Copyright (c) 2006-2024 Eddie Kohler
// See LICENSE for open-source distribution terms

import { GradeClass } from "./gc.js";
import { input_set_default_value } from "./ui.js";


function option_title(opt) {
    return "" + (typeof opt === "object" ? opt.title || opt.value : opt);
}

GradeClass.add("select", {
    initialize: function () {
        this.object_options = null;
        for (const opt of this.options) {
            if (typeof opt === "object") {
                this.object_options = this.object_options || [];
                this.object_options.push(opt);
            }
        }
    },
    text: function (v) {
        if (v == null) {
            return "";
        }
        if (this.object_options) {
            for (const opt of this.options) {
                if (opt.value == v)
                    return "" + (opt.title || opt.value);
            }
        }
        return "" + v;
    },
    simple_text: GradeClass.basic_text,
    mount_edit: function (elt, id) {
        const sel = document.createElement("select");
        sel.className = "uich pa-gradevalue pa-fresh";
        sel.name = this.key;
        sel.id = id;
        sel.disabled = this.disabled;
        const nonee = document.createElement("option");
        nonee.value = "";
        nonee.append("None");
        sel.append(nonee);
        for (const opt of this.options) {
            const oe = document.createElement("option");
            if (typeof opt === "object") {
                oe.value = opt.value;
                oe.append(opt.title || opt.value);
            } else {
                oe.value = opt;
                oe.append(opt);
            }
            sel.append(oe);
        }
        const sp = document.createElement("span");
        sp.className = "select";
        sp.append(sel);
        return sp;
    },
    update_edit: function (elt, v, opts) {
        const gt = this.simple_text(v),
            ve = elt.firstChild.firstChild;
        input_set_default_value(ve, gt);
        ve.value = gt;
        if (opts.reset && opts.mixed) {
            if (ve.options[0].value !== "") {
                const oe = document.createElement("option");
                oe.value = "";
                oe.append("Mixed");
                ve.insertBefore(oe, ve.firstChild);
            }
            ve.selectedIndex = 0;
        } else if (gt !== "" && ve.options[0].value === "") {
            ve.remove(0);
        }
    },
    configure_column: function (col) {
        col = GradeClass.basic_configure_column.call(this, col);
        col.className += " gt-el";
        return col;
    },
    // sort by position in `options`; values not in `options` sort after
    // those that are, and missing values last
    make_compare: function (col) {
        const gidx = col.gidx, rank = new Map;
        this.options.forEach((opt, i) => {
            rank.set(String(typeof opt === "object" ? opt.value : opt), i);
        });
        function key(v) {
            if (v === "" || v == null) {
                return null;
            }
            const r = rank.get(String(v));
            return r != null ? r : rank.size;
        }
        return function (a, b) {
            const ag = a.grades && a.grades[gidx],
                bg = b.grades && b.grades[gidx],
                ak = key(ag), bk = key(bg);
            if (ak === null || bk === null) {
                if (ak !== null) {
                    return -1;
                } else if (bk !== null) {
                    return 1;
                }
            } else if (ak !== bk) {
                return ak - bk;
            } else if (ak === rank.size && ag !== bg) {
                return String(ag).localeCompare(String(bg));
            }
            return a._sort_user.localeCompare(b._sort_user);
        };
    },
    tcell_width: function (col) {
        let w = 0;
        for (const opt of this.options) {
            let ot = typeof opt === "object" ? opt.title || opt.value : opt;
            w = Math.max(w, ot.toString().length);
        }
        return Math.max(GradeClass.basic_tcell_width.call(this, col),
                        Math.floor(Math.min(w, 10) * 1.25) / 2);
    },
    // grade graphs place option `i` (0-based) at x = i + 1
    tics: function () {
        return this.options.map((opt, i) => ({x: i + 1, text: option_title(opt)}));
    },
    graph_range: function () {
        return [0.5, this.options.length + 0.5];
    },
    graph_text: function (x) {
        const opt = this.options[Math.round(x) - 1];
        return opt == null ? "" : option_title(opt);
    },
    justify: "left",
    sort: "forward"
});
