<?php
// psetconfig.php -- Peteramati configuration classes
// HotCRP and Peteramati are Copyright (c) 2006-2025 Eddie Kohler and others
// See LICENSE for open-source distribution terms

class PsetConfigException extends Exception {
    /** @var list */
    public $path;
    /** @var ?string */
    public $key;

    function __construct($msg, ...$path) {
        $this->path = [];
        foreach ($path as $x) {
            if (is_array($x)) {
                $this->path = array_merge($this->path, $x);
            } else if ($x !== false && $x !== null) {
                $this->path[] = $x;
            }
        }
        parent::__construct($msg);
    }

    /** @return list<int|string> */
    function full_path() {
        if ($this->key !== null) {
            return make_array($this->key, ...$this->path);
        }
        return $this->path;
    }
}

class Pset {
    /** @var Conf
     * @readonly */
    public $conf;
    /** @var int
     * @readonly */
    public $id;
    /** @var int
     * @readonly */
    public $psetid;
    /** @var string
     * @readonly */
    public $key;
    /** @var string
     * @readonly */
    public $urlkey;
    /** @var string
     * @readonly */
    public $nonnumeric_key;

    /** @var string
     * @readonly */
    public $title;
    /** @var ?string
     * @readonly */
    public $category;
    /** @var null|int|float
     * @readonly */
    public $weight;
    /** @var float
     * @readonly */
    public $order;

    /** @var bool */
    public $disabled;
    /** @var bool */
    public $removed;
    /** @var bool */
    public $visible;
    /** @var int */
    public $visible_at;
    /** @var bool */
    public $frozen;
    /** @var bool */
    public $partner;
    /** @var bool */
    public $no_branch;
    /** @var bool */
    public $anonymous;
    /** @var bool */
    public $gitless;
    /** @var bool */
    public $gitless_grades;
    /** @var ?string */
    public $partner_repo;
    /** @var bool */
    public $hide_comments = false;

    /** @var string */
    public $main_branch;
    /** @var ?string */
    public $handout_repo_url;
    /** @var ?string */
    public $handout_branch;
    /** @var ?string */
    public $handout_hash;
    /** @var ?string */
    public $handout_warn_hash;
    /** @var ?bool */
    public $handout_warn_merge;
    public $repo_guess_patterns = [];
    /** @var ?string */
    public $github_repo_pattern;
    /** @var ?string */
    public $github_template_repo;
    /** @var string */
    public $directory;
    /** @var string */
    public $directory_slash;
    /** @var string */
    public $directory_noslash;
    /** @var bool */
    public $allow_directory_override = false;
    /** @var ?string */
    public $test_file;
    /** @var ?string */
    public $grading_commit_function;

    /** @var null|int|float */
    public $deadline;
    /** @var null|int|float */
    public $deadline_college;
    /** @var null|int|float */
    public $deadline_extension;
    /** @var bool */
    public $obscure_late_hours = false;

    /** @var array<string,GradeEntry> */
    public $all_grades = [];
    /** @var array<string,GradeEntry>
     * @readonly */
    public $grades = [];
    /** @var int
     * @readonly */
    public $ngrades;
    /** @var list<4|5|6>
     * @readonly */
    private $_grades_vf = [];
    /** @var bool */
    public $scores_visible;
    /** @var int */
    public $scores_visible_at;
    /** @var bool */
    public $grades_history = false;
    /** @var ?string */
    public $grades_selection_function;
    /** @var int */
    public $grade_statistics_visible;
    /** @var ?float */
    public $grade_cdf_cutoff;
    /** @var bool */
    public $separate_extension_grades;
    /** @var bool */
    public $has_extra = false;
    /** @var bool */
    public $has_grade_collate = false;
    /** @var bool */
    public $has_grade_landmark = false;
    /** @var bool */
    public $has_grade_landmark_range = false;
    /** @var bool */
    public $has_formula = false;
    /** @var bool */
    public $has_assigned = false;
    /** @var bool */
    public $has_answers = false;
    /** @var bool */
    public $has_timermark = false;
    /** @var bool */
    private $has_visible_if = false;
    /** @var ?bool */
    private $_has_uncacheable_formula;
    /** @var ?array<null|int|float> */
    private $_max_grade;
    public $grade_script;
    /** @var GradeEntry */
    private $_late_hours;
    /** @var ?GradeEntry */
    private $_student_timestamp;
    /** @var ?GradeEntry */
    private $_placeholder_entry;

    /** @var array<string,DownloadEntryConfig> */
    public $downloads = [];

    public $reports = [];

    /** @var array<string,RunnerConfig> */
    public $all_runners = [];
    /** @var array<string,RunnerConfig> */
    public $runners;
    /** @var array<int|string,LeaderboardConfig> */
    public $leaderboards = [];
    /** Keyed by metric key; all-digit keys become ints.
     * @var array<int|string,LeaderboardMetric> */
    public $leaderboard = [];
    /** @var ?string */
    public $run_username;
    /** @var ?string */
    public $run_dirpattern;
    /** @var ?list<RunOverlayConfig> */
    public $run_overlay;
    /** @var ?string */
    public $run_skeletondir;
    /** @var ?string */
    public $run_binddir;
    /** @var ?string */
    public $run_jailfiles;
    /** @var null|string|list<string> */
    public $run_jailmanifest;
    /** @var ?bool */
    public $run_xterm_js;
    /** @var ?float */
    public $run_timeout;
    /** @var ?float */
    public $run_idle_timeout;
    /** @var bool */
    public $has_transfer_warnings;
    /** @var bool */
    public $has_xterm_js;

    /** @var null|int|string */
    public $diff_base;
    /** @var list<DiffConfig> */
    public $diffs = [];
    /** @var bool */
    public $has_diff_base = false;
    /** @var null|string|list<string> */
    public $ignore;
    private $_file_ignore_regex;
    /** @var int */
    private $_baseline_diffconfig_count;
    /** @var ?PsetView */
    private $_local_diffconfig_source;
    /** @var ?list<DiffConfig> */
    private $_all_diffs;
    /** @var ?DiffConfig */
    private $_baseline_diff;
    /** @var array<string,DiffConfig> */
    private $_file_diffinfo = [];

    /** @var array<string,object> */
    public $api = [];

    /** @var string */
    public $config_signature;
    /** @var int */
    public $config_mtime;

    const URLKEY_REGEX = '/\A[0-9A-Za-z][-0-9A-Za-z_.]*\z/';

