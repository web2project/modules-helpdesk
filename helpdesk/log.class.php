<?php
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

/**
 * A log entry on a Help Desk item.
 *
 * Help Desk logs live in the core task_log table with task_log_task = 0 and
 * task_log_help_desk_id set to the item. They are not task logs, so this
 * class does not extend CTask_Log: that class requires a task, updates the
 * task's progress and hours, and checks permissions against the task.
 *
 * Every lookup here is limited to Help Desk rows, so this class can never
 * load, change or delete a log that belongs to a task.
 */
class CHelpDesk_Log extends w2p_Core_BaseObject
{
    public $task_log_id = null;
    public $task_log_task = 0;
    public $task_log_help_desk_id = null;
    public $task_log_name = null;
    public $task_log_description = null;
    public $task_log_creator = null;
    public $task_log_hours = 0;
    public $task_log_date = null;
    public $task_log_costcode = null;
    public $task_log_project = 0;
    public $task_log_company = 0;
    public $task_log_created = null;
    public $task_log_updated = null;
    public $task_log_record_creator = null;

    /** 'Create' or 'Update', for the history entry (BaseObject's is private). */
    private $logEvent = 'Update';

    public function __construct()
    {
        parent::__construct('task_log', 'task_log_id', 'helpdesk');
    }

    public function load($oid = null, $strip = true)
    {
        $loaded = parent::load($oid, $strip);

        if ($loaded && (0 != (int) $this->task_log_task || 1 > (int) $this->task_log_help_desk_id)) {
            // Not a Help Desk log.
            foreach (array_keys(get_object_vars($this)) as $field) {
                if (0 === strpos($field, 'task_log_')) {
                    $this->$field = null;
                }
            }
            return false;
        }

        return $loaded;
    }

    public function w2PTrimAll()
    {
        $description = $this->task_log_description;
        parent::w2PTrimAll();
        $this->task_log_description = $description;
    }

    public function isValid()
    {
        $baseErrorMsg = get_class($this) . '::store-check failed - ';

        if (1 > (int) $this->task_log_help_desk_id || null === $this->getItem()) {
            $this->_error['task_log_help_desk_id'] = $baseErrorMsg . 'help desk item is not set';
        }
        if ('' == trim((string) $this->task_log_name)) {
            $this->_error['task_log_name'] = $baseErrorMsg . 'task log name is not set';
        }

        return (count($this->_error)) ? false : true;
    }

    /**
     * Adding a log to an item is an edit of that item.
     */
    public function canCreate()
    {
        return (bool) $this->_perms->checkModuleItem($this->_tbl_module, 'edit', (int) $this->task_log_help_desk_id);
    }

    /**
     * You may change a log if you wrote it, recorded it, or may edit its item.
     * The check uses the log as stored, never values bound from the request,
     * and a log can't be moved to another item.
     */
    public function canEdit()
    {
        $stored = $this->getStoredLog();
        if (null === $stored) {
            return false;
        }
        if ((int) $this->task_log_help_desk_id != $stored['task_log_help_desk_id']) {
            return false;
        }

        return $this->canChangeStoredLog($stored);
    }

    public function canDelete($notUsed = '', $oid = null, $joins = null)
    {
        if ($oid) {
            $this->task_log_id = (int) $oid;
        }
        $stored = $this->getStoredLog();
        if (null === $stored || !$this->canChangeStoredLog($stored)) {
            $this->_error['noDeletePermission'] = $this->_AppUI->_('noDeletePermission');
            return false;
        }

        return true;
    }

    public function canView()
    {
        return (bool) $this->_perms->checkModuleItem($this->_tbl_module, 'view', (int) $this->task_log_help_desk_id);
    }

