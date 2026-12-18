<?php

/**
 * 后台操作审计日志
 *
 * 记录：管理员、时间、动作、目标类型与目标 ID、明细、来源 IP。
 * 审计写入失败绝不影响主流程（仅记录到文件日志）。
 *
 * 品牌：长春幻隐网络科技有限公司 · https://www.ayjrw.cn
 */

declare(strict_types=1);

namespace App\Core;

use Throwable;

final class Audit
{
    /**
     * @param array<string,mixed>|string $detail 结构化明细或纯文本备注
     */
    public static function log(
        string $action,
        string $actionText,
        string $targetType = '',
        int $targetId = 0,
        $detail = []
    ): void {
        if (is_string($detail)) {
            $detail = $detail === '' ? [] : ['note' => $detail];
        }

        if (!is_array($detail)) {
            $detail = [];
        }

        try {
            $adminId = (int) ($_SESSION['admin_id'] ?? 0);
            $account = (string) ($_SESSION['admin_account'] ?? '');

            if ($account === '' && $adminId > 0) {
                $row = Database::fetch('SELECT `account` FROM `users` WHERE `id` = :id', ['id' => $adminId]);
                $account = (string) ($row['account'] ?? '');
            }

            $json = '';

            if ($detail !== []) {
                $encoded = json_encode($detail, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $json = $encoded === false ? '' : $encoded;
            }

            Database::execute(
                'INSERT INTO `admin_audit_logs`
                    (`admin_id`, `admin_account`, `action`, `action_text`, `target_type`, `target_id`, `detail`, `ip`, `user_agent`, `created_at`)
                 VALUES (:aid, :acc, :act, :txt, :tt, :tid, :det, :ip, :ua, :ts)',
                [
                    'aid' => $adminId,
                    'acc' => mb_substr($account, 0, 64),
                    'act' => mb_substr($action, 0, 64),
                    'txt' => mb_substr($actionText, 0, 128),
                    'tt'  => mb_substr($targetType, 0, 32),
                    'tid' => $targetId,
                    'det' => $json,
                    'ip'  => Request::ip(),
                    'ua'  => mb_substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
                    'ts'  => date('Y-m-d H:i:s'),
                ]
            );
        } catch (Throwable $e) {
            ErrorHandler::writeLog($e);
        }
    }

    /**
     * 分页查询审计日志
     *
     * @param array{admin_id?:int,action?:string,keyword?:string} $filters
     * @return array{items:array<int,array<string,mixed>>,total:int}
     */
    public static function paginate(array $filters, int $page, int $perPage): array
    {
        $where = [];
        $params = [];

        if (!empty($filters['admin_id'])) {
            $where[] = '`admin_id` = :aid';
            $params['aid'] = (int) $filters['admin_id'];
        }

        if (!empty($filters['action'])) {
            $where[] = '`action` = :act';
            $params['act'] = (string) $filters['action'];
        }

        if (!empty($filters['keyword'])) {
            $where[] = '(`action_text` LIKE :kw OR `admin_account` LIKE :kw OR `detail` LIKE :kw)';
            $params['kw'] = '%' . $filters['keyword'] . '%';
        }

        $sqlWhere = $where === [] ? '' : ' WHERE ' . implode(' AND ', $where);
        $total = (int) (Database::value('SELECT COUNT(*) FROM `admin_audit_logs`' . $sqlWhere, $params) ?? 0);

        $offset = max(0, ($page - 1) * $perPage);

        $items = Database::fetchAll(
            'SELECT * FROM `admin_audit_logs`' . $sqlWhere . ' ORDER BY `id` DESC LIMIT ' . $perPage . ' OFFSET ' . $offset,
            $params
        );

        return ['items' => $items, 'total' => $total];
    }

    /**
     * 可选动作字典（筛选下拉）
     *
     * @return array<string,string>
     */
    public static function actions(): array
    {
        return [
            'login'          => '登录',
            'logout'         => '退出',
            'user_update'    => '编辑用户资料',
            'user_ban'       => '封号',
            'user_unban'     => '解封',
            'user_mute'      => '禁言',
            'user_unmute'    => '解除禁言',
            'message_recall' => '撤回消息',
            'message_delete' => '删除消息',
            'moment_hide'    => '屏蔽说说',
            'moment_restore' => '恢复说说',
            'moment_delete'  => '删除说说',
            'report_process' => '举报标记已处理',
            'report_reject'  => '举报驳回',
            'report_ban'     => '举报并封号',
            'shouquan_extend' => '延长授权时间',
        ];
    }
}