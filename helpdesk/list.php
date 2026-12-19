<?php /* HELPDESK $Id$ */
if (!defined('W2P_BASE_DIR')) {
  die('You should not access this file directly');
}

include_once 'helpdesk.functions.php';

$allowedCompanies = getAllowedCompanies();
$allowedProjects = getAllowedProjects();
$ict = w2PgetSysVal( 'HelpDeskCallType' );
$ics = w2PgetSysVal( 'HelpDeskSource' );
$ios = w2PgetSysVal( 'HelpDeskService' );
$iap = w2PgetSysVal( 'HelpDeskApplic' );
$ipr = w2PgetSysVal( 'HelpDeskPriority' );
$isv = w2PgetSysVal( 'HelpDeskSeverity' );
$ist = w2PgetSysVal( 'HelpDeskStatus' );

$req_project_id = (int) w2PgetParam($_REQUEST, 'project_id', 0);
$req_company_id = (int) w2PgetParam($_REQUEST, 'company_id', 0);
$CR = "\n";

$df = $AppUI->getPref( 'SHDATEFORMAT' );
$tf = $AppUI->getPref( 'TIMEFORMAT' );
$format = $df." ".$tf;

// check sort order
if (isset( $_GET['orderby'] )) {
  $AppUI->setState( 'HelpDeskIdxOrderBy', $_GET['orderby'] );
}
$orderby = $AppUI->getState( 'HelpDeskIdxOrderBy' ) ? $AppUI->getState( 'HelpDeskIdxOrderBy' ) : 'item_id';
$sortable = array('item_id', 'item_created', 'item_requestor', 'item_title', 'item_summary', 'item_assigned_to',
                  'item_status', 'item_priority', 'item_updated', 'item_deadline', 'project_name');
if (!in_array($orderby, $sortable, true)) {
  $orderby = 'item_id';
}

// check sort order way (asc/desc)
if (isset($_GET['orderdesc'])) {
  $AppUI->setState('HelpDeskIdxOrderDesc', $_GET['orderdesc']);
}

$orderdesc = $AppUI->getState('HelpDeskIdxOrderDesc') ? $AppUI->getState('HelpDeskIdxOrderDesc') : 0;

$page = max(1, (int) w2PgetParam($_GET, 'page', 1));

$tarr = array();
$selectors = array();

// Filters persist in the session, so they're checked here rather than when set.
$quoter = new w2p_Database_Query;
$stateInt = function ($key) use ($AppUI) {
  $value = $AppUI->getState($key);
  return is_numeric($value) ? (int) $value : -1;
};

// check for search text
if ($HELPDESK_CONFIG['search_criteria_search']) {
  if (isset($_GET['search'])) {
    // Set the search text as system state--Kang
    $AppUI->setState( 'HelpDeskSearch', $_GET['search'] );
  }

  $search =$AppUI->getState( 'HelpDeskSearch' ) !== null ? $AppUI->getState( 'HelpDeskSearch' ) : '';
  if (strlen(trim($search))>0) {
    $like = $quoter->quote('%' . addcslashes($search, '\\%_') . '%');
    $tarr[] = "(lower(hi.item_title) LIKE lower($like)
                OR lower(hi.item_summary) LIKE lower($like))";
  }

  if (!$req_project_id && !$req_company_id) {
    $selectors[] = hd_filter($AppUI->_('Search'), 'search',
      '<div class="input-group input-group-sm">'
      . '<input type="text" name="search" id="search" class="form-control form-control-sm" value="' . hd_e($search) . '" size="12" />'
      . '<input type="submit" value="' . $AppUI->_('Search') . '" class="button btn btn-primary btn-sm" />'
      . '</div>');
  }
}

// check for calltype filter
if ($HELPDESK_CONFIG['search_criteria_call_type']) {
  if (isset( $_GET['item_calltype'] )) {
    $AppUI->setState( 'HelpDeskCallType', $_GET['item_calltype'] );
  }

  $calltype = $stateInt('HelpDeskCallType');

  if ($calltype >= 0) {
    $tarr[] = "hi.item_calltype=$calltype";
  }

  if (!$req_project_id && !$req_company_id) {
    $selectors[] = hd_filter($AppUI->_('Call Type'), 'item_calltype',
      hd_select( arrayMerge( array( '-1'=>'All' ), $ict ),
                              'item_calltype',
                              'size="1" class="form-select form-select-sm" onchange="changeList()"',
                              $calltype, true ));
  }
}

