<?php
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly');
}

global $AppUI, $HELPDESK_CONFIG, $hditem, $isa, $m, $item_id, $tab;

// User's specified format for date and time
$df = $AppUI->getPref('SHDATEFORMAT');
$tf = $AppUI->getPref('TIMEFORMAT');

$isa = w2PgetSysVal( 'HelpDeskAuditTrail' );

$q = new w2p_Database_Query;
$q->addQuery('*, TRIM(CONCAT(co.contact_first_name,\' \',co.contact_last_name)) modified_by');
$q->addQuery('contact_email AS email');
$q->addTable('helpdesk_item_status','h');
$q->addJoin('users','u','u.user_id = h.status_modified_by');
$q->addJoin('contacts','co','u.user_contact = co.contact_id');
$q->addWhere('h.status_item_id = ' . (int) $hditem['item_id']);
$q->addOrder('h.status_date');

$paginator = new w2p_Utilities_Paginator($q->loadList());
$status_log = $paginator->getItemsOnPage(max(1, (int) w2PgetParam($_GET, 'page', 1)));

?>

<table border="0" cellpadding="4" cellspacing="0" width="100%" >
<tr>
  <td><b><?php echo $AppUI->_('Item History')?></b></td>
  <td align="right">
    <?php
    echo $paginator->buildNavigation($AppUI, 'helpdesk', (int) $tab,
        array('a' => 'view', 'item_id' => (int) $hditem['item_id']));
    ?></td>
  </tr>
</table>
<table cellspacing="1" cellpadding="2" border="0" width="100%" class="std">
<?php
$last_date = "";

if (is_array($status_log)) {
  foreach ($status_log as $log) {
    $log_date = hd_user_date($log['status_date']);
    $date = $log_date->format( $df );
    if ($date!=$last_date) {
      $last_date = $date;
    ?>
    <tr>
      <th nowrap="nowrap" colspan="3"><?php echo $date?>:</th>
    </tr>
    <?php
    }

    $time = $log_date->format( $tf );
    ?>
    <tr>
      <td class="hilite" nowrap="nowrap" width="1%"><?php echo $time?></td>
      <td class="hilite" nowrap="nowrap" width="1%"><?php echo ($log['email'] ? '<a href="mailto:' . hd_e($log['email']) . '">' . hd_e($log['modified_by']) . '</a>' : hd_e($log['modified_by'])); ?></td>
      <td class="hilite" width="98%"><?php
        if ($log['status_code']==0 || $log['status_code']==18) {
          // Created or Deleted
          print $AppUI->_($isa[$log['status_code']]);
        } elseif ($log['status_code'] == 16) {
          // Comment
          print "<a href=\"javascript:void(0);\"
                    onClick=\"toggle_comment('{$log['status_id']}_short');
                              toggle_comment('{$log['status_id']}_long');\">"
              . w2PshowImage ('toggle.png', 16, 16, '','', $m )
              . "</a>";

          print "<span style='display: inline' id='{$log['status_id']}_short'> "
              . $AppUI->_($isa[$log['status_code']]) . " "
              . htmlspecialchars(substr($log['status_comment'],0,8))
              . "</span><span style='display: none' id='{$log['status_id']}_long'> "
              . $AppUI->_($isa[$log['status_code']]) . " "
              . htmlspecialchars($log['status_comment'])
              . "</span>";
        } else {
          // Everything else
          print $AppUI->_($isa[$log['status_code']])." ".hd_e($log['status_comment']);
        }
      ?></td>
    </tr>
    <?php
  }
}
?>
</table>