    function __construct(Conf $conf, $pk, $p) {
        $this->conf = $conf;

        // obsolete components
        Pset::check_obsolete($conf, $p, "pset", true, [
            "group_weight" => "weight", "ui_disabled" => "admin_disabled",
            "show_to_students" => "visible", "freeze" => "frozen",
            "handout_repo_branch" => "handout_branch",
            "handout_commit_hash" => "handout_hash",
            "repo_transform_patterns" => "repo_guess_patterns",
            "college_deadline" => "deadline_college",
            "extension_deadline" => "deadline_extension",
            "show_grades_to_students" => "scores_visible",
            "grade_cdf_visible" => "grade_statistics_visible"
        ]);

        // pset id
        if (!isset($p->psetid) || !is_int($p->psetid) || $p->psetid <= 0) {
            throw new PsetConfigException("`psetid` must be positive integer", "psetid");
        }
        $this->id = $this->psetid = $p->psetid;

        // pset key
        if (!isset($p->key) && (string) $pk === "") {
            $pk = $p->psetid;
        } else if (isset($p->key) && $pk !== null && (string) $p->key !== (string) $pk) {
            throw new PsetConfigException("pset key disagrees with `key`", "key");
        } else if (isset($p->key)) {
            $pk = $p->key;
        }
        if (ctype_digit($pk) && intval($pk) !== $p->psetid) {
            throw new PsetConfigException("numeric pset key disagrees with `psetid`", "key");
        } else if (!preg_match('/\A[^_.\/&;#][^\/&;#]*\z/', $pk)) {
            throw new PsetConfigException("pset key format error", "key");
        } else if (preg_match('/(?:_rank|_noextra|_norm|_raw)\z/', $pk, $m)) {
            throw new PsetConfigException("pset key cannot end with `{$m[0]}`", "key");
        } else if (str_starts_with($pk, "pset")
                   && ctype_digit(substr($pk, 4))
                   && substr($pk, 4) != $p->psetid) {
            throw new PsetConfigException("pset key `psetNNN` requires that `NNN` is the psetid", "key");
        }
        $this->key = $pk;
        $this->nonnumeric_key = ctype_digit($pk) ? "pset" . $pk : $pk;

        // url keys
        $urlkey = $p->urlkey ?? null;
        if (is_string($urlkey) && preg_match(self::URLKEY_REGEX, $urlkey)) {
            $this->urlkey = $urlkey;
        } else if (is_int($urlkey)) {
            $this->urlkey = (string) $urlkey;
        } else if ($urlkey) {
            throw new PsetConfigException("`urlkey` format error", "urlkey");
        } else {
            $this->urlkey = (string) $this->psetid;
            if (preg_match(self::URLKEY_REGEX, $this->key)
                && $this->key !== "pset" . $this->psetid)
                $this->urlkey = $this->key;
        }

        $this->title = self::cstr($p, "title");
        if ((string) $this->title === "") {
            $this->title = $this->key;
        }
        $this->category = self::cstr($p, "category", "group");
        $this->weight = self::cnum($p, "weight");
        $this->order = (float) (Pset::cnum($p, "order", "position") ?? 0.0);

        $this->disabled = self::cbool($p, "disabled");
        if (($this->removed = self::cbool($p, "removed", "admin_disabled"))) {
            $this->disabled = true;
        }
        $v = self::cbool_or_date($p, "visible");
        $this->visible = $v === true || (is_int($v) && $v > 0 && $v <= Conf::$now);
        $this->visible_at = is_int($v) ? $v : 0;
        $this->frozen = self::cbool_or_date($p, "frozen");
        $this->partner = self::cbool($p, "partner");
        $this->no_branch = self::cbool($p, "no_branch");
        $this->anonymous = self::cbool($p, "anonymous");
        $this->gitless = self::cbool($p, "gitless");
        $this->gitless_grades = self::cbool($p, "gitless_grades");
        if ($this->gitless_grades === null) {
            $this->gitless_grades = $this->gitless;
        }
        if (!$this->gitless_grades && $this->gitless) {
            throw new PsetConfigException("`gitless` requires `gitless_grades`", "gitless_grades");
        }
        $this->partner_repo = self::cstr($p, "partner_repo");
        if ((string) $this->partner_repo === "" || $this->partner_repo === "same") {
            $this->partner_repo = null;
        } else if ($this->partner_repo !== "different") {
            throw new PsetConfigException("`partner_repo` should be \"same\" or \"different\"", "partner_repo");
        }
        $this->hide_comments = self::cbool($p, "hide_comments");

        // directory
        $main_branch = self::cstr($p, "main_branch");
        $handout_branch = self::cstr($p, "handout_branch");
        $main_branch = $main_branch ?? ($handout_branch === "main" ? "main" : "master");
        $this->main_branch = $main_branch;
        $this->handout_repo_url = self::cstr($p, "handout_repo_url");
        if (!$this->handout_repo_url && !$this->gitless) {
            throw new PsetConfigException("`handout_repo_url` missing", "handout_repo_url");
        }
        $this->handout_branch = $handout_branch ?? $main_branch;
        $this->handout_hash = self::cstr($p, "handout_hash");
        $this->handout_warn_hash = self::cstr($p, "handout_warn_hash");
        $this->handout_warn_merge = self::cbool($p, "handout_warn_merge");
        $this->repo_guess_patterns = self::cstr_list($p, "repo_guess_patterns");
        $this->github_repo_pattern = self::cstr($p, "github_repo_pattern");
        $this->github_template_repo = self::cstr($p, "github_template_repo");
        if ($this->github_template_repo !== null
            && !preg_match('/\A[^\/]+\/[^\/]+\z/', $this->github_template_repo)) {
            throw new PsetConfigException("`github_template_repo` should look like \"owner/name\"", "github_template_repo");
        }
        $this->directory = $this->directory_slash = "";
        if (isset($p->directory) && is_string($p->directory)) {
            $this->directory = $p->directory;
        } else if (isset($p->directory) && $p->directory !== false) {
            throw new PsetConfigException("`directory` format error", "directory");
        }
        $this->directory_slash = preg_replace('/([^\/])\/*\z/', '$1/', $this->directory);
        while (str_starts_with($this->directory_slash, "./")) {
            $this->directory_slash = substr($this->directory_slash, 2);
        }
        if (str_starts_with($this->directory_slash, "/")) {
            $this->directory_slash = substr($this->directory_slash, 1);
        }
        $this->directory_noslash = preg_replace('/\/+\z/', '', $this->directory_slash);
        $this->allow_directory_override = self::cbool($p, "allow_directory_override");
        $this->test_file = self::cstr($p, "test_file");
        $this->grading_commit_function = self::cstr($p, "grading_commit_function");

        // deadlines
        $this->deadline = self::cdate($p, "deadline");
        $this->deadline_college = self::cdate($p, "deadline_college");
        $this->deadline_extension = self::cdate($p, "deadline_extension");
        if (!$this->deadline) {
            $this->deadline = $this->deadline_college ? : $this->deadline_extension;
        }
        $this->obscure_late_hours = self::cbool($p, "obscure_late_hours");

        // grades
        $grades = $p->grades ?? null;
        if (is_array($grades) || is_object($grades)) {
            foreach ((array) $p->grades as $k => $v) {
                $ge = new GradeEntry(is_int($k) ? $k + 1 : $k, $v, $this);
                if (isset($this->all_grades[$ge->key])
                    || $ge->key === "late_hours") {
                    throw new PsetConfigException("grade `{$ge->key}` reused", "grades", $k);
                }
                $this->all_grades[$ge->key] = $ge;
                if ($ge->removed) {
                    continue;
                }
                $this->grades[$ge->key] = $ge;
                if ($ge->collate) {
                    $this->has_grade_collate = true;
                }
                if ($ge->landmark_file || $ge->landmark_range_file) {
                    $this->has_grade_landmark = true;
                }
                if ($ge->landmark_range_file) {
                    $this->has_grade_landmark_range = true;
                }
                if ($ge->formula !== null) {
                    $this->has_formula = true;
                }
                if ($ge->is_extra) {
                    $this->has_extra = true;
                }
                if ($ge->type === "timermark"
                    && (isset($ge->timeout) || isset($ge->timeout_entry))) {
                    $this->has_timermark = true;
                }
                if ($ge->has_visible_if()) {
                    $this->has_visible_if = true;
                }
            }
        } else if ($grades) {
            throw new PsetConfigException("`grades` format error`", "grades");
        }
        if ($p->grade_order ?? null) {
            $this->grades = self::reorder_config("grade_order", $this->all_grades, $p->grade_order);
        } else {
            $this->grades = self::order_sort("grades", $this->grades ?? []);
        }
        $this->ngrades = count($this->grades);
        $this->grades_history = self::cbool($p, "grades_history") ?? false;
        $this->grades_selection_function = self::cstr($p, "grades_selection_function");
        $gv = self::cbool_or_date($p, "scores_visible", "grades_visible");
        $this->scores_visible = $gv === true || (is_int($gv) && $gv > 0 && $gv <= Conf::$now);
        $this->scores_visible_at = is_int($gv) ? $gv : 0;
        $vf_mask = $this->visible_student() ? ~0 : ~VF_STUDENT_ANY;
        foreach (array_values($this->grades) as $i => $ge) {
            $ge->pcview_index = $i;
            $vf = $ge->vf(null) & $vf_mask;
            $this->_grades_vf[] = $vf;
            if (($vf & VF_STUDENT_ANY) !== 0) {
                if ($ge->answer) {
                    $this->has_answers = true;
                } else if ($ge->formula === null) {
                    $this->has_assigned = true;
                }
            }
        }

        $gsv = self::cbool_or_grades_or_date($p, "grade_statistics_visible");
        if ($gsv === true) {
            $this->grade_statistics_visible = 1;
        } else if (($gsv ?? "grades") === "grades") {
            $this->grade_statistics_visible = 2;
        } else if ($gsv === false || $gsv <= 0 || $gsv > 2) {
            $this->grade_statistics_visible = (int) $gsv;
        } else {
            throw new PsetConfigException("`grade_statistics_visible` format error", "grade_statistics_visible");
        }
        $this->grade_cdf_cutoff = self::cnum($p, "grade_cdf_cutoff");
        $this->separate_extension_grades = self::cbool($p, "separate_extension_grades");
        $this->grade_script = $p->grade_script ?? null;
        if (is_string($this->grade_script)) {
            $this->grade_script = [$this->grade_script];
        }

        if (($this->deadline || $this->deadline_college || $this->deadline_extension)
            && !self::cbool($p, "no_late_hours")) {
            $this->_late_hours = GradeEntry::make_special($this, "late_hours", "late hours", GradeEntry::GTYPE_LATE_HOURS);
        }

        // downloads
        $downloads = $p->downloads ?? null;
        if (is_array($downloads) || is_object($downloads)) {
            foreach ((array) $downloads as $k => $v) {
                $g = new DownloadEntryConfig(is_int($k) ? $k + 1 : $k, $v);
                if ($this->downloads[$g->key] ?? null) {
                    throw new PsetConfigException("download `{$g->key}` reused", "downloads", $k);
                }
                $this->downloads[$g->key] = $g;
            }
        } else if ($downloads) {
            throw new PsetConfigException("`downloads` format error`", "downloads");
        }
        $this->downloads = self::order_sort("downloads", $this->downloads);

        // reports
        $this->reports = $p->reports ?? [];

        // runners
        $runners = $p->runners ?? null;
        $default_runner = $p->default_runner ?? null;
        $this->has_transfer_warnings = $this->has_xterm_js = false;
        if (is_array($runners) || is_object($runners)) {
            foreach ((array) $runners as $k => $v) {
                $r = new RunnerConfig(is_int($k) ? $k + 1 : $k, $v, $default_runner, $this);
                if (isset($this->all_runners[$r->name])) {
                    throw new PsetConfigException("runner `{$r->name}` reused", "runners", $k);
                }
                $this->all_runners[$r->name] = $r;
                if ($r->transfer_warnings) {
                    $this->has_transfer_warnings = true;
                }
                if ($r->xterm_js) {
                    $this->has_xterm_js = true;
                }
            }
        } else if ($runners) {
            throw new PsetConfigException("`runners` format error", "runners");
        }

        // leaderboards
        $lbs = $p->leaderboards ?? null;
        if (is_array($lbs) || is_object($lbs)) {
            // `(array)` turns numeric object keys like `"21"` into ints, so
            // number entries only if `leaderboards` is a list
            foreach ((array) $lbs as $k => $v) {
                $lbc = new LeaderboardConfig(is_array($lbs) ? $k + 1 : $k, $v, $this);
                $this->leaderboards[$lbc->name] = $lbc;
                foreach ($lbc->metrics as $m) {
                    if (isset($this->leaderboard[$m->key])) {
                        throw new PsetConfigException("leaderboard metric `{$m->key}` reused", "leaderboards", $k, "metrics");
                    }
                    $this->leaderboard[$m->key] = $m;
                }
            }
        } else if ($lbs) {
            throw new PsetConfigException("`leaderboards` format error", "leaderboards");
        }
        $this->leaderboard = self::order_sort("leaderboard", $this->leaderboard);
        if ($p->runner_order ?? false) {
            $this->runners = self::reorder_config("runner_order", $this->all_runners, $p->runner_order);
        } else {
            $this->runners = self::order_sort("runners", $this->all_runners);
        }
        $this->run_dirpattern = self::cstr($p, "run_dirpattern");
        $this->run_username = self::cstr($p, "run_username");
        if (($overs = $p->run_overlay ?? null) !== null) {
            $this->run_overlay = [];
            foreach (is_array($overs) ? $overs : [$overs] as $k => $over) {
                $this->run_overlay[] = new RunOverlayConfig($k, $over, $this);
            }
        }
        $this->run_jailfiles = self::cstr($p, "run_jailfiles");
        $this->run_jailmanifest = self::cstr_or_str_list($p, "run_jailmanifest");
        $this->run_xterm_js = self::cbool($p, "run_xterm_js");
        $this->run_timeout = self::cinterval($p, "run_timeout") ?? 600 /* 10m default */;
        $this->run_idle_timeout = self::cinterval($p, "run_idle_timeout") ?? 180 /* 3m default */;
        $this->run_skeletondir = self::cstr($p, "run_skeletondir");
        $this->run_binddir = self::cstr($p, "run_binddir");

        // diffs
        if (isset($p->diff_base) && $p->diff_base !== "handout") {
            if (is_int($p->diff_base)) {
                $this->diff_base = $p->diff_base;
            } else {
                $this->diff_base = self::cstr($p, "diff_base");
            }
        }
        $diffs = $p->diffs ?? null;
        if (is_object($diffs)) {
            foreach (get_object_vars($p->diffs) as $k => $v) {
                $this->diffs[] = DiffConfig::make_json($v, $k);
            }
        } else if (is_array($diffs)) {
            foreach ($p->diffs as $i => $v) {
                $this->diffs[] = DiffConfig::make_json($v);
            }
        } else if ($diffs) {
            throw new PsetConfigException("`diffs` format error", "diffs");
        }
        foreach ($this->diffs as $diff) {
            if ($diff->base !== null) {
                $this->has_diff_base = true;
                break;
            }
        }
        if (($ignore = $p->ignore ?? null)) {
            $this->ignore = self::cstr_or_str_list($p, "ignore");
        }

        // api
        $api = $p->api ?? null;
        if (is_array($api) || is_object($api)) {
            foreach ((array) $api as $k => $v) {
                if (!is_object($v)
                    || (is_int($k) && !is_string($v->name ?? null))
                    || (is_string($k) && isset($v->name) && $k !== $v->name)) {
                    throw new PsetConfigException("api name error", "api", $k);
                }
                $name = is_int($k) ? $v->name : $k;
                if (isset($this->api[$name])) {
                    throw new PsetConfigException("api `{$name}` reused", "api", $k);
                }
                $this->api[$name] = $v;
            }
        } else if ($api) {
            throw new PsetConfigException("`api` format error", "api");
        }

        $this->config_signature = self::cstr($p, "config_signature");
        $this->config_mtime = self::cint($p, "config_mtime");
    }

