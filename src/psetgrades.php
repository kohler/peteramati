<?php
// psetgrades.php -- HotCRP helper class for computing pset grades
// Peteramati is Copyright (c) 2006-2024 Eddie Kohler
// See LICENSE for open-source distribution terms

class PsetGrades {
    /** @param Pset $pset
     * @return array{null|int|float,null|int|float} */
    static function total($notesj, $pset) {
        if (!$pset->grades()) {
            return [null, null];
        }

        $total = $noextra = null;
        $g = $notesj->grades ?? null;
        $ag = $notesj->autogrades ?? null;
        foreach ($pset->grades() as $ge) {
            if ($ge->no_total) {
                continue;
            }
            $key = $ge->key;
            $gv = null;
            if ($g && isset($g->$key)) {
                $gv = $g->$key;
            } else if ($ag && isset($ag->$key)) {
                $gv = $ag->$key;
            }
            if ($gv === null) {
                continue;
            }
            $total = ($total ?? 0) + $gv;
            if (!$ge->is_extra) {
                $noextra = ($noextra ?? 0) + $gv;
            }
        }

        return [$total, $noextra];
    }
}
