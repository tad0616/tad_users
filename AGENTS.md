# AGENTS.md — Tad User(tad_users)

給 AI 程式代理(Codex、Claude Code 等)在本模組工作時的指引。
網站層級的完整規範在 `../../CLAUDE.md`,本檔摘錄重點並補充本模組特有的資訊;兩者衝突時以本檔為準。

## 模組概述
- XOOPS 後台專用的會員管理模組:列出/編輯/刪除會員、調整群組、批次產生帳號、由 Excel 匯入帳號
- 只有後台(`hasMain = 0`),沒有區塊、沒有偏好設定
- 本模組**沒有自己的資料表**,直接操作 XOOPS 核心的 `users`、`groups_users_link` 等,
  透過 `xoops_gethandler('member')` 存取
- 同一份程式碼必須同時在 XOOPS 2.5.11+ 與 2.7.x 運作;PHP 8.3~8.5;Smarty 3/4/5
- 開發環境:Windows + UniServerZ,終端機使用 PowerShell

## 目錄與主要檔案
| 路徑 | 說明 |
|---|---|
| `xoops_version.php` | 模組定義;版本號依 XOOPS 版本給 `2.2.0-Stable` 或 `2.2`,`release_date` 釋出時才改 |
| `function.php` | 共用函式:`group_array()`、`group_select()`、`id_existed()`、`add_user()`、`adduser_msg()` |
| `admin/main.php` | 會員列表、編輯、群組加入/移除、刪除、批次改佈景/時區 |
| `admin/ajax.php` | 會員列表 AJAX 資料(`list_users`)與欄位即時更新(`update_value`) |
| `admin/add.php` | 建立帳號流程:`add_user_form` → `check_set` / `check_user` / `import_check` → `add_user` |
| `admin/import.php` | 舊網址相容,直接導向 `add.php`(Excel 匯入在 `add.php` 的 `import_check`) |
| `admin/csv.php` | 下載 `uploads/` 下產生的帳號 CSV |
| `class/Helper.php`、`class/Update.php` | XMF Helper;Update 目前沒有實際更新程式 |
| `preloads/` | PSR-4 autoloader(命名空間 `XoopsModules\Tad_users`) |
| `templates/` | 後台模板,`op_*.tpl` 對應各操作,`sub_*.tpl` 為子模板 |
| `language/tchinese_utf8`、`language/english` | 語言檔,兩個語系必須同步 |
| `README` | 更新記錄(無副檔名,CRLF) |

## 本模組特有的注意事項
- **批次建立帳號用單一欄位傳送**:預覽頁把帳號清單編成 `base64(json)` 放在 `accounts_payload`,
  避免超過 PHP `max_input_vars`(約 160 筆以上就會被截斷)。不要改回每列一組 `data[]` 欄位
- 因為整包資料繞過 XOOPS 的輸入過濾,`add_user()` 必須自行把每個欄位轉為純量字串並 `trim`,
  `adduser_msg()` 輸出帳號名稱一律 `htmlspecialchars`
- 興趣欄位寫入 `user_intrest`(核心欄位名稱就是這個拼法),不是 `intrest`
- Excel 讀取使用 tadtools 內附的 PHPExcel:
  `modules/tadtools/vendor/phpoffice/phpexcel/Classes/PHPExcel/IOFactory.php`
- 寫入操作(`main.php` 的批次動作與編輯、`add.php` 的 `add_user`、`ajax.php` 的 `update_value`)
  一律只接受 POST 並驗證 XOOPS Token;行內編輯用可重複使用的 `edit_token` + `check(false)`
- 樣板不要把 PHP 函式當修飾器(`sprintf`、`strpos`、`intval`、`in_array` 等),在 PHP 端算好再 assign
- 已知問題與待決事項記錄在 `MODULE-CHECK.md`,未經要求不要順手修改,用文字提醒即可

