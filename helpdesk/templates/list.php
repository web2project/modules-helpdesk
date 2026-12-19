<?php
/**
 * Help Desk list: the filters and the tickets on this page.
 *
 * From list.php: $selectors (hd_filter() entries), $showFilters, $rows,
 * $total_results, $ist, $ipr, $format, $m and $a.
 */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}
?>
<?php if ($showFilters && count($selectors)) { ?>
<form name="filterFrm" action="index.php" method="get" accept-charset="utf-8" class="std helpdesk-filters mb-2">
  <input type="hidden" name="m" value="<?php echo hd_e($m); ?>" />
  <input type="hidden" name="a" value="<?php echo hd_e($a); ?>" />
  <div class="row g-2 p-2">
    <?php foreach ($selectors as $filter) { ?>
    <div class="col-12 col-sm-6 col-lg-4 col-xl-3">
      <label for="<?php echo hd_e($filter['id']); ?>" class="form-label mb-0"><?php echo $filter['label']; ?></label>
      <?php echo $filter['control']; ?>
    </div>
    <?php } ?>
  </div>
</form>
<?php } ?>

<div class="table-responsive position-relative" tabindex="0" role="region" aria-label="<?php echo $AppUI->_('Help Desk Items'); ?>">
<table class="tbl list table table-sm">
  <thead>
  <tr>
    <th><span class="visually-hidden"><?php echo $AppUI->_('Edit'); ?></span></th>
    <th class="text-nowrap"><?php echo sort_header('item_id', $AppUI->_('Number')); ?></th>
    <th class="text-nowrap"><?php echo sort_header('item_created', $AppUI->_('Opened On')); ?></th>
    <th class="text-nowrap"><?php echo sort_header('item_requestor', $AppUI->_('Requestor')); ?></th>
    <th class="text-nowrap"><?php echo sort_header('item_title', $AppUI->_('Title')); ?></th>
    <th class="text-nowrap"><?php echo sort_header('item_summary', $AppUI->_('Summary')); ?></th>
    <th class="text-nowrap"><?php echo sort_header('item_assigned_to', $AppUI->_('Assigned To')); ?></th>
    <th class="text-nowrap"><?php echo sort_header('item_status', $AppUI->_('Status')); ?></th>
    <th class="text-nowrap"><?php echo sort_header('item_priority', $AppUI->_('Priority')); ?></th>
    <th class="text-nowrap"><?php echo sort_header('item_updated', $AppUI->_('Updated')); ?></th>
    <th class="text-nowrap"><?php echo sort_header('item_deadline', $AppUI->_('Deadline')); ?></th>
    <th class="text-nowrap"><?php echo sort_header('project_name', $AppUI->_('Project')); ?></th>
  </tr>
  </thead>
  <tbody>
  <?php foreach ($rows as $row) {
    $updated = $row['item_updated'] ?: $row['item_modified'];
    ?>
  <tr>
    <td class="text-end text-nowrap">
      <?php if (hditemEditable($row)) { ?>
      <a href="?m=helpdesk&amp;a=addedit&amp;item_id=<?php echo (int) $row['item_id']; ?>"><?php echo w2PshowImage('pencil.gif', 12, 12, $AppUI->_('edit')); ?></a>
      <?php } ?>
    </td>
    <td class="text-nowrap">
      <a href="?m=helpdesk&amp;a=view&amp;item_id=<?php echo (int) $row['item_id']; ?>"><strong><?php echo (int) $row['item_id']; ?></strong></a>
      <?php echo w2PshowImage('ct' . (int) $row['item_calltype'] . '.png', 15, 17, '', '', $m); ?>
    </td>
    <td class="text-nowrap">
      <?php if (null === $row['item_created']) { ?>
      <span title="<?php echo $AppUI->_('Unknown'); ?>">N/A</span>
      <?php } else { ?>
      <span title="<?php echo hd_e(hd_user_date($row['item_created'])->format($format)); ?>"><?php echo get_time_ago($row['item_created']); ?></span>
      <?php } ?>
    </td>
    <td class="text-center text-nowrap">
      <?php if ($row['item_requestor_email']) { ?>
      <a href="mailto:<?php echo hd_e($row['item_requestor_email']); ?>"><?php echo hd_e($row['item_requestor']); ?></a>
      <?php } else { ?>
      <?php echo hd_e($row['item_requestor']); ?>
      <?php } ?>
    </td>
    <td class="w-25"><a href="?m=helpdesk&amp;a=view&amp;item_id=<?php echo (int) $row['item_id']; ?>"><?php echo hd_item_title($row['item_id'], $row['item_title']); ?></a></td>
    <td><?php echo hd_e(substr((string) $row['item_summary'], 0, max(strpos((string) $row['item_summary'] . "\n", "\n"), 70))); ?></td>
    <td class="text-center text-nowrap">
      <?php if ($row['item_assigned_to']) { ?>
      <a href="mailto:<?php echo hd_e(hd_user_email($row['item_assigned_to'])); ?>"><?php echo hd_e($row['assigned_fullname']); ?></a>
      <?php } else { ?>
      <?php echo hd_e($row['assigned_fullname']); ?>
      <?php } ?>
    </td>
    <td class="text-center text-nowrap"><?php echo $AppUI->_($ist[$row['item_status']] ?? ''); ?></td>
    <td class="text-center text-nowrap"><?php echo $AppUI->_($ipr[$row['item_priority']] ?? ''); ?></td>
    <td class="text-center text-nowrap">
      <?php if (null !== $updated) { ?>
      <span title="<?php echo hd_e(hd_user_date($updated)->format($format)); ?>"><?php echo get_time_ago($updated); ?></span>
      <?php } else { ?>
      <span title="<?php echo $AppUI->_('Unknown'); ?>">N/A</span>
      <?php } ?>
    </td>
    <td class="text-center text-nowrap">
      <?php if (2 == (int) $row['item_status']) { // Closed ?>
      <?php } elseif (null !== $row['item_deadline']) { ?>
      <span title="<?php echo hd_e(hd_user_date($row['item_deadline'])->format($format)); ?>"><?php echo get_due_time($row['item_deadline'], 1); ?></span>
      <?php } else { ?>
      <span title="<?php echo $AppUI->_('Unknown'); ?>">N/A</span>
      <?php } ?>
    </td>
    <?php if ($row['project_id']) { ?>
    <td class="text-center text-nowrap" style="background-color: #<?php echo hd_e($row['project_color_identifier']); ?>;">
      <a href="./index.php?m=projects&amp;a=view&amp;project_id=<?php echo (int) $row['project_id']; ?>" style="color: <?php echo bestColor($row['project_color_identifier']); ?>;"><?php echo hd_e($row['project_name']); ?></a>
    </td>
    <?php } else { ?>
    <td class="text-center">-</td>
    <?php } ?>
  </tr>
  <?php } ?>
  </tbody>
  <tfoot>
  <tr>
    <td colspan="12" class="text-center"><?php echo $total_results . ' ' . (($total_results == 1) ? $AppUI->_('Item') : $AppUI->_('Items')) . ' ' . $AppUI->_('found'); ?></td>
  </tr>
  </tfoot>
</table>
</div>
