<?php

/**
 * 数据库异常页面（内容片段，由 layouts/app 或 layouts/guest 包裹）
 *
 * 数据：brand / message
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

$message = (string) ($message ?? '数据库操作失败，请稍后重试。');
?>

<section class="card">
    <div class="result-hero">
        <div class="tick" style="background:#fdecec;color:#c0392b">
            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                <path d="M12 8v5"></path>
                <path d="M12 16.5h.01"></path>
                <path d="M10.3 3.9L2.5 17.4A2 2 0 0 0 4.2 20.4h15.6a2 2 0 0 0 1.7-3L13.7 3.9a2 2 0 0 0-3.4 0z"></path>
            </svg>
        </div>
        <h2>数据库连接或查询失败</h2>
        <p><?= e($message) ?></p>
    </div>

    <div class="notice-box">
        <strong>排查建议</strong>
        <ul class="check-list">
            <li class="check-item">确认 MySQL 服务已启动，且数据库账号具备该库的读写权限。</li>
            <li class="check-item">检查 <span class="num">config/config.php</span> 中的主机、端口、库名、账号、密码是否与服务器一致。</li>
            <li class="check-item">若为表结构问题，可执行 <span class="num">install</span> 目录下的初始化流程重新建表。</li>
            <li class="check-item">若仍无法恢复，请保留当前时间点，联系技术支持并提供 <span class="num">storage/logs</span> 下的日志文件。</li>
        </ul>
    </div>

    <div class="center-actions">
        <a class="btn btn-primary" href="<?= e(url('index.php')) ?>">重新加载</a>
        <a class="btn btn-ghost" href="<?= e((string) $brand['site']) ?>" target="_blank" rel="noopener">访问官网</a>
    </div>
</section>