<?php
use Xmf\Request;
use XoopsModules\Tadtools\FormValidator;
use XoopsModules\Tadtools\Utility;
/*-----------引入檔案區--------------*/
$xoopsOption['template_main'] = "tad_users_admin.tpl";
include_once "header.php";
include_once "../function.php";

/*-----------執行動作判斷區----------*/
$op      = Request::getString('op');
$data    = Request::getArray('data');
$groups  = Request::getArray('groups');
$intrest = Request::getString('intrest');

switch ($op) {
    case "check_set":
        check_set($data, $groups, $intrest);
        break;

    case "check_user":
        check_user($data, $groups, $intrest);
        break;

    case "import_check":
        import_check($groups, $intrest);
        break;

    case "add_user":
        // 只接受 POST,並驗證 XOOPS Token
        if ('POST' !== Request::getMethod() || !$GLOBALS['xoopsSecurity']->check()) {
            redirect_header($_SERVER['PHP_SELF'], 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
        }
        // 非站長禁止建立屬於站長群組的帳號
        if (!is_site_webmaster() && in_array((int) XOOPS_GROUP_ADMIN, array_map('intval', $groups), true)) {
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADUSERS_ADMIN_ONLY);
        }
        // 大量建立/匯入時,帳號資料以單一欄位傳送,避免超過 max_input_vars 而被截斷
        $accounts_payload = Request::getString('accounts_payload');
        if ($accounts_payload !== '') {
            $decoded = json_decode((string) base64_decode($accounts_payload, true), true);
            $data    = is_array($decoded) ? $decoded : [];
        }
        $msg        = add_user($data, $groups);
        $result_msg = adduser_msg($msg);
        redirect_header($_SERVER['PHP_SELF'], 10, $result_msg);
        break;

    default:
        add_user_form();
        $op = 'add_user_form';
        break;
}

/*-----------秀出結果區--------------*/
// 預覽頁勾選的群組(原本在樣板用 in_array 修飾器判斷,Smarty 5 不支援)
$checked_groups = [];
if (!empty($groups)) {
    foreach (array_keys(group_array()) as $gid) {
        $checked_groups[$gid] = in_array($gid, $groups) || 2 == $gid;
    }
}
$xoopsTpl->assign('checked_groups', $checked_groups);
$xoopsTpl->assign('has_tad_base', has_tad_base_spreadsheet());

include_once XOOPS_ROOT_PATH . "/class/xoopsformloader.php";
$token = new \XoopsFormHiddenToken();
$xoopsTpl->assign("token_form", $token->render());

$xoopsTpl->assign("now_op", $op);
include_once 'footer.php';

/*-----------function區--------------*/

