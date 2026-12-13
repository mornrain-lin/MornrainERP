<?php

/**
 * 软著源程序文档生成器
 *
 * 按中国版权保护中心要求：
 *  - 源程序提交「前 30 页 + 后 30 页」，每页不少于 50 行
 *  - 页眉注明软件全称与版本号
 *  - 页与页之间不留空行，页眉不参与代码行计数
 *
 * 输出：docs/软著申请/源程序文档.txt
 */

declare(strict_types=1);

$APP_NAME = '晨雨ERP管理系统';
$APP_VERSION = 'V1.1';
$LINES_PER_PAGE = 50;
$HEAD_PAGES = 30;
$TAIL_PAGES = 30;

$root = dirname(__DIR__);
$files = [];

// 入口与引导
$files[] = ['bootstrap/app.php', 'bootstrap'];
// 路由
$files[] = ['routes/web.php', 'routes'];
$files[] = ['routes/api.php', 'routes'];
$files[] = ['routes/console.php', 'routes'];
// 配置
$configDir = $root.'/config';
foreach (glob($configDir.'/*.php') as $f) {
    $files[] = ['config/'.basename($f), $configDir];
}
// 数据库迁移（按文件名排序）
foreach (glob($root.'/database/migrations/*.php') as $f) {
    $files[] = ['database/migrations/'.basename($f), $root.'/database/migrations'];
}
// 模型
foreach (glob($root.'/app/Models/*.php') as $f) {
    $files[] = ['app/Models/'.basename($f), $root.'/app/Models'];
}
// 枚举与辅助
foreach (array_merge(glob($root.'/app/Enums/*.php'), glob($root.'/app/Support/*.php')) as $f) {
    $files[] = [str_replace($root.'/', '', $f), dirname($f)];
}
// 中间件
foreach (glob($root.'/app/Http/Middleware/*.php') as $f) {
    $files[] = ['app/Http/Middleware/'.basename($f), $root.'/app/Http/Middleware'];
}
// 控制器（按字母序，保证可复现）
foreach (glob($root.'/app/Http/Controllers/*.php') as $f) {
    $files[] = ['app/Http/Controllers/'.basename($f), $root.'/app/Http/Controllers'];
}
// 服务层（业务核心，软著审查重点）
foreach (glob($root.'/app/Services/*.php') as $f) {
    $files[] = ['app/Services/'.basename($f), $root.'/app/Services'];
}
foreach (glob($root.'/app/Services/Integration/*.php') as $f) {
    $files[] = ['app/Services/Integration/'.basename($f), $root.'/app/Services/Integration'];
}
// 队列任务与命令
foreach (array_merge(glob($root.'/app/Jobs/*.php'), glob($root.'/app/Console/Commands/*.php')) as $f) {
    $files[] = [str_replace($root.'/', '', $f), dirname($f)];
}

// 读取并拼接所有文件内容
$chunks = [];
foreach ($files as [$rel, $abs]) {
    $path = $root.'/'.$rel;
    if (! is_file($path)) {
        continue;
    }
    $code = file_get_contents($path);
    if ($code === false || trim($code) === '') {
        continue;
    }
    // 文件头注释标记，便于审查人员定位
    $chunks[] = "// ========== FILE: {$rel} ==========\n".rtrim($code)."\n";
}

$allLines = [];
foreach ($chunks as $chunk) {
    foreach (explode("\n", $chunk) as $line) {
        $allLines[] = rtrim($line, "\r");
    }
}

$totalLines = count($allLines);
$headLines = $HEAD_PAGES * $LINES_PER_PAGE;
$tailLines = $TAIL_PAGES * $LINES_PER_PAGE;

if ($totalLines <= $headLines + $tailLines) {
    // 不足 60 页：全部提交
    $selected = $allLines;
    $mode = '全部提交（源程序不足 60 页）';
} else {
    $selected = array_merge(
        array_slice($allLines, 0, $headLines),
        array_slice($allLines, -$tailLines)
    );
    $mode = "前 {$HEAD_PAGES} 页 + 后 {$TAIL_PAGES} 页";
}

$header = $APP_NAME.' '.$APP_VERSION;
$out = [];
$pageLines = [];
$selectedCount = count($selected);

for ($i = 0; $i < $selectedCount; $i++) {
    $pageLines[] = $selected[$i];
    if (count($pageLines) === $LINES_PER_PAGE) {
        $out[] = str_pad($header, 80, ' ', STR_PAD_RIGHT);
        $out = array_merge($out, $pageLines);
        $out[] = '';
        $pageLines = [];
    }
}
if ($pageLines) {
    $out[] = str_pad($header, 80, ' ', STR_PAD_RIGHT);
    $out = array_merge($out, $pageLines);
    $out[] = '';
}

$out[] = '// 源程序总行数：'.$totalLines.' 行；本页按「'.$mode.'」规则截取。';
$out[] = '// 生成时间：'.date('Y-m-d H:i:s');

$targetDir = $root.'/docs/软著申请';
if (! is_dir($targetDir)) {
    mkdir($targetDir, 0777, true);
}
$target = $targetDir.'/源程序文档.txt';
file_put_contents($target, implode("\n", $out));

$pageCount = (int) ceil($selectedCount / $LINES_PER_PAGE);
echo "源程序总行数: {$totalLines}\n";
echo "截取行数: {$selectedCount}（{$mode}）\n";
echo "输出页数: {$pageCount} 页（每页 ".$LINES_PER_PAGE." 行）\n";
echo "输出文件: {$target}\n";
