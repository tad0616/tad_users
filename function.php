<?php
use XoopsModules\Tadtools\Utility;

if (!class_exists('XoopsModules\Tadtools\Utility') && defined('XOOPS_ROOT_PATH')) {
    $tadtools_autoloader = XOOPS_ROOT_PATH . '/modules/tadtools/preloads/autoloader.php';
    if (is_file($tadtools_autoloader)) {
        require_once $tadtools_autoloader;
    }
}

function group_array()
{
    global $xoopsDB;
    $groups = [];
    $sql = 'SELECT `groupid`, `name` FROM `' . $xoopsDB->prefix('groups') . '`';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    while (list($groupid, $name) = $xoopsDB->fetchRow($result)) {
        $groups[$groupid] = $name;
    }
    return $groups;
}

//取得群組下拉選單
function group_select($select_name = "groupid", $value = array(), $js = "", $mode = '')
{
    global $xoopsDB;

    $groupid_count = [];
    $sql = 'SELECT `groupid`, COUNT(`groupid`) FROM `' . $xoopsDB->prefix('groups_users_link') . '` GROUP BY `groupid`';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    while (list($groupid, $count) = $xoopsDB->fetchRow($result)) {
        $groupid_count[$groupid] = (int) $count;
    }

    $sql = 'SELECT `groupid`, `name`, `group_type` FROM `' . $xoopsDB->prefix('groups') . '`';
    $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

    $option = "<option value=''></option>";
    while (list($groupid, $name, $group_type) = $xoopsDB->fetchRow($result)) {
        $selected = (!empty($value) && in_array($groupid, $value)) ? "selected" : "";
        if ($group_type == 'Anonymous') {
            continue;
        }
        $count = (int) ($groupid_count[$groupid] ?? 0);
        $groupid = (int) $groupid;
        $name = htmlspecialchars((string) $name, ENT_QUOTES, 'UTF-8');
        $option .= "<option value='$groupid' $selected>{$name} ({$count})</option>";
    }
    $main = "
    <select name='{$select_name}' class='form-control form-select group_select' $js>
    $option
    </select>";

    return $main;
}

//檢查目前登入者是否為網站管理員(站長群組)
function is_site_webmaster(): bool
{
    global $xoopsUser;
    if (!is_object($xoopsUser)) {
        return false;
    }
    return in_array((int) XOOPS_GROUP_ADMIN, array_map('intval', $xoopsUser->getGroups()), true);
}

//檢查指定會員是否屬於站長群組
function is_user_webmaster(int $uid): bool
{
    if ($uid <= 0) {
        return false;
    }
    $member_handler = xoops_gethandler('member');
    $groups = $member_handler->getGroupsByUser($uid);
    return is_array($groups) && in_array((int) XOOPS_GROUP_ADMIN, array_map('intval', $groups), true);
}

//檢查 tad_base 模組是否已安裝啟用且可使用 PhpSpreadsheet
function has_tad_base_spreadsheet(): bool
{
    $autoload = XOOPS_ROOT_PATH . '/modules/tad_base/vendor/autoload.php';
    if (!is_file($autoload)) {
        return false;
    }
    $module_handler = xoops_gethandler('module');
    $tad_base_mod = $module_handler->getByDirname('tad_base');
    if (!is_object($tad_base_mod) || !$tad_base_mod->getVar('isactive')) {
        return false;
    }
    require_once $autoload;
    return class_exists(\PhpOffice\PhpSpreadsheet\IOFactory::class);
}

//取得帳號 CSV 暫存目錄(位於 XOOPS_VAR_PATH，避免公開網址直接存取)
function tad_users_csv_dir(): string
{
    $dir = XOOPS_VAR_PATH . '/data/tad_users';
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    return $dir;
}

//批次查詢已存在的帳號名稱，回傳 [uname => uid]
function existing_ids(array $ids): array
{
    global $xoopsDB;

    $ids = array_values(array_unique(array_filter(array_map('strval', $ids), static function (string $id): bool {
        return $id !== '';
    })));
    if (empty($ids)) {
        return [];
    }

    $existed = [];
    foreach (array_chunk($ids, 500) as $chunk) {
        $placeholders = implode(',', array_fill(0, count($chunk), '?'));
        $types = str_repeat('s', count($chunk));
        $sql = 'SELECT `uid`, `uname` FROM `' . $xoopsDB->prefix('users') . '` WHERE `uname` IN (' . $placeholders . ')';
        $result = Utility::query($sql, $types, $chunk) or Utility::web_error($sql, __FILE__, __LINE__);
        while (list($uid, $uname) = $xoopsDB->fetchRow($result)) {
            $existed[(string) $uname] = (int) $uid;
        }
    }
    return $existed;
}

