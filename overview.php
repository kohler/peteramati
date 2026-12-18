<?php
// overview.php -- Peteramati overview page
// Peteramati is Copyright (c) 2006-2019 Eddie Kohler and others
// See LICENSE for open-source distribution terms

require_once("src/initweb.php");
if ($Me->is_empty() || !$Me->isPC) {
    $Me->escape();
}

class Overview_Page {
    /** @var Conf
     * @readonly */
    public $conf;
    /** @var Contact
     * @readonly */
    public $viewer;
    /** @var Qrequest
     * @readonly */
    public $qreq;


    function __construct(Contact $viewer, Qrequest $qreq)  {
        $this->conf = $viewer->conf;
        $this->viewer = $viewer;
        $this->qreq = $qreq;
    }

    static function go(Contact $viewer, Qrequest $qreq) {
        $op = new Overview_Page($viewer, $qreq);
        $op->handle_requests();
        $op->render_page();
    }

    function handle_requests() {
    }

    /** @param string $req
     * @return ?array{Pset,?GradeEntry} */
    private function resolve($req) {
        if (($dot = strpos($req, ".")) !== false) {
            $pset = $this->conf->pset_by_key(substr($req, 0, $dot));
            $ge = $pset ? $pset->gradelike_by_key(substr($req, $dot + 1)) : null;
            return $ge ? [$pset, $ge] : null;
        }
        $pset = $this->conf->pset_by_key($req);
        return $pset ? [$pset, null] : null;
    }

    /** @return bool */
    private function visible(Pset $pset) {
        return $this->viewer->can_view_pset($pset) && !$pset->disabled;
    }

    /** @param object $req
     * @return ?array{type:"profile",title:string,y:string,positions:list<array{Pset,?GradeEntry,string}>} */
    private function profile_graph($req) {
        $y = $req->y ?? "rank";
        if (!in_array($y, ["rank", "cdf", "norm", "raw"], true)) {
            $this->conf->warning_msg("<0>Overview profile has bad “y” (expected “rank”, “cdf”, “norm”, or “raw”)");
            return null;
        }
        $positions = [];
        foreach ($req->positions ?? [] as $preq) {
            $key = is_object($preq) ? $preq->key ?? null : $preq;
            $pg = is_string($key) ? $this->resolve($key) : null;
            if (!$pg) {
                $this->conf->warning_msg("<0>Overview profile position “" . json_encode($preq) . "” not found");
            } else if ($this->visible($pg[0])) {
                $positions[] = [$pg[0], $pg[1], is_object($preq) ? $preq->title ?? $key : $key];
            }
        }
        if (empty($positions)) {
            return null;
        }
        return ["type" => "profile", "title" => $req->title ?? "profile", "y" => $y, "positions" => $positions];
    }

    /** @param object $req
     * @return ?array{type:"cdf",pset:Pset,ge:?GradeEntry,title:?string} */
    private function cdf_graph($req) {
        $key = $req->key ?? null;
        if (!is_string($key) || !($pg = $this->resolve($key))) {
            $this->conf->warning_msg("<0>Overview display “" . (is_string($key) ? $key : json_encode($req)) . "” not found");
            return null;
        } else if (!$this->visible($pg[0])) {
            return null;
        }
        $abbr = $req->abbr ?? null;
        if ($abbr !== null && !is_string($abbr)) {
            $this->conf->warning_msg("<0>Overview display “{$key}” has bad “abbr”");
            $abbr = null;
        }
        return ["type" => "cdf", "pset" => $pg[0], "ge" => $pg[1], "key" => $key,
                "title" => $req->title ?? null, "abbr" => $abbr];
    }

    /** @param array $g
     * @return string */
    private static function cdf_title($g) {
        if ($g["title"] !== null) {
            return $g["title"];
        }
        return $g["pset"]->title . ($g["ge"] ? ".{$g["ge"]->title}" : "");
    }

