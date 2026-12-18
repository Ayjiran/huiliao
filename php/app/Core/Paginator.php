<?php

/**
 * 分页器
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Core;

final class Paginator
{
    public int $total;

    public int $page;

    public int $perPage;

    public function __construct(int $total, int $page, int $perPage = 20)
    {
        $this->total = max(0, $total);
        $this->perPage = max(1, min(200, $perPage));
        $this->page = max(1, $page);

        if ($this->page > $this->lastPage()) {
            $this->page = $this->lastPage();
        }
    }

    public static function fromRequest(int $total, string $pageKey = 'page', int $perPage = 20): self
    {
        return new self($total, Request::int($pageKey, 1, 1), $perPage);
    }

    public function offset(): int
    {
        return max(0, ($this->page - 1) * $this->perPage);
    }

    public function lastPage(): int
    {
        return max(1, (int) ceil($this->total / $this->perPage));
    }

    public function hasPrev(): bool
    {
        return $this->page > 1;
    }

    public function hasNext(): bool
    {
        return $this->page < $this->lastPage();
    }

    public function from(): int
    {
        return $this->total === 0 ? 0 : $this->offset() + 1;
    }

    public function to(): int
    {
        return min($this->total, $this->offset() + $this->perPage);
    }

    public function summary(): string
    {
        if ($this->total === 0) {
            return '共 0 条记录';
        }

        return sprintf('共 %d 条记录 · 当前第 %d-%d 条 · 第 %d/%d 页', $this->total, $this->from(), $this->to(), $this->page, $this->lastPage());
    }

    /**
     * 页码窗口（当前页前后各 2 页）
     *
     * @return array<int,int>
     */
    public function window(): array
    {
        $start = max(1, $this->page - 2);
        $end = min($this->lastPage(), $this->page + 2);
        $pages = [];

        for ($i = $start; $i <= $end; $i++) {
            $pages[] = $i;
        }

        return $pages;
    }

    /**
     * 生成分页链接（保留现有查询参数）
     *
     * @param array<string,mixed> $extra
     */
    public function urlFor(int $page, array $extra = []): string
    {
        $query = Request::buildQuery(array_merge($extra, ['page' => $page]));

        return url('index.php' . ($query !== '' ? '?' . $query : ''));
    }
}
