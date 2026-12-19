<?php /* $Id: tasklist.php 156 2008-04-11 15:47:40Z pedroix $ $URL: https://web2project.svn.sourceforge.net/svnroot/web2project/trunk/modules/reports/reports/tasklist.php $ */
if (!defined('W2P_BASE_DIR')) {
	die('You should not access this file directly');
}
/**
 *
* Generates a report of the helpdesk logs for given dates including task logs
* Based on the original report tasklist.php by jcgonz
*/
global $AppUI, $cal_sdf;
$AppUI->getTheme()->loadCalendarJS();

$do_report = w2PgetParam($_POST, 'do_report', 0);
$log_all = w2PgetParam($_POST, 'log_all', 0);
$log_ignore = w2PgetParam($_POST, 'log_ignore', 0);
$days = w2PgetParam($_POST, 'days', 30);

$list_start_date = w2PgetParam($_POST, 'list_start_date', 0);
$list_end_date = w2PgetParam($_POST, 'list_end_date', 0);

$period = w2PgetParam($_POST, 'period', 0);
$period_value = w2PgetParam($_POST, 'pvalue', 1);
if ($period) {
	$today = new w2p_Utilities_Date();
	$ts = $today->format(FMT_TIMESTAMP_DATE);
	if (strtok($period, ' ') == $AppUI->_('Next')) {
		$sign = + 1;
	} else {
		$sign = -1;
	}

	$day_word = strtok(' ');
	if ($day_word == $AppUI->_('Day')) {
		$days = $period_value;
	} elseif ($day_word == $AppUI->_('Week')) {
		$days = 7 * $period_value;
	} elseif ($day_word == $AppUI->_('Month')) {
		$days = 30 * $period_value;
	}

	$start_date = new w2p_Utilities_Date($ts);
	$end_date = new w2p_Utilities_Date($ts);

	if ($sign > 0) {
		$end_date->addDays((int) $days);
	} else {
		$start_date->addDays(-(int) $days);
	}

	$do_report = 1;

} else {
	// create Date objects from the datetime fields
	$start_date = intval($list_start_date) ? new w2p_Utilities_Date($list_start_date) : new w2p_Utilities_Date();
	$end_date = intval($list_end_date) ? new w2p_Utilities_Date($list_end_date) : new w2p_Utilities_Date();
}

if (!$period && !$list_start_date) {
	$start_date->addDays(-14);
}
$end_date->setTime(23, 59, 59);

?>
<script>
function setDate( frm_name, f_date ) {
	fld_date = eval( 'document.' + frm_name + '.' + f_date );
	fld_real_date = eval( 'document.' + frm_name + '.' + 'list_' + f_date );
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

  // Tickets whose requestor or assignee isn't a user are listed too, with
  // the requestor's name as it was typed.
  $q = new w2p_Database_Query;
  $q->addTable('helpdesk_items','hi');
  $q->leftJoin('users', 'ru', 'ru.user_id = hi.item_requestor_id AND hi.item_requestor_id > 0');
  $q->leftJoin('contacts', 'rc', 'rc.contact_id = ru.user_contact');
  $q->leftJoin('users', 'au', 'au.user_id = hi.item_assigned_to');
  $q->leftJoin('contacts', 'ac', 'ac.contact_id = au.user_contact');
  $q->addQuery('hi.*, COALESCE(CONCAT(rc.contact_first_name, " ", rc.contact_last_name), hi.item_requestor) requested_by,
                CONCAT(ac.contact_first_name, " " , ac.contact_last_name) assigned_to');
  $q->addWhere(getItemPerms());

  if ($project_id) {
  	$q->addWhere('(hi.item_project_id = ' . (int) $project_id . ' OR hi.item_project_id = 0)');
  }

	if (!$log_all) {
    $q->addWhere('hi.item_created >= \'' . $AppUI->convertToSystemTZ($start_date->format(FMT_DATETIME_MYSQL)) . '\'');
    $q->addWhere('hi.item_created <= \'' . $AppUI->convertToSystemTZ($end_date->format(FMT_DATETIME_MYSQL)) . '\'');
	}

	$q->addOrder('hi.item_id');
	$Task_List = $q->loadList();

	$ist = w2PgetSysVal('HelpDeskStatus');
	$ipr = w2PgetSysVal('HelpDeskPriority');
	// Open tickets, each followed by its logs
	$reportRows = array();
	foreach ($Task_List as $Tasks) {
		if (isset($ist[$Tasks['item_status']]) && 'Closed' == $ist[$Tasks['item_status']]) {
			continue;
		}
		$reportRows[] = array(
			'number' => $Tasks['item_id'],
			'date' => hd_user_date($Tasks['item_created'])->format($df),
			'who' => $Tasks['requested_by'],
			'title' => hd_item_title($Tasks['item_id'], $Tasks['item_title']),
			'text' => $Tasks['item_summary'],
			'assigned' => $Tasks['assigned_to'],
			'status' => isset($ist[$Tasks['item_status']]) ? $AppUI->_($ist[$Tasks['item_status']]) : '',
			'priority' => isset($ipr[$Tasks['item_priority']]) ? $AppUI->_($ipr[$Tasks['item_priority']]) : '',
			'log' => false,
		);

		$q = new w2p_Database_Query;
		$q->addQuery('tl.task_log_date, tl.task_log_description, concat(rc.contact_first_name, " ", rc.contact_last_name) created_by');
		$q->addTable('task_log','tl');
		$q->addTable('users','ru');
		$q->addTable('contacts','rc');
		$q->addWhere('tl.task_log_help_desk_id = ' . (int) $Tasks['item_id']);
		$q->addWhere('ru.user_id = tl.task_log_creator');
		$q->addWhere('rc.contact_id = ru.user_contact');
		$q->addOrder('tl.task_log_id');
		$count = 1;
		foreach ($q->loadList() as $Task_Log) {
			$log_date = new w2p_Utilities_Date($Task_Log['task_log_date']);
			$reportRows[] = array(
				'number' => $Tasks['item_id'] . '/' . $count++,
				'date' => $log_date->format($df),
				'who' => $Task_Log['created_by'],
				'title' => '',
				'text' => $Task_Log['task_log_description'],
				'assigned' => '', 'status' => '', 'priority' => '',
				'log' => true,
			);
		}
	}
}
include hd_template('report_helpdesklist');
