<?php /* HELPDESK $Id: vw_idx_stats.php 340 2007-02-19 15:57:59Z kang $*/
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly');
}

global $m, $ict, $ist, $AppUI;

$stats = array();

// 62B ::  Populating arrays
$ict = w2PgetSysVal( 'HelpDeskCallType' );
$ist = w2PgetSysVal( 'HelpDeskStatus' );

$item_perms = getItemPerms();

foreach ($ict as $k => $v) {
    $q = new w2p_Database_Query;
    $q->addQuery('item_status, count(item_id)');
    $q->addTable('helpdesk_items');
    $q->addWhere('item_calltype = ' . (int) $k);
    $q->addWhere($item_perms);
    $q->addGroup('item_status');
    $stats[$k] = $q->loadHashList();
}

include hd_template('stats');
