<?php
/**
 * Help Desk Configure: one field per setting in $config_options, grouped
 * under its headings.
 *
 * From configure.php: $config_options. Its script holds enableWatcherList().
 */
if (!defined('W2P_BASE_DIR')) {
    die('You should not access this file directly.');
}

$useDefWatcher = 0;
?>
<form method="post" accept-charset="utf-8" class="std addedit helpdesk-config">
  <div class="p-2">
  <?php foreach ($config_options as $key => $value) {
      if ('heading' == substr($key, 0, 7)) { ?>
    <h2 class="h6 border-bottom pb-1 mt-3"><?php echo $value; ?></h2>
      <?php continue;
      }
      $id = hd_e($key);
      ?>
    <div class="row g-2 mb-2 align-items-center">
      <?php if ('radio' == $value['type']) { ?>
      <div class="col-12 col-md-5 text-md-end" id="<?php echo $id; ?>_label"><?php echo $value['description']; ?></div>
      <?php } else { ?>
      <label class="col-12 col-md-5 text-md-end mb-0" for="<?php echo $id; ?><?php echo ('multiselect' == $value['type']) ? '[]' : ''; ?>"><?php echo $value['description']; ?></label>
      <?php } ?>
      <div class="col-12 col-md-7">
      <?php switch ($value['type']) {
          case 'checkbox': ?>
        <input type="checkbox" class="form-check-input" name="<?php echo $id; ?>" id="<?php echo $id; ?>"<?php echo $value['value'] ? ' checked="checked"' : ''; ?> />
          <?php break;
          case 'text': ?>
        <input type="text" class="text form-control form-control-sm" name="<?php echo $id; ?>" id="<?php echo $id; ?>" value="<?php echo hd_e($value['value']); ?>" size="32" />
          <?php break;
          case 'select':
              echo hd_select($value['list'], $key, 'class="text form-select form-select-sm" size="1" ' . (isset($value['events']) ? $value['events'] : ''), $value['value']);
              break;
          case 'multiselect':
              $selected = explode(',', (string) $value['value']); ?>
        <select name="<?php echo $id; ?>[]" id="<?php echo $id; ?>[]" multiple="multiple" size="5" class="<?php echo $useDefWatcher ? 'text' : 'disabledText'; ?> form-select"<?php echo $useDefWatcher ? '' : ' disabled="disabled"'; ?>>
          <?php foreach ($value['list'] as $k => $v) { ?>
          <option value="<?php echo hd_e($k); ?>"<?php echo in_array($k, $selected) ? ' selected="selected"' : ''; ?>><?php echo hd_e($v); ?></option>
          <?php } ?>
        </select>
              <?php break;
          case 'radio':
              $useDefWatcher = $value['value'] ? 1 : 0; ?>
        <div role="radiogroup" aria-labelledby="<?php echo $id; ?>_label">
          <?php foreach ($value['buttons'] as $v => $n) { ?>
          <div class="form-check form-check-inline">
            <input type="radio" class="form-check-input" name="<?php echo $id; ?>" id="<?php echo $id . '_' . hd_e($v); ?>" value="<?php echo hd_e($v); ?>"<?php echo ($value['value'] == $v) ? ' checked="checked"' : ''; ?> <?php echo isset($value['events']) ? $value['events'] : ''; ?><?php echo ('default_watcher' == $key) ? ' onclick="enableWatcherList(' . (int) $v . ')"' : ''; ?> />
            <label class="form-check-label" for="<?php echo $id . '_' . hd_e($v); ?>"><?php echo $n; ?></label>
          </div>
          <?php } ?>
        </div>
              <?php break;
          default:
              break;
      } ?>
      </div>
    </div>
  <?php } ?>
    <div class="d-flex justify-content-end gap-2 mt-3">
      <input type="submit" class="button btn btn-secondary btn-sm" name="Cancel" value="<?php echo $AppUI->_('back'); ?>" />
      <input type="submit" class="button btn btn-primary btn-sm" name="Save" value="<?php echo $AppUI->_('save'); ?>" />
    </div>
  </div>
</form>