    /** @return int */
    static function compare(Pset $a, Pset $b) {
        if ($a->order != $b->order) {
            return $a->order < $b->order ? -1 : 1;
        }
        $adl = $a->deadline_college ? : $a->deadline;
        $bdl = $b->deadline_college ? : $b->deadline;
        if (!$adl != !$bdl) {
            return $adl ? -1 : 1;
        } else if ($adl != $bdl) {
            return $adl < $bdl ? -1 : 1;
        } else if (($cmp = strcasecmp($a->title, $b->title))) {
            return $cmp;
        } else {
            return $a->id < $b->id ? -1 : 1;
        }
    }

    /** @return int */
    static function compare_newest_first(Pset $a, Pset $b) {
        if ($a->order != $b->order) {
            return $a->order < $b->order ? -1 : 1;
        }
        $adl = $a->deadline_college ? : $a->deadline;
        $bdl = $b->deadline_college ? : $b->deadline;
        if (!$adl != !$bdl) {
            return $adl ? -1 : 1;
        } else if ($adl != $bdl) {
            return $adl < $bdl ? 1 : -1;
        } else if (($cmp = strcasecmp($a->title, $b->title))) {
            return $cmp;
        } else {
            return $a->id < $b->id ? -1 : 1;
        }
    }


    /** @return ?Pset */
    function predecessor() {
        $seen = false;
        foreach ($this->conf->psets_newest_first() as $p) {
            if ($p === $this) {
                $seen = true;
            } else if ($seen && $p->category === $this->category) {
                return $p;
            }
        }
        return null;
    }

    /** @return bool */
    function visible_student() {
        return !$this->disabled && $this->visible;
    }

    /** @return bool */
    function scores_visible_student() {
        return $this->visible_student()
            && $this->scores_visible;
    }

    /** @return bool */
    function grades_visible_student() {
        return $this->visible_student()
            && ($this->has_answers || $this->scores_visible);
    }

    /** @return bool */
    function answers_editable_student() {
        return $this->visible_student()
            && $this->has_answers
            && !$this->frozen;
    }


    /** @return 0|1|3 */
    function default_student_vf() {
        if ($this->visible_student()) {
            return $this->scores_visible ? VF_STUDENT_ANY : VF_STUDENT_ALWAYS;
        }
        return 0;
    }

    /** @param ?PsetView $info
     * @return list<4|5|6> */
    function grades_vf($info = null) {
        if (!$info || !$this->has_visible_if) {
            return $this->_grades_vf;
        }
        $gvf = $this->_grades_vf;
        foreach (array_values($this->grades) as $i => $ge) {
            if ($ge->has_visible_if())
                $gvf[$i] = $ge->vf($info);
        }
        return $gvf;
    }

    /** @return bool */
    function has_visible_if() {
        return $this->has_visible_if;
    }


    /** @return ?Repository */
    function handout_repo(?Repository $inrepo = null) {
        return $this->conf->handout_repo($this, $inrepo);
    }

    /** @return CommitList */
    function handout_commit_list() {
        return $this->conf->handout_commit_list($this);
    }

    /** @return CommitList
     * @deprecated */
    function handout_commits() {
        return $this->handout_commit_list();
    }

    /** @return ?CommitRecord */
    function handout_commit($hash) {
        return $this->conf->handout_commit($this, $hash);
    }

    /** @return ?array<string,CommitRecord> */
    function handout_commits_from($hash) {
        return $this->conf->handout_commits_from($this, $hash);
    }

    /** @return ?CommitRecord */
    function latest_handout_commit() {
        return $this->conf->latest_handout_commit($this);
    }

    /** @param CommitRecord $commit
     * @return bool
     * @deprecated */
    function is_handout($commit) {
        return $commit->is_handout($this);
    }


    /** @return iterable<GradeEntry> */
    function grades() {
        return $this->grades;
    }

    /** @param int $i
     * @return ?GradeEntry */
    function grade_by_pcindex($i) {
        return (array_values($this->grades))[$i] ?? null;
    }

    /** @param string $key
     * @return ?GradeEntry */
    function gradelike_by_key($key) {
        if (isset($this->all_grades[$key])) {
            return $this->all_grades[$key];
        } else if ($key === "late_hours") {
            return $this->late_hours_entry();
        } else if ($key === "student_timestamp") {
            return $this->student_timestamp_entry();
        }
        return null;
    }

    /** @param string $key
     * @return ?GradeEntry */
    function gradelike_by_key_or_title($key) {
        if (($ge = $this->gradelike_by_key($key))) {
            return $ge;
        }
        $found = null;
        $collator = $this->conf->search_collator();
        foreach ($this->grades as $ge) {
            if ($collator->compare($ge->title, $key) === 0) {
                if ($found) {
                    return null;
                }
                $found = $ge;
            }
        }
        return $found;
    }

    private function grades_by_key_list_one($gvs, $i, &$ges, $expand_section) {
        $ge = $gvs[$i];
        ++$i;
        $ges[] = $ge;
        if ($expand_section && $ge->type === "section") {
            while ($i < count($gvs) && $gvs[$i]->type !== "section") {
                $ges[] = $gvs[$i];
                ++$i;
            }
        }
        return $i;
    }

    /** @param string $keys
     * @param bool $expand_section
     * @return list<GradeEntry> */
    function grades_by_key_list($keys, $expand_section) {
        $ges = [];
        $keys = simplify_whitespace(str_replace(",", " ", $keys));
        if ($keys !== "") {
            $gvs = array_values($this->grades);
            foreach (explode(" ", $keys) as $kstr) {
                $ge1 = $ge2 = $this->grades[$kstr] ?? null;
                if (!$ge1 && ($pos = strpos($kstr, "-")) !== false) {
                    if ($pos === 0) {
                        $ge1 = $gvs[0];
                        $ge2 = $this->grades[substr($kstr, 1)];
                    } else if ($pos === strlen($kstr) - 1) {
                        $ge1 = $this->grades[substr($kstr, 0, $pos)];
                        $ge2 = $gvs[count($gvs) - 1];
                    } else {
                        $ge1 = $this->grades[substr($kstr, 0, $pos)];
                        $ge2 = $this->grades[substr($kstr, $pos + 1)];
                    }
                } else if (!$ge1 && strcspn($kstr, "[?*") !== strlen($kstr)) {
                    for ($i = 0; $i !== count($gvs); ) {
                        if (fnmatch($kstr, $gvs[$i]->key, FNM_NOESCAPE)) {
                            $i = $this->grades_by_key_list_one($gvs, $i, $ges, $expand_section);
                        } else {
                            ++$i;
                        }
                    }
                    continue;
                }
                if (!$ge1 || !$ge2) {
                    continue;
                }
                $n1 = $ge1->pcview_index;
                $n2 = $ge2->pcview_index;
                $delta = $n1 <= $n2 ? 1 : -1;
                while ($delta < 0 ? $n1 >= $n2 : $n1 <= $n2) {
                    $i = $this->grades_by_key_list_one($gvs, $n1, $ges, $expand_section);
                    $n1 = $delta > 0 ? $i : $n1 - 1;
                }
            }
        }
        return $ges;
    }

