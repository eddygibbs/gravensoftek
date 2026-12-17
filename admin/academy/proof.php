<?php
/** Payment proof viewer — administrators only, streamed from private storage. */
$ADMIN_BASE = '../';
require __DIR__ . '/../includes/bootstrap.php';
require_admin($ADMIN_BASE);
require __DIR__ . '/../includes/academy.php';

$p = db_one('SELECT proof_key, proof_name FROM payments WHERE id = ?', [get_int('id')]);
if (!$p || !$p['proof_key']) {
    http_response_code(404);
    exit('No proof attached.');
}
storage_stream($p['proof_key'], (string) $p['proof_name'], true);
