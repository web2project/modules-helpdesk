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

include hd_template('history');
