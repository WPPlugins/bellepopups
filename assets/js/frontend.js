(function () {
	'use strict';

	var campaigns = [];
	var manual = new Map();
	var isolatedPreview = false;
	var arbitration = {
		winner: null,
		selected: false,
		armed: false,
		opened: false,
		resolved: false,
		triggerTimer: null,
		scrollArmed: false
	};
	var scrollTicking = false;
	var layoutLifecycle = {
		campaign: null,
		image: null,
		observer: null,
		scheduled: false
	};
	var focusLifecycle = {
		campaign: null,
		previouslyFocusedElement: null,
		isolatedElements: [],
		tabindex: null,
		keydownHandler: null,
		focusinHandler: null
	};
	var focusableSelector = [
		'a[href]',
		'button',
		'input:not([type="hidden"])',
		'select',
		'textarea',
		'[tabindex]',
		'[contenteditable]:not([contenteditable="false"])',
		'audio[controls]',
		'video[controls]',
		'summary'
	].join(',');
	var requestFrame = window.requestAnimationFrame || function (callback) {
		return window.setTimeout(callback, 16);
	};

	// Storage is used only to remember local campaign closures. It is not used for tracking or analytics.
	function getStorage(type) {
		try {
			var storage = type === 'session' ? window.sessionStorage : window.localStorage;
			var testKey = 'bellepopups_storage_test';

			storage.setItem(testKey, '1');
			storage.removeItem(testKey);

			return storage;
		} catch (error) {
			return null;
		}
	}

	function getCampaignId(campaign) {
		var value = Number(campaign.dataset.bellepopupsId || campaign.dataset.bellepopupsCampaign || '');

		return isFinite(value) && value > 0 ? Math.floor(value) : 0;
	}

	function getSessionKey(campaign) {
		return 'bellepopups_closed_session_' + getCampaignId(campaign);
	}

	function getDaysKey(campaign) {
		return 'bellepopups_closed_until_' + getCampaignId(campaign);
	}

	function isCampaignBlocked(campaign) {
		var frequency = campaign.dataset.bellepopupsFrequency || 'always';
		var sessionStore;
		var localStore;
		var expiresAt;

		if (frequency === 'session') {
			sessionStore = getStorage('session');

			return sessionStore ? sessionStore.getItem(getSessionKey(campaign)) === '1' : false;
		}

		if (frequency === 'days') {
			localStore = getStorage('local');

			if (!localStore) {
				return false;
			}

			expiresAt = parseInt(localStore.getItem(getDaysKey(campaign)) || '0', 10);

			if (!expiresAt) {
				return false;
			}

			if (Date.now() >= expiresAt) {
				localStore.removeItem(getDaysKey(campaign));
				return false;
			}

			return true;
		}

		return false;
	}

	function campaignMatchesDevice(campaign) {
		var device = campaign.dataset.bellepopupsDevice || 'all';

		if (device === 'desktop') {
			return window.matchMedia ? window.matchMedia('(min-width: 768px)').matches : true;
		}

		if (device === 'mobile') {
			return window.matchMedia ? window.matchMedia('(max-width: 767px)').matches : true;
		}

		return true;
	}

	function rememberClose(campaign) {
		var frequency = campaign.dataset.bellepopupsFrequency || 'always';
		var days = parseInt(campaign.dataset.bellepopupsFrequencyDays || '7', 10);
		var storage;
		var expiresAt;

		if (isolatedPreview) {
			return;
		}

		if (frequency === 'session') {
			storage = getStorage('session');

			if (storage) {
				storage.setItem(getSessionKey(campaign), '1');
			}
		}

		if (frequency === 'days') {
			storage = getStorage('local');

			if (storage) {
				expiresAt = Date.now() + (Math.max(1, days) * 24 * 60 * 60 * 1000);
				storage.setItem(getDaysKey(campaign), String(expiresAt));
			}
		}
	}

	function removeCampaign(campaign) {
		var overlay = campaign.closest('[data-bellepopups-campaign-overlay]');

		if (overlay) {
			overlay.remove();
			return;
		}

		campaign.remove();
	}

	function isElementAvailable(element) {
		var style;

		if (
			!element
			|| element.nodeType !== 1
			|| !element.isConnected
			|| element.hasAttribute('hidden')
			|| element.hasAttribute('disabled')
			|| element.getAttribute('aria-disabled') === 'true'
			|| element.closest('[hidden], [aria-hidden="true"], [inert]')
		) {
			return false;
		}

		style = window.getComputedStyle(element);

		return style.display !== 'none'
			&& style.visibility !== 'hidden'
			&& element.getClientRects().length > 0;
	}

	function isFocusable(element) {
		var tabindex;

		if (!isElementAvailable(element) || !element.matches(focusableSelector)) {
			return false;
		}

		tabindex = element.getAttribute('tabindex');

		return tabindex === null || parseInt(tabindex, 10) >= 0;
	}

	function getFocusableElements(campaign) {
		return Array.prototype.slice.call(campaign.querySelectorAll(focusableSelector)).filter(isFocusable);
	}

	function focusWithoutScrolling(element) {
		if (!element || typeof element.focus !== 'function') {
			return;
		}

		try {
			element.focus({ preventScroll: true });
		} catch (error) {
			element.focus();
		}
	}

	function focusCampaign(campaign) {
		var autofocus = campaign.querySelector('[autofocus]');
		var closeButton = campaign.querySelector('.bpc-x[data-bellepopups-close]') || campaign.querySelector('[data-bellepopups-close]');
		var focusableElements = getFocusableElements(campaign);
		var target;

		if (isElementAvailable(autofocus) && autofocus.matches(focusableSelector) && typeof autofocus.focus === 'function') {
			target = autofocus;
		} else if (isFocusable(closeButton)) {
			target = closeButton;
		} else if (focusableElements.length > 0) {
			target = focusableElements[0];
		} else {
			if (focusLifecycle.tabindex === null) {
				focusLifecycle.tabindex = {
					hadAttribute: campaign.hasAttribute('tabindex'),
					value: campaign.getAttribute('tabindex')
				};
			}

			campaign.setAttribute('tabindex', '-1');
			target = campaign;
		}

		focusWithoutScrolling(target);
	}

	function isolateBackground(campaign) {
		var current = campaign;
		var parent;

		while (current && current !== document.body) {
			parent = current.parentElement;

			if (!parent) {
				break;
			}

			Array.prototype.forEach.call(parent.children, function (sibling) {
				if (sibling === current) {
					return;
				}

				focusLifecycle.isolatedElements.push({
					element: sibling,
					hadAttribute: sibling.hasAttribute('inert'),
					attributeValue: sibling.getAttribute('inert'),
					propertySupported: 'inert' in sibling,
					propertyValue: 'inert' in sibling ? sibling.inert : false
				});

				if ('inert' in sibling) {
					sibling.inert = true;
				} else {
					sibling.setAttribute('inert', '');
				}
			});

			current = parent;
		}
	}

	function restoreBackground() {
		focusLifecycle.isolatedElements.forEach(function (state) {
			if (!state.element || !state.element.isConnected) {
				return;
			}

			if (state.hadAttribute) {
				state.element.setAttribute('inert', state.attributeValue === null ? '' : state.attributeValue);
			} else {
				state.element.removeAttribute('inert');
			}

			if (state.propertySupported && state.element.inert !== state.propertyValue) {
				state.element.inert = state.propertyValue;
			}
		});

		focusLifecycle.isolatedElements = [];
	}

	function isRestorableFocusTarget(element) {
		return element !== document.body
			&& element !== document.documentElement
			&& isElementAvailable(element)
			&& typeof element.focus === 'function';
	}

	function handleModalKeydown(event) {
		var campaign = focusLifecycle.campaign;
		var focusableElements;
		var first;
		var last;
		var activeElement;
		var closeButton;

		if (!campaign || !campaign.isConnected || campaign.hidden) {
			return;
		}

		if (event.key === 'Escape') {
			closeButton = campaign.querySelector('.bpc-x[data-bellepopups-close]') || campaign.querySelector('[data-bellepopups-close]');

			if (isFocusable(closeButton)) {
				event.preventDefault();
				closeCampaign(closeButton);
			}

			return;
		}

		if (event.key !== 'Tab') {
			return;
		}

		campaign.dataset.bpcKeyboard = 'true';

		focusableElements = getFocusableElements(campaign);

		if (focusableElements.length === 0) {
			event.preventDefault();
			focusCampaign(campaign);
			return;
		}

		first = focusableElements[0];
		last = focusableElements[focusableElements.length - 1];
		activeElement = document.activeElement;

		if (!campaign.contains(activeElement)) {
			event.preventDefault();
			focusWithoutScrolling(event.shiftKey ? last : first);
			return;
		}

		if (event.shiftKey && activeElement === first) {
			event.preventDefault();
			focusWithoutScrolling(last);
		} else if (!event.shiftKey && activeElement === last) {
			event.preventDefault();
			focusWithoutScrolling(first);
		}
	}

	function handleModalFocusin(event) {
		var campaign = focusLifecycle.campaign;

		if (!campaign || campaign.contains(event.target)) {
			return;
		}

		focusCampaign(campaign);
	}

	function initializeModalAccessibility(campaign) {
		if (campaign.getAttribute('role') !== 'dialog' || campaign.getAttribute('aria-modal') !== 'true') {
			return;
		}

		cleanupModalAccessibility(false);
		focusLifecycle.campaign = campaign;
		focusLifecycle.previouslyFocusedElement = document.activeElement;
		focusLifecycle.keydownHandler = handleModalKeydown;
		focusLifecycle.focusinHandler = handleModalFocusin;
		isolateBackground(campaign);
		document.addEventListener('keydown', focusLifecycle.keydownHandler);
		document.addEventListener('focusin', focusLifecycle.focusinHandler);

		requestFrame(function () {
			if (focusLifecycle.campaign === campaign && campaign.isConnected && !campaign.hidden) {
				focusCampaign(campaign);
			}
		});
	}

	function cleanupModalAccessibility(restoreFocus) {
		var campaign = focusLifecycle.campaign;
		var previousFocus = focusLifecycle.previouslyFocusedElement;

		if (focusLifecycle.keydownHandler) {
			document.removeEventListener('keydown', focusLifecycle.keydownHandler);
		}

		if (focusLifecycle.focusinHandler) {
			document.removeEventListener('focusin', focusLifecycle.focusinHandler);
		}

		restoreBackground();

		if (campaign && focusLifecycle.tabindex) {
			if (focusLifecycle.tabindex.hadAttribute) {
				campaign.setAttribute('tabindex', focusLifecycle.tabindex.value);
			} else {
				campaign.removeAttribute('tabindex');
			}
		}

		focusLifecycle.campaign = null;
		focusLifecycle.previouslyFocusedElement = null;
		focusLifecycle.tabindex = null;
		focusLifecycle.keydownHandler = null;
		focusLifecycle.focusinHandler = null;

		if (restoreFocus && isRestorableFocusTarget(previousFocus)) {
			focusWithoutScrolling(previousFocus);
		}
	}

	function getViewportHeight() {
		if (window.visualViewport && window.visualViewport.height) {
			return window.visualViewport.height;
		}

		return window.innerHeight || document.documentElement.clientHeight || 0;
	}

	var waitingForRoom = null;

	function retryLayout() {
		var campaign = waitingForRoom;
		if (!campaign || !campaign.isConnected || campaign !== arbitration.winner ||
			arbitration.resolved || !withinDates(campaign)) {
			stopWaiting();
			return;
		}
		if (!campaignMatchesDevice(campaign)) return;
		arbitration.opened = false;
		showCampaign(campaign);
	}

	function stopWaiting() {
		if (!waitingForRoom) return;
		window.removeEventListener('resize', retryLayout);
		window.removeEventListener('pageshow', retryLayout);
		waitingForRoom = null;
		var message = document.querySelector('.bpc-size-error');
		if (message) message.remove();
	}

	function fitCanvas(campaign) {
		var flow = campaign.querySelector('.bpc-flow');
		if (!flow) return true;
		var viewport = Math.min(getViewportHeight(), window.innerHeight);
		var toolbar = document.getElementById('wpadminbar');
		var bar = toolbar ? toolbar.getBoundingClientRect() : null;
		var topEdge = bar && bar.top <= 0 ? Math.max(0, bar.bottom) : 0;
		var close = campaign.querySelector('.bpc-x');
		var clearance = topEdge + (close ? close.offsetHeight : 0) + 8;
		var limit = Math.floor(Math.min(viewport * 0.86, viewport - clearance - 8));
		campaign.style.removeProperty('--bpc-fit-width');
		campaign.style.top = '0px';
		var image = flow.querySelector('img');
		campaign.classList.remove('bpc-short');
		campaign.style.removeProperty('--bpc-compact-photo');
		var side = window.innerWidth > 1024 ? flow.dataset.desktopSide : flow.dataset.tabletSide;
		var row = !!image && window.innerWidth >= 768 && side !== 'stack';
		flow.classList.toggle('bpc-photo-row', row);
		flow.classList.toggle('bpc-has-photo', !!image);
		if (window.innerWidth > 1024 && window.bellePopupsDesktopWidth) {
			campaign.style.setProperty('--bpc-auto-width', window.bellePopupsDesktopWidth(flow) + 'px');
		} else {
			campaign.style.removeProperty('--bpc-auto-width');
		}
		// Keep the crop and gutters intact. Reflow the text after each width change.
		function fits() {
			return flow.offsetHeight <= limit && flow.scrollWidth <= flow.clientWidth + 1 &&
				campaign.scrollHeight <= campaign.clientHeight + 1;
		}
		function narrowToFit() {
			if (!image) return;
			var minWidth = flow.querySelector('.bpc-copy') ? 200 : 96;
			for (var pass = 0; pass < 5 && flow.offsetHeight > limit; pass++) {
				var width = flow.clientWidth;
				var height = image.offsetHeight;
				if (width <= minWidth || !height) break;
				var room = height - (flow.offsetHeight - limit);
				var fixed = flow.classList.contains('bpc-photo-row') ? 30 : 20;
				var next = Math.floor(fixed + (width - fixed) * room / height);
				campaign.style.setProperty('--bpc-fit-width', Math.max(minWidth, next) + 'px');
			}
		}
		narrowToFit();
		if (!fits() && image && flow.querySelector('.bpc-copy') && window.innerWidth >= 480 &&
			window.innerWidth < 768 && window.innerWidth > window.innerHeight) {
			campaign.style.removeProperty('--bpc-fit-width');
			var aspect = image.offsetWidth / (image.offsetHeight || 1);
			campaign.classList.add('bpc-short');
			var slot = Math.min((flow.clientWidth - 30) * 0.45, (limit - 21) * aspect);
			campaign.style.setProperty('--bpc-compact-photo', Math.max(64, Math.floor(slot)) + 'px');
			flow.classList.add('bpc-photo-row');
			narrowToFit();
		}
		if (fits()) {
			// The overlay centres the panel. Move it only if the external close target needs room.
			var centered = (window.innerHeight - campaign.offsetHeight) / 2;
			var safe = Math.min(viewport - campaign.offsetHeight - 8, Math.max(centered, clearance));
			campaign.style.top = Math.round(safe - centered) + 'px';
			return true;
		}
		var overlay = campaign.closest('[data-bellepopups-campaign-overlay]');
		cleanupTrigger();
		cleanupCampaignLayout();
		hideClosedCampaign(campaign, overlay, overlay || campaign);
		waitingForRoom = campaign;
		window.addEventListener('resize', retryLayout);
		window.addEventListener('pageshow', retryLayout);
		if (isolatedPreview && !document.querySelector('.bpc-size-error')) {
			var message = document.createElement('p');
			message.className = 'bpc-size-error';
			message.setAttribute('role','status');
			message.textContent = 'El popup no cabe en esta pantalla. Reduce el contenido en el editor.';
			document.body.appendChild(message);
		}
		return false;
	}

	function measureCampaignLayout() {
		var campaign = layoutLifecycle.campaign;
		var width;
		var availableHeight;

		layoutLifecycle.scheduled = false;

		if (!campaign || !campaign.isConnected || campaign.hidden) {
			return;
		}

		if (!fitCanvas(campaign)) return;
		width = Math.round(campaign.getBoundingClientRect().width);
		availableHeight = Math.max(96, Math.floor(getViewportHeight() - 24));

		campaign.dataset.bellepopupsContainerWidth = String(width);
		campaign.dataset.bellepopupsLayout = width <= 360 ? 'compact' : (width <= 520 ? 'narrow' : (width <= 680 ? 'medium' : 'wide'));
		campaign.style.setProperty('--bellepopups-available-height', availableHeight + 'px');
	}

	function scheduleCampaignMeasurement() {
		if (layoutLifecycle.scheduled) {
			return;
		}

		layoutLifecycle.scheduled = true;
		requestFrame(measureCampaignLayout);
	}

	function cleanupCampaignLayout() {
		if (layoutLifecycle.observer) {
			layoutLifecycle.observer.disconnect();
		}

		if (layoutLifecycle.image) {
			layoutLifecycle.image.removeEventListener('load', scheduleCampaignMeasurement);
		}

		window.removeEventListener('resize', scheduleCampaignMeasurement);
		window.removeEventListener('orientationchange', scheduleCampaignMeasurement);
		layoutLifecycle.campaign = null;
		layoutLifecycle.image = null;
		layoutLifecycle.observer = null;
	}

	function initializeCampaignLayout(campaign) {
		var image;

		cleanupCampaignLayout();
		layoutLifecycle.campaign = campaign;
		image = campaign.querySelector('.bellepopups-campaign__image img, .bpc-flow img');
		layoutLifecycle.image = image;

		if (typeof window.ResizeObserver === 'function') {
			layoutLifecycle.observer = new window.ResizeObserver(scheduleCampaignMeasurement);
			layoutLifecycle.observer.observe(campaign);
			var flow = campaign.querySelector('.bpc-flow');
			if (flow) layoutLifecycle.observer.observe(flow);
		}

		if (image && !image.complete) {
			image.addEventListener('load', scheduleCampaignMeasurement);
		}

		window.addEventListener('resize', scheduleCampaignMeasurement);
		window.addEventListener('orientationchange', scheduleCampaignMeasurement);
		scheduleCampaignMeasurement();
	}

	function compareCampaigns(first, second) {
		return getCampaignId(first) - getCampaignId(second);
	}

	function withinDates(campaign) {
		if (isolatedPreview) return true;
		var now = Date.now() / 1000;
		var start = campaign.dataset.bellepopupsStart;
		var until = campaign.dataset.bellepopupsUntil;
		return (!start || now >= Number(start)) && (!until || now < Number(until));
	}

	var expiryTimer;
	function watchExpiry(campaign) {
		window.clearTimeout(expiryTimer);
		if (isolatedPreview || !campaign.dataset.bellepopupsUntil || campaign.hidden || campaign !== arbitration.winner) return;
		var remaining = Number(campaign.dataset.bellepopupsUntil) * 1000 - Date.now();
		if (remaining > 0) {
			expiryTimer = window.setTimeout(function () { watchExpiry(campaign); }, Math.min(remaining, 2147483647));
			return;
		}
		var overlay = campaign.closest('[data-bellepopups-campaign-overlay]');
		resolveWinner(false);
		hideClosedCampaign(campaign, overlay, overlay || campaign);
	}

	window.addEventListener('pageshow', function () {
		if (arbitration.winner) watchExpiry(arbitration.winner);
	});

	function selectWinner(candidates) {
		var eligible = candidates.filter(function (campaign) {
			return withinDates(campaign) && campaignMatchesDevice(campaign) && !isCampaignBlocked(campaign);
		});

		eligible.sort(compareCampaigns);

		return eligible.length > 0 ? eligible[0] : null;
	}

	function prepareWinner(campaign) {
		var role = campaign.dataset.bellepopupsRole || 'status';
		var labelId = campaign.dataset.bellepopupsLabelId || '';
		var overlay;

		campaign.dataset.bpcKeyboard = 'false';
		campaign.dataset.bellepopupsSelected = 'true';
		campaign.setAttribute('role', role);

		if (role !== 'dialog') {
			return;
		}

		campaign.setAttribute('aria-modal', 'true');

		if (labelId) {
			campaign.setAttribute('aria-labelledby', labelId);
		}

		if (campaign.closest('[data-bellepopups-campaign-overlay]')) return;
		overlay = document.createElement('div');
		overlay.className = 'bellepopups-campaign__overlay bellepopups-campaign__overlay--pending bellepopups-campaign__overlay--device-' + (campaign.dataset.bellepopupsDevice || 'all');
		overlay.dataset.bellepopupsCampaignOverlay = String(getCampaignId(campaign));
		if (campaign.classList.contains('bpc-popup')) {
			overlay.style.background = campaign.style.getPropertyValue('--shade');
			overlay.style.padding = '0';
		}
		overlay.hidden = true;
		campaign.parentNode.insertBefore(overlay, campaign);
		overlay.appendChild(campaign);
	}

	function cleanupTrigger() {
		if (arbitration.triggerTimer !== null) {
			window.clearTimeout(arbitration.triggerTimer);
			arbitration.triggerTimer = null;
		}

		if (arbitration.scrollArmed) {
			window.removeEventListener('scroll', onScroll);
			window.removeEventListener('resize', onScroll);
			arbitration.scrollArmed = false;
		}

		arbitration.armed = false;
	}

	function resolveWinner(rememberFrequency) {
		if (arbitration.resolved) {
			return;
		}

		arbitration.resolved = true;
		cleanupTrigger();
		cleanupCampaignLayout();

		if (rememberFrequency && arbitration.winner) {
			rememberClose(arbitration.winner);
		}
	}

	function closeCampaign(button) {
		var campaign = button.closest('[data-bellepopups-campaign]');
		var overlay;
		var target;

		if (!campaign || campaign !== arbitration.winner || campaign.dataset.bellepopupsClosed === 'true') {
			return;
		}

		overlay = campaign.closest('[data-bellepopups-campaign-overlay]');
		target = overlay || campaign;
		campaign.dataset.bellepopupsClosed = 'true';
		resolveWinner(true);
		var flow = campaign.querySelector('.bpc-flow[data-exit]');
		function finishClose() {
			hideClosedCampaign(campaign, overlay, target);
		}
		if (flow && window.bellePopupsMotion) {
			campaign.style.pointerEvents = 'none';
			window.bellePopupsMotion(campaign, flow.dataset.exit, flow.dataset.exitMs, true, finishClose);
		} else {
			finishClose();
		}
	}

	function hideClosedCampaign(campaign, overlay, target) {
		window.clearTimeout(expiryTimer);
		campaign.setAttribute('aria-hidden', 'true');
		campaign.classList.remove('bellepopups-campaign--visible');
		campaign.setAttribute('hidden', 'hidden');

		if (overlay) {
			overlay.classList.remove('bellepopups-campaign__overlay--visible');
		}

		target.setAttribute('hidden', 'hidden');
		cleanupModalAccessibility(true);
	}

	function showCampaign(campaign) {
		var overlay;
		stopWaiting();

		if (
			!campaign
			|| campaign !== arbitration.winner
			|| arbitration.resolved
			|| arbitration.opened
			|| !withinDates(campaign)
			|| !campaignMatchesDevice(campaign)
		) {
			return;
		}

		cleanupTrigger();
		arbitration.opened = true;
		campaign.dataset.bellepopupsShown = 'true';
		campaign.removeAttribute('hidden');
		campaign.setAttribute('aria-hidden', 'false');
		overlay = campaign.closest('[data-bellepopups-campaign-overlay]');

		if (overlay) {
			overlay.removeAttribute('hidden');
		}

		/* Commit the pending frame before switching to the visible state. */
		campaign.getBoundingClientRect();

		if (overlay) {
			overlay.getBoundingClientRect();
		}

		campaign.classList.remove('bellepopups-campaign--pending');
		campaign.classList.add('bellepopups-campaign--visible');

		if (overlay) {
			overlay.classList.remove('bellepopups-campaign__overlay--pending');
			overlay.classList.add('bellepopups-campaign__overlay--visible');
		}

		if (!fitCanvas(campaign)) return;
		initializeCampaignLayout(campaign);
		initializeModalAccessibility(campaign);
		watchExpiry(campaign);
		var flow = campaign.querySelector('.bpc-flow[data-entry]');
		if (flow && window.bellePopupsMotion) {
			window.bellePopupsMotion(campaign, flow.dataset.entry, flow.dataset.entryMs, false);
		}
	}

	function getScrollPercent() {
		var documentElement = document.documentElement;
		var body = document.body;
		var scrollTop = window.pageYOffset || documentElement.scrollTop || body.scrollTop || 0;
		var scrollHeight = Math.max(
			body.scrollHeight,
			documentElement.scrollHeight,
			body.offsetHeight,
			documentElement.offsetHeight,
			body.clientHeight,
			documentElement.clientHeight
		);
		var viewportHeight = window.innerHeight || documentElement.clientHeight || 0;
		var scrollable = scrollHeight - viewportHeight;

		if (scrollable <= 0) {
			return 0;
		}

		return Math.min(100, Math.max(0, (scrollTop * 100) / scrollable));
	}

	function evaluateScrollWinner() {
		var targetPercent;

		if (!arbitration.winner || arbitration.resolved || arbitration.opened) {
			cleanupTrigger();
			return;
		}

		targetPercent = parseInt(arbitration.winner.dataset.bellepopupsScroll || '40', 10);

		if (getScrollPercent() >= targetPercent) {
			showCampaign(arbitration.winner);
		}
	}

	function onScroll() {
		if (scrollTicking) {
			return;
		}

		scrollTicking = true;

		requestFrame(function () {
			scrollTicking = false;
			evaluateScrollWinner();
		});
	}

	function armWinner(campaign) {
		var trigger = campaign.dataset.bellepopupsTrigger || 'on_load';
		var delay = parseInt(campaign.dataset.bellepopupsDelay || '3', 10);

		arbitration.armed = true;

		if (trigger === 'after_delay') {
			arbitration.triggerTimer = window.setTimeout(function () {
				arbitration.triggerTimer = null;
				showCampaign(campaign);
			}, Math.max(0, delay) * 1000);
			return;
		}

		if (trigger === 'on_scroll') {
			arbitration.scrollArmed = true;
			window.addEventListener('scroll', onScroll, { passive: true });
			window.addEventListener('resize', onScroll);
			evaluateScrollWinner();
			return;
		}

		showCampaign(campaign);
	}

	function initCampaigns() {
		var winner;

		campaigns = Array.prototype.slice.call(document.querySelectorAll('[data-bellepopups-campaign]'));
		isolatedPreview = document.body.classList.contains('bellepopups-isolated-preview');

		if (campaigns.length === 0) {
			return;
		}

		if (!isolatedPreview || document.querySelector('.bpc-test-trigger')) {
			campaigns = campaigns.filter(function (candidate) {
				if (candidate.dataset.bellepopupsTrigger !== 'on_click') return true;
				manual.set('bellepopups-' + getCampaignId(candidate), candidate);
				return false;
			});
		}
		winner = isolatedPreview ? campaigns[0] : selectWinner(campaigns);

		campaigns.forEach(function (campaign) {
			if (campaign !== winner) {
				removeCampaign(campaign);
			}
		});

		campaigns = winner ? [winner] : [];

		if (!winner) {
			return;
		}

		arbitration.winner = winner;
		arbitration.selected = true;
		prepareWinner(winner);
		if (isolatedPreview && winner.classList.contains('bpc-popup')) {
			showCampaign(winner);
		} else {
			armWinner(winner);
		}
	}

	document.addEventListener('click', function (event) {
		var overlay = event.target.nodeType === 1 && event.target.hasAttribute('data-bellepopups-campaign-overlay') ? event.target : null;
		var closeButton = event.target.closest('[data-bellepopups-close]');
		var cta = event.target.closest('.bellepopups-campaign__button');

		if (manual.size && !event.defaultPrevented && !event.ctrlKey && !event.metaKey && !event.shiftKey && !event.altKey) {
			var source = event.target.closest('a[href], [class*="bellepopups-"]');
			var key = source && source.hash ? source.hash.slice(1) : '';
			var byClass = event.target.closest('[class*="bellepopups-"]');
			if (!manual.has(key) && byClass) {
				key = Array.from(byClass.classList).find(function (name) {return manual.has(name);});
			}
			var requested = manual.get(key);
			if (requested && withinDates(requested) && campaignMatchesDevice(requested)) {
				event.preventDefault();
				if (arbitration.winner && !arbitration.winner.hidden) return;
				cleanupTrigger();
				arbitration.winner = requested;
				arbitration.opened = false;
				arbitration.resolved = false;
				arbitration.selected = true;
				requested.dataset.bellepopupsClosed = 'false';
				requested.style.pointerEvents = '';
				prepareWinner(requested);
				showCampaign(requested);
				return;
			}
		}
		if (overlay) {
			closeButton = overlay.querySelector('[data-bellepopups-close]');

			if (closeButton) {
				event.preventDefault();
				closeCampaign(closeButton);
			}

			return;
		}

		if (closeButton) {
			event.preventDefault();
			closeCampaign(closeButton);
			return;
		}

		if (cta && arbitration.winner && arbitration.winner.contains(cta)) {
			resolveWinner(false);
		}
	});

	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', initCampaigns);
	} else {
		initCampaigns();
	}
})();