    /** @param list<array> $graphs
     * @return array{array{entries:array<string,array>,order:list<string>},array<int,list>} */
    private function table_grades($graphs, StudentSet $sset) {
        $entries = $order = $seen = $values = [];
        foreach ($graphs as $g) {
            if ($g["type"] !== "cdf" || isset($seen[$g["key"]])) {
                continue;
            }
            $seen[$g["key"]] = true;
            $pset = $g["pset"];
            $ge = $g["ge"];
            $gidx = count($order);
            $ej = $ge ? $ge->json(VF_TF, null) : [];
            $ej["key"] = $order[] = "o{$gidx}";
            $ej["title"] = self::cdf_title($g);
            $ej["short_title"] = $g["abbr"] ?? $g["key"];
            $ej["readonly"] = true;
            $entries[$ej["key"]] = $ej;
            $sset->set_pset($pset);
            foreach ($sset as $uid => $info) {
                $v = $ge ? $info->grade_value($ge) : $info->visible_total();
                if ($v !== null && $v !== false) {
                    $values[$uid][$gidx] = is_float($v) ? round($v, 2) : $v;
                }
            }
        }
        $ug = [];
        foreach ($values as $uid => $vs) {
            $ug[$uid] = [];
            for ($i = 0; $i !== count($order); ++$i) {
                $ug[$uid][] = $vs[$i] ?? null;
            }
        }
        return [["entries" => $entries, "order" => $order], $ug];
    }

    /** @return list<array> */
    private function graphs() {
        $display = $this->conf->config->_overview->display ?? ["*"];
        $have = $graphs = [];
        foreach ($display as $req) {
            if ($req === "*") {
                foreach ($this->conf->psets() as $pset) {
                    if (!in_array($pset->key, $have) && $this->visible($pset)) {
                        $have[] = $pset->key;
                        $graphs[] = ["type" => "cdf", "pset" => $pset, "ge" => null, "key" => $pset->key,
                                     "title" => null, "abbr" => null];
                    }
                }
                continue;
            } else if (is_string($req)) {
                $req = (object) ["type" => "cdf", "key" => $req];
            } else if (!is_object($req)) {
                $this->conf->warning_msg("<0>Overview display " . json_encode($req) . " not understood");
                continue;
            }
            $type = $req->type ?? "cdf";
            if ($type === "cdf") {
                $g = $this->cdf_graph($req);
            } else if ($type === "profile") {
                $g = $this->profile_graph($req);
            } else {
                $this->conf->warning_msg("<0>Overview display " . json_encode($req) . " has unknown type");
                continue;
            }
            if (!$g) {
                continue;
            }
            $columns = $req->columns ?? null;
            if ($columns !== null && (!is_int($columns) || $columns < 1)) {
                $this->conf->warning_msg("<0>Overview display " . json_encode($req) . " has bad “columns”");
                $columns = null;
            }
            $g["columns"] = $columns;
            if ($g["type"] === "cdf") {
                $have[] = $g["ge"] ? "{$g["pset"]->key}.{$g["ge"]->key}" : $g["pset"]->key;
            }
            $graphs[] = $g;
        }
        return $graphs;
    }

    /** @param array $g */
    private static function columns_attr($g) {
        return ($g["columns"] ?? null) ? " data-pa-columns=\"{$g["columns"]}\"" : "";
    }

    private function render_cdf_graph($g) {
        $pset = $g["pset"];
        $ge = $g["ge"];
        echo '<div class="pa-grgraph';
        if (!$pset->scores_visible) {
            echo ' pa-grp-hidden';
        }
        echo '" data-pa-pset="', $pset->urlkey;
        if ($ge) {
            echo '" data-pa-grade="', $ge->key;
        }
        echo '"', self::columns_attr($g), '>';
        echo '<button type="button" class="qo ui js-grgraph-flip prev">←</button>';
        echo '<button type="button" class="qo ui js-grgraph-flip next">→</button>';
        echo '<h4 class="title pa-grgraph-type">', htmlspecialchars(self::cdf_title($g));
        echo '</h4><div class="pa-plot pa-grgraph-min-yaxis"></div><div class="statistics"></div></div>';
    }

    private function render_profile_graph($g) {
        $pj = [];
        foreach ($g["positions"] as [$pset, $ge, $title]) {
            $pj[] = ["pset" => $pset->urlkey, "grade" => $ge ? $ge->key : null, "title" => $title];
        }
        $spec = ["y" => $g["y"], "positions" => $pj];
        echo '<div class="pa-grgraph pa-grgraph-profile" data-pa-profile="',
            htmlspecialchars(json_encode_browser($spec)), '"', self::columns_attr($g), '>',
            '<button type="button" class="qo ui js-grgraph-profile-flip prev">←</button>',
            '<button type="button" class="qo ui js-grgraph-profile-flip next">→</button>',
            '<h4 class="title pa-grgraph-type">', htmlspecialchars($g["title"]), '</h4>',
            '<div class="pa-plot"></div></div>';
    }