    /** @return iterable<GradeEntry> */
    function tabular_grades() {
        foreach ($this->grades as $ge) {
            if ($ge->type_tabular)
                yield $ge;
        }
    }

    /** @return iterable<GradeEntry> */
    function formula_grades() {
        if ($this->has_formula) {
            foreach ($this->grades as $ge) {
                if ($ge->formula !== null)
                    yield $ge;
            }
        }
    }

    /** @return bool */
    function has_uncacheable_formula() {
        if ($this->_has_uncacheable_formula === null) {
            $this->_has_uncacheable_formula = false;
            foreach ($this->formula_grades() as $ge) {
                if (!$ge->formula()->cacheable) {
                    $this->_has_uncacheable_formula = true;
                    break;
                }
            }
        }
        return $this->_has_uncacheable_formula;
    }

    /** @param 0|1|3|4|5|7 $vf
     * @return list<GradeEntry> */
    function visible_grades($vf) {
        if ($vf >= VF_TF) {
            return array_values($this->grades);
        } else if ($this->visible_student()) {
            $g = [];
            foreach (array_values($this->grades) as $i => $ge) {
                if (($this->_grades_vf[$i] & $vf) !== 0)
                    $g[] = $ge;
            }
            return $g;
        }
        return [];
    }

    /** @return GradeEntry */
    function late_hours_entry() {
        return $this->_late_hours;
    }

    /** @return GradeEntry
     * @suppress PhanAccessReadOnlyProperty */
    function student_timestamp_entry() {
        if (!$this->_student_timestamp) {
            $this->_student_timestamp = GradeEntry::make_special($this, "student_timestamp", "timestamp", GradeEntry::GTYPE_STUDENT_TIMESTAMP);
            $this->_student_timestamp->vtype = GradeEntry::VTTIME;
        }
        return $this->_student_timestamp;
    }

    /** @return GradeEntry
     * @suppress PhanAccessReadOnlyProperty */
    function placeholder_entry() {
        if (!$this->_placeholder_entry) {
            $this->_placeholder_entry = GradeEntry::make_special($this, "____placeholder____", "checkbox", GradeEntry::GTYPE_PLACEHOLDER);
        }
        return $this->_placeholder_entry;
    }


    /** @param 1|4 $vf
     * @return int|float */
    function max_grade($vf) {
        if (!isset($this->_max_grade[$vf])) {
            $max = 0;
            foreach ($this->visible_grades($vf) as $ge) {
                if ($ge->max && !$ge->no_total && !$ge->is_extra)
                    $max += $ge->max;
            }
            $this->_max_grade[$vf] = $max;
        }
        return $this->_max_grade[$vf];
    }


    /** @param Contact $student
     * @return ?UserPsetInfo */
    function upi_for($student) {
        $result = $this->conf->qe("select * from ContactGrade where cid=? and pset=?",
            $student->contactId, $this->psetid);
        $upi = UserPsetInfo::fetch($result);
        Dbl::free($result);
        return $upi;
    }

    /** @param Repository $repo
     * @param int $branchid
     * @return ?RepositoryPsetInfo */
    function rpi_for($repo, $branchid) {
        $result = $this->conf->qe("select * from RepositoryGrade where repoid=? and branchid=? and pset=?",
            $repo->repoid, $branchid, $this->psetid);
        $rpi = RepositoryPsetInfo::fetch($result);
        Dbl::free($result);
        return $rpi;
    }

    /** @param non-empty-string $bhash
     * @return ?CommitPsetInfo */
    function cpi_at($bhash) {
        assert(!$this->gitless);
        $result = $this->conf->qe("select * from CommitNotes where pset=? and bhash=?",
            $this->psetid, strlen($bhash) === 40 ? hex2bin($bhash) : $bhash);
        $cpi = CommitPsetInfo::fetch($result);
        Dbl::free($result);
        return $cpi;
    }


    static function basic_file_ignore_regex() {
        return '.*\.swp|.*~|#.*#|.*\.core|.*\.dSYM|.*\.o|core.*\z|.*\.backup|tags|tags\..*|typescript';
    }

    static private function _file_glob_to_regex($x, $prefix) {
        $x = str_replace(array('\*', '\?', '\[', '\]', '\-', '_'),
                         array('[^/]*', '[^/]', '[', ']', '-', '\_'),
                         preg_quote($x));
        if ($x === "") {
            return "";
        } else if (strpos($x, "/") === false) {
            if ($prefix) {
                return '|\A' . preg_quote($prefix) . '/' . $x;
            }
            return '|' . $x;
        } else if ($prefix) {
            return '|\A' . preg_quote($prefix) . '/' . $x . '\z';
        }
        return '|\A' . $x . '\z';
    }

    function file_ignore_regex() {
        if (isset($this->_file_ignore_regex)) {
            return $this->_file_ignore_regex;
        }
        $regex = self::basic_file_ignore_regex();
        if (($this->conf->setting("__gitignore_pset{$this->id}_at") ?? 0) < Conf::$now - 900) {
            $hrepo = $this->handout_repo();
            $result = "";
            $branch = $this->handout_branch;
            if ($this->directory_slash !== "") {
                $result .= $hrepo->gitrun(["git", "show", $hrepo->repobranchname($branch) . ":{$this->directory_slash}.gitignore"]);
            }
            $result .= $hrepo->gitrun(["git", "show", $hrepo->repobranchname($branch) . ":.gitignore"]);
            $this->conf->save_setting("__gitignore_pset{$this->id}_at", Conf::$now);
            $this->conf->save_setting("gitignore_pset{$this->id}", 1, $result);
        }
        if (($result = $this->conf->setting_data("gitignore_pset{$this->id}"))) {
            foreach (preg_split('/\s+/', $result) as $x) {
                $regex .= self::_file_glob_to_regex($x, $this->directory_noslash);
            }
        }
        if (($xarr = $this->ignore)) {
            if (!is_array($xarr)) {
                $xarr = preg_split('/\s+/', $xarr);
            }
            foreach ($xarr as $x) {
                $regex .= self::_file_glob_to_regex($x, false);
            }
        }
        return ($this->_file_ignore_regex = $regex);
    }


    private function seal_diffconfig() {
        if ($this->_all_diffs !== null) {
            return;
        }
        $this->_all_diffs = [
            DiffConfig::make_default_highlight(".c", "c"),
            DiffConfig::make_default_highlight(".h", "c", -1),
            DiffConfig::make_default_highlight(".c++", "c++"),
            DiffConfig::make_default_highlight(".cpp", "c++"),
            DiffConfig::make_default_highlight(".C", "c++"),
            DiffConfig::make_default_highlight(".cc", "c++"),
            DiffConfig::make_default_highlight(".h++", "c++", -1),
            DiffConfig::make_default_highlight(".hpp", "c++", -1),
            DiffConfig::make_default_highlight(".H", "c++", -1),
            DiffConfig::make_default_highlight(".hh", "c++", -1),
            DiffConfig::make_default_highlight(".py", "python"),
            DiffConfig::make_default_highlight(".sh", "sh"),
            DiffConfig::make_default_highlight(".js", "javascript"),
            DiffConfig::make_default_highlight(".ts", "typescript"),
            DiffConfig::make_default_highlight("GNUmakefile", "makefile"),
            DiffConfig::make_default_highlight(".mk", "makefile"),
            DiffConfig::make_default_highlight("CMakeLists.txt", "cmake"),
            DiffConfig::make_default_highlight(".cmake", "cmake"),
            ...$this->diffs
        ];
        if (($regex = $this->file_ignore_regex())) {
            $this->_all_diffs[] = DiffConfig::make_ignore($regex);
        }
        foreach ($this->_all_diffs as $i => $di) {
            $di->subposition = $i;
        }
        $this->_baseline_diffconfig_count = count($this->_all_diffs);
    }

    /** @return list<DiffConfig> */
    function all_diffconfig() {
        if ($this->_all_diffs === null) {
            $this->seal_diffconfig();
        }
        return $this->_all_diffs;
    }

    /** @param string $filename
     * @return ?DiffConfig */
    function find_diffconfig($filename) {
        if (!array_key_exists($filename, $this->_file_diffinfo)) {
            $this->_file_diffinfo[$filename] = DiffConfig::make_combined($this->all_diffconfig(), $filename);
        }
        return $this->_file_diffinfo[$filename];
    }

    /** @param string $filename
     * @return DiffConfig */
    function baseline_diffconfig($filename) {
        return DiffConfig::make_combined($this->diffs, $filename)
            ?? new DiffConfig($filename);
    }

    /** @return list<string> */
    function potential_diffconfig_full() {
        $fnames = [];
        foreach ($this->all_diffconfig() as $d) {
            if (($d->flags & DiffConfig::F_FULL) !== 0
                && ($fname = $d->exact_filename()) !== null
                && !in_array($fname, $fnames))
                $fnames[] = $fname;
        }
        return $fnames;
    }

