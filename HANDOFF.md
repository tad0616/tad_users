# HANDOFF — tad_users 模組檢查(2026-11-26)

## 目標
依 `xoops-module-check` skill 檢查 tad_users 模組並修正可確認的問題,最後以管理員身分在本機實際開頁驗證。

## 已完成
- 建立 `AGENTS.md`(模組指引;已知問題改指向 `MODULE-CHECK.md`)
- 完成靜態稽核並建立 `MODULE-CHECK.md`(MC-001～MC-025)
- 已修改 MC-001～013、MC-020～022、MC-025,狀態皆為「已修正但未驗證」
- 全部 PHP 已用 8.3.36 / 8.4.27 / 8.5.12 跑 `php -l`,通過
- `README` 的「Tad User 2.2 (尚未釋出)」已補第 5～12 項(CRLF 已確認)
- 全部變更尚未 commit

## 下一步(依序)
1. 等使用者在 ego-browser 任務空間 52 登入管理員並回覆「繼續」,再用 `takeOverTaskSpace(52)` 接回(不要開新空間)
2. 依 `MODULE-CHECK.md` 稽核紀錄的「建議接手順序」實測:MC-001 → MC-003 → MC-002 → MC-006 → MC-004/005,另外渲染每個改過的樣板,看有無 Smarty 警告
3. 實測通過的項目,在 `MODULE-CHECK.md` 改為「已修正且已驗證」,並在稽核紀錄最上方新增一筆
4. 請使用者決定 MC-014～MC-017
5. 使用者同意後才 commit

## 動過的檔案
- `admin/ajax.php`:`update_value` 只接受 POST,用 `check(false)` 驗證 Token;列表的可編輯欄位做跳脫
- `admin/main.php`:檔案開頭的 `$write_ops` 集中驗證 POST 與 Token;修改 `update_user`、`del_users`、`edit_users`、`check_members`、`arrayToUl`
- `admin/add.php`:`add_user` 驗證 Token;`checked_groups`、`token_form` 在「秀出結果區」assign;補上傳檢查;移除 addslashes;改用 random_bytes 產生密碼與 CSV 檔名
- `admin/csv.php`:整檔重寫,加檔名白名單與 realpath 限制
- `function.php`:`group_select()` 補 `?? 0` 並跳脫群組名稱
- `language/{english,tchinese_utf8}/admin.php`:新增 `_MA_TADUSERS_USER_NOT_EXIST`、`_MA_TADUSERS_FILE_TYPE_ERROR`
- `templates/` 改了 10 個:跳脫輸出、補 Token、移除 PHP 函式修飾器;`sub_list_user.tpl` 的 `data-editable-params` 帶 `edit_token`
- 新增檔案:`AGENTS.md`、`MODULE-CHECK.md`、`HANDOFF.md`

## 重要決策
- 行內編輯另外產生一個可重複使用的 Token(`createToken()` + `check(false)`)。原因:預設 `check()` 驗證後會清掉 Token,第二次編輯就會失敗
- `op_edit_users.tpl` 的 OpenID 判斷搬到 PHP,維持原本的實際結果(只有 `_fb`、`_goo` 會成立)。是否修正交給使用者(MC-017)
- 三個建立帳號表單原本用 `$user.group` 判斷預選,但它從未被 assign,所以直接移除判斷,預設仍不選任何群組
- `update_user` 只在有送出 `user_occ` 時才更新;群組清單為空時不更動群組
- 只會改變權限或資料位置的項目(MC-014、MC-015、MC-016)只列出不修改

## 試過但行不通
- MySQL 唯讀帳號 `sf_kh_audit_ro` 不帶密碼連線,回 1045,不要重試;資料庫部分只做靜態檢查
- 未登入時開 `admin/main.php` 只會看到「沒有權限」,必須由使用者登入
- 不要用 PowerShell 的 `-replace`、`Set-Content` 改檔:前一次工作階段曾經靜默失敗,也造成過亂碼

## XOOPS 注意事項
- 本機只有 XOOPS 2.5.11.1(`http://localhost/`),沒有 2.7 可以測 Smarty 5
- 模組沒有自己的資料表,只用核心的 `users`、`groups_users_link`
- 先前留下的測試帳號 cctest1～4(uid 8034～8037)可以用來測編輯;測完要還原,不可刪除會員
- 測路徑穿越時只看狀態碼和長度,不要印出回應內容,以免露出 `mainfile.php`
