<?php
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Capsule\Manager as Capsule;

class AuditMrTimestampIndex extends Migration
{
    private $tableName = 'audit_mr';

    private $index = 'audit_mr_timestamp_index';

    public function up()
    {
        $capsule = new Capsule();
        if (!$capsule::schema()->hasTable($this->tableName)) {
            return;
        }
        if ($this->indexExists($capsule)) {
            return;
        }
        $index = $this->index;
        $capsule::schema()->table($this->tableName, function (Blueprint $table) use ($index) {
            $table->index('timestamp', $index);
        });
    }

    public function down()
    {
        $capsule = new Capsule();
        if (!$capsule::schema()->hasTable($this->tableName)) {
            return;
        }
        if (!$this->indexExists($capsule)) {
            return;
        }
        $index = $this->index;
        $capsule::schema()->table($this->tableName, function (Blueprint $table) use ($index) {
            $table->dropIndex($index);
        });
    }

    private function indexExists($capsule)
    {
        $conn = $capsule::connection();
        $driver = $conn->getDriverName();
        if ($driver === 'sqlite') {
            $rows = $conn->select(
                'SELECT 1 AS present FROM sqlite_master WHERE type = ? AND name = ?',
                ['index', $this->index]
            );
            return !empty($rows);
        }
        $table = $conn->getTablePrefix() . $this->tableName;
        $rows = $conn->select(
            'SELECT 1 AS present FROM information_schema.statistics WHERE table_schema = DATABASE() AND table_name = ? AND index_name = ? LIMIT 1',
            [$table, $this->index]
        );
        return !empty($rows);
    }
}
