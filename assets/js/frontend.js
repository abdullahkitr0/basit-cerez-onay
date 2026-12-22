/**
 * Abdullahki Basit Çerez Onay – ön yüz betiği.
 * jQuery bağımlılığı yoktur; tüm mantık vanilla JS ile yazılmıştır.
 */
(function () {
	'use strict';

	var config = window.abdkcoData || {};
	var root = document.getElementById('abdkco-root');

	if (!root || !config.cookieName) {
		return;
	}

	var banner = document.getElementById('abdkco-banner');
	var panel = document.getElementById('abdkco-panel');
	var statusEl = root.querySelector('.abdkco-status');
	var COOKIE_NAME = config.cookieName;
	var STORAGE_KEY = config.storageKey || 'abdkco_consent_backup';
	var POLICY_VERSION = String(config.policyVersion || '1');
	var OPTIONAL = ['functional', 'analytics', 'marketing'];
	var current = null;
	var lastFocus = null;

	/* ---------------------------------------------------------------------
	 * Çerez yardımcıları
	 * ------------------------------------------------------------------- */

	function escapeRegExp(value) {
		return String(value).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
	}

	function readCookie(name) {
		var pattern = new RegExp('(?:^|;\\s*)' + escapeRegExp(name) + '=([^;]*)');
		var match = document.cookie.match(pattern);
		return match ? match[1] : '';
	}

	function writeCookie(value) {
		var expires = new Date();
		expires.setTime(expires.getTime() + 365 * 24 * 60 * 60 * 1000);
		var secure = window.location.protocol === 'https:' ? ';Secure' : '';
		document.cookie = COOKIE_NAME + '=' + encodeURIComponent(value) +
			';expires=' + expires.toUTCString() + ';path=/;SameSite=Lax' + secure;
	}

	function deleteCookie(name) {
		var host = window.location.hostname;
		var domains = ['', ';domain=' + host, ';domain=.' + host.replace(/^www\./, '')];
		var paths = ['/', window.location.pathname];
		var secure = window.location.protocol === 'https:' ? ';Secure' : '';

		domains.forEach(function (domain) {
			paths.forEach(function (path) {
				document.cookie = name + '=;expires=Thu, 01 Jan 1970 00:00:00 GMT;path=' + path + domain + ';SameSite=Lax' + secure;
			});
		});
	}

	function cookieNames() {
		return document.cookie.split(';').map(function (part) {
			return part.split('=')[0].trim();
		}).filter(Boolean);
	}

	/* ---------------------------------------------------------------------
	 * Onay verisi
	 * ------------------------------------------------------------------- */

	function normalize(cats) {
		var output = { necessary: true };
		OPTIONAL.forEach(function (key) {
			output[key] = !!(cats && cats[key]);
		});
		return output;
	}

	function uuid() {
		if (window.crypto && typeof window.crypto.randomUUID === 'function') {
			return window.crypto.randomUUID();
		}
		return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
			var r = (Math.random() * 16) | 0;
			var v = c === 'x' ? r : (r & 0x3) | 0x8;
			return v.toString(16);
		});
	}

	function parseConsent(raw) {
		if (!raw) {
			return null;
		}
		try {
			var data = JSON.parse(decodeURIComponent(raw));
			if (!data || typeof data !== 'object' || String(data.v) !== POLICY_VERSION || !data.cats) {
				return null;
			}
			return {
				v: String(data.v),
				id: data.id || uuid(),
				ts: data.ts || 0,
				cats: normalize(data.cats)
			};
		} catch (e) {
			return null;
		}
	}

	function loadConsent() {
		var fromCookie = parseConsent(readCookie(COOKIE_NAME));
		if (fromCookie) {
			return fromCookie;
		}

		if (config.storageBackup) {
			try {
				var fromStore = parseConsent(window.localStorage.getItem(STORAGE_KEY));
				if (fromStore) {
					writeCookie(JSON.stringify(fromStore));
					return fromStore;
				}
			} catch (e) {
				// localStorage erişilemezse sessizce devam et.
			}
		}

		return null;
	}

	function persist(consent) {
		var payload = JSON.stringify(consent);
		writeCookie(payload);

		if (config.storageBackup) {
			try {
				window.localStorage.setItem(STORAGE_KEY, payload);
			} catch (e) {
				// Yedek yazılamazsa çerez yeterli.
			}
		}
	}

	function clearStorage() {
		try {
			window.localStorage.removeItem(STORAGE_KEY);
		} catch (e) {
			// Yok say.
		}
	}

	/* ---------------------------------------------------------------------
	 * Script engelleme ve Consent Mode
	 * ------------------------------------------------------------------- */

	function executeBlockedScripts(cats) {
		var nodes = document.querySelectorAll('script[type="text/plain"][data-cerez-kategori]');

		Array.prototype.forEach.call(nodes, function (node) {
			var category = node.getAttribute('data-cerez-kategori');

			if (!cats[category] || node.getAttribute('data-abdkco-executed') === '1') {
				return;
			}

			node.setAttribute('data-abdkco-executed', '1');

			var script = document.createElement('script');

			Array.prototype.forEach.call(node.attributes, function (attr) {
				if (attr.name === 'type' || attr.name === 'data-cerez-kategori' || attr.name === 'data-abdkco-executed') {
					return;
				}
				script.setAttribute(attr.name, attr.value);
			});

			if (node.src) {
				script.src = node.src;
			} else {
				script.textContent = node.textContent;
			}

			node.parentNode.insertBefore(script, node.nextSibling);
		});
	}

	function updateConsentMode(cats) {
		if (!config.consentMode || typeof window.gtag !== 'function') {
			return;
		}

		window.gtag('consent', 'update', {
			ad_storage: cats.marketing ? 'granted' : 'denied',
			ad_user_data: cats.marketing ? 'granted' : 'denied',
			ad_personalization: cats.marketing ? 'granted' : 'denied',
			analytics_storage: cats.analytics ? 'granted' : 'denied'
		});
	}

	function applyConsent(consent) {
		current = consent;
		executeBlockedScripts(consent.cats);
		updateConsentMode(consent.cats);
		document.documentElement.classList.add('abdkco-consent-ok');

		try {
			document.dispatchEvent(new CustomEvent('abdkco:consent', { detail: consent.cats }));
		} catch (e) {
			// Eski tarayıcılarda CustomEvent yoksa sessizce geç.
		}
	}

	function logConsent(consent, action) {
		if (!config.logEnabled || !config.restUrl) {
			return;
		}

		fetch(config.restUrl, {
			method: 'POST',
			credentials: 'same-origin',
			headers: {
				'Content-Type': 'application/json',
				'X-WP-Nonce': config.nonce || ''
			},
			body: JSON.stringify({
				consent_id: consent.id,
				categories: consent.cats,
				action: action,
				policy_version: POLICY_VERSION
			})
		}).catch(function () {
			// Kayıt gönderilemezse kullanıcı deneyimi bozulmasın.
		});
	}

	function deleteKnownCookies(categories) {
		var patterns = config.cookiePatterns || {};
		var names = cookieNames();

		categories.forEach(function (category) {
			(patterns[category] || []).forEach(function (pattern) {
				var regex = new RegExp('^' + String(pattern).split('*').map(escapeRegExp).join('.*') + '$');
				names.forEach(function (name) {
					if (regex.test(name)) {
						deleteCookie(name);
					}
				});
			});
		});
	}

	function countGranted(cats) {
		return OPTIONAL.filter(function (key) {
			return !!cats[key];
		}).length;
	}

	function decideAction(prevCats, nextCats) {
		if (prevCats && countGranted(prevCats) > countGranted(nextCats)) {
			return 'geri_cekme';
		}
		if (OPTIONAL.every(function (key) { return !!nextCats[key]; })) {
			return 'kabul_tumu';
		}
		if (OPTIONAL.every(function (key) { return !nextCats[key]; })) {
			return 'red_tumu';
		}
		return 'ozel';
	}

	/* ---------------------------------------------------------------------
	 * Panel yönetimi
	 * ------------------------------------------------------------------- */

	function setToggles(cats) {
		if (!panel) {
			return;
		}

		Array.prototype.forEach.call(panel.querySelectorAll('input[data-abdkco-cat]'), function (input) {
			var key = input.getAttribute('data-abdkco-cat');

			if (key === 'necessary') {
				input.checked = true;
				input.disabled = true;
				return;
			}

			input.checked = !!(cats && cats[key]);
		});
	}

	function getToggleValues() {
		var cats = { necessary: true };
		OPTIONAL.forEach(function (key) {
			cats[key] = false;
		});

		if (panel) {
			Array.prototype.forEach.call(panel.querySelectorAll('input[data-abdkco-cat]'), function (input) {
				var key = input.getAttribute('data-abdkco-cat');
				if (key !== 'necessary') {
					cats[key] = !!input.checked;
				}
			});
		}

		return cats;
	}

	function focusableElements() {
		if (!panel) {
			return [];
		}
		return panel.querySelectorAll('a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])');
	}

	function openPanel() {
		if (!panel) {
			return;
		}

		lastFocus = document.activeElement;
		setToggles(current ? current.cats : { necessary: true });
		panel.hidden = false;
		document.documentElement.classList.add('abdkco-panel-open');

		var heading = panel.querySelector('.abdkco-panel__title');
		if (heading) {
			heading.focus();
		}
	}

	function closePanel() {
		if (!panel || panel.hidden) {
			return;
		}

		panel.hidden = true;
		document.documentElement.classList.remove('abdkco-panel-open');

		if (lastFocus && typeof lastFocus.focus === 'function') {
			lastFocus.focus();
		}
	}

	function announce(message) {
		if (statusEl) {
			statusEl.textContent = message || '';
		}
	}

	function saveConsent(cats, action) {
		var previous = current ? current.cats : null;
		var consent = {
			v: POLICY_VERSION,
			id: current && current.id ? current.id : uuid(),
			ts: Date.now(),
			cats: normalize(cats)
		};

		var revoked = OPTIONAL.filter(function (key) {
			return !consent.cats[key] && (!previous || previous[key]);
		});

		// "Tümünü reddet" her durumda bilinen analitik/pazarlama çerezlerini temizler.
		if (action === 'red_tumu') {
			revoked = OPTIONAL.slice();
		}

		persist(consent);
		applyConsent(consent);

		if (revoked.length) {
			deleteKnownCookies(revoked);
		}

		logConsent(consent, action);
		closePanel();
		announce(config.messages && config.messages.saved ? config.messages.saved : '');

		return consent;
	}

	function withdrawConsent() {
		var previous = current;

		deleteCookie(COOKIE_NAME);
		clearStorage();
		deleteKnownCookies(OPTIONAL.slice());
		document.documentElement.classList.remove('abdkco-consent-ok');

		if (previous) {
			logConsent(previous, 'geri_cekme');
		}

		current = null;
		setToggles({ necessary: true });
		closePanel();

		if (banner) {
			banner.removeAttribute('hidden');
		}

		announce(config.messages && config.messages.withdrawn ? config.messages.withdrawn : '');
	}

	/* ---------------------------------------------------------------------
	 * Olaylar
	 * ------------------------------------------------------------------- */

	document.addEventListener('click', function (event) {
		var target = event.target;
		var trigger = target && target.closest ? target.closest('[data-abdkco-action]') : null;

		if (!trigger) {
			return;
		}

		var action = trigger.getAttribute('data-abdkco-action');

		switch (action) {
			case 'accept':
				saveConsent({ necessary: true, functional: true, analytics: true, marketing: true }, 'kabul_tumu');
				break;

			case 'reject':
				saveConsent({ necessary: true }, 'red_tumu');
				break;

			case 'open-panel':
				event.preventDefault();
				openPanel();
				break;

			case 'close-panel':
				event.preventDefault();
				closePanel();
				break;

			case 'save':
				var next = getToggleValues();
				saveConsent(next, decideAction(current ? current.cats : null, next));
				break;

			case 'withdraw':
				withdrawConsent();
				break;
		}
	});

	document.addEventListener('keydown', function (event) {
		if (!panel || panel.hidden) {
			return;
		}

		if (event.key === 'Escape') {
			event.preventDefault();
			closePanel();
			return;
		}

		if (event.key !== 'Tab') {
			return;
		}

		var list = focusableElements();

		if (!list.length) {
			return;
		}

		var first = list[0];
		var last = list[list.length - 1];

		if (event.shiftKey && document.activeElement === first) {
			event.preventDefault();
			last.focus();
		} else if (!event.shiftKey && document.activeElement === last) {
			event.preventDefault();
			first.focus();
		}
	});

	/* ---------------------------------------------------------------------
	 * Başlatma
	 * ------------------------------------------------------------------- */

	function init() {
		var stored = loadConsent();

		if (stored) {
			applyConsent(stored);
		} else {
			current = null;
			document.documentElement.classList.remove('abdkco-consent-ok');
		}
	}

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}
})();
