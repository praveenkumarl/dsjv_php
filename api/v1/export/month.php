<?php
$_GET['endpoint'] = 'export_month';
if (!isset($_GET['format'])) $_GET['format'] = 'json';
require dirname(__DIR__, 3) . '/new_panchang_api.php';
