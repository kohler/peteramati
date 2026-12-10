<?php
// report.php -- Peteramati report page
// HotCRP and Peteramati are Copyright (c) 2006-2019 Eddie Kohler and others
// See LICENSE for open-source distribution terms

require_once("src/initweb.php");
global $Conf, $Qreq, $Me;
ContactView::set_path_request($Qreq, ["/p"], $Conf);
if ($Me->is_empty() || !$Me->isPC) {
    $Me->escape();
}

class Report_Page {
    /** @var Conf */
    public $conf;
    /** @var Pset */
    public $pset;
    /** @var Qrequest */
    public $qreq;
    /** @var bool */
    public $anonymous;
    /** @var Contact */
    public $viewer;
    /** @var string */
    public $report;
    /** @var string */
    public $filename;
    /** @var list<string> */
    public $fields;
    /** @var bool */
    public $want_history = false;
    /** @var ?LeaderboardConfig */
    private $lbc;
    /** @var ?Leaderboard */
    private $lb;

    function __construct(Pset $pset, Qrequest $qreq, Contact $viewer) {
        $this->conf = $viewer->conf;
        $this->pset = $pset;
        $this->anonymous = friendly_boolean($qreq->anonymous) ?? $this->pset->anonymous;
        $this->qreq = $qreq;
        $this->viewer = $viewer;
        $this->report = $qreq->report ?? "default";
        foreach ($this->pset->reports as $report) {
            if ($report->key === $this->report) {
                $this->filename = $report->filename ?? $report->key;
                $this->add_fields(...$report->fields);
                break;
            }
        }
        if (!$this->fields) {
            if ($this->report === "git" && !$pset->gitless) {
                $this->filename = "git";
                $this->add_fields("last", "first", "email", "user", "leaderboard_name", "id", "year", "repo", "hash", "isgrade", "commitat");
            } else if ($this->report === "githistory" && !$pset->gitless) {
                $this->filename = "githistory";
                $this->add_fields("user", "repo", "commitat", "hash", "isgrade", "subject");
                $this->want_history = true;
            } else if ($this->report === "default") {
                $this->filename = "grades";
                $this->add_fields("last", "first", "email", "user", "id", "year", "total", "late_hours");
                foreach ($this->pset->tabular_grades() as $ge) {
                    $this->add_fields($ge->key);
                }
            } else if ($this->report === "nameemail") {
                $this->filename = "nameemail";
                $this->add_fields("email", "last", "first");
            } else if (str_starts_with($this->report, "leaderboard:")
                       && ($lbc = $pset->leaderboards[substr($this->report, 12)] ?? null)
                       && !$lbc->disabled) {
                $this->lbc = $lbc;
                $this->lb = new Leaderboard($pset, $viewer);
                $this->filename = "leaderboard-" . preg_replace('/[^-\w.]+/', "_", $lbc->name);
                $this->add_fields("last", "first", "email", "user", "leaderboard_name", "position");
                foreach ($this->lb->leaderboard_metrics($lbc) as $m) {
                    $this->add_fields($m->key, "{$m->key}_rank");
                }
            }
        }
    }

    private function add_fields(...$fields) {
        foreach ($fields as $f) {
            if (in_array($f, $this->fields ?? [])) {
                continue;
            }
            $this->fields[] = $f;
            if ($f === "user" && $this->anonymous) {
                $this->add_fields("anon_user");
            }
        }
    }

