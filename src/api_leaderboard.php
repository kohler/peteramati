<?php
// api_leaderboard.php -- Peteramati API for leaderboards
// Peteramati is Copyright (c) 2006-2026 Eddie Kohler and others
// See LICENSE for open-source distribution terms

class Leaderboard_API {
    static function run(Contact $user, Qrequest $qreq, APIData $api) {
        $pset = $api->pset;
        if ($user->is_empty()) {
            return ["error" => "Permission error"];
        } else if (!$pset->has_leaderboard()) {
            return ["error" => "Pset has no leaderboard"];
        } else if (!$user->can_view_leaderboard($pset)) {
            return ["error" => "Permission error"];
        }
        $lb = new Leaderboard($pset, $user);
        // `u` and `commit` select the page's user and commit
        if (isset($qreq->u) || isset($qreq->commit)) {
            $commit = $api->hash ? $api->conf->check_api_hash($api->hash, $api) : null;
            $lb->set_focus($api->user, $commit ? $commit->hash : null);
        }
        $etag = $lb->etag();
        // always revalidate; the ETag makes that cheap
        Navigation::header("Cache-Control: private,no-cache");
        Navigation::header("ETag: {$etag}");
        if (($_SERVER["HTTP_IF_NONE_MATCH"] ?? null) === $etag) {
            Navigation::complete(304);
        }
        return $lb->json();
    }
}
