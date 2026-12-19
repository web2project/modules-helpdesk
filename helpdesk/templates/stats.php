<?php
/**
 * Help Desk Items tab: how many tickets of each call type have each status.
 *
 * From vw_idx_stats.php: $stats[call type][status] => count, $ict, $ist, $m.
 */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}
?>
<div class="table-responsive position-relative" tabindex="0" role="region" aria-label="<?php echo $AppUI->_('Help Desk Items'); ?>">
<table class="tbl list table table-sm">
  <thead>
  <tr>
    <th colspan="2"><?php echo $AppUI->_('Type'); ?></th>
    <?php foreach ($ist as $k => $v) { ?>
    <th class="text-center"><a href="?m=helpdesk&amp;a=list&amp;item_calltype=-1&amp;item_status=<?php echo (int) $k; ?>" class="hdr"><?php echo $AppUI->_($v); ?></a></th>
    <?php } ?>
  </tr>
  </thead>
  <tbody>
  <?php foreach ($ict as $kct => $vct) { ?>
  <tr>
    <td class="text-center"><?php echo w2PshowImage('ct' . (int) $kct . '.png', 15, 17, $AppUI->_($vct), '', 'helpdesk'); ?></td>
    <th scope="row" class="text-nowrap fw-normal"><a href="?m=helpdesk&amp;a=list&amp;item_calltype=<?php echo (int) $kct; ?>&amp;item_status=-1"><?php echo $AppUI->_($vct); ?></a></th>
    <?php foreach ($ist as $kst => $vst) { ?>
    <td class="text-center"><a href="?m=helpdesk&amp;a=list&amp;item_calltype=<?php echo (int) $kct; ?>&amp;item_status=<?php echo (int) $kst; ?>"><?php echo isset($stats[$kct][$kst]) ? (int) $stats[$kct][$kst] : 0; ?></a></td>
    <?php } ?>
  </tr>
  <?php } ?>
  </tbody>
</table>
</div>