// check for status filter
if ($HELPDESK_CONFIG['search_criteria_status']) {
  if (isset( $_GET['item_status'] )) {
    $AppUI->setState( 'HelpDeskStatus', $_GET['item_status'] );
  }

  $status = $stateInt('HelpDeskStatus');

  if ($status >= 0) {
    $tarr[] = "hi.item_status=$status";
  } elseif ($status == -2) {
    $tarr[] = "hi.item_status<>2";
  }

  if (!$req_project_id && !$req_company_id) {
    $selectors[] = hd_filter($AppUI->_('Status'), 'item_status',
      hd_select( arrayMerge( array( '-1'=>'All', '-2'=>'All (not closed)'), $ist ),
                              'item_status',
                              'size="1" class="form-select form-select-sm" onchange="changeList()"',
                              $status, true ));
  }
}

// check for priority filter
if ($HELPDESK_CONFIG['search_criteria_priority']) {
  if (isset( $_GET['item_priority'] )) {
    $AppUI->setState( 'HelpDeskPriority', $_GET['item_priority'] );
  }

  $priority = $stateInt('HelpDeskPriority');

  if ($priority >= 0) {
    $tarr[] = "hi.item_priority=$priority";
  }

  if (!$req_project_id && !$req_company_id) {
    $selectors[] = hd_filter($AppUI->_('Priority'), 'item_priority',
      hd_select( arrayMerge( array( '-1'=>'All' ), $ipr ),
                              'item_priority',
                              'size="1" class="form-select form-select-sm" onchange="changeList()"',
                              $priority, true ));
  }
}

// check for severity filter
if ($HELPDESK_CONFIG['search_criteria_severity']) {
  if (isset( $_GET['item_severity'] )) {
    $AppUI->setState( 'HelpDeskSeverity', $_GET['item_severity'] );
  }

  $item_severity = $stateInt('HelpDeskSeverity');

  if ($item_severity >= 0) {
    $tarr[] = "hi.item_severity=$item_severity";
  }

  if (!$req_project_id && !$req_company_id) {
    $selectors[] = hd_filter($AppUI->_('Severity'), 'item_severity',
      hd_select( arrayMerge( array( '-1'=>'All' ), $isv ),
                              'item_severity',
                              'size="1" class="form-select form-select-sm" onchange="changeList()"',
                               $item_severity, true ));
  }
}

// check for source filter
if ($HELPDESK_CONFIG['search_criteria_call_source']) {
  if (isset( $_GET['item_source'] )) {
    $AppUI->setState( 'HelpDeskSource', $_GET['item_source'] );
  }

  $item_source = $stateInt('HelpDeskSource');

  if ($item_source >= 0) {
    $tarr[] = "hi.item_source=$item_source";
  }

  if (!$req_project_id && !$req_company_id) {
    $selectors[] = hd_filter($AppUI->_('Call Source'), 'item_source',
      hd_select( arrayMerge( array( '-1'=>$AppUI->_('All') ), $ics ),
                              'item_source',
                              'size="1" class="form-select form-select-sm" onchange="changeList()"',
                              $item_source, true));
  }
}

// check for os filter
if ($HELPDESK_CONFIG['search_criteria_service']) {
  if (isset( $_GET['item_service'] )) {
    $AppUI->setState( 'HelpDeskService', $_GET['item_service'] );
  }

  $item_service = $AppUI->getState( 'HelpDeskService' ) !== null ? $AppUI->getState( 'HelpDeskService' ) : -1;

  if (isset($item_service)  && strlen($item_service)>0 && $item_service!='-1') {
    $tarr[] = 'hi.item_service=' . $quoter->quote((string) $item_service);
  }

  if (!$req_project_id && !$req_company_id) {
    $selectors[] = hd_filter($AppUI->_('Service'), 'item_service',
      hd_select( arrayMerge( array( '-1'=>$AppUI->_('All') ), $ios ),
                              'item_service',
                              'size="1" class="form-select form-select-sm" onchange="changeList()"',
                              $item_service, true ));
  }
}

