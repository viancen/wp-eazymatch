<?php
// Vergelijkt de muterende Core-aanroepen van een stroom tussen oud en nieuw (tijdelijke ids en host genormaliseerd).
[$_, $old, $new] = $argv;
$mut = ['subscription', 'applyToJob', 'reactToApplicant', 'addMutationData', 'editProfilePrivate', 'editCompetencePrivate', 'setPicturePrivate', 'createCurriculumDocumentPrivate', 'editStatusPrivate', 'editValuestatusPrivate', 'editPhasePrivate'];
$load = function ($f) use ($mut) {
    $calls = array_values(array_filter(json_decode(file_get_contents($f), true) ?: [], fn ($c) => in_array($c['op'], $mut, true)));
    $ids = [];
    array_walk_recursive($calls, function (&$v, $k) use (&$ids) {
        if (is_int($v) && $v < 0 && $v > -100000) { $ids[$v] ??= 'TMP' . count($ids); $v = $ids[$v]; }
        if (is_string($v)) { $v = preg_replace('/127\.0\.0\.1:80\d\d/', 'HOST', $v); }
    });
    return $calls;
};
$a = $load($old); $b = $load($new);
$flat = function ($x, $p = '') use (&$flat) { $o = []; if (is_array($x)) { foreach ($x as $k => $v) { $o += $flat($v, $p === '' ? (string) $k : "$p.$k"); } if ($x === []) { $o[$p] = '[]'; } } else { $o[$p] = json_encode($x, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES); } return $o; };
$fa = $flat($a); $fb = $flat($b);
$diff = 0;
foreach (array_unique(array_merge(array_keys($fa), array_keys($fb))) as $k) {
    $va = $fa[$k] ?? '(ontbreekt)'; $vb = $fb[$k] ?? '(ontbreekt)';
    if ($va !== $vb) { $diff++; printf("  %-60s oud=%s nieuw=%s\n", $k, substr($va, 0, 70), substr($vb, 0, 70)); }
}
echo $diff === 0 ? "  GELIJK (" . count($fa) . " waarden)\n" : "  $diff verschillen\n";
