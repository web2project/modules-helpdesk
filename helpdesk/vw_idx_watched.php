<?php /* HELPDESK $Id: vw_idx_watched.php,v 1.2 2006-12-14 Kang  Exp $ */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly');
}

include_once 'helpdesk.functions.php';

global $AppUI, $HELPDESK_CONFIG;

// The tickets this user watches and may still see, with their assignee.
$q = new w2p_Database_Query;
$q->addQuery('hi.*, CONCAT(co.contact_first_name,\' \',co.contact_last_name) assigned_fullname,
            p.project_id, p.project_name, p.project_color_identifier');
$q->addTable('helpdesk_items', 'hi');
$q->addJoin('helpdesk_item_watchers', 'w', 'w.item_id = hi.item_id', 'inner');
$q->addJoin('users', 'u', 'u.user_id = hi.item_assigned_to');
$q->addJoin('contacts', 'co', 'u.user_contact = co.contact_id');
$q->addJoin('projects', 'p', 'p.project_id = hi.item_project_id');
$q->addWhere('w.user_id = ' . (int) $AppUI->user_id);
$q->addWhere(getItemPerms());
$q->addOrder('hi.item_id');
$items = $q->loadList();

$ipr = w2PgetSysVal('HelpDeskPriority');
$ist = w2PgetSysVal('HelpDeskStatus');
$format = $AppUI->getPref('SHDATEFORMAT') . ' ' . $AppUI->getPref('TIMEFORMAT');
$showUpdated = false;
$dateTitle = '';
$dateField = '';
include hd_template('item_list');
