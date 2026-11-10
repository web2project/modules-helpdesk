<?php /* HELPDESK $Id: helpdesk_tab.view.files.php $ */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

/*
 * The files attached to this item. Core Files knows nothing about Help Desk
 * items, so the module lists them itself, by files.file_helpdesk_item.
 */
global $AppUI, $m;

if (!canView('files')) {
    return;
}

$item_id = (int) w2PgetParam($_GET, 'item_id', 0);

$fileObj = new CFile();
$allowedFiles = $fileObj->getAllowedRecords($AppUI->user_id, 'file_id, file_name');

$q = new w2p_Database_Query;
$q->addTable('files', 'f');
$q->addQuery('f.file_id, f.file_name, f.file_description, f.file_size, f.file_datetime');
$q->addQuery('CONCAT_WS(\' \', c.contact_first_name, c.contact_last_name) AS owner_name');
$q->leftJoin('users', 'u', 'u.user_id = f.file_owner');
$q->leftJoin('contacts', 'c', 'c.contact_id = u.user_contact');
$q->addWhere('f.file_helpdesk_item = ' . $item_id);
$q->addOrder('f.file_datetime, f.file_id');
$files = array();
foreach ($q->loadList() as $row) {
    if (isset($allowedFiles[$row['file_id']])) {
        $files[] = $row;
    }
}

$df = $AppUI->getPref('SHDATEFORMAT') . ' ' . $AppUI->getPref('TIMEFORMAT');

if (canEdit('helpdesk')) {
    echo '<a href="./index.php?m=helpdesk&a=addedit&item_id=' . $item_id . '">' . $AppUI->_('Attach a file') . '</a>';
    echo w2PshowImage('stock_attach-16.png', 16, 16, '', '', $m);
}
?>
<table class="tbl list">
    <tr>
        <th><?php echo $AppUI->_('File Name'); ?></th>
        <th><?php echo $AppUI->_('Description'); ?></th>
        <th><?php echo $AppUI->_('Owner'); ?></th>
        <th><?php echo $AppUI->_('Size'); ?></th>
        <th><?php echo $AppUI->_('Date'); ?></th>
    </tr>
<?php if (!count($files)) { ?>
    <tr><td colspan="5"><?php echo $AppUI->_('No data available'); ?></td></tr>
<?php } ?>
<?php foreach ($files as $row) { ?>
    <tr>
        <td><a href="./fileviewer.php?file_id=<?php echo (int) $row['file_id']; ?>"><?php echo hd_e($row['file_name']); ?></a></td>
        <td><?php echo hd_e($row['file_description']); ?></td>
        <td><?php echo hd_e($row['owner_name']); ?></td>
        <td align="right"><?php echo file_size((int) $row['file_size']); ?></td>
        <td nowrap="nowrap"><?php echo $row['file_datetime'] ? $AppUI->formatTZAwareTime($row['file_datetime'], $df) : ''; ?></td>
    </tr>
<?php } ?>
</table>
