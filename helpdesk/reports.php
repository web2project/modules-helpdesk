<?php /* PROJECTS $Id: reports.php,v 1.1 2005/11/10 21:59:02 pedroix Exp $ */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly');
}

include_once W2P_BASE_DIR . '/modules/helpdesk/helpdesk.functions.php';

$project_id = (int) w2PgetParam( $_REQUEST, "project_id", 0 );
$report_type = w2PgetParam( $_REQUEST, "report_type", '' );

// check permissions for this record
$perms =& $AppUI->acl();

$canRead = $perms->checkModule( $m, 'view' );
if (!$canRead) {
    $AppUI->redirect(ACCESS_DENIED);
}


$obj = new CProject();
$q = new w2p_Database_Query;
$q->addQuery('pr.project_id, pr.project_status, pr.project_name, pr.project_description, pr.project_short_name');
$q->addTable('projects','pr');
$q->addGroup('pr.project_id');
$q->addOrder('pr.project_short_name');

$obj->setAllowedSQL($AppUI->user_id, $q);

$project_list=array("0"=> $AppUI->_("All", UI_OUTPUT_RAW) );
foreach ($q->loadList() as $row) {
        if ($row["project_id"] == $project_id)
            $display_project_name='('.$row["project_short_name"].') '.$row["project_name"];
        $project_list[$row["project_id"]] = '('.$row["project_short_name"].') '.$row["project_name"];
}
$q->clear();

if (! $suppressHeaders) {
?>
<script>

function changeIt(obj)
{
        var f=document.changeMe;
        f.submit();
}
</script>

<?php
}
// get the prefered date format
$df = $AppUI->getPref('SHDATEFORMAT');

$loader = new w2p_FileSystem_Loader();
$reports = $loader->readFiles( W2P_BASE_DIR . '/modules/helpdesk/reports', '\.php$' );

// setup the title block
if (! $suppressHeaders) {
    $titleBlock = new w2p_Theme_TitleBlock( 'Helpdesk Reports', 'helpdesk.png', $m, "$m.$a" );
    $titleBlock->addCrumb( "?m=helpdesk", "home" );
    $titleBlock->addCrumb( "?m=helpdesk&a=list", "list" );
    if ($report_type) {
        $titleBlock->addCrumb( "?m=helpdesk&a=reports&project_id=$project_id", "reports" );
    }
    $titleBlock->show();
}

$report_type_var = w2PgetParam($_GET, 'report_type', '');
if (!empty($report_type_var))
    $report_type_var = '&report_type=' . $report_type;

if (!$suppressHeaders) {
    if (isset($display_company_name)) {
        $selectedLabel = $AppUI->_('Selected Company');
        $selectedName = $display_company_name;
    } elseif (isset($display_project_name)) {
        $selectedLabel = $AppUI->_('Selected Project');
        $selectedName = $display_project_name;
    } else {
        $selectedLabel = '';
        $selectedName = '';
    }
    include hd_template('reports');
}

if ($report_type) {
    $report_type = $loader->checkFileName( $report_type );
    $report_type = str_replace( ' ', '_', $report_type );
    if (!in_array($report_type . '.php', $reports, true)) {
        $AppUI->redirect('m=helpdesk&a=reports');
    }
    require W2P_BASE_DIR . '/modules/helpdesk/reports/' . $report_type . '.php';
} else {
    // Each report's name, description and extra link parameters come from
    // reports/<report>.<locale>.txt, one per line.
    $reportsAvailable = array();
    foreach ($reports as $v) {
        $type = str_replace('.php', '', $v);
        $desc = @file(W2P_BASE_DIR . '/modules/helpdesk/reports/' . str_replace('.php', '.' . $AppUI->user_locale . '.txt', $v));
        $reportsAvailable[] = array(
            'url' => 'index.php?m=helpdesk&a=reports&project_id=' . (int) $project_id . '&report_type=' . $type . (isset($desc[2]) ? '&' . trim($desc[2]) : ''),
            'name' => !empty($desc[0]) ? trim($desc[0]) : $v,
            'description' => !empty($desc[1]) ? trim($desc[1]) : '',
        );
    }
    include hd_template('reports_list');
}
