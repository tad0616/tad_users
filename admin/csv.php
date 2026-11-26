<?php
use Xmf\Request;

include "../../../include/cp_header.php";
include_once "../function.php";

// 只允許下載本模組產生的帳號 CSV(檔名格式固定),避免路徑穿越讀取其他檔案
$file_name = Request::getString('f', '', 'GET');
if (!preg_match('/^(\d{14}_[0-9a-f]{32}|[A-Za-z0-9,-]{1,128}\d{14})$/', $file_name)) {
    redirect_header('add.php', 3, _MA_TADUSERS_FILE_NOT_EXIST);
}

// 優先從 XOOPS_VAR_PATH 的私密暫存目錄讀取，並保留舊版 uploads/ 相容回退
$file = false;
$candidate_dirs = [tad_users_csv_dir(), XOOPS_ROOT_PATH . '/uploads'];
foreach ($candidate_dirs as $base_dir) {
    $dir = realpath($base_dir);
    $candidate = realpath($base_dir . '/' . $file_name);
    if (false !== $dir && false !== $candidate && 0 === strpos($candidate, $dir . DIRECTORY_SEPARATOR) && is_file($candidate)) {
        $file = $candidate;
        break;
    }
}

if (false === $file) {
    redirect_header('add.php', 3, _MA_TADUSERS_FILE_NOT_EXIST);
}

header('Last-Modified: ' . gmdate('D, d M Y H:i:s', filemtime($file)) . ' GMT');
header('Content-Type: application/octet-stream');
header('Content-Length: ' . filesize($file));
header("Content-Disposition: attachment; filename=\"帳號列表_" . date("YmdHis") . ".csv\"");
readfile($file);
exit;
