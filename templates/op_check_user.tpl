<h1 class="my"><{$smarty.const._MA_TADUSERS_CHKID}></h1>

<form action="add.php" method="post">
    <{$token_form|default:''}>

	<div class="table-responsive">
	<table class="table table-bordered table-hover align-middle">
	    <tr>
            <th><{$smarty.const._MA_TADUSERS_ID}></th>
            <th><{$smarty.const._MA_TADUSERS_NAME}></th>
            <th><{$smarty.const._MA_TADUSERS_EMAIL}></th>
            <th><{$smarty.const._MA_TADUSERS_PASS}></th>
            <th><{$smarty.const._MA_TADUSERS_INTREST_COL}></th>
            <th><{$smarty.const._MA_TADUSERS_ID_CHK}></th>
        </tr>

        <{if $acc.id_existed|default:false}>
            <tr class="bg-white">
                <td><{$acc.id|default:''|escape}></td>
                <td><{$acc.name|default:''|escape}></td>
                <td><{$acc.email|default:''|escape}></td>
                <td><{$acc.passwd|default:''|escape}></td>
                <td><{$acc.intrest|default:''|escape}></td>
                <td><{$smarty.const._MA_TADUSERS_ID_EXIST}></td>
            </tr>
        <{else}>
            <tr>
                <td>
                    <{$acc.id|default:''|escape}>
                    <input type="hidden" name="data[0][id]" value="<{$acc.id|default:''|escape}>">
                </td>
                <td>
                    <{$acc.name|default:''|escape}>
                    <input type="hidden" name="data[0][name]" value="<{$acc.name|default:''|escape}>">
                </td>
                <td>
                    <{$acc.email|default:''|escape}>
                    <input type="hidden" name="data[0][email]" value="<{$acc.email|default:''|escape}>">
                </td>
                <td>
                    <{$acc.passwd|default:''|escape}>
                    <input type="hidden" name="data[0][passwd]" value="<{$acc.passwd|default:''|escape}>">
                </td>
                <td>
                    <{$acc.intrest|default:''|escape}>
                    <input type="hidden" name="data[0][intrest]" value="<{$acc.intrest|default:''|escape}>">
                </td>
                <td>OK</td>
            </tr>
        <{/if}>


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
        <button type="submit" type="hidden" name="op" value="add_user" class="btn btn-primary"><{$smarty.const._MA_TADUSERS_ADD_USER}></button>
    </div>
</form>