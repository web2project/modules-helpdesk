<?php
/**
 * A ticket's Files tab: the attachments this user may see.
 *
 * From helpdesk_tab.view.files.php: $files, $item_id, $canAttach and $df.
 */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}
?>
<?php if ($canAttach) { ?>
<p class="mb-2"><a class="btn btn-primary btn-sm" href="./index.php?m=helpdesk&amp;a=addedit&amp;item_id=<?php echo (int) $item_id; ?>"><?php echo $AppUI->_('Attach a file'); ?></a></p>
<?php } ?>
<div class="table-responsive position-relative" tabindex="0" role="region" aria-label="<?php echo $AppUI->_('Files'); ?>">
<table class="tbl list table table-sm">
  <thead>
  <tr>
    <th><?php echo $AppUI->_('File Name'); ?></th>
    <th><?php echo $AppUI->_('Description'); ?></th>
    <th><?php echo $AppUI->_('Owner'); ?></th>
    <th class="text-end"><?php echo $AppUI->_('Size'); ?></th>
    <th><?php echo $AppUI->_('Date'); ?></th>
  </tr>
  </thead>
  <tbody>
  <?php if (!count($files)) { ?>
  <tr><td colspan="5"><?php echo $AppUI->_('No data available'); ?></td></tr>
  <?php } ?>
  <?php foreach ($files as $row) { ?>
  <tr>
    <td><a href="./fileviewer.php?file_id=<?php echo (int) $row['file_id']; ?>"><?php echo hd_e($row['file_name']); ?></a></td>
    <td><?php echo hd_e($row['file_description']); ?></td>
    <td><?php echo hd_e($row['owner_name']); ?></td>
    <td class="text-end"><?php echo file_size((int) $row['file_size']); ?></td>
    <td class="text-nowrap"><?php echo $row['file_datetime'] ? $AppUI->formatTZAwareTime($row['file_datetime'], $df) : ''; ?></td>
  </tr>
  <?php } ?>
  </tbody>
</table>
</div>
