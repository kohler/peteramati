<?php
// gradereport.php -- Peteramati script for generating grade CSV
// HotCRP and Peteramati are Copyright (c) 2006-2025 Eddie Kohler and others
// See LICENSE for open-source distribution terms

if (realpath($_SERVER["PHP_SELF"]) === __FILE__) {
    require_once(dirname(__DIR__) . "/src/init.php");
}

class GradeReport_Batch {
    /** @var Conf */
    public $conf;
    /** @var Pset */
    public $pset;
    /** @var bool */
    public $quiet = false;
    /** @var bool */
    public $verbose = false;
    /** @var list<string> */
    public $usermatch = [];
    /** @var ?SearchExpr */
    public $commitq;
    /** @var bool */
    public $all = false;
    /** @var bool */
    public $history = false;
    /** @var list<GradeEntry> */
    public $ge = [];
    /** @var int */
    public $sset_flags;
    /** @var bool */
    public $anonymous;

    /** @param list<string> $usermatch */
    function __construct(Pset $pset, $usermatch = []) {
        $this->conf = $pset->conf;
        $this->pset = $pset;
        $this->sset_flags = 0;
        $this->anonymous = $pset->anonymous;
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

    /** @param string $s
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
        if (empty($this->usermatch)
            || $this->match($user->email)
            || $this->match($user->github_username)
            || $this->match($user->anon_username)) {
            $user->set_anonymous($this->anonymous);
            return true;
        }
        return false;
    }

    /** @param PsetView $info
     * @return string */
    private function unparse_hashless_key($info) {
        return "~{$info->user->username}/{$info->pset->urlkey}";
    }

    /** @param PsetView $info
     * @param ?string $hash
     * @return string */
    private function unparse_key($info, $hash = null) {
        $hash = $hash ?? $info->hash() ?? "none";
        return "~{$info->user->username}/{$info->pset->urlkey}/{$hash}";
    }

    /** @return \Generator<?string> */
    function relevant_commits(PsetView $info, $bhashes) {
        if ($this->pset->gitless_grades) {
            yield null;
            return;
        }
        if (!$this->all && !$this->commitq) {
            $ghash = $info->grading_bhash();
            $bhashes = $ghash ? [$ghash] : [$bhashes[0]];
        }
        foreach ($bhashes as $bhash) {
            $hash = bin2hex($bhash);
            if (!$info->set_hash($hash)) {
                if ($this->verbose) {
                    fwrite(STDERR, $this->unparse_key($info, $hash) . ": Commit not found\n");
                }
                continue;
            }
            if ($this->commitq && !$info->test($this->commitq)) {
                if ($this->verbose) {
                    fwrite(STDERR, $this->unparse_key($info, $hash) . ": Commit does not match\n");
                }
                continue;
            }
            yield $hash;
            if (!$this->all) {
                return;
            }
        }
    }

    private function add_row(CsvGenerator $csv, PsetView $info, $hash) {
        $u = $info->user;
        if ($this->anonymous) {
            $row = ["anon_username" => $u->anon_username];
        } else {
            $row = [
                "first" => $u->firstName,
                "last" => $u->lastName,
                "email" => $u->email,
                "id" => $u->huid
            ];
        }
        if (!$this->pset->gitless_grades) {
            $row["hash"] = $hash;
            $row["timestamp"] = $info->commit()->commitat;
            $row["grading"] = $info->is_grading_commit() ? "yes" : "";
        }
        if ($this->history) {
            $row["modification_time"] = $info->student_timestamp();
        }
        foreach ($info->visible_grades(VF_TF) as $ge) {
            if (!in_array($ge, $this->ge, true)) {
                continue;
            }
            $row[$ge->key] = $info->grade_value($ge);
        }
        $csv->add_row($row);
    }

    /** @return int */
    function run() {
        // list all possible commits
        $repo_bhashes = [];
        if (!$this->pset->gitless_grades) {
            $result = $this->conf->qe("select repoid, bhash from CommitNotes where pset=? order by repoid asc, commitat desc", $this->pset->id);
            while (($row = $result->fetch_row())) {
                $repo_bhashes[(int) $row[0]][] = $row[1];
            }
            $result->close();
        }

        if (empty($this->ge)) {
            $this->ge = iterator_to_array($this->pset->grades());
        }

        if ($this->anonymous) {
            $header = ["anon_username"];
        } else {
            $header = ["first", "last", "email", "id"];
        }
        if (!$this->pset->gitless_grades) {
            $header[] = "hash";
            $header[] = "timestamp";
            $header[] = "grading";
        }
        if ($this->history) {
            $header[] = "modification_time";
        }
        foreach ($this->ge as $ge) {
            $header[] = $ge->key;
        }

        $csv = (new CsvGenerator)->set_stream(STDOUT)->select($header);

        $viewer = $this->conf->site_contact();
        $sset = new StudentSet($viewer, $this->sset_flags, [$this, "test_user"]);
        $sset->set_pset($this->pset);

        foreach ($sset as $info) {
            $bhashes = $info->repo ? $repo_bhashes[$info->repo->repoid] ?? [] : [];
            if (!$this->pset->gitless_grades && empty($bhashes)) {
                continue;
            }
            foreach ($this->relevant_commits($info, $bhashes) as $hash) {
                if ($this->history) {
                    $this->add_row($csv, $info, $hash);
                    $snv1 = $info->answer_version();
                    foreach ($info->answer_versions() as $snv) {
                        if ($snv !== $snv1) {
                            $info->set_answer_version($snv);
                            $this->add_row($csv, $info, $hash);
                        }
                    }
                } else {
                    $this->add_row($csv, $info, $hash);
                }
            }
        }

        $csv->flush();
        return 0;
    }

    /** @return GradeReport_Batch */
    static function make_args(Conf $conf, $argv) {
        $arg = (new Getopt)->long(
            "p:,pset: Problem set",
            "u[]+,user[]+ Match these users",
            "all,a Report all commits",
            "commit-query:,cq:,commitq: Use commits matching this search",
            "g[]+,grade[]+ Include these grades",
            "history Report all versions",
            "anonymous,anon Force anonymous output",
            "no-anonymous,nonanonymous,no-anon,nonanon,open Force non-anonymous output",
            "q,quiet",
            "V,verbose",
            "help"
        )->helpopt("help")
         ->description("Usage: php batch/gradereport.php -p PSET [-u USERS...] [--cq C] [--anon|--no-anon]")
         ->otheropt(false)
         ->parse($argv);

        $pset_arg = $arg["p"] ?? "";
        $pset = $conf->pset_by_key($pset_arg);
        if (!$pset) {
            $pset_keys = array_values(array_map(function ($p) { return $p->key; }, $conf->psets()));
            throw (new CommandLineException($pset_arg === "" ? "`--pset` required" : "Pset `{$pset_arg}` not found"))->add_context("(Options are " . join(", ", $pset_keys) . ".)");
        }
        $self = new GradeReport_Batch($pset, $arg["u"] ?? []);
        $self->quiet = isset($arg["q"]);
        $self->verbose = isset($arg["V"]);
        $self->all = isset($arg["all"]);
        $self->history = isset($arg["history"]);
        if (isset($arg["anonymous"]) && isset($arg["no-anonymous"])) {
            throw new CommandLineException("`--anonymous` and `--no-anonymous` conflict");
        } else if (isset($arg["anonymous"])) {
            $self->anonymous = true;
        } else if (isset($arg["no-anonymous"])) {
            $self->anonymous = false;
        }
        if ($self->history && !$pset->grades_history) {
            throw new CommandLineException("Pset `{$pset->key}` does not support `--history`");
        }
        if (isset($arg["commit-query"])) {
            $self->commitq = PsetView::parse_commit_query($arg["commit-query"]);
        }
        foreach ($arg["g"] ?? [] as $gradename) {
            if (!($ge = $pset->gradelike_by_key($gradename))) {
                throw new CommandLineException("Grade `{$gradename}` not found in pset `{$pset->key}`");
            }
            $self->ge[] = $ge;
        }
        return $self;
    }
}

if (realpath($_SERVER["PHP_SELF"]) === __FILE__) {
    exit(GradeReport_Batch::make_args(Conf::$main, $argv)->run());
}
