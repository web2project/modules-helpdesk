<?php /* $Id: tasklogs.php 156 2008-04-11 15:47:40Z pedroix $ $URL: https://web2project.svn.sourceforge.net/svnroot/web2project/trunk/modules/reports/reports/tasklogs.php $ */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly.');
}

/**
 * Generates a report of the task logs for given dates
 */
global $AppUI, $cal_sdf;
$AppUI->getTheme()->loadCalendarJS();

$perms = &$AppUI->acl();
if (!$perms->checkModule('task_log', 'view')) {
    $AppUI->redirect(ACCESS_DENIED);
}
$do_report = w2PgetParam($_GET, 'do_report', 0);
$log_all = w2PgetParam($_GET, 'log_all', 0);
$log_ignore = w2PgetParam($_GET, 'log_ignore', 0);
$log_userfilter = w2PgetParam($_GET, 'log_userfilter', '0');
$company_id = (int) w2PgetParam($_GET, 'company_id', 0);

$log_start_date = w2PgetParam($_GET, 'log_start_date', 0);
$log_end_date = w2PgetParam($_GET, 'log_end_date', 0);

// create Date objects from the datetime fields
$start_date = intval($log_start_date) ? new w2p_Utilities_Date($log_start_date) : new w2p_Utilities_Date();
$end_date = intval($log_end_date) ? new w2p_Utilities_Date($log_end_date) : new w2p_Utilities_Date();

if (!$log_start_date) {
	$start_date->addDays(-14);
}
$end_date->setTime(23, 59, 59);

// Lets check cost codes
$q = new w2p_Database_Query;
$q->addTable('billingcode');
$q->addQuery('billingcode_id, billingcode_name');

$task_log_costcodes[0] = $AppUI->_('None');
$rows = $q->loadList();
$nums = 0;
if ($rows) {
	$nums = count($rows);
}
foreach ($rows as $row) {
	$task_log_costcodes[$row['billingcode_id']] = $row['billingcode_name'];
}

?>
<script>
function setDate( frm_name, f_date ) {
	fld_date = eval( 'document.' + frm_name + '.' + f_date );
	fld_real_date = eval( 'document.' + frm_name + '.' + 'log_' + f_date );
	if (fld_date.value.length>0) {
      if ((parseDate(fld_date.value))==null) {
            alert('The Date/Time you typed does not match your prefered format, please retype.');
            fld_real_date.value = '';
            fld_date.style.backgroundColor = 'red';
        } else {
        	fld_real_date.value = formatDate(parseDate(fld_date.value), 'yyyyMMdd');
        	fld_date.value = formatDate(parseDate(fld_date.value), '<?php echo $cal_sdf ?>');
            fld_date.style.backgroundColor = '';
  		}
	} else {
      	fld_real_date.value = '';
	}
}
</script>

<?php
if ($do_report) {

  $q = new w2p_Database_Query;
  $q->addTable('task_log','t');
  $q->addQuery('t.*, item_id, CONCAT_WS(\' \',contact_first_name,contact_last_name) AS creator, billingcode_value, ROUND((billingcode_value * t.task_log_hours), 2) AS amount');
  $q->addJoin('helpdesk_items','ts','ts.item_id = task_log_help_desk_id');
  $q->addJoin('users','u','user_id = task_log_creator');
  $q->addJoin('contacts','','user_contact = contact_id');
  $q->addJoin('projects','','project_id = item_project_id');
  $q->addJoin('companies','c','c.company_id = item_company_id');
  $q->addJoin('billingcode','','billingcode_id = task_log_costcode');
  $q->addWhere('task_log_task = 0 AND task_log_help_desk_id > 0');

	if ($project_id)
		$q->addWhere('project_id = ' . (int)$project_id);

	if ($company_id)
		$q->addWhere('c.company_id = ' . (int)$company_id);

	if (!$log_all) {
    $q->addWhere('task_log_date >= \''.$start_date->format( FMT_DATETIME_MYSQL ).'\'');
    $q->addWhere('task_log_date <= \''.$end_date->format( FMT_DATETIME_MYSQL ).'\'');
	}

	if ($log_ignore) {
    $q->addWhere('task_log_hours > 0');
 	}

	if ($log_userfilter) {
		$q->addWhere('task_log_creator = ' . (int)$log_userfilter);
 	}

	$proj = new CProject;
	$allowedProjects = $proj->getAllowedSQL($AppUI->user_id, 'item_project_id');
	if (count($allowedProjects)) {
		$q->addWhere(implode(' AND ', $allowedProjects));
	}

  $q->addOrder('task_log_date');
  $logs = $q->loadList();
}
$userFilterList = array(0 => $AppUI->_('All users'));
foreach ((array) w2PgetUsersList() as $row) {
	$userFilterList[$row['user_id']] = $row['contact_first_name'] . ' ' . $row['contact_last_name'];
}
include hd_template('report_tasklogs');
