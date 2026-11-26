<?php

use Xmf\Request;
use XoopsModules\Tadtools\BootstrapTable;
use XoopsModules\Tadtools\FormValidator;
use XoopsModules\Tadtools\Utility;
/*-----------引入檔案區--------------*/
$xoopsOption['template_main'] = "tad_users_admin.tpl";
include_once "header.php";
include_once "../function.php";

/*-----------執行動作判斷區----------*/
$op = Request::getString('op');
$op1 = Request::getString('op1');
$op2 = Request::getString('op2');
$uid = Request::getInt('uid');
$g2p = Request::getInt('g2p', 1);
$groupid = Request::getInt('groupid');
$act_groupid = Request::getInt('act_groupid');
$key = Request::getString('key');
$val = Request::getString('val');

if (!empty($op1)) {
    $op = $op1;
} elseif (!empty($op2)) {
    $op = $op2;
}

// 會變更資料的操作,一律只接受 POST 並驗證 XOOPS Token
$write_ops = ['update_user', 'add_group', 'del_group', 'del_users', 'update_timezone_offset', 'update_theme', 'clear_uid0'];
if (in_array($op, $write_ops, true)) {
    if ('POST' !== Request::getMethod() || !$GLOBALS['xoopsSecurity']->check()) {
        redirect_header('main.php', 3, implode('<br>', $GLOBALS['xoopsSecurity']->getErrors()));
    }
}

switch ($op) {
    case "update_user":
        update_user($uid);
        header("location:main.php?g2p=$g2p");
        exit;

    case "edit_users":
        edit_users($uid);
        break;

    case "add_group":
        add_group($act_groupid);
        header("location:main.php?groupid=$act_groupid");
        exit;

    case "del_group":
        del_group($act_groupid);
        header("location:main.php?groupid=$act_groupid");
        exit;

    case "del_users":
        del_users();
        header("location:{$_SERVER['HTTP_REFERER']}");
        exit;

    case "update_timezone_offset":
        update_users_value('timezone_offset', $val);
        header("location:{$_SERVER['HTTP_REFERER']}");
        exit;

    case "update_theme":
        update_users_value('theme', $val);
        header("location:{$_SERVER['HTTP_REFERER']}");
        exit;

    case "check_members":
        check_members($groupid);
        break;

    case 'clear_uid0':
        clear_uid0($groupid);
        header("location:main.php?op=check_members&groupid=$groupid");
        exit;

    default:
        list_users($groupid, $key);
        $op = 'list_users';
        break;
}

/*-----------秀出結果區--------------*/
$xoopsTpl->assign("now_op", $op);
$xoTheme->addStylesheet('modules/tadtools/css/my-input.css');
include_once 'footer.php';

/*-----------function區--------------*/

function clear_uid0($groupid = '')
{
    global $xoopsDB;

    $sql = 'DELETE FROM `' . $xoopsDB->prefix('groups_users_link') . '` WHERE `uid`=0 AND `groupid`=?';
    Utility::query($sql, 'i', [$groupid]) or Utility::web_error($sql, __FILE__, __LINE__);

}

