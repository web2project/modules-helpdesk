<?php
/**
 * A ticket's Task Logs tab.
 *
 * From vw_logs.php: $logs, $item_id, $canEdit, $task_log_costcodes, $format.
 */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$hours = 0;
?>
<form name="frmDelete2" action="./index.php?m=helpdesk&amp;a=view&amp;tab=0&amp;item_id=<?php echo (int) $item_id; ?>" method="post" accept-charset="utf-8">
  <input type="hidden" name="dosql" value="do_dellog" />
  <input type="hidden" name="del" value="1" />
  <input type="hidden" name="task_log_id" value="0" />
  <input type="hidden" name="task_log_help_desk_id" value="<?php echo (int) $item_id; ?>" />
</form>
<div class="table-responsive position-relative" tabindex="0" role="region" aria-label="<?php echo $AppUI->_('Task Logs'); ?>">
<table class="tbl list table table-sm">
  <thead>
  <tr>
    <?php if ($canEdit) { ?><th><span class="visually-hidden"><?php echo $AppUI->_('Edit'); ?></span></th><?php } ?>
    <th><?php echo $AppUI->_('Date'); ?></th>
    <th><?php echo $AppUI->_('Summary'); ?></th>
    <th><?php echo $AppUI->_('User'); ?></th>
    <th class="text-end"><?php echo $AppUI->_('Hours'); ?></th>
    <th><?php echo $AppUI->_('Cost Code'); ?></th>
    <th class="w-50"><?php echo $AppUI->_('Comments'); ?></th>
    <?php if ($canEdit) { ?><th><span class="visually-hidden"><?php echo $AppUI->_('Delete'); ?></span></th><?php } ?>
  </tr>
  </thead>
  <tbody>
  <?php foreach ($logs as $row) {
      $logDate = intval($row['task_log_date']) ? new w2p_Utilities_Date($row['task_log_date']) : null;
      $hours += (float) $row['task_log_hours'];

      // dylan_cuthbert: an automatic translation follows "[translation]"
      $transbrk = "\n[translation]\n";
      $description = (string) $row['task_log_description'];
      $translation = '';
      if (false !== ($pos = strpos($description, $transbrk))) {
          $translation = trim(substr($description, $pos + strlen($transbrk)));
          $description = substr($description, 0, $pos);
      }
      ?>
  <tr>
    <?php if ($canEdit) { ?>
    <td><a href="?m=helpdesk&amp;a=view&amp;item_id=<?php echo (int) $item_id; ?>&amp;tab=1&amp;task_log_id=<?php echo (int) $row['task_log_id']; ?>"><?php echo w2PshowImage('stock_edit-16.png', 16, 16, $AppUI->_('edit log')); ?></a></td>
    <?php } ?>
    <td class="text-nowrap"><?php echo $logDate ? hd_e($logDate->format($format)) : '-'; ?></td>
    <td><?php echo hd_e($row['task_log_name']); ?></td>
    <td><?php echo hd_e($row['user_username']); ?></td>
    <td class="text-end"><?php echo sprintf('%.2f', $row['task_log_hours']); ?></td>
    <td><?php echo isset($task_log_costcodes[$row['task_log_costcode']]) ? hd_e($task_log_costcodes[$row['task_log_costcode']]) : ''; ?></td>
    <td style="overflow-wrap: anywhere;">
      <?php echo str_replace("\n", '<br />', hd_e($description)); ?>
      <?php if ('' !== $translation) { ?>
      <div class="fw-bold text-end"><span title="<?php echo hd_e($translation); ?>" class="hilite">[<?php echo $AppUI->_('translation'); ?>]</span></div>
      <?php } ?>
    </td>
    <?php if ($canEdit) { ?>
    <td><a href="javascript:delIt2(<?php echo (int) $row['task_log_id']; ?>);" title="<?php echo $AppUI->_('delete log'); ?>"><?php echo w2PshowImage('icons/stock_delete-16.png', 16, 16, $AppUI->_('delete log')); ?></a></td>
    <?php } ?>
  </tr>
  <?php } ?>
  </tbody>
  <tfoot>
  <tr>
    <td colspan="<?php echo $canEdit ? 4 : 3; ?>" class="text-end"><?php echo $AppUI->_('Total Hours'); ?> =</td>
    <td class="text-end"><?php echo sprintf('%.2f', $hours); ?></td>
    <td colspan="<?php echo $canEdit ? 3 : 2; ?>" class="text-end">
      <?php if ($canEdit) { ?>
      <a class="btn btn-primary btn-sm" href="?m=helpdesk&amp;a=view&amp;tab=1&amp;item_id=<?php echo (int) $item_id; ?>"><?php echo $AppUI->_('new log'); ?></a>
      <?php } ?>
    </td>
  </tr>
  </tfoot>
</table>
</div>
