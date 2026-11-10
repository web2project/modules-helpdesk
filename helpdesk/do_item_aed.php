<?php /* HELPDESK $Id$ */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly');
}

include_once W2P_BASE_DIR . '/modules/helpdesk/helpdesk.functions.php';

global $HELPDESK_CONFIG, $w2Pconfig;
global $ist,$ict;
helpdesk_load_sysvals();

$del = (int) w2PgetParam( $_POST, 'del', 0 );// the last parameter is the default value
$item_id = (int) w2PgetParam( $_POST, 'item_id', 0 );
$do_task_log = w2PgetParam( $_POST, 'task_log', 0 );
$deadline = trim((string) w2PgetParam( $_POST, 'item_deadline', '' ));

// Item dates are stored in UTC, like item_created and item_modified.
$nowQuery = new w2p_Database_Query;
$update = $nowQuery->dbfnNowWithTZ();
$notify_all = isset($_POST['item_notify']) ? w2PgetParam( $_POST,'item_notify',0) : $HELPDESK_CONFIG['default_notify_by_email'];

if ($do_task_log) { // called from HD task log
    //first update the status on to current helpdesk item.
    $hditem = new CHelpDesk();
    if (!$item_id || !$hditem->load( $item_id ) || !$hditem->canEdit()) {
        $AppUI->redirect(ACCESS_DENIED);
    }
    $hditem->item_updated = $update;

    $new_status = w2PgetParam( $_POST, 'item_status', 0 );
    $new_calltype = w2PgetParam( $_POST, 'item_calltype', 0 );
    $new_assignee = w2PgetParam( $_POST, 'item_assigned_to', 0 );
    $users = getAllowedUsers();
    $log_status_msg='';
    $update_item = false;

    if ($new_status!=$hditem->item_status) {
        $status_msg = $hditem->log_status(11,$AppUI->_($ist[$hditem->item_status]),$AppUI->_($ist[$new_status]));
        $log_status_msg .= $status_msg . "\n";
        $hditem->item_status = $new_status;
        $update_item = true;
    }
    if ($new_calltype!=$hditem->item_calltype) {
        $status_msg = $hditem->log_status(9,$AppUI->_($ict[$hditem->item_calltype]),$AppUI->_($ict[$new_calltype]));
        $log_status_msg .= $status_msg . "\n";
        $hditem->item_calltype = $new_calltype;
        $update_item = true;
    }
    if ($new_assignee!=$hditem->item_assigned_to) {
        $status_msg = $hditem->log_status(5,$AppUI->_($users[$hditem->item_assigned_to]),$AppUI->_($users[$new_assignee]));
        $log_status_msg .= $status_msg . "\n";
        $hditem->item_assigned_to = $new_assignee;
        $update_item = true;
    }
    if ($update_item) {
        if (!$hditem->store()) {
            $AppUI->setMsg( $hditem->getError(), UI_MSG_ERROR );
            $AppUI->redirect('m=helpdesk&a=view&item_id=' . $hditem->item_id);
        }
    }

    //then create/update the task log
    $obj = new CHelpDesk_Log();

    if (!$obj->bind( $_POST )) {
        $AppUI->setMsg( $obj->getError(), UI_MSG_ERROR );
        $AppUI->redirect('m=helpdesk&a=view&item_id=' . $hditem->item_id);
    }

    if ($obj->task_log_date) {
        $date = new w2p_Utilities_Date($obj->task_log_date . date('Hi'));
        $obj->task_log_date = $date->format( FMT_DATETIME_MYSQL );
    }

    $obj->task_log_help_desk_id = $hditem->item_id;

    $AppUI->setMsg('Task Log');

    if (!$obj->store()) {
        $errors = array_filter($obj->getError());
        $AppUI->setMsg( $errors ? $errors : 'Access Denied', UI_MSG_ERROR, true );
        $AppUI->redirect('m=helpdesk&a=view&item_id=' . $hditem->item_id);
    } else {
        $body = $AppUI->_('Summary') . " : " . $obj->task_log_name . "\n";
        $body .= $AppUI->_('Description') . " : \n" . $obj->task_log_description . "\n";
        if ($log_status_msg) {
            $body .= "\n" . $AppUI->_('Updates') . " : \n" . $log_status_msg;
            $hditem->notifymsg(STATUSTASK_LOG, $body);
        } else {
            $hditem->notifymsg(TASK_LOG, $body);
        }
        if ($AppUI->msgNo != UI_MSG_ERROR) {
            $AppUI->setMsg( @$_POST['task_log_id'] ? 'updated' : 'added', UI_MSG_OK, true );
        }
    }
    $AppUI->redirect("m=helpdesk&a=view&item_id=$item_id&tab=0");
} else {  // for creating or editting Helpdesk items

    $probe = new CHelpDesk();
    $probe->item_id = $item_id;
    $allowed = $del ? ($item_id && $probe->canDelete(null, $item_id)) : $probe->canAddEdit();
    if (!$allowed) {
        $AppUI->redirect(ACCESS_DENIED);
    }

    $data = $_POST;
    if (!$del) {
        // Kang: 3-15-2007
        // file uploading: checked here, saved once the item has an id
        $upload = (isset($_FILES['hdfile']['name']) && '' != $_FILES['hdfile']['name']) ? $_FILES['hdfile'] : null;
        if ($upload) {
            if (!$AppUI->acl()->checkModule('files', 'add')) {
                $AppUI->redirect(ACCESS_DENIED);
            }
            if (UPLOAD_ERR_OK != $upload['error'] || $upload['size'] < 1) {
                $AppUI->setMsg( 'Upload file size is zero. Process aborted.', UI_MSG_ERROR );
                $AppUI->redirect('m=helpdesk' . ($item_id ? '&a=view&item_id=' . $item_id : ''));
            }
        }

        //KZHAO  8-10-2006
        // No date chosen leaves the deadline empty (NULL), not today. A chosen
        // date is the end of that day for the user, stored in UTC like the
        // other item dates.
        unset($data['item_deadline']);
        if (preg_match('/^(\d{8}|\d{4}-\d{2}-\d{2})/', $deadline)) {
            $dl = new w2p_Utilities_Date($deadline);
            $dl->setTime(23,59,59);
            $data['item_deadline'] = $AppUI->convertToSystemTZ($dl->format( FMT_DATETIME_MYSQL ));
        }
        $data['item_notify'] = $notify_all;
        $data['item_updated'] = $update;
    }

    $hditem = new CHelpDesk();
    if (!$del) {
        $hditem->setSubmission(array(
            'log_hours' => w2PgetParam($_POST, 'task_log_hours', 0),
            'log_costcode' => w2PgetParam($_POST, 'task_log_costcode', ''),
            'upload' => $upload,
            'watchers' => w2PgetParam($_POST, 'watchers', ''),
            'notify' => $notify_all,
        ));
    }

    $controller = new w2p_Controllers_Base($hditem, $del, 'Help Desk Item', 'm=helpdesk&a=list',
        'm=helpdesk' . ($item_id ? '&a=view&item_id=' . $item_id : ''));
    $AppUI = $controller->process($AppUI, $data);

    if ($controller->success && !$del) {
        $AppUI->redirect('m=helpdesk&a=view&item_id=' . (int) $hditem->item_id);
    }
    $AppUI->redirect($controller->resultPath);
}
