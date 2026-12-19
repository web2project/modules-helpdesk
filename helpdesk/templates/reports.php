<?php
/**
 * Help Desk Reports: the project the reports are for.
 *
 * From reports.php: $project_list, $project_id, $report_type_var,
 * $selectedLabel and $selectedName. Its script holds changeIt().
 */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}
?>
<form name="changeMe" action="./index.php?m=helpdesk&amp;a=reports<?php echo hd_e($report_type_var); ?>" method="post" accept-charset="utf-8" class="std mb-2">
  <div class="row g-2 p-2 align-items-end">
    <div class="col-12 col-md-6 col-lg-4">
      <label for="project_id" class="form-label mb-0"><?php echo $AppUI->_('Projects'); ?></label>
      <?php echo arraySelect($project_list, 'project_id', 'size="1" class="text form-select form-select-sm" onchange="changeIt(this);"', $project_id, false); ?>
    </div>
    <?php if ('' != $selectedLabel) { ?>
    <div class="col-12 col-md-6 col-lg-8"><?php echo $selectedLabel; ?>: <strong><?php echo hd_e($selectedName); ?></strong></div>
    <?php } ?>
  </div>
</form>
