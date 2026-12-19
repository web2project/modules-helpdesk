<?php
/**
 * Report: the open tickets created in a period, each with its logs.
 *
 * From reports/helpdesklist.php: $start_date, $end_date, $log_all,
 * $do_report, $reportRows (when $do_report), $project_id, $report_type and
 * $df. Its script holds setDate().
 */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}
?>
<form name="editFrm" action="index.php?m=helpdesk&amp;a=reports" method="post" accept-charset="utf-8" class="std mb-2">
  <input type="hidden" name="project_id" value="<?php echo (int) $project_id; ?>" />
  <input type="hidden" name="report_type" value="<?php echo hd_e($report_type); ?>" />
  <div class="p-2">
    <fieldset class="mb-2">
      <legend class="form-label fs-6 mb-1"><?php echo $AppUI->_('Default Actions'); ?></legend>
      <div class="d-flex flex-wrap align-items-center gap-1">
        <input class="button btn btn-outline-secondary btn-sm" type="submit" name="period" value="<?php echo $AppUI->_('Previous Month'); ?>" />
        <input class="button btn btn-outline-secondary btn-sm" type="submit" name="period" value="<?php echo $AppUI->_('Previous Week'); ?>" />
        <input class="button btn btn-outline-secondary btn-sm" type="submit" name="period" value="<?php echo $AppUI->_('Previous Day'); ?>" />
        <input class="button btn btn-outline-secondary btn-sm" type="submit" name="period" value="<?php echo $AppUI->_('Next Day'); ?>" />
        <input class="button btn btn-outline-secondary btn-sm" type="submit" name="period" value="<?php echo $AppUI->_('Next Week'); ?>" />
        <input class="button btn btn-outline-secondary btn-sm" type="submit" name="period" value="<?php echo $AppUI->_('Next Month'); ?>" />
        <label for="pvalue" class="visually-hidden"><?php echo $AppUI->_('How many'); ?></label>
        <input class="text form-control form-control-sm w-auto" type="number" min="1" size="2" name="pvalue" id="pvalue" value="1" />
        <span><?php echo $AppUI->_('value for the previous buttons'); ?></span>
      </div>
    </fieldset>
    <div class="d-flex flex-wrap align-items-end gap-2">
      <div>
        <label for="start_date" class="form-label mb-0"><?php echo $AppUI->_('For period'); ?></label>
        <input type="hidden" name="list_start_date" id="list_start_date" value="<?php echo $start_date ? $start_date->format(FMT_TIMESTAMP_DATE) : ''; ?>" />
        <div class="d-flex align-items-center gap-1">
          <input type="text" name="start_date" id="start_date" onchange="setDate('editFrm', 'start_date');" value="<?php echo $start_date ? hd_e($start_date->format($df)) : ''; ?>" class="text form-control form-control-sm" />
          <a href="javascript: void(0);" aria-label="<?php echo $AppUI->_('Calendar'); ?>" onclick="return showCalendar('start_date', '<?php echo $df; ?>', 'editFrm', null, true)"><img src="<?php echo w2PfindImage('calendar.gif'); ?>" width="24" height="12" alt="<?php echo $AppUI->_('Calendar'); ?>" /></a>
        </div>
      </div>
      <div>
        <label for="end_date" class="form-label mb-0"><?php echo $AppUI->_('to'); ?></label>
        <input type="hidden" name="list_end_date" id="list_end_date" value="<?php echo $end_date ? $end_date->format(FMT_TIMESTAMP_DATE) : ''; ?>" />
        <div class="d-flex align-items-center gap-1">
          <input type="text" name="end_date" id="end_date" onchange="setDate('editFrm', 'end_date');" value="<?php echo $end_date ? hd_e($end_date->format($df)) : ''; ?>" class="text form-control form-control-sm" />
          <a href="javascript: void(0);" aria-label="<?php echo $AppUI->_('Calendar'); ?>" onclick="return showCalendar('end_date', '<?php echo $df; ?>', 'editFrm', null, true)"><img src="<?php echo w2PfindImage('calendar.gif'); ?>" width="24" height="12" alt="<?php echo $AppUI->_('Calendar'); ?>" /></a>
        </div>
      </div>
      <div class="form-check mb-1">
        <input type="checkbox" class="form-check-input" name="log_all" id="log_all"<?php echo $log_all ? ' checked="checked"' : ''; ?> />
        <label class="form-check-label" for="log_all"><?php echo $AppUI->_('Log All'); ?></label>
      </div>
      <div class="ms-auto">
        <input class="button btn btn-primary btn-sm" type="submit" name="do_report" value="<?php echo $AppUI->_('submit'); ?>" />
      </div>
    </div>
  </div>
</form>

<?php if ($do_report) { ?>
<div class="std p-2">
  <p class="mb-2"><?php echo $log_all ? $AppUI->_('All open entries')
      : $AppUI->_('Call Log entries for ticket created from') . ' ' . hd_e($start_date->format($df)) . ' ' . $AppUI->_('to') . ' ' . hd_e($end_date->format($df)); ?></p>
  <div class="table-responsive position-relative" tabindex="0" role="region" aria-label="<?php echo $AppUI->_('Help Desk Items'); ?>">
  <table class="tbl list table table-sm">
    <thead>
    <tr>
      <th><?php echo $AppUI->_('Number'); ?></th>
      <th><?php echo $AppUI->_('Created On'); ?></th>
      <th><?php echo $AppUI->_('Created By'); ?></th>
      <th><?php echo $AppUI->_('Title'); ?></th>
      <th class="w-25"><?php echo $AppUI->_('Summary'); ?></th>
      <th><?php echo $AppUI->_('Assigned To'); ?></th>
      <th><?php echo $AppUI->_('Status'); ?></th>
      <th><?php echo $AppUI->_('Priority'); ?></th>
    </tr>
    </thead>
    <tbody>
    <?php foreach ($reportRows as $row) { ?>
    <tr<?php echo $row['log'] ? ' class="small"' : ''; ?>>
      <td class="text-end"><?php echo hd_e($row['number']); ?></td>
      <td class="text-nowrap"><?php echo hd_e($row['date']); ?></td>
      <td><?php echo hd_e($row['who']); ?></td>
      <td><?php echo $row['title']; ?></td>
      <td style="overflow-wrap: anywhere;"><?php echo hd_e($row['text']); ?></td>
      <td><?php echo hd_e($row['assigned']); ?></td>
      <td><?php echo $row['status']; ?></td>
      <td><?php echo $row['priority']; ?></td>
    </tr>
    <?php } ?>
    <?php if (!count($reportRows)) { ?>
    <tr><td colspan="8"><?php echo $AppUI->_('No data available'); ?></td></tr>
    <?php } ?>
    </tbody>
  </table>
  </div>
</div>
<?php } ?>
