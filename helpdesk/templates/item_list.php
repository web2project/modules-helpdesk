<?php
/**
 * A list of tickets: the Help Desk tabs (My Open, Opened Today, Closed
 * Today, Watched Tickets) and a project's Help Desk tab.
 *
 * From vw_idx_handler() and vw_idx_watched.php: $items, $ist, $ipr, $format,
 * $showUpdated (the Updated column, from the status date), $dateTitle and
 * $dateField (a last column with that date, or no column when $dateTitle
 * is '').
 */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}
?>
<div class="table-responsive position-relative" tabindex="0" role="region" aria-label="<?php echo $AppUI->_('Help Desk Items'); ?>">
<table class="tbl list table table-sm">
  <thead>
  <tr>
    <th class="text-nowrap"><?php echo $AppUI->_('Number'); ?></th>
    <th><?php echo $AppUI->_('Requestor'); ?></th>
    <th><?php echo $AppUI->_('Title'); ?></th>
    <th><?php echo $AppUI->_('Summary'); ?></th>
    <th class="text-nowrap"><?php echo $AppUI->_('Assigned To'); ?></th>
    <th><?php echo $AppUI->_('Status'); ?></th>
    <th><?php echo $AppUI->_('Priority'); ?></th>
    <?php if ($showUpdated) { ?>
    <th><?php echo $AppUI->_('Updated'); ?></th>
    <?php } ?>
    <th><?php echo $AppUI->_('Project'); ?></th>
    <?php if ('' != $dateTitle) { ?>
    <th class="text-nowrap"><?php echo $dateTitle; ?></th>
    <?php } ?>
  </tr>
  </thead>
  <tbody>
  <?php foreach ($items as $row) { ?>
  <tr>
    <td class="text-nowrap">
      <strong><a href="?m=helpdesk&amp;a=view&amp;item_id=<?php echo (int) $row['item_id']; ?>"><?php echo (int) $row['item_id']; ?></a></strong>
      <?php echo w2PshowImage('ct' . (int) $row['item_calltype'] . '.png', 15, 17, '', '', 'helpdesk'); ?>
    </td>
    <td class="text-nowrap">
      <?php if ($row['item_requestor_email']) { ?>
      <a href="mailto:<?php echo hd_e($row['item_requestor_email']); ?>"><?php echo hd_e($row['item_requestor']); ?></a>
      <?php } else { ?>
      <?php echo hd_e($row['item_requestor']); ?>
      <?php } ?>
    </td>
    <td class="w-25"><a href="?m=helpdesk&amp;a=view&amp;item_id=<?php echo (int) $row['item_id']; ?>"><?php echo hd_item_title($row['item_id'], $row['item_title']); ?></a></td>
    <td><?php echo hd_e(substr((string) $row['item_summary'], 0, max(strpos((string) $row['item_summary'] . "\n", "\n"), 80))); ?></td>
    <td class="text-center text-nowrap">
      <?php if ($row['item_assigned_to']) { ?>
      <a href="mailto:<?php echo hd_e(hd_user_email($row['item_assigned_to'])); ?>"><?php echo hd_e($row['assigned_fullname']); ?></a>
      <?php } else { ?>
      <?php echo $row['assigned_fullname'] ? hd_e($row['assigned_fullname']) : '-'; ?>
      <?php } ?>
    </td>
    <td class="text-center text-nowrap"><?php echo $AppUI->_($ist[$row['item_status']] ?? ''); ?></td>
    <td class="text-center text-nowrap"><?php echo $AppUI->_($ipr[$row['item_priority']] ?? ''); ?></td>
    <?php if ($showUpdated) { ?>
    <td class="text-center text-nowrap"><?php echo empty($row['sd']) ? '' : hd_e(hd_user_date($row['sd'])->format($format)); ?></td>
    <?php } ?>
    <?php if ($row['project_id']) { ?>
    <td class="text-center text-nowrap" style="background-color: #<?php echo hd_e($row['project_color_identifier']); ?>;">
      <a href="./index.php?m=projects&amp;a=view&amp;project_id=<?php echo (int) $row['project_id']; ?>" style="color: <?php echo bestColor($row['project_color_identifier']); ?>;"><?php echo hd_e($row['project_name']); ?></a>
    </td>
    <?php } else { ?>
    <td class="text-center">-</td>
    <?php } ?>
    <?php if ('' != $dateTitle) { ?>
    <td class="text-nowrap"><?php echo empty($row[$dateField]) ? '' : hd_e(hd_user_date($row[$dateField])->format($format)); ?></td>
    <?php } ?>
  </tr>
  <?php } ?>
  <?php if (!count($items)) { ?>
  <tr>
    <td colspan="<?php echo 8 + ($showUpdated ? 1 : 0) + ('' != $dateTitle ? 1 : 0); ?>"><?php echo $AppUI->_('No data available'); ?></td>
  </tr>
  <?php } ?>
  </tbody>
</table>
</div>
