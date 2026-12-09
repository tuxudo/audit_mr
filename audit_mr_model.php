<?php

use munkireport\models\MRModel as Eloquent;

class Audit_mr_model extends Eloquent
{
    protected $table = 'audit_mr';

    public $timestamps = false;

    protected $fillable = [
        'username',
        'ip_address',
        'user_agent',
        'timestamp',
        'action',
        'role',
    ];

    const RETENTION_DAYS = 1825; // 5 years

    const USERNAME_MAX = 254;

    const ROLE_MAX = 254;

    const ACTION_MAX = 64;

    const USER_AGENT_MAX = 512;

    /**
     * Record a signed-in event. Reads the current session user and role.
     * A database failure is logged and does not propagate.
     *
     * @param string $action
     * @return void
     */
    public function add_audit($action)
    {
        $username = isset($_SESSION['user']) ? $_SESSION['user'] : '';
        $role = isset($_SESSION['role']) ? $_SESSION['role'] : null;
        $this->writeAudit($action, $username, $role);
    }

    /**
     * Record an event for a username that is not signed in.
     * A database failure is logged and does not propagate.
     *
     * @param string $action
     * @param string $username
     * @return void
     */
    public function add_audit_user($action, $username = '')
    {
        $this->writeAudit($action, $username, null);
    }

    /**
     * One page of the admin table.
     *
     * @param int $start
     * @param int $length
     * @param string $search
     * @param string $orderColumn
     * @param string $orderDir
     * @param bool $failedOnly
     * @return array
     */
    public function pageForAdmin($start, $length, $search, $orderColumn, $orderDir, $failedOnly)
    {
        $this->pruneExpired();
        $filtered = $this->filteredQuery($search, $failedOnly);
        $recordsFiltered = (clone $filtered)->count();
        $rows = $filtered
            ->orderBy($orderColumn, $orderDir)
            ->skip($start)
            ->take($length)
            ->get(['username', 'timestamp', 'ip_address', 'action', 'role', 'user_agent']);

        $data = [];
        foreach ($rows as $row) {
            $data[] = [
                'username' => $row->username,
                'timestamp' => $row->timestamp === null ? null : (int) $row->timestamp,
                'ip_address' => $row->ip_address,
                'action' => $row->action,
                'role' => $row->role,
                'user_agent' => $row->user_agent,
            ];
        }

        return [
            'recordsTotal' => (int) static::query()->count(),
            'recordsFiltered' => (int) $recordsFiltered,
            'data' => $data,
            'summary' => $this->summary24h(),
        ];
    }

    private function writeAudit($action, $username, $role)
    {
        try {
            $row = new static();
            $row->username = $this->clip($username, self::USERNAME_MAX);
            $row->ip_address = $this->remoteAddress();
            $row->user_agent = $this->clip(
                isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '',
                self::USER_AGENT_MAX
            );
            $row->timestamp = time();
            $row->action = $this->clip($action, self::ACTION_MAX);
            $row->role = ($role === null || $role === '') ? null : $this->clip($role, self::ROLE_MAX);
            $row->save();
            $this->pruneExpired();
        } catch (\Throwable $e) {
            error_log('audit_mr: ' . $e->getMessage());
        }
    }

    private function pruneExpired()
    {
        try {
            $cutoff = time() - (self::RETENTION_DAYS * 86400);
            static::where('timestamp', '<', $cutoff)->delete();
        } catch (\Throwable $e) {
            error_log('audit_mr: ' . $e->getMessage());
        }
    }

    private function summary24h()
    {
        $since = time() - 86400;
        $base = static::query()->where('timestamp', '>=', $since);

        return [
            'logins' => (int) (clone $base)->where('action', 'Login')->count(),
            'failed' => (int) (clone $base)->whereIn('action', ['Login Failed', 'Unauthorized'])->count(),
            'logouts' => (int) (clone $base)->where('action', 'Logout')->count(),
        ];
    }

    private function filteredQuery($search, $failedOnly)
    {
        $query = static::query();
        if ($failedOnly) {
            $query->whereIn('action', ['Login Failed', 'Unauthorized']);
        }

        $search = trim((string) $search);
        if ($search === '') {
            return $query;
        }

        $like = '%' . addcslashes($search, '\\%_') . '%';
        $columns = ['username', 'ip_address', 'action', 'role', 'user_agent'];
        $query->where(function ($nested) use ($like, $columns) {
            foreach ($columns as $index => $column) {
                $sql = '`' . $column . "` LIKE ? ESCAPE '\\\\'";
                if ($index === 0) {
                    $nested->whereRaw($sql, [$like]);
                } else {
                    $nested->orWhereRaw($sql, [$like]);
                }
            }
        });

        return $query;
    }

    /**
     * Client address for the audit row.
     * A public REMOTE_ADDR is used as-is, so a caller cannot replace it with
     * X-Forwarded-For. When the peer is a private or loopback address, the
     * right-most valid address in X-Forwarded-For is the one added by the
     * nearest proxy.
     *
     * @return string
     */
    private function remoteAddress()
    {
        $remote = $this->validIp(isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
        if ($remote !== '' && $this->isPublicIp($remote)) {
            return $remote;
        }

        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $parts = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']);
            for ($i = count($parts) - 1; $i >= 0; $i--) {
                $ip = $this->validIp($parts[$i]);
                if ($ip !== '') {
                    return $ip;
                }
            }
        }

        return $remote;
    }

    private function isPublicIp($ip)
    {
        return (bool) filter_var(
            $ip,
            FILTER_VALIDATE_IP,
            FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE
        );
    }

    private function validIp($value)
    {
        $value = trim((string) $value);
        if ($value !== '' && filter_var($value, FILTER_VALIDATE_IP)) {
            return $value;
        }

        return '';
    }

    private function clip($value, $max)
    {
        if (!is_scalar($value)) {
            return '';
        }
        $value = trim((string) $value);
        if (function_exists('mb_substr')) {
            return mb_substr($value, 0, $max, 'UTF-8');
        }

        return substr($value, 0, $max);
    }
}
