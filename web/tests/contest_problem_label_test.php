<?php

chdir(__DIR__);
require_once __DIR__ . '/../lang/cn.php';
require_once __DIR__ . '/../include/const.inc.php';

$legacy = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
$labels = str_split($legacy) + [
    62 => 'P63',
    127 => 'P128',
    128 => 'P129',
    143 => 'P144',
    512 => 'P513',
    2147483647 => 'P2147483648',
];
foreach ($labels as $num => $label) {
    if (oj_contest_problem_label($num) !== $label || oj_contest_problem_num($label) !== $num) {
        throw new RuntimeException("Incorrect contest problem label for slot $num");
    }
}

foreach (['', 'AB', 'P62', 'P063', 'P+63', 'p63', 'P2147483649', 'P99999999999999999999'] as $label) {
    if (oj_contest_problem_num($label) !== null) {
        throw new RuntimeException("Accepted an invalid contest problem label: $label");
    }
}

echo "PASS: legacy labels and large contest problem slots\n";
