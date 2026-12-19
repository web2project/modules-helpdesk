<?php /* HELPDESK $Id: setup.php,v 1.47 2005/10/07 16:09:10 pedroix Exp $ */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly');
}

/* Help Desk module definitions */
$config = array();
$config['mod_name'] = 'HelpDesk';
$config['mod_version'] = '5.0.1';
$config['mod_directory'] = 'helpdesk';
$config['mod_setup_class'] = 'CSetupHelpDesk';
$config['mod_type'] = 'user';
$config['mod_ui_name'] = 'Help Desk';
$config['mod_ui_icon'] = 'helpdesk.png';
$config['mod_description'] = 'Help Desk is a bug, feature request, complaint and suggestion tracking centre';
$config['mod_config'] = true;
$config['mod_main_class'] = 'CHelpDesk'; // the name of the PHP class used by the module
//This will allow permissions to be applied to this module based on the following database criteria
$config['permissions_item_table'] = 'helpdesk_items';
$config['permissions_item_label'] = 'item_title';
$config['permissions_item_field'] = 'item_id';
$config['requirements'] = array(
    array('require' => 'web2project', 'comparator' => '>=', 'version' => '5'),
    array('require' => 'php',         'comparator' => '>=', 'version' => '8.3'),
);

if (@$a == 'setup') {
print w2PshowModuleConfig( $config );
}

class CSetupHelpDesk extends w2p_System_Setup
{
    /**
     * The value lists the module installs (System Lookup Values), by title.
     */
    const SYSVAL_LISTS = array(
        'HelpDeskPriority' => array('Not Specified', 'Low', 'Normal', 'High'),
        'HelpDeskSeverity' => array('Not Specified', 'No Impact', 'Low', 'Medium', 'High', 'Critical'),
        'HelpDeskCallType' => array('Not Specified', 'Incident', 'Feature Request', 'Account Request', 'Complaint', 'Bug', 'User Support'),
        'HelpDeskSource' => array('Not Specified', 'E-Mail', 'Phone', 'Fax', 'In Person', 'E-Lodged', 'WWW'),
        'HelpDeskService' => array('Not Specified', 'Linux', 'Unix', 'Solaris', 'Windows 2000', 'Windows XP', 'Other'),
        'HelpDeskApplic' => array('Not Specified'),
        'HelpDeskStatus' => array('Unassigned', 'Open', 'Closed', 'On Hold', 'Testing'),
        'HelpDeskAuditTrail' => array('Created', 'Title', 'Requestor Name', 'Requestor E-mail', 'Requestor Phone', 'Assigned To', 'Notify by e-mail', 'Company', 'Project', 'Call Type', 'Call Source', 'Status', 'Priority', 'Severity', 'Service', 'Application', 'Summary', 'Deadline', 'Deleted'),
    );

    public function install()
    {
        if (!$this->_meetsRequirements()) {
            return false;
        }

        $bulk_sql['helpdesk_items'] = "(
            `item_id` int(11) unsigned NOT NULL auto_increment,
            `item_title` varchar(64) NOT NULL default '',
            `item_summary` text,
            `item_calltype` int(3) unsigned NOT NULL default '0',
            `item_source` int(3) unsigned NOT NULL default '0',
            `item_service` varchar(48) NOT NULL default '',
            `item_application` varchar(48) NOT NULL default '',
            `item_priority` int(3) unsigned NOT NULL default '0',
            `item_severity` int(3) unsigned NOT NULL default '0',
            `item_status` int(3) unsigned NOT NULL default '0',
            `item_assigned_to` int(11) NOT NULL default '0',
            `item_created_by` int(11) NOT NULL default '0',
            `item_notify` int(1) DEFAULT '1' NOT NULL ,
            `item_requestor` varchar(48) NOT NULL default '',
            `item_requestor_id` int(11) NOT NULL default '0',
            `item_requestor_email` varchar(128) NOT NULL default '',
            `item_requestor_phone` varchar(30) NOT NULL default '',
            `item_requestor_type` tinyint NOT NULL default '0',
            `item_created` datetime default NULL,
            `item_modified` datetime default NULL,
            `item_parent` int(10) unsigned NOT NULL default '0',
            `item_project_id` int(11) NOT NULL default '0',
            `item_company_id` int(11) NOT NULL default '0',
            `item_task_id` int(11) default '0',
            `item_updated` datetime default NULL,
            `item_deadline` datetime default NULL,
            PRIMARY KEY (item_id)
            ) ENGINE=MyISAM";