## 開發規則(摘要)
- 讀取參數用 `Xmf\Request`,不要直接用 `$_GET`、`$_POST`、`$_REQUEST`
- 表單送出驗證 `$GLOBALS['xoopsSecurity']->check()`,表單內放 `getTokenHTML()`
- 原生 SQL:資料表用 `$xoopsDB->prefix()`、字串用 `quoteString()`、數值用 `(int)`
- 需要共用功能先查 `modules/tadtools/`(`Utility`、`FormValidator`、`BootstrapTable` 等),
  使用前先讀原始碼確認參數,不要複製 tadtools 程式碼
- `class/`、`include/` 內不可直接存取的檔案開頭加
  `defined('XOOPS_ROOT_PATH') || exit('Restricted access');`
- 前台/後台文字放語言常數,新增常數時 `tchinese_utf8` 與 `english` 一起補
- 檔案使用 UTF-8(無 BOM);程式碼註解用繁體中文,識別字用英文
- 版本分支用 `XOOPS_VERSION` + `version_compare()`,不要只針對單一版本寫
- 不要修改 XOOPS 核心(網站根目錄的 `/class/`、`/include/`、`/kernel/`、`/modules/system/`)

### PHP 8.3~8.5
- 宣告所有類別屬性,不建立動態屬性
- 預設 null 的參數寫成 `?string $x = null`
- 不用反引號執行 shell、`${var}` 插值、`utf8_encode/decode`、`E_STRICT`
- 型別轉換用 `(int)`、`(bool)`、`(float)`、`(string)`
- 傳入字串函式前先確認不是 null

### Smarty 3/4/5(模板分隔符號為 `<{ }>`)
- 禁用 `{php}`;不要把任意 PHP 函式當修飾器
- 用 `$xoopsTpl->assign()`,不用 `assign_by_ref()` 等舊 API
- 模板內 CSS/JS 大括號包在 `<{literal}>`,或移到獨立檔案
- 可能不存在的變數加 `|default:''`,輸出加 `|escape`
- 使用 Bootstrap 5 class;發現舊版 class(`pull-right`、`data-toggle`、`panel`、`glyphicon`)先提醒,不要擅自全面改寫

## 驗證
```powershell
# 每次改完 PHP 檔,至少用 8.3 與 8.5 各檢查一次
C:\Users\tad\tn\UniServerZ\core\php83\php.exe -l path\to\file.php
C:\Users\tad\tn\UniServerZ\core\php85\php.exe -l path\to\file.php

# 整個模組
Get-ChildItem . -Recurse -Filter *.php | ForEach-Object { C:\Users\tad\tn\UniServerZ\core\php83\php.exe -l $_.FullName }
```
- 本機網址:`http://localhost/modules/tad_users/admin/main.php`(需以管理員登入)
- 改完功能要實際開頁面或查資料庫確認結果,不能只看語法檢查通過
- 修改模板後在 XOOPS 2.5.x 與 2.7.x 各載入一次,確認沒有 Smarty 錯誤或警告
- 測試建立的帳號用完要告知使用者,不要自行刪除資料

## README 更新記錄
- 功能調整(新增、修正、安全性、支援新版本)要記在 `README` 最上方,格式沿用既有內容:
  ```text
  Tad User 2.2 (尚未釋出)
  ====================================
  1.修正某某問題
  ```
- 標題有「(尚未釋出)」就直接加進該版本;已釋出的版本先詢問使用者是否開新版號
- 版本號要與 `xoops_version.php` 一致;純重構、改註解、縮排不用記錄
- 保留 UTF-8 與 CRLF 換行

## Git 與禁止事項
- commit 訊息用繁體中文;不要自動 `git push`、`git reset --hard`、`git push --force`
- 不要提交或讀取 `mainfile.php`、`.env`、`xoops_data/`、`uploads/`
- 不要刪除資料表或清空資料;不要在正式站測試
- 不要建立 `.bak`、`.old`、`test.php` 等暫存檔(目錄由 NextCloud 同步)
- 一次只做被要求的事,範圍外的問題用文字提醒
