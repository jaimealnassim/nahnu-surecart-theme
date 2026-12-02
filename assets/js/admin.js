/* Nahnu Custom Theme for SureCart — Admin JS */
( function () {
	'use strict';

	// ── Tab switching ───────────────────────────────────────
	document.querySelectorAll( '.nst-tab' ).forEach( function ( tab ) {
		tab.addEventListener( 'click', function () {
			document.querySelectorAll( '.nst-tab' ).forEach( function(t) { t.classList.remove( 'active' ); } );
			document.querySelectorAll( '.nst-panel' ).forEach( function(p) { p.classList.remove( 'active' ); } );
			this.classList.add( 'active' );
			var key = this.dataset.tab;
			document.querySelectorAll( '.nst-panel' ).forEach( function(p) {
				if ( p.id === 'nst-tab-' + key || p.id.indexOf( 'nst-tab-' + key + '-' ) === 0 ) p.classList.add( 'active' );
			} );
			var hiddenTab = document.getElementById( 'nst_tab' );
			if ( hiddenTab ) hiddenTab.value = key;
			var app = document.querySelector( '.nst-app' );
			if ( app ) app.dataset.tab = key;
			try { history.replaceState( null, '', location.pathname + location.search.replace( /([?&])tab=[^&]*/, '$1' ).replace( /[?&]$/, '' ) + ( location.search.indexOf('?') === -1 ? '?' : '&' ) + 'tab=' + key ); } catch (e) {}
			window.scrollTo( { top: 0 } );
		} );
	} );

	// ── Unsaved-changes indicator (top bar) ─────────────────
	var form  = document.getElementById( 'nst-form' );
	var state = document.getElementById( 'nst-save-state' );
	var stateText = state ? state.querySelector( '.nst-save-state-text' ) : null;
	var dirty = false;
	function markDirty() {
		if ( dirty || ! state ) return;
		dirty = true;
		state.dataset.state = 'dirty';
		if ( stateText ) stateText.textContent = ( window.nahnuSctTools && nahnuSctTools.i18n && nahnuSctTools.i18n.unsaved ) || 'Unsaved changes';
	}
	if ( form ) {
		form.addEventListener( 'input',  markDirty );
		form.addEventListener( 'change', markDirty );
		form.addEventListener( 'submit', function () { dirty = false; } );
		window.addEventListener( 'beforeunload', function ( e ) {
			if ( dirty ) { e.preventDefault(); e.returnValue = ''; }
		} );
	}
	// Mark the hex field so the accent picker's hex box also dirties the form.
	var nstHexField = document.getElementById( 'accent_color_hex' );
	if ( nstHexField ) nstHexField.addEventListener( 'input', markDirty );

	// ── Accent color sync ───────────────────────────────────
	var picker  = document.getElementById( 'accent_color' );
	var hexInp  = document.getElementById( 'accent_color_hex' );
	var swatches = document.querySelectorAll( '.nst-swatch' );

	function setAccent( color ) {
		if ( picker )  picker.value  = color;
		if ( hexInp )  hexInp.value  = color;
		swatches.forEach( function(s) {
			s.classList.toggle( 'active', s.dataset.color.toLowerCase() === color.toLowerCase() );
		} );
	}

	if ( picker ) {
		picker.addEventListener( 'input', function() { setAccent( this.value ); } );
	}

	if ( hexInp ) {
		hexInp.addEventListener( 'input', function() {
			var v = this.value.trim();
			if ( ! v.startsWith('#') ) v = '#' + v;
			if ( /^#[0-9a-fA-F]{6}$/.test( v ) ) setAccent( v );
		} );
	}

	swatches.forEach( function( s ) {
		s.addEventListener( 'click', function() { setAccent( this.dataset.color ); } );
	} );

	// ── Range sliders ───────────────────────────────────────
	document.querySelectorAll( '.nst-range' ).forEach( function( range ) {
		var valEl = range.nextElementSibling;
		if ( valEl && valEl.classList.contains( 'nst-range-val' ) ) {
			range.addEventListener( 'input', function() { valEl.textContent = this.value; } );
		}
	} );

	// ── Toggle accent on checked state ──────────────────────
	function updateToggleColors( color ) {
		document.querySelectorAll( '.nst-toggle input:checked + .nst-toggle-track' ).forEach( function(t) {
			t.style.background = color;
		} );
	}
	if ( picker ) updateToggleColors( picker.value );

	document.querySelectorAll( '.nst-toggle input[type="checkbox"]' ).forEach( function( cb ) {
		cb.addEventListener( 'change', function() {
			this.nextElementSibling.style.background = this.checked ? ( picker ? picker.value : '#1a1a1a' ) : '';
		} );
	} );

} )();

// ── Avatar ──────────────────────────────────────────────────
( function () {

	var pickBtn    = document.getElementById( 'nst-avatar-pick' );
	var removeBtn  = document.getElementById( 'nst-avatar-remove' );
	var msgEl      = document.getElementById( 'nst-avatar-msg' );
	var circle     = document.getElementById( 'nst-av-circle' );
	var presetBtns = document.querySelectorAll( '.nst-av-preset' );

	if ( ! pickBtn ) return;

	var nonce   = ( typeof nahnuSctAvatar !== 'undefined' ) ? nahnuSctAvatar.nonce   : '';
	var ajaxUrl = ( typeof nahnuSctAvatar !== 'undefined' ) ? nahnuSctAvatar.ajaxUrl : ( typeof ajaxurl !== 'undefined' ? ajaxurl : '' );

	// ── Helpers ─────────────────────────────────────────────
	function msg( text, ok ) {
		if ( ! msgEl ) return;
		msgEl.textContent = text;
		msgEl.className   = 'nst-avatar-msg nst-avatar-msg--' + ( ok ? 'ok' : 'err' );
		msgEl.removeAttribute( 'hidden' );
		setTimeout( function() { msgEl.setAttribute( 'hidden', '' ); }, 4000 );
	}

	function setPreview( url ) {
		if ( ! circle ) return;
		circle.innerHTML = '<img src="' + url + '" alt="" id="nst-av-img">';
		if ( removeBtn ) removeBtn.removeAttribute( 'hidden' );
		pickBtn.lastChild.textContent = ' Change photo';
	}

	function clearPreview() {
		if ( ! circle ) return;
		circle.innerHTML = '<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="#bbb" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>';
		if ( removeBtn ) removeBtn.setAttribute( 'hidden', '' );
	}

	function doAjax( body, onSuccess ) {
		fetch( ajaxUrl, {
			method:  'POST',
			headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
			body:    body + '&nonce=' + encodeURIComponent( nonce ),
		} )
		.then( function(r) { return r.json(); } )
		.then( function(res) {
			if ( res.success ) {
				onSuccess( res.data || {} );
				msg( '✓ Saved. Reload the customer dashboard to see it.', true );
			} else {
				msg( '✗ ' + ( res.data || 'Save failed.' ), false );
			}
		} )
		.catch( function() { msg( '✗ Request failed.', false ); } );
	}

	// ── Media library ────────────────────────────────────────
	var frame;
	pickBtn.addEventListener( 'click', function() {
		if ( typeof wp === 'undefined' || ! wp.media ) {
			msg( '✗ Media library not available. Try refreshing.', false );
			return;
		}
		if ( frame ) { frame.open(); return; }
		frame = wp.media( {
			title:   'Upload or choose a profile photo',
			button:  { text: 'Use as default photo' },
			library: { type: 'image' },
			multiple: false,
		} );
		frame.on( 'select', function() {
			var att = frame.state().get( 'selection' ).first().toJSON();
			var url = att.sizes
				? ( att.sizes.thumbnail || att.sizes.medium || att.sizes.full || att ).url
				: att.url;
			doAjax(
				'action=nahnu_sct_save_avatar&attachment_id=' + encodeURIComponent( att.id ),
				function( data ) { setPreview( data.preview_url || url ); }
			);
		} );
		frame.open();
	} );

	// ── Remove ───────────────────────────────────────────────
	if ( removeBtn ) {
		removeBtn.addEventListener( 'click', function() {
			if ( ! confirm( 'Remove the default avatar?' ) ) return;
			doAjax( 'action=nahnu_sct_remove_avatar', function() {
				clearPreview();
				presetBtns.forEach( function(b) { b.classList.remove( 'selected' ); } );
			} );
		} );
	}

	// ── Presets ───────────────────────────────────────────────
	presetBtns.forEach( function( btn ) {
		btn.addEventListener( 'click', function() {
			var key = this.dataset.preset;
			var img = this.querySelector( 'img' );
			var url = img ? img.src : '';
			presetBtns.forEach( function(b) { b.classList.remove( 'is-selected' ); } );
			this.classList.add( 'is-selected' );
			doAjax(
				'action=nahnu_sct_save_preset&preset=' + encodeURIComponent( key ),
				function( data ) { setPreview( data.preview_url || url ); }
			);
		} );
	} );

} )();

// ── Live preview, presets, export, import ───────────────────
( function () {
	'use strict';

	var form    = document.getElementById( 'nst-form' );
	var frame   = document.getElementById( 'nst-preview' );
	var status  = document.getElementById( 'nst-preview-status' );
	if ( ! form || ! frame ) return;

	var cfg     = ( typeof nahnuSctTools !== 'undefined' ) ? nahnuSctTools : { nonce: '', ajaxUrl: ajaxurl, presets: {} };
	var timer   = null;
	var inflight = null;

	function setStatus( text, cls ) {
		if ( ! status ) return;
		status.textContent = text;
		status.className   = 'nst-preview-status' + ( cls ? ' is-' + cls : '' );
	}

	function liveStyle() {
		var doc = frame.contentDocument;
		return doc ? doc.getElementById( 'nahnu-sct-preview-inline-css' ) : null;
	}

	// POST the current form state and inject the generated CSS into the iframe.
	function refresh() {
		var el = liveStyle();
		if ( ! el ) return;
		if ( inflight ) inflight.abort();
		inflight = new AbortController();
		setStatus( 'Updating…', 'busy' );

		var body = new URLSearchParams();
		body.set( 'action', 'nahnu_sct_preview_css' );
		body.set( 'nonce',  cfg.nonce );
		new FormData( form ).forEach( function ( value, key ) {
			if ( key.indexOf( '_wp' ) === 0 || key.indexOf( 'nst_' ) === 0 ) return; // nonce / routing fields
			body.set( key.replace( /^([^\[]+)/, 'settings[$1]' ), value );
		} );

		fetch( cfg.ajaxUrl, { method: 'POST', body: body, signal: inflight.signal } )
			.then( function(r){ return r.json(); } )
			.then( function(res) {
				if ( res && res.success ) {
					el.textContent = res.data.css;
					setStatus( 'Live preview', '' );
				} else {
					setStatus( 'Preview failed', 'err' );
				}
			} )
			.catch( function(e) { if ( e.name !== 'AbortError' ) setStatus( 'Preview failed', 'err' ); } );
	}

	function schedule() {
		clearTimeout( timer );
		timer = setTimeout( refresh, 220 );
	}

	form.addEventListener( 'input',  schedule );
	form.addEventListener( 'change', schedule );
	frame.addEventListener( 'load', refresh );
	if ( frame.contentDocument && frame.contentDocument.readyState === 'complete' ) refresh();

	// ── View switcher (Cart / Checkout / Dashboard) ──
	document.querySelectorAll( '.nst-pv-btn' ).forEach( function( btn ) {
		btn.addEventListener( 'click', function() {
			document.querySelectorAll( '.nst-pv-btn' ).forEach( function(b){ b.classList.remove( 'active' ); } );
			this.classList.add( 'active' );
			var doc = frame.contentDocument; if ( ! doc ) return;
			var view = this.dataset.view;
			doc.querySelectorAll( '.pv-view' ).forEach( function(v) {
				v.classList.toggle( 'is-active', v.id === 'pv-' + view );
			} );
		} );
	} );

	// Auto-switch the preview to the tab being edited.
	var tabToView = { cart: 'cart', checkout: 'checkout', account: 'dashboard', integrations: 'checkout' };
	document.querySelectorAll( '.nst-tab' ).forEach( function( tab ) {
		tab.addEventListener( 'click', function() {
			var v = tabToView[ this.dataset.tab ];
			if ( ! v ) return;
			var btn = document.querySelector( '.nst-pv-btn[data-view="' + v + '"]' );
			if ( btn ) btn.click();
		} );
	} );
	// …and on load, when the page opened on a deep-linked tab.
	function syncViewToTab() {
		var active = document.querySelector( '.nst-tab.active' );
		var v = active && tabToView[ active.dataset.tab ];
		var btn = v && document.querySelector( '.nst-pv-btn[data-view="' + v + '"]' );
		if ( btn && ! btn.classList.contains( 'active' ) ) btn.click();
	}
	frame.addEventListener( 'load', syncViewToTab );
	if ( frame.contentDocument && frame.contentDocument.readyState === 'complete' ) syncViewToTab();

	// ── Presets: fill the form, do not save ──
	function setField( name, value ) {
		var els = form.querySelectorAll( '[name="' + name + '"]' );
		if ( ! els.length ) return;
		els.forEach( function( el ) {
			if ( el.type === 'checkbox' ) {
				el.checked = !! value;
				el.dispatchEvent( new Event( 'change', { bubbles: true } ) );
			} else if ( el.type === 'range' ) {
				el.value = value;
				el.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			} else {
				el.value = value;
				// Keep the colour picker and clear button of optional colours in step.
				if ( el.closest && el.closest( '.nst-opt-color' ) ) el.dispatchEvent( new Event( 'input', { bubbles: true } ) );
			}
		} );
	}

	document.querySelectorAll( '.nst-preset' ).forEach( function( card ) {
		function apply() {
			var key = card.dataset.preset;
			var values = cfg.presets[ key ];
			if ( ! values ) return;
			Object.keys( values ).forEach( function( k ) { setField( k, values[ k ] ); } );

			// Keep the accent hex twin + swatches in sync.
			var hex = document.getElementById( 'accent_color_hex' );
			if ( hex && values.accent_color ) { hex.value = values.accent_color; hex.dispatchEvent( new Event( 'input', { bubbles: true } ) ); }

			document.querySelectorAll( '.nst-preset' ).forEach( function(c){ c.classList.remove( 'is-selected' ); } );
			card.classList.add( 'is-selected' );
			schedule();
		}
		card.addEventListener( 'click', apply );
		card.addEventListener( 'keydown', function(e){ if ( e.key === 'Enter' || e.key === ' ' ) { e.preventDefault(); apply(); } } );
	} );

	// ── Export ──
	var exportBtn = document.getElementById( 'nst-export' );
	if ( exportBtn ) {
		exportBtn.addEventListener( 'click', function() {
			var body = new URLSearchParams( { action: 'nahnu_sct_export', nonce: cfg.nonce } );
			fetch( cfg.ajaxUrl, { method: 'POST', body: body } )
				.then( function(r){ return r.json(); } )
				.then( function(res) {
					if ( ! res || ! res.success ) return;
					var blob = new Blob( [ JSON.stringify( res.data.json, null, 2 ) ], { type: 'application/json' } );
					var a = document.createElement( 'a' );
					a.href = URL.createObjectURL( blob );
					a.download = res.data.filename;
					document.body.appendChild( a ); a.click(); a.remove();
					setTimeout( function(){ URL.revokeObjectURL( a.href ); }, 2000 );
				} );
		} );
	}

	// ── Import: show chosen filename ──
	var fileInp = document.getElementById( 'nst_import_file' );
	var fileLbl = document.getElementById( 'nst-import-filename' );
	if ( fileInp && fileLbl ) {
		fileInp.addEventListener( 'change', function() {
			fileLbl.textContent = this.files && this.files[0] ? this.files[0].name : 'No file chosen';
		} );
	}
} )();

// ── Optional colours, contrast warning, phone preview ───────
( function () {
	'use strict';

	var form = document.getElementById( 'nst-form' );
	if ( ! form ) return;

	// Optional colour: picker <-> hex box, with a clear button (empty = SureCart default).
	var HEX = /^#[0-9a-fA-F]{6}$/;
	document.querySelectorAll( '.nst-opt-color' ).forEach( function ( wrap ) {
		var pick  = wrap.querySelector( '.nst-opt-pick' );
		var text  = wrap.querySelector( 'input[type="text"]' );
		var clear = wrap.querySelector( '.nst-opt-clear' );
		if ( ! pick || ! text ) return;

		function sync() {
			var v = text.value.trim();
			if ( v && v.charAt( 0 ) !== '#' ) v = '#' + v;
			if ( HEX.test( v ) ) pick.value = v.toLowerCase();
			if ( clear ) clear.hidden = ( text.value.trim() === '' );
		}
		function fire( el ) { el.dispatchEvent( new Event( 'input', { bubbles: true } ) ); }

		pick.addEventListener( 'input', function () { text.value = pick.value; sync(); fire( text ); } );
		text.addEventListener( 'input', sync );
		if ( clear ) {
			clear.addEventListener( 'click', function () { text.value = ''; sync(); fire( text ); } );
		}
	} );

	// Contrast warning for the accent colour: same black-or-white choice as the
	// generated CSS (YIQ brightness above 180 gets black text), then the WCAG ratio.
	var accent = document.getElementById( 'accent_color' );
	var warn   = document.getElementById( 'nst-contrast' );
	function lum( hex ) {
		var c = [ 1, 3, 5 ].map( function ( i ) {
			var v = parseInt( hex.substr( i, 2 ), 16 ) / 255;
			return v <= 0.03928 ? v / 12.92 : Math.pow( ( v + 0.055 ) / 1.055, 2.4 );
		} );
		return 0.2126 * c[0] + 0.7152 * c[1] + 0.0722 * c[2];
	}
	function checkContrast() {
		if ( ! accent || ! warn ) return;
		var hex = accent.value;
		if ( ! HEX.test( hex ) ) { warn.hidden = true; return; }
		var r = parseInt( hex.substr( 1, 2 ), 16 ), g = parseInt( hex.substr( 3, 2 ), 16 ), b = parseInt( hex.substr( 5, 2 ), 16 );
		var fgLum = ( r * 0.299 + g * 0.587 + b * 0.114 ) > 180 ? 0 : 1;
		var bgLum = lum( hex );
		var hi = Math.max( fgLum, bgLum ), lo = Math.min( fgLum, bgLum );
		var ratio = ( hi + 0.05 ) / ( lo + 0.05 );
		if ( ratio < 4.5 ) {
			warn.textContent = ( warn.dataset.template || '%s' ).replace( '%s', ratio.toFixed( 1 ) );
			warn.hidden = false;
		} else {
			warn.hidden = true;
		}
	}
	if ( accent ) {
		accent.addEventListener( 'input', checkContrast );
		accent.addEventListener( 'change', checkContrast );
		form.addEventListener( 'input', function ( e ) { if ( e.target && e.target.id === 'accent_color_hex' ) setTimeout( checkContrast, 0 ); } );
		document.querySelectorAll( '.nst-swatch, .nst-preset' ).forEach( function ( el ) { el.addEventListener( 'click', function () { setTimeout( checkContrast, 0 ); } ); } );
		checkContrast();
	}

	// Phone-width preview toggle.
	var deviceBtn = document.getElementById( 'nst-pv-device' );
	var pvPane    = document.querySelector( '.nst-preview' );
	if ( deviceBtn && pvPane ) {
		deviceBtn.addEventListener( 'click', function () {
			var on = ! pvPane.classList.contains( 'is-phone' );
			pvPane.classList.toggle( 'is-phone', on );
			deviceBtn.setAttribute( 'aria-pressed', on ? 'true' : 'false' );
			deviceBtn.classList.toggle( 'active', on );
		} );
	}
} )();

// ── RTL preview switch and your own presets ─────────────────
( function () {
	'use strict';

	var form  = document.getElementById( 'nst-form' );
	var frame = document.getElementById( 'nst-preview' );
	var cfg   = ( typeof nahnuSctTools !== 'undefined' ) ? nahnuSctTools : null;
	if ( ! form || ! frame || ! cfg ) return;
	var i18n = cfg.i18n || {};

	// RTL preview: sets dir on the preview document. Preview only; nothing is saved.
	var rtlBtn = document.getElementById( 'nst-pv-rtl' );
	var rtlOn  = false;
	function applyRtl() {
		var doc = frame.contentDocument;
		if ( doc && doc.documentElement ) doc.documentElement.setAttribute( 'dir', rtlOn ? 'rtl' : 'ltr' );
	}
	if ( rtlBtn ) {
		rtlBtn.addEventListener( 'click', function () {
			rtlOn = ! rtlOn;
			rtlBtn.setAttribute( 'aria-pressed', rtlOn ? 'true' : 'false' );
			rtlBtn.classList.toggle( 'active', rtlOn );
			applyRtl();
		} );
		frame.addEventListener( 'load', applyRtl );
	}

	// Your presets.
	var list    = document.getElementById( 'nst-user-presets' );
	var nameInp = document.getElementById( 'nst-preset-name' );
	var saveBtn = document.getElementById( 'nst-preset-save' );
	var msgEl   = document.getElementById( 'nst-preset-msg' );
	if ( ! list || ! saveBtn ) return;
	var presets = cfg.userPresets || {};

	function msg( text, ok ) {
		if ( ! msgEl ) return;
		msgEl.textContent = text;
		msgEl.className = 'nst-avatar-msg nst-avatar-msg--' + ( ok ? 'ok' : 'err' );
		msgEl.hidden = false;
		setTimeout( function () { msgEl.hidden = true; }, 4000 );
	}

	function post( data, done ) {
		var body = new URLSearchParams();
		body.set( 'nonce', cfg.nonce );
		Object.keys( data ).forEach( function ( k ) { body.set( k, data[ k ] ); } );
		fetch( cfg.ajaxUrl, { method: 'POST', body: body } )
			.then( function ( r ) { return r.json(); } )
			.then( function ( res ) {
				if ( res && res.success ) { presets = res.data.presets || {}; render(); if ( done ) done(); }
				else { msg( ( res && typeof res.data === 'string' ) ? res.data : ( i18n.failed || 'Failed.' ), false ); }
			} )
			.catch( function () { msg( i18n.failed || 'Failed.', false ); } );
	}

	function apply( values ) {
		Object.keys( values ).forEach( function ( k ) {
			form.querySelectorAll( '[name="' + k + '"]' ).forEach( function ( el ) {
				if ( el.type === 'checkbox' ) el.checked = !! values[ k ];
				else el.value = values[ k ];
			} );
		} );
		var hex = document.getElementById( 'accent_color_hex' );
		if ( hex && values.accent_color ) { hex.value = values.accent_color; hex.dispatchEvent( new Event( 'input', { bubbles: true } ) ); }
		// Optional colour boxes need their picker and clear button synced.
		form.querySelectorAll( '.nst-opt-color input[type="text"]' ).forEach( function ( el ) { el.dispatchEvent( new Event( 'input', { bubbles: true } ) ); } );
		form.querySelectorAll( '.nst-toggle input[type="checkbox"]' ).forEach( function ( cb ) { cb.dispatchEvent( new Event( 'change', { bubbles: true } ) ); } );
		form.dispatchEvent( new Event( 'input', { bubbles: true } ) );
	}

	function button( label, cls, onClick ) {
		var b = document.createElement( 'button' );
		b.type = 'button'; b.className = cls; b.textContent = label;
		b.addEventListener( 'click', function ( e ) { e.stopPropagation(); onClick(); } );
		return b;
	}

	function render() {
		list.textContent = '';
		var ids = Object.keys( presets );
		if ( ! ids.length ) {
			var p = document.createElement( 'p' );
			p.className = 'nst-userpresets-empty';
			p.textContent = i18n.noPresets || '';
			list.appendChild( p );
			return;
		}
		ids.forEach( function ( id ) {
			var row = document.createElement( 'div' );
			row.className = 'nst-userpreset';
			var name = document.createElement( 'button' );
			name.type = 'button'; name.className = 'nst-userpreset-name'; name.textContent = presets[ id ].name;
			name.addEventListener( 'click', function () { apply( presets[ id ].values ); } );
			var acc = presets[ id ].values.accent_color;
			if ( acc && /^#[0-9a-fA-F]{6}$/.test( acc ) ) {
				var dot = document.createElement( 'span' );
				dot.className = 'nst-userpreset-dot'; dot.style.background = acc;
				name.insertBefore( dot, name.firstChild );
			}
			row.appendChild( name );
			row.appendChild( button( i18n.rename || 'Rename', 'nst-userpreset-act', function () {
				var n = window.prompt( i18n.renameTo || '', presets[ id ].name );
				if ( n && n.trim() ) post( { action: 'nahnu_sct_preset_rename', id: id, name: n.trim() } );
			} ) );
			row.appendChild( button( i18n.delete || 'Delete', 'nst-userpreset-act nst-userpreset-del', function () {
				if ( window.confirm( i18n.confirmDel || '' ) ) post( { action: 'nahnu_sct_preset_delete', id: id } );
			} ) );
			list.appendChild( row );
		} );
	}

	function save() {
		var n = nameInp ? nameInp.value.trim() : '';
		if ( ! n ) { msg( 'Name?', false ); if ( nameInp ) nameInp.focus(); return; }
		var data = { action: 'nahnu_sct_preset_save', name: n };
		new FormData( form ).forEach( function ( value, key ) {
			if ( key.indexOf( '_wp' ) === 0 || key.indexOf( 'nst_' ) === 0 ) return;
			data[ key.replace( /^([^\[]+)/, 'settings[$1]' ) ] = value;
		} );
		post( data, function () { if ( nameInp ) nameInp.value = ''; msg( '\u2713', true ); } );
	}
	saveBtn.addEventListener( 'click', save );
	saveBtn.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Enter' || e.key === ' ' ) { e.preventDefault(); save(); } } );
	if ( nameInp ) nameInp.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Enter' ) { e.preventDefault(); save(); } } );
	render();
} )();

// ── Dashboard side menu: reorder, add, remove, live preview ──
( function () {
	var list = document.getElementById( 'nst-menu' );
	var tpl  = document.getElementById( 'nst-menu-tpl' );
	var add  = document.getElementById( 'nst-menu-add' );
	var form = document.getElementById( 'nst-form' );
	var frame = document.getElementById( 'nst-preview' );
	if ( ! list || ! form ) return;

	function rows() { return Array.prototype.slice.call( list.querySelectorAll( '.nst-menu-row' ) ); }

	function reindex() {
		rows().forEach( function ( row, i ) {
			row.querySelectorAll( '[name^="dash_menu["]' ).forEach( function ( el ) {
				el.name = el.name.replace( /^dash_menu\[[^\]]*\]/, 'dash_menu[' + i + ']' );
			} );
		} );
	}

	function changed() {
		reindex();
		form.dispatchEvent( new Event( 'change', { bubbles: true } ) );
		previewMenu();
	}

	list.addEventListener( 'click', function ( e ) {
		var btn = e.target.closest( 'button' );
		if ( ! btn ) return;
		var row = btn.closest( '.nst-menu-row' );
		if ( ! row ) return;
		if ( btn.classList.contains( 'nst-menu-up' ) && row.previousElementSibling ) {
			list.insertBefore( row, row.previousElementSibling );
		} else if ( btn.classList.contains( 'nst-menu-down' ) && row.nextElementSibling ) {
			list.insertBefore( row.nextElementSibling, row );
		} else if ( btn.classList.contains( 'nst-menu-del' ) ) {
			row.remove();
		} else {
			return;
		}
		changed();
	} );
	list.addEventListener( 'input', previewMenu );
	list.addEventListener( 'change', previewMenu );

	if ( add && tpl ) {
		add.addEventListener( 'click', function () {
			if ( rows().length >= 16 ) return;
			var rnd = Math.random().toString( 36 ).replace( /[^a-z0-9]/g, '' ).slice( 0, 6 );
			while ( rnd.length < 6 ) rnd += '0';
			var html = tpl.innerHTML.replace( /__I__/g, String( rows().length ) ).replace( /__K__/g, rnd );
			var holder = document.createElement( 'div' );
			holder.innerHTML = html;
			var row = holder.querySelector( '.nst-menu-row' );
			if ( ! row ) return;
			list.appendChild( row );
			changed();
			var lab = row.querySelector( '.nst-menu-label' );
			if ( lab ) lab.focus();
		} );
	}

	// Live preview: rebuild the sample sidebar from the rows.
	var originals = null;
	function previewMenu() {
		var doc = frame && frame.contentDocument;
		if ( ! doc ) return;
		var first = doc.querySelector( '.dashboard-left a.tab[data-nst-key]' );
		if ( ! first ) return;
		var box = first.parentNode;
		if ( ! originals ) {
			originals = {};
			box.querySelectorAll( 'a.tab[data-nst-key]' ).forEach( function ( a ) { originals[ a.getAttribute( 'data-nst-key' ) ] = a.cloneNode( true ); } );
		}
		var used = {};
		var frag = doc.createDocumentFragment();
		var NS = 'http://www.w3.org/2000/svg';

		// Feather icon paths for the extra SureCart pages (same icons SureCart uses).
		var extraIcons = {
			licenses: 'M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.78 7.78 5.5 5.5 0 0 1 7.78-7.78zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4',
			payments: 'M12 1v22M17 5H9.5a3.5 3.5 0 0 0 0 7h5a3.5 3.5 0 0 1 0 7H6',
			account_info: 'M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8z',
			billing_info: 'M1 4h22v16H1zM1 10h22'
		};
		function make( label, svgSource, iconPath ) {
			var a = doc.createElement( 'a' );
			a.className = 'tab';
			a.href = '#';
			var svg = svgSource ? svgSource.cloneNode( true ) : null;
			if ( ! svg ) {
				svg = doc.createElementNS( NS, 'svg' );
				svg.setAttribute( 'viewBox', '0 0 24 24' );
				svg.setAttribute( 'fill', 'none' );
				svg.setAttribute( 'stroke', 'currentColor' );
				svg.setAttribute( 'stroke-width', '2' );
				var path = doc.createElementNS( NS, 'path' );
				path.setAttribute( 'd', iconPath || 'M10 13a5 5 0 0 0 7.54.54l3-3a5 5 0 0 0-7.07-7.07l-1.72 1.71M14 11a5 5 0 0 0-7.54-.54l-3 3a5 5 0 0 0 7.07 7.07l1.71-1.71' );
				svg.appendChild( path );
			}
			a.appendChild( svg );
			a.appendChild( doc.createTextNode( label ) );
			return a;
		}

		rows().forEach( function ( row ) {
			var key   = row.getAttribute( 'data-key' );
			var label = ( row.querySelector( '.nst-menu-label' ).value || '' ).trim();
			var cb    = row.querySelector( '.nst-menu-show input[type="checkbox"]' );
			var show  = ! cb || cb.checked;
			used[ key ] = true;
			if ( ! show ) return;
			if ( row.classList.contains( 'is-custom' ) ) {
				if ( label ) frag.appendChild( make( label, null ) );
				return;
			}
			var base = originals[ key ];
			if ( ! base ) {
				// Extra SureCart pages have no sample tab: draw a plain one.
				if ( row.getAttribute( 'data-extra' ) ) frag.appendChild( make( label || row.getAttribute( 'data-extra' ), null, extraIcons[ key ] ) );
				return;
			}
			var node = base.cloneNode( true );
			if ( label ) {
				var svg = node.querySelector( 'svg' );
				while ( node.lastChild && node.lastChild !== svg ) node.removeChild( node.lastChild );
				node.appendChild( doc.createTextNode( label ) );
			}
			if ( key === 'dashboard' ) node.classList.add( 'tab--active' );
			frag.appendChild( node );
		} );
		Object.keys( originals ).forEach( function ( key ) {
			if ( ! used[ key ] ) frag.appendChild( originals[ key ].cloneNode( true ) );
		} );
		while ( box.firstChild ) box.removeChild( box.firstChild );
		box.appendChild( frag );
	}
	if ( frame ) {
		frame.addEventListener( 'load', function () { originals = null; previewMenu(); } );
		if ( frame.contentDocument && frame.contentDocument.readyState === 'complete' ) previewMenu();
	}
	reindex();
} )();

// ── Section rail index, collapsible cards ──
( function () {
	var app = document.querySelector( '.nst-app' );
	if ( ! app ) return;

	var store = {};
	try { store = JSON.parse( window.localStorage.getItem( 'nst-collapsed' ) || '{}' ) || {}; } catch ( e ) { store = {}; }
	function save() { try { window.localStorage.setItem( 'nst-collapsed', JSON.stringify( store ) ); } catch ( e ) {} }

	function titleOf( section ) {
		var h = section.querySelector( '.nst-section-head h2, .nst-section-head h3' );
		return h ? h.textContent.trim() : '';
	}
	function setCollapsed( section, collapsed ) {
		section.classList.toggle( 'is-collapsed', collapsed );
		var head = section.querySelector( '.nst-section-head' );
		if ( head ) head.setAttribute( 'aria-expanded', collapsed ? 'false' : 'true' );
	}

	app.querySelectorAll( '.nst-section' ).forEach( function ( section ) {
		var head = section.querySelector( '.nst-section-head' );
		var title = titleOf( section );
		if ( ! head || ! title ) return;
		head.setAttribute( 'role', 'button' );
		head.setAttribute( 'tabindex', '0' );
		var key = ( section.closest( '.nst-panel' ) || {} ).id + '|' + title;
		setCollapsed( section, !! store[ key ] );
		function toggle() {
			var now = ! section.classList.contains( 'is-collapsed' );
			setCollapsed( section, now );
			if ( now ) store[ key ] = 1; else delete store[ key ];
			save();
		}
		head.addEventListener( 'click', toggle );
		head.addEventListener( 'keydown', function ( e ) {
			if ( e.key === 'Enter' || e.key === ' ' ) { e.preventDefault(); toggle(); }
		} );
		section.setAttribute( 'data-nst-key', key );
	} );

	// Index of sections under each tab.
	var spy = {};
	app.querySelectorAll( '.nst-rail-index' ).forEach( function ( list ) {
		var key = list.getAttribute( 'data-for' );
		var panels = app.querySelectorAll( '#nst-tab-' + key + ', [id^="nst-tab-' + key + '-"]' );
		var items = [];
		panels.forEach( function ( panel ) {
			panel.querySelectorAll( '.nst-section' ).forEach( function ( section ) {
				var title = titleOf( section );
				if ( ! title ) return;
				var li = document.createElement( 'li' );
				var btn = document.createElement( 'button' );
				btn.type = 'button';
				btn.textContent = title;
				btn.addEventListener( 'click', function () {
					setCollapsed( section, false );
					delete store[ section.getAttribute( 'data-nst-key' ) ];
					save();
					section.scrollIntoView( { behavior: 'smooth', block: 'start' } );
				} );
				li.appendChild( btn );
				list.appendChild( li );
				items.push( { section: section, li: li } );
			} );
		} );
		spy[ key ] = items;
	} );

	function activeKey() {
		var t = app.querySelector( '.nst-tab.active' );
		return t ? t.getAttribute( 'data-tab' ) : '';
	}
	function update() {
		var items = spy[ activeKey() ] || [];
		var current = null;
		items.forEach( function ( it ) {
			if ( it.section.getBoundingClientRect().top < 140 ) current = it;
		} );
		if ( ! current && items.length ) current = items[ 0 ];
		items.forEach( function ( it ) { it.li.classList.toggle( 'is-current', it === current ); } );
	}
	var ticking = false;
	window.addEventListener( 'scroll', function () {
		if ( ticking ) return;
		ticking = true;
		window.requestAnimationFrame( function () { ticking = false; update(); } );
	}, { passive: true } );
	app.querySelectorAll( '.nst-tab' ).forEach( function ( t ) { t.addEventListener( 'click', function () { [ 30, 160, 450 ].forEach( function ( ms ) { setTimeout( update, ms ); } ); } ); } );
	update();
} )();

// ── Integrations: sample opt-in row in the checkout preview ──
( function () {
	var toggle = document.getElementById( 'wpsc_use_brand' );
	var frame  = document.getElementById( 'nst-preview' );
	if ( ! toggle || ! frame ) return;
	function sync() {
		var doc = frame.contentDocument;
		var row = doc && doc.querySelector( '[data-nst-optin]' );
		if ( row ) row.hidden = ! toggle.checked;
	}
	toggle.addEventListener( 'change', sync );
	frame.addEventListener( 'load', sync );
	if ( frame.contentDocument && frame.contentDocument.readyState === 'complete' ) sync();
} )();

/* Login logo: pick from the Media Library into a hidden field, saved with the form. */
( function() {
	var choose = document.getElementById( 'nst-logo-choose' );
	var remove = document.getElementById( 'nst-logo-remove' );
	var field  = document.getElementById( 'login_logo_id' );
	if ( ! choose || ! field ) return;
	var box   = choose.parentNode;
	var thumb = box.querySelector( '.nst-logo-thumb' );
	var img   = thumb ? thumb.querySelector( 'img' ) : null;
	var trim  = document.getElementById( 'login_logo_trim' );
	var frame;
	function changed() { field.dispatchEvent( new Event( 'change', { bubbles: true } ) ); }

	/*
	 * Find the visible part of the logo (pixels that are not transparent), so the
	 * site can crop away empty space inside the file. Saved as "x y w h ratio":
	 * fractions of the image, and the image's width / height. Needs the image on
	 * this site (same origin); otherwise the whole image is used.
	 */
	function svgRatio( url ) {
		return fetch( url, { credentials: 'same-origin' } ).then( function ( r ) { return r.text(); } ).then( function ( text ) {
			var m = text.match( /<svg\b[^>]*\sviewBox\s*=\s*["']\s*[-\d.]+[\s,]+[-\d.]+[\s,]+([\d.]+)[\s,]+([\d.]+)/i );
			if ( m && +m[1] > 0 && +m[2] > 0 ) return +m[1] / +m[2];
			var w = text.match( /<svg\b[^>]*\swidth\s*=\s*["']\s*([\d.]+)/i ), h = text.match( /<svg\b[^>]*\sheight\s*=\s*["']\s*([\d.]+)/i );
			return ( w && h && +w[1] > 0 && +h[1] > 0 ) ? +w[1] / +h[1] : 0;
		} ).catch( function () { return 0; } );
	}
	function measure( url, isSvg ) {
		if ( ! trim || ! url ) return Promise.resolve();
		return ( isSvg ? svgRatio( url ) : Promise.resolve( 0 ) ).then( function ( ratio ) {
			return new Promise( function ( resolve ) {
				var im = new Image();
				im.onload = function () {
					try {
						var r = ratio || ( im.naturalWidth && im.naturalHeight ? im.naturalWidth / im.naturalHeight : 1 );
						var W = 600, H = Math.max( 1, Math.round( W / r ) );
						if ( H > 1200 ) { H = 1200; W = Math.max( 1, Math.round( H * r ) ); }
						var c = document.createElement( 'canvas' ); c.width = W; c.height = H;
						var ctx = c.getContext( '2d' ); ctx.drawImage( im, 0, 0, W, H );
						var d = ctx.getImageData( 0, 0, W, H ).data, x0 = W, y0 = H, x1 = -1, y1 = -1;
						for ( var y = 0; y < H; y++ ) {
							for ( var x = 0; x < W; x++ ) {
								if ( d[ ( y * W + x ) * 4 + 3 ] > 10 ) {
									if ( x < x0 ) x0 = x; if ( x > x1 ) x1 = x; if ( y < y0 ) y0 = y; if ( y > y1 ) y1 = y;
								}
							}
						}
						if ( x1 < 0 ) { trim.value = ''; resolve(); return; }
						var pad = Math.round( Math.max( W, H ) * 0.01 );
						x0 = Math.max( 0, x0 - pad ); y0 = Math.max( 0, y0 - pad ); x1 = Math.min( W - 1, x1 + pad ); y1 = Math.min( H - 1, y1 + pad );
						var f = function ( n ) { return ( Math.round( n * 10000 ) / 10000 ).toString(); };
						trim.value = [ f( x0 / W ), f( y0 / H ), f( ( x1 - x0 + 1 ) / W ), f( ( y1 - y0 + 1 ) / H ), f( W / H ) ].join( ' ' );
					} catch ( e ) {
						trim.value = ''; // Image from another site: show it whole.
					}
					resolve();
				};
				im.onerror = function () { trim.value = ''; resolve(); };
				im.src = url;
			} );
		} );
	}
	// A logo saved before this existed: measure it once (Save to keep the result).
	if ( trim && field.value && field.value !== '0' && ! trim.value && box.getAttribute( 'data-full' ) ) {
		measure( box.getAttribute( 'data-full' ), box.getAttribute( 'data-svg' ) === '1' ).then( function () { if ( trim.value ) changed(); } );
	}
	choose.addEventListener( 'click', function() {
		if ( typeof wp === 'undefined' || ! wp.media ) return;
		if ( ! frame ) {
			frame = wp.media( { title: choose.textContent, library: { type: 'image' }, multiple: false } );
			frame.on( 'select', function() {
				var att = frame.state().get( 'selection' ).first().toJSON();
				var url = att.sizes ? ( att.sizes.medium || att.sizes.full || att ).url : att.url;
				field.value = att.id;
				if ( trim ) trim.value = '';
				if ( img ) img.src = url;
				if ( thumb ) thumb.hidden = false;
				if ( remove ) remove.hidden = false;
				measure( att.url, att.mime === 'image/svg+xml' || /\.svg(\?|$)/i.test( att.url ) ).then( changed );
			} );
		}
		frame.open();
	} );
	if ( remove ) {
		remove.addEventListener( 'click', function() {
			field.value = '0';
			if ( trim ) trim.value = '';
			if ( thumb ) thumb.hidden = true;
			remove.hidden = true;
			changed();
		} );
	}
} )();