// check for application filter
if ($HELPDESK_CONFIG['search_criteria_application']) {
  if (isset( $_GET['item_application'] )) {
    $AppUI->setState( 'HelpDeskApplication', $_GET['item_application'] );
  }

  $item_application = $AppUI->getState( 'HelpDeskApplication' ) !== null ? $AppUI->getState( 'HelpDeskApplication' ) : -1;

  if (isset($item_application)  && strlen($item_application)>0 && $item_application!='-1') {
    $tarr[] = 'hi.item_application=' . $quoter->quote((string) $item_application);
  }

  if (!$req_project_id && !$req_company_id) {
    $selectors[] = hd_filter($AppUI->_('Application'), 'item_application',
      hd_select( arrayMerge( array( '-1'=>$AppUI->_('All') ), $iap ),
                              'item_application',
                              'size="1" class="form-select form-select-sm" onchange="changeList()"',
                              $item_application, true));
  }
}
// check for company filter
if ($HELPDESK_CONFIG['search_criteria_company']) {
  if (isset( $_GET['company'] )) {
    $AppUI->setState( 'HelpDeskCompany', $_GET['company'] );
  }

  if (empty($req_company_id)) {
    $company = $stateInt('HelpDeskCompany');
  } else {
    $company = (int) $req_company_id;
  }

  if ($company >= 0) {
    $tarr[] = "hi.item_company_id=$company";
  }

  if (!$req_project_id && !$req_company_id) {
    $selectors[] = hd_filter($AppUI->_('Company'), 'company',
      hd_select( arrayMerge( array( '-1'=>$AppUI->_('All') ), $allowedCompanies ),
                              'company',
                              'size="1" class="form-select form-select-sm" onchange="changeList()"',
                              $company ));
  }
}

// check for project filter
if ($HELPDESK_CONFIG['search_criteria_project']) {
  if (isset( $_GET['project'] )) {
    $AppUI->setState( 'HelpDeskProject', $_GET['project'] );
  }

  if (empty($req_project_id)) {
    $project_id = $stateInt('HelpDeskProject');
  } else {
    $project_id = (int) $req_project_id;
  }

  if ($project_id >= 0) {
    $tarr[] = "hi.item_project_id=$project_id";
  }

  // retrieve project list
  $project = new CProject();
  $projects = $project->getAllowedProjects($AppUI->user_id);
  $arrayProjects = array();
  foreach ($projects as $prj_id => $prj_name) {
    $arrayProjects[$prj_id] = $prj_name['project_name'];
  }
  if (!$req_project_id) {
    $selectors[] = hd_filter($AppUI->_('Project'), 'project',
      hd_select( arrayMerge( array( '-1'=>'('.$AppUI->_('All').')', '0'=>'('.$AppUI->_('Without Project').')' ), $arrayProjects ),
                              'project',
                              'size="1" class="form-select form-select-sm" onchange="changeList()"',
                              $project_id ));
  }
}


// check for assigned_to filter
if ($HELPDESK_CONFIG['search_criteria_assigned_to']) {
  if (isset( $_GET['assigned_to'] )) {
    $AppUI->setState( 'HelpDeskAssignedTo', $_GET['assigned_to'] );
  }

  $assigned_to = $stateInt('HelpDeskAssignedTo');

  if ($assigned_to >= 0) {
    $tarr[] = "hi.item_assigned_to=$assigned_to";
  }

  // retrieve assigned to user list
  $q = new w2p_Database_Query;
  $q->addQuery('user_id, CONCAT(contact_first_name, \' \', contact_last_name)');
  $q->addTable('users');
  $q->addJoin('contacts','','contact_id = user_contact','INNER');
  $q->addJoin('helpdesk_items','','item_assigned_to = user_id','INNER');
  $q->addWhere(getCompanyPerms('contact_company', NULL, PERM_READ, $HELPDESK_CONFIG['the_company']));
  $q->addOrder('contact_first_name');
  $assigned_to_list = $q->loadHashList();

  if (!$req_project_id) {
    $selectors[] = hd_filter($AppUI->_('Assigned To'), 'assigned_to',
      hd_select( arrayMerge( array( '-1'=>$AppUI->_('All') ), $assigned_to_list ),
                              'assigned_to',
                              'size="1" class="form-select form-select-sm" onchange="changeList()"',
                              $assigned_to ));
  }
}