//檢查帳號是否已經存在
function id_existed($id = "")
{
    global $xoopsDB;

    $sql = 'SELECT `uid` FROM `' . $xoopsDB->prefix('users') . '` WHERE `uname`=?';
    $result = Utility::query($sql, 's', [$id]) or Utility::web_error($sql, __FILE__, __LINE__);

    while (list($uid) = $xoopsDB->fetchRow($result)) {
        if (!empty($uid)) {
            return $uid;
        }

    }
    return false;
}

//新增XOOPS會員
function add_user($data = [], $groups = [])
{
    global $xoopsConfig;

    define('XOOPS_XMLRPC', 1);
    $_SERVER['REQUEST_METHOD'] = 'POST';

    $member_handler = xoops_gethandler('member');
    $msg = ['ok' => [], 'err' => [], 'g_err' => []];

    // 非站長禁止建立屬於站長群組的帳號
    $allow_admin_group = is_site_webmaster();
    $filtered_groups = [];
    foreach ((array) $groups as $gid) {
        $gid = (int) $gid;
        if ($gid <= 0) {
            continue;
        }
        if (!$allow_admin_group && $gid === (int) XOOPS_GROUP_ADMIN) {
            continue;
        }
        $filtered_groups[$gid] = $gid;
    }
    $groups = array_values($filtered_groups);

    foreach ($data as $i => $mem) {
        if (!is_array($mem) || (empty($mem['uname']) && empty($mem['id']))) {
            continue;
        }
        // 只接受純量字串欄位
        foreach (['uname', 'id', 'name', 'email', 'passwd', 'intrest'] as $key) {
            $mem[$key] = (isset($mem[$key]) && is_scalar($mem[$key])) ? trim((string) $mem[$key]) : '';
        }

        $uname = (empty($mem['uname'])) ? $mem['id'] : $mem['uname'];
        $mem['id'] = $uname;
        $name = (empty($mem['name'])) ? $mem['id'] : $mem['name'];
        $email = (empty($mem['email'])) ? "{$uname}@{$_SERVER['HTTP_HOST']}" : $mem['email'];
        $intrest = (empty($mem['intrest'])) ? '' : $mem['intrest'];
        $newuser = &$member_handler->createUser();

        $newuser->setVar('uname', $uname);
        $newuser->setVar('name', $name);
        $newuser->setVar('email', $email);
        $newuser->setVar('pass', password_hash($mem['passwd'], PASSWORD_DEFAULT));
        $newuser->setVar('user_avatar', 'blank.gif');
        //$actkey = substr(md5(uniqid(mt_rand(), 1)), 0, 8);
        $newuser->setVar('actkey', "tadusers");
        $newuser->setVar('user_regdate', time());
        $newuser->setVar('uorder', $xoopsConfig['com_order']);
        $newuser->setVar('umode', $xoopsConfig['com_mode']);
        $newuser->setVar('level', 1);
        $newuser->setVar('theme', $xoopsConfig['theme_set']);
        $newuser->setVar('timezone_offset', $xoopsConfig['default_TZ']);
        $newuser->setVar('user_intrest', $intrest);

        if (!$member_handler->insertUser($newuser, true)) {
            $msg['err'][] = "{$mem['id']}";
            continue;
        } else {
            $msg['ok'][] = "{$mem['id']}";
        }
        $newid = $newuser->getVar('uid');

        foreach ($groups as $groupid) {
            if ($groupid == XOOPS_GROUP_USERS) {
                if (!$member_handler->addUserToGroup(XOOPS_GROUP_USERS, $newid)) {
                    $msg['g_err'][] = "{$mem['id']}";
                }
            } else {
                if (!$member_handler->addUserToGroup(XOOPS_GROUP_USERS, $newid) or !$member_handler->addUserToGroup($groupid, $newid)) {
                    $msg['g_err'][] = "{$mem['id']}";
                }
            }
        }

    }
    return $msg;
}

function adduser_msg($msg = array())
{
    $text = _MA_TADUSERS_RESULT;
    foreach ($msg['err'] as $mem) {
        $text .= "<div style='color:red;font-weight:bolder'>" . htmlspecialchars((string) $mem, ENT_QUOTES, 'UTF-8') . " " . _MA_TADUSERS_ADDID_ERROR . "</div>";
    }
    foreach ($msg['ok'] as $mem) {
        $text .= "<div style='color:black;font-weight:normal'>" . htmlspecialchars((string) $mem, ENT_QUOTES, 'UTF-8') . " " . _MA_TADUSERS_ADDID_OK . "</div>";
    }
    foreach ($msg['g_err'] as $mem) {
        $text .= "<div style='color:red;font-weight:bolder'>" . htmlspecialchars((string) $mem, ENT_QUOTES, 'UTF-8') . " " . _MA_TADUSERS_ADDGROUP_ERROR . "</div>";
    }
    return $text;
}
