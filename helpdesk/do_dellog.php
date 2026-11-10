<?php /* HELPDESK $Id$ */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$del = (int) w2PgetParam($_POST, 'del', 0);
$task_log_id = (int) w2PgetParam($_POST, 'task_log_id', 0);

$obj = new CHelpDesk_Log();
if (!$task_log_id || !$obj->load($task_log_id)) {
    $AppUI->setMsg('Task Log');
    $AppUI->setMsg('invalidID', UI_MSG_ERROR, true);
    $AppUI->redirect('m=helpdesk');
}
$redir = 'm=helpdesk&a=view&tab=0&item_id=' . (int) $obj->task_log_help_desk_id;

$AppUI->setMsg('Task Log');
if ($del) {
    if ($obj->delete()) {
        $AppUI->setMsg('deleted', UI_MSG_ALERT, true);
    } else {
        $errors = array_filter($obj->getError());
        $AppUI->setMsg($errors ? $errors : 'noDeletePermission', UI_MSG_ERROR, true);
    }
}

$AppUI->redirect($redir);
