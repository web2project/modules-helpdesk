<?php
/**
 * Item History tab: the ticket's changes, by day.
 *
 * From vw_history.php: $status_log (this page of it), $paginator, $hditem,
 * $isa, $df, $tf, $tab and $m. view.php's script holds toggle_comment().
 */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$last_date = '';
?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
  <h3 class="h6 mb-0"><?php echo $AppUI->_('Item History'); ?></h3>
  <?php echo $paginator->buildNavigation($AppUI, 'helpdesk', (int) $tab, array('a' => 'view', 'item_id' => (int) $hditem['item_id'])); ?>
</div>
<div class="table-responsive position-relative" tabindex="0" role="region" aria-label="<?php echo $AppUI->_('Item History'); ?>">
<table class="tbl list table table-sm">
  <tbody>
  <?php foreach ((array) $status_log as $log) {
      $log_date = hd_user_date($log['status_date']);
      $date = $log_date->format($df);
      $code = (int) $log['status_code'];
      $what = $AppUI->_($isa[$code] ?? '');
      if ($date != $last_date) {
          $last_date = $date;
          ?>
  <tr>
    <th colspan="3" scope="colgroup" class="text-nowrap"><?php echo hd_e($date); ?>:</th>
  </tr>
      <?php } ?>
  <tr>
    <td class="hilite text-nowrap"><?php echo hd_e($log_date->format($tf)); ?></td>
    <td class="hilite text-nowrap"><?php echo $log['email'] ? '<a href="mailto:' . hd_e($log['email']) . '">' . hd_e($log['modified_by']) . '</a>' : hd_e($log['modified_by']); ?></td>
    <td class="hilite w-100" style="overflow-wrap: anywhere;">
      <?php if (0 == $code || 18 == $code) {
          // Created or Deleted
          echo $what;
      } elseif (16 == $code) {
          // A comment: the first few characters, or all of it
          $id = (int) $log['status_id'];
          ?>
      <a href="javascript:void(0);" onclick="toggle_comment('<?php echo $id; ?>_short'); toggle_comment('<?php echo $id; ?>_long');"><?php echo w2PshowImage('toggle.png', 16, 16, $AppUI->_('show the whole comment'), '', $m); ?></a>
      <span style="display: inline" id="<?php echo $id; ?>_short"><?php echo $what . ' ' . hd_e(substr((string) $log['status_comment'], 0, 8)); ?></span><span style="display: none" id="<?php echo $id; ?>_long"><?php echo $what . ' ' . hd_e($log['status_comment']); ?></span>
      <?php } else {
          echo $what . ' ' . hd_e($log['status_comment']);
      } ?>
    </td>
  </tr>
  <?php } ?>
  </tbody>
</table>
</div>