    /** @param list<string> $files
     * @return list<string> */
    function maybe_prefix_directory($files) {
        if (!$this->directory_slash) {
            return $files;
        }
        $pfiles = [];
        foreach ($files as $f) {
            if (str_starts_with($f, $this->directory_slash)
                || str_starts_with($f, "./")
                || str_starts_with($f, "../")) {
                return $files;
            } else {
                $pfiles[] = $this->directory_slash . $f;
            }
        }
        return $pfiles;
    }

    /** @return ?PsetView */
    function local_diffconfig_source() {
        return $this->_local_diffconfig_source;
    }

    /** @param ?PsetView $lds
     * @return bool */
    function set_local_diffconfig_source($lds) {
        if ($lds === $this->_local_diffconfig_source) {
            return false;
        }
        $this->seal_diffconfig();
        $this->_file_diffinfo = [];
        array_splice($this->_all_diffs, $this->_baseline_diffconfig_count);
        $this->_local_diffconfig_source = $lds;
        return true;
    }

    function add_local_diffconfig(DiffConfig $dc) {
        $this->seal_diffconfig();
        $this->_file_diffinfo = [];
        $this->_all_diffs[] = $dc;
        $dc->subposition = count($this->_all_diffs) - 1;
        if ($dc->base !== null) {
            $this->has_diff_base = true;
        }
    }


    /** @return bool */
    function has_leaderboard() {
        return !empty($this->leaderboard);
    }

    /** Enabled leaderboards computed from `$runner`'s output.
     * @return list<LeaderboardConfig> */
    function leaderboards_for_runner(RunnerConfig $runner) {
        $lbcs = [];
        foreach ($this->leaderboards as $lbc) {
            if ($lbc->runner === $runner && !$lbc->disabled) {
                $lbcs[] = $lbc;
            }
        }
        return $lbcs;
    }

    /** @param string $key
     * @return ?RunnerConfig */
    function runner_by_key($key) {
        if (($pos = strpos($key, ".")) !== false) {
            $key = substr($key, 0, $pos);
        }
        foreach ($this->runners as $runner) {
            if ($runner->name === $key)
                return $runner;
        }
        return null;
    }


    private static function ccheck($callable, $args) {
        $i = 0;
        $format = false;
        if (!is_object($args[$i])) {
            $format = $args[$i];
            ++$i;
        }
        $ps = is_object($args[$i]) ? [$args[$i]] : $args[$i];
        $warn = false;
        for (++$i; $i < count($args); ++$i) {
            $x = $args[$i];
            foreach ($ps as $p) {
                if (($pv = $p->$x ?? null) !== null) {
                    $v = call_user_func($callable, $pv);
                    '@phan-var-force bool|array{bool,mixed} $v';
                    if (is_array($v) && $v[0]) {
                        return $v[1];
                    } else if ($v === true) {
                        return $pv;
                    } else {
                        $errormsg = is_array($v) ? $v[1] : "format error";
                        throw new PsetConfigException("`{$x}` {$errormsg}", $format, $x);
                    }
                }
            }
            $warn = $x;
        }
        return null;
    }

    /** @param object $x
     * @param string ...$keys
     * @return ?string */
    static function ccomponent($x, ...$keys) {
        foreach ($keys as $k) {
            if (property_exists($x, $k))
                return $k;
        }
        return null;
    }

    /** @param ?Conf $conf
     * @param object $x
     * @param bool $err
     * @param array<string,string> $arr */
    static function check_obsolete($conf, $x, $loc, $err, $arr) {
        $err = $err && (!$conf || !$conf->opt("allowObsoleteConfig"));
        foreach ($arr as $k1 => $k2) {
            if (property_exists($x, $k1)) {
                if ($err) {
                    $loca = is_array($loc) ? $loc : [$loc];
                    $locb = $loca[0] === "pset" ? array_slice($loca, 1) : $loca;
                    $locb[] = $k1;
                    throw new PsetConfigException("obsolete {$loca[0]} component `{$k1}`, use `{$k2}`", $locb);
                } else if (!property_exists($x, $k2)) {
                    $x->{$k2} = $x->{$k1};
                }
            }
        }
    }

    /** @return ?bool */
    static function cbool(...$args) {
        return self::ccheck("is_bool", $args);
    }

    /** @return ?int */
    static function cint(...$args) {
        return self::ccheck("is_int", $args);
    }

    /** @return null|int|float */
    static function cnum(...$args) {
        return self::ccheck("is_number", $args);
    }

    /** @return ?string */
    static function cstr(...$args) {
        return self::ccheck("is_string", $args);
    }

    /** @return ?list<string> */
    static function cstr_list(...$args) {
        return self::ccheck("is_string_list", $args);
    }

    /** @return null|string|list<string> */
    static function cstr_or_str_list(...$args) {
        return self::ccheck("is_string_or_string_list", $args);
    }

    /** @return null|int|float */
    static function cdate(...$args) {
        return self::ccheck("check_date", $args);
    }

    /** @return null|bool|int|float */
    static function cbool_or_date(...$args) {
        return self::ccheck("check_bool_or_date", $args);
    }

    /** @return null|bool|int|float|'grades' */
    static function cbool_or_grades_or_date(...$args) {
        return self::ccheck("check_bool_or_grades_or_date", $args);
    }

    /** @return null|int|float */
    static function cinterval(...$args) {
        return self::ccheck("check_interval", $args);
    }

    private static function reorder_config($what, $a, $order) {
        if (!is_array($order)) {
            throw new PsetConfigException("`{$what}` format error", $what);
        }
        $b = array();
        foreach ($order as $name) {
            if (is_string($name)) {
                if (isset($a[$name]) && !isset($b[$name])) {
                    $b[$name] = $a[$name];
                } else if (isset($a[$name])) {
                    throw new PsetConfigException("`{$what}` entry `{$name}` reused", $what);
                } else {
                    throw new PsetConfigException("`{$what}` entry `{$name}` unknown", $what);
                }
            } else {
                throw new PsetConfigException("`{$what}` format error", $what);
            }
        }
        return $b;
    }

    static function order_sort($what, $x) {
        $i = 0;
        $xp = [];
        foreach ($x as $k => $v) {
            $xp[$k] = [$v->order ?? 0.0, $i];
            ++$i;
        }
        uasort($xp, function ($a, $b) {
            if ($a[0] != $b[0]) {
                return $a[0] < $b[0] ? -1 : 1;
            } else if ($a[1] != $b[1]) {
                return $a[1] < $b[1] ? -1 : 1;
            }
            return 0;
        });
        $y = [];
        foreach (array_keys($xp) as $k) {
            $y[$k] = $x[$k];
        }
        return $y;
    }
}


class DownloadEntryConfig {
    /** @var string
     * @readonly */
    public $key;
    /** @var string
     * @readonly */
    public $title;
    /** @var string
     * @readonly */
    public $file;
    /** @var string
     * @readonly */
    public $filename;
    /** @var bool
     * @readonly */
    public $timed;
    /** @var ?float
     * @readonly */
    public $timeout;
    /** @var ?float
     * @readonly */
    public $order;
    /** @var null|bool|int|'grades'
     * @readonly */
    public $visible;

    function __construct($name, $g) {
        $loc = ["downloads", $name];
        if (!is_object($g)) {
            throw new PsetConfigException("download entry format error", $loc);
        }
        $this->key = $name;
        if (isset($g->key)) {
            $this->key = $g->key;
        } else if (isset($g->name)) {
            $this->key = $g->name;
        }
        if (!is_string($this->key)
            || !preg_match('/\A[-@~:\$A-Za-z0-9_]+\z/', $this->key)
            || $this->key[0] === "_") {
            throw new PsetConfigException("download entry key format error", $loc);
        }
        $this->title = Pset::cstr($loc, $g, "title");
        if ((string) $this->title === "") {
            $this->title = $this->key;
        }
        if (!isset($g->file)
            || !is_string($g->file)) {
            throw new PsetConfigException("download entry file format error", $loc);
        }
        $this->file = $g->file;
        $this->filename = Pset::cstr($loc, $g, "filename");
        if ((string) $this->filename === "") {
            $this->filename = $this->key;
        }
        $this->timed = Pset::cbool($loc, $g, "timed");
        $this->order = Pset::cnum($loc, $g, "order", "position");
        $this->visible = Pset::cbool_or_date($loc, $g, "visible");
        $this->timeout = Pset::cinterval($loc, $g, "timeout");
    }
}

class RunnerException extends Exception {
}

class RunnerConfig {
    /** @var Pset
     * @readonly */
    public $pset;
    /** @var string
     * @readonly */
    public $name;
    /** @var string
     * @readonly */
    public $title;
    /** @var string
     * @readonly */
    public $display_title;
    /** @var ?bool */
    public $disabled;
    /** @var ?bool */
    public $visible;
    /** @var ?bool */
    public $display_visible;
    /** @var ?float */
    public $order;
    /** @var ?string */
    public $username;
    /** @var ?list<RunOverlayConfig> */
    public $overlay;
    /** @var ?float */
    public $timeout;
    /** @var ?float */
    public $idle_timeout;
    /** @var ?string */
    public $queue;
    /** @var ?int */
    public $rerun_timestamp;
    /** @var ?bool */
    public $xterm_js;
    /** @var int */
    public $rows;
    /** @var int */
    public $columns;
    /** @var int */
    public $font_size;
    /** @var null|bool|'grades' */
    public $transfer_warnings;
    /** @var ?float */
    public $transfer_warnings_priority;
    /** @var ?string */
    public $require;
    /** @var ?list<string> */
    public $ensure;
    /** @var ?string */
    public $command;
    /** @var ?string */
    public $evaluate_function;
    /** @var ?string */
    public $display_function;
    /** @var null|bool|float */
    public $timed_replay;
    /** @var ?string */
    public $timed_replay_start;

