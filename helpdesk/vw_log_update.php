<?php /* $Id$ */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly');
}

GLOBAL $AppUI, $hditem, $ist, $ict, $HELPDESK_CONFIG,$cal_sdf;
$item_id = w2PgetParam( $_GET, 'item_id', 0 );
$AppUI->getTheme()->loadCalendarJS();

$users = getAllowedUsers();

$task_log_id = intval( w2PgetParam( $_GET, 'task_log_id', 0 ) );
$log = new CHelpDesk_Log();
if ($task_log_id) {
    if (!$log->load( $task_log_id ) || $log->task_log_help_desk_id != $item_id) {
        $AppUI->redirect(ACCESS_DENIED);
    }

    // The log's author or recorder, or someone who may edit the item.
    if (!$log->canEdit()) {
        $AppUI->redirect(ACCESS_DENIED);
    }
} else {
    $log->task_log_help_desk_id = $item_id;
    $log->task_log_name = $hditem['item_title'];
}

// Task Update Form
    $df = $AppUI->getPref( 'SHDATEFORMAT' );
    $log_date = new w2p_Utilities_Date( $log->task_log_date );
?>

<script language="JavaScript">
function updateStatus(obj)
{
  var f = document.editFrm;

  if (obj.options[obj.selectedIndex].value>0) {
    if (f.item_status.selectedIndex==0) {
        f.item_status.selectedIndex=1;
    }
  }
}

<!-- TIMER RELATED SCRIPTS -->
    // please keep these lines on when you copy the source
    // made by: Nicolas - http://www.javascript-page.com
    // adapted by: Juan Carlos Gonzalez jcgonz@users.sourceforge.net

    var timerID       = 0;
    var tStart        = null;
    var total_minutes = -1;

    function UpdateTimer()
    {
       if (timerID) {
          clearTimeout(timerID);
          clockID  = 0;
       }
       // One minute has passed
     total_minutes = total_minutes+1;
       document.getElementById('timerStatus').innerHTML = '( '+total_minutes+' <?php echo $AppUI->_('minutes elapsed'); ?> )';

       // Lets round hours to two decimals
       var total_hours   = Math.round( (total_minutes / 60) * 100) / 100;
       document.editFrm.task_log_hours.value = total_hours;

       timerID = setTimeout('UpdateTimer()', 60000);
    }

    function timerStart()
    {
        if (!timerID) { // this means that it needs to be started
            timerSet();
            button = document.getElementById('timerStartStopButton');
            button.innerHTML = '<?php echo $AppUI->_('Stop'); ?>';
            UpdateTimer();
        } else { // timer must be stoped
            button = document.getElementById('timerStartStopButton');
            button.innerHTML = '<?php echo $AppUI->_('Start'); ?>';
            document.getElementById('timerStatus').innerHTML = '';
            timerStop();
        }
    }

    function timerStop()
    {
       if (timerID) {
          clearTimeout(timerID);
          timerID  = 0;
          total_minutes = total_minutes-1;
       }
    }

    function timerReset()
    {
        document.editFrm.task_log_hours.value = '0.00';
        total_minutes = -1;
    }

    function timerSet()
    {
        total_minutes = Math.round(document.editFrm.task_log_hours.value * 60) -1;
    }

function setDate(frm_name, f_date)
{
    fld_date = eval( 'document.' + frm_name + '.' + f_date );
    fld_real_date = eval( 'document.' + frm_name + '.' + 'task_' + f_date );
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
<!-- END OF TIMER RELATED SCRIPTS -->

<?php include hd_template('log_form'); ?>
