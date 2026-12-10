<?php
// psetmarkdown.php -- Peteramati Markdown summary of a student's grades
// HotCRP and Peteramati are Copyright (c) 2006-2026 Eddie Kohler and others
// See LICENSE for open-source distribution terms

/** Render a student's grades and leaderboard standings as Markdown: a
 * `# Grades` section, then one section per leaderboard, each a bullet list. */
class PsetMarkdown {
    /** @var Pset
     * @readonly */
    public $pset;
    /** @var ?Leaderboard */
    private $lb;

    function __construct(Pset $pset, Contact $viewer) {
        $this->pset = $pset;
        if ($pset->has_leaderboard()) {
            $this->lb = new Leaderboard($pset, $viewer);
        }
    }

    /** @return string */
    function render(PsetView $info) {
        $out = $this->render_grades($info);
        foreach ($this->pset->leaderboards as $lbc) {
            $out .= $this->render_leaderboard($info, $lbc);
        }
        return $out;
    }

    /** @return string */
    private function render_grades(PsetView $info) {
        $lines = [];
        if (($total = $info->visible_total()) !== null) {
            $max = $info->grade_max_total();
            $lines[] = "- Total: " . self::unparse_number($total)
                . ($max ? " / " . self::unparse_number($max) : "");
        }
        $has_late_hours = false;
        $indent = "";
        foreach ($info->visible_grades(VF_TF) as $ge) {
            if ($ge->type === "section") {
                $lines[] = "- **" . $ge->text_title() . "**";
                $indent = "  ";
                continue;
            }
            $has_late_hours = $has_late_hours || $ge->gtype === GradeEntry::GTYPE_LATE_HOURS;
            $lines[] = self::bullet($indent, $ge->text_title() . " (`{$ge->key}`)",
                                    self::unparse_grade($ge, $info->grade_value($ge)));
        }
        if (!$has_late_hours && ($lh = $info->late_hours())) {
            array_splice($lines, $total !== null ? 1 : 0, 0, ["- Late hours: {$lh}"]);
        }
        if (empty($lines)) {
            $lines[] = "- (no grades)";
        }
        return "# Grades\n\n" . join("\n", $lines) . "\n";
    }

    /** @return string */
    private function render_leaderboard(PsetView $info, LeaderboardConfig $lbc) {
        if ($lbc->disabled
            || !$this->lb
            || empty(($ms = $this->lb->leaderboard_metrics($lbc)))) {
            return "";
        }
        $cid = $info->user->contactId;
        $lines = [];
        $pm = $ms[0];
        if (($re = $this->lb->ranked_entries($pm->key)[$cid] ?? null)) {
            $n = count($this->lb->ranked_entries($pm->key));
            $lines[] = "- Overall position: {$re[0]} of {$n}";
        } else {
            $lines[] = "- Overall position: not ranked";
        }
        foreach ($ms as $m) {
            $res = $this->lb->ranked_entries($m->key);
            $label = $m->title . " (`{$m->key}`)";
            if (($re = $res[$cid] ?? null)) {
                $v = $m->unparse_value($re[1]->value) . ($m->unit !== null ? " {$m->unit}" : "");
                $lines[] = "- {$label}: {$v} (rank {$re[0]} of " . count($res) . ")";
            } else {
                $lines[] = "- {$label}: (none)";
            }
        }
        return "\n# " . $lbc->text_title() . "\n\n" . join("\n", $lines) . "\n";
    }

    /** Format a bullet; multiline values go in an indented fenced block.
     * @param string $indent
     * @param string $label
     * @param string $value
     * @return string */
    static private function bullet($indent, $label, $value) {
        if (strpos($value, "\n") === false) {
            return "{$indent}- {$label}: {$value}";
        }
        $fence = "```";
        while (strpos($value, $fence) !== false) {
            $fence .= "`";
        }
        $body = "";
        foreach (explode("\n", rtrim($value, "\n")) as $l) {
            $body .= $l === "" ? "\n" : "{$indent}  {$l}\n";
        }
        return "{$indent}- {$label}:\n\n{$indent}  {$fence}\n{$body}{$indent}  {$fence}\n";
    }

    /** @param null|int|float|string $v
     * @return string */
    static private function unparse_grade(GradeEntry $ge, $v) {
        if ($v === null || $v === false || $v === "") {
            return "(none)";
        } else if (!$ge->type_numeric || is_string($v)) {
            $u = $ge->type_numeric ? $v : $ge->unparse_value($v);
            return str_replace("\r\n", "\n", (string) $u);
        } else if ($ge->vtype === GradeEntry::VTTIME) {
            return date("Y-m-d H:i:s T", (int) $v);
        } else if ($ge->vtype === GradeEntry::VTDURATION) {
            return self::unparse_duration((float) $v);
        }
        $u = $ge->unparse_value($v);
        $s = is_string($u) ? $u : self::unparse_number($u);
        if ($ge->max && $ge->vtype !== GradeEntry::VTLETTER) {
            $s .= " / " . self::unparse_number($ge->max);
        }
        return $s;
    }

    /** @param int|float $v
     * @return string */
    static private function unparse_number($v) {
        if (is_int($v) || (floor($v) == $v && abs($v) < 1e15)) {
            return sprintf("%.0f", $v);
        }
        return (string) round($v, 4);
    }

    /** @param float $s
     * @return string */
    static private function unparse_duration($s) {
        $t = [];
        $neg = $s < 0;
        $s = abs($s);
        foreach (["d" => 86400, "h" => 3600, "m" => 60] as $u => $n) {
            if ($s >= $n) {
                $t[] = floor($s / $n) . $u;
                $s = fmod($s, $n);
            }
        }
        if ($s > 0 || empty($t)) {
            $t[] = self::unparse_number($s) . "s";
        }
        return ($neg ? "-" : "") . join(" ", $t);
    }
}