    private function add_row(PsetView $info, CsvGenerator $csv, $fobj) {
        $x = [];
        foreach ($fobj as $f) {
            if ($f instanceof GradeEntry) {
                if (($v = $info->grade_value($f)) !== null) {
                    $x[$f->key] = $f->unparse_value($v);
                }
            } else if (is_array($f) && $f[0] === "formula") {
                $x[$f[1]] = $f[2]->evaluate($info->user, $info);
            } else if (is_array($f)) {
                // leaderboard: ["lb", field, metric, want_rank]
                if (($re = $this->lb->ranked_entries($f[2]->key)[$info->user->contactId] ?? null)) {
                    $x[$f[1]] = $f[3] ? $re[0] : $f[2]->unparse_value($re[1]->value);
                }
            } else if ($f === "first") {
                $x[$f] = $info->user->firstName;
            } else if ($f === "last") {
                $x[$f] = $info->user->lastName;
            } else if ($f === "email") {
                $x[$f] = $info->user->email;
            } else if ($f === "huid" || $f === "id") {
                $x[$f] = $info->user->huid;
            } else if ($f === "user") {
                $x[$f] = $info->user->github_username ? : $info->user->huid;
            } else if ($f === "anon_user") {
                $x[$f] = $info->user->anon_username;
            } else if ($f === "leaderboard_name") {
                $x[$f] = $info->user->leaderboard_name;
            } else if ($f === "year") {
                $x[$f] = $info->user->studentYear;
            } else if ($f === "repo") {
                if ($info->repo) {
                    $x[$f] = $info->repo->url;
                }
            } else if ($f === "hash") {
                $x[$f] = $info->hash();
            } else if ($f === "isgrade") {
                if ($info->is_grading_commit()) {
                    $x[$f] = "yes";
                } else if ($info->is_do_not_grade() || $info->has_grading_commit()) {
                    $x[$f] = "no";
                }
            } else if ($f === "commitat") {
                $t = $info->commitat();
                $x[$f] = $t ? date("Y-m-d\\TH:i:s", $t) : "";
            } else if ($f === "subject") {
                $c = $info->commit();
                $x[$f] = $c ? $c->subject : null;
            }
        }
        $csv->add_row($x);
    }

    function run() {
        $this->conf->set_multiuser_page();
        if (!$this->report) {
            Navigation::http_response_code(404);
            $this->conf->header($this->pset->title . " &gt; Report", "home");
            $this->conf->error("Report not found.");
            $this->conf->footer();
            Navigation::complete();
        }

        if (trim((string) $this->qreq->users) === "") {
            $sset = new StudentSet($this->viewer, StudentSet::ALL);
        } else {
            $us = [];
            foreach (explode(" ", $this->qreq->users) as $user) {
                if ($user === "") {
                    continue;
                } else if (ctype_digit($user) && strlen($user) < 8) {
                    $u = $this->conf->user_by_id(intval($user));
                } else {
                    $u = $this->conf->user_by_whatever($user);
                }
                if ($u) {
                    $us[] = $u;
                }
            }
            $sset = StudentSet::make_for($us, $this->viewer);
        }
        $sset->set_pset($this->pset, $this->anonymous);
        $csv = new CsvGenerator;
        $csv->select($this->fields);

        $fobj = [];
        $gfc = new GradeFormulaCompiler($this->conf);
        $lbfields = [];
        if ($this->lbc) {
            $ms = $this->lb->leaderboard_metrics($this->lbc);
            if (!empty($ms)) {
                $lbfields["position"] = ["lb", "position", $ms[0], true];
            }
            foreach ($ms as $m) {
                $lbfields[$m->key] = ["lb", $m->key, $m, false];
                $lbfields["{$m->key}_rank"] = ["lb", "{$m->key}_rank", $m, true];
            }
        }
        foreach ($this->fields as $ft) {
            if (in_array($ft, ["first", "last", "email", "user", "anon_user", "leaderboard_name", "year", "huid", "id", "repo", "hash", "commitat", "isgrade", "subject"])) {
                $fobj[] = $ft;
            } else if (isset($lbfields[$ft])) {
                $fobj[] = $lbfields[$ft];
            } else if (($ge = $this->pset->gradelike_by_key($ft))) {
                $fobj[] = $ge;
            } else if (($fm = $gfc->parse($ft, $this->pset->placeholder_entry()))) {
                $fobj[] = ["formula", $ft, $fm];
            }
        }

        foreach ($sset as $info) {
            if ($this->want_history) {
                $ch = $info->commit_list();
                foreach ($ch as $c) {
                    $info->set_commit($c);
                    $this->add_row($info, $csv, $fobj);
                }
            } else {
                $this->add_row($info, $csv, $fobj);
            }
        }

        $csv->set_filename("{$this->pset->nonnumeric_key}-{$this->filename}.csv");
        $csv->emit();
        Navigation::complete();
    }
}

(new Report_Page(ContactView::find_pset_redirect($Qreq->pset, $Me), $Qreq, $Me))->run();
