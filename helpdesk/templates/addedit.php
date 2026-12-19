<?php
/**
 * Add or edit a ticket.
 *
 * From addedit.php: $hditem, $item_id, $tc (when it was created), $users,
 * $watchers, $allowedCompanies, $is_client, $client_disable, $emailNotify,
 * $deadline_date, $df, $ict, $ics, $ist, $ipr, $isv, $ios, $iap. Its script
 * holds submitIt(), the contact dialog, changeList()/selectList() for the
 * project and task lists, and the calendar.
 */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$field = function ($key) use ($hditem) {
    return isset($hditem[$key]) ? $hditem[$key] : '';
};
$select = 'size="1" class="text form-select form-select-sm"';
?>
<form name="frmHelpDeskItem" action="?m=helpdesk" method="post" enctype="multipart/form-data" accept-charset="utf-8">
  <input type="hidden" name="dosql" value="do_item_aed" />
  <input name="del" type="hidden" value="0" />
  <input type="hidden" name="item_id" value="<?php echo (int) $item_id; ?>" />
  <input type="hidden" name="item_requestor_type" value="<?php echo hd_e($field('item_requestor_type')); ?>" />
  <input type="hidden" name="item_requestor_id" id="item_requestor_id" value="<?php echo hd_e($field('item_requestor_id')); ?>" />
  <input type="hidden" name="item_created" value="<?php echo hd_e($field('item_created')); ?>" />
  <?php if (!$item_id) { ?>
  <input type="hidden" name="item_created_by" value="<?php echo (int) $AppUI->user_id; ?>" />
  <?php } ?>

  <div class="std addedit helpdesk">
    <div class="row g-3 p-2">
      <div class="col-12 col-lg-6">
        <?php if ($item_id) { ?>
        <div class="mb-2"><span class="form-label d-block"><?php echo $AppUI->_('Date Created'); ?></span><strong><?php echo hd_e($tc); ?></strong></div>
        <?php } ?>
        <div class="mb-2">
          <label for="it" class="form-label"><span class="text-danger">*</span> <?php echo $AppUI->_('Title'); ?></label>
          <input type="text" class="text form-control form-control-sm" id="it" name="item_title" value="<?php echo hd_e($field('item_title')); ?>" maxlength="64" required aria-required="true" />
        </div>
        <div class="mb-2">
          <label for="ir" class="form-label"><span class="text-danger">*</span> <?php echo $AppUI->_('Requestor'); ?></label>
          <div class="input-group input-group-sm">
            <input type="text" class="text form-control form-control-sm" id="ir" name="item_requestor" value="<?php echo hd_e($field('item_requestor')); ?>" maxlength="64" required aria-required="true"
                   onchange="if (this.value != oldRequestor) { document.frmHelpDeskItem.item_requestor_id.value = 0; oldRequestor = this.value; }" />
            <input type="button" class="button btn btn-outline-secondary btn-sm" value="<?php echo $AppUI->_('Contacts'); ?>" aria-label="<?php echo $AppUI->_('Contacts') . (function_exists('w2p_new_window_text') ? ' ' . w2p_new_window_text() : ''); ?>" onclick="popContactDialog();" />
          </div>
        </div>
        <div class="mb-2">
          <label for="ire" class="form-label">&dagger; <?php echo $AppUI->_('Requestor E-mail'); ?></label>
          <input type="email" class="text form-control form-control-sm" id="ire" name="item_requestor_email" value="<?php echo hd_e($field('item_requestor_email')); ?>" maxlength="64" autocomplete="off" />
        </div>
        <div class="mb-2">
          <label for="irp" class="form-label">&dagger; <?php echo $AppUI->_('Requestor Phone'); ?></label>
          <input type="tel" class="text form-control form-control-sm" id="irp" name="item_requestor_phone" value="<?php echo hd_e($field('item_requestor_phone')); ?>" maxlength="30" autocomplete="off" />
        </div>
        <div class="mb-2">
          <label for="item_company_id" class="form-label"><?php echo $AppUI->_('Company'); ?></label>
          <?php echo arraySelect($allowedCompanies, 'item_company_id', $select . ' onchange="changeList(\'item_project_id\', projects, this.options[this.selectedIndex].value)"', $field('item_company_id')); ?>
        </div>
        <div class="mb-2">
          <label for="item_project_id" class="form-label"><?php echo $AppUI->_('Project'); ?></label>
          <select name="item_project_id" id="item_project_id" <?php echo $select; ?> onchange="changeList('item_task_id', tasks, this.options[this.selectedIndex].value)"></select>
        </div>
        <div class="mb-2">
          <label for="item_task_id" class="form-label"><?php echo $AppUI->_('Task'); ?></label>
          <select name="item_task_id" id="item_task_id" <?php echo $select; ?>></select>
        </div>
        <div class="mb-2">
          <label for="item_assigned_to" class="form-label"><?php echo $AppUI->_('Assigned To'); ?></label>
          <?php echo hd_select(arrayMerge(array(0 => ''), $users), 'item_assigned_to', $select . $client_disable . ' onchange="updateStatus(this)"', $field('item_assigned_to')); ?>
        </div>
        <fieldset class="mb-2">
          <legend class="form-label fs-6 mb-1"><?php echo $AppUI->_('Email Notification'); ?></legend>
          <div class="form-check form-check-inline">
            <input type="radio" class="form-check-input" name="item_notify" value="1" id="ina" <?php echo ($emailNotify ? 'checked="checked"' : '') . $client_disable; ?> />
            <label class="form-check-label" for="ina"><?php echo $AppUI->_('Yes'); ?></label>
          </div>
          <div class="form-check form-check-inline">
            <input type="radio" class="form-check-input" name="item_notify" value="0" id="inn" <?php echo (!$emailNotify ? 'checked="checked"' : '') . $client_disable; ?> />
            <label class="form-check-label" for="inn"><?php echo $AppUI->_('No'); ?></label>
          </div>
        </fieldset>
      </div>

      <div class="col-12 col-lg-6">
        <div class="mb-2">
          <label for="item_calltype" class="form-label"><?php echo $AppUI->_('Call Type'); ?></label>
          <?php echo arraySelect($ict, 'item_calltype', $select, $field('item_calltype'), true); ?>
        </div>
        <div class="mb-2">
          <label for="item_source" class="form-label"><?php echo $AppUI->_('Call Source'); ?></label>
          <?php echo arraySelect($ics, 'item_source', $select, $field('item_source'), true); ?>
        </div>
        <div class="mb-2">
          <label for="item_status" class="form-label"><?php echo $AppUI->_('Status'); ?></label>
          <?php echo arraySelect($ist, 'item_status', $select . $client_disable, $field('item_status'), true); ?>
        </div>
        <div class="mb-2">
          <label for="item_priority" class="form-label"><?php echo $AppUI->_('Priority'); ?></label>
          <?php echo arraySelect($ipr, 'item_priority', $select, $field('item_priority'), true); ?>
        </div>
        <div class="mb-2">
          <label for="item_severity" class="form-label"><?php echo $AppUI->_('Severity'); ?></label>
          <?php echo arraySelect($isv, 'item_severity', $select, $field('item_severity'), true); ?>
        </div>
        <div class="mb-2">
          <label for="item_service" class="form-label"><?php echo $AppUI->_('Service'); ?></label>
          <?php echo arraySelect($ios, 'item_service', $select, $field('item_service'), true); ?>
        </div>
        <div class="mb-2">
          <label for="item_application" class="form-label"><?php echo $AppUI->_('Application'); ?></label>
          <?php echo arraySelect($iap, 'item_application', $select, $field('item_application'), true); ?>
        </div>
        <div class="mb-2">
          <label for="deadline" class="form-label"><?php echo $AppUI->_('Deadline'); ?></label>
          <input type="hidden" name="item_deadline" value="<?php echo ($item_id && null !== $field('item_deadline') && '' !== $field('item_deadline')) ? $deadline_date->format(FMT_DATETIME_MYSQL) : ''; ?>" />
          <div class="d-flex align-items-center gap-1">
            <input type="text" name="deadline" id="deadline" class="text form-control form-control-sm" disabled="disabled"
                   value="<?php echo ($item_id && null !== $field('item_deadline') && '' !== $field('item_deadline')) ? hd_e($deadline_date->format($df)) : $AppUI->_('Not Specified'); ?>" />
            <a href="javascript: void(0);" aria-label="<?php echo $AppUI->_('Calendar'); ?>" onclick="return showCalendar('deadline', '<?php echo $df; ?>', 'frmHelpDeskItem', null, true)">
              <img src="<?php echo w2PfindImage('calendar.gif'); ?>" width="24" height="12" alt="<?php echo $AppUI->_('Calendar'); ?>" />
            </a>
          </div>
        </div>
        <div class="mb-2">
          <label for="task_log_hours" class="form-label d-block"><?php echo $AppUI->_('Hours Worked'); ?></label>
          <input type="text" class="text form-control form-control-sm text-end w-auto" name="task_log_hours" id="task_log_hours" value="0" maxlength="8" size="4" />
        </div>
      </div>

      <div class="col-12 col-lg-7">
        <label for="summary" class="form-label"><span class="text-danger">*</span> <?php echo $AppUI->_('Summary'); ?></label>
        <textarea id="summary" rows="12" class="textarea form-control" name="item_summary" required aria-required="true"><?php echo hd_e($field('item_summary')); ?></textarea>
      </div>
      <div class="col-12 col-lg-5">
        <label for="watchers_select" class="form-label"><?php echo $AppUI->_('Watchers'); ?></label>
        <select name="watchers_select" size="14" id="watchers_select" multiple="multiple" class="<?php echo $is_client ? 'disabledText' : 'text'; ?> form-select"<?php echo $is_client ? ' disabled="disabled"' : ''; ?>>
          <?php foreach ($users as $id => $name) {
              $selected = ($item_id && array_key_exists($id, $watchers)) || (!$item_id && $watchers && in_array($id, $watchers));
              ?>
          <option value="<?php echo (int) $id; ?>"<?php echo $selected ? ' selected="selected"' : ''; ?>><?php echo hd_e($name); ?></option>
          <?php } ?>
        </select>
        <input type="hidden" name="watchers" value="" />
      </div>

      <div class="col-12">
        <label for="hdfile" class="form-label"><?php echo $AppUI->_('Attach a file'); ?></label>
        <input type="file" name="hdfile" id="hdfile" class="form-control form-control-sm" />
      </div>

      <div class="col-12 small">
        <span class="text-danger">* <?php echo $AppUI->_('Required field'); ?></span><br />
        &dagger; <?php echo $AppUI->_('helpdeskFieldMessage'); ?>
      </div>

      <div class="col-12 d-flex justify-content-between">
        <input type="button" value="<?php echo $AppUI->_('back'); ?>" class="button btn btn-secondary btn-sm" onclick="history.back(-1);" />
        <input type="button" value="<?php echo $AppUI->_('submit'); ?>" class="button btn btn-primary btn-sm" onclick="submitIt()" />
      </div>
    </div>
  </div>
</form>