    function __construct($name, $r, $defr, Pset $pset) {
        $loc = ["runners", $name];
        if (!is_object($r)) {
            throw new PsetConfigException("runner format error", $loc);
        }
        $rs = $defr ? [$r, $defr] : $r;

        // obsolete components
        Pset::check_obsolete($pset->conf, $r, $loc, true, [
            "output_title" => "display_title",
            "show_to_students" => "visible",
            "output_visible" => "output_visible",
            "show_output_to_students" => "output_visible",
            "show_results_to_students" => "display_visible"
        ]);

        $this->pset = $pset;
        $this->name = isset($r->name) ? $r->name : $name;
        if (!is_string($this->name) || !preg_match('/\A[A-Za-z](?:[0-9A-Za-z_]|-(?![-_]))*+\z/', $this->name)) {
            throw new PsetConfigException("runner name format error", $loc);
        }
        if (isset($r->category) || ($defr && isset($defr->category))) {
            throw new PsetConfigException("runner has category");
        }

        $this->title = Pset::cstr($loc, $r, "title") ?? $this->name;
        $this->display_title = Pset::cstr($loc, $r, "display_title") ?? "{$this->title} output";
        $this->disabled = Pset::cbool($loc, $rs, "disabled");
        $this->visible = Pset::cbool_or_grades_or_date($loc, $rs, "visible");
        $this->display_visible = Pset::cbool_or_grades_or_date($loc, $rs, "display_visible");
        $this->timeout = Pset::cinterval($loc, $rs, "timeout", "run_timeout");
        $this->idle_timeout = Pset::cinterval($loc, $rs, "idle_timeout");
        if (isset($r->rerun_timestamp)) {
            if ($r->rerun_timestamp === false) {
                $this->rerun_timestamp = 0;
            } else if ($r->rerun_timestamp !== true) {
                $this->rerun_timestamp = Pset::cdate($loc, $rs, "rerun_timestamp");
            }
        }

        $this->xterm_js = Pset::cbool($loc, $rs, "xterm_js");
        $this->rows = Pset::cint($loc, $rs, "rows") ?? 0;
        $this->columns = Pset::cint($loc, $rs, "columns") ?? 0;
        $this->font_size = Pset::cint($loc, $rs, "font_size") ?? 0;
        if (isset($r->transfer_warnings)
            ? $r->transfer_warnings === "grades"
            : $defr && isset($defr->transfer_warnings) && $defr->transfer_warnings === "grades") {
            $this->transfer_warnings = "grades";
        } else {
            $this->transfer_warnings = Pset::cbool($loc, $rs, "transfer_warnings");
        }
        $this->transfer_warnings_priority = Pset::cnum($loc, $rs, "transfer_warnings_priority");
        $this->command = Pset::cstr($loc, $rs, "command");
        $this->username = Pset::cstr($loc, $rs, "username", "run_username");
        $this->require = Pset::cstr($loc, $rs, "require", "load");
        $this->ensure = Pset::cstr_or_str_list($loc, $rs, "ensure");
        if (is_string($this->ensure)) {
            $this->ensure = [$this->ensure];
        }
        $this->evaluate_function = Pset::cstr($loc, $rs, "evaluate_function", "eval");
        $this->display_function = Pset::cstr($loc, $rs, "display_function", "output_function");
        $this->queue = Pset::cstr($loc, $rs, "queue");
        if (($nc = Pset::cint($loc, $rs, "nconcurrent")) !== null) {
            $this->queue = ($this->queue ?? "") . "#{$nc}";
        }
        $this->order = Pset::cnum($loc, $rs, "order", "position");
        if ($this->order === null && isset($r->priority)) {
            $this->order = -Pset::cnum($loc, $r, "priority");
        }
        if (($overs = $r->overlay ?? null) !== null) {
            $this->overlay = [];
            foreach (is_array($overs) ? $overs : [$overs] as $k => $over) {
                $this->overlay[] = new RunOverlayConfig($loc, $over, $pset);
            }
        }
        if (isset($r->timed_replay)
            ? is_number($r->timed_replay)
            : $defr && isset($defr->timed_replay) && is_number($defr->timed_replay)) {
            $n = isset($r->timed_replay) ? $r->timed_replay : $defr->timed_replay;
            $this->timed_replay = $n > 0 ? (float) $n : false;
        } else {
            $this->timed_replay = !!Pset::cbool($loc, $rs, "timed_replay");
        }
        $this->timed_replay_start = Pset::cstr($loc, $rs, "timed_replay_start");
    }

    /** @param string $x
     * @param Pset $pset
     * @return string */
    static function expand($x, $pset) {
        if (strpos($x, '${') !== false) {
            $x = str_replace('${PSET}', (string) $pset->id, $x);
            $x = str_replace('${CONFDIR}', "conf/", $x);
            $x = str_replace('${SRCDIR}', "src/", $x);
            $x = str_replace('${HOSTTYPE}', $pset->conf->opt("hostType") ?? "", $x);
        }
        return $x;
    }

    /** @return ?string */
    function jailfiles() {
        $f = $this->pset->run_jailfiles ?? $this->pset->conf->opt("run_jailfiles");
        return $f ? self::expand($f, $this->pset) : null;
    }

    /** @return list<string> */
    function jailmanifest() {
        $f = $this->pset->run_jailmanifest;
        if ($f === null || $f === "" || $f === []) {
            return [];
        }
        if (is_string($f)) {
            $f = preg_split('/\r\n|\r|\n/', $f);
        }
        for ($i = 0; $i !== count($f); ) {
            if ($f[$i] === "") {
                array_splice($f, $i, 1);
            } else {
                ++$i;
            }
        }
        return $f;
    }

    /** @return list<RunOverlayConfig> */
    function overlay() {
        return $this->overlay ?? $this->pset->run_overlay ?? [];
    }

    /** @return int */
    function rerun_timestamp() {
        if ($this->rerun_timestamp === null) {
            $this->rerun_timestamp = 0;
            if (($f = $this->jailfiles())) {
                $this->rerun_timestamp = max($this->rerun_timestamp, (int) @filemtime($f));
            }
            foreach ($this->overlay() as $r) {
                $this->rerun_timestamp = max($this->rerun_timestamp, (int) @filemtime($r->file));
            }
        }
        return $this->rerun_timestamp;
    }

    /** @return string */
    function div_attributes(Pset $pset) {
        $t = " id=\"pa-run-{$this->name}\"";
        if ($this->xterm_js ?? $pset->run_xterm_js) {
            $t .= " data-pa-xterm-js=\"true\"";
        }
        if ($this->rows > 0) {
            $t .= " data-pa-rows=\"{$this->rows}\"";
        }
        if ($this->columns > 0) {
            $t .= " data-pa-columns=\"{$this->columns}\"";
        }
        if ($this->font_size > 0) {
            $t .= " data-pa-font-size=\"{$this->font_size}\"";
        }
        if ($this->timed_replay_start) {
            $t .= " data-pa-start=\"" . htmlspecialchars($this->timed_replay_start) . "\"";
        }
        return $t;
    }
}

class RunOverlayConfig {
    /** @var Pset
     * @readonly */
    public $pset;
    /** @var string
     * @readonly */
    public $file;
    /** @var ?list<string>
     * @readonly */
    public $exclude;

    /** @param Pset $pset */
    function __construct($name, $r, $pset) {
        $loc = ["runner overlay", $name];
        $this->pset = $pset;
        if (is_string($r)) {
            $this->file = $r;
        } else if (is_object($r)) {
            $this->file = Pset::cstr($loc, $r, "file") ?? null;
            if (($x = Pset::cstr_or_str_list($loc, $r, "exclude"))) {
                $this->exclude = is_string($x) ? [$x] : $x;
            }
        }
        if ($this->file === null || $this->file === "") {
            throw new PsetConfigException("runner overlay file format error", $loc);
        }
    }

    /** @return string */
    function absolute_path() {
        $f = $this->file;
        if (strpos($f, '${') !== null) {
            $f = RunnerConfig::expand($f, $this->pset);
        }
        if ($f[0] !== '/') {
            $f = SiteLoader::$root . "/" . $f;
        }
        return $f;
    }
}

final class DiffConfig {
    /** @var string
     * @readonly */
    public $match;
    /** @var string
     * @readonly */
    public $filename;
    /** @var string
     * @readonly */
    public $extension;
    /** @var float
     * @readonly */
    public $priority;
    /** @var string
     * @readonly */
    public $title;
    /** @var ?float
     * @readonly */
    public $order;
    /** @var ?float
     * @readonly */
    public $extension_order;
    /** @var int */
    public $subposition = 0;
    /** @var ?string
     * @readonly */
    public $language;
    /** @var ?int
     * @readonly */
    public $tabwidth;
    /** @var bool
     * @readonly */
    public $nonshared = false;
    /** @var ?string
     * @readonly */
    public $base;
    /** @var int
     * @readonly */
    public $flags = 0;
    /** @var int
     * @readonly */
    public $known_flags = 0;

    const LINE_NONL = 0x1;
    const F_IGNORE = 0x2;
    const F_FILELESS = 0x4;
    const F_FULL = 0x8;
    const F_COLLAPSE = 0x10;
    const F_COLLAPSE_DEFAULT = 0x20;
    const F_GRADABLE = 0x40;
    const F_HIDE_IF_ANONYMOUS = 0x80;
    const F_MARKDOWN = 0x100;
    const F_MARKDOWN_ALLOWED = 0x200;
    const F_HIGHLIGHT = 0x400;
    const F_HIGHLIGHT_ALLOWED = 0x800;

