/**
 * Vikookie – Cookie Consent Manager – Admin JS
 * @version 1.0.3
 */
/* global ajaxurl, gccmAdmin */
(function ($) {
  'use strict';

  var i18n = ( window.gccmAdmin && gccmAdmin.i18n ) || {};
  function t( key, fallback ) { return i18n[ key ] || fallback; }
  function errorMessage( r ) { return ( r && r.data && r.data.message ) || t( 'error', 'Something went wrong. Please try again.' ); }

  /** Offer a string as a file download. */
  function download( content, type, filename ) {
    var blob = new Blob( [ content ], { type: type } );
    var a = document.createElement( 'a' );
    a.href = URL.createObjectURL( blob );
    a.download = filename;
    document.body.appendChild( a );
    a.click();
    a.remove();
    setTimeout( function () { URL.revokeObjectURL( a.href ); }, 1000 );
  }

  /** Inline notice built with text nodes, so server messages are never parsed as HTML. */
  function inlineNotice( type, msg ) {
    return $( '<div class="notice inline"><p></p></div>' ).addClass( 'notice-' + type ).find( 'p' ).text( msg ).end();
  }

  /* ─── Live Banner Preview ───────────────────────────────────── */
  function initBannerPreview() {
    var $preview = $('#gccm-banner-preview');
    if ( ! $preview.length ) return;

    // Colour picker
    if ( $.fn.wpColorPicker ) {
      $('#gccm_primary_color').wpColorPicker({
        change: function () { setTimeout( updatePreview, 10 ); },
        clear:  function () { setTimeout( updatePreview, 10 ); }
      });
    }

    // Re-render on any field change
    $('#gccm-banner-form').on('input change', 'input, select, textarea', function () {
      updatePreview();
    });

    updatePreview();
  }

  function updatePreview() {
    var $preview = $('#gccm-banner-preview');
    if ( ! $preview.length ) return;

    var title      = $('#gccm_banner_title').val()       || 'We value your privacy';
    var desc       = $('#gccm_banner_description').val() || 'We use cookies to enhance your experience.';
    var acceptText = $('#gccm_accept_all_text').val()    || 'Accept All';
    var rejectText = $('#gccm_reject_all_text').val()    || 'Reject All';
    var manageText = $('#gccm_preferences_text').val()   || 'Manage Preferences';
    var color      = $('#gccm_primary_color').val()      || '#2563eb';
    var position   = $('#gccm_banner_position').val()    || 'bottom_bar';
    var theme      = $('#gccm_banner_theme').val()       || 'light';

    // Theme colours + glass flag
    var themes = {
      light:         { bg: '#ffffff',               text: '#1f2937', muted: '#6b7280', border: '#e5e7eb',              glass: false },
      dark:          { bg: '#1e1e2e',               text: '#e2e8f0', muted: '#94a3b8', border: '#334155',              glass: false },
      minimal:       { bg: '#f9fafb',               text: '#374151', muted: '#9ca3af', border: '#f3f4f6',              glass: false },
      glassmorphism: { bg: 'rgba(255,255,255,.18)', text: '#1f2937', muted: '#4b5563', border: 'rgba(255,255,255,.4)', glass: true  }
    };
    var t = themes[ theme ] || themes.light;

    var posLabels = {
      bottom_bar:   '⬇ Bottom Bar',
      top_bar:      '⬆ Top Bar',
      floating_box: '📦 Floating Box',
      center_modal: '⬛ Center Modal',
      fullscreen:   '🖥 Fullscreen'
    };

    // Glass blur — only visible against the colourful gradient page bg
    var glassExtra = t.glass
      ? 'backdrop-filter:blur(10px);-webkit-backdrop-filter:blur(10px);box-shadow:0 4px 24px rgba(0,0,0,.18);'
      : '';

    var bannerBase = 'background:' + t.bg + ';color:' + t.text + ';border:1px solid ' + t.border + ';' + glassExtra;

    // Scaled-down banner content
    var bannerContent =
        '<p style="font-weight:700;margin:0 0 5px;font-size:11px;color:' + t.text + ';">' + escHtml( title ) + '</p>'
      + '<p style="font-size:9px;color:' + t.muted + ';margin:0 0 9px;line-height:1.4;">' + escHtml( desc ) + '</p>'
      + '<div style="display:flex;gap:5px;flex-wrap:wrap;">'
        + '<span style="display:inline-block;padding:4px 10px;border-radius:4px;color:#fff;font-size:9px;font-weight:600;background:' + escHtml( color ) + ';">' + escHtml( acceptText ) + '</span>'
        + '<span style="display:inline-block;padding:4px 10px;border-radius:4px;font-size:9px;font-weight:600;border:1px solid ' + t.border + ';color:' + t.text + ';background:transparent;">' + escHtml( rejectText ) + '</span>'
        + '<span style="display:inline-block;padding:4px 8px;border-radius:4px;font-size:9px;color:' + t.muted + ';">' + escHtml( manageText ) + '</span>'
      + '</div>';

    // Colourful gradient for glassmorphism; lined stripes for other themes
    var pageBg = t.glass
      ? 'linear-gradient(135deg,#667eea,#764ba2)'
      : 'repeating-linear-gradient(0deg,#f1f5f9,#f1f5f9 18px,#e2e8f0 18px,#e2e8f0 19px)';

    // Per-position layout inside the mock viewport
    var vpStyle, bannerStyle, vpContent;

    if ( position === 'bottom_bar' ) {
      vpStyle     = 'display:flex;flex-direction:column;';
      bannerStyle = bannerBase + 'padding:10px 12px;width:100%;box-sizing:border-box;';
      vpContent   = '<div style="flex:1;"></div><div style="' + bannerStyle + '">' + bannerContent + '</div>';

    } else if ( position === 'top_bar' ) {
      vpStyle     = 'display:flex;flex-direction:column;';
      bannerStyle = bannerBase + 'padding:10px 12px;width:100%;box-sizing:border-box;';
      vpContent   = '<div style="' + bannerStyle + '">' + bannerContent + '</div><div style="flex:1;"></div>';

    } else if ( position === 'floating_box' ) {
      vpStyle     = 'position:relative;';
      bannerStyle = bannerBase + 'padding:10px;width:195px;border-radius:8px;position:absolute;bottom:10px;right:10px;';
      vpContent   = '<div style="' + bannerStyle + '">' + bannerContent + '</div>';

    } else if ( position === 'center_modal' ) {
      vpStyle     = 'display:flex;align-items:center;justify-content:center;';
      bannerStyle = bannerBase + 'padding:12px;width:230px;border-radius:8px;';
      vpContent   = '<div style="' + bannerStyle + '">' + bannerContent + '</div>';

    } else { // fullscreen
      vpStyle     = '';
      bannerStyle = bannerBase + 'padding:14px;width:100%;height:100%;box-sizing:border-box;display:flex;flex-direction:column;justify-content:center;';
      vpContent   = '<div style="' + bannerStyle + '">' + bannerContent + '</div>';
    }

    // Keep outer card neutral regardless of theme
    $preview.css({
      background:   '#f8fafc',
      color:        '#1e293b',
      border:       '1px solid #e2e8f0',
      borderRadius: '8px',
      padding:      '14px',
      fontFamily:   '-apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif',
      transition:   'all .25s'
    });

    $preview.html(
      '<div style="font-size:10px;font-weight:600;color:#94a3b8;margin-bottom:8px;letter-spacing:.05em;text-transform:uppercase;">'
        + posLabels[ position ] + ' &nbsp;·&nbsp; ' + theme.charAt(0).toUpperCase() + theme.slice(1)
      + '</div>'
      + '<div style="border-radius:6px;overflow:hidden;border:1px solid #cbd5e1;height:200px;background:' + pageBg + ';' + vpStyle + '">'
        + vpContent
      + '</div>'
    );
  }

  function escHtml( s ) {
    return $('<div>').text( String(s) ).html();
  }

  /* ─── Categories Manager ───────────────────────────────────── */
  function initCategories() {
    var $form = $('#gccm-category-form');
    if ( ! $form.length ) return;

    $('#gccm-add-category').on('click', function () {
      $('#gccm-category-form-title').text( t( 'addCategory', 'Add Category' ) );
      $('#gccm-edit-slug').val('');
      $('#gccm-cat-name, #gccm-cat-slug, #gccm-cat-desc').val('');
      $('#gccm-cat-slug').prop('readonly', false);
      $('#gccm-cat-default').prop('checked', false);
      $form.slideDown(200);
      $('#gccm-cat-name').focus();
    });

    // Auto-slug from name (only when adding new)
    $('#gccm-cat-name').on('input', function () {
      if ( ! $('#gccm-edit-slug').val() ) {
        $('#gccm-cat-slug').val(
          $(this).val().toLowerCase().replace(/[^a-z0-9]+/g, '_').replace(/^_+|_+$/g, '')
        );
      }
    });

    $(document).on('click', '.gccm-edit-category', function () {
      var $b = $(this);
      $('#gccm-category-form-title').text( t( 'editCategory', 'Edit Category' ) );
      $('#gccm-edit-slug').val( $b.data('slug') );
      $('#gccm-cat-name').val( $b.data('name') );
      $('#gccm-cat-slug').val( $b.data('slug') ).prop('readonly', true);
      $('#gccm-cat-desc').val( $b.data('description') );
      $('#gccm-cat-default').prop('checked', '1' === String( $b.data('default') ) );
      $form.slideDown(200);
      $('#gccm-cat-name').focus();
    });

    $('#gccm-cancel-category').on('click', function () {
      $form.slideUp(200);
      $('#gccm-cat-slug').prop('readonly', false);
    });

    $('#gccm-save-category').on('click', function () {
      var name     = $.trim( $('#gccm-cat-name').val() );
      var slug     = $.trim( $('#gccm-cat-slug').val() );
      var desc     = $.trim( $('#gccm-cat-desc').val() );
      var def      = $('#gccm-cat-default').is(':checked') ? 1 : 0;
      var editSlug = $('#gccm-edit-slug').val();

      if ( ! name || ! slug ) { alert( t( 'needNameSlug', 'Name and slug are required.' ) ); return; }
      if ( !/^[a-z0-9_\-]+$/.test(slug) ) { alert( t( 'badSlug', 'Slug may only contain lowercase letters, numbers, hyphens and underscores.' ) ); return; }

      $.post( ajaxurl, {
        action: 'gccm_save_category',
        nonce:  $('#gccm_nonce').val(),
        slug: slug, edit_slug: editSlug,
        name: name, description: desc, 'default': def
      }, function (r) {
        if ( r.success ) { location.reload(); }
        else { alert( errorMessage( r ) ); }
      });
    });

    $(document).on('click', '.gccm-delete-category', function () {
      var slug = $(this).data('slug');
      if ( ! confirm( t( 'confirmCatDel', 'Delete this category? This cannot be undone.' ) ) ) return;
      $.post( ajaxurl, {
        action: 'gccm_delete_category',
        nonce:  $('#gccm_nonce').val(),
        slug: slug
      }, function (r) {
        if ( r.success ) { location.reload(); }
        else { alert( errorMessage( r ) ); }
      });
    });
  }

  /* ─── Cookie Scanner ───────────────────────────────────────── */
  function initScanner() {
    $('#gccm-run-scan').on('click', function () {
      var url = $.trim( $('#gccm-scan-url').val() );
      if ( ! url ) { alert( t( 'enterUrl', 'Please enter a URL.' ) ); return; }

      $('#gccm-run-scan').prop('disabled', true);
      $('#gccm-scan-progress').show();
      $('#gccm-scan-results').hide();

      $.post( ajaxurl, {
        action: 'gccm_run_scan',
        nonce:  $('#gccm_nonce').val(),
        url:    url
      })
      .done(function (r) {
        $('#gccm-run-scan').prop('disabled', false);
        $('#gccm-scan-progress').hide();
        if ( r.success ) {
          var msg = t( 'scanResult', 'Scan complete — found %1$s cookies and %2$s scripts.' )
            .replace( '%1$s', parseInt( r.data.cookies, 10 ) )
            .replace( '%2$s', parseInt( r.data.scripts, 10 ) );
          $('#gccm-scan-results').empty().append( inlineNotice( 'success', msg ) ).show();
        } else {
          $('#gccm-scan-results').empty().append( inlineNotice( 'error', errorMessage( r ) ) ).show();
        }
      })
      .fail(function () {
        $('#gccm-run-scan').prop('disabled', false);
        $('#gccm-scan-progress').hide();
        $('#gccm-scan-results').empty().append( inlineNotice( 'error', t( 'scanError', 'Scan failed. Please try again.' ) ) ).show();
      });
    });
  }

  /* ─── Consent Logs ─────────────────────────────────────────── */
  function initLogs() {
    // Export CSV (Consent Logs page, and Import / Export page with its optional date range).
    $('#gccm-export-csv').on('click', function () {
      $.post( ajaxurl, {
        action:    'gccm_export_consents',
        nonce:     $(this).data('nonce'),
        date_from: $('#export-date-from').val() || '',
        date_to:   $('#export-date-to').val() || ''
      }, function (r) {
        if ( r.success && r.data.csv ) {
          download( r.data.csv, 'text/csv', 'consent-logs-' + new Date().toISOString().slice(0,10) + '.csv' );
        } else {
          alert( ( r.data && r.data.message ) || t( 'exportFail', 'Export failed.' ) );
        }
      });
    });

    // Delete all
    $('#gccm-delete-all-logs').on('click', function () {
      if ( ! confirm( $(this).data('confirm') ) ) return;
      $.post( ajaxurl, { action: 'gccm_delete_consent_logs', nonce: $(this).data('nonce') }, function (r) {
        if ( r.success ) { location.reload(); }
        else { alert( errorMessage( r ) ); }
      });
    });

    // Delete single row
    $(document).on('click', '.gccm-delete-consent', function () {
      if ( ! confirm( t( 'confirmRowDel', 'Delete this consent record?' ) ) ) return;
      var $row = $(this).closest('tr');
      $.post( ajaxurl, {
        action: 'gccm_delete_single_consent',
        nonce:  $(this).data('nonce'),
        uuid:   $(this).data('uuid')
      }, function (r) {
        if ( r.success ) { $row.fadeOut(300, function(){ $(this).remove(); }); }
        else { alert( errorMessage( r ) ); }
      });
    });
  }

  /* ─── Script Manager ──────────────────────────────────────── */
  function initScriptManager() {
    $(document).on('click', '.gccm-save-script-category', function () {
      var $btn  = $(this).prop('disabled', true).text( t( 'saving', 'Saving…' ) );
      var id    = $(this).data('id');
      var cat   = $(this).closest('tr').find('.gccm-script-category').val();
      $.post( ajaxurl, {
        action:    'gccm_save_script_category',
        nonce:     $('#gccm_nonce').val(),
        script_id: id,
        category:  cat
      }, function (r) {
        $btn.prop('disabled', false).text( t( 'save', 'Save' ) );
        if ( ! r.success ) alert( errorMessage( r ) );
      });
    });
  }

  /* ─── Import / Export page ─────────────────────────────────── */
  function initImportExport() {
    // Export settings JSON
    $('#gccm-export-settings').on('click', function () {
      $.post( ajaxurl, { action: 'gccm_export_settings', nonce: $(this).data('nonce') }, function (r) {
        if ( r.success ) {
          download( r.data.json, 'application/json', 'gccm-settings-' + new Date().toISOString().slice(0,10) + '.json' );
        } else { alert( t( 'exportFail', 'Export failed.' ) ); }
      });
    });

    // Import settings JSON
    $('#gccm-import-settings').on('click', function () {
      var file = document.getElementById('gccm-import-file').files[0];
      if ( ! file ) { alert( t( 'noFile', 'Please select a JSON file.' ) ); return; }
      var nonce = $(this).data('nonce');
      var reader = new FileReader();
      reader.onload = function (e) {
        $.post( ajaxurl, {
          action: 'gccm_import_settings',
          nonce:  nonce,
          settings_json: e.target.result
        }, function (r) {
          $('#gccm-import-result').empty().append(
            inlineNotice( r.success ? 'success' : 'error', r.success ? r.data.message : errorMessage( r ) )
          );
        });
      };
      reader.readAsText(file);
    });

    // Reset plugin
    $('#gccm-reset-plugin').on('click', function () {
      var answer = prompt( $(this).data('confirm') );
      if ( answer !== 'RESET' ) return;
      $.post( ajaxurl, { action: 'gccm_reset_plugin', nonce: $(this).data('nonce') }, function (r) {
        if ( r.success ) { location.reload(); }
        else { alert( errorMessage( r ) ); }
      });
    });
  }

  /* ─── Generic AJAX form handler ────────────────────────────── */
  function initAjaxForms() {
    $(document).on('submit', '[data-gccm-ajax-form]', function (e) {
      e.preventDefault();
      var $form   = $(this);
      var action  = $form.data('gccm-ajax-form');
      var $btn    = $form.find('[type="submit"]');
      var origTxt = $btn.text();

      $btn.prop('disabled', true).text( t( 'saving', 'Saving…' ) );

      var data = $form.serializeArray();
      data.push({ name: 'action', value: action });
      // Ensure nonce is included (serializeArray misses it if field name differs)
      if ( ! $form.find('[name="nonce"]').length ) {
        var nonceVal = $form.find('[name="_wpnonce"]').val() || $form.find('[name="gccm_nonce"]').val();
        if ( nonceVal ) data.push({ name: 'nonce', value: nonceVal });
      }

      $.post( ajaxurl, data )
        .done(function (r) {
          $btn.prop('disabled', false).text( origTxt );
          if ( r.success ) {
            showAdminNotice( ( r.data && r.data.message ) || t( 'saved', 'Settings saved!' ), 'success' );
          } else {
            showAdminNotice( errorMessage( r ), 'error' );
          }
        })
        .fail(function () {
          $btn.prop('disabled', false).text( origTxt );
          showAdminNotice( t( 'error', 'Something went wrong. Please try again.' ), 'error' );
        });
    });
  }

  function showAdminNotice( msg, type ) {
    var $n = inlineNotice( type === 'success' ? 'success' : 'error', msg ).css( 'margin', '12px 0' );
    // Banner Design has its own notice area; the other pages use the standard header marker.
    var $target = $( '#gccm-admin-notice' );
    if ( $target.length ) { $target.empty().append( $n ); }
    else { $( '.wp-header-end' ).first().after( $n ); }
    setTimeout(function () { $n.fadeOut(400, function(){ $(this).remove(); }); }, 4000);
  }

  /* ─── Boot ──────────────────────────────────────────────────── */
  $(document).ready(function () {
    initBannerPreview();
    initCategories();
    initScanner();
    initLogs();
    initScriptManager();
    initImportExport();
    initAjaxForms();
  });

}(jQuery));
