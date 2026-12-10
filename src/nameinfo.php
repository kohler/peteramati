<?php
// nameinfo.php -- Peteramati name formatting helpers
// HotCRP and Peteramati are Copyright (c) 2006-2026 Eddie Kohler and others
// See LICENSE for open-source distribution terms

// Formerly part of `Text` in lib/text.php; kept here so lib/text.php can
// track HotCRP unchanged.

class NameInfo {
    public $firstName;
    public $lastName;
    public $affiliation;
    public $email;
    public $name;
    public $unaccentedName;
    public $middleName;
    public $withMiddle;
    public $lastFirst;
    public $nameAmbiguous;

    static private $argkeys = ["firstName", "lastName", "email",
                               "withMiddle", "middleName", "lastFirst",
                               "nameAmbiguous", "name"];
    static private $defaults = ["firstName" => "",
                                "lastName" => "",
                                "email" => "",
                                "withMiddle" => false,
                                "middleName" => null,
                                "lastFirst" => false,
                                "nameAmbiguous" => false,
                                "name" => null,
                                "affiliation" => null];
    static private $mapkeys = ["firstName" => "firstName",
                               "first" => "firstName",
                               "lastName" => "lastName",
                               "last" => "lastName",
                               "givenName" => "firstName",
                               "given" => "firstName",
                               "familyName" => "lastName",
                               "family" => "lastName",
                               "email" => "email",
                               "withMiddle" => "withMiddle",
                               "middleName" => "middleName",
                               "middle" => "middleName",
                               "lastFirst" => "lastFirst",
                               "nameAmbiguous" => "nameAmbiguous",
                               "name" => "name",
                               "fullName" => "name",
                               "affiliation" => "affiliation"];
    static private $boolkeys = ["lastFirst" => true,
                                "nameAmbiguous" => true,
                                "withMiddle" => true];

    /** @param list<mixed> $args
     * @return NameInfo */
    static function analyze_name_args($args) {
        $ret = new NameInfo;
        // collect arguments
        $delta = 0;
        if (count($args) == 1 && is_string($args[0])) {
            $args = Text::split_name($args[0], true);
        }
        foreach ($args as $i => $v) {
            if (is_string($v) || is_bool($v)) {
                if ($i + $delta < 4) {
                    $k = self::$argkeys[$i + $delta];
                    if (!isset($ret->$k)) {
                        $ret->$k = $v;
                    }
                }
            } else if (is_array($v) && isset($v[0])) {
                for ($j = 0; $j < 3 && $j < count($v); ++$j) {
                    $k = self::$argkeys[$j];
                    if (!isset($ret->$k)) {
                        $ret->$k = $v[$j];
                    }
                }
            } else if (is_array($v)) {
                foreach ($v as $k => $x) {
                    if (($mk = self::$mapkeys[$k] ?? null)
                        && !isset($ret->$mk)) {
                        $ret->$mk = $x;
                    }
                }
                $delta = 3;
            } else if (is_object($v)) {
                foreach (self::$mapkeys as $k => $mk) {
                    if (!isset($ret->$mk)
                        && isset($v->$k)
                        && (isset(self::$boolkeys[$mk])
                            ? is_bool($v->$k)
                            : is_string($v->$k))) {
                        $ret->$mk = $v->$k;
                    }
                }
            }
        }
        foreach (self::$defaults as $k => $v) {
            if (!isset($ret->$k)) {
                $ret->$k = $v;
            }
        }
        if ($ret->name && $ret->firstName === "" && $ret->lastName === "") {
            list($ret->firstName, $ret->lastName) = Text::split_name($ret->name);
        }
        if ($ret->withMiddle && $ret->middleName) {
            $m = trim($ret->middleName);
            if ($m) {
                $ret->firstName = ($ret->firstName ?? "") . " " . $m;
            }
        }
        if ($ret->lastFirst && ($m = Text::analyze_von($ret->lastName))) {
            $ret->firstName = trim($ret->firstName . " " . $m[0]);
            $ret->lastName = $m[1];
        }
        if ($ret->lastName === "" || $ret->firstName === "") {
            $ret->name = $ret->firstName . $ret->lastName;
        } else if ($ret->lastFirst ?? false) {
            $ret->name = $ret->lastName . ", " . $ret->firstName;
        } else {
            $ret->name = $ret->firstName . " " . $ret->lastName;
        }
        if ($ret->lastName === "" || $ret->firstName === "") {
            $x = $ret->firstName . $ret->lastName;
        } else {
            $x = $ret->firstName . " " . $ret->lastName;
        }
        if (preg_match('/[\x80-\xFF]/', $x)) {
            $x = UnicodeHelper::deaccent($x);
        }
        $ret->unaccentedName = $x;
        return $ret;
    }

    /** @return NameInfo */
    static function analyze_name(/* ... */) {
        return self::analyze_name_args(func_get_args());
    }

    /** @return string */
    static function unaccented_name(/* ... */) {
        return self::analyze_name_args(func_get_args())->unaccentedName;
    }

    /** @return string */
    static function user_html(/* ... */) {
        $r = self::analyze_name_args(func_get_args());
        $e = htmlspecialchars($r->email);
        if ($e && strpos($e, "@") !== false) {
            $e = "&lt;<a class=\"maillink\" href=\"mailto:{$e}\">{$e}</a>&gt;";
        } else if ($e) {
            $e = "&lt;{$e}&gt;";
        }
        if ($r->name) {
            return htmlspecialchars($r->name) . ($e ? " " . $e : "");
        }
        return $e ? : "[No name]";
    }

    /** @return string */
    static function user_html_nolink(/* ... */) {
        $r = self::analyze_name_args(func_get_args());
        if (($e = $r->email) !== "") {
            $e = "&lt;" . htmlspecialchars($e) . "&gt;";
        }
        if ($r->name) {
            return htmlspecialchars($r->name) . ($e ? " " . $e : "");
        }
        return $e ? : "[No name]";
    }

    /** @return string */
    static function name_text(/* ... */) {
        $r = self::analyze_name_args(func_get_args());
        if ($r->nameAmbiguous && $r->name && $r->email) {
            return "{$r->name} <{$r->email}>";
        }
        return $r->name ? : $r->email;
    }

    /** @return string */
    static function name_html(/* ... */) {
        return htmlspecialchars(self::name_text(...func_get_args()));
    }

    /** @return string */
    static function user_email_to(/* ... */) {
        $r = self::analyze_name_args(func_get_args());
        if (!($e = $r->email)) {
            $e = "none";
        }
        if (($n = $r->name)) {
            if (preg_match('/[\000-\037()[\]<>@,;:\\".]/', $n)) {
                $n = "\"" . addcslashes($n, '"\\') . "\"";
            }
            return "{$n} <{$e}>";
        }
        return $e;
    }
}
