<?php
// gradecsvimport.php -- Peteramati helper for importing grades from CSV
// Peteramati is Copyright (c) 2013-2026 Eddie Kohler
// See LICENSE for open-source distribution terms

class GradeCsvImport {
    /** @var Conf
     * @readonly */
    public $conf;
    /** @var Pset
     * @readonly */
    public $pset;
    /** @var bool
     * @readonly */
    public $autogrades;

    /** Columns that identify a user, in order of preference. */
    const USER_COLUMNS = ["email", "github_username", "huid", "id", "username", "user", "name", "first", "last"];

    /** Header adjustments accepted by `adjust_csv`. */
    const ADJUSTMENTS = ["auto", "none", "gradescope1"];

    /** Gradescope score export columns, mapped to import columns. */
    const GRADESCOPE1_COLUMNS = [
        "First Name" => "first", "Last Name" => "last", "SID" => "id",
        "Email" => "email", "Sections" => "", "Total Score" => "",
        "Max Points" => "", "Status" => "", "Submission ID" => "",
        "Submission Time" => "", "Lateness (H:M:S)" => "",
        "View Count" => "", "Submission Count" => ""
    ];

    /** Gradescope score export question column, like `1.2: TITLE (2.0 pts)`. */
    const GRADESCOPE1_QUESTION_REGEX = '/\A(\d+)\.(\d+): .* \([\d.]+ pts\)\z/';

    /** @param bool $autogrades */
    function __construct(Pset $pset, $autogrades) {
        $this->conf = $pset->conf;
        $this->pset = $pset;
        $this->autogrades = $autogrades;
    }

    /** Return the adjustment appropriate for `$header`, if any.
     * @param list<string> $header
     * @return ?string */
    static function detect_adjustment($header) {
        if (in_array("Submission Count", $header, true)
            && !empty(preg_grep(self::GRADESCOPE1_QUESTION_REGEX, $header))) {
            return "gradescope1";
        }
        return null;
    }

    /** Map a Gradescope score export header to import columns. Question
     * columns like `1.2: TITLE (2.0 pts)` become grade keys like `q1bg`;
     * subquestions past 26 are left alone.
     * @param list<string> $header
     * @return list<string> */
    static private function adjust_header_gradescope1($header) {
        $nh = [];
        foreach ($header as $h) {
            if (isset(self::GRADESCOPE1_COLUMNS[$h])) {
                $nh[] = self::GRADESCOPE1_COLUMNS[$h];
            } else if (preg_match(self::GRADESCOPE1_QUESTION_REGEX, $h, $m)
                       && ($sub = intval($m[2])) >= 1
                       && $sub <= 26) {
                $nh[] = "q{$m[1]}" . chr(ord("a") + $sub - 1) . "g";
            } else {
                $nh[] = $h;
            }
        }
        return $nh;
    }

    /** Adjust `$csv`’s header according to `$adjustment`, which is one of
     * `ADJUSTMENTS`. `auto` applies the adjustment appropriate for the
     * header, if any. Return the adjustment applied, or `null`.
     * @param string $adjustment
     * @return ?string */
    static function adjust_csv(CsvParser $csv, $adjustment = "auto") {
        assert(in_array($adjustment, self::ADJUSTMENTS, true));
        if ($adjustment === "auto") {
            $adjustment = self::detect_adjustment($csv->header());
        }
        if ($adjustment !== "gradescope1") {
            return null;
        }
        $csv->set_header(self::adjust_header_gradescope1($csv->header()));
        return $adjustment;
    }

    /** @param list<string> $header
     * @return list<string> */
    function unknown_columns($header) {
        $unknown = [];
        foreach ($header as $h) {
            if ($h !== ""
                && $h !== "timestamp"
                && !in_array($h, self::USER_COLUMNS, true)
                && !$this->pset->gradelike_by_key($h)) {
                $unknown[] = $h;
            }
        }
        return $unknown;
    }