function check_members($groupid = '')
{
    global $xoopsTpl, $xoopsDB, $xoopsConfig;

    BootstrapTable::render();
    $group_select = group_select("act_groupid");
    $xoopsTpl->assign('group_select', $group_select);
    $xoopsTpl->assign('groupid', $groupid);
    $select = group_select("groupid", array($groupid), "onChange=\"location.href='main.php?groupid='+this.value\"");
    $xoopsTpl->assign('select', $select);
    $group_array = group_array();
    $xoopsTpl->assign('group_array', $group_array);

    $sql = 'SELECT COUNT(`uid`) FROM `' . $xoopsDB->prefix('groups_users_link') . '` WHERE `uid`=?';
    $result = Utility::query($sql, 'i', [0]) or Utility::web_error($sql, __FILE__, __LINE__);

    list($no_uid_members) = $xoopsDB->fetchRow($result);
    $xoopsTpl->assign('no_uid_members', $no_uid_members);

    $users = $members = [];
    if ($groupid != 2) {
        $sql = 'SELECT a.`uid` FROM `' . $xoopsDB->prefix('users') . '` AS a JOIN `' . $xoopsDB->prefix('groups_users_link') . '` AS b ON a.`uid`=b.`uid` WHERE b.`groupid`=2';
        $result = Utility::query($sql) or Utility::web_error($sql, __FILE__, __LINE__);

        while (list($uid) = $xoopsDB->fetchRow($result)) {
            $members[$uid] = $uid;
        }
    }

    $sql = 'SELECT a.* FROM `' . $xoopsDB->prefix('users') . '` AS a JOIN `' . $xoopsDB->prefix('groups_users_link') . '` AS b ON a.uid=b.uid WHERE b.groupid=?';
    $result = Utility::query($sql, 'i', [$groupid]) or Utility::web_error($sql, __FILE__, __LINE__);

    while ($user = $xoopsDB->fetchArray($result)) {
        if (!empty($members) && $groupid != 2 && !in_array($user['uid'], $members)) {
            $user['ng'][] = _MA_TADUSERS_NOT_MEMBER;
        }
        if ($xoopsConfig['default_TZ'] != $user['timezone_offset']) {
            $user['ng'][] = sprintf(_MA_TADUSERS_TIMEZONE_NG, $user['timezone_offset'], $xoopsConfig['default_TZ']);
        }
        if (empty($user['theme'])) {
            $user['ng'][] = sprintf(_MA_TADUSERS_THEME_NG, $user['theme'], $xoopsConfig['theme_set']);
        } elseif ($xoopsConfig['theme_set'] != $user['theme']) {
            $user['ng'][] = sprintf(_MA_TADUSERS_THEME_NG2, $user['theme'], $xoopsConfig['theme_set']);
        }
        if (!empty($user['ng'])) {

            $user['groups'] = user_groups($user['uid'], $group_array);
            $user['bio_list'] = user_bio($user['bio']);
            foreach (['name', 'uname', 'email', 'timezone_offset', 'theme', 'user_icq', 'user_occ', 'user_intrest', 'bio'] as $col) {
                $user[$col] = htmlspecialchars((string) $user[$col], ENT_QUOTES);
            }
            $users[] = $user;
        }

    }
    $xoopsTpl->assign('users', $users);
    $xoopsTpl->assign('g2p', Request::getInt('g2p'));

    //加入Token安全機制(批次操作表單與 clear_uid0 表單共用)
    include_once XOOPS_ROOT_PATH . "/class/xoopsformloader.php";
    $token = new \XoopsFormHiddenToken();
    $xoopsTpl->assign("token_form", $token->render());
    // 行內編輯專用 Token(可重複使用)
    $xoopsTpl->assign('edit_token', $GLOBALS['xoopsSecurity']->createToken());
}

function user_groups($uid, $group_array = [])
{
    $member_handler = xoops_gethandler('member');
    $groups = $member_handler->getGroupsByUser($uid);
    $group_arr = [];
    foreach ($groups as $groupid) {
        $group_arr[$groupid] = $group_array[$groupid];
    }
    return arrayToUl($group_arr, false);
}

function user_bio($bio)
{
    $bio_arr = json_decode($bio, true);
    if (json_last_error() == JSON_ERROR_NONE) {
        return arrayToUl($bio_arr);
    }
    return;
}

function arrayToUl($array, $show_key = true)
{
    $html = "<ul>";
    foreach ($array as $key => $value) {
        $key = htmlspecialchars((string) $key, ENT_QUOTES, 'UTF-8');
        $html .= $show_key ? '<li>' . $key : '<li>';

        if (is_array($value)) {
            $html .= arrayToUl($value); // 遞迴呼叫處理子陣列
        } else {
            $value = htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
            $html .= $show_key ? ': ' . $value : $value;
        }

        $html .= '</li>';
    }
    $html .= '</ul>';
    return $html;
}

function list_users($groupid = "", $key = "")
{
    global $xoopsTpl, $xoTheme;

    BootstrapTable::render();
    if (is_object($xoTheme)) {
        $xoTheme->addStylesheet('modules/tadtools/css/fontawesome6/css/all.min.css');
    }

    $xoopsTpl->assign('groupid', $groupid);
    $xoopsTpl->assign('key', $key);

    $select = group_select("groupid", array($groupid), "onChange=\"location.href='main.php?groupid='+this.value\"");
    $xoopsTpl->assign('select', $select);

    $group_select = group_select("act_groupid");
    $xoopsTpl->assign('group_select', $group_select);

    $group_array = group_array();
    $xoopsTpl->assign('group_array', $group_array);
    //加入Token安全機制
    include_once XOOPS_ROOT_PATH . "/class/xoopsformloader.php";
    $token = new \XoopsFormHiddenToken();
    $token_form = $token->render();
    $xoopsTpl->assign("token_form", $token_form);
    // 行內編輯專用 Token(可重複使用)
    $xoopsTpl->assign('edit_token', $GLOBALS['xoopsSecurity']->createToken());
}

