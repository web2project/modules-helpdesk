<?php
/**
 * A ticket: its details, summary and watchers. The tabs (logs, history)
 * follow it in view.php.
 *
 * From view.php: $hditem, $watchers, $assigned_to_name, $assigned_email,
 * $format, $ict, $ics, $ist, $ipr, $isv, $ios, $iap and $m.
 */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$created = (null !== $hditem['item_created']) ? $hditem['item_created'] : null;
$updated = $hditem['item_updated'] ?: $hditem['item_modified'];
$sysval = function ($list, $key) use ($AppUI) {
    return $AppUI->_(isset($list[$key]) ? $list[$key] : '');
};
?>
<div class="std view helpdesk">
  <div class="column left">
    <h2 class="h6">
      <?php echo $AppUI->_('Item Details'); ?>
      <?php if (null !== $hditem['item_deadline']) { ?>
      <span title="<?php echo $AppUI->_('Deadline') . ': ' . hd_e(hd_user_date($hditem['item_deadline'])->format($format)); ?>">(<?php echo get_due_time($hditem['item_deadline']); ?>)</span>
      <?php } ?>
    </h2>
    <p><?php echo '<label>' . $AppUI->_('Item Created') . ':</label>'; ?>
      <span class="hilite">
        <?php echo $created ? hd_e(hd_user_date($created)->format($format)) : 'N/A'; ?>
        (<span class="text-danger"><?php echo $created ? get_time_ago($created) : 'N/A'; ?></span>)
      </span>
    </p>
    <p><label><?php echo $AppUI->_('Number'); ?>:</label>
      <span class="hilite"><?php echo (int) $hditem['item_id']; ?></span></p>
    <p><label><?php echo $AppUI->_('Title'); ?>:</label>
      <span class="hilite"><?php echo hd_item_title($hditem['item_id'], $hditem['item_title']); ?></span></p>
    <p><label><?php echo $AppUI->_('Requestor'); ?>:</label>
      <span class="hilite"><?php if ($hditem['item_requestor_email']) { ?><a href="mailto:<?php echo hd_e($hditem['item_requestor_email']); ?>"><?php echo hd_e($hditem['item_requestor']); ?></a><?php } else { echo hd_e($hditem['item_requestor']); } ?></span></p>
    <p><label><?php echo $AppUI->_('Requestor Phone'); ?>:</label>
      <span class="hilite"><?php echo hd_e($hditem['item_requestor_phone']); ?></span></p>
    <p><label><?php echo $AppUI->_('Assigned To'); ?>:</label>
      <span class="hilite"><?php if ($assigned_email) { ?><a href="mailto:<?php echo hd_e($assigned_email); ?>"><?php echo hd_e($assigned_to_name); ?></a><?php } else { echo hd_e($assigned_to_name); } ?></span></p>
    <p><label><?php echo $AppUI->_('Company'); ?>:</label>
      <span class="hilite"><?php echo hd_e($hditem['company_name']); ?></span></p>
    <p><label><?php echo $AppUI->_('Project'); ?>:</label>
      <?php if ($hditem['project_id']) { ?>
      <span class="hilite px-1" style="background-color: #<?php echo hd_e($hditem['project_color_identifier']); ?>;"><a href="./index.php?m=projects&amp;a=view&amp;project_id=<?php echo (int) $hditem['project_id']; ?>" style="color: <?php echo bestColor($hditem['project_color_identifier']); ?>;"><?php echo hd_e($hditem['project_name']); ?></a></span>
      <?php } else { ?>
      <span class="hilite">-</span>
      <?php } ?>
    </p>
    <h3 class="h6"><?php echo $AppUI->_('Summary'); ?></h3>
    <p class="hilite w2p-description" style="overflow-wrap: anywhere;"><?php echo str_replace(chr(10), '<br />', linkLinks(hd_e($hditem['item_summary']))); ?></p>
  </div>
  <div class="column right">
    <p><label><?php echo $AppUI->_('Item Updated'); ?>:</label>
      <span class="hilite">
        <?php echo $updated ? hd_e(hd_user_date($updated)->format($format)) : $AppUI->_('Unknown'); ?>
        (<span class="text-danger"><?php echo $updated ? get_time_ago($updated) : 'N/A'; ?></span>)
      </span>
    </p>
    <p><label><?php echo $AppUI->_('Call Type'); ?>:</label>
      <span class="hilite"><?php echo $sysval($ict, $hditem['item_calltype']); ?>
        <?php echo w2PshowImage('ct' . (int) $hditem['item_calltype'] . '.png', 15, 17, '', '', $m); ?></span></p>
    <p><label><?php echo $AppUI->_('Call Source'); ?>:</label>
      <span class="hilite"><?php echo $sysval($ics, $hditem['item_source']); ?></span></p>
    <p><label><?php echo $AppUI->_('Status'); ?>:</label>
      <span class="hilite"><?php echo $sysval($ist, $hditem['item_status']); ?></span></p>
    <p><label><?php echo $AppUI->_('Priority'); ?>:</label>
      <span class="hilite"><?php echo $sysval($ipr, $hditem['item_priority']); ?></span></p>
    <p><label><?php echo $AppUI->_('Severity'); ?>:</label>
      <span class="hilite"><?php echo $sysval($isv, $hditem['item_severity']); ?></span></p>
    <p><label><?php echo $AppUI->_('Service'); ?>:</label>
      <span class="hilite"><?php echo $sysval($ios, $hditem['item_service']); ?></span></p>
    <p><label><?php echo $AppUI->_('Application'); ?>:</label>
      <span class="hilite"><?php echo $sysval($iap, $hditem['item_application']); ?></span></p>
    <h3 class="h6"><?php echo $AppUI->_('Watchers'); ?></h3>
    <p class="hilite">
      <?php
      $links = array();
      foreach ($watchers as $watcher) {
          $links[] = '<a href="mailto:' . hd_e($watcher['contact_email']) . '">' . hd_e($watcher['name']) . '</a>';
      }
      echo $links ? implode(', ', $links) : '-';
      ?>
    </p>
  </div>
</div>
