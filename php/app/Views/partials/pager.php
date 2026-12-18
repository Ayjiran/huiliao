<?php

/**
 * 分页条（局部视图）
 *
 * 依赖：$paginator（App\Core\Paginator 实例）
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

/** @var App\Core\Paginator $paginator */
$pagerBase = url('index.php');

echo '<div class="pager">';
echo '<div class="info">' . e($paginator->summary()) . '</div>';

if ($paginator->hasPrev()) {
    echo '<a href="' . e($pagerBase . '?' . query_string(['page' => $paginator->page - 1])) . '" rel="prev">上一页</a>';
} else {
    echo '<span class="dis">上一页</span>';
}

foreach ($paginator->window() as $p) {
    if ($p === $paginator->page) {
        echo '<span class="cur">' . $p . '</span>';
    } else {
        echo '<a href="' . e($pagerBase . '?' . query_string(['page' => $p])) . '">' . $p . '</a>';
    }
}

if ($paginator->hasNext()) {
    echo '<a href="' . e($pagerBase . '?' . query_string(['page' => $paginator->page + 1])) . '" rel="next">下一页</a>';
} else {
    echo '<span class="dis">下一页</span>';
}

echo '</div>';