//匯入檢查
function import_check($groups = [], $intrest = '')
{
    global $xoopsTpl;

    // 檢查上傳結果、副檔名與 MIME,不信任使用者提供的檔名
    $upload = $_FILES['userfile'] ?? null;
    if (!is_array($upload) || ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK || !is_uploaded_file((string) $upload['tmp_name'])) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADUSERS_FILE_NOT_EXIST);
    }
    $ext = strtolower(pathinfo((string) $upload['name'], PATHINFO_EXTENSION));
    $mime = '';
    if (function_exists('finfo_open')) {
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = (string) finfo_file($finfo, $upload['tmp_name']);
    }
    $allow_mime = ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/octet-stream'];
    if ('xlsx' !== $ext || ('' !== $mime && !in_array($mime, $allow_mime, true))) {
        redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADUSERS_FILE_TYPE_ERROR);
    }

    $group_array = group_array();
    $xoopsTpl->assign('group_array', $group_array);
    $xoopsTpl->assign('groups', $groups);
    $xoopsTpl->assign('intrest', $intrest);

    // 優先使用 tad_base 模組內附的 PhpSpreadsheet，未安裝時再回退 tadtools 的 PHPExcel
    $use_phpspreadsheet = has_tad_base_spreadsheet();
    if ($use_phpspreadsheet) {
        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader('Xlsx');
        try {
            $spreadsheet = $reader->load($upload['tmp_name']);
        } catch (\Throwable $e) {
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADUSERS_FILE_TYPE_ERROR);
        }
        $sheet         = $spreadsheet->getSheet(0);
        $highestRow    = $sheet->getHighestRow();
        $colString     = $sheet->getHighestDataColumn();
        $highestColumn = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($colString);
    } else {
        $phpexcel_path = XOOPS_ROOT_PATH . '/modules/tadtools/vendor/phpoffice/phpexcel/Classes/PHPExcel/IOFactory.php';
        if (!is_file($phpexcel_path)) {
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADUSERS_NEED_TAD_BASE);
        }
        require_once $phpexcel_path;
        $reader = \PHPExcel_IOFactory::createReader('Excel2007');
        try {
            $PHPExcel = $reader->load($upload['tmp_name']);
        } catch (\Throwable $e) {
            redirect_header($_SERVER['PHP_SELF'], 3, _MA_TADUSERS_FILE_TYPE_ERROR);
        }
        $sheet         = $PHPExcel->getSheet(0);
        $highestRow    = $sheet->getHighestRow();
        $colString     = $sheet->getHighestDataColumn();
        $highestColumn = \PHPExcel_Cell::columnIndexFromString($colString);
    }

    $users = [];
    for ($row = 1; $row <= $highestRow; $row++) {
        //讀取一列中的每一格
        for ($col = 0; $col < $highestColumn; $col++) {
            $cell = $use_phpspreadsheet
                ? $sheet->getCell([$col + 1, $row])
                : $sheet->getCellByColumnAndRow($col, $row);
            // 不再 addslashes:資料以 JSON 傳遞並由 member handler 寫入,加反斜線會讓帳號、姓名多出「\」
            $val               = trim((string) get_value_of_cell($cell));
            $users[$row][$col] = $val;
            if ($col == 0) {
                if (empty($val) or $val == "Account" or $val == "帳號") {
                    unset($users[$row]);
                    continue 2;
                }

                $users[$row]['uname']      = $val;
                $users[$row]['id_existed'] = id_existed($val);
            } elseif ($col == 1) {
                $users[$row]['name'] = $val;
            } elseif ($col == 2) {
                $users[$row]['email'] = $val;
            } elseif ($col == 3) {
                $users[$row]['passwd'] = $val;
            }
        }
    }

    $xoopsTpl->assign('users', $users);

    // 要新增的帳號打包成單一欄位
    $add_list = [];
    foreach ($users as $user) {
        if ($user['id_existed']) {
            continue;
        }
        $add_list[] = [
            'uname'   => $user['uname'],
            'name'    => $user['name'] ?? '',
            'email'   => $user['email'] ?? '',
            'passwd'  => $user['passwd'] ?? '',
            'intrest' => $intrest,
        ];
    }
    $xoopsTpl->assign('accounts_payload', base64_encode(json_encode($add_list, JSON_UNESCAPED_UNICODE)));
}

//針對excel各種數據類型
function get_value_of_cell($cell = "")
{
    if (!is_object($cell)) {
        return '';
    }
    $raw = $cell->getValue();
    if (is_string($raw) && strpos($raw, '=') === 0) {
        return $cell->getCalculatedValue();
    }
    if (class_exists(\PhpOffice\PhpSpreadsheet\Cell\Cell::class, false) && $cell instanceof \PhpOffice\PhpSpreadsheet\Cell\Cell) {
        if ($raw instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
            return $raw->getPlainText();
        }
        if (\PhpOffice\PhpSpreadsheet\Shared\Date::isDateTime($cell) && is_numeric($raw)) {
            return \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($raw)->format('Y-m-d');
        }
        return $raw;
    }
    if (class_exists('PHPExcel_RichText', false) && $raw instanceof \PHPExcel_RichText) {
        return $raw->getPlainText();
    }
    if (class_exists('PHPExcel_Shared_Date', false) && \PHPExcel_Shared_Date::isDateTime($cell)) {
        return \PHPExcel_Shared_Date::ExcelToPHPObject($raw)->format('Y-m-d');
    }
    return $raw;
}

