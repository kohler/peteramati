<?php
// updategrade.php -- Peteramati script for applying a JSON update to grade notes
// HotCRP and Peteramati are Copyright (c) 2006-2026 Eddie Kohler and others
// See LICENSE for open-source distribution terms

if (realpath($_SERVER["PHP_SELF"]) === __FILE__) {
    require_once(dirname(__DIR__) . "/src/init.php");
}

class UpdateGrade_Batch {
    /** @var Conf */
    public $conf;
    /** @var Pset */
    public $pset;
    /** @var list<string> */
    public $usermatch = [];
    /** @var int */
    public $sset_flags = 0;
    /** @var array */
    public $updates;
    /** @var ?string */
    public $hash;
    /** @var bool */
    public $dry_run = false;
    /** @var bool */
    public $force = false;
    /** @var bool */
    public $max = false;
    /** @var bool */
    public $present = false;
    /** @var ?bool */
    public $autograde;
    /** @var ?string */
    public $csv_text;
    /** @var string */
    public $csv_name = "";
    /** @var string */
    public $csv_adjustment = "auto";

    /** @param list<string> $usermatch
     * @param array $updates */
    function __construct(Pset $pset, $usermatch, $updates) {
        $this->conf = $pset->conf;
        $this->pset = $pset;
        $this->updates = $updates;
        $umatch = [];
        foreach ($usermatch as $u) {
            while (str_ends_with($u, ",")) {
                $u = substr($u, 0, -1);
            }
            if ($u !== "") {
                $umatch[] = $u;
            }
        }
        if (count($umatch) === 1 && $umatch[0] === "dropped") {
            $this->sset_flags |= StudentSet::DROPPED;
        } else {
            $this->sset_flags |= StudentSet::ENROLLED;
        }
        if (count($umatch) === 1 && $umatch[0] === "college") {
            $this->sset_flags |= StudentSet::COLLEGE;
        } else if (count($umatch) === 1 && $umatch[0] === "extension") {
            $this->sset_flags |= StudentSet::DCE;
        }
        if ($this->sset_flags === StudentSet::ENROLLED) {
            foreach ($umatch as $s) {
                if (str_starts_with($s, "[anon")) {
                    $this->usermatch[] = preg_replace('/([\[\]])/', '\\\\$1', $s . "*");
                } else {
                    $this->usermatch[] = "*{$s}*";
                }
            }
        }
    }

    /** @param ?string $s
     * @return bool */
    function match($s) {
        foreach ($this->usermatch as $m) {
            if ($s !== null && fnmatch($m, $s))
                return true;
        }
        return empty($this->usermatch);
    }

    /** @return bool */
    function test_user(Contact $user) {
        if (empty($this->usermatch)) {
            $user->set_anonymous($this->pset->anonymous);
            return true;
        } else if ($this->match($user->email)
                   || $this->match($user->github_username)) {
            $user->set_anonymous(false);
            return true;
        } else if ($this->match($user->anon_username)) {
            $user->set_anonymous(true);
            return true;
        } else {
            return false;
        }
    }

    /** @return list<string> */
    private function unknown_grade_keys() {
        $bad = [];
        foreach (["grades", "autogrades"] as $field) {
            $x = $this->updates[$field] ?? null;
            foreach (is_object($x) ? get_object_vars($x) : [] as $k => $v) {
                if (!$this->pset->gradelike_by_key($k))
                    $bad[] = "{$field}.{$k}";
            }
        }
        return $bad;
    }

    /** @param string $arg */
    function add_grade_arg($arg) {
        $eq = strpos($arg, "=");
        if ($eq === false || $eq === 0) {
            throw new CommandLineException("`--grade` expects KEY=VALUE");
        }
        $k = substr($arg, 0, $eq);
        if (!($ge = $this->pset->gradelike_by_key_or_title($k))) {
            throw new CommandLineException("Grade `{$k}` not found");
        }
        $vs = trim(substr($arg, $eq + 1));
        if ($ge->type === "timermark" && $vs !== "" && $vs !== "0") {
            // web form timermarks always mean “now”; here, accept a time
            $v = ctype_digit($vs) ? (int) $vs : $this->conf->parse_time($vs);
            if ($v === false || $v === null) {
                $v = new GradeError("Invalid time");
            }
        } else {
            $v = $ge->parse_value($vs, true);
        }
        if ($v instanceof GradeError) {
            throw new CommandLineException("`{$ge->key}`: {$v->message}");
        }
        $field = $this->autograde ? "autogrades" : "grades";
        $this->updates[$field] = $this->updates[$field] ?? (object) [];
        $this->updates[$field]->{$ge->key} = $v === false ? null : $v;
    }

