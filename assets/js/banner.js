/**
 * Vikookie – Cookie Consent Manager – Frontend Banner
 * Vanilla JS, no jQuery, WCAG 2.1 AA
 *
 * @version 1.0.3
 */
(function () {
  'use strict';

  /* ── Config (injected via wp_localize_script) ─────────────── */
  var cfg      = window.gccmData || {};
  var COOKIE   = 'gccm_consent';
  var EXPIRY   = parseInt( cfg.consent && cfg.consent.cookie_expiry_days, 10 ) || 180;
  var MODE     = cfg.mode || 'gdpr';
  var NONCE    = cfg.nonce || '';
  var AJAX_URL = cfg.ajaxUrl || '';
  var POLICY_V = cfg.policyVersion || '1.0';
  var i18n     = cfg.i18n || {};

  /* ── Normalise categories ─────────────────────────────────────
     Installer stores numeric array [{id,name,description,required}]
     OR slug-keyed object {slug:{name,description,required}}.
     Normalise both into [{id, name, description, required, default}].
  ─────────────────────────────────────────────────────────────── */
  var CATS = (function () {
    var raw = cfg.categories || [];
    // Already array of objects with id key
    if ( Array.isArray( raw ) && raw.length && raw[0] && raw[0].id ) {
      return raw;
    }
    // Slug-keyed object
    if ( ! Array.isArray( raw ) && typeof raw === 'object' ) {
      return Object.keys( raw ).map( function ( slug ) {
        var c = raw[ slug ];
        return {
          id:          slug,
          name:        c.name        || slug,
          description: c.description || '',
          required:    !! c.required,
          'default':   !! c['default']
        };
      } );
    }
    return [];
  }());

  /* ── Utilities ─────────────────────────────────────────────── */
  function qs( sel, ctx )  { return ( ctx || document ).querySelector( sel ); }
  function qsa( sel, ctx ) { return Array.prototype.slice.call( ( ctx || document ).querySelectorAll( sel ) ); }

  function setCookie( name, value, days ) {
    var d = new Date();
    d.setTime( d.getTime() + days * 86400000 );
    var secure = location.protocol === 'https:' ? '; Secure' : '';
    document.cookie = name + '=' + encodeURIComponent( value )
      + '; expires=' + d.toUTCString()
      + '; path=/; SameSite=Lax' + secure;
  }

  function getCookie( name ) {
    var m = document.cookie.match( new RegExp( '(?:^|; )' + name.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' ) + '=([^;]*)' ) );
    return m ? decodeURIComponent( m[1] ) : null;
  }

  function deleteCookie( name ) {
    document.cookie = name + '=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/; SameSite=Lax';
  }

  function generateUUID() {
    var cr = window.crypto;
    if ( cr && typeof cr.randomUUID === 'function' ) return cr.randomUUID();
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace( /[xy]/g, function ( c ) {
      var r = ( window.crypto && window.crypto.getRandomValues )
        ? window.crypto.getRandomValues( new Uint8Array( 1 ) )[0] & 15
        : Math.random() * 16 | 0;
      var v = c === 'x' ? r : ( r & 0x3 | 0x8 );
      return v.toString( 16 );
    } );
  }

  function escHtml( s ) {
    return String( s )
      .replace( /&/g, '&amp;' ).replace( /</g, '&lt;' )
      .replace( />/g, '&gt;' ).replace( /"/g, '&quot;' ).replace( /'/g, '&#39;' );
  }

  function prefersReducedMotion() {
    return window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
  }

  /* ── Consent state ──────────────────────────────────────────── */
  var state = { uuid: null, given: false, categories: {}, timestamp: null, policyVersion: null };

  function loadState() {
    var raw = getCookie( COOKIE );
    if ( ! raw ) return;
    try {
      var p = JSON.parse( raw );
      if ( p.policyVersion && p.policyVersion !== POLICY_V ) return; // policy changed → re-show
      state = Object.assign( {}, state, p );
      state.given = true;
    } catch ( e ) { /* corrupt cookie */ }
  }

  function saveState( cats ) {
    state.categories    = cats;
    state.given         = true;
    state.timestamp     = new Date().toISOString();
    state.policyVersion = POLICY_V;
    if ( ! state.uuid ) state.uuid = generateUUID();

    setCookie( COOKIE, JSON.stringify( state ), EXPIRY );
    // Separate plain cookie read by the PHP helpers (Consent_Api::has_consent, REST GET /consent/{uuid}).
    setCookie( 'gccm_uuid', state.uuid, EXPIRY );
    persistToServer( state.uuid, Object.keys( cats ).filter( function (k) { return cats[k]; } ) );
    updateGcmSignals( cats );
    enableBlockedScripts( cats );
    notifyListeners( cats );
  }

  function isCategoryAccepted( id ) { return !! state.categories[ id ]; }
  function getAcceptedCategories() {
    return Object.keys( state.categories ).filter( function (k) { return state.categories[k]; } );
  }

  function buildAllAccepted() {
    var c = {}; CATS.forEach( function (cat) { c[ cat.id ] = true; } ); return c;
  }
  function buildAllRejected() {
    var c = {}; CATS.forEach( function (cat) { c[ cat.id ] = !! cat.required; } ); return c;
  }
  function collectPreferences() {
    var c = {};
    CATS.forEach( function (cat) {
      if ( cat.required ) { c[ cat.id ] = true; return; }
      var inp = qs( '#gccm-cat-' + cat.id );
      c[ cat.id ] = inp ? inp.checked : false;
    } );
    return c;
  }

  /* ── Server persistence ─────────────────────────────────────── */
  function persistToServer( uuid, cats ) {
    if ( ! AJAX_URL || ! NONCE ) return;
    var fd = new FormData();
    fd.append( 'action', 'gccm_save_consent' );
    fd.append( 'nonce',  NONCE );
    fd.append( 'uuid',   uuid );
    fd.append( 'mode',   MODE );
    cats.forEach( function (c) { fd.append( 'categories[]', c ); } );
    fetch( AJAX_URL, { method: 'POST', body: fd, credentials: 'same-origin' } )
      .catch( function () {} );
  }

  /* ── Google Consent Mode v2 ─────────────────────────────────── */
  function updateGcmSignals( cats ) {
    if ( ! cfg.gcmV2Enabled || typeof window.gtag !== 'function' ) return;
    var map     = cfg.gcmCategoryMap || {};
    var payload = {
      ad_storage: 'denied', analytics_storage: 'denied',
      ad_user_data: 'denied', ad_personalization: 'denied'
    };
    Object.keys( map ).forEach( function (cat) {
      if ( cats[ cat ] ) {
        map[ cat ].forEach( function (signal) { payload[ signal ] = 'granted'; } );
      }
    } );
    window.gtag( 'consent', 'update', payload );
  }

  /* ── Script unblocking ──────────────────────────────────────── */
  function enableBlockedScripts( cats ) {
    qsa( 'script[data-gccm-src]' ).forEach( function (el) {
      var cat = el.getAttribute( 'data-gccm-category' );
      if ( ! cat || ! cats[ cat ] ) return;
      var s = document.createElement( 'script' );
      Array.prototype.slice.call( el.attributes ).forEach( function (a) {
        if ( a.name !== 'data-gccm-src' && a.name !== 'type' ) s.setAttribute( a.name, a.value );
      } );
      s.src = el.getAttribute( 'data-gccm-src' );
      el.parentNode.replaceChild( s, el );
    } );
    qsa( 'iframe[data-gccm-src]' ).forEach( function (el) {
      var cat = el.getAttribute( 'data-gccm-category' );
      if ( ! cat || ! cats[ cat ] ) return;
      el.src = el.getAttribute( 'data-gccm-src' );
      el.removeAttribute( 'data-gccm-src' );
    } );
    qsa( 'script[type="text/plain"][data-gccm-category]' ).forEach( function (el) {
      var cat = el.getAttribute( 'data-gccm-category' );
      if ( ! cat || ! cats[ cat ] ) return;
      var s = document.createElement( 'script' );
      s.textContent = el.textContent;
      el.parentNode.replaceChild( s, el );
    } );
  }

  function watchDynamicScripts() {
    if ( ! window.MutationObserver ) return;
    new MutationObserver( function (mutations) {
      mutations.forEach( function (m) {
        m.addedNodes.forEach( function (node) {
          if ( node.nodeName === 'SCRIPT' && node.hasAttribute( 'data-gccm-src' ) ) {
            var cat = node.getAttribute( 'data-gccm-category' );
            if ( cat && ! isCategoryAccepted( cat ) ) node.type = 'text/plain';
          }
        } );
      } );
    } ).observe( document.documentElement, { childList: true, subtree: true } );
  }

  /* ── Events ─────────────────────────────────────────────────── */
  var listeners = [];
  function onConsentChange( fn ) { listeners.push( fn ); }
  function notifyListeners( cats ) {
    listeners.forEach( function (fn) { try { fn( cats ); } catch(e){} } );
    document.dispatchEvent( new CustomEvent( 'gccm:consent', { detail: { categories: cats } } ) );
  }

  /* ── DOM references ─────────────────────────────────────────── */
  var banner    = null;
  var modal     = null;
  var lastFocus = null;

  /* ── Banner / Modal show/hide ───────────────────────────────── */
  function showBanner() {
    if ( ! banner ) return;
    banner.removeAttribute( 'hidden' );
    requestAnimationFrame( function () {
      banner.classList.add( 'gccm-banner--visible' );
    } );
    // Only the covering positions (center modal, full screen) take focus and trap it;
    // a bar or floating box must not steal focus from the page.
    if ( banner.getAttribute( 'data-modal' ) === '1' ) {
      var firstBtn = qs( 'button', banner );
      if ( firstBtn ) firstBtn.focus();
      trapFocus( banner );
    }
  }

  function hideBanner() {
    if ( ! banner ) return;
    banner.classList.remove( 'gccm-banner--visible' );
    // Wait for CSS transition before hiding
    var onEnd = function () {
      banner.setAttribute( 'hidden', '' );
      banner.removeEventListener( 'transitionend', onEnd );
    };
    banner.addEventListener( 'transitionend', onEnd );
    // Fallback if no transition
    setTimeout( function () { banner.setAttribute( 'hidden', '' ); }, 500 );
    releaseTabTrap();
    if ( lastFocus ) { lastFocus.focus(); lastFocus = null; }
  }

  function showModal() {
    if ( ! modal ) return;
    lastFocus = document.activeElement;
    modal.removeAttribute( 'hidden' );
    requestAnimationFrame( function () {
      modal.classList.add( 'gccm-modal--visible' );
    } );
    trapFocus( modal );
    var firstToggle = qs( '.gccm-toggle__input', modal );
    if ( firstToggle ) firstToggle.focus();
  }

  function hideModal() {
    if ( ! modal ) return;
    modal.classList.remove( 'gccm-modal--visible' );
    var onEnd = function () {
      modal.setAttribute( 'hidden', '' );
      modal.removeEventListener( 'transitionend', onEnd );
    };
    modal.addEventListener( 'transitionend', onEnd );
    setTimeout( function () { modal.setAttribute( 'hidden', '' ); }, 500 );
    releaseTabTrap();
    if ( lastFocus ) { lastFocus.focus(); lastFocus = null; }
  }

  /* ── Focus trap (a11y) ──────────────────────────────────────── */
  var _trapHandler = null;

  function trapFocus( el ) {
    releaseTabTrap();
    var focusable = getFocusable( el );
    if ( ! focusable.length ) return;
    _trapHandler = function (e) {
      if ( e.key !== 'Tab' && e.keyCode !== 9 ) return;
      var first = focusable[0], last = focusable[ focusable.length - 1 ];
      if ( e.shiftKey ) {
        if ( document.activeElement === first ) { e.preventDefault(); last.focus(); }
      } else {
        if ( document.activeElement === last )  { e.preventDefault(); first.focus(); }
      }
    };
    document.addEventListener( 'keydown', _trapHandler );
  }

  function releaseTabTrap() {
    if ( _trapHandler ) { document.removeEventListener( 'keydown', _trapHandler ); _trapHandler = null; }
  }

  function getFocusable( parent ) {
    return qsa( 'button,[href],input,select,textarea,[tabindex]:not([tabindex="-1"])', parent )
      .filter( function (el) { return ! el.disabled && el.getAttribute('tabindex') !== '-1'; } );
  }

  /* ── Categories UI builder ───────────────────────────────────── */
  function buildCategoriesUI() {
    var container = qs( '#gccm-categories-container' );
    if ( ! container ) return;
    container.innerHTML = '';

    if ( ! CATS.length ) {
      container.innerHTML = '<p style="padding:16px">' + escHtml( i18n.noCategoriesText || 'No cookie categories configured.' ) + '</p>';
      return;
    }

    CATS.forEach( function (cat) {
      var accepted = state.categories[ cat.id ] !== undefined
        ? state.categories[ cat.id ]
        : ( cat.required || cat['default'] || false );

      var item = document.createElement( 'div' );
      item.className = 'gccm-category';

      var toggle = cat.required
        ? '<span class="gccm-badge">' + escHtml( i18n.alwaysEnabled || 'Always enabled' ) + '</span>'
        : '<label class="gccm-toggle" for="gccm-cat-' + escHtml( cat.id ) + '">'
            + '<input type="checkbox" id="gccm-cat-' + escHtml( cat.id ) + '"'
            + ' class="gccm-toggle__input" data-cat="' + escHtml( cat.id ) + '"'
            + ( accepted ? ' checked' : '' ) + '>'
            + '<span class="gccm-toggle__slider" aria-hidden="true"></span>'
            + '<span class="gccm-sr-only">' + escHtml( cat.name ) + '</span>'
            + '</label>';

      item.innerHTML = '<div class="gccm-category__header">'
        + '<strong class="gccm-category__name">' + escHtml( cat.name ) + '</strong>'
        + toggle
        + '</div>'
        + ( cat.description ? '<p class="gccm-category__desc">' + escHtml( cat.description ) + '</p>' : '' );

      container.appendChild( item );
    } );
  }

  /* ── Action handler ─────────────────────────────────────────── */
  function handleAction( action ) {
    switch ( action ) {
      case 'accept-all':
        saveState( buildAllAccepted() );
        hideModal();
        hideBanner();
        showToast( i18n.saveSuccess || 'Your preferences have been saved.' );
        break;
      case 'reject-all':
        saveState( buildAllRejected() );
        hideModal();
        hideBanner();
        showToast( i18n.saveSuccess || 'Your preferences have been saved.' );
        break;
      case 'manage-preferences':
        showModal();
        break;
      case 'save-preferences':
        saveState( collectPreferences() );
        hideModal();
        hideBanner();
        showToast( i18n.saveSuccess || 'Your preferences have been saved.' );
        break;
      case 'close-modal':
        hideModal();
        break;
      case 'do-not-sell':
        saveState( buildAllRejected() );
        showToast( i18n.optOutSuccess || 'Your opt-out preference has been recorded.' );
        break;
    }
  }

  function attachEventListeners() {
    // Event delegation – one listener for all banner/modal clicks
    document.addEventListener( 'click', function (e) {
      var el = e.target.closest( '[data-action]' );
      if ( el ) handleAction( el.getAttribute( 'data-action' ) );
    } );
    // Esc closes modal
    document.addEventListener( 'keydown', function (e) {
      if ( ( e.key === 'Escape' || e.keyCode === 27 ) && modal && ! modal.hasAttribute( 'hidden' ) ) {
        hideModal();
      }
    } );
  }

  /* ── Toast ──────────────────────────────────────────────────── */
  function showToast( msg ) {
    var existing = qs( '#gccm-toast' );
    if ( existing ) existing.remove();
    var el = document.createElement( 'div' );
    el.id        = 'gccm-toast';
    el.className = 'gccm-toast';
    el.setAttribute( 'role', 'status' );
    el.setAttribute( 'aria-live', 'polite' );
    el.textContent = msg;
    document.body.appendChild( el );
    requestAnimationFrame( function () {
      requestAnimationFrame( function () { el.classList.add( 'gccm-toast--visible' ); } );
    } );
    setTimeout( function () {
      el.classList.remove( 'gccm-toast--visible' );
      setTimeout( function () { el.remove(); }, 400 );
    }, 3500 );
  }

  /* ── Init ───────────────────────────────────────────────────── */
  function initUI() {
    banner = qs( '#gccm-consent-banner' );
    modal  = qs( '#gccm-preferences-modal' );
    if ( ! banner ) return;

    buildCategoriesUI();
    attachEventListeners();

    if ( ! state.given ) {
      showBanner();
    } else {
      updateGcmSignals( state.categories );
      enableBlockedScripts( state.categories );
    }

    // CCPA bar
    if ( MODE === 'ccpa' || ( cfg.consent && cfg.consent.ccpa_enabled ) ) {
      var ccpaBar = qs( '#gccm-ccpa-bar' );
      if ( ccpaBar ) ccpaBar.removeAttribute( 'hidden' );
    }
  }

  function boot() {
    loadState();
    watchDynamicScripts();
    if ( document.readyState === 'loading' ) {
      document.addEventListener( 'DOMContentLoaded', initUI );
    } else {
      initUI();
    }
  }

  /* ── Public API ─────────────────────────────────────────────── */
  window.GCCM = {
    hasConsent:      isCategoryAccepted,
    getConsent:      getAcceptedCategories,
    showPreferences: showModal,
    showBanner:      showBanner,
    onConsentChange: onConsentChange,
    withdraw: function () {
      if ( state.uuid && AJAX_URL && NONCE ) {
        var fd = new FormData();
        fd.append( 'action', 'gccm_withdraw_consent' );
        fd.append( 'nonce',  NONCE );
        fd.append( 'uuid',   state.uuid );
        fetch( AJAX_URL, { method: 'POST', body: fd, credentials: 'same-origin' } ).catch( function () {} );
      }
      deleteCookie( COOKIE );
      deleteCookie( 'gccm_uuid' );
      state = { uuid: null, given: false, categories: {}, timestamp: null, policyVersion: null };
      showBanner();
    },
    debug: function () { return JSON.parse( JSON.stringify( state ) ); }
  };

  boot();

}());
