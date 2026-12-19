<?php /* HELPDESK $Id$ */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly');
}

include_once 'helpdesk.functions.php';

global $HELPDESK_CONFIG, $AppUI, $m;
$df = $AppUI->getPref( 'SHDATEFORMAT' );
$tf = $AppUI->getPref( 'TIMEFORMAT' );
$format = $df." ".$tf;

$item_id = (int) w2PgetParam( $_GET, 'item_id', 0 );
$helpdesk_id = $item_id;
$task_log_id = (int) w2PgetParam($_GET, 'task_log_id', 0);

// Get pagination page
if (isset($_GET['page'])) {
    $AppUI->setState('HelpDeskLogPage', $_GET['page']);
} else {
    $AppUI->setState('HelpDeskLogPage', 0);
}

$page = $AppUI->getState('HelpDeskLogPage') ? $AppUI->getState('HelpDeskLogPage') : 0;

// Get tab state
$tab = $AppUI->processIntState('HelpLogVwTab', $_GET, 'tab', 0);

$ict = w2PgetSysVal( 'HelpDeskCallType' );
$ics = w2PgetSysVal( 'HelpDeskSource' );
$ios = w2PgetSysVal( 'HelpDeskService' );
$iap = w2PgetSysVal( 'HelpDeskApplic' );
$ipr = w2PgetSysVal( 'HelpDeskPriority' );
$isv = w2PgetSysVal( 'HelpDeskSeverity' );
$ist = w2PgetSysVal( 'HelpDeskStatus' );
$isa = w2PgetSysVal( 'HelpDeskAuditTrail' );

$q = new w2p_Database_Query;
$q->addQuery('hi.*,CONCAT(co.contact_first_name,\' \',co.contact_last_name) assigned_fullname,
             p.project_id,p.project_name,p.project_color_identifier, c.company_name');
$q->addTable('helpdesk_items','hi');
$q->addJoin('users','u','u.user_id = hi.item_assigned_to');
$q->addJoin('contacts','co','u.user_contact = co.contact_id');
$q->addJoin('projects','p','p.project_id = hi.item_project_id');
$q->addJoin('companies','c','c.company_id = hi.item_company_id');
$q->addWhere('item_id = ' . $item_id);

$hditem = $q->loadHash();
if (!$hditem) {
    $titleBlock = new w2p_Theme_TitleBlock( $AppUI->_('Invalid item id'), 'helpdesk.png', $m, 'ID_HELP_HELPDESK_VIEW' );
    $titleBlock->addCrumb( "?m=helpdesk", 'home' );
    $titleBlock->addCrumb( "?m=helpdesk&a=list", 'list' );
    $titleBlock->show();
} else {
    // Check permissions on this record

    $canRead = hditemReadable($hditem);
    $canEdit = $perms->checkModule($m, 'edit') && hditemEditable($hditem);

    if (!$canRead && !$canEdit) {
        $AppUI->redirect(ACCESS_DENIED);
    }

    $name = $hditem['item_requestor'];
    $assigned_to_name = $hditem['item_assigned_to'] ? $hditem['assigned_fullname'] : '';

    $assigned_email = hd_user_email($hditem['item_assigned_to']);

    $q = new w2p_Database_Query;
    $q->addQuery('helpdesk_item_watchers.user_id, contact_email,
            CONCAT(contact_first_name, \' \', contact_last_name) as name');
    $q->addTable('helpdesk_item_watchers');
    $q->addJoin('users','','helpdesk_item_watchers.user_id = users.user_id');
    $q->addJoin('contacts','co','user_contact = contact_id');
    $q->addWhere('item_id = ' . $item_id);
    $q->addOrder('contact_last_name, contact_first_name');
    $watchers = $q->loadList();

    $titleBlock = new w2p_Theme_TitleBlock( 'Viewing Help Desk Item', 'helpdesk.png', $m, 'ID_HELP_HELPDESK_IDX' );
    if (hditemCreate()) {
        $titleBlock->addButton('new item', '?m=helpdesk&a=addedit');
    }

    $titleBlock->addCrumb( "?m=helpdesk", 'home');
    $titleBlock->addCrumb( "?m=helpdesk&a=list", 'list');

    if ($canEdit) {
        // web2project 5.1 shows Delete at the bottom right of the record (see
        // showDeleteButton() below); 5.0 only has the crumb under the title.
        if (method_exists($titleBlock, 'addDeleteButton')) {
            $titleBlock->addDeleteButton('delete this item', 1);
        } else {
            $titleBlock->addCrumbDelete('delete this item', 1);
        }
        $titleBlock->addCrumb( "?m=helpdesk&a=addedit&item_id=$item_id", 'edit this item' );
        // A POST with the item, so not addButton(), which posts nothing.
        $titleBlock->addCell(
            '<form action="?m=helpdesk&amp;a=view&amp;item_id=' . $item_id . '" method="post" accept-charset="utf-8">'
            . '<input type="hidden" name="dosql" value="do_export" />'
            . '<input type="hidden" name="item_id" value="' . $item_id . '" />'
            . '<input type="submit" class="button btn btn-primary btn-sm" value="' . $AppUI->_('export this item to task') . '" />'
            . '</form>'
        );
    }

    $titleBlock->show();
?>
  <script>
  function delIt()
  {
    if (confirm( "<?php echo $AppUI->_('doDelete', UI_OUTPUT_JS) . ' ' . $AppUI->_('Item', UI_OUTPUT_JS) . '?'; ?>" )) {
      document.frmDelete.submit();
    }
  }

  // Item History: show a comment in full or shortened
  function toggle_comment(id)
  {
    var element = document.getElementById(id);
    element.style.display = (element.style.display == '' || element.style.display == 'none') ? 'inline' : 'none';
  }
  </script>
<?php
    include hd_template('view');
?>
<?php
  if (method_exists($titleBlock, 'showDeleteButton')) {
      $titleBlock->showDeleteButton();
  }

  $tabBox = new CTabBox( "?m=helpdesk&a=view&item_id=$item_id", "", $tab );
  $tabBox->add( w2PgetConfig('root_dir') . '/modules/helpdesk/vw_logs', 'Task Logs' );

  if ($perms->checkModule($m, 'edit')) {
    if ($task_log_id == 0) {
      $tabBox->add( w2PgetConfig('root_dir') . '/modules/helpdesk/vw_log_update', 'New Log' );
        } else {
      $tabBox->add( w2PgetConfig('root_dir') . '/modules/helpdesk/vw_log_update', 'Edit Log' );
    }
  }
  $tabBox->add( w2PgetConfig('root_dir') . '/modules/helpdesk/vw_history', 'Item History' );

  $tabBox->show();
?>
<form name="frmDelete" action="./index.php?m=helpdesk&amp;a=list" method="post" accept-charset="utf-8">
  <input type="hidden" name="dosql" value="do_item_aed" />
  <input type="hidden" name="del" value="1" />
  <input type="hidden" name="item_id" value="<?php echo $item_id; ?>" />
</form>
<?php
}
