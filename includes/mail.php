<?php
// Penghantaran emel.
// XAMPP biasa tiada pelayan emel, jadi emel DITULIS ke logs/emel.log (mod pembangunan).
// Bila sistem dipasang di pelayan sebenar, gantikan isi fungsi ini dengan PHPMailer / mail().
function hantar_emel($kepada, $subjek, $mesej) {
    $baris = "==== " . date('Y-m-d H:i:s') . " ====\n"
           . "Kepada : $kepada\n"
           . "Subjek : $subjek\n\n"
           . $mesej . "\n\n";
    file_put_contents(__DIR__ . '/../logs/emel.log', $baris, FILE_APPEND | LOCK_EX);
    return true;
}