    const F_TRUNCATED = 0x1000;
    const F_BINARY = 0x2000;
    const F_UNLOADED = 0x4000;
    const F_GAP = 0x8000;
    const F_HAS_DELETION = 0x10000;
    const F_HAS_INSERTION = 0x20000;
    const F_FILE_DELETED = 0x40000;
    const F_FILE_INSERTED = 0x80000;

    /** @param ?string $match */
    function __construct($match = null) {
        $this->match = $match;
    }

    /** @param object $j
     * @param ?string $match
     * @param ?float $priority
     * @suppress PhanAccessReadOnlyProperty */
    static function make_json($j, $match = null, $priority = 0.0) {
        if (!is_object($j)) {
            throw new PsetConfigException("diff format error", ["diffs", $match]);
        }

        // obsolete components
        Pset::check_obsolete(null, $j, ["diffs", $match], true, [
            "boring" => "collapse", "gradeable" => "gradable"
        ]);

        $d = new DiffConfig;
        $loc = ["diffs", $match];
        if (isset($j->extension)) {
            $d->extension = Pset::cstr($loc, $j, "extension");
        } else if (isset($j->filename)) {
            $d->filename = Pset::cstr($loc, $j, "filename");
        } else {
            $d->match = $j->match ?? $j->regex ?? $match;
            if (!is_string($d->match) || $d->match === "") {
                throw new PsetConfigException("`match` diff format error", ["diffs", $match]);
            }
        }
        $loc = ["diffs", $d->extension ?? $d->filename ?? $d->match];
        $d->title = Pset::cstr($loc, $j, "title");
        $prio = (float) (Pset::cnum($loc, $j, "priority", "match_priority") ?? $priority ?? 0.0);
        $d->priority = $prio;
        $d->order = Pset::cnum($loc, $j, "order", "position");
        $d->extension_order = Pset::cnum($loc, $j, "extension_order");
        $d->set_flag($loc, $j, self::F_IGNORE, "ignore");
        $d->set_flag($loc, $j, self::F_FILELESS, "fileless");
        $d->set_flag($loc, $j, self::F_FULL, "full");
        $d->set_flag($loc, $j, self::F_COLLAPSE, "collapse", "boring");
        if ($prio < 100.0 && ($d->known_flags & self::F_COLLAPSE)) {
            $d->known_flags |= self::F_COLLAPSE_DEFAULT;
            $d->flags |= $d->flags & self::F_COLLAPSE ? self::F_COLLAPSE_DEFAULT : 0;
        }
        $d->set_flag($loc, $j, self::F_GRADABLE, "gradable", "gradeable");
        $d->set_flag($loc, $j, self::F_HIDE_IF_ANONYMOUS, "hide_if_anonymous");
        $d->set_flag($loc, $j, self::F_MARKDOWN, "markdown");
        $d->set_flag($loc, $j, self::F_MARKDOWN_ALLOWED, "markdown_allowed");
        if (($d->flags & self::F_MARKDOWN) !== 0
            && ($d->known_flags & self::F_MARKDOWN_ALLOWED) === 0) {
            $d->known_flags |= self::F_MARKDOWN_ALLOWED;
            $d->flags |= self::F_MARKDOWN_ALLOWED;
        }
        $d->set_flag($loc, $j, self::F_HIGHLIGHT, "highlight");
        $d->set_flag($loc, $j, self::F_HIGHLIGHT_ALLOWED, "highlight_allowed");
        if (($d->flags & self::F_HIGHLIGHT) !== 0
            && ($d->known_flags & self::F_HIGHLIGHT_ALLOWED) === 0) {
            $d->known_flags |= self::F_HIGHLIGHT_ALLOWED;
            $d->flags |= self::F_HIGHLIGHT_ALLOWED;
        }
        $d->language = Pset::cstr($loc, $j, "language");
        $d->tabwidth = Pset::cint($loc, $j, "tabwidth");
        if (isset($j->base)) {
            $d->base = is_int($j->base) ? $j->base : Pset::cstr($loc, $j, "base");
        }
        return $d;
    }

    /** @param string $match
     * @return DiffConfig
     * @suppress PhanAccessReadOnlyProperty */
    static function make_ignore($match) {
        $d = new DiffConfig;
        $d->match = $match;
        $d->flags |= self::F_IGNORE;
        $d->known_flags |= self::F_IGNORE;
        $d->priority = -10.0;
        return $d;
    }

    /** @param string $extension
     * @param string $language
     * @param ?float $extension_order
     * @return DiffConfig
     * @suppress PhanAccessReadOnlyProperty */
    static function make_default_highlight($extension, $language, $extension_order = null) {
        $d = new DiffConfig;
        if (str_starts_with($extension, ".")) {
            $d->extension = $extension;
        } else {
            $d->filename = $extension;
        }
        $d->flags |= self::F_HIGHLIGHT | self::F_HIGHLIGHT_ALLOWED;
        $d->known_flags |= self::F_HIGHLIGHT | self::F_HIGHLIGHT_ALLOWED;
        $d->language = $language;
        $d->priority = -10.0;
        $d->extension_order = $extension_order;
        return $d;
    }

    /** @param int $tabwidth
     * @return DiffConfig
     * @suppress PhanAccessReadOnlyProperty */
    static function make_tabwidth_override($tabwidth) {
        $d = new DiffConfig;
        $d->match = ".*";
        $d->tabwidth = $tabwidth;
        $d->priority = 101.0;
        return $d;
    }

    /** @param list<DiffConfig> $diffs
     * @param string $filename
     * @return ?DiffConfig
     * @suppress PhanAccessReadOnlyProperty */
    static function make_combined($diffs, $filename) {
        $dis = [];
        foreach ($diffs as $dc) {
            if ($dc->matches($filename))
                $dis[] = $dc;
        }
        if (count($dis) <= 1) {
            return $dis[0] ?? null;
        }
        usort($dis, function ($a, $b) {
            if ($a->priority != $b->priority) {
                return $a->priority < $b->priority ? -1 : 1;
            } else if ($a->subposition != $b->subposition) {
                return $a->subposition < $b->subposition ? -1 : 1;
            }
            return 0;
        });
        $a = clone $dis[0];
        $a->match = preg_quote($filename);
        $a->nonshared = true;
        foreach ($dis as $i => $b) {
            if ($i === 0) {
                continue;
            }
            if (isset($b->title)) {
                $a->title = $b->title;
            }
            if (isset($b->order)) {
                $a->order = $b->order;
            }
            $a->flags = ($a->flags & ~$b->known_flags) | $b->flags;
            $a->known_flags |= $b->known_flags;
            if (isset($b->language)) {
                $a->language = $b->language;
            }
            if (isset($b->tabwidth)) {
                $a->tabwidth = $b->tabwidth;
            }
            if (isset($b->base)) {
                $a->base = $b->base;
            }
        }
        return $a;
    }

    /** @param mixed $loc
     * @param object $j
     * @param int $flag
     * @param string ...$params */
    private function set_flag($loc, $j, $flag, ...$params) {
        if (($x = Pset::cbool($loc, $j, ...$params)) !== null) {
            $this->known_flags |= $flag;
            $this->flags |= $x ? $flag : 0;
        }
    }

    /** @return bool */
    function markdown() {
        return ($this->flags & self::F_MARKDOWN) !== 0;
    }

    /** @return bool */
    function collapse() {
        return ($this->flags & self::F_COLLAPSE) !== 0;
    }

    /** @return ?bool */
    function collapse_default() {
        if (($this->known_flags & self::F_COLLAPSE_DEFAULT) === 0) {
            return null;
        }
        return ($this->flags & self::F_COLLAPSE_DEFAULT) !== 0;
    }

    /** @param string $filename
     * @return bool */
    function matches($filename) {
        if ($this->extension !== null) {
            return str_ends_with($filename, $this->extension);
        } else if ($this->filename !== null) {
            $ld = strlen($filename) - strlen($this->filename);
            return $ld >= 0
                && str_ends_with($filename, $this->filename)
                && ($ld === 0 || $filename[$ld - 1] === "/");
        }
        return $this->match === ".*"
            || preg_match('{(?:\A|/)(?:' . $this->match . ')(?:/|\z)}', $filename);
    }

    /** @return ?string */
    function exact_filename() {
        $ok = true;
        // XXX should allow \n, \f, \a, \e, \000, etc.
        $unquoted = preg_replace_callback(',(\\\\[^0-9a-zA-Z]?|[$^.\\[\\]|()?*+{}]),',
            function ($m) use (&$ok) {
                if ($m[1][0] === "\\" && strlen($m[1]) > 1) {
                    return substr($m[1], 1);
                } else {
                    $ok = false;
                }
            }, $this->match);
        return $ok ? $unquoted : null;
    }
}

class FormulaConfig {
    /** @var Conf
     * @readonly */
    public $conf;
    /** @var ?string */
    public $name;
    /** @var int */
    public $subposition;
    /** @var ?string */
    public $title;
    /** @var ?string */
    public $description;
    /** @var ?float */
    public $home_order;
    /** @var ?bool */
    public $visible;
    /** @var ?bool */
    public $nonzero;
    /** @var string */
    public $formula;
    /** @var ?GradeFormula */
    private $_formula;
    /** @var object */
    public $config;

