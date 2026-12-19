<?php /* HELPDESK $Id$ */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly');
}

include_once 'helpdesk.functions.php';
global $HELPDESK_CONFIG;
$AppUI->getTheme()->loadCalendarJS();

$item_id = (int) w2PgetParam($_GET, 'item_id', 0);

$projects = getAllowedProjectsForJavascript(1);
$allowedProjects=getAllowedProjects(0,1);
$proj_ids=array();
foreach ($allowedProjects as $proj) {
    $proj_ids[]=$proj['project_id'];
}
$tasks = getAllowedTasksForJavascript($proj_ids,1);

$ict = w2PgetSysVal( 'HelpDeskCallType' );
$ics = w2PgetSysVal( 'HelpDeskSource' );
$ios = w2PgetSysVal( 'HelpDeskService' );
$iap = w2PgetSysVal( 'HelpDeskApplic' );
$ipr = w2PgetSysVal( 'HelpDeskPriority' );
$isv = w2PgetSysVal( 'HelpDeskSeverity' );
$ist = w2PgetSysVal( 'HelpDeskStatus' );
$isa = w2PgetSysVal( 'HelpDeskAuditTrail' );

$helpdesk = new CHelpDesk();
$helpdesk->load($item_id);
$q = new w2p_Database_Query;
$q->addQuery('*');
$q->addTable('helpdesk_items');
$q->addWhere('item_id = ' .$item_id);
$hditem = $q->loadHash();
if (!is_array($hditem) || !count($hditem)) {
    // A new item: start from the class defaults.
    $hditem = get_object_vars(new CHelpDesk());
}

// Check permissions for this record
if ($item_id) {
  // Already existing item
  $canEdit = $perms->checkModule($m, 'edit') && hditemEditable($hditem);
} else {
  $canEdit = $perms->checkModule($m, 'add');
}

if (!$canEdit) {
    $AppUI->redirect(ACCESS_DENIED);
}
// Use new default 'assigned to' ---KZHAO
if (!@$hditem["item_assigned_to"]) {
    if ($HELPDESK_CONFIG['default_assigned_to_current_user']=='-1') {
        @$hditem["item_assigned_to"] = 0;
        if (!@$hditem["item_status"]) {
            @$hditem["item_status"]=0;
        }
    } elseif ($HELPDESK_CONFIG['default_assigned_to_current_user']=='0') {
        @$hditem["item_assigned_to"] = $AppUI->user_id;
        if (!@$hditem["item_status"]) {
            @$hditem["item_status"]=1;
        }
    } else {
        @$hditem["item_assigned_to"] = $HELPDESK_CONFIG['default_assigned_to_current_user'];
        if (!@$hditem["item_status"]) {
            @$hditem["item_status"]=1;
        }
    }
}

if (!@$hditem["item_company_id"] && $HELPDESK_CONFIG['default_company_current_company']) {
  @$hditem["item_company_id"] = $AppUI->user_company;
}


// KZHAO : 8-8-2006
// get current user's company id and use it to filter users

$q = new w2p_Database_Query;
$q->addQuery('DISTINCT cn.contact_company,cp.company_name');
$q->addTable('contacts','cn');
$q->addTable('users','u');
$q->addJoin('companies','cp','cn.contact_company=cp.company_id');
$q->addWhere('u.user_id=' . $AppUI->user_id . ' AND u.user_contact=cn.contact_id ');
$allowedComp = $q->loadHashList();
$allowedCompanies = arrayMerge( array( 0 => '' ), getAllowedCompanies() );
if (!count($allowedComp)) {
    // The user's contact has no company.
    $compId=0;
} elseif (count($allowedComp)==1) {
    $tmp=array_keys($allowedComp);
    $compId=$tmp[0];
    if ($HELPDESK_CONFIG['default_company_current_company']) {
        $allowedCompanies = arrayMerge( $allowedComp, array( 0 => '' ));
    } else {
        $allowedCompanies = arrayMerge( array( 0 => '' ), $allowedComp );
    }
    $allowedCompanies = arrayMerge( $allowedCompanies, getAllowedCompanies() );
} else {
    $compId=0;
}
// Determine whether current user is a client
$is_client = ($compId != $HELPDESK_CONFIG['the_company']);
if ($is_client) {
    $client_disable=' disabled ';
} else {
    $client_disable=' ';
}

