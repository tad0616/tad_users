<h1 class="my"><{$smarty.const._MA_TADUSERS_CHKID}></h1>

<form action="add.php" method="post">
    <input type="hidden" name="op" value="add_user">
    <input type="hidden" name="accounts_payload" value="<{$accounts_payload|default:''|escape}>">
    <{$token_form|default:''}>
	<div class="table-responsive">
	<table class="table  table-bordered table-hover align-middle">
    <tr class="bg-info white">
        <th><{$smarty.const._MA_TADUSERS_ID}></th>
        <th><{$smarty.const._MA_TADUSERS_NAME}></th>
        <th><{$smarty.const._MA_TADUSERS_EMAIL}></th>
        <th><{$smarty.const._MA_TADUSERS_PASS}></th>
        <th><{$smarty.const._MA_TADUSERS_INTREST_COL}></th>
        <th><{$smarty.const._MA_TADUSERS_ID_CHK}></th>
    </tr>

    <{foreach from=$users key=i item=user}>
        <{if $user.id_existed|default:false}>
            <tr class="bg-white">
                <td><{$user.uname|escape}></td>
                <td><{$user.name|default:''|escape}></td>
                <td><{$user.email|default:''|escape}></td>
                <td><{$user.passwd|default:''|escape}></td>
                <td><{$intrest|default:''|escape}></td>
                <td><{$smarty.const._MA_TADUSERS_ID_EXIST}></td>
            </tr>
        <{else}>
            <tr class="bg-white">
                <td>
                    <{$user.uname|escape}>
                </td>
                <td>
                    <{$user.name|default:''|escape}>
                </td>
                <td>
                    <{$user.email|default:''|escape}>
                </td>
                <td>
                    <{$user.passwd|default:''|escape}>
                </td>
                <td>
                    <{$intrest|default:''|escape}>
                </td>
                <td>OK</td>
            </tr>
        <{/if}>
    <{/foreach}>

    <tr class="bg-warning">
        <td colspan=2>
            <{$smarty.const._MA_TADUSERS_JOIN_GROUP}>
        </td>
        <td colspan=4>
            <{foreach from=$group_array key=groupid item=title name=group_array}>
                <input type="checkbox" name="groups[]" id="group_<{$groupid|default:''}>" value="<{$groupid|default:''}>" <{if $checked_groups.$groupid|default:false}>checked<{/if}>>
                    <label for="group_<{$groupid|default:''}>"><{$title|default:''|escape}></label>
            <{/foreach}>
        </td>
    </tr>
    </table>
    </div>

    <div class="bar mt-3">
        <button type="submit" class="btn btn-primary" name="op" value="add_user"><{$smarty.const._MA_TADUSERS_ADD_USER}></button>
    </div>
</form>