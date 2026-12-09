<?php

/**
 * Audit_mr module class
 *
 * @package munkireport
 * @author AvB
 **/
class Audit_mr_controller extends Module_controller
{
    private $orderColumns = [
        0 => 'username',
        1 => 'timestamp',
        2 => 'ip_address',
        3 => 'action',
        4 => 'role',
        5 => 'user_agent',
    ];

    public function __construct()
    {
        // Store module path
        $this->module_path = dirname(__FILE__);
    }

    public function index()
    {
        echo "You've loaded the audit_mr module!";
    }

    public function get_script($filename = '')
    {
        $this->requireAdmin();
        parent::get_script($filename);
    }

    public function js($filename = '')
    {
        $this->requireAdmin();
        parent::js($filename);
    }

    public function admin()
    {
        $this->requireAdmin();

        $obj = new View();
        $obj->view('audit_mr_admin', [], $this->module_path . '/views/');
    }

    /**
     * Retrieve adming data in json format for admin page
     *
     * @author tuxudo
     **/
    public function get_data_admin()
    {
        $this->requireAdmin();

        $draw = isset($_GET['draw']) ? (int) $_GET['draw'] : 0;
        if ($draw < 0) {
            $draw = 0;
        }

        $start = isset($_GET['start']) ? (int) $_GET['start'] : 0;
        if ($start < 0) {
            $start = 0;
        }
        if ($start > 100000) {
            $start = 100000;
        }

        $length = isset($_GET['length']) ? (int) $_GET['length'] : 25;
        if ($length < 1 || $length > 100) {
            $length = 25;
        }

        $search = '';
        if (isset($_GET['search']['value']) && is_scalar($_GET['search']['value'])) {
            $search = str_replace("\0", '', (string) $_GET['search']['value']);
            if (strlen($search) > 200) {
                $search = substr($search, 0, 200);
            }
        }

        $columnIndex = isset($_GET['order'][0]['column']) ? (int) $_GET['order'][0]['column'] : 1;
        if (!isset($this->orderColumns[$columnIndex])) {
            $columnIndex = 1;
        }
        $orderDir = (isset($_GET['order'][0]['dir']) && $_GET['order'][0]['dir'] === 'asc') ? 'asc' : 'desc';
        $failedOnly = isset($_GET['action_filter']) && $_GET['action_filter'] === 'failed';

        try {
            $page = (new Audit_mr_model())->pageForAdmin(
                $start,
                $length,
                $search,
                $this->orderColumns[$columnIndex],
                $orderDir,
                $failedOnly
            );
        } catch (\Throwable $e) {
            error_log('audit_mr: ' . $e->getMessage());
            jsonError('Unable to load the audit log', 500);
            return;
        }

        jsonView([
            'draw' => $draw,
            'recordsTotal' => $page['recordsTotal'],
            'recordsFiltered' => $page['recordsFiltered'],
            'data' => $page['data'],
            'summary' => $page['summary'],
        ]);
    }

    /**
     * Global admin role only. jsonError() exits.
     *
     * @return void
     */
    private function requireAdmin()
    {
        if (! $this->authorized() || $_SESSION['role'] !== 'admin') {
            jsonError('You need to be admin', 403);
        }
    }
}