    function render_page() {
        $graphs = $this->graphs();
        $this->conf->header("Overview", "home", ["body_class" => "want-grgraph-hash"]);

        echo '<form class="pa-grade-overview">';
        echo '<div class="pa-grade-overview-users"><div>',
            '<label class="checki d-inline-block"><input type="checkbox" class="checkc uich js-grgraph-highlight-course" data-pa-highlight-range="93.5-" data-pa-highlight-type="h00"><strong class="hl-h00">A</strong></label>',
            '<label class="checki d-inline-block ml-2"><input type="checkbox" class="checkc uich js-grgraph-highlight-course" data-pa-highlight-range="90-93.5" data-pa-highlight-type="h01"><strong class="hl-h01">A-</strong></label>',
            '<label class="checki d-inline-block ml-2"><input type="checkbox" class="checkc uich js-grgraph-highlight-course" data-pa-highlight-range="86.5-90" data-pa-highlight-type="h02"><strong class="hl-h02">B+</strong></label>',
            '<label class="checki d-inline-block ml-2"><input type="checkbox" class="checkc uich js-grgraph-highlight-course" data-pa-highlight-range="83.5-86.5" data-pa-highlight-type="h03"><strong class="hl-h03">B</strong></label>',
            '<label class="checki d-inline-block ml-2"><input type="checkbox" class="checkc uich js-grgraph-highlight-course" data-pa-highlight-range="80-83.5" data-pa-highlight-type="h04"><strong class="hl-h04">B-</strong></label>',
            '</div>',
            '<input type="search" class="uii uikd js-ptable-search js-ptable-search-api ml-2" placeholder="Search">',
            '<div class="pa-grade-overview-table"><div class="gtable-container-0"><div class="gtable-container-1"><div class="gtable-container-2">',
            '<table class="pap gtable want-gtable-fixed user-gtable" id="pa-overview-table"></table>',
            '</div></div></div></div>',
            '</div><div class="pa-gradegrid">';

        $anonymous = $this->conf->config->_overview->anonymous ?? null;
        $anonymity = 0;
        foreach ($graphs as $g) {
            if ($g["type"] === "profile") {
                foreach ($g["positions"] as [$pset, $ge, $title]) {
                    $anonymity |= $pset->anonymous ? 1 : 2;
                }
                $this->render_profile_graph($g);
            } else {
                $anonymity |= $g["pset"]->anonymous ? 1 : 2;
                $this->render_cdf_graph($g);
            }
        }
        echo '</div></form>';
        $anonymous = $anonymous ?? ($anonymity & 1) !== 0;

        $sset_flags = StudentSet::ENROLLED;
        if (friendly_boolean($this->qreq->college) || friendly_boolean($this->qreq->all)) {
            $sset_flags |= StudentSet::COLLEGE;
        }
        if (friendly_boolean($this->qreq->extension) || friendly_boolean($this->qreq->all)) {
            $sset_flags |= StudentSet::DCE;
        }
        if (($sset_flags & (StudentSet::COLLEGE | StudentSet::DCE)) === 0) {
            $sset_flags |= StudentSet::COLLEGE | StudentSet::DCE;
        }
        $sset = new StudentSet($this->viewer, $sset_flags);
        [$gradesheet, $ugrades] = $this->table_grades($graphs, $sset);

        $sj = [];
        foreach ($sset->users() as $u) {
            $j = StudentSet::json_basics($u, ($anonymity & 1) !== 0);
            if (isset($ugrades[$u->contactId])) {
                $j["grades"] = $ugrades[$u->contactId];
            }
            $sj[] = $j;
        }

        $jd = [
            "id" => "overview",
            "checkbox" => true,
            "anonymous" => ($anonymity & 1) !== 0,
            "has_nonanonymous" => ($anonymity & 2) !== 0,
            "overridable_anonymous" => ($anonymity & 1) !== 0,
            "grades" => $gradesheet,
            "scores_visible" => true,
            "col" => ["rownumber", ["name" => "checkbox", "type" => "checkbox", "className" => "uic uich js-range-click js-grgraph-highlight"], "user", "grades"]
        ];
        echo Ht::unstash(),
            '<script>$pa.pset_table($(".pa-grade-overview")[0],',
            json_encode_browser($jd), ',', json_encode_browser($sj), ');',
            '$(".pa-grgraph").each($pa.grgraph);',
            '$(window).on("resize",function(){$(".pa-grgraph").each($pa.grgraph)})',
            '</script>';

        echo '<hr class="c">';
        $this->conf->footer();
    }
}

Overview_Page::go($Me, $Qreq);