// check for requestor filter
if ($HELPDESK_CONFIG['search_criteria_requestor']) {
  if (isset( $_GET['requestor'] )) {
    $AppUI->setState( 'HelpDeskRequestor', $_GET['requestor'] );
  }

  $requestor = $AppUI->getState( 'HelpDeskRequestor' ) !== null ? $AppUI->getState( 'HelpDeskRequestor' ) : -1;

  if (isset($requestor)  && strlen($requestor)>0 && $requestor!='-1') {
    $tarr[] = 'hi.item_requestor=' . $quoter->quote((string) $requestor);
  }

  // retrieve requestor list
  $q = new w2p_Database_Query;
  $q->addQuery('distinct(item_requestor) as requestor, item_requestor');
  $q->addTable('helpdesk_items');
  $q->addWhere(getCompanyPerms('item_company_id', NULL, PERM_READ));
  $q->addOrder('item_requestor');
  $requestor_list = $q->loadHashList();

  if (!$req_project_id) {
    $selectors[] = hd_filter($AppUI->_('Requestor'), 'requestor',
      hd_select( arrayMerge( array( '-1'=>$AppUI->_('All') ), $requestor_list ),
                              'requestor',
                              'size="1" class="form-select form-select-sm" onchange="changeList()"',
                              $requestor ));
  }
}

$where = getItemPerms();

if (count( $tarr )) {
  $where .= ' AND ('.implode("\n AND ", $tarr).') ';
}

$q = new w2p_Database_Query;
$q->addQuery('hi.*,CONCAT(co.contact_first_name,\' \',co.contact_last_name) assigned_fullname,
             p.project_id,p.project_name,p.project_color_identifier');
$q->addTable('helpdesk_items','hi');
$q->addJoin('users','u2','u2.user_id = hi.item_assigned_to');
$q->addJoin('contacts','co','u2.user_contact = co.contact_id');
$q->addJoin('projects','p','p.project_id = hi.item_project_id');
$q->addWhere($where);
// Do custom order by if needed, default at the end
if ($orderby == 'project_name') {
  $order = 'p.project_name';
} elseif ($orderby == 'item_assigned_to') {
  $order = 'assigned_fullname';
} elseif ($orderby == 'item_updated') {
  $order = 'hi.item_updated';
} else {
  $order = 'hi.' . $orderby;
}
if ($orderdesc) {
  $order .= ' DESC';
}

$q->addOrder($order);
$allRows = $q->loadList();
$total_results = count($allRows);
$paginator = new w2p_Utilities_Paginator($allRows);
$rows = $paginator->getItemsOnPage($page);

// Setup the title block
if (!$req_project_id && !$req_company_id) {
$titleBlock = new w2p_Theme_TitleBlock( 'Help Desk', 'helpdesk.png', $m, 'ID_HELP_HELPDESK_IDX' );

if (hditemCreate()) {
  $titleBlock->addButton('new item', '?m=helpdesk&a=addedit');
}

$titleBlock->addCrumb( "?m=helpdesk", "home" );
$titleBlock->addCrumb( "?m=helpdesk&a=list", "list" );
$titleBlock->addCrumb( "?m=helpdesk&a=reports", "reports" );
$titleBlock->show();
}
?>
<script>
function changeList()
{
  document.filterFrm.submit();
}
</script>
<?php
$showFilters = (!$req_project_id && !$req_company_id);
include hd_template('list');
echo $paginator->buildNavigation($AppUI, 'helpdesk', 0, array('a' => 'list'));