    function __construct(Conf $conf, $name, $fj, $subposition = 0) {
        $this->conf = $conf;
        $loc = ["formulas", $name];
        if (!is_object($fj)) {
            throw new PsetConfigException("formula format error", $loc);
        }
        if (is_string($name) && !ctype_digit($name)) {
            $this->name = $name;
        }
        if (isset($fj->name)) {
            $this->name = $fj->name;
        }
        if (isset($this->name)
            && (!is_string($this->name)
                // no spaces, no commas, no plusses
                || !preg_match('/\A[@A-Za-z_][@A-Za-z0-9_]+\z/', $this->name)
                || $this->name[0] === "_"
                || $this->name === "total")) {
            throw new PsetConfigException("formula name format error", $loc);
        }
        $this->title = Pset::cstr($loc, $fj, "title");
        $this->description = Pset::cstr($loc, $fj, "description");
        if (isset($fj->visible)) {
            $this->visible = Pset::cbool($loc, $fj, "visible");
        } else if (isset($fj->hidden)) {
            $this->visible = !Pset::cbool($loc, $fj, "hidden");
        }
        $this->nonzero = Pset::cbool($loc, $fj, "nonzero");
        $this->home_order = Pset::cnum($loc, $fj, "home_order", "home_position");
        $this->subposition = $subposition;
        $this->formula = Pset::cstr($loc, $fj, "formula");
        $this->config = $fj;
    }

    /** @return ?string */
    function formula_expression() {
        return $this->formula;
    }

    /** @return GradeFormula */
    function formula() {
        if ($this->_formula === null) {
            $fc = new GradeFormulaCompiler($this->conf);
            $this->_formula = $fc->parse($this->formula, null) ?? new Error_GradeFormula;
        }
        return $this->_formula;
    }
}


function is_string_or_string_list($x) {
    return is_string($x) || is_string_list($x);
}

function check_date($x) {
    if (is_int($x)) {
        return true;
    } else if (is_string($x) && ($d = Conf::$main->parse_time($x))) {
        return [true, $d];
    } else if (is_string($x)) {
        return [false, "date parse error"];
    } else {
        return false;
    }
}

function check_bool_or_date($x) {
    return is_bool($x) ? true : check_date($x);
}

function check_bool_or_grades_or_date($x) {
    return is_bool($x) || $x === "grades" ? true : check_date($x);
}

function check_interval($x) {
    if (is_int($x) || is_float($x)) {
        return true;
    } else if (is_string($x)
               && preg_match('/\A(\d+(?:\.\d*)?|\.\d+)(?:$|\s*)([smhd]?)\z/', strtolower($x), $m)) {
        $mult = ["" => 1, "s" => 1, "m" => 60, "h" => 3600, "d" => 86400];
        return [true, floatval($m[1]) * $mult[$m[2]]];
    } else {
        return false;
    }
}

class LeaderboardConfig {
    /** @var Pset
     * @readonly */
    public $pset;
    /** @var string
     * @readonly */
    public $name;
    /** @var ?string
     * @readonly */
    public $title;
    /** @var RunnerConfig
     * @readonly */
    public $runner;
    /** @var ?string
     * @readonly */
    public $require;
    /** @var string
     * @readonly */
    public $function;
    /** @var null|bool|int|float|'grades'
     * @readonly */
    public $visible;
    /** @var bool
     * @readonly */
    public $disabled;
    /** @var array<int|string,LeaderboardMetric>
     * @readonly */
    public $metrics = [];

    /** @param int|string $name
     * @param mixed $lb */
    function __construct($name, $lb, Pset $pset) {
        $loc = ["leaderboards", $name];
        if (!is_object($lb)) {
            throw new PsetConfigException("leaderboard format error", $loc);
        }
        $this->pset = $pset;
        $this->name = (string) $name;
        $this->title = Pset::cstr($loc, $lb, "title");
        $rname = Pset::cstr($loc, $lb, "runner") ?? $this->name;
        if (!($runner = $pset->all_runners[$rname] ?? null)) {
            throw new PsetConfigException("leaderboard runner `{$rname}` not found", $loc, "runner");
        }
        $this->runner = $runner;
        $this->require = Pset::cstr($loc, $lb, "require", "load");
        if (!($this->function = Pset::cstr($loc, $lb, "function"))) {
            throw new PsetConfigException("leaderboard `function` required", $loc, "function");
        }
        $this->visible = Pset::cbool_or_grades_or_date($loc, $lb, "visible");
        $this->disabled = Pset::cbool($loc, $lb, "disabled") ?? false;
        $ms = $lb->metrics ?? null;
        if (!is_array($ms) && !is_object($ms)) {
            throw new PsetConfigException("leaderboard `metrics` format error", $loc, "metrics");
        }
        foreach ((array) $ms as $k => $v) {
            $m = new LeaderboardMetric(is_array($ms) ? $k + 1 : $k, $v, $this);
            if (isset($this->metrics[$m->key])) {
                throw new PsetConfigException("leaderboard metric `{$m->key}` reused", $loc, "metrics");
            }
            $this->metrics[$m->key] = $m;
        }
    }

    /** @return string */
    function text_title() {
        if ($this->title !== null) {
            return $this->title;
        } else if (ctype_digit($this->name) && count($this->pset->leaderboards) === 1) {
            return "Leaderboard";
        }
        return "Leaderboard {$this->name}";
    }
}

class LeaderboardMetric {
    /** @var Pset
     * @readonly */
    public $pset;
    /** @var LeaderboardConfig
     * @readonly */
    public $leaderboard;
    /** @var RunnerConfig
     * @readonly */
    public $runner;
    /** @var string
     * @readonly */
    public $key;
    /** @var string
     * @readonly */
    public $title;
    /** Short title for column headers.
     * @var ?string
     * @readonly */
    public $abbr;
    /** @var bool
     * @readonly */
    public $best_is_min;
    /** @var ?int */
    public $precision;
    /** @var ?string */
    public $unit;
    /** @var null|bool|int|float|'grades' */
    public $visible;
    /** @var bool */
    public $disabled;
    /** @var ?float */
    public $order;
    /** Values mapped to the worst and best colors, as `[bad, good]`; null
     * means use the range of measured values.
     * @var ?array{float,float}
     * @readonly */
    public $range;

    /** @param int|string $key
     * @param mixed $m */
    function __construct($key, $m, LeaderboardConfig $lbc) {
        $loc = ["leaderboards", $lbc->name, "metrics", $key];
        if ($m === true) {
            $m = (object) [];
        } else if (!is_object($m)) {
            throw new PsetConfigException("leaderboard metric format error", $loc);
        }

        $this->pset = $lbc->pset;
        $this->leaderboard = $lbc;
        $this->runner = $lbc->runner;
        $this->key = Pset::cstr($loc, $m, "key") ?? (string) $key;
        if (!preg_match('/\A[0-9A-Za-z](?:[0-9A-Za-z_]|-(?![-_]))*+\z/', $this->key)) {
            throw new PsetConfigException("leaderboard metric key format error", $loc);
        }
        $this->title = Pset::cstr($loc, $m, "title") ?? $this->key;
        $this->abbr = Pset::cstr($loc, $m, "abbr");
        $r = $m->range ?? null;
        if ($r !== null) {
            if (!is_array($r)
                || count($r) !== 2
                || !is_number($r[0])
                || !is_number($r[1])
                || $r[0] == $r[1]) {
                throw new PsetConfigException("leaderboard metric `range` must be `[bad, good]`, two different numbers", $loc, "range");
            }
            $this->range = [(float) $r[0], (float) $r[1]];
        }
        $best = Pset::cstr($loc, $m, "best");
        if ($best === null) {
            $best = $this->range && $this->range[0] > $this->range[1] ? "min" : "max";
        } else if ($best !== "min" && $best !== "max") {
            throw new PsetConfigException("leaderboard metric `best` must be `min` or `max`", $loc, "best");
        } else if ($this->range
                   && ($best === "min") !== ($this->range[0] > $this->range[1])) {
            throw new PsetConfigException("leaderboard metric `range` must be `[bad, good]`, but its order contradicts `best`", $loc, "range");
        }
        $this->best_is_min = $best === "min";
        $this->precision = Pset::cint($loc, $m, "precision");
        if ($this->precision !== null && ($this->precision < 0 || $this->precision > 10)) {
            throw new PsetConfigException("leaderboard metric `precision` out of range", $loc, "precision");
        }
        $this->unit = Pset::cstr($loc, $m, "unit");
        if ($this->unit !== null && ($this->unit = trim($this->unit)) === "") {
            $this->unit = null;
        }
        $this->visible = Pset::cbool_or_grades_or_date($loc, $m, "visible") ?? $lbc->visible;
        $this->disabled = $lbc->disabled || (Pset::cbool($loc, $m, "disabled") ?? false);
        $this->order = Pset::cnum($loc, $m, "order", "position");
    }

    /** Format `$v` for display, without `unit`.
     * @param int|float $v
     * @return string */
    function unparse_value($v) {
        if ($this->precision !== null) {
            $s = number_format((float) $v, $this->precision, ".", "");
        } else if (is_int($v)
                   || (floor($v) == $v && abs($v) < 1e15)) {
            $s = sprintf("%.0f", $v);
        } else {
            $s = (string) round($v, 4);
        }
        return $s;
    }

    /** @return array<string,mixed> */
    function json() {
        $j = [
            "key" => $this->key,
            "title" => $this->title,
            "leaderboard" => $this->leaderboard->name,
            "runner" => $this->runner->name,
            "best" => $this->best_is_min ? "min" : "max"
        ];
        if ($this->abbr !== null) {
            $j["abbr"] = $this->abbr;
        }
        if ($this->precision !== null) {
            $j["precision"] = $this->precision;
        }
        if ($this->unit !== null) {
            $j["unit"] = $this->unit;
        }
        if ($this->range !== null) {
            $j["range"] = $this->range;
        }
        return $j;
    }
}
