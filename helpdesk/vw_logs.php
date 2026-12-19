<?php /* HELPDESK $Id$ */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly');
}

global $AppUI, $format, $perms, $m;
$item_id = (int) w2PgetParam( $_GET, 'item_id', 0 );

$q = new w2p_Database_Query;
$q->addQuery('item_company_id,item_created_by');
$q->addTable('helpdesk_items');
$q->addWhere('item_id = '.$item_id);
$hditem = $q->loadHash();

// Lets check cost codes: the item's company's and the ones for all companies
$q = new w2p_Database_Query;
$q->addTable('billingcode');
$q->addWhere('billingcode_status=0');
$q->addWhere('(company_id = ' . (int) ($hditem['item_company_id'] ?? 0) . ' OR company_id = 0)');
$q->addOrder('billingcode_name');

$task_log_costcodes[0]=$AppUI->_('None');
foreach ($q->loadList() as $row) {
        $task_log_costcodes[$row["billingcode_id"]] = $row["billingcode_name"];
}

$q = new w2p_Database_Query;
$q->addQuery('task_log.*, user_username');
$q->addTable('task_log');
$q->addJoin('users','','user_id = task_log_creator');
$q->addWhere('task_log_task = 0');
$q->addWhere('task_log_help_desk_id = '. $item_id);
$q->addOrder('task_log_date');
$logs = $q->loadList();

$canEdit = $perms->checkModule($m, 'edit') && hditemEditable($hditem);
?>
<script>
function delIt2(id)
{
    if (confirm( "<?php echo $AppUI->_('doDelete', UI_OUTPUT_JS).' '.$AppUI->_('Task Log', UI_OUTPUT_JS).'?';?>" )) {
        document.frmDelete2.task_log_id.value = id;
        document.frmDelete2.submit();
    }
}
</script>
<?php
include hd_template('logs');
