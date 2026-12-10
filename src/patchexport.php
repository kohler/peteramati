<?php
// patchexport.php -- Peteramati export of diffs with inline line notes
// HotCRP and Peteramati are Copyright (c) 2006-2026 Eddie Kohler and others
// See LICENSE for open-source distribution terms

class PatchExport {
    /** @var Conf
     * @readonly */
    public $conf;
    /** @var Pset
     * @readonly */
    public $pset;

    /** Files rendered by the last `render()`, relative to the pset directory.
     * @var list<string> */
    public $diff_files = [];
    /** Collapsed files omitted by the last `render()`.
     * @var list<string> */
    public $collapsed_files = [];
    /** Nonempty line notes from the last `render()`, as `note_json()`.
     * @var list<array<string,mixed>> */
    public $notes = [];

    /** @var array<int,string> */
    private $user_names = [];

    function __construct(Pset $pset) {
        $this->conf = $pset->conf;
        $this->pset = $pset;
    }

    /** @param int $cid
     * @return ?string */
    function user_name($cid) {
        if ($cid <= 0) {
            return null;
        }
        if (!isset($this->user_names[$cid])) {
            $u = $this->conf->user_by_id($cid);
            $name = $u ? trim("{$u->firstName} {$u->lastName}") : "";
            $this->user_names[$cid] = $name !== "" ? $name : ($u ? $u->email : "[user{$cid}]");
        }
        return $this->user_names[$cid];
    }

    /** @param string $file
     * @return string */
    function relative_file($file) {
        $ds = $this->pset->directory_slash;
        return $ds !== "" && str_starts_with($file, $ds) ? substr($file, strlen($ds)) : $file;
    }

    /** @return array<string,mixed> */
    function note_json(LineNote $note) {
        $authors = [];
        foreach ($note->users as $cid) {
            $authors[] = $this->user_name($cid);
        }
        return [
            "file" => $this->relative_file($note->file),
            "lineid" => $note->lineid,
            "side" => $note->lineid[0] === "a" ? "handout" : "student",
            "line" => (int) substr($note->lineid, 1),
            "iscomment" => (bool) $note->iscomment,
            "authors" => $authors,
            "text" => Ftext::parse($note->ftext)[1]
        ];
    }

    /** @param array<string,mixed> $nj
     * @return string */
    static function render_note($nj) {
        $hdr = "!!! NOTE {$nj["lineid"]}";
        if (!empty($nj["authors"])) {
            $hdr .= " [" . join(", ", $nj["authors"]) . "]";
        }
        $out = [];
        foreach (explode("\n", rtrim($nj["text"])) as $i => $line) {
            $out[] = ($i === 0 ? "{$hdr}: " : "!!!   ") . $line;
        }
        return join("\n", $out) . "\n";
    }

    /** Render one file's diff, placing notes after the lines they annotate.
     * @param array<string,LineNote> $notes
     * @param array<string,true> &$placed
     * @return string */
    function render_diff(DiffInfo $di, $notes, &$placed) {
        $f = $this->relative_file($di->filename);
        $hunks = [];
        $hi = -1;
        foreach ($di as $e) {
            $isline = $e[0] === " " || $e[0] === "-" || $e[0] === "+";
            if ($e[0] === "@" || ($hi < 0 && $isline)) {
                $hunks[] = [];
                ++$hi;
            }
            if ($isline) {
                $hunks[$hi][] = $e;
            }
        }

        $out = "diff {$f}\n--- a/{$f}\n+++ b/{$f}\n";
        foreach ($hunks as $h) {
            if (empty($h)) {
                continue;
            }
            $na = $nb = 0;
            foreach ($h as $e) {
                $na += $e[0] !== "+" ? 1 : 0;
                $nb += $e[0] !== "-" ? 1 : 0;
            }
            $out .= "@@ -{$h[0][1]},{$na} +{$h[0][2]},{$nb} @@\n";
            foreach ($h as $e) {
                $out .= $e[0] . $e[3] . "\n";
                $lineids = [];
                if ($e[0] !== "+") {
                    $lineids[] = "a{$e[1]}";
                }
                if ($e[0] !== "-") {
                    $lineids[] = "b{$e[2]}";
                }
                foreach ($lineids as $lid) {
                    if (($note = $notes[$lid] ?? null) && !isset($placed[$lid])) {
                        $out .= self::render_note($this->note_json($note));
                        $placed[$lid] = true;
                    }
                }
            }
        }
        return $out;
    }

    /** Render `$diff` as a patch with line notes inline. Notes on lines the
     * diff doesn't show are listed at the end. Sets `diff_files`,
     * `collapsed_files`, and `notes`.
     * @param array<string,DiffInfo> $diff
     * @return string */
    function render($diff, LineNotesOrder $lnorder) {
        $this->diff_files = $this->collapsed_files = $this->notes = [];
        $patch = "";
        $placed = [];
        foreach ($diff as $fn => $di) {
            if ($di->fileless()) {
                continue;
            } else if (!$di->loaded()) {
                $this->collapsed_files[] = $this->relative_file($fn);
                continue;
            }
            $fplaced = [];
            $patch .= $this->render_diff($di, $lnorder->file($fn), $fplaced);
            foreach ($fplaced as $lid => $x) {
                $placed["{$fn}\0{$lid}"] = true;
            }
            $this->diff_files[] = $this->relative_file($fn);
        }

        $unplaced = [];
        foreach ($lnorder->fileorder() as $fn => $x) {
            foreach ($lnorder->file($fn) as $lid => $note) {
                if ($note->is_empty()) {
                    continue;
                }
                $nj = $this->note_json($note);
                $this->notes[] = $nj;
                if (!isset($placed["{$fn}\0{$lid}"])) {
                    $unplaced[] = $nj;
                }
            }
        }
        if (!empty($unplaced)) {
            $patch .= "\n!!! NOTES NOT SHOWN ABOVE\n";
            foreach ($unplaced as $nj) {
                $patch .= "!!! {$nj["file"]}:\n" . self::render_note($nj);
            }
        }
        return $patch;
    }
}
