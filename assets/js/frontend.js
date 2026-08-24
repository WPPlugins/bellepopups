(function () {
	'use strict';

	var campaigns = [];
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
			return window.matchMedia ? window.matchMedia('(min-width: 782px)').matches : true;
		}

		if (device === 'mobile') {
			return window.matchMedia ? window.matchMedia('(max-width: 781px)').matches : true;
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
		var closeButton = campaign.querySelector('[data-bellepopups-close]');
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
			closeButton = campaign.querySelector('[data-bellepopups-close]');

			if (isFocusable(closeButton)) {
				event.preventDefault();
				closeCampaign(closeButton);
			}

			return;
		}

		if (event.key !== 'Tab') {
			return;
		}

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

	function measureCampaignLayout() {
		var campaign = layoutLifecycle.campaign;
		var width;
		var availableHeight;

		layoutLifecycle.scheduled = false;

		if (!campaign || !campaign.isConnected || campaign.hidden) {
			return;
		}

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
		image = campaign.querySelector('.bellepopups-campaign__image img');
		layoutLifecycle.image = image;

		if (typeof window.ResizeObserver === 'function') {
			layoutLifecycle.observer = new window.ResizeObserver(scheduleCampaignMeasurement);
			layoutLifecycle.observer.observe(campaign);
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

	function selectWinner(candidates) {
		var eligible = candidates.filter(function (campaign) {
			return campaignMatchesDevice(campaign) && !isCampaignBlocked(campaign);
		});

		eligible.sort(compareCampaigns);

		return eligible.length > 0 ? eligible[0] : null;
	}

	function prepareWinner(campaign) {
		var role = campaign.dataset.bellepopupsRole || 'status';
		var labelId = campaign.dataset.bellepopupsLabelId || '';
		var overlay;

		campaign.dataset.bellepopupsSelected = 'true';
		campaign.setAttribute('role', role);

		if (role !== 'dialog') {
			return;
		}

		campaign.setAttribute('aria-modal', 'true');

		if (labelId) {
			campaign.setAttribute('aria-labelledby', labelId);
		}

		overlay = document.createElement('div');
		overlay.className = 'bellepopups-campaign__overlay bellepopups-campaign__overlay--pending bellepopups-campaign__overlay--device-' + (campaign.dataset.bellepopupsDevice || 'all');
		overlay.dataset.bellepopupsCampaignOverlay = String(getCampaignId(campaign));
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

		if (
			!campaign
			|| campaign !== arbitration.winner
			|| arbitration.resolved
			|| arbitration.opened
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

		initializeCampaignLayout(campaign);
		initializeModalAccessibility(campaign);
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
			return 100;
		}

		return Math.min(100, Math.max(0, Math.round((scrollTop / scrollable) * 100)));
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
		armWinner(winner);
	}

	document.addEventListener('click', function (event) {
		var overlay = event.target.nodeType === 1 && event.target.hasAttribute('data-bellepopups-campaign-overlay') ? event.target : null;
		var closeButton = event.target.closest('[data-bellepopups-close]');
		var cta = event.target.closest('.bellepopups-campaign__button');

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
