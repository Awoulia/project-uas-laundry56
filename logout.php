<?php
require __DIR__ . '/koneksi.php';
require __DIR__ . '/functions.php';

remember_revoke_current($conn);
destroy_session();

header("Location: index.php");
exit;
