<?php
// hidelines.php -- Peteramati helper class for redacting diff lines
// Peteramati is Copyright (c) 2026 Eddie Kohler
// See LICENSE for open-source distribution terms

class HideLines {
    /** @var array<string,list<array{1|2,int,int}>> */
    private $ranges = [];
    /** @var array<string,list<array{1|2,int,int}>> */
    private $shown = [];
    /** @var array<string,array{array<int,true>,array<string,true>}> */
    private $covered = [];

    /** Parse hidden line ranges `$hide` and revealed line ranges `$show`.
     * Hidden ranges are expanded into the diff and redacted, except for lines
     * also covered by `$show`.
     * @param ?string $hide
     * @param ?string $show
     * @return ?HideLines */
    static function parse($hide, $show = null) {
        $ranges = self::parse_ranges($hide);
        if (empty($ranges)) {
            return null;
        }
        $hl = new HideLines;
        $hl->ranges = $ranges;
        $hl->shown = self::parse_ranges($show);
        return $hl;
    }

    /** Parse a list of line ranges separated by commas or whitespace.
     * Each range has the form `L[ab]N`, `L[ab]N-M`, `L[ab]NF<file>`, or
     * `L[ab]N-MF<file>`, where `<file>` is encoded as in a diff line anchor.
     * A range without `F<file>` applies to the previous range’s file.
     * @param ?string $s
     * @return array<string,list<array{1|2,int,int}>> */
    static private function parse_ranges($s) {
        $ranges = [];
        $file = null;
        foreach (preg_split('/[\s,]+/', trim($s ?? "")) as $w) {
            if (!preg_match('/\AL([ab])(\d+)(?:-(\d+))?(?:F(.+))?\z/', $w, $m)) {
                continue;
            }
            if (isset($m[4]) && $m[4] !== "") {
                $file = html_id_decode($m[4]);
            }
            $lo = intval($m[2]);
            $hi = isset($m[3]) && $m[3] !== "" ? intval($m[3]) : $lo;
            if ($file === null || $lo <= 0 || $lo > $hi) {
                continue;
            }
            $ranges[$file][] = [$m[1] === "a" ? 1 : 2, $lo, $hi];
        }
        return $ranges;
    }

    /** Expand diffs to include every hidden range.
     * @param array<string,DiffInfo> $diff */
    function expand_diff($diff) {
        foreach ($this->ranges as $file => $rs) {
            $di = $diff[$file] ?? null;
            if (!$di
                || !$di->loaded()
                || $di->file_inserted()
                || $di->file_deleted()) {
                continue;
            }
            foreach ($rs as $r) {
                $hi = $r[2];
                if (($eof = $di->eof_line($r[0])) !== null) {
                    $hi = min($hi, $eof);
                }
                if ($r[1] <= $hi) {
                    $di->expand_line($r[0], $r[1], $hi + 1);
                }
            }
            unset($this->covered[$file]);
        }
    }

    /** @return array{array<int,true>,array<string,true>} */
    private function covered(DiffInfo $di) {
        $file = $di->filename;
        if (!isset($this->covered[$file])) {
            $entries = $lineids = [];
            if (isset($this->ranges[$file])) {
                $entries = $di->covered_entries($this->ranges[$file]);
                if (isset($this->shown[$file])) {
                    $entries = array_diff_key($entries, $di->covered_entries($this->shown[$file]));
                }
                foreach ($entries as $i => $_) {
                    $e = $di->entry($i);
                    if ($e[1] !== null) {
                        $lineids["a{$e[1]}"] = true;
                    }
                    if ($e[2] !== null) {
                        $lineids["b{$e[2]}"] = true;
                    }
                }
            }
            $this->covered[$file] = [$entries, $lineids];
        }
        return $this->covered[$file];
    }

    /** @param int $i
     * @return bool */
    function hides_entry(DiffInfo $di, $i) {
        return isset($this->covered($di)[0][$i]);
    }

    /** @param array<string,DiffInfo> $diff
     * @return bool */
    function hides_note(LineNote $note, $diff) {
        if (($di = $diff[$note->file] ?? null)) {
            return isset($this->covered($di)[1][$note->lineid]);
        }
        return self::ranges_contain($this->ranges[$note->file] ?? [], $note->lineid)
            && !self::ranges_contain($this->shown[$note->file] ?? [], $note->lineid);
    }

    /** @param list<array{1|2,int,int}> $ranges
     * @param string $lineid
     * @return bool */
    static private function ranges_contain($ranges, $lineid) {
        $off = $lineid[0] === "a" ? 1 : 2;
        $ln = (int) substr($lineid, 1);
        foreach ($ranges as $r) {
            if ($r[0] === $off && $ln >= $r[1] && $ln <= $r[2]) {
                return true;
            }
        }
        return false;
    }

    /** Return a stand-in for a hidden line: a few “words” of light shade
     * characters, with lengths chosen pseudorandomly from `$seed`.
     * @param string $seed
     * @return string */
    static function redacted_text($seed) {
        $h = crc32($seed);
        $next = function ($n) use (&$h) {
            $h = ($h * 1103515245 + 12345) & 0x7FFFFFFF;
            return ($h >> 8) % $n;
        };
        $t = str_repeat(" ", 4 * $next(3));
        $nwords = 1 + $next(5);
        for ($i = 0; $i !== $nwords; ++$i) {
            $t .= ($i ? " " : "") . str_repeat("░", 2 + $next(9));
        }
        return $t;
    }
}
