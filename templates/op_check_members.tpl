<h1 class="my" title="<{$groupid|default:''|escape}>"><{$group_array.$groupid|default:''|escape}><{$smarty.const._MA_TADUSERS_MEMBER_CHECK}></h1>
<{if $no_uid_members>0}>
    <form action="main.php" method="post" class="d-inline">
        <input type="hidden" name="op" value="clear_uid0">
        <input type="hidden" name="groupid" value="<{$groupid|default:''|escape}>">
        <{$token_form|default:''}>
        <button type="submit" class="btn btn-warning my-2"><{$group_array.$groupid|default:''|escape}> <{$smarty.const._MA_TADUSERS_MEMBER_CHECK_UID_0}><{$no_uid_members|default:''}> <{$smarty.const._MA_TADUSERS_CLEAR_UID_0}></button>
    </form>

<{/if}>

<{include file="$xoops_rootpath/modules/tad_users/templates/sub_list_user.tpl" mode="ng"}>
