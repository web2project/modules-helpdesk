<?php
/**
 * Report: the hours logged on tickets in a period.
 *
 * From reports/tasklogs.php: $start_date, $end_date, $log_all, $log_ignore,
 * $log_userfilter, $userFilterList, $do_report, $logs (when $do_report),
 * $task_log_costcodes, $company_id, $project_id, $report_type and $df. Its
 * script holds setDate().
 */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}
?>
<form name="editFrm" action="" method="get" accept-charset="utf-8" class="std mb-2">
  <input type="hidden" name="m" value="helpdesk" />
  <input type="hidden" name="a" value="reports" />
  <input type="hidden" name="company_id" value="<?php echo (int) $company_id; ?>" />
  <input type="hidden" name="project_id" value="<?php echo (int) $project_id; ?>" />
  <input type="hidden" name="report_type" value="<?php echo hd_e($report_type); ?>" />
  <div class="d-flex flex-wrap align-items-end gap-2 p-2">
    <div>
      <label for="start_date" class="form-label mb-0"><?php echo $AppUI->_('For period'); ?></label>
      <input type="hidden" name="log_start_date" id="log_start_date" value="<?php echo $start_date ? $start_date->format(FMT_TIMESTAMP_DATE) : ''; ?>" />
      <div class="d-flex align-items-center gap-1">
        <input type="text" name="start_date" id="start_date" onchange="setDate('editFrm', 'start_date');" value="<?php echo $start_date ? hd_e($start_date->format($df)) : ''; ?>" class="text form-control form-control-sm" />
        <a href="javascript: void(0);" aria-label="<?php echo $AppUI->_('Calendar'); ?>" onclick="return showCalendar('start_date', '<?php echo $df; ?>', 'editFrm', null, true)"><img src="<?php echo w2PfindImage('calendar.gif'); ?>" width="24" height="12" alt="<?php echo $AppUI->_('Calendar'); ?>" /></a>
      </div>
    </div>
    <div>
      <label for="end_date" class="form-label mb-0"><?php echo $AppUI->_('to'); ?></label>
      <input type="hidden" name="log_end_date" id="log_end_date" value="<?php echo $end_date ? $end_date->format(FMT_TIMESTAMP_DATE) : ''; ?>" />
      <div class="d-flex align-items-center gap-1">
        <input type="text" name="end_date" id="end_date" onchange="setDate('editFrm', 'end_date');" value="<?php echo $end_date ? hd_e($end_date->format($df)) : ''; ?>" class="text form-control form-control-sm" />
        <a href="javascript: void(0);" aria-label="<?php echo $AppUI->_('Calendar'); ?>" onclick="return showCalendar('end_date', '<?php echo $df; ?>', 'editFrm', null, true)"><img src="<?php echo w2PfindImage('calendar.gif'); ?>" width="24" height="12" alt="<?php echo $AppUI->_('Calendar'); ?>" /></a>
      </div>
    </div>
    <div>
      <label for="log_userfilter" class="form-label mb-0"><?php echo $AppUI->_('User'); ?></label>
      <?php echo hd_select($userFilterList, 'log_userfilter', 'class="text form-select form-select-sm"', $log_userfilter); ?>
    </div>
    <div class="form-check mb-1">
      <input type="checkbox" class="form-check-input" name="log_all" id="log_all"<?php echo $log_all ? ' checked="checked"' : ''; ?> />
      <label class="form-check-label" for="log_all"><?php echo $AppUI->_('Log All'); ?></label>
    </div>
    <div class="form-check mb-1">
      <input type="checkbox" class="form-check-input" name="log_ignore" id="log_ignore"<?php echo $log_ignore ? ' checked="checked"' : ''; ?> />
      <label class="form-check-label" for="log_ignore"><?php echo $AppUI->_('Ignore 0 hours'); ?></label>
    </div>
    <div class="ms-auto">
      <input class="button btn btn-primary btn-sm" type="submit" name="do_report" value="<?php echo $AppUI->_('submit'); ?>" />
    </div>
  </div>
</form>

<?php if ($do_report) {
    $hours = 0.0;
    $amount = 0.0;
    ?>
<div class="table-responsive position-relative" tabindex="0" role="region" aria-label="<?php echo $AppUI->_('Task Logs'); ?>">
<table class="tbl list table table-sm">
  <thead>
  <tr>
    <th><?php echo $AppUI->_('Date'); ?></th>
    <th><?php echo $AppUI->_('Created by'); ?></th>
    <th><?php echo $AppUI->_('Item'); ?></th>
    <th><?php echo $AppUI->_('Summary'); ?></th>
    <th><?php echo $AppUI->_('Description'); ?></th>
    <th><?php echo $AppUI->_('Cost Code'); ?></th>
    <th class="text-end"><?php echo $AppUI->_('Hours'); ?></th>
    <th class="text-end"><?php echo $AppUI->_('Cost'); ?></th>
    <th class="text-end"><?php echo $AppUI->_('Amount'); ?></th>
  </tr>
  </thead>
  <tbody>
  <?php foreach ($logs as $log) {
      $date = new w2p_Utilities_Date($log['task_log_date']);
      $hours += (float) $log['task_log_hours'];
      $amount += (float) $log['amount'];

      // dylan_cuthbert: an automatic translation follows "[translation]"
      $transbrk = "\n[translation]\n";
      $description = (string) $log['task_log_description'];
      $translation = '';
      if (false !== ($pos = strpos($description, $transbrk))) {
          $translation = trim(substr($description, $pos + strlen($transbrk)));
          $description = substr($description, 0, $pos);
      }
      ?>
  <tr>
    <td class="text-nowrap"><?php echo hd_e($date->format($df)); ?></td>
    <td><?php echo hd_e($log['creator']); ?></td>
    <td class="text-center"><a href="index.php?m=helpdesk&amp;a=view&amp;item_id=<?php echo (int) $log['item_id']; ?>"><?php echo (int) $log['item_id']; ?></a></td>
    <td><a href="index.php?m=helpdesk&amp;a=view&amp;tab=1&amp;item_id=<?php echo (int) $log['task_log_help_desk_id']; ?>&amp;task_log_id=<?php echo (int) $log['task_log_id']; ?>"><?php echo hd_e($log['task_log_name']); ?></a></td>
    <td style="overflow-wrap: anywhere;">
      <?php echo str_replace("\n", '<br />', hd_e($description)); ?>
      <?php if ('' !== $translation) { ?>
      <div class="fw-bold text-end"><span title="<?php echo hd_e($translation); ?>" class="hilite">[<?php echo $AppUI->_('translation'); ?>]</span></div>
      <?php } ?>
    </td>
    <td><?php echo isset($task_log_costcodes[$log['task_log_costcode']]) ? hd_e($task_log_costcodes[$log['task_log_costcode']]) : ''; ?></td>
    <td class="text-end"><?php printf('%.2f', $log['task_log_hours']); ?></td>
    <td class="text-end"><?php printf('%.2f', $log['billingcode_value']); ?></td>
    <td class="text-end"><?php printf('%.2f', $log['amount']); ?></td>
  </tr>
  <?php } ?>
  </tbody>
  <tfoot>
  <tr>
    <td class="text-end" colspan="6"><?php echo $AppUI->_('Report Totals'); ?>:</td>
    <td class="text-end"><?php printf('%.2f', $hours); ?></td>
    <td></td>
    <td class="text-end"><?php printf('%.2f', $amount); ?></td>
  </tr>
  </tfoot>
</table>
</div>
<?php } ?>