function edit_users($uid = "")
{
    global $xoopsDB, $xoopsTpl;
    $uid = (int) $uid;
    if (!is_site_webmaster() && is_user_webmaster($uid)) {
        redirect_header('main.php', 3, _MA_TADUSERS_ADMIN_ONLY);
    }

    $FormValidator = new FormValidator(".myForm", false);
    $FormValidator->render('topLeft');

    $member_handler = xoops_gethandler('member');
    $userGroups = $member_handler->getGroupsByUser($uid);
    $xoopsTpl->assign('userGroups', $userGroups);
    $select = group_select("groupid", [], "onChange=\"location.href='main.php?groupid='+this.value\"");
    $xoopsTpl->assign('select', $select);

    $sql = 'SELECT * FROM `' . $xoopsDB->prefix('users') . '` WHERE `uid`=?';
    $result = Utility::query($sql, 'i', [$uid]) or Utility::web_error($sql, __FILE__, __LINE__);

    $users = $xoopsDB->fetchArray($result);
    if (!$users) {
        redirect_header('main.php', 3, _MA_TADUSERS_USER_NOT_EXIST);
    }
    $raw_uname = (string) $users['uname'];
    $raw_user_icq = trim((string) ($users['user_icq'] ?? ''));
    $users = array_map(function ($v) {
        return htmlspecialchars((string) $v, ENT_QUOTES, 'UTF-8');
    }, $users);
    $xoopsTpl->assign('user', $users);

    // 判斷是否為 OpenID 帳號(_fb、_goo、_line 或 user_icq 存有 OpenID 身份別)
    $is_openid = (strpos($raw_uname, '_fb') !== false)
        || (strpos($raw_uname, '_goo') !== false)
        || (strpos($raw_uname, '_line') !== false)
        || ($raw_user_icq !== '');
    $xoopsTpl->assign('is_openid', $is_openid);
    $xoopsTpl->assign('edit_title', sprintf(_MA_TADUSERS_EDIT_ACCOUNT, $users['uname']));
    $xoopsTpl->assign('g2p', Request::getInt('g2p'));

    include_once XOOPS_ROOT_PATH . "/class/xoopsformloader.php";
    $token = new \XoopsFormHiddenToken();
    $xoopsTpl->assign("token_form", $token->render());

    require XOOPS_ROOT_PATH . "/class/xoopsformloader.php";
    $form = new \XoopsFormSelectGroup("", "group", false, $userGroups, 6, true);
    $form->setExtra("class='form-control'");
    $xoopsTpl->assign('XoopsFormSelectGroup', $form->render());
}

function update_user($uid = "")
{
    global $xoopsDB;

    $uid = (int) $uid;
    if (empty($uid)) {
        return;
    }

    // 非站長不可修改站長帳號
    $is_webmaster = is_site_webmaster();
    if (!$is_webmaster && is_user_webmaster($uid)) {
        redirect_header('main.php', 3, _MA_TADUSERS_ADMIN_ONLY);
    }

    // 密碼不可過濾字元,使用 getText 取得原始內容並以 password_hash 雜湊
    $pass_input = Request::getText('pass', '', 'POST');
    $pass_hash = ($pass_input !== '') ? password_hash($pass_input, PASSWORD_DEFAULT) : null;
    $bio = Request::getText('bio', '', 'POST');

    // 編輯表單沒有 user_occ 欄位,只有確實送出時才更新,避免被清空
    $set_parts = ['`bio`=?'];
    $types = 's';
    $params = [$bio];
    if (Request::hasVar('user_occ', 'POST')) {
        $set_parts[] = '`user_occ`=?';
        $types .= 's';
        $params[] = Request::getText('user_occ', '', 'POST');
    }
    if ($pass_hash !== null) {
        $set_parts[] = '`pass`=?';
        $types .= 's';
        $params[] = $pass_hash;
    }
    $types .= 'i';
    $params[] = $uid;
    $sql = 'UPDATE `' . $xoopsDB->prefix('users') . '` SET ' . implode(', ', $set_parts) . ' WHERE `uid`=?';
    Utility::query($sql, $types, $params) or Utility::web_error($sql, __FILE__, __LINE__);

    //更新群組(沒有送出任何群組時不更動,避免使用者的群組被全部清空)
    $group_arr = array_values(array_unique(array_filter(array_map('intval', Request::getArray('group', [], 'POST')))));
    if (!$is_webmaster) {
        $group_arr = array_values(array_filter($group_arr, static function (int $gid): bool {
            return $gid !== (int) XOOPS_GROUP_ADMIN;
        }));
    }
    if (empty($group_arr)) {
        return;
    }
    $sql = 'DELETE FROM `' . $xoopsDB->prefix('groups_users_link') . '` WHERE `uid`=?';
    Utility::query($sql, 'i', [$uid]) or Utility::web_error($sql, __FILE__, __LINE__);

    foreach ($group_arr as $group_id) {
        $group_id = (int) $group_id;
        $sql = 'INSERT INTO `' . $xoopsDB->prefix('groups_users_link') . '` (`groupid`, `uid`) VALUES (?, ?)';
        Utility::query($sql, 'ii', [$group_id, $uid]) or Utility::web_error($sql, __FILE__, __LINE__);

    }
}

