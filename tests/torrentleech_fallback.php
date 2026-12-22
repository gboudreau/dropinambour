<?php

namespace PommePause\Dropinambour {
    class Config {
        public static $cache = [];
        public static function get($key) { return ['TL_UID' => '123', 'TL_PASS' => 'password', 'NEW_REQUESTS_NOTIF_EMAIL' => 'admin@example.com'][$key] ?? FALSE; }
        public static function getFromDB($key) { return self::$cache[$key] ?? FALSE; }
        public static function setInDB($key, $value) { self::$cache[$key] = $value; }
    }
    class Mailer {
        public static $sent = [];
        public static function send(...$args) { self::$sent[] = $args; return TRUE; }
    }
    class TMDB {
        public static function getIDByExternalId(...$args) { return 1; }
        public static function getDetailsMovie(...$args) { return (object) ['id' => 1]; }
        public static function sortSuggestedMedias($a, $b) { return 0; }
    }
}

namespace {
    use PommePause\Dropinambour\Config;
    use PommePause\Dropinambour\Mailer;
    use PommePause\Dropinambour\TorrentLeech;

    function sendGET(...$args) { return $GLOBALS['response']; }
    function getPropValuesFromArray($items, $property) { return array_column($items, $property); }
    function check($condition, $message) { if (!$condition) throw new \RuntimeException($message); }

    require __DIR__ . '/../classes/TorrentLeech.php';
    $today = 'TL_POPULAR_' . date('Ymd');
    $yesterday = 'TL_POPULAR_' . date('Ymd', strtotime('-1 day'));
    $previous = ['movies' => [(object) ['id' => 42]], 'shows' => [(object) ['id' => 43]]];
    Config::$cache[$yesterday] = json_encode($previous);
    $GLOBALS['response'] = '<html>Login</html>';
    $_SESSION = [];
    $result = TorrentLeech::getPopularMedias();
    check($result == $previous, 'Empty TorrentLeech response should use yesterday\'s collections');
    check(json_decode(Config::$cache[$today]) == (object) $previous, 'Fallback should be cached for today');
    check(count(Mailer::$sent) === 1 && Mailer::$sent[0][0] === 'admin@example.com' && str_contains(Mailer::$sent[0][2], 'TL_PASS'), 'Admin should receive instructions to update TL_PASS');
    check($_SESSION['tmdb_suggested_movie_ids'] === [42] && $_SESSION['tmdb_suggested_tv_ids'] === [43], 'Fallback should initialize pagination');
    TorrentLeech::getPopularMedias();
    check(count(Mailer::$sent) === 1, 'Cached fallback should not send another email');

    Config::$cache = [];
    Mailer::$sent = [];
    $GLOBALS['response'] = '{"torrentList":[]}';
    $result = TorrentLeech::getPopularMedias();
    check($result === ['movies' => [], 'shows' => []], 'Missing yesterday cache should return empty collections');
    check(count(Mailer::$sent) === 1, 'Missing yesterday cache should still notify admin');

    Config::$cache = [$yesterday => json_encode($previous)];
    Mailer::$sent = [];
    $GLOBALS['response'] = '{"torrentList":[{"imdbID":"tt1","name":"Example 2026"}]}';
    $result = TorrentLeech::getPopularMedias();
    check(count($result['movies']) === 1 && $result['shows'] === [], 'A partially populated result should be retained');
    check(count(Mailer::$sent) === 0, 'A partially populated result should not trigger a notification');
    print "TorrentLeech fallback tests passed\n";
}