    /** @param object $grades
     * @param ?object $oldgrades */
    private function apply_present($grades, $oldgrades) {
        foreach (get_object_vars($grades) as $k => $v) {
            if (($oldgrades->$k ?? null) === null)
                unset($grades->$k);
        }
    }

    /** @param object $grades
     * @param ?object $oldgrades */
    private function apply_max($grades, $oldgrades) {
        foreach (get_object_vars($grades) as $k => $v) {
            $ov = $oldgrades->$k ?? null;
            if ($ov === null || is_int($ov) || is_float($ov)) {
                if ($ov !== null && ($v === null || ((is_int($v) || is_float($v)) && $v <= $ov))) {
                    unset($grades->$k);
                }
            } else {
                throw new CommandLineException("`--max`: `{$k}` is not numeric");
            }
        }
    }

    /** @return int */
    function run() {
        if (!$this->force && ($bad = $this->unknown_grade_keys())) {
            throw new CommandLineException("Unknown grade entries " . join(", ", $bad) . " (use --force to apply anyway)");
        }

        if ($this->csv_text !== null) {
            return $this->run_csv();
        }

        $viewer = $this->conf->site_contact();
        $sset = new StudentSet($viewer, $this->sset_flags, [$this, "test_user"]);
        $sset->set_pset($this->pset);
        $status = 0;
        foreach ($sset as $info) {
            $status = max($status, $this->run_one($info, $this->updates, $this->hash));
        }
        return $status;
    }

    /** @return int */
    private function run_csv() {
        // by default, like the pset page uploader, CSV grades are autogrades
        $import = new GradeCsvImport($this->pset, $this->autograde ?? true);
        $csv = new CsvParser($this->csv_text);
        $csv->set_header($csv->next_list());
        $adjustment = GradeCsvImport::adjust_csv($csv, $this->csv_adjustment);
        if ($adjustment !== null && $this->csv_adjustment === "auto") {
            fwrite(STDERR, "{$this->csv_name}: using `--adjust-csv={$adjustment}`\n");
        }
        $header = $csv->header();
        $hash_column = !$this->pset->gitless_grades && in_array("hash", $header, true);
        if ($hash_column) {
            if ($this->hash !== null) {
                throw new CommandLineException("{$this->csv_name}: `--commit` cannot be combined with a `hash` column");
            }
            $header = array_values(array_diff($header, ["hash"]));
        }
        if (!GradeCsvImport::has_user_column($header)) {
            throw (new CommandLineException("{$this->csv_name}: No user column"))->add_context("(Users are identified by " . join(", ", GradeCsvImport::USER_COLUMNS) . ".)");
        }
        if (!$this->force && ($bad = $import->unknown_columns($header))) {
            throw new CommandLineException("{$this->csv_name}: Unknown columns " . join(", ", $bad) . " (use --force to ignore them)");
        }

        $viewer = $this->conf->site_contact();
        $status = 0;
        while (($row = $csv->next_row())) {
            $pfx = "{$this->csv_name}:" . $csv->lineno() . ": ";
            list($user, $who, $warnings) = $import->find_user($row);
            foreach ($warnings as $w) {
                fwrite(STDERR, "{$pfx}warning: {$w}\n");
            }
            if ($who === "") {
                fwrite(STDERR, "{$pfx}warning: no user identified, row skipped\n");
                continue;
            } else if (!$user) {
                fwrite(STDERR, "{$pfx}unknown user {$who}\n");
                $status = 1;
                continue;
            } else if (!$this->test_user($user)) {
                continue;
            }
            if ($user->is_anon_username($who)) {
                $user->set_anonymous(true);
            }
            list($updates, $errors) = $import->row_updates($row);
            if (!empty($errors)) {
                fwrite(STDERR, "{$pfx}{$who}: " . join("; ", $errors) . "; row skipped\n");
                $status = 1;
                continue;
            }
            $info = PsetView::make($this->pset, $user, $viewer);
            // empty `hash` cell means the grading commit
            $hash = $hash_column ? trim($row["hash"] ?? "") : "";
            $status = max($status, $this->run_one($info, $updates, $hash === "" ? null : $hash));
        }
        return $status;
    }

    /** @return string */
    static private function user_text(Contact $user) {
        return $user->is_anonymous ? $user->anon_username : $user->email;
    }