    protected function hook_preStore()
    {
        $q = $this->_getQuery();
        $this->task_log_task = 0;
        $this->task_log_updated = $q->dbfnNowWithTZ();

        // Who the log is for and who recorded it are never taken from the
        // request on an edit; the recorder of a new log is the current user.
        $stored = $this->getStoredLog();
        if (null !== $stored) {
            $this->task_log_creator        = $stored['task_log_creator'];
            $this->task_log_record_creator = $stored['task_log_record_creator'];
        } else {
            $this->task_log_creator        = $this->currentUserId();
            $this->task_log_record_creator = $this->currentUserId();
        }

        $item = $this->getItem();
        $this->task_log_project = (int) ($item['item_project_id'] ?? 0);
        $this->task_log_company = (int) ($item['item_company_id'] ?? 0);

        $date = new w2p_Utilities_Date($this->task_log_date ? $this->task_log_date : null);
        $this->task_log_date = $date->format(FMT_DATETIME_MYSQL);

        $hours = (string) $this->task_log_hours;
        if (false !== strpos($hours, ':')) {
            list($h, $m) = explode(':', $hours, 2);
            $hours = (int) $h + ((int) $m / 60);
        }
        $this->task_log_hours = max(0, (float) $hours);
        $this->task_log_costcode = (string) $this->task_log_costcode;

        return parent::hook_preStore();
    }

    protected function hook_preCreate()
    {
        $q = $this->_getQuery();
        $this->task_log_created = $q->dbfnNowWithTZ();
        $this->logEvent = 'Create';

        return parent::hook_preCreate();
    }

    protected function hook_preUpdate()
    {
        $this->logEvent = 'Update';

        return parent::hook_preUpdate();
    }

    /**
     * The parent hook stores custom fields for the module from $_POST. Those
     * belong to the item, not to this log, so only record the history.
     */
    protected function hook_postStore()
    {
        addHistory($this->_tbl, $this->task_log_id, $this->logEvent, $this->task_log_name, $this->getProjectId());

        return $this;
    }

    /**
     * The parent hook deletes the module's custom field values for this id,
     * which would hit the Help Desk item with the same id.
     */
    protected function hook_postDelete()
    {
        addHistory($this->_tbl, $this->_old_key, 'delete', '', $this->_old_project);

        return $this;
    }

    /**
     * The creator, recorder and item of this log as stored, or null when the
     * id is new or isn't a Help Desk log.
     *
     * @return array{task_log_creator: int, task_log_record_creator: int, task_log_help_desk_id: int}|null
     */
    protected function getStoredLog()
    {
        if ((int) $this->task_log_id < 1) {
            return null;
        }

        $q = $this->_getQuery();
        $q->addTable('task_log');
        $q->addQuery('task_log_creator, task_log_record_creator, task_log_help_desk_id');
        $q->addWhere('task_log_id = ' . (int) $this->task_log_id);
        $q->addWhere('task_log_task = 0');
        $q->addWhere('task_log_help_desk_id > 0');
        $row = $q->loadHash();
        if (!is_array($row) || !isset($row['task_log_help_desk_id'])) {
            return null;
        }

        return array(
            'task_log_creator'        => (int) $row['task_log_creator'],
            'task_log_record_creator' => (int) $row['task_log_record_creator'],
            'task_log_help_desk_id'   => (int) $row['task_log_help_desk_id'],
        );
    }

    protected function canChangeStoredLog(array $stored)
    {
        $user_id = $this->currentUserId();

        return $user_id == $stored['task_log_creator']
            || $user_id == $stored['task_log_record_creator']
            || (bool) $this->_perms->checkModuleItem($this->_tbl_module, 'edit', $stored['task_log_help_desk_id']);
    }

    /**
     * @return array{item_project_id: int, item_company_id: int}|null
     */
    protected function getItem()
    {
        $q = $this->_getQuery();
        $q->addTable('helpdesk_items');
        $q->addQuery('item_project_id, item_company_id');
        $q->addWhere('item_id = ' . (int) $this->task_log_help_desk_id);
        $row = $q->loadHash();

        return is_array($row) && count($row) ? $row : null;
    }

    private function currentUserId()
    {
        return (int) $this->_AppUI->user_id;
    }
}