function add_group($groupid)
{
    global $xoopsDB;

    $groupid = (int) $groupid;
    if ($groupid <= 0) {
        return;
    }
    if (!is_site_webmaster() && $groupid === (int) XOOPS_GROUP_ADMIN) {
        redirect_header('main.php', 3, _MA_TADUSERS_ADMIN_ONLY);
    }

    $uid_arr = array_values(array_unique(array_filter(
        array_map('intval', Request::getArray('uid_arr', [], 'POST')),
        static function (int $uid): bool {
            return $uid > 0;
        }
    )));
    if (empty($uid_arr)) {
        return;
    }

    // 先查出這批會員中已屬於該群組的 uid，避免重複插入 groups_users_link
    $placeholders = implode(',', array_fill(0, count($uid_arr), '?'));
    $types = 'i' . str_repeat('i', count($uid_arr));
    $params = array_merge([$groupid], $uid_arr);
    $sql = 'SELECT `uid` FROM `' . $xoopsDB->prefix('groups_users_link') . '` WHERE `groupid`=? AND `uid` IN (' . $placeholders . ')';
    $result = Utility::query($sql, $types, $params) or Utility::web_error($sql, __FILE__, __LINE__);

    $existing = [];
    while (list($existing_uid) = $xoopsDB->fetchRow($result)) {
        $existing[(int) $existing_uid] = true;
    }

    foreach ($uid_arr as $uid) {
        if (isset($existing[$uid])) {
            continue;
        }
        $sql = 'INSERT INTO `' . $xoopsDB->prefix('groups_users_link') . '` (`groupid`, `uid`) VALUES (?, ?)';
        Utility::query($sql, 'ii', [$groupid, $uid]) or Utility::web_error($sql, __FILE__, __LINE__);
        $existing[$uid] = true;
    }
}

function del_group($groupid)
{
    global $xoopsDB;
    $groupid = (int) $groupid;
    if (!is_site_webmaster() && $groupid === (int) XOOPS_GROUP_ADMIN) {
        redirect_header('main.php', 3, _MA_TADUSERS_ADMIN_ONLY);
    }
    foreach (Request::getArray('uid_arr', [], 'POST') as $uid) {
        $sql = 'DELETE FROM `' . $xoopsDB->prefix('groups_users_link') . '` WHERE `uid`=? AND `groupid`=?';
        Utility::query($sql, 'ii', [$uid, $groupid]) or Utility::web_error($sql, __FILE__, __LINE__);

    }
}

function update_users_value($name, $value)
{
    global $xoopsDB;

    if (!in_array($name, ['timezone_offset', 'theme'], true)) {
        return '';
    }

    $is_webmaster = is_site_webmaster();
    foreach (Request::getArray('uid_arr', [], 'POST') as $uid) {
        $uid = (int) $uid;
        if (!$is_webmaster && is_user_webmaster($uid)) {
            continue;
        }
        $sql = 'UPDATE `' . $xoopsDB->prefix('users') . '` SET `' . $name . '`=? WHERE `uid`=?';
        Utility::query($sql, 'si', [$value, $uid]) or Utility::web_error($sql, __FILE__, __LINE__);

    }
    return $value;

}

//
function del_users()
{
    $member_handler = xoops_getHandler('member');

    $uid_arr = Request::getArray('uid_arr', [], 'POST');
    if (!empty($uid_arr)) {
        $error = '';
        foreach ($uid_arr as $uid) {
            $uid = (int) $uid;
            $user = $member_handler->getUser($uid);
            if (!is_object($user)) {
                continue;
            }
            $groups = $user->getGroups();
            if (!empty($groups) && in_array(XOOPS_GROUP_ADMIN, $groups)) {
                $error .= sprintf(_MA_TADUSERS_NO_ADMINSUPP, $user->getVar('uname'));
            } elseif (!$member_handler->deleteUser($user)) {
                $error .= sprintf(_MA_TADUSERS_NO_SUPP, $user->getVar('uname'));
            } else {
                /* @var XoopsOnlineHandler $online_handler */
                $online_handler = xoops_getHandler('online');
                $online_handler->destroy($uid);
                // RMV-NOTIFY
                xoops_notification_deletebyuser($uid);
            }
        }
        if ($error !== '') {
            redirect_header('main.php', 3, sprintf(_MA_TADUSERS_USERS_ERROR, $error));
        } else {
            redirect_header('main.php', 1, _MA_TADUSERS_DBUPDATED);
        }
    }
}
