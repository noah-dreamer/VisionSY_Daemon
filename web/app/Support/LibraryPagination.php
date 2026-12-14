<?php

namespace App\Support;

use Illuminate\Http\RedirectResponse;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * 原生媒体库 / 图库列表的分页边界处理。
 *
 * 过期的书签页码、或删除最后一页的唯一一项后，分页器会给出
 * currentPage > lastPage 的结果：列表为空但仍显示"1 / N"页码，
 * 用户会误以为媒体库被清空。这里统一把越界请求以 GET 重定向到
 * 真实存在的最后一页；不重新查询、不改变任何业务数据。
 */
final class LibraryPagination
{
    public static function redirectIfOutOfRange(LengthAwarePaginator $paginator): ?RedirectResponse
    {
        $lastPage = $paginator->lastPage();

        if ($lastPage < 1 || $paginator->currentPage() <= $lastPage) {
            return null;
        }

        // 使用分页器自身生成的 URL：path 与 withQueryString() 保留的
        // q/tag/type/view/status/page 等查询参数都来自当前同站请求。
        return redirect()->to($paginator->url($lastPage));
    }
}
