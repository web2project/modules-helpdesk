<?php /* HELPDESK $Id: vw_idx_my.php,v 1.3 2004/08/03 03:27:05 cyberhorse Exp $*/
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly');
}

include_once 'helpdesk.functions.php';

global $AppUI, $project_id, $deny, $canRead, $canEdit, $w2Pconfig, $showCompany, $company_id;
$showCompany = false;

if (canView('helpdesk')) {
    if (hditemCreate()) {
        echo '<p class="mb-2"><a class="btn btn-primary btn-sm" href="./index.php?m=helpdesk&amp;a=addedit&amp;project_id=' . (int) $project_id . '&amp;company_id=' . (int) $company_id . '">'
            . $AppUI->_('Add Issue') . '</a></p>';
    }
    vw_idx_handler(3);
}
