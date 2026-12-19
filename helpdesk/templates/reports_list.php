<?php
/**
 * Help Desk Reports: the reports to choose from.
 *
 * From reports.php: $reportsAvailable (url, name, description).
 */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}
?>
<div class="std p-2">
  <h2 class="h5"><?php echo $AppUI->_('Reports Available'); ?></h2>
  <ul class="list-unstyled mb-0">
    <?php foreach ($reportsAvailable as $report) { ?>
    <li class="mb-1"><a class="text-decoration-underline" href="<?php echo hd_e($report['url']); ?>"><?php echo hd_e($report['name']); ?></a><?php echo '' != $report['description'] ? ' - ' . hd_e($report['description']) : ''; ?></li>
    <?php } ?>
  </ul>
</div>
