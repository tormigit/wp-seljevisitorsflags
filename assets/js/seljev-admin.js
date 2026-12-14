(function($){
  function normalize(s){return (s||"").toString().toLowerCase();}

  function renderSelectedItem(code,name){
    var removeText = (window.seljevAdmin && seljevAdmin.i18n && seljevAdmin.i18n.remove) ? seljevAdmin.i18n.remove : 'Remove';
    var $li = $(
      '<li class="svf-selected-item" data-code="'+code+'" data-name="'+name+'">'+
        '<span class="svf-selected-handle" aria-hidden="true">&#9776;</span>'+
        '<span class="svf-selected-label"></span>'+
        '<input type="hidden" name="seljev_selected_countries[]" value="'+code+'" />'+
        '<button type="button" class="button-link svf-selected-remove">'+removeText+'</button>'+
      '</li>'
    );

    $li.find('.svf-selected-label').text(name+' ('+code+')');
    return $li;
  }

  function isAlreadySelected(code){
    return $('#svf-selected').find('[data-code="'+code+'"]').length > 0;
  }

  $(function(){
    var $search = $('.svf-country-search');
    var $list = $('.svf-country-list');
    var $selected = $('#svf-selected');
    var $selectedCount = $('#svf-selected-count');
    var $undoBox = $('.svf-clear-undo');
    var $btnSelectAll = $('.svf-bulk-select-all');
    var $btnClearAll = $('.svf-bulk-clear-all');
    var $btnSelectEU = $('.svf-bulk-select-eu');
    var $btnSelectEEA = $('.svf-bulk-select-eea');
    var entranceCache = {
      animation: null,
      duration: null,
      stagger: null,
      trigger: null
    };

    function updateSelectedCount(){
      if (!$selectedCount.length) {
        return;
      }
      var n = $selected.find('.svf-selected-item').length;
      $selectedCount.text('(' + n + ')');
    }

    function hideUndo(){
      if ($undoBox.length) {
        $undoBox.hide().empty();
      }
    }

    function addSelected(code, name){
      if (!code || !name) {
        return;
      }
      if (!$selected.length) {
        return;
      }
      if (isAlreadySelected(code)) {
        return;
      }

      $selected.append(renderSelectedItem(code, name));
      updateSelectedCount();
    }

    function clearAllSelected(){
      if (!$selected.length) {
        return;
      }

      var prev = [];
      $selected.find('.svf-selected-item').each(function(){
        var $item = $(this);
        var code = ($item.data('code') || '').toString();
        var name = ($item.data('name') || '').toString();
        if (code && name) {
          prev.push({code: code, name: name});
        }
      });

      $selected.find('.svf-selected-item').each(function(){
        var $item = $(this);
        var code = ($item.data('code') || '').toString();
        var name = ($item.data('name') || '').toString();
        if (code && name) {
          insertAllCountryButton(code, name);
        }
      });

      $selected.empty();
      updateSelectedCount();

      if (prev.length && $undoBox.length) {
        var clearedText = (window.seljevAdmin && seljevAdmin.i18n && seljevAdmin.i18n.cleared) ? seljevAdmin.i18n.cleared : 'Selection cleared.';
        var undoText = (window.seljevAdmin && seljevAdmin.i18n && seljevAdmin.i18n.undo) ? seljevAdmin.i18n.undo : 'Undo';
        $undoBox
          .data('svfPrevSelection', prev)
          .html('<span class="svf-cleared-msg">'+clearedText+'</span> <button type="button" class="button-link svf-undo-clear">'+undoText+'</button>')
          .show();
      }
    }

    function selectFromCodes(codes){
      if (!codes || !codes.length) {
        return;
      }

      codes.forEach(function(code){
        if (!code || isAlreadySelected(code)) {
          return;
        }

        var $btn = $list.find('.svf-country-add[data-code="'+code+'"]');
        if (!$btn.length) {
          return;
        }

        var name = ($btn.data('name') || '').toString();
        if (!name) {
          return;
        }

        addSelected(code, name);
        $btn.remove();
      });

      updateSelectedCount();
    }

    function updateScrollerSettingsVisibility(){
      var $radios = $('input[name="seljev_settings[display_mode]"]');
      if (!$radios.length) {
        return;
      }

      var mode = $radios.filter(':checked').val();
      var isTicker = mode === 'ticker';
      $('.svf-scroller-section, .svf-scroller-setting').toggle(isTicker);

      var $staticRows = $('.svf-static-setting');
      var $layout = $('#seljev_layout');
      var $columns = $('#seljev_columns');
      var $align = $('#seljev_align');
      var $staticControls = $layout.add($columns).add($align);
      $staticRows.toggle(!isTicker);
      $staticControls.prop('disabled', isTicker);

      var $entranceRows = $('.svf-entrance-section, .svf-entrance-setting');
      var $animation = $('#seljev_animation');
      var $duration = $('#seljev_duration_ms');
      var $stagger = $('#seljev_stagger_ms');
      var $trigger = $('#seljev_trigger');
      var $entranceControls = $animation.add($duration).add($stagger).add($trigger);

      if (isTicker) {
        if ($animation.length) {
          entranceCache.animation = $animation.val();
        }
        if ($duration.length) {
          entranceCache.duration = $duration.val();
        }
        if ($stagger.length) {
          entranceCache.stagger = $stagger.val();
        }
        if ($trigger.length) {
          entranceCache.trigger = $trigger.val();
        }

        $entranceRows.hide();
        $entranceControls.prop('disabled', true);
        if ($animation.length) {
          $animation.val('none');
        }
      } else {
        $entranceRows.show();
        $entranceControls.prop('disabled', false);

        if ($animation.length && entranceCache.animation !== null) {
          $animation.val(entranceCache.animation);
        }
        if ($duration.length && entranceCache.duration !== null) {
          $duration.val(entranceCache.duration);
        }
        if ($stagger.length && entranceCache.stagger !== null) {
          $stagger.val(entranceCache.stagger);
        }
        if ($trigger.length && entranceCache.trigger !== null) {
          $trigger.val(entranceCache.trigger);
        }
      }
    }

    function updateFlagSourcePathVisibility(){
      var $select = $('#seljev_flag_source');
      if (!$select.length) {
        return;
      }

      var source = $select.val();
      $('.svf-userflags-path').toggle(source === 'userflags');
    }

    function updateTextColorModeVisibility(){
      var $select = $('#seljev_text_color_mode');
      if (!$select.length) {
        return;
      }

      var mode = ($select.val() || '').toString();
      var isCustom = mode === 'custom';
      $('.svf-text-color-custom-row').toggle(isCustom);
      $('#seljev_text_color').prop('disabled', !isCustom);
    }

    function insertAllCountryButton(code, name){
      if (!code || !name) {
        return;
      }

      if ($list.find('.svf-country-add[data-code="'+code+'"]').length) {
        return;
      }

      var $btn = $('<button type="button" class="svf-country-add"></button>');
      $btn.attr('data-code', code);
      $btn.attr('data-name', name);
      $btn.text(name+' ('+code+')');

      var inserted = false;
      var nameNorm = normalize(name);
      $list.find('.svf-country-add').each(function(){
        var $existing = $(this);
        var existingName = ($existing.data('name') || '').toString();
        var existingCode = ($existing.data('code') || '').toString();
        var cmpName = nameNorm.localeCompare(normalize(existingName));
        if (cmpName < 0 || (cmpName === 0 && code.toLowerCase() < existingCode.toLowerCase())) {
          $existing.before($btn);
          inserted = true;
          return false;
        }
      });

      if (!inserted) {
        $list.append($btn);
      }
    }

    function removeSelectedFromAllCountries(){
      if (!$selected.length || !$list.length) {
        return;
      }

      $selected.find('.svf-selected-item').each(function(){
        var code = ($(this).data('code') || '').toString();
        if (code) {
          $list.find('.svf-country-add[data-code="'+code+'"]').remove();
        }
      });
    }

    if ($selected.length) {
      $selected.sortable({
        handle: '.svf-selected-handle',
        axis: 'y'
      });
    }

    removeSelectedFromAllCountries();

    updateSelectedCount();

    $btnSelectAll.on('click', function(){
      $list.find('.svf-country-add').each(function(){
        var $btn = $(this);
        var code = ($btn.data('code')||'').toString();
        var name = ($btn.data('name')||'').toString();
        addSelected(code, name);
      });
      $list.find('.svf-country-add').remove();
      $search.trigger('input');
      hideUndo();
    });

    $btnClearAll.on('click', function(){
      var confirmText = (window.seljevAdmin && seljevAdmin.i18n && seljevAdmin.i18n.clear_all_confirm) ? seljevAdmin.i18n.clear_all_confirm : 'Clear all selected countries?';
      if (!window.confirm(confirmText)) {
        return;
      }
      clearAllSelected();
      $search.trigger('input');
    });

    $btnSelectEU.on('click', function(){
      selectFromCodes([
        'AT','BE','BG','HR','CY','CZ','DK','EE','FI','FR','DE','GR','HU','IE','IT','LV','LT','LU','MT','NL','PL','PT','RO','SK','SI','ES','SE'
      ]);
      $search.trigger('input');
    });

    $btnSelectEEA.on('click', function(){
      selectFromCodes([
        'AT','BE','BG','HR','CY','CZ','DK','EE','FI','FR','DE','GR','HU','IE','IT','LV','LT','LU','MT','NL','PL','PT','RO','SK','SI','ES','SE','IS','LI','NO'
      ]);
      $search.trigger('input');
    });

    $search.on('input', function(){
      var q = normalize($(this).val());
      $list.find('.svf-country-add').each(function(){
        var $btn = $(this);
        var name = normalize($btn.data('name'));
        var code = normalize($btn.data('code'));
        var show = q === '' || name.indexOf(q) !== -1 || code.indexOf(q) !== -1;
        $btn.toggle(show);
      });
    });

    $search.trigger('input');

    $list.on('click', '.svf-country-add', function(){
      var $btn = $(this);
      var code = ($btn.data('code')||'').toString();
      var name = ($btn.data('name')||'').toString();

      if (!code || isAlreadySelected(code)) {
        return;
      }

      $selected.append(renderSelectedItem(code, name));
      $btn.remove();
      $search.trigger('input');
      updateSelectedCount();
      hideUndo();
    });

    $selected.on('click', '.svf-selected-remove', function(){
      var $item = $(this).closest('.svf-selected-item');
      var code = ($item.data('code') || '').toString();
      var name = ($item.data('name') || '').toString();
      $item.remove();

      if (code && name) {
        insertAllCountryButton(code, name);
        $search.trigger('input');
      }

      updateSelectedCount();
    });

    $(document).on('click', '.svf-undo-clear', function(){
      if (!$undoBox.length || !$selected.length) {
        return;
      }
      var prev = $undoBox.data('svfPrevSelection');
      if (!prev || !prev.length) {
        hideUndo();
        return;
      }
      prev.forEach(function(item){
        if (!item || !item.code || !item.name) {
          return;
        }
        addSelected(item.code, item.name);
        $list.find('.svf-country-add[data-code="'+item.code+'"]').remove();
      });
      $search.trigger('input');
      hideUndo();
    });

    var $builderOut = $('#seljev_shortcode_builder_out');
    if ($builderOut.length) {
      var $builder = $('.svf-shortcode-builder');
      var currentMode = ($builder.data('current-mode') || '').toString();
      var $countriesMode = $('input[name="seljev_builder_countries_mode"]');
      var $countries = $('#seljev_builder_countries');
      var $mode = $('#seljev_builder_mode');
      var $tickerDirection = $('#seljev_builder_ticker_direction');
      var $tickerDuration = $('#seljev_builder_ticker_duration');
      var $tickerEdgeFade = $('#seljev_builder_ticker_edge_fade');
      var $tickerBounce = $('#seljev_builder_ticker_bounce');
      var $size = $('#seljev_builder_size');
      var $gap = $('#seljev_builder_gap');
      var $layout = $('#seljev_builder_layout');
      var $columns = $('#seljev_builder_columns');
      var $align = $('#seljev_builder_align');
      var $names = $('#seljev_builder_names');
      var $animation = $('#seljev_builder_animation');
      var $duration = $('#seljev_builder_duration');
      var $stagger = $('#seljev_builder_stagger');
      var $trigger = $('#seljev_builder_trigger');

      function getEffectiveMode(){
        var v = ($mode.val() || '').toString();
        if (v) {
          return v;
        }
        if (currentMode === 'ticker' || currentMode === 'static') {
          return currentMode;
        }
        return 'static';
      }

      function updateBuilderVisibility(){
        var effective = getEffectiveMode();
        var isTicker = effective === 'ticker';
        $('.svf-builder-ticker-option').toggle(isTicker);
        $('.svf-builder-static-option').toggle(!isTicker);
        $('.svf-builder-entrance-option').toggle(!isTicker);

        var useCustom = $countriesMode.filter(':checked').val() === 'custom';
        $countries.prop('disabled', !useCustom);
      }

      function sanitizeAttrValue(v){
        return (v || '').toString().replace(/\"/g, '').trim();
      }

      function addAttr(attrs, key, value){
        value = sanitizeAttrValue(value);
        if (!value) {
          return;
        }
        attrs.push(key + '="' + value + '"');
      }

      function buildShortcode(){
        var attrs = [];

        var effectiveMode = getEffectiveMode();

        if ($countriesMode.filter(':checked').val() === 'custom') {
          addAttr(attrs, 'countries', $countries.val());
        }

        addAttr(attrs, 'mode', $mode.val());
        addAttr(attrs, 'size', $size.val());
        addAttr(attrs, 'gap', $gap.val());
        addAttr(attrs, 'names', $names.val());

        if (effectiveMode === 'ticker') {
          addAttr(attrs, 'ticker_direction', $tickerDirection.val());
          addAttr(attrs, 'ticker_duration', $tickerDuration.val());
          addAttr(attrs, 'ticker_edge_fade', $tickerEdgeFade.val());
          addAttr(attrs, 'ticker_bounce', $tickerBounce.val());
        } else {
          addAttr(attrs, 'layout', $layout.val());
          addAttr(attrs, 'columns', $columns.val());
          addAttr(attrs, 'align', $align.val());
          addAttr(attrs, 'animation', $animation.val());
          addAttr(attrs, 'duration', $duration.val());
          addAttr(attrs, 'stagger', $stagger.val());
          addAttr(attrs, 'trigger', $trigger.val());
        }

        var shortcode = '[seljev_flags';
        if (attrs.length) {
          shortcode += ' ' + attrs.join(' ');
        }
        shortcode += ']';
        $builderOut.val(shortcode);
      }

      $(document).on('change', 'input[name="seljev_builder_countries_mode"]', function(){
        updateBuilderVisibility();
        buildShortcode();
      });

      $(document).on('input change', '#seljev_builder_countries, #seljev_builder_mode, #seljev_builder_ticker_direction, #seljev_builder_ticker_duration, #seljev_builder_ticker_edge_fade, #seljev_builder_ticker_bounce, #seljev_builder_size, #seljev_builder_gap, #seljev_builder_layout, #seljev_builder_columns, #seljev_builder_align, #seljev_builder_names, #seljev_builder_animation, #seljev_builder_duration, #seljev_builder_stagger, #seljev_builder_trigger', function(){
        updateBuilderVisibility();
        buildShortcode();
      });

      updateBuilderVisibility();
      buildShortcode();
    }

    $(document).on('click', '.svf-copy-shortcode', function(){
      var $btn = $(this);
      var target = ($btn.data('target') || '').toString();
      if (!target) {
        return;
      }

      var $input = $(target);
      if (!$input.length) {
        return;
      }

      var value = ($input.val() || '').toString();
      if (!value) {
        return;
      }

      var copyText   = (window.seljevAdmin && seljevAdmin.i18n && seljevAdmin.i18n.copy)   ? seljevAdmin.i18n.copy   : 'Copy';
      var copiedText = (window.seljevAdmin && seljevAdmin.i18n && seljevAdmin.i18n.copied) ? seljevAdmin.i18n.copied : 'Copied';
      var restore = function(){
        $btn.prop('disabled', false).text(copyText);
      };

      $btn.prop('disabled', true);

      var done = function(ok){
        if (ok) {
          $btn.text(copiedText);
        } else {
          restore();
          return;
        }
        setTimeout(restore, 1200);
      };

      if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(value).then(function(){
          done(true);
        }).catch(function(){
          done(false);
        });
        return;
      }

      $input.trigger('focus');
      $input[0].select();
      try {
        var ok = document.execCommand('copy');
        done(!!ok);
      } catch (e) {
        done(false);
      }
    });

    $(document).on('change', 'input[name="seljev_settings[display_mode]"]', updateScrollerSettingsVisibility);
    updateScrollerSettingsVisibility();

    $(document).on('change', '#seljev_flag_source', updateFlagSourcePathVisibility);
    updateFlagSourcePathVisibility();

    $(document).on('change', '#seljev_text_color_mode', updateTextColorModeVisibility);
    updateTextColorModeVisibility();

    var $textColor = $('#seljev_text_color');
    if ($textColor.length && $.fn.wpColorPicker) {
      $textColor.wpColorPicker();
    }

    // Readme modal
    $(document).on('click', '#svf-readme-link', function(e){
      e.preventDefault();
      $('#svf-readme-modal').addClass('svf-modal-open');
      $('body').css('overflow', 'hidden');
    });

    $(document).on('click', '.svf-modal__close', function(){
      $('#svf-readme-modal').removeClass('svf-modal-open');
      $('body').css('overflow', '');
    });

    $(document).on('click', '.svf-modal-backdrop', function(e){
      if (e.target === this) {
        $('#svf-readme-modal').removeClass('svf-modal-open');
        $('body').css('overflow', '');
      }
    });

    $(document).on('keydown', function(e){
      if (e.key === 'Escape' && $('#svf-readme-modal').hasClass('svf-modal-open')) {
        $('#svf-readme-modal').removeClass('svf-modal-open');
        $('body').css('overflow', '');
      }
    });
  });
})(jQuery);