    /** Return the parts of `$new` that differ from `$old`. Objects are
     * compared key by key; each changed value appears as
     * `{"old": OLD, "new": NEW}`, and unchanged keys are omitted.
     * @param mixed $old
     * @param mixed $new
     * @return object */
    static function json_diff($old, $new) {
        if (($old === null || is_object($old))
            && ($new === null || is_object($new))
            && ($old !== null || $new !== null)) {
            $old = $old ?? (object) [];
            $new = $new ?? (object) [];
            $diff = (object) [];
            foreach (get_object_vars($old) + get_object_vars($new) as $k => $x) {
                $ov = $old->$k ?? null;
                $nv = $new->$k ?? null;
                if (json_encode($ov) !== json_encode($nv)) {
                    $diff->$k = self::json_diff($ov, $nv);
                }
            }
            return $diff;
        }
        return (object) ["old" => $old, "new" => $new];
    }

    /** @param array $updates
     * @param ?string $hash
     * @return int */
    private function run_one(PsetView $info, $updates, $hash) {
        if ($this->pset->gitless_grades) {
            $info->set_hash("none");
        } else if (!$info->set_hash($hash, $hash !== null)
                   || !$info->hash()) {
            $what = $hash === null ? "no commit to grade" : "commit {$hash} not found";
            fwrite(STDERR, "{$this->pset->key}/" . self::user_text($info->user) . ": {$what}\n");
            return 1;
        }

        $key = "{$this->pset->key}/" . self::user_text($info->user);
        if ($info->hash()) {
            $key .= "/" . substr($info->hash(), 0, 12);
        }
        $old = $info->grade_jnotes();
        foreach (["grades", "autogrades"] as $field) {
            if (($this->present || $this->max)
                && is_object($updates[$field] ?? null)) {
                // copy: filtering is per user
                $updates[$field] = clone $updates[$field];
                if ($this->present) {
                    $this->apply_present($updates[$field], $old->$field ?? null);
                }
                if ($this->max) {
                    $this->apply_max($updates[$field], $old->$field ?? null);
                }
            }
        }
        $new = json_update($old, $updates);
        CommitPsetInfo::clean_notes($new);
        if (json_encode($old ?? (object) []) === json_encode($new ?? (object) [])) {
            fwrite(STDERR, "{$key}: no change\n");
            return 0;
        }

        fwrite(STDERR, "{$key}: " . ($this->dry_run ? "would update\n" : "updating\n"));
        // warn about autograde changes masked by manual grades
        if (is_object($updates["autogrades"] ?? null)) {
            foreach (get_object_vars($updates["autogrades"]) as $k => $v) {
                $oav = $old->autogrades->$k ?? null;
                $nav = $new->autogrades->$k ?? null;
                $gv = $new->grades->$k ?? null;
                if ($gv !== null && json_encode($oav) !== json_encode($nav)) {
                    fwrite(STDERR, "{$key}: warning: `{$k}` autograde change (" . json_encode($oav) . " → " . json_encode($nav) . ") overridden by manual grade " . json_encode($gv) . "\n");
                }
            }
        }

        fwrite(STDOUT, json_encode(self::json_diff($old, $new), JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . "\n");
        if (!$this->dry_run) {
            $info->update_grade_notes($updates);
        }
        return 0;
    }

    /** @return UpdateGrade_Batch */
    static function make_args(Conf $conf, $argv) {
        $arg = (new Getopt)->long(
            "p:,pset: =PSET Problem set",
            "u[]+,user[]+ =USER Match these users [all]",
            "commit:,c: =HASH Update grades for commit HASH [grading commit]",
            "dry-run,d Print result without saving",
            "g[],grade[] =KEY=VALUE Set grade KEY to VALUE",
            "csv Read grades from CSV FILE argument or stdin",
            "adjust-csv: =ADJUSTMENT Adjust CSV header (`auto`, `none`, `gradescope1`) [auto]",
            "no-adjust-csv Same as `--adjust-csv=none`",
            "max Only raise grades, never lower them",
            "present Only modify grades that are already present",
            "autograde Set autogrades [default with --csv]",
            "manual,no-autograde Set manual grades [default with --grade]",
            "force,f Allow updates to unknown grade entries",
            "help,h !"
        )->helpopt("help")
         ->description("Apply a JSON update to a user’s grade notes.
Usage: php batch/updategrade.php [OPTION...] -p PSET [-u USER...] [-- JSON]
       php batch/updategrade.php [OPTION...] -p PSET [-u USER...] < JSON
       php batch/updategrade.php [OPTION...] -p PSET [-u USER...] -g KEY=VALUE...
       php batch/updategrade.php [OPTION...] -p PSET [-u USER...] --csv [FILE]

JSON is merged into the user’s grade notes; null values delete keys.
Example: '{\"grades\":{\"q1ag\":2}}'

With --grade, timermark values may be `now`, a Unix timestamp, or a date.
--grade sets manual grades unless --autograde is given.

With --csv, each row names a user in an `email`, `github_username`, `huid`
or `id`, `username` or `user` (including `[anonNNN]` or `anonNNN`), or
`name` (or `first` and `last`) column, and sets autogrades from columns named by grade key, like the
pset page uploader (use --manual to set manual grades instead). An empty
cell clears that grade. A warning is printed if a manual grade overrides
a changed autograde. A `hash`
column, if present, names the commit to grade for each row; otherwise
grades go to the grading commit. With -u, only
matching rows are applied.

With --csv, the header is adjusted automatically: if the CSV has a
`Submission Count` column and a question column like `1.1: TITLE (2.0
pts)`, the `gradescope1` adjustment applies. --adjust-csv=ADJUSTMENT
names the adjustment explicitly; --no-adjust-csv turns adjustment off.

--adjust-csv=gradescope1 accepts a Gradescope score export: question
columns like `1.2: TITLE (2.0 pts)` become grade keys like `q1bg`; `First
Name`, `Last Name`, `SID`, and `Email` become `first`, `last`, `id`, and
`email`; and other Gradescope metadata columns are ignored.")
         ->interleave(true)
         ->maxarg(1)
         ->parse($argv);

        $pset_arg = $arg["p"] ?? "";
        if (!($pset = $conf->pset_by_key_or_title($pset_arg))) {
            $pset_keys = array_values(array_map(function ($p) { return $p->key; }, $conf->psets()));
            throw (new CommandLineException($pset_arg === "" ? "`--pset` required" : "Pset `{$pset_arg}` not found"))->add_context("(Options are " . join(", ", $pset_keys) . ".)");
        }
        if (isset($arg["adjust-csv"]) || isset($arg["no-adjust-csv"])) {
            if (!isset($arg["csv"])) {
                $opt = isset($arg["adjust-csv"]) ? "--adjust-csv" : "--no-adjust-csv";
                throw new CommandLineException("`{$opt}` requires `--csv`");
            } else if (isset($arg["adjust-csv"]) && isset($arg["no-adjust-csv"])) {
                throw new CommandLineException("`--adjust-csv` and `--no-adjust-csv` conflict");
            } else if (isset($arg["adjust-csv"])
                       && !in_array($arg["adjust-csv"], GradeCsvImport::ADJUSTMENTS, true)) {
                throw (new CommandLineException("Unknown CSV adjustment `{$arg["adjust-csv"]}`"))->add_context("(Options are " . join(", ", GradeCsvImport::ADJUSTMENTS) . ".)");
            }
        }

        if (isset($arg["csv"])) {
            if (!empty($arg["g"])) {
                throw new CommandLineException("`--csv` cannot be combined with `--grade`");
            }
            $updates = (object) [];
        } else if (isset($arg["_"][0]) || empty($arg["g"])) {
            $updates = json_decode($arg["_"][0] ?? stream_get_contents(STDIN));
            if (!is_object($updates)) {
                throw new CommandLineException("JSON update must be an object");
            }
        } else {
            $updates = (object) [];
        }

        if (isset($arg["autograde"]) && isset($arg["manual"])) {
            throw new CommandLineException("`--autograde` and `--manual` conflict");
        } else if ((isset($arg["autograde"]) || isset($arg["manual"]))
                   && !isset($arg["csv"]) && empty($arg["g"])) {
            throw new CommandLineException("`--autograde` and `--manual` require `--csv` or `--grade`");
        }

        // keep nested objects as objects so `{}` merges rather than replaces
        $self = new UpdateGrade_Batch($pset, $arg["u"] ?? [], get_object_vars($updates));
        if (isset($arg["autograde"]) || isset($arg["manual"])) {
            $self->autograde = isset($arg["autograde"]);
        }
        foreach ($arg["g"] ?? [] as $g) {
            $self->add_grade_arg($g);
        }
        if (isset($arg["csv"])) {
            $file = $arg["_"][0] ?? "-";
            $self->csv_name = $file === "-" ? "<stdin>" : $file;
            $text = $file === "-" ? stream_get_contents(STDIN) : @file_get_contents($file);
            if ($text === false) {
                throw new CommandLineException("{$self->csv_name}: Cannot read file");
            } else if (trim($text) === "") {
                throw new CommandLineException("{$self->csv_name}: Empty CSV");
            }
            $self->csv_text = $text;
            $self->csv_adjustment = isset($arg["no-adjust-csv"]) ? "none" : ($arg["adjust-csv"] ?? "auto");
        }
        $self->hash = $arg["commit"] ?? null;
        $self->dry_run = isset($arg["dry-run"]);
        $self->force = isset($arg["force"]);
        $self->max = isset($arg["max"]);
        $self->present = isset($arg["present"]);
        return $self;
    }
}


if (realpath($_SERVER["PHP_SELF"]) === __FILE__) {
    exit(UpdateGrade_Batch::make_args(Conf::$main, $argv)->run());
}