        $bulk_sql['helpdesk_item_status'] = "(
            `status_id` int NOT NULL AUTO_INCREMENT,
            `status_item_id` int NOT NULL,
            `status_code` tinyint NOT NULL,
            `status_date` timestamp NOT NULL,
            `status_modified_by` int NOT NULL,
            `status_comment` text,
            PRIMARY KEY (`status_id`)
            ) ENGINE=MyISAM";

        $bulk_sql['helpdesk_item_watchers'] = "(
            `item_id` int(11) NOT NULL default '0',
            `user_id` int(11) NOT NULL default '0',
            `notify` char(1) NOT NULL default ''
            ) ENGINE=MyISAM ";

        // Columns are added with an ALTER TABLE change list (an array), which
        // every 5.x w2p_Database_Query builds. 5.1's Query ignores a string.
        $bulk_sql[] = array('files', 'file_helpdesk_item', 'int(11) DEFAULT 0');

        $bulk_sql[] = array('task_log', 'task_log_help_desk_id', "int(11) NOT NULL default '0' AFTER `task_log_task`");

        $q = $this->_getQuery();
        foreach ($bulk_sql as $table => $definition) {
            // Tables and columns left by an earlier install are kept.
            if (is_int($table)) {
                if ($this->_columnExists($definition[0], $definition[1])) {
                    continue;
                }
            } elseif ($this->_tableExists($table)) {
                continue;
            }
            $q->clear();
            if (is_int($table)) {
                $q->alterTable($definition[0]);
                $q->createDefinition(array(array('action' => 'ADD', 'type' => 'COLUMN',
                    'spec' => '`' . $definition[1] . '` ' . $definition[2])));
            } else {
                $q->createTable($table);
                $q->createDefinition($definition);
            }
            if (!$q->exec()) {
                $this->_errors[] = 'Help Desk install failed: ' . (is_int($table) ? $definition[0] : $table)
                    . ': ' . (new w2p_Database_Connection($GLOBALS['db']))->error();
                return false;
            }
        }

        foreach (self::SYSVAL_LISTS as $title => $values) {
            // Keep a list left by an earlier install rather than doubling it.
            $q = $this->_getQuery();
            $q->addTable('sysvals');
            $q->addQuery('COUNT(*)');
            $q->addWhere('sysval_title = ' . $q->quote($title));
            if ((int) $q->loadResult()) {
                continue;
            }
            foreach ($values as $id => $value) {
                $q = $this->_getQuery();
                $q->addTable('sysvals');
                $q->addInsert('sysval_key_id', 1);
                $q->addInsert('sysval_title', $title);
                $q->addInsert('sysval_value', $value);
                $q->addInsert('sysval_value_id', $id);
                $q->exec();
            }
        }

        return $this->_perms->registerModule('Help Desk', 'helpdesk');
    }

    public function remove()
    {
        $q = $this->_getQuery();
        foreach (array('helpdesk_items', 'helpdesk_item_status', 'helpdesk_item_watchers') as $table) {
            $q->clear();
            $q->dropTable($table);
            $q->exec();
        }
        foreach (array('task_log' => 'task_log_help_desk_id', 'files' => 'file_helpdesk_item') as $table => $column) {
            $q->clear();
            $q->alterTable($table);
            $q->createDefinition(array(array('action' => 'DROP', 'type' => 'COLUMN', 'spec' => $column)));
            $q->exec();
        }

        $q = $this->_getQuery();
        $q->setDelete('sysvals');
        $q->addWhere("sysval_title IN ('" . implode("', '", array_keys(self::SYSVAL_LISTS)) . "')");
        $q->exec();

        // Removes the module's settings and its permissions entry; the core
        // removes the modules row.
        return parent::remove();
    }

    /**
     * Upgrades an installation of 0.3 or later to this version. Each step
     * checks the schema first, so it can be run again after a failure.
     */
    public function upgrade($old_version)
    {
        if (!$this->_meetsRequirements()) {
            return false;
        }
        if (version_compare($old_version, '0.3', '<')) {
            $this->_errors[] = 'Help Desk ' . $old_version . ' is too old to upgrade. Upgrade it to 0.8 under web2project 3 or 4 first.';
            return false;
        }

        // 0.31: watchers
        if (!$this->_tableExists('helpdesk_item_watchers')) {
            if (!$this->_execSql("CREATE TABLE `helpdesk_item_watchers` (
                    `item_id` int(11) NOT NULL default '0',
                    `user_id` int(11) NOT NULL default '0',
                    `notify` char(1) NOT NULL default ''
                    ) ENGINE=MyISAM")) {
                return false;
            }
        }
        if (!$this->_columnExists('files', 'file_helpdesk_item')
                && !$this->_execSql("ALTER TABLE `files` ADD COLUMN `file_helpdesk_item` int(11) DEFAULT 0")) {
            return false;
        }
        // 5.0.1: a 5.0 install on web2project 5.1 added neither column.
        if (!$this->_columnExists('task_log', 'task_log_help_desk_id')
                && !$this->_execSql("ALTER TABLE `task_log` ADD COLUMN `task_log_help_desk_id` int(11) NOT NULL default '0' AFTER `task_log_task`")) {
            return false;
        }

        // 0.4 - 0.6: renamed and new item columns
        if ($this->_columnExists('helpdesk_items', 'item_os')
                && !$this->_execSql("ALTER TABLE `helpdesk_items` CHANGE `item_os` `item_service` varchar(48) NOT NULL default ''")) {
            return false;
        }
        $columns = array('item_updated' => 'datetime default NULL', 'item_deadline' => 'datetime default NULL',
            'item_task_id' => "int(11) default '0'");
        foreach ($columns as $column => $definition) {
            if (!$this->_columnExists('helpdesk_items', $column)
                    && !$this->_execSql("ALTER TABLE `helpdesk_items` ADD `$column` $definition")) {
                return false;
            }
        }

        // 0.8: class name, and the Application list that was never installed
        if (!$this->_execSql("UPDATE `modules` SET `mod_main_class` = 'CHelpDesk' WHERE `mod_main_class` = 'CHelpDeskItem'")) {
            return false;
        }
        $q = $this->_getQuery();
        $q->addTable('sysvals');
        $q->addQuery('COUNT(*)');
        $q->addWhere("sysval_title = 'HelpDeskApplic'");
        if (!(int) $q->loadResult()) {
            $q = $this->_getQuery();
            $q->addTable('sysvals');
            $q->addInsert('sysval_key_id', 1);
            $q->addInsert('sysval_title', 'HelpDeskApplic');
            $q->addInsert('sysval_value', 'Not Specified');
            $q->addInsert('sysval_value_id', 0);
            $q->exec();
        }

        // 5.0: deadlines and status history were saved in the server's time
        // and are now kept in UTC, like the other item dates.
        if (version_compare($old_version, '5.0', '<')) {
            $systemTZ = w2PgetConfig('system_timezone', 'UTC');
            $systemTZ = ('' == $systemTZ) ? 'UTC' : $systemTZ;
            $toUTC = function ($datetime) use ($systemTZ) {
                $ts = new DateTime($datetime, new DateTimeZone($systemTZ));
                $ts->setTimezone(new DateTimeZone('UTC'));
                return $ts->format('Y-m-d H:i:s');
            };
            $updates = array(
                array('helpdesk_items', 'item_id', 'item_deadline'),
                array('helpdesk_item_status', 'status_id', 'status_date'),
            );
            foreach ($updates as $update) {
                list($table, $key, $column) = $update;
                foreach ($this->_loadSql("SELECT `$key`, `$column` FROM `$table` WHERE `$column` IS NOT NULL") as $row) {
                    $q = $this->_getQuery();
                    $q->addTable($table);
                    $q->addUpdate($column, $toUTC($row[$column]));
                    $q->addWhere("$key = " . (int) $row[$key]);
                    $q->exec();
                }
            }
        }

        return true;
    }

    private function _tableExists($table)
    {
        return count($this->_loadSql("SHOW TABLES LIKE '" . $table . "'")) > 0;
    }

    private function _columnExists($table, $column)
    {
        return $this->_tableExists($table)
            && count($this->_loadSql("SHOW COLUMNS FROM `" . $table . "` LIKE '" . $column . "'")) > 0;
    }

    /**
     * Run one raw SQL statement from the upgrade steps.
     *
     * @param string $sql
     * @return bool
     */
    private function _execSql($sql)
    {
        global $db;

        if ($db->Execute($sql)) {
            return true;
        }
        $this->_errors[] = 'Help Desk upgrade failed: ' . $db->ErrorMsg();

        return false;
    }

    /**
     * Load the rows of one raw SQL query from the upgrade steps.
     *
     * @param string $sql
     * @return array
     */
    private function _loadSql($sql)
    {
        global $db;

        $rows = $db->GetAll($sql);

        return is_array($rows) ? $rows : array();
    }

    public function configure()
    {
        global $AppUI;

        $AppUI->redirect("m=helpdesk&a=configure");

        return true;
    }
}
