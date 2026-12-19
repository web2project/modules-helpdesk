<?php
/**
 * New Log / Edit Log tab: a log entry with the ticket's status, assignee
 * and call type.
 *
 * From vw_log_update.php: $log, $log_date, $hditem, $item_id, $task_log_id,
 * $users, $ist, $ict and $df. Its script holds setDate(), updateStatus()
 * and the timer.
 */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}
?>
<form name="editFrm" action="?m=helpdesk&amp;a=view&amp;item_id=<?php echo (int) $item_id; ?>" method="post" accept-charset="utf-8" class="addedit helpdesk-log">
  <input type="hidden" name="uniqueid" value="<?php echo uniqid(''); ?>" />
  <input type="hidden" name="dosql" value="do_item_aed" />
  <input type="hidden" name="item_id" value="<?php echo (int) $item_id; ?>" />
  <input type="hidden" name="task_log" value="1" />
  <input type="hidden" name="task_log_id" value="<?php echo (int) $log->task_log_id; ?>" />
  <input type="hidden" name="task_log_help_desk_id" value="<?php echo (int) $item_id; ?>" />
  <input type="hidden" name="task_log_creator" value="<?php echo (int) $AppUI->user_id; ?>" />
  <div class="row g-3 p-2">
    <div class="col-12 col-md-5">
      <div class="mb-2">
        <label for="log_date" class="form-label"><?php echo $AppUI->_('Date'); ?></label>
        <input type="hidden" name="task_log_date" id="task_log_date" value="<?php echo $log_date ? $log_date->format(FMT_TIMESTAMP_DATE) : ''; ?>" />
        <div class="d-flex align-items-center gap-1">
          <input type="text" name="log_date" id="log_date" onchange="setDate('editFrm', 'log_date');" value="<?php echo $log_date ? hd_e($log_date->format($df)) : ''; ?>" class="text form-control form-control-sm" />
          <a href="javascript: void(0);" aria-label="<?php echo $AppUI->_('Calendar'); ?>" onclick="return showCalendar('log_date', '<?php echo $df; ?>', 'editFrm', null, true)">
            <img src="<?php echo w2PfindImage('calendar.gif'); ?>" width="24" height="12" alt="<?php echo $AppUI->_('Calendar'); ?>" />
          </a>
        </div>
      </div>
      <div class="mb-2">
        <label for="item_status" class="form-label"><?php echo $AppUI->_('Status'); ?></label>
        <?php echo arraySelect($ist, 'item_status', 'size="1" class="text form-select form-select-sm"', $hditem['item_status'] ?? '', true); ?>
      </div>
      <div class="mb-2">
        <label for="item_assigned_to" class="form-label"><?php echo $AppUI->_('Assigned to'); ?></label>
        <?php echo hd_select(arrayMerge(array(0 => ''), $users), 'item_assigned_to', 'size="1" class="text form-select form-select-sm" onchange="updateStatus(this)"', $hditem['item_assigned_to'] ?? ''); ?>
      </div>
      <div class="mb-2">
        <label for="item_calltype" class="form-label"><?php echo $AppUI->_('Call Type'); ?></label>
        <?php echo arraySelect($ict, 'item_calltype', 'size="1" class="text form-select form-select-sm"', $hditem['item_calltype'] ?? '', true); ?>
      </div>
      <div class="mb-2">
        <label for="task_log_hours" class="form-label d-block"><?php echo $AppUI->_('Hours Worked'); ?></label>
        <div class="d-flex flex-wrap align-items-center gap-1">
          <input type="text" class="text form-control form-control-sm text-end w-auto" name="task_log_hours" id="task_log_hours" value="<?php echo hd_e($log->task_log_hours); ?>" maxlength="8" size="4" />
          <button type="button" class="button btn btn-outline-secondary btn-sm" onclick="timerStart()"><span id="timerStartStopButton"><?php echo $AppUI->_('Start'); ?></span></button>
          <button type="button" class="button btn btn-outline-secondary btn-sm" onclick="timerReset()"><span id="timerResetButton"><?php echo $AppUI->_('Reset'); ?></span></button>
          <span id="timerStatus" aria-live="polite"></span>
        </div>
      </div>
    </div>
    <div class="col-12 col-md-7">
      <div class="mb-2">
        <label for="task_log_name" class="form-label"><?php echo $AppUI->_('Summary'); ?></label>
        <input type="text" class="text form-control form-control-sm" name="task_log_name" id="task_log_name" value="<?php echo hd_e($log->task_log_name); ?>" maxlength="255" />
      </div>
      <div class="mb-2">
        <label for="task_log_description" class="form-label"><?php echo $AppUI->_('Description'); ?></label>
        <textarea name="task_log_description" id="task_log_description" class="textarea form-control" rows="7"><?php echo hd_e($log->task_log_description); ?></textarea>
      </div>
    </div>
    <div class="col-12 text-end">
      <input type="submit" class="button btn btn-primary btn-sm" value="<?php echo $AppUI->_($task_log_id ? 'update task log' : 'create log'); ?>" />
    </div>
  </div>
</form>