    /** @param list<string> $header
     * @return bool */
    static function has_user_column($header) {
        return !empty(array_intersect($header, self::USER_COLUMNS));
    }

    /** Return the user identified by `$row`, the identifying text, and
     * any warnings. The text is `""` if the row identifies no one.
     * @param CsvRow|array<string,string> $row
     * @return array{?Contact,string,list<string>} */
    function find_user($row) {
        if (($who = $row["email"] ?? "") !== "" && $who !== "-") {
            return [$this->conf->user_by_email($who), $who, []];
        } else if (($who = $row["github_username"] ?? "") !== "" && $who !== "-") {
            $w = [];
            if (preg_match('/\A\[?anon\d+\]?\z/', $who)) {
                $w[] = "`github_username` {$who} looks like an anonymous username";
            }
            return [$this->conf->user_by_whatever($who, Conf::USERNAME_GITHUB), $who, $w];
        } else if ((($who = $row["huid"] ?? "") !== "" && $who !== "-")
                   || (($who = $row["id"] ?? "") !== "" && $who !== "-")) {
            // `id` is the HUID, as in `report.php` exports
            return [$this->conf->user_by_whatever($who, Conf::USERNAME_HUID), $who, []];
        } else if ((($who = $row["username"] ?? "") !== "" && $who !== "-")
                   || (($who = $row["user"] ?? "") !== "" && $who !== "-")) {
            // `[anonNNN]` and `anonNNN` match anonymous usernames
            return [$this->conf->user_by_whatever($who, Conf::USERNAME_USERNAME), $who, []];
        } else if (($who = $row["name"] ?? "") !== ""
                   || ($who = trim(($row["first"] ?? "") . " " . ($row["last"] ?? ""))) !== "") {
            if (($row["name"] ?? "") === "" && ($row["last"] ?? "") !== "") {
                $first = trim($row["first"] ?? "");
                $last = trim($row["last"]);
            } else {
                list($first, $last) = Text::split_name($who);
            }
            $user = $this->conf->user_by_query("firstName like '?s%' and lastName=?", [$first, $last]);
            if ($user
                && $user->firstName != $first
                && !str_starts_with($user->firstName, "{$first} ")) {
                $user = null;
            }
            return [$user, $who, []];
        }
        return [null, "", []];
    }

    /** Return the grade-notes update for `$row`, and any errors.
     * Grade columns are named by grade key. An empty cell clears that grade.
     * @param CsvRow|array<string,string> $row
     * @return array{array<string,mixed>,list<string>} */
    function row_updates($row) {
        $grades = (object) [];
        $errors = [];
        foreach ($this->pset->grades() as $ge) {
            if (!isset($row[$ge->key])) {
                continue;
            }
            $v = $ge->parse_value($row[$ge->key], !$this->autogrades);
            if ($v instanceof GradeError) {
                $errors[] = "{$ge->key}: {$v->message}";
            } else {
                $grades->{$ge->key} = $v === false ? null : $v;
            }
        }
        $updates = [];
        if (!empty(get_object_vars($grades))) {
            $updates[$this->autogrades ? "autogrades" : "grades"] = $grades;
        }
        if (isset($row["timestamp"]) && is_numeric($row["timestamp"])) {
            $timestamp = intval($row["timestamp"]);
            if ($timestamp >= 1400000000) {
                $updates["timestamp"] = $timestamp;
            } else if ($timestamp <= 0) {
                $updates["timestamp"] = null;
            }
        }
        return [$updates, $errors];
    }

    /** Apply `$row`’s grades to `$info`’s current commit. Return any errors;
     * valid grades are applied even if other cells have errors.
     * @param CsvRow|array<string,string> $row
     * @return list<string> */
    function apply(PsetView $info, $row) {
        if ($info->is_handout_commit()
            && !$info->pset->gitless_grades) {
            return ["this is a handout commit"];
        }
        list($updates, $errors) = $this->row_updates($row);
        if (!empty($updates)) {
            $info->update_grade_notes($updates);
        }
        return $errors;
    }
}