function add_user_form()
{
    global $xoopsTpl;
    $group_array = group_array();
    $xoopsTpl->assign('group_array', $group_array);

    $FormValidator = new FormValidator(".myForm", false);
    $FormValidator->render('topLeft');
}

//新增後的檢查動作
function check_set($data = [], $groups = [], $intrest = '')
{
    global $xoopsTpl;
    $group_array = group_array();
    $xoopsTpl->assign('group_array', $group_array);
    $xoopsTpl->assign('groups', $groups);
    $xoopsTpl->assign('intrest', $intrest);

    $j         = (int) ($data['id_start'] ?? 0);
    $csv       = "";
    // 檔名使用亂數,不可使用 session_id(會讓 session ID 出現在公開目錄的檔名與網址中)
    $file_name = date("YmdHis") . '_' . bin2hex(random_bytes(16));
    $xoopsTpl->assign('file_name', $file_name);
    $xoopsTpl->assign('copy_msg', sprintf(_MA_TADUSERS_COPY, 'csv.php?f=' . $file_name));

    $accounts = [];
    $add_list = [];
    // 限制單次最多產生 1000 筆，並一次批次查詢已存在帳號避免 N+1 查詢
    $user_num = max(0, min(1000, (int) ($data['user_num'] ?? 0)));
    $id_str = (string) ($data['id_str'] ?? '');
    $candidate_ids = [];
    for ($i = 0; $i < $user_num; $i++) {
        $candidate_ids[] = $id_str . ($j + $i);
    }
    $existed_map = existing_ids($candidate_ids);

    for ($i = 0; $i < $user_num; $i++) {

        //帳號
        $acc['id'] = $acc['name'] = $id = $id_str . $j;

        $acc['id_existed'] = $existed_map[$id] ?? false;

        //密碼
        if ($data['pass_mode'] == "random") {
            // 使用密碼學安全亂數產生同長度的十六進位密碼
            $pass_num      = max(1, min(32, (int) ($data['pass_num'] ?? 12)));
            $acc['passwd'] = substr(bin2hex(random_bytes(16)), 0, $pass_num);
        } elseif ($data['pass_mode'] == "same_as_id") {
            $acc['passwd'] = $id;
        } elseif ($data['pass_mode'] == "fixed") {
            $acc['passwd'] = $data['password'];
        } elseif ($data['pass_mode'] == "fixed2") {
            $acc['passwd'] = $data['password2'] . $j;
        }

        $acc['email'] = $acc['id'] . '@' . $_SERVER['HTTP_HOST'];

        $passwd = $acc['passwd'];
        if (!$acc['id_existed']) {
            $csv .= "{$id},{$passwd}\n";
            $add_list[] = [
                'id'      => $acc['id'],
                'name'    => $acc['name'],
                'email'   => $acc['email'],
                'passwd'  => $acc['passwd'],
                'intrest' => $intrest,
            ];
        }
        $accounts[$j] = $acc;
        $j++;

    }

    // 存於 XOOPS_VAR_PATH 下的私密目錄並清理超過 24 小時的舊 CSV
    $csv_dir = tad_users_csv_dir();
    $expire_before = time() - 86400;
    foreach (glob($csv_dir . '/*') ?: [] as $old_file) {
        if (is_file($old_file) && filemtime($old_file) < $expire_before) {
            @unlink($old_file);
        }
    }
    $fp = fopen($csv_dir . '/' . $file_name, 'w');
    if (false !== $fp) {
        fwrite($fp, $csv);
        fclose($fp);
    }
    $xoopsTpl->assign('accounts', $accounts);
    $xoopsTpl->assign('data', $data);
    // 要新增的帳號打包成單一欄位
    $xoopsTpl->assign('accounts_payload', base64_encode(json_encode($add_list, JSON_UNESCAPED_UNICODE)));

}

//新增後的檢查動作
function check_user($data = [], $groups = [], $intrest = '')
{
    global $xoopsTpl;

    $group_array = group_array();
    $xoopsTpl->assign('group_array', $group_array);
    $xoopsTpl->assign('groups', $groups);

    $data['id_existed'] = id_existed($data['uname']);
    $xoopsTpl->assign('acc', $data);
    $xoopsTpl->assign('intrest', $intrest);
}