// setup contact list for javascript
$q = new w2p_Database_Query;
$q->addQuery('c.contact_id,u.user_id, contact_email, contact_phone,
    CONCAT_WS(\' \',c.contact_first_name, c.contact_last_name) as full_name');
$q->addTable('contacts','c');
$q->addJoin('users','u','c.contact_id=u.user_contact');

$list = $q->loadList();
foreach ($list as $row) {
  $contacts[] = json_encode(array((int) $row['contact_id'], $row['user_id'] ? (int) $row['user_id'] : null,
    $row['full_name'], $row['contact_email'], $row['contact_phone']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);
}
$users = getAllowedUsers($compId,1);

//Use new watcher list --KZHAO
if ($item_id) {
    // if editing an existing helpdesk item, get its watchers from database
    $q = new w2p_Database_Query;
    $q->addQuery('helpdesk_item_watchers.user_id, contact_email,
        CONCAT(contact_first_name, \' \',contact_last_name) as name');
    $q->addTable('helpdesk_item_watchers');
    $q->addJoin('users','','helpdesk_item_watchers.user_id = users.user_id');
    $q->addJoin('contacts','c','user_contact = contact_id');

    $q->addWhere('item_id = ' . $item_id );
    $q->addOrder('contact_last_name, contact_first_name');
    $watchers = $q->loadHashList();
} else { // for a new item, check default
    $watchers = array();
    if ($HELPDESK_CONFIG['default_watcher'] && $HELPDESK_CONFIG['default_watcher_list']) {
        $watchers = explode(',',$HELPDESK_CONFIG['default_watcher_list']);
    }
}

// Setup the title block
$ttl = $item_id ? 'Editing Help Desk Item' : 'Adding Help Desk Item';

$titleBlock = new w2p_Theme_TitleBlock( $ttl, 'helpdesk.png', $m, "$m.$a" );
$titleBlock->addCrumb( "?m=helpdesk", 'home' );
$titleBlock->addCrumb( "?m=helpdesk&a=list", 'list');

if ($item_id) {
  $titleBlock->addCrumb( "?m=helpdesk&a=view&item_id=$item_id", 'view this item' );
}

$titleBlock->show();

if ($item_id) {
  $df = $AppUI->getPref('SHDATEFORMAT');
  $tf = $AppUI->getPref('TIMEFORMAT');
  $item_date = hd_user_date( $hditem["item_created"] );
  $deadline_date = intval($hditem["item_deadline"]) ?
        hd_user_date($hditem["item_deadline"]) : new w2p_Utilities_Date();
  $tc = $item_date->format( "$df $tf" );
} else {
  $item_date = new w2p_Utilities_Date();
  $deadline_date = new w2p_Utilities_Date();
  $item_date = $item_date->format( FMT_DATETIME_MYSQL );
  $hditem["item_created"] = $item_date;
}

?>
<script language="javascript" type="text/javascript">
function submitIt()
{
  var f   = document.frmHelpDeskItem;
  var msg = '';

  if (f.item_title.value.length < 1) {
    msg += "\n<?php echo $AppUI->_('Title'); ?>";
    f.item_title.focus();
  }

  if (f.item_requestor.value.length < 1) {
    msg += "\n<?php echo $AppUI->_('Requestor'); ?>";
    f.item_requestor.focus();
  }

  if (f.item_summary.value.length < 1) {
    msg += "\n<?php echo $AppUI->_('Summary'); ?>";
    f.item_summary.focus();
  }

  //concat all the multiselect values together for easier retrieval on the back end.
  var watchers = "";
  var list = f.watchers_select;
  for (var i=0, n = list.options.length; i < n; i++) {
    var user = list.options[i];
    if(user.selected)
        watchers += user.value + ",";
  }
  if (watchers.length>0) {
    f.watchers.value = watchers.substring(0,watchers.length-1);
  }

  if (msg.length > 0) {
    alert('<?php echo $AppUI->_('helpdeskSubmitError', UI_OUTPUT_JS); ?>:' + msg);
  } else {
    f.submit();
  }
}

function popContactDialog()
{
<?php
    print "\nvar company_id = ";
    print $compId . ";";
?>
    var selected_contacts_id = $('#item_requestor_id').val();
// J: fix error populating ticket
    if (selected_contacts_id == undefined) {selected_contacts_id=""};
//
    window.open('./index.php?m=public&a=contact_selector&dialog=1&call_back=setRequestor&selected_contacts_id='+selected_contacts_id+'&company_id='+company_id, 'contacts','height=600,width=400,resizable,scrollbars=yes');
}

var oldRequestor = '';

<?php
    print "\nvar contacts = new Array(";
    if ($contacts) {
        print implode(",",$contacts );
    }
    print ");";
?>

// Callback function for the generic selector
function setRequestor(key, uid)
{
    var f = document.frmHelpDeskItem;
    var keyrray = key.split(',');
    f.item_requestor.value = '';
    f.item_requestor_email.value = '';
    f.item_requestor_phone.value = '';

    if (key=='') {
        keyrray[0] = <?php echo $AppUI->user_id; ?>;
    }
    f.item_requestor_id.value = keyrray[0];

    //do lookup
    $.ajax({
        type: 'POST',
        url: 'index.php?m=helpdesk',
        data: { dosql: 'do_contact_lookup',
                __nonce: '<?php echo $AppUI->getFormToken(); ?>',
                suppressHeaders: '1', contact_id: keyrray[0]},
        success: function (response) {
            var values = response.split('||');
            f.item_requestor.value = values[0];
            f.item_requestor_phone.value = values[1];
            f.item_requestor_email.value = values[2];
        }
    });
}

function updateStatus(obj)
{
  var f = document.frmHelpDeskItem;

  if (obj.options[obj.selectedIndex].value>0) {
    if (f.item_status.selectedIndex==0) {
        f.item_status.selectedIndex=1;
    }
  }
}

<?php
    print "\nvar projects = new Array(";
    if ($projects) {
        print implode(",",$projects );
    }
    print ");";

    print "\nvar tasks = new Array(";
    if ($tasks) {
        print implode(",",$tasks );
    }
    print ");";

?>

// Dynamic project list handling functions
function emptyList(list)
{
     list.options.length = 0;

}

function addToList(list, text, value)
{
  list.options[list.options.length] = new Option(text, value);

}

function changeList(listName, source, target)
{
  var f = document.frmHelpDeskItem;
  var list = eval( "f."+listName );
  // Clear the options
  emptyList( list );
  // Refill the list based on the target
  // Add a blank first to force a change
   addToList( list, '', '0' );

   for (var i=0, n = source.length; i < n; i++) {
    if (source[i][0] == target) {
      addToList( list, source[i][2], source[i][1] );
    }
  }
}

// Select an item in the list by target value
function selectList(listName, target)
{
  var f = document.frmHelpDeskItem;
  var list = eval( 'f.'+listName );

  for (var i=0, n = list.options.length; i < n; i++) {
    if (list.options[i].value == target) {
      list.options.selectedIndex = i;

      return;
    }
  }

}

<!-- TIMER RELATED SCRIPTS -->

function setDate(frm_name, f_date)
{
    fld_date = eval( 'document.' + frm_name + '.' + f_date );
    fld_real_date = eval( 'document.' + frm_name + '.' + 'item_' + f_date );
    if (fld_date.value.length>0) {
      if ((parseDate(fld_date.value))==null) {
            alert('The Date/Time you typed does not match your prefered format, please retype.');
            fld_real_date.value = '';
            fld_date.style.backgroundColor = 'red';
        } else {
            fld_real_date.value = formatDate(parseDate(fld_date.value), 'yyyyMMdd');
            fld_date.value = formatDate(parseDate(fld_date.value), '<?php echo $cal_sdf ?>');
            fld_date.style.backgroundColor = '';
        }
    } else {
          fld_real_date.value = '';
    }
}
</script>
<!-- END OF TIMER RELATED SCRIPTS -->

<?php
if ($item_id) {
    $emailNotify = $hditem['item_notify'] ? 1 : 0;
} else {
    $emailNotify = $HELPDESK_CONFIG['default_notify_by_email'];
}
include hd_template('addedit');
?>

<?php
  /* If we have a company stored, pre-select it.
     Else, select nothing */
  if (@$hditem['item_company_id']) {
    $target = $hditem['item_company_id'];
  } elseif (@$hditem['item_project_id']) {
    $target = $reverse[$hditem['item_project_id']];
  } else {
    $target = 0;
  }

  /* Select the project from the list */
  $select = @$hditem['item_project_id'] ? $hditem['item_project_id'] : 0;
  $select_task = @$hditem['item_task_id'] ? $hditem['item_task_id'] : 0;
?>

<script language="javascript">

<?php if (($compId!=$HELPDESK_CONFIG['the_company']) && (!$item_id) ) { ?>
  setRequestor ('',<?php echo $AppUI->user_id ?> );
<?php } ?>

selectList('item_company_id',<?php echo $target?>);
changeList('item_project_id', projects, <?php echo $target?>);
selectList('item_project_id',<?php echo $select?>);
<?php if (@$hditem['item_project_id']) { ?>
  changeList('item_task_id', tasks, <?php echo @$hditem['item_project_id']?>);
  selectList('item_task_id',<?php echo $select_task?>);
<?php } ?>

</script>
