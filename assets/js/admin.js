(function () {
	'use strict';

	var typeClasses = [
		'modal',
		'top-bar',
		'bottom-bar',
		'floating-banner',
		'slide-in',
		'compact-notice'
	];
	var cornerClasses = [
		'soft',
		'rounded',
		'square'
	];
	var formatClasses = [
		'auto',
		'square',
		'horizontal',
		'vertical'
	];
	var buttonRadiusClasses = [
		'square',
		'soft',
		'pill'
	];
	var stylePresetClasses = ['legacy', 'custom', 'minimalist', 'elegant', 'editorial', 'premium', 'warm', 'clinical', 'dark', 'impact'];
	var typographyPresetClasses = ['legacy', 'compact', 'balanced', 'editorial', 'impact'];
	var animationClasses = ['legacy', 'none', 'fade', 'slide', 'zoom'];
	var textAlignmentClasses = ['left', 'center', 'right'];
	var imageLayoutClasses = [
		'none',
		'background',
		'top',
		'side'
	];
	var imagePositionClasses = [
		'center',
		'left',
		'right'
	];
	var topLabelIncompatibleTypeClasses = [
		'top-bar',
		'bottom-bar',
		'compact-notice'
	];
	var strings = window.bellepopupsAdmin || {};
	var imageLayoutCompatibility = strings.imageLayouts || {};
	var previewDeviceStorageKey = 'bellepopups_preview_device';
	var mobilePreviewWidth = 320;
	var defaultImageFrameSize = 44;
	var defaultMobileImageHeight = 41;
	var datepickerDismissalBound = false;

	document.documentElement.classList.add('bellepopups-admin-ready');

	function formatString(template) {
		var values = Array.prototype.slice.call(arguments, 1);

		return String(template || '').replace(/%([0-9]+)\$[sd]/g, function (match, index) {
			var valueIndex = parseInt(index, 10) - 1;

			return values[valueIndex] !== undefined ? String(values[valueIndex]) : match;
		}).replace(/%[sd]/g, function () {
			return values.length ? String(values.shift()) : '';
		}).replace(/%%/g, '%');
	}

	function notifyPersistedStateChange(form) {
		if (form) {
			form.dispatchEvent(new CustomEvent('bellepopups:persisted-state-change'));
		}
	}

	function syncPageRuleField(select) {
		var form = select.closest('.bellepopups-form');
		var field = form ? form.querySelector('[data-bellepopups-page-rule-field]') : null;
		var usesPages = select.value === 'specific_pages';

		if (field) {
			field.hidden = !usesPages;
			select.setAttribute('aria-expanded', usesPages ? 'true' : 'false');

			if (!usesPages) {
				closeLocationPickers(null, false);
			}
		}
	}

	function closeOpenOverlays(except) {
		if (except !== 'datepicker') {
			hideOpenDatepicker();
		}

		if (except !== 'location') {
			closeLocationPickers(null, false);
		}

		if (except !== 'preview') {
			closeInteractivePreviews(null);
		}
	}

	function syncLocationModalLock() {
		var hasOpenModal = Boolean(document.querySelector('[data-bellepopups-location-panel-root]:not([hidden])'));

		document.body.classList.toggle('bellepopups-location-modal-open', hasOpenModal);
	}

	function normalizeSearchText(value) {
		var text = String(value || '').toLowerCase();

		return typeof text.normalize === 'function' ? text.normalize('NFD').replace(/[\u0300-\u036f]/g, '') : text;
	}

	function getLocationPickerSelectedText(checkbox) {
		var item = checkbox.closest('[data-bellepopups-location-item]');
		var label = item ? item.getAttribute('data-bellepopups-location-label') || '' : '';
		var type = item ? item.getAttribute('data-bellepopups-location-type') || '' : '';

		return {
			label: label || checkbox.value,
			type: type
		};
	}

	function filterLocationPanel(picker) {
		var search = picker.querySelector('[data-bellepopups-location-search]');
		var activePanel = picker.querySelector('[data-bellepopups-location-panel].is-active');
		var query = normalizeSearchText(search ? search.value : '');

		if (!activePanel) {
			return;
		}

		var visibleCount = 0;

		activePanel.querySelectorAll('[data-bellepopups-location-item]').forEach(function (item) {
			var haystack = normalizeSearchText(item.getAttribute('data-bellepopups-location-title') || item.textContent);
			var visible = !query || haystack.indexOf(query) !== -1;

			item.hidden = !visible;
			visibleCount += visible ? 1 : 0;
		});

		var empty = activePanel.querySelector('[data-bellepopups-location-empty]');

		if (empty) {
			empty.hidden = visibleCount > 0;
		}
	}

	function getLocationCheckboxes(picker) {
		return Array.prototype.slice.call(picker.querySelectorAll('[data-bellepopups-location-checkbox]'));
	}

	function getLocationConfirmedIds(picker) {
		var hidden = picker.querySelector('[data-bellepopups-location-hidden]');

		if (!hidden) {
			return [];
		}

		return Array.prototype.slice.call(hidden.querySelectorAll('input[name="page_ids[]"]')).map(function (input) {
			return input.value;
		});
	}

	function getLocationTemporaryIds(picker) {
		return getLocationCheckboxes(picker).filter(function (checkbox) {
			return checkbox.checked;
		}).map(function (checkbox) {
			return checkbox.value;
		});
	}

	function setLocationConfirmedIds(picker, ids) {
		var hidden = picker.querySelector('[data-bellepopups-location-hidden]');

		if (!hidden) {
			return;
		}

		hidden.innerHTML = '';

		ids.forEach(function (id) {
			var input = document.createElement('input');

			input.type = 'hidden';
			input.name = 'page_ids[]';
			input.value = id;
			hidden.appendChild(input);
		});
	}

	function setLocationTemporaryIds(picker, ids) {
		getLocationCheckboxes(picker).forEach(function (checkbox) {
			checkbox.checked = ids.indexOf(checkbox.value) !== -1;
		});
	}

	function findLocationCheckboxByValue(picker, value) {
		var found = null;

		getLocationCheckboxes(picker).some(function (checkbox) {
			if (checkbox.value === value) {
				found = checkbox;
				return true;
			}

			return false;
		});

		return found;
	}

	function updateLocationPickerTempCount(picker) {
		var counter = picker.querySelector('[data-bellepopups-location-temp-count]');
		var count = getLocationTemporaryIds(picker).length;

		if (counter) {
			counter.textContent = count === 1 ?
				strings.selectedLocation || '1 selected location' :
				formatString(strings.selectedLocations || '%d selected locations', String(count));
		}
	}

	function updateLocationPickerConfirmedView(picker) {
		var selected = picker.querySelector('[data-bellepopups-location-selected]');
		var counter = picker.querySelector('[data-bellepopups-location-count]');
		var toggle = picker.querySelector('[data-bellepopups-location-toggle]');
		var confirmedIds = getLocationConfirmedIds(picker);

		if (counter) {
			counter.textContent = confirmedIds.length === 1 ?
				strings.selectedLocation || '1 selected location' :
				formatString(strings.selectedLocations || '%d selected locations', String(confirmedIds.length));
		}

		if (toggle) {
			toggle.textContent = confirmedIds.length > 0 ? strings.editLocations || 'Edit locations' : strings.selectLocations || 'Select locations';
		}

		if (!selected) {
			return;
		}

		selected.innerHTML = '';

		if (!confirmedIds.length) {
			var empty = document.createElement('span');

			empty.className = 'bellepopups-location-picker__selected-empty';
			empty.textContent = strings.noSelectedLocations || 'No selected locations';
			selected.appendChild(empty);
			return;
		}

		confirmedIds.forEach(function (id) {
			var checkbox = findLocationCheckboxByValue(picker, id);
			var text = checkbox ? getLocationPickerSelectedText(checkbox) : { label: id, type: '' };
			var chip = document.createElement('button');

			chip.type = 'button';
			chip.className = 'bellepopups-location-picker__chip';
			chip.textContent = text.type ? text.label + ' · ' + text.type : text.label;
			chip.setAttribute('aria-label', 'Remove ' + text.label);
			chip.addEventListener('click', function () {
				var nextIds = getLocationConfirmedIds(picker).filter(function (confirmedId) {
					return confirmedId !== id;
				});

				setLocationConfirmedIds(picker, nextIds);
				setLocationTemporaryIds(picker, nextIds);
				updateLocationPickerConfirmedView(picker);
				updateLocationPickerTempCount(picker);
				if (picker.closest('.bellepopups-form')) {
					var form = picker.closest('.bellepopups-form');

					syncFormExperience(form);
					notifyPersistedStateChange(form);
				}
				chip.focus();
			});

			selected.appendChild(chip);
		});
	}

	function openLocationPicker(picker) {
		var dialog = picker.querySelector('[data-bellepopups-location-panel-root]');
		var backdrop = picker.querySelector('[data-bellepopups-location-backdrop]');
		var toggle = picker.querySelector('[data-bellepopups-location-toggle]');
		var search = picker.querySelector('[data-bellepopups-location-search]');

		if (!dialog || !toggle) {
			return;
		}

		closeOpenOverlays('location');
		setLocationTemporaryIds(picker, getLocationConfirmedIds(picker));
		updateLocationPickerTempCount(picker);
		filterLocationPanel(picker);
		dialog.hidden = false;
		if (backdrop) {
			backdrop.hidden = false;
		}
		picker.classList.add('is-open');
		toggle.setAttribute('aria-expanded', 'true');
		syncLocationModalLock();

		if (search) {
			search.focus();
			search.select();
		}
	}

	function closeLocationPicker(picker, shouldApply, shouldReturnFocus) {
		var dialog = picker.querySelector('[data-bellepopups-location-panel-root]');
		var backdrop = picker.querySelector('[data-bellepopups-location-backdrop]');
		var toggle = picker.querySelector('[data-bellepopups-location-toggle]');
		var search = picker.querySelector('[data-bellepopups-location-search]');

		if (!dialog || dialog.hidden) {
			return;
		}

		if (shouldApply) {
			setLocationConfirmedIds(picker, getLocationTemporaryIds(picker));
		} else {
			setLocationTemporaryIds(picker, getLocationConfirmedIds(picker));
		}

		if (search) {
			search.value = '';
		}

		filterLocationPanel(picker);
		updateLocationPickerConfirmedView(picker);
		updateLocationPickerTempCount(picker);
		if (picker.closest('.bellepopups-form')) {
			var form = picker.closest('.bellepopups-form');

			syncFormExperience(form);
			if (shouldApply) {
				notifyPersistedStateChange(form);
			}
		}
		dialog.hidden = true;
		if (backdrop) {
			backdrop.hidden = true;
		}
		picker.classList.remove('is-open');
		syncLocationModalLock();

		if (toggle) {
			toggle.setAttribute('aria-expanded', 'false');

			if (shouldReturnFocus) {
				toggle.focus();
			}
		}
	}

	function closeLocationPickers(exceptPicker, shouldApply) {
		document.querySelectorAll('[data-bellepopups-location-picker]').forEach(function (picker) {
			if (picker !== exceptPicker) {
				closeLocationPicker(picker, shouldApply, false);
			}
		});
	}

	function isLocationPickerContext(target) {
		return Boolean(target && target.closest && target.closest('[data-bellepopups-location-picker]'));
	}

	function bindLocationPicker(picker) {
		var tabs = picker.querySelectorAll('[data-bellepopups-location-tab]');
		var search = picker.querySelector('[data-bellepopups-location-search]');
		var toggle = picker.querySelector('[data-bellepopups-location-toggle]');
		var apply = picker.querySelector('[data-bellepopups-location-apply]');
		var cancel = picker.querySelector('[data-bellepopups-location-cancel]');
		var close = picker.querySelector('[data-bellepopups-location-close]');
		var backdrop = picker.querySelector('[data-bellepopups-location-backdrop]');

		tabs.forEach(function (tab) {
			tab.addEventListener('click', function () {
				var target = tab.getAttribute('data-bellepopups-location-tab') || '';

				tabs.forEach(function (item) {
					var isActive = item === tab;

					item.classList.toggle('is-active', isActive);
					item.setAttribute('aria-selected', isActive ? 'true' : 'false');
				});

				picker.querySelectorAll('[data-bellepopups-location-panel]').forEach(function (panel) {
					var isActive = panel.getAttribute('data-bellepopups-location-panel') === target;

					panel.classList.toggle('is-active', isActive);
					panel.hidden = !isActive;
				});

				filterLocationPanel(picker);
			});
		});

		if (search) {
			search.addEventListener('input', function () {
				filterLocationPanel(picker);
			});
		}

		if (toggle) {
			toggle.addEventListener('click', function () {
				openLocationPicker(picker);
			});
		}

		if (apply) {
			apply.addEventListener('click', function () {
				closeLocationPicker(picker, true, true);
			});
		}

		if (cancel) {
			cancel.addEventListener('click', function () {
				closeLocationPicker(picker, false, true);
			});
		}

		if (close) {
			close.addEventListener('click', function () {
				closeLocationPicker(picker, false, true);
			});
		}

		if (backdrop) {
			backdrop.addEventListener('click', function () {
				closeLocationPicker(picker, false, true);
			});
		}

		picker.addEventListener('keydown', function (event) {
			if (event.key === 'Escape') {
				event.preventDefault();
				closeLocationPicker(picker, false, true);
			}
		});

		getLocationCheckboxes(picker).forEach(function (checkbox) {
			checkbox.addEventListener('change', function () {
				updateLocationPickerTempCount(picker);
			});
		});

		setLocationTemporaryIds(picker, getLocationConfirmedIds(picker));
		updateLocationPickerConfirmedView(picker);
		updateLocationPickerTempCount(picker);
		filterLocationPanel(picker);
	}

	function syncTimingFields(select) {
		var form = select.closest('.bellepopups-form');
		var delayField = form ? form.querySelector('[data-bellepopups-delay-field]') : null;
		var scrollField = form ? form.querySelector('[data-bellepopups-scroll-field]') : null;

		if (delayField) {
			delayField.hidden = select.value !== 'after_delay';
		}

		if (scrollField) {
			scrollField.hidden = select.value !== 'on_scroll';
		}
	}

	function syncFrequencyFields(select) {
		var form = select.closest('.bellepopups-form');
		var daysField = form ? form.querySelector('[data-bellepopups-frequency-days-field]') : null;

		if (daysField) {
			daysField.hidden = select.value !== 'days';
		}
	}

	function getField(form, name) {
		return form.querySelector('[name="' + name + '"]');
	}

	function getValue(form, name, fallback) {
		var checked = form.querySelector('[name="' + name + '"]:checked');
		var field = checked || getField(form, name);

		if (!field) {
			return fallback;
		}

		return typeof field.value === 'string' ? field.value : fallback;
	}

	function getOptionLabel(field, fallback) {
		if (field && field.matches && field.matches('[type="radio"]')) {
			return field.getAttribute('data-bellepopups-option-label') || fallback;
		}

		var option = field && field.options ? field.options[field.selectedIndex] : null;

		if (!option) {
			return fallback;
		}

		return option.textContent.trim() || fallback;
	}

	function getSelectLabel(form, name, fallback) {
		return getOptionLabel(form.querySelector('[name="' + name + '"]:checked') || getField(form, name), fallback);
	}

	function normalizeFromList(value, list, fallback) {
		return list.indexOf(value) === -1 ? fallback : value;
	}

	function getCornerRadius(style) {
		var radii = strings.cornerRadii || {};
		var normalized = normalizeFromList(style, cornerClasses, 'soft');

		return radii[normalized] || radii.soft || '';
	}

	function toTypeClass(type) {
		return String(type || 'modal').replace(/_/g, '-');
	}

	function toTypeKey(type) {
		return String(type || 'modal').replace(/-/g, '_');
	}

	function usesImageDerivedFormat(typeClass) {
		return ['top-bar', 'bottom-bar', 'compact-notice'].indexOf(typeClass) === -1;
	}

	function supportsTopLabel(typeClass) {
		return topLabelIncompatibleTypeClasses.indexOf(typeClass) === -1;
	}

	function syncTypeDependentContentControls(form, typeClass) {
		var supported = supportsTopLabel(typeClass);

		form.querySelectorAll('[data-bellepopups-extended-content-control]').forEach(function (control) {
			control.hidden = !supported;
		});
	}

	function limitText(value, limit) {
		return Array.from(String(value || '')).slice(0, limit).join('');
	}

	function normalizeSingleLineText(value, limit) {
		return limitText(String(value || '').replace(/[\r\n\t]+/g, ' ').replace(/\s+/g, ' ').trim(), limit);
	}

	function getImageLayoutRule(type) {
		var typeKey = toTypeKey(type);

		return imageLayoutCompatibility[typeKey] || imageLayoutCompatibility.modal || {
			label: 'Centered popup',
			allowed: imageLayoutClasses.slice(),
			fallbacks: {},
			message: ''
		};
	}

	function isImageLayoutAllowed(type, layout) {
		var rule = getImageLayoutRule(type);
		var allowed = Array.isArray(rule.allowed) ? rule.allowed : imageLayoutClasses;

		return allowed.indexOf(layout) !== -1;
	}

	function getEffectiveImageLayout(type, layout) {
		var rule = getImageLayoutRule(type);
		var normalizedLayout = normalizeFromList(layout, imageLayoutClasses, 'none');
		var fallbacks = rule.fallbacks || {};

		if (isImageLayoutAllowed(type, normalizedLayout)) {
			return normalizedLayout;
		}

		return normalizeFromList(fallbacks[normalizedLayout] || 'none', imageLayoutClasses, 'none');
	}

	function getImageLayoutLabel(form, layout) {
		var field = form.querySelector('[name="image_layout"][value="' + layout + '"]');

		return getOptionLabel(field, layout);
	}

	function getImageLayoutMessage(form, type, layout, effectiveLayout) {
		var rule = getImageLayoutRule(type);
		var typeLabel = rule.label || getSelectLabel(form, 'type', strings.thisFormat || 'this format');
		var layoutLabel = getImageLayoutLabel(form, layout);
		var effectiveLabel = getImageLayoutLabel(form, effectiveLayout);

		if (layout !== effectiveLayout) {
			if (effectiveLayout === 'none') {
				return formatString(
					strings.layoutUnavailable || '%1$s is not available for %2$s. This format does not support images.',
					layoutLabel,
					typeLabel
				);
			}

			return formatString(
				strings.layoutFallback || '%1$s is not available for %2$s. It will be shown as %3$s.',
				layoutLabel,
				typeLabel,
				effectiveLabel.toLowerCase()
			);
		}

		return rule.message || '';
	}

	function setImageLayoutMessage(form, message, emphasize) {
		var target = form.querySelector('[data-bellepopups-image-layout-message]');

		if (!target) {
			return;
		}

		target.textContent = message || '';
		target.classList.toggle('is-emphasized', !!emphasize);

		if (emphasize) {
			window.setTimeout(function () {
				target.classList.remove('is-emphasized');
			}, 900);
		}
	}

	function syncResponsiveImageHelp(form, type) {
		var help = form.querySelector('[data-bellepopups-responsive-image-help]');

		if (!help) {
			return;
		}

		help.hidden = !isImageLayoutAllowed(type, 'side');
	}

	function getImageLayoutMemory(form) {
		try {
			return JSON.parse(form.getAttribute('data-bellepopups-image-layout-memory') || '{}') || {};
		} catch (error) {
			return {};
		}
	}

	function setImageLayoutMemory(form, memory) {
		form.setAttribute('data-bellepopups-image-layout-memory', JSON.stringify(memory || {}));
	}

	function setImageLayoutValue(form, layout) {
		var radio = form.querySelector('[name="image_layout"][value="' + layout + '"]');

		if (radio) {
			radio.checked = true;
		}
	}

	function syncImageLayoutCompatibility(form, options) {
		var type = toTypeKey(getValue(form, 'type', 'modal'));
		var lastType = form.getAttribute('data-bellepopups-last-image-type') || '';
		var memory = getImageLayoutMemory(form);
		var selected = getValue(form, 'image_layout', 'none');
		var attempted = options && options.attempted ? options.attempted : selected;
		var effective;
		var message;

		syncResponsiveImageHelp(form, type);

		if (lastType && lastType !== type) {
			memory[lastType] = selected;

			if (memory[type] && isImageLayoutAllowed(type, memory[type])) {
				selected = memory[type];
				setImageLayoutValue(form, selected);
			}
		}

		effective = getEffectiveImageLayout(type, selected);

		if (selected !== effective) {
			memory[type] = selected;
			setImageLayoutValue(form, effective);
			selected = effective;
		}

		form.setAttribute('data-bellepopups-last-image-type', type);
		setImageLayoutMemory(form, memory);

		form.querySelectorAll('[name="image_layout"]').forEach(function (radio) {
			var layout = radio.value;
			var allowed = isImageLayoutAllowed(type, layout);
			var card = radio.closest('.bellepopups-radio-card');
			var disabledMessage = getImageLayoutMessage(form, type, layout, getEffectiveImageLayout(type, layout));

			radio.setAttribute('aria-disabled', allowed ? 'false' : 'true');
			radio.disabled = !allowed;
			radio.setAttribute('data-bellepopups-disabled-message', disabledMessage);

			if (card) {
				card.classList.toggle('is-disabled', !allowed);
				card.classList.toggle('is-unavailable', !allowed);
				card.setAttribute('aria-disabled', allowed ? 'false' : 'true');
				card.setAttribute('data-bellepopups-disabled-message', disabledMessage);
			}
		});

		message = getImageLayoutMessage(form, type, attempted, getEffectiveImageLayout(type, attempted));
		setImageLayoutMessage(form, message, !!(options && options.emphasize));

		return selected;
	}

	function showUnavailableImageLayoutMessage(form, radio) {
		var message = radio.getAttribute('data-bellepopups-disabled-message') || '';

		setImageLayoutMessage(form, message, true);
	}

	function bindImageLayoutCompatibility(form) {
		var fieldset = form.querySelector('.bellepopups-choice-field--image-layout');

		if (!fieldset || fieldset.getAttribute('data-bellepopups-image-layout-bound') === 'true') {
			return;
		}

		fieldset.addEventListener('click', function (event) {
			var radio = event.target.closest ? event.target.closest('[name="image_layout"]') : null;
			var card = radio ? radio.closest('.bellepopups-radio-card') : (event.target.closest ? event.target.closest('.bellepopups-radio-card--image-layout') : null);

			if (!radio && card) {
				radio = card.querySelector('[name="image_layout"]');
			}

			if (radio && radio.getAttribute('aria-disabled') === 'true') {
				event.preventDefault();
				event.stopPropagation();
				showUnavailableImageLayoutMessage(form, radio);
			}
		}, true);

		fieldset.addEventListener('keydown', function (event) {
			var radio = event.target && event.target.matches && event.target.matches('[name="image_layout"]') ? event.target : null;

			if (radio && radio.getAttribute('aria-disabled') === 'true' && (event.key === ' ' || event.key === 'Enter')) {
				event.preventDefault();
				event.stopPropagation();
				showUnavailableImageLayoutMessage(form, radio);
			}
		}, true);

		fieldset.addEventListener('focusin', function (event) {
			var radio = event.target && event.target.matches && event.target.matches('[name="image_layout"]') ? event.target : null;

			if (radio && radio.getAttribute('aria-disabled') === 'true') {
				showUnavailableImageLayoutMessage(form, radio);
			}
		});

		fieldset.setAttribute('data-bellepopups-image-layout-bound', 'true');
	}

	function syncCampaignFormatField(form) {
		var auto = form.querySelector('[name="campaign_format"][value="auto"]');

		if (auto) {
			auto.value = 'auto';
		}
	}

	function ensurePreservedFieldValue(field, shouldPreserve) {
		var name = field.getAttribute('name') || '';
		var holder = field.closest('[data-bellepopups-button-control]') || field.parentNode;
		var hidden = holder ? holder.querySelector('[data-bellepopups-button-preserve="' + name + '"]') : null;

		if (!name || !holder) {
			return;
		}

		if (!shouldPreserve) {
			if (hidden) {
				hidden.remove();
			}

			field.disabled = false;
			return;
		}

		if (!hidden) {
			hidden = document.createElement('input');
			hidden.type = 'hidden';
			hidden.name = name;
			hidden.setAttribute('data-bellepopups-button-preserve', name);
			holder.appendChild(hidden);
		}

		hidden.value = field.value;
		field.disabled = true;
	}

	function ensurePreservedRadioValue(radios, holder, shouldPreserve) {
		var first = radios.length ? radios[0] : null;
		var name = first ? first.getAttribute('name') || '' : '';
		var checked = null;
		var hidden = name && holder ? holder.querySelector('[data-bellepopups-button-preserve="' + name + '"]') : null;

		if (!name || !holder) {
			return;
		}

		radios.forEach(function (radio) {
			if (radio.checked) {
				checked = radio;
			}
			radio.disabled = shouldPreserve;
		});

		if (!shouldPreserve) {
			if (hidden) {
				hidden.remove();
			}
			return;
		}

		if (!hidden) {
			hidden = document.createElement('input');
			hidden.type = 'hidden';
			hidden.name = name;
			hidden.setAttribute('data-bellepopups-button-preserve', name);
			holder.appendChild(hidden);
		}

		hidden.value = checked ? checked.value : '';
	}

	function syncButtonEnabledState(form) {
		var toggle = form.querySelector('[data-bellepopups-button-enabled]');
		var enabled = !toggle || toggle.checked;
		var options = form.querySelector('[data-bellepopups-button-options]');
		var messages = form.querySelectorAll('[data-bellepopups-button-disabled-message]');
		var controls = form.querySelectorAll('[data-bellepopups-button-control]');
		var fields = form.querySelectorAll('[data-bellepopups-button-field]');
		var suggestions = form.querySelectorAll('[data-bellepopups-cta-suggestion]');
		var radios = options ? options.querySelectorAll('input[type="radio"][name="button_radius"]') : [];

		if (options && options.dataset.bellepopupsButtonLockBound !== 'true') {
			options.addEventListener('click', function (event) {
				if (event.target.closest('[data-bellepopups-button-enabled-control]')) {
					return;
				}

				if (options.classList.contains('is-disabled')) {
					event.preventDefault();
					event.stopPropagation();
				}
			}, true);

			options.addEventListener('keydown', function (event) {
				if (event.target.closest('[data-bellepopups-button-enabled-control]')) {
					return;
				}

				if (options.classList.contains('is-disabled')) {
					event.preventDefault();
					event.stopPropagation();
				}
			}, true);

			options.dataset.bellepopupsButtonLockBound = 'true';
		}

		if (options) {
			options.classList.toggle('is-disabled', !enabled);
			options.removeAttribute('aria-disabled');
			options.querySelectorAll('.bellepopups-radio-card').forEach(function (card) {
				card.classList.toggle('is-disabled', !enabled);
				card.setAttribute('aria-disabled', enabled ? 'false' : 'true');
			});
		}

		ensurePreservedRadioValue(radios, options, !enabled);

		radios.forEach(function (radio) {
			radio.setAttribute('aria-disabled', enabled ? 'false' : 'true');

			if (enabled) {
				radio.removeAttribute('tabindex');
			} else {
				radio.setAttribute('tabindex', '-1');
			}
		});

		controls.forEach(function (control) {
			control.classList.toggle('is-disabled', !enabled);

			if (enabled) {
				control.removeAttribute('aria-disabled');
			} else {
				control.setAttribute('aria-disabled', 'true');
			}

			control.querySelectorAll('[data-bellepopups-color-picker], [data-bellepopups-color-preset]').forEach(function (colorControl) {
				colorControl.disabled = !enabled;
			});
		});

		fields.forEach(function (field) {
			ensurePreservedFieldValue(field, !enabled);
			field.setAttribute('aria-disabled', enabled ? 'false' : 'true');
		});

		suggestions.forEach(function (button) {
			button.disabled = !enabled;
			button.setAttribute('aria-disabled', enabled ? 'false' : 'true');
		});

		messages.forEach(function (message) {
			message.hidden = enabled;
		});

	}

	function normalizeHex(value, fallback) {
		var color = String(value || '').trim();
		var match = color.match(/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i);

		if (!match) {
			return fallback;
		}

		color = match[1];
		if (color.length === 3) {
			color = color.split('').map(function (channel) { return channel + channel; }).join('');
		}

		return '#' + color;
	}

	function deriveHoverColor(value) {
		var color = normalizeHex(value, '#d0963f');
		var factor = parseFloat(strings.interactiveColorFactor || '0.84');
		var channels = [1, 3, 5].map(function (offset) {
			return Math.round(parseInt(color.slice(offset, offset + 2), 16) * (isFinite(factor) ? factor : 0.84));
		});

		return '#' + channels.map(function (channel) {
			return channel.toString(16).padStart(2, '0');
		}).join('');
	}

	function getColorTokens(state) {
		return {
			'--bellepopups-token-surface': state.bgColor,
			'--bellepopups-token-title': state.titleColor,
			'--bellepopups-token-body': state.textColor,
			'--bellepopups-token-close': state.closeColor,
			'--bellepopups-token-overlay': state.image.overlayColor,
			'--bellepopups-token-button-bg': state.accentColor,
			'--bellepopups-token-button-text': state.buttonTextColor,
			'--bellepopups-token-button-hover-bg': state.accentHoverColor,
			'--bellepopups-token-button-hover-text': state.buttonTextColor,
			'--bellepopups-token-focus-ring': state.accentColor,
			'--bellepopups-token-border': '#dedede'
		};
	}

	function bindColorControls(form) {
		form.querySelectorAll('[data-bellepopups-color-control]').forEach(function (control) {
			var textInput = control.querySelector('[data-bellepopups-color-text]');
			var picker = control.querySelector('[data-bellepopups-color-picker]');
			var error = control.querySelector('[data-bellepopups-color-error]');

			if (!textInput || !picker) {
				return;
			}

			function syncFromText(canonicalize) {
				if (canonicalize) {
					var canonical = normalizeHex(textInput.value, '');
					if (canonical) {
						textInput.value = canonical.toUpperCase();
					}
				}
				var valid = /^#[0-9a-f]{6}$/i.test(textInput.value.trim());

				textInput.setAttribute('aria-invalid', valid ? 'false' : 'true');
				if (error) {
					error.hidden = valid;
				}
				if (valid) {
					picker.value = textInput.value.trim().toLowerCase();
				}
			}

			function updateCanonicalValue(value) {
				textInput.value = normalizeHex(value, textInput.value).toUpperCase();
				textInput.dispatchEvent(new Event('input', { bubbles: true }));
			}

			textInput.addEventListener('input', function () { syncFromText(false); });
			textInput.addEventListener('change', function () { syncFromText(true); });
			textInput.addEventListener('paste', function () {
				window.setTimeout(function () {
					syncFromText(true);
					textInput.dispatchEvent(new Event('input', { bubbles: true }));
				}, 0);
			});
			picker.addEventListener('input', function () {
				updateCanonicalValue(picker.value);
			});
			control.querySelectorAll('[data-bellepopups-color-preset]').forEach(function (preset) {
				preset.addEventListener('click', function () {
					updateCanonicalValue(preset.value);
				});
			});
			syncFromText(true);
		});
	}

	function normalizePercent(value, fallback) {
		var parsed = parseInt(value, 10);

		if (!isFinite(parsed)) {
			return fallback;
		}

		return Math.max(0, Math.min(100, parsed));
	}

	function positionToPercent(position) {
		if (position === 'left') {
			return 0;
		}

		if (position === 'right') {
			return 100;
		}

		return 50;
	}

	function percentToPosition(value) {
		var percent = normalizePercent(value, 50);

		if (percent <= 25) {
			return 'left';
		}

		if (percent >= 75) {
			return 'right';
		}

		return 'center';
	}

	function normalizeImagePositionX(value, legacyPosition) {
		var raw = String(value === undefined || value === null ? '' : value).trim();

		if (raw !== '' && /^-?\d+$/.test(raw)) {
			return normalizePercent(raw, 50);
		}

		return positionToPercent(normalizeFromList(legacyPosition || 'center', imagePositionClasses, 'center'));
	}

	function normalizeButtonRadius(value) {
		var radius = String(value || 'soft').trim();

		if (radius === 'rounded' || radius === '11' || radius === '11px') {
			return 'soft';
		}

		return normalizeFromList(radius, buttonRadiusClasses, 'soft');
	}

	function syncImageHorizontalPosition(form) {
		var range = form.querySelector('[data-bellepopups-image-position-x]');
		var output = form.querySelector('[data-bellepopups-image-position-x-value]');
		var value;
		var text;

		if (!range) {
			return 50;
		}

		value = normalizeImagePositionX(range.value, getValue(form, 'image_position', 'center'));
		text = value + ' %';
		range.value = String(value);
		range.setAttribute('aria-valuenow', String(value));
		range.setAttribute('aria-valuetext', text);

		if (output) {
			output.textContent = text;
		}

		return value;
	}

	function syncImageVerticalPosition(form) {
		var range = form.querySelector('[data-bellepopups-image-position-y]');
		var output = form.querySelector('[data-bellepopups-image-position-y-value]');
		var value;
		var text;

		if (!range) {
			return 50;
		}

		value = normalizePercent(range.value, 50);
		text = value + ' %';
		range.value = String(value);
		range.setAttribute('aria-valuenow', String(value));
		range.setAttribute('aria-valuetext', text);

		if (output) {
			output.textContent = text;
		}

		return value;
	}

	function normalizeBoundedInteger(value, fallback, minimum, maximum) {
		var parsed = parseInt(value, 10);

		if (!Number.isFinite(parsed)) {
			parsed = fallback;
		}

		return Math.max(minimum, Math.min(maximum, parsed));
	}

	function normalizeHighlightSize(value) {
		var parsed = parseInt(value, 10);
		var sizes = [64, 88, 112];

		if (!Number.isFinite(parsed)) {
			return 88;
		}

		return sizes.reduce(function (closest, candidate) {
			return Math.abs(candidate - parsed) < Math.abs(closest - parsed) ? candidate : closest;
		}, 88);
	}

	function getHighlightSizeValues(value) {
		var normalized = normalizeHighlightSize(value);
		var values = {
			64: { desktop: 64, tablet: 52, mobile: 42 },
			88: { desktop: 88, tablet: 70, mobile: 56 },
			112: { desktop: 112, tablet: 88, mobile: 68 }
		};

		return values[normalized];
	}

	function normalizeHighlightWeight(value) {
		return normalizeFromList(value, ['regular', 'semibold', 'bold'], 'bold');
	}

	function getHighlightWeightValue(value) {
		return { regular: 500, semibold: 700, bold: 850 }[normalizeHighlightWeight(value)];
	}

	function syncFramingRange(range, output, fallback, minimum, maximum) {
		var value = normalizeBoundedInteger(range ? range.value : fallback, fallback, minimum, maximum);
		var text = value + ' %';

		if (range) {
			range.value = String(value);
			range.setAttribute('aria-valuenow', String(value));
			range.setAttribute('aria-valuetext', text);
		}

		if (output) {
			output.textContent = text;
		}

		return value;
	}

	function mobileFramingIsCustom(form, key) {
		var flag = form.querySelector('[data-bellepopups-mobile-image-custom="' + key + '"]');

		return Boolean(flag && flag.value === '1');
	}

	function setMobileFramingCustom(form, key, customized) {
		var flag = form.querySelector('[data-bellepopups-mobile-image-custom="' + key + '"]');

		if (flag) {
			flag.value = customized ? '1' : '0';
		}
	}

	function updateMobileFramingStatus(form, customized) {
		var status = form.querySelector('[data-bellepopups-mobile-framing-status]');

		if (!status) {
			return;
		}

		status.textContent = customized ? status.getAttribute('data-custom-text') || '' : status.getAttribute('data-inherited-text') || '';
		status.classList.toggle('is-customized', customized);
	}

	function resolveImageFraming(form, desktopPositionX, desktopPositionY) {
		var frameSizeRange = form.querySelector('[data-bellepopups-image-frame-size]');
		var mobileHeightRange = form.querySelector('[data-bellepopups-mobile-image-height]');
		var mobilePositionXRange = form.querySelector('[data-bellepopups-mobile-image-position-x]');
		var mobilePositionYRange = form.querySelector('[data-bellepopups-mobile-image-position-y]');
		var heightCustomized = mobileFramingIsCustom(form, 'height');
		var positionXCustomized = mobileFramingIsCustom(form, 'position-x');
		var positionYCustomized = mobileFramingIsCustom(form, 'position-y');
		var frameSize = syncFramingRange(frameSizeRange, form.querySelector('[data-bellepopups-image-frame-size-value]'), defaultImageFrameSize, 30, 55);
		var mobileHeight = syncFramingRange(mobileHeightRange, form.querySelector('[data-bellepopups-mobile-image-height-value]'), defaultMobileImageHeight, 38, 60);
		var mobilePositionX;
		var mobilePositionY;

		if (!positionXCustomized && mobilePositionXRange) {
			mobilePositionXRange.value = String(desktopPositionX);
		}

		if (!positionYCustomized && mobilePositionYRange) {
			mobilePositionYRange.value = String(desktopPositionY);
		}

		mobilePositionX = syncFramingRange(mobilePositionXRange, form.querySelector('[data-bellepopups-mobile-image-position-x-value]'), desktopPositionX, 0, 100);
		mobilePositionY = syncFramingRange(mobilePositionYRange, form.querySelector('[data-bellepopups-mobile-image-position-y-value]'), desktopPositionY, 0, 100);
		updateMobileFramingStatus(form, heightCustomized || positionXCustomized || positionYCustomized);

		return {
			frameSize: frameSize,
			mobileHeight: mobileHeight,
			mobileHeightCss: heightCustomized ? 'clamp(120px, ' + mobileHeight + 'cqi, 260px)' : '160px',
			mobilePositionX: positionXCustomized ? mobilePositionX : desktopPositionX,
			mobilePositionY: positionYCustomized ? mobilePositionY : desktopPositionY,
			heightCustomized: heightCustomized,
			positionXCustomized: positionXCustomized,
			positionYCustomized: positionYCustomized
		};
	}

	function syncImageOverlayValue(form) {
		var range = form.querySelector('[data-bellepopups-image-overlay]');
		var output = form.querySelector('[data-bellepopups-image-overlay-value]');
		var value;
		var text;

		if (!range) {
			return 25;
		}

		value = Math.max(0, Math.min(80, parseInt(range.value, 10) || 0));
		text = value + ' %';
		range.value = String(value);
		range.setAttribute('aria-valuenow', String(value));
		range.setAttribute('aria-valuetext', text);

		if (output) {
			output.textContent = text;
		}

		return value;
	}

	function syncImageDependentControls(form, imageLayout, hasImage) {
		var enabled = !!hasImage && imageLayout === 'background';
		var controls = form.querySelector('[data-bellepopups-background-image-controls]');

		if (controls) {
			controls.hidden = !enabled;
		}

		form.querySelectorAll('[data-bellepopups-image-dependent-control]').forEach(function (control) {
			var input = control.querySelector('[data-bellepopups-image-dependent-input]');
			var message = control.querySelector('[data-bellepopups-image-dependent-message]');

			control.classList.toggle('is-disabled', !enabled);
			control.setAttribute('aria-disabled', enabled ? 'false' : 'true');

			if (input) {
				input.setAttribute('data-bellepopups-disabled-value', input.value);

				if (enabled) {
					input.removeAttribute('aria-disabled');
					input.removeAttribute('tabindex');
				} else {
					input.setAttribute('aria-disabled', 'true');
					input.setAttribute('tabindex', '-1');
				}
			}

			if (message) {
				message.hidden = enabled;
			}

			control.querySelectorAll('[data-bellepopups-color-picker], [data-bellepopups-color-preset]').forEach(function (colorControl) {
				colorControl.disabled = !enabled;
			});
		});

		return enabled;
	}

	function syncSideImageSizeControl(form, imageLayout, hasImage) {
		var control = form.querySelector('[data-bellepopups-side-image-size-control]');

		if (control) {
			control.hidden = !hasImage || imageLayout !== 'side';
		}
	}

	function syncImageFramingAvailability(form, imageLayout, hasImage) {
		var framing = form.querySelector('[data-bellepopups-image-framing]');
		var tabs;
		var mobileTab;
		var desktopTab;
		var mobilePanel;
		var desktopPanel;
		var mobileAvailable = !!hasImage && imageLayout === 'side';

		if (!framing) {
			return;
		}

		framing.hidden = !hasImage;
		tabs = framing.querySelector('[data-bellepopups-image-framing-tabs]');
		mobileTab = framing.querySelector('[data-bellepopups-image-framing-tab="mobile"]');
		desktopTab = framing.querySelector('[data-bellepopups-image-framing-tab="desktop"]');
		mobilePanel = framing.querySelector('[data-bellepopups-image-framing-panel="mobile"]');
		desktopPanel = framing.querySelector('[data-bellepopups-image-framing-panel="desktop"]');

		if (tabs) {
			tabs.hidden = !mobileAvailable;
		}

		if (mobileTab) {
			mobileTab.hidden = !mobileAvailable;
			mobileTab.disabled = !mobileAvailable;
			mobileTab.setAttribute('aria-disabled', mobileAvailable ? 'false' : 'true');
		}

		if (!mobileAvailable && mobilePanel && !mobilePanel.hidden) {
			mobilePanel.hidden = true;
			if (desktopPanel) {
				desktopPanel.hidden = false;
			}
			if (desktopTab) {
				desktopTab.classList.add('is-active');
				desktopTab.setAttribute('aria-selected', 'true');
				desktopTab.setAttribute('tabindex', '0');
			}
			if (mobileTab) {
				mobileTab.classList.remove('is-active');
				mobileTab.setAttribute('aria-selected', 'false');
				mobileTab.setAttribute('tabindex', '-1');
			}
		}
	}

	function bindImageDependentControls(form) {
		if (form.getAttribute('data-bellepopups-image-dependent-bound') === 'true') {
			return;
		}

		form.addEventListener('pointerdown', function (event) {
			var input = event.target && event.target.closest ? event.target.closest('[data-bellepopups-image-dependent-input]') : null;

			if (input && input.getAttribute('aria-disabled') === 'true') {
				event.preventDefault();
				event.stopPropagation();
			}
		}, true);

		form.addEventListener('click', function (event) {
			var input = event.target && event.target.closest ? event.target.closest('[data-bellepopups-image-dependent-input]') : null;

			if (input && input.getAttribute('aria-disabled') === 'true') {
				event.preventDefault();
				event.stopPropagation();
			}
		}, true);

		form.addEventListener('keydown', function (event) {
			var input = event.target && event.target.matches && event.target.matches('[data-bellepopups-image-dependent-input]') ? event.target : null;

			if (input && input.getAttribute('aria-disabled') === 'true') {
				event.preventDefault();
				event.stopPropagation();
			}
		}, true);

		form.addEventListener('input', function (event) {
			var input = event.target && event.target.matches && event.target.matches('[data-bellepopups-image-dependent-input]') ? event.target : null;

			if (input && input.getAttribute('aria-disabled') === 'true') {
				input.value = input.getAttribute('data-bellepopups-disabled-value') || input.defaultValue || input.value;
			}
		}, true);

		form.setAttribute('data-bellepopups-image-dependent-bound', 'true');
	}

	function getImageState(form) {
		var imageId = getValue(form, 'image_id', '0');
		var picker = form.querySelector('[data-bellepopups-image-picker]');
		var positionX = syncImageHorizontalPosition(form);
		var positionY = syncImageVerticalPosition(form);
		var overlay = syncImageOverlayValue(form);
		var framing = resolveImageFraming(form, positionX, positionY);

		return {
			id: parseInt(imageId, 10) || 0,
			url: picker ? picker.getAttribute('data-bellepopups-image-url') || '' : '',
			thumb: picker ? picker.getAttribute('data-bellepopups-image-thumb') || '' : '',
			alt: picker ? picker.getAttribute('data-bellepopups-image-alt') || '' : '',
			layout: normalizeFromList(getValue(form, 'image_layout', 'none'), imageLayoutClasses, 'none'),
			position: percentToPosition(positionX),
			positionX: positionX,
			positionY: positionY,
			framing: framing,
			overlay: overlay,
			overlayColor: normalizeHex(getValue(form, 'image_overlay_color', '#101010'), '#101010')
		};
	}

	function getTriggerLabel(form, trigger) {
		var label = getSelectLabel(form, 'trigger_type', strings.onPageLoad || 'On page load');
		var delay = getValue(form, 'delay_seconds', '').trim();
		var scroll = getValue(form, 'scroll_percent', '').trim();

		if (trigger === 'after_delay' && delay) {
			return formatString(strings.afterSeconds || 'After %s seconds', delay);
		}

		if (trigger === 'on_scroll' && scroll) {
			return formatString(strings.onScrollAt || 'On scroll at %s%%', scroll);
		}

		return label;
	}

	function getFallbackButtonText(fallback) {
		return fallback || strings.learnMore || 'Learn more';
	}

	function getRenderableButtonUrl(value) {
		var parsed;

		if (!value) {
			return '';
		}

		try {
			parsed = new URL(value);
		} catch (error) {
			return '';
		}

		if ((parsed.protocol !== 'http:' && parsed.protocol !== 'https:') || !parsed.hostname || parsed.username || parsed.password) {
			return '';
		}

		if (parsed.port && ['80', '443', '8080'].indexOf(parsed.port) === -1) {
			return '';
		}

		return parsed.href;
	}

	function getButtonSummary(state) {
		if (!state.hasButton) {
			return strings.noButton || 'No button';
		}

		return state.buttonRadiusLabel + ' · ' + state.buttonText;
	}

	function getScheduleSummary(form) {
		var start = form.querySelector('#bellepopups-start-date');
		var end = form.querySelector('#bellepopups-end-date');
		var startValue = start ? start.value.trim() : '';
		var endValue = end ? end.value.trim() : '';

		if (!startValue && !endValue) {
			return strings.fromNowNoEndDate || 'From now, no end date';
		}

		if (startValue && endValue) {
			return formatString(strings.fromTo || 'From %1$s to %2$s', startValue, endValue);
		}

		if (startValue) {
			return formatString(strings.fromDate || 'Starting %s', startValue);
		}

		return formatString(strings.untilDate || 'Until %s', endValue);
	}

	function getFrequencySummary(form, state) {
		var type = getValue(form, 'frequency_type', 'always');
		var days = parseInt(getValue(form, 'frequency_days', '7'), 10);

		if (type !== 'days') {
			return state.frequencyLabel;
		}

		if (!isFinite(days) || days < 1 || days > 365) {
			days = 7;
		}

		return days === 1 ?
			formatString(strings.doNotShowForDay || 'Do not show again for %d day', String(days)) :
			formatString(strings.doNotShowForDays || 'Do not show again for %d days', String(days));
	}

	function getLocationSummary(form, fallback) {
		var scope = getValue(form, 'display_scope', 'sitewide');
		var picker = form.querySelector('[data-bellepopups-location-picker]');
		var ids = picker ? getLocationConfirmedIds(picker) : [];
		var labels = [];
		var remaining;
		var summary;

		if (scope !== 'specific_pages') {
			return fallback;
		}

		if (!ids.length) {
			return fallback;
		}

		if (picker) {
			Array.prototype.slice.call(picker.querySelectorAll('[data-bellepopups-location-selected] .bellepopups-location-picker__chip')).some(function (chip) {
				var text = chip.textContent.trim();

				if (text) {
					labels.push(text);
				}

				return labels.length >= 3;
			});
		}

		if (!labels.length) {
			summary = ids.length === 1 ?
				strings.selectedLocation || '1 selected location' :
				formatString(strings.selectedLocations || '%d selected locations', String(ids.length));
		} else {
			summary = labels.join(', ');
			remaining = ids.length - labels.length;

			if (remaining > 0) {
				summary += ', ' + formatString(strings.andMore || 'and %d more', String(remaining));
			}
		}

		return summary;
	}

	function getFormState(form) {
		var buttonText = getValue(form, 'button_text', '').trim();
		var visualButtonText = buttonText || getFallbackButtonText(strings.bookAppointment || 'Book appointment');
		var buttonUrl = getRenderableButtonUrl(getValue(form, 'button_url', '').trim());
		var buttonEnabled = getValue(form, 'button_enabled', '0') === '1';
		var message = getValue(form, 'message', '').trim();
		var type = getValue(form, 'type', 'modal');
		var status = getValue(form, 'status', 'draft');
		var trigger = getValue(form, 'trigger_type', 'on_load');
		var typeClass = normalizeFromList(toTypeClass(type), typeClasses, 'modal');
		var imageLayout = syncImageLayoutCompatibility(form);
		var image = getImageState(form);

		image.layout = getEffectiveImageLayout(type, imageLayout);

		if (image.layout !== 'background') {
			image.overlay = 0;
		}

		var hasImage = image.id > 0 && image.url && image.layout !== 'none';
		var format = 'auto';

		syncTypeDependentContentControls(form, typeClass);
		syncSideImageSizeControl(form, image.layout, hasImage);
		syncImageDependentControls(form, image.layout, hasImage);
		syncImageFramingAvailability(form, image.layout, hasImage);

		if (hasImage && usesImageDerivedFormat(typeClass) && image.layout === 'side') {
			format = 'horizontal';
		} else if (hasImage && usesImageDerivedFormat(typeClass) && image.layout === 'top') {
			format = 'vertical';
		}

		var topLabel = normalizeSingleLineText(getValue(form, 'top_label', ''), 40);
		var highlightText = normalizeSingleLineText(getValue(form, 'highlight_text', ''), 6);
		var accentColor = normalizeHex(getValue(form, 'accent_color', '#d0963f'), '#d0963f');
		var highlightColor = normalizeHex(getValue(form, 'highlight_color', accentColor), accentColor);

		return {
			type: type,
			typeClass: typeClass,
			typeLabel: getSelectLabel(form, 'type', 'Centered popup'),
			status: status,
			statusLabel: getSelectLabel(form, 'status', 'Draft'),
			message: message || strings.defaultPreviewMessage || 'Message for your clients',
			topLabel: topLabel,
			showTopLabel: !!topLabel && supportsTopLabel(typeClass),
			highlightText: highlightText,
			highlightSize: getHighlightSizeValues(getValue(form, 'highlight_size', '88')),
			highlightWeight: getHighlightWeightValue(getValue(form, 'highlight_weight', 'bold')),
			highlightColor: highlightColor,
			showHighlight: !!highlightText && supportsTopLabel(typeClass),
			buttonText: visualButtonText,
			buttonUrl: buttonUrl,
			hasButton: buttonEnabled && !!buttonText && !!buttonUrl,
			trustText: getValue(form, 'trust_text', '').trim(),
			bgColor: normalizeHex(getValue(form, 'bg_color', '#ffffff'), '#ffffff'),
			titleColor: normalizeHex(getValue(form, 'title_color', getValue(form, 'text_color', '#101010')), '#101010'),
			textColor: normalizeHex(getValue(form, 'text_color', '#101010'), '#101010'),
			accentColor: accentColor,
			accentHoverColor: deriveHoverColor(accentColor),
			buttonTextColor: normalizeHex(getValue(form, 'button_text_color', '#101010'), '#101010'),
			closeColor: normalizeHex(getValue(form, 'close_color', '#101010'), '#101010'),
			cornerStyle: normalizeFromList(getValue(form, 'corner_style', 'soft'), cornerClasses, 'soft'),
			format: format,
			formatLabel: getSelectLabel(form, 'campaign_format', strings.automatic || 'Automatic'),
			buttonRadius: normalizeButtonRadius(getValue(form, 'button_radius', 'soft')),
			buttonRadiusLabel: getSelectLabel(form, 'button_radius', strings.button || 'Button'),
			stylePreset: normalizeFromList(getValue(form, 'style_preset', 'legacy'), stylePresetClasses, 'legacy'),
			typographyPreset: normalizeFromList(getValue(form, 'typography_preset', 'legacy'), typographyPresetClasses, 'legacy'),
			animation: normalizeFromList(getValue(form, 'animation', 'legacy'), animationClasses, 'legacy'),
			textAlignment: normalizeFromList(getValue(form, 'text_alignment', 'left'), textAlignmentClasses, 'left'),
			image: image,
			imageLabel: getSelectLabel(form, 'image_layout', strings.noImage || 'No image'),
			hasImage: hasImage,
			displayLabel: getSelectLabel(form, 'display_scope', 'Whole website'),
			triggerLabel: getTriggerLabel(form, trigger),
			frequencyLabel: getSelectLabel(form, 'frequency_type', strings.everyPageLoad || 'Every time the page loads'),
			deviceLabel: getSelectLabel(form, 'device_scope', 'All devices')
		};
	}

	function setVariantClasses(element, baseClass, state) {
		typeClasses.forEach(function (typeClass) {
			element.classList.remove(baseClass + '--' + typeClass);
		});
		cornerClasses.forEach(function (cornerClass) {
			element.classList.remove(baseClass + '--corners-' + cornerClass);
		});
		formatClasses.forEach(function (formatClass) {
			element.classList.remove(baseClass + '--format-' + formatClass);
		});
		buttonRadiusClasses.forEach(function (radiusClass) {
			element.classList.remove(baseClass + '--button-' + radiusClass);
		});
		stylePresetClasses.forEach(function (presetClass) {
			element.classList.remove(baseClass + '--style-' + presetClass);
		});
		['legacy', 'compact', 'balanced', 'spacious'].forEach(function (presetClass) {
			element.classList.remove(baseClass + '--spacing-' + presetClass);
		});
		typographyPresetClasses.forEach(function (presetClass) {
			element.classList.remove(baseClass + '--typography-' + presetClass);
		});
		animationClasses.forEach(function (animationClass) {
			element.classList.remove(baseClass + '--animation-' + animationClass);
		});
		textAlignmentClasses.forEach(function (alignmentClass) {
			element.classList.remove(baseClass + '--align-' + alignmentClass);
		});
		element.classList.remove(baseClass + '--button-rounded');
		imageLayoutClasses.forEach(function (layoutClass) {
			element.classList.remove(baseClass + '--image-' + layoutClass);
		});
		imagePositionClasses.forEach(function (positionClass) {
			element.classList.remove(baseClass + '--image-position-' + positionClass);
		});

		element.classList.toggle(baseClass + '--has-image', state.hasImage);
		element.classList.add(baseClass + '--' + state.typeClass);
		element.classList.add(baseClass + '--corners-' + state.cornerStyle);
		element.classList.add(baseClass + '--format-' + state.format);
		element.classList.add(baseClass + '--button-' + state.buttonRadius);
		element.classList.add(baseClass + '--style-' + state.stylePreset);
		element.classList.add(baseClass + '--typography-' + state.typographyPreset);
		element.classList.add(baseClass + '--animation-' + state.animation);
		element.classList.add(baseClass + '--align-' + state.textAlignment);
		element.classList.add(baseClass + '--image-' + state.image.layout);
	}

	function setPreviewVars(element, state) {
		element.style.setProperty('--bellepopups-preview-bg', state.bgColor);
		element.style.setProperty('--bellepopups-preview-title', state.titleColor);
		element.style.setProperty('--bellepopups-preview-text', state.textColor);
		element.style.setProperty('--bellepopups-preview-accent', state.accentColor);
		element.style.setProperty('--bellepopups-preview-accent-hover', state.accentHoverColor);
		element.style.setProperty('--bellepopups-preview-button-text', state.buttonTextColor);
		element.style.setProperty('--bellepopups-preview-close-color', state.closeColor);
		element.style.setProperty('--bellepopups-preview-image', state.hasImage ? 'url("' + state.image.url + '")' : 'none');
		element.style.setProperty('--bellepopups-preview-overlay-color', state.image.overlayColor);
		element.style.setProperty('--bellepopups-preview-overlay-opacity', String(state.image.overlay / 100));
		element.style.setProperty('--bellepopups-preview-image-position-x', state.image.positionX + '%');
		element.style.setProperty('--bellepopups-preview-image-position-y', state.image.positionY + '%');
		element.style.setProperty('--bellepopups-preview-image-frame-size', state.image.framing.frameSize + '%');
		element.style.setProperty('--bellepopups-preview-mobile-image-height', state.image.framing.mobileHeightCss);
		element.style.setProperty('--bellepopups-preview-mobile-image-position-x', state.image.framing.mobilePositionX + '%');
		element.style.setProperty('--bellepopups-preview-mobile-image-position-y', state.image.framing.mobilePositionY + '%');
		element.style.setProperty('--bellepopups-preview-highlight-size', state.highlightSize.desktop + 'px');
		element.style.setProperty('--bellepopups-preview-highlight-size-tablet', state.highlightSize.tablet + 'px');
		element.style.setProperty('--bellepopups-preview-highlight-size-mobile', state.highlightSize.mobile + 'px');
		element.style.setProperty('--bellepopups-preview-highlight-weight', String(state.highlightWeight));
		element.style.setProperty('--bellepopups-preview-highlight-color', state.highlightColor);

		var cornerRadius = getCornerRadius(state.cornerStyle);

		if (cornerRadius) {
			element.style.setProperty('--bellepopups-preview-border-radius', cornerRadius);
		} else {
			element.style.removeProperty('--bellepopups-preview-border-radius');
		}
	}

	function decodeCanonicalMarkup(value) {
		var binary;
		var bytes;

		if (!value) {
			return '';
		}

		try {
			binary = window.atob(value);
			bytes = Uint8Array.from(binary, function (character) {
				return character.charCodeAt(0);
			});

			if (window.TextDecoder) {
				return new window.TextDecoder('utf-8').decode(bytes);
			}

			return decodeURIComponent(Array.prototype.map.call(bytes, function (byte) {
				return '%' + byte.toString(16).padStart(2, '0');
			}).join(''));
		} catch (error) {
			return '';
		}
	}

	function initializeCanonicalPreviewFrame(frame) {
		var doc;
		var stylesheet;
		var canonicalMarkup;

		if (!frame) {
			return Boolean(frame);
		}

		doc = frame.contentDocument;

		if (!doc) {
			return false;
		}

		if (
			frame.getAttribute('data-bellepopups-preview-ready') === 'true' &&
			doc.querySelector('[data-bellepopups-canonical-campaign]')
		) {
			return true;
		}

		canonicalMarkup = decodeCanonicalMarkup(frame.getAttribute('data-bellepopups-canonical-markup'));

		if (!canonicalMarkup) {
			return false;
		}

		doc.open();
		doc.write([
			'<!doctype html><html class="bellepopups-editor-preview-document"><head><meta charset="utf-8">',
			'<meta name="viewport" content="width=device-width, initial-scale=1">',
			'</head><body class="bellepopups-editor-preview-body">',
			'<main class="bellepopups-editor-preview-page" aria-hidden="true">',
			'<span></span><span></span><span></span>',
			'</main>',
			canonicalMarkup,
			'</body></html>'
		].join(''));
		doc.close();

		stylesheet = doc.createElement('link');
		stylesheet.rel = 'stylesheet';
		stylesheet.href = frame.getAttribute('data-bellepopups-frontend-css') || '';
		stylesheet.addEventListener('load', function () {
			layoutCanonicalPreviewFrame(frame);
		});
		doc.head.appendChild(stylesheet);

		doc.querySelector('.bellepopups-campaign__close').setAttribute(
			'aria-label',
			frame.getAttribute('data-bellepopups-close-label') || 'Close campaign'
		);
		doc.addEventListener('click', function (event) {
			var root;

			if (frame.bellepopupsPreviewMode !== 'functional') {
				event.preventDefault();
				event.stopImmediatePropagation();
				return;
			}

			if (event.target.closest && event.target.closest('.bellepopups-campaign__close')) {
				event.preventDefault();
				event.stopImmediatePropagation();
				root = frame.closest('[data-bellepopups-test-preview]');
				resetPreviewRoot(root);
			}
		}, true);
		doc.addEventListener('keydown', function (event) {
			var root;

			if (frame.bellepopupsPreviewMode === 'functional' && event.key === 'Escape') {
				event.preventDefault();
				root = frame.closest('[data-bellepopups-test-preview]');
				resetPreviewRoot(root);
			}
		});
		frame.setAttribute('data-bellepopups-preview-ready', 'true');
		setCanonicalPreviewMode(frame, 'representational');

		return true;
	}

	function setCanonicalPreviewMode(frame, mode) {
		var doc;
		var campaign;
		var button;
		var close;
		var isFunctional;

		if (!frame || !frame.contentDocument) {
			return;
		}

		doc = frame.contentDocument;
		campaign = doc.querySelector('[data-bellepopups-canonical-campaign]');
		button = doc.querySelector('[data-bellepopups-canonical-button]');
		close = doc.querySelector('.bellepopups-campaign__close');
		isFunctional = mode === 'functional';
		frame.bellepopupsPreviewMode = isFunctional ? 'functional' : 'representational';
		frame.setAttribute('data-bellepopups-preview-mode', frame.bellepopupsPreviewMode);
		frame.setAttribute('tabindex', isFunctional ? '0' : '-1');
		frame.setAttribute('aria-hidden', isFunctional ? 'false' : 'true');
		doc.body.setAttribute('data-bellepopups-preview-mode', frame.bellepopupsPreviewMode);

		if (campaign) {
			campaign.toggleAttribute('inert', !isFunctional);
			campaign.setAttribute('aria-hidden', isFunctional ? 'false' : 'true');

			if (!isFunctional) {
				campaign.removeAttribute('role');
				campaign.removeAttribute('aria-modal');
			}
		}

		if (button) {
			var previewHref = button.getAttribute('data-bellepopups-preview-href') || '';
			var buttonIsFunctional = isFunctional && !button.hidden && !!previewHref;

			button.setAttribute('tabindex', buttonIsFunctional ? '0' : '-1');
			button.setAttribute('aria-hidden', buttonIsFunctional ? 'false' : 'true');

			if (buttonIsFunctional) {
				button.setAttribute('href', previewHref);
			} else {
				button.removeAttribute('href');
			}
		}

		if (close) {
			close.setAttribute('tabindex', isFunctional ? '0' : '-1');
			close.setAttribute('aria-hidden', isFunctional ? 'false' : 'true');
		}
	}

	function getCanonicalPreviewFrame(form) {
		var preview;
		var frame;
		var home;

		if (!form) {
			return null;
		}

		if (form.bellepopupsCanonicalPreviewFrame) {
			return form.bellepopupsCanonicalPreviewFrame;
		}

		preview = form.querySelector('[data-bellepopups-live-preview]');
		frame = preview ? preview.querySelector('[data-bellepopups-preview-frame]') : null;
		home = preview ? preview.querySelector('[data-bellepopups-preview-home]') : null;

		if (!frame || !home) {
			return null;
		}

		frame.bellepopupsPreviewHome = home;
		frame.bellepopupsPreviewForm = form;
		form.bellepopupsCanonicalPreviewFrame = frame;
		preview.bellepopupsCanonicalPreviewFrame = frame;
		initializeCanonicalPreviewFrame(frame);

		return frame;
	}

	function layoutCanonicalPreviewFrame(frame) {
		var host;
		var device;
		var viewportWidth;
		var viewportHeight;
		var baseViewportHeight;
		var availableWidth;
		var availableHeight;
		var scale;
		var editorScreen;

		if (!frame || !frame.parentElement) {
			return;
		}

		host = frame.parentElement;
		device = normalizePreviewDevice(frame.getAttribute('data-preview-device'));
		host.setAttribute('data-preview-device', device);
		editorScreen = host.parentElement && host.parentElement.classList.contains('bellepopups-live-preview__screen--canonical') ? host.parentElement : null;
		if (editorScreen) {
			editorScreen.style.alignSelf = 'start';
			editorScreen.style.height = 'auto';
			editorScreen.style.minHeight = '0';
			editorScreen.style.maxHeight = 'none';
			editorScreen.style.width = device === 'mobile' ? 'min(320px, 100%)' : (device === 'tablet' ? 'min(600px, 100%)' : '100%');
			editorScreen.style.aspectRatio = device === 'mobile' ? '4 / 9' : (device === 'tablet' ? '3 / 4' : '4 / 3');
			if (editorScreen.parentElement) {
				editorScreen.parentElement.style.alignItems = 'start';
				editorScreen.parentElement.style.gridTemplateRows = device === 'mobile' ? '26px auto' : (device === 'tablet' ? '28px auto' : '34px auto');
			}
		}
		if (host.parentElement && host.parentElement.classList.contains('bellepopups-canonical-test-shell')) {
			host.parentElement.setAttribute('data-preview-device', device);
		}
		viewportWidth = device === 'mobile' ? mobilePreviewWidth : (device === 'tablet' ? 768 : 880);
		baseViewportHeight = device === 'desktop' ? 495 : (device === 'tablet' ? 1024 : 720);
		availableWidth = Math.max(1, host.clientWidth);
		availableHeight = Math.max(1, host.clientHeight);
		viewportHeight = availableWidth > 1 && availableHeight > 1 ?
			Math.max(1, viewportWidth * availableHeight / availableWidth) :
			baseViewportHeight;
		scale = Math.min(1, availableWidth / viewportWidth);

		frame.style.width = viewportWidth + 'px';
		frame.style.height = viewportHeight + 'px';
		frame.style.transform = 'translate(-50%, -50%) scale(' + scale + ')';
		frame.setAttribute('data-preview-scale', String(scale));
		frame.setAttribute('data-preview-viewport-height', String(viewportHeight));
		applyCanonicalHighlightTypography(frame);
	}

	function applyCanonicalHighlightTypography(frame) {
		var state = frame ? frame.bellepopupsHighlightState : null;
		var highlight = frame && frame.contentDocument ? frame.contentDocument.querySelector('[data-bellepopups-canonical-highlight]') : null;
		var device = frame ? normalizePreviewDevice(frame.getAttribute('data-preview-device')) : 'desktop';
		var size;

		if (!state || !highlight) {
			return;
		}

		size = device === 'mobile' ? state.highlightSize.mobile : (device === 'tablet' ? state.highlightSize.tablet : state.highlightSize.desktop);
		highlight.style.setProperty('font-size', size + 'px', 'important');
		highlight.style.setProperty('font-weight', String(state.highlightWeight), 'important');
		highlight.style.setProperty('color', state.highlightColor, 'important');
	}

	function replayCanonicalPreviewAnimation(frame, campaign, previousAnimation, nextAnimation) {
		var animationFrameWindow;
		var replayToken;

		if (!frame || !campaign || previousAnimation === nextAnimation) {
			return;
		}

		animationFrameWindow = frame.contentWindow || window;
		campaign.bellepopupsAnimationReplayToken = (campaign.bellepopupsAnimationReplayToken || 0) + 1;
		replayToken = campaign.bellepopupsAnimationReplayToken;
		campaign.classList.remove('bellepopups-campaign--pending', 'bellepopups-campaign--visible');

		if (nextAnimation === 'none' || nextAnimation === 'legacy') {
			campaign.classList.add('bellepopups-campaign--visible');
			return;
		}

		campaign.classList.add('bellepopups-campaign--pending');
		campaign.getBoundingClientRect();
		animationFrameWindow.requestAnimationFrame(function () {
			animationFrameWindow.requestAnimationFrame(function () {
				if (campaign.bellepopupsAnimationReplayToken !== replayToken) {
					return;
				}

				campaign.classList.remove('bellepopups-campaign--pending');
				campaign.classList.add('bellepopups-campaign--visible');
			});
		});
	}

	function syncCanonicalPreview(frame, state) {
		var doc;
		var campaigns;
		var overlay;
		var campaign;
		var image;
		var imageElement;
		var imageOverlay;
		var topLabel;
		var highlight;
		var message;
		var trust;
		var button;
		var classes;
		var colorTokens;
		var previousAnimation;
		var visibilityClass;

		if (!initializeCanonicalPreviewFrame(frame)) {
			return;
		}

		frame.bellepopupsHighlightState = state;

		doc = frame.contentDocument;
		campaigns = doc.querySelector('.bellepopups-campaigns');
		overlay = doc.querySelector('[data-bellepopups-canonical-overlay]');
		campaign = doc.querySelector('[data-bellepopups-canonical-campaign]');
		image = doc.querySelector('[data-bellepopups-canonical-image]');
		imageElement = image ? image.querySelector('img') : null;
		imageOverlay = doc.querySelector('[data-bellepopups-canonical-image-overlay]');
		topLabel = doc.querySelector('[data-bellepopups-canonical-top-label]');
		highlight = doc.querySelector('[data-bellepopups-canonical-highlight]');
		message = doc.querySelector('[data-bellepopups-canonical-message]');
		trust = doc.querySelector('[data-bellepopups-canonical-trust]');
		button = doc.querySelector('[data-bellepopups-canonical-button]');

		if (!campaigns || !overlay || !campaign || !image || !imageElement || !imageOverlay || !topLabel || !highlight || !message || !trust || !button) {
			return;
		}

		previousAnimation = campaign.getAttribute('data-bellepopups-animation') || '';
		visibilityClass = previousAnimation === state.animation && campaign.classList.contains('bellepopups-campaign--pending') ?
			'bellepopups-campaign--pending' :
			'bellepopups-campaign--visible';

		classes = [
			'bellepopups-campaign',
			visibilityClass,
			'bellepopups-campaign--' + state.typeClass,
			'bellepopups-campaign--corners-' + state.cornerStyle,
			'bellepopups-campaign--format-' + state.format,
			'bellepopups-campaign--button-' + state.buttonRadius,
			'bellepopups-campaign--style-' + state.stylePreset,
			'bellepopups-campaign--typography-' + state.typographyPreset,
			'bellepopups-campaign--animation-' + state.animation,
			'bellepopups-campaign--align-' + state.textAlignment,
			'bellepopups-campaign--device-all',
			'bellepopups-campaign--mode-editor'
		];

		if (state.hasImage) {
			classes.push('bellepopups-campaign--has-image');
			classes.push('bellepopups-campaign--image-' + state.image.layout);
		}

		campaign.className = classes.join(' ');
		campaign.hidden = false;
		campaign.setAttribute('aria-hidden', 'false');
		campaign.setAttribute('role', state.typeClass === 'modal' ? 'dialog' : 'status');
		campaign.setAttribute('data-bellepopups-animation', state.animation);
		campaign.style.setProperty('--bellepopups-index', '0');
		colorTokens = getColorTokens(state);
		Object.keys(colorTokens).forEach(function (token) {
			campaign.style.setProperty(token, colorTokens[token]);
		});
		campaign.style.setProperty('--bellepopups-campaign-image', state.hasImage ? 'url("' + state.image.url + '")' : 'none');
		campaign.style.setProperty('--bellepopups-campaign-overlay-color', state.image.overlayColor);
		campaign.style.setProperty('--bellepopups-campaign-overlay-opacity', String(state.image.overlay / 100));
		campaign.style.setProperty('--bellepopups-campaign-image-position-x', state.image.positionX + '%');
		campaign.style.setProperty('--bellepopups-campaign-image-position-y', state.image.positionY + '%');
		campaign.style.setProperty('--bellepopups-campaign-image-frame-size', state.image.framing.frameSize + '%');
		campaign.style.setProperty('--bellepopups-campaign-mobile-image-height', state.image.framing.mobileHeightCss);
		campaign.style.setProperty('--bellepopups-campaign-mobile-image-position-x', state.image.framing.mobilePositionX + '%');
		campaign.style.setProperty('--bellepopups-campaign-mobile-image-position-y', state.image.framing.mobilePositionY + '%');
		campaign.style.setProperty('--bellepopups-campaign-border-radius', getCornerRadius(state.cornerStyle));
		campaign.style.setProperty('--bellepopups-campaign-highlight-size', state.highlightSize.desktop + 'px');
		campaign.style.setProperty('--bellepopups-campaign-highlight-size-tablet', state.highlightSize.tablet + 'px');
		campaign.style.setProperty('--bellepopups-campaign-highlight-size-mobile', state.highlightSize.mobile + 'px');
		campaign.style.setProperty('--bellepopups-campaign-highlight-weight', String(state.highlightWeight));
		campaign.style.setProperty('--bellepopups-campaign-highlight-color', state.highlightColor);

		if (state.typeClass === 'modal') {
			overlay.hidden = false;
			overlay.className = 'bellepopups-campaign__overlay bellepopups-campaign__overlay--visible bellepopups-campaign__overlay--device-all';
			overlay.appendChild(campaign);
			campaign.setAttribute('aria-modal', 'true');
		} else {
			overlay.hidden = true;
			overlay.className = 'bellepopups-campaign__overlay';
			campaigns.appendChild(campaign);
			campaign.removeAttribute('aria-modal');
		}

		image.hidden = !state.hasImage || state.image.layout === 'background';
		imageElement.src = state.hasImage ? state.image.url : '';
		imageElement.alt = state.hasImage ? state.image.alt || '' : '';
		imageOverlay.hidden = !state.hasImage || state.image.layout !== 'background';
		topLabel.textContent = state.topLabel;
		topLabel.hidden = !state.showTopLabel;
		highlight.textContent = state.highlightText;
		highlight.hidden = !state.showHighlight;
		applyCanonicalHighlightTypography(frame);
		message.textContent = state.message;
		trust.textContent = state.trustText;
		trust.hidden = !state.trustText;
		button.textContent = state.hasButton ? state.buttonText : '';
		button.hidden = !state.hasButton;
		if (state.hasButton) {
			button.setAttribute('data-bellepopups-preview-href', state.buttonUrl);
		} else {
			button.removeAttribute('data-bellepopups-preview-href');
		}
		setCanonicalPreviewMode(frame, frame.bellepopupsPreviewMode || 'representational');
		layoutCanonicalPreviewFrame(frame);
		replayCanonicalPreviewAnimation(frame, campaign, previousAnimation, state.animation);
	}

	function setFormPreviewVars(form, state) {
		form.style.setProperty('--bellepopups-preview-accent', state.accentColor);
	}

	function syncLivePreview(form) {
		var preview = form.querySelector('[data-bellepopups-live-preview]');
		var state = getFormState(form);
		var note = preview ? preview.querySelector('[data-bellepopups-live-button-note]') : null;
		var frame = getCanonicalPreviewFrame(form);

		if (!preview || !frame) {
			return;
		}

		setVariantClasses(preview, 'bellepopups-live-preview', state);
		setPreviewVars(preview, state);
		syncCanonicalPreview(frame, state);

		if (note) {
			note.textContent = state.hasButton && !state.buttonUrl ?
				strings.buttonNoUrl || 'The button is shown as a reference, but it will not navigate until you add a link.' :
				strings.buttonPreviewOnly || 'The button is shown as a reference and does not navigate in this view.';
			note.hidden = !state.hasButton;
		}
	}

	function normalizePreviewDevice(device) {
		return device === 'mobile' || device === 'tablet' ? device : 'desktop';
	}

	function getStoredPreviewDevice() {
		try {
			return normalizePreviewDevice(window.sessionStorage.getItem(previewDeviceStorageKey));
		} catch (error) {
			return 'desktop';
		}
	}

	function storePreviewDevice(device) {
		try {
			window.sessionStorage.setItem(previewDeviceStorageKey, normalizePreviewDevice(device));
		} catch (error) {}
	}

	function setPreviewWidth(preview) {
		var frame = preview ? preview.bellepopupsCanonicalPreviewFrame || preview.querySelector('[data-bellepopups-preview-frame]') : null;

		if (!preview) {
			return;
		}

		preview.setAttribute('data-preview-width', String(mobilePreviewWidth));
		preview.style.setProperty('--bellepopups-live-preview-device-width', 'min(' + mobilePreviewWidth + 'px, 100%)');

		if (frame) {
			frame.setAttribute('data-preview-width', String(mobilePreviewWidth));
			layoutCanonicalPreviewFrame(frame);
			window.requestAnimationFrame(function () {
				layoutCanonicalPreviewFrame(frame);
			});
		}
	}

	function restoreLivePreviewCampaign(preview) {
		var campaign = preview ? preview.querySelector('.bellepopups-live-preview__campaign') : null;

		if (!campaign) {
			return;
		}

		campaign.hidden = false;
		campaign.setAttribute('aria-hidden', 'false');
	}

	function setPreviewDevice(preview, device, shouldStore) {
		var normalizedDevice = normalizePreviewDevice(device);

		if (!preview) {
			return;
		}

		preview.setAttribute('data-preview-device', normalizedDevice);
		preview.classList.toggle('is-desktop-preview', normalizedDevice === 'desktop');
		preview.classList.toggle('is-tablet-preview', normalizedDevice === 'tablet');
		preview.classList.toggle('is-mobile-preview', normalizedDevice === 'mobile');
		preview.querySelectorAll('[data-bellepopups-preview-device]').forEach(function (button) {
			var isActive = button.getAttribute('data-bellepopups-preview-device') === normalizedDevice;

			button.classList.toggle('is-active', isActive);
			button.setAttribute('aria-pressed', isActive ? 'true' : 'false');
		});

		restoreLivePreviewCampaign(preview);

		var frame = preview.bellepopupsCanonicalPreviewFrame || preview.querySelector('[data-bellepopups-preview-frame]');

		if (frame) {
			preview.bellepopupsCanonicalPreviewFrame = frame;
			frame.setAttribute('data-preview-device', normalizedDevice);
			layoutCanonicalPreviewFrame(frame);
			window.requestAnimationFrame(function () {
				layoutCanonicalPreviewFrame(frame);
			});
		}

		if (shouldStore) {
			storePreviewDevice(normalizedDevice);
		}
	}

	function activateImageFramingTab(form, requestedContext, shouldFocus) {
		var framing = form.querySelector('[data-bellepopups-image-framing]');
		var context = requestedContext === 'mobile' ? 'mobile' : 'desktop';
		var selectedTab = null;

		if (!framing) {
			return;
		}

		framing.querySelectorAll('[data-bellepopups-image-framing-tab]').forEach(function (tab) {
			var selected = tab.getAttribute('data-bellepopups-image-framing-tab') === context;

			tab.classList.toggle('is-active', selected);
			tab.setAttribute('aria-selected', selected ? 'true' : 'false');
			tab.setAttribute('tabindex', selected ? '0' : '-1');
			if (selected) {
				selectedTab = tab;
			}
		});

		framing.querySelectorAll('[data-bellepopups-image-framing-panel]').forEach(function (panel) {
			panel.hidden = panel.getAttribute('data-bellepopups-image-framing-panel') !== context;
		});

		setPreviewDevice(form.querySelector('[data-bellepopups-live-preview]'), context === 'mobile' ? 'mobile' : 'desktop', true);
		if (shouldFocus && selectedTab) {
			selectedTab.focus();
		}
	}

	function bindImageFramingControls(form) {
		var framing = form.querySelector('[data-bellepopups-image-framing]');

		if (!framing || framing.getAttribute('data-bellepopups-image-framing-bound') === 'true') {
			return;
		}

		framing.addEventListener('click', function (event) {
			var tab = event.target && event.target.closest ? event.target.closest('[data-bellepopups-image-framing-tab]') : null;
			var reset = event.target && event.target.closest ? event.target.closest('[data-bellepopups-reset-mobile-framing]') : null;

			if (tab && framing.contains(tab)) {
				event.preventDefault();
				activateImageFramingTab(form, tab.getAttribute('data-bellepopups-image-framing-tab'), false);
				return;
			}

			if (!reset || !framing.contains(reset)) {
				return;
			}

			event.preventDefault();
			setMobileFramingCustom(form, 'height', false);
			setMobileFramingCustom(form, 'position-x', false);
			setMobileFramingCustom(form, 'position-y', false);
			var height = form.querySelector('[data-bellepopups-mobile-image-height]');
			if (height) {
				height.value = String(defaultMobileImageHeight);
			}
			syncFormExperience(form);
			notifyPersistedStateChange(form);
			if (height) {
				height.focus();
			}
		});

		framing.addEventListener('keydown', function (event) {
			var tab = event.target && event.target.matches && event.target.matches('[data-bellepopups-image-framing-tab]') ? event.target : null;
			var tabs = Array.prototype.slice.call(framing.querySelectorAll('[data-bellepopups-image-framing-tab]'));
			var currentIndex = tabs.indexOf(tab);
			var nextIndex = currentIndex;

			if (!tab || currentIndex < 0) {
				return;
			}

			if (event.key === 'ArrowRight' || event.key === 'ArrowDown') {
				nextIndex = (currentIndex + 1) % tabs.length;
			} else if (event.key === 'ArrowLeft' || event.key === 'ArrowUp') {
				nextIndex = (currentIndex - 1 + tabs.length) % tabs.length;
			} else if (event.key === 'Home') {
				nextIndex = 0;
			} else if (event.key === 'End') {
				nextIndex = tabs.length - 1;
			} else {
				return;
			}

			event.preventDefault();
			activateImageFramingTab(form, tabs[nextIndex].getAttribute('data-bellepopups-image-framing-tab'), true);
		});

		framing.addEventListener('input', function (event) {
			var target = event.target;
			var key = '';

			if (target && target.matches('[data-bellepopups-mobile-image-height]')) {
				key = 'height';
			} else if (target && target.matches('[data-bellepopups-mobile-image-position-x]')) {
				key = 'position-x';
			} else if (target && target.matches('[data-bellepopups-mobile-image-position-y]')) {
				key = 'position-y';
			}

			if (key) {
				setMobileFramingCustom(form, key, true);
				syncFormExperience(form);
			}
		}, true);

		framing.setAttribute('data-bellepopups-image-framing-bound', 'true');
	}

	function bindPreviewDeviceSelector(form) {
		var preview = form.querySelector('[data-bellepopups-live-preview]');

		if (!preview || preview.getAttribute('data-bellepopups-preview-device-bound') === 'true') {
			return;
		}

		preview.addEventListener('click', function (event) {
			var button = event.target && event.target.closest ? event.target.closest('[data-bellepopups-preview-device]') : null;

			if (!button || !preview.contains(button)) {
				return;
			}

			event.preventDefault();
			setPreviewDevice(preview, button.getAttribute('data-bellepopups-preview-device'), true);
		});

		preview.addEventListener('keydown', function (event) {
			var button = event.target && event.target.matches && event.target.matches('[data-bellepopups-preview-device]') ? event.target : null;
			var key = event.key || event.code;

			if (!button || (key !== 'Enter' && key !== ' ' && key !== 'Spacebar' && key !== 'Space')) {
				return;
			}

			event.preventDefault();
			setPreviewDevice(preview, button.getAttribute('data-bellepopups-preview-device'), true);
		});

		setPreviewWidth(preview);
		var selectedFramingTab = form.querySelector('[data-bellepopups-image-framing-tab][aria-selected="true"]');
		setPreviewDevice(preview, selectedFramingTab ? selectedFramingTab.getAttribute('data-bellepopups-image-framing-tab') : getStoredPreviewDevice(), false);
		preview.setAttribute('data-bellepopups-preview-device-bound', 'true');
	}

	function syncFormSummary(form) {
		var state = getFormState(form);
		var targets = {
			type: state.typeLabel,
			status: state.statusLabel,
			format: state.formatLabel,
			image: state.hasImage ? state.imageLabel : strings.noImage || 'No image',
			button: getButtonSummary(state),
			device: state.deviceLabel,
			display: getLocationSummary(form, state.displayLabel),
			schedule: getScheduleSummary(form),
			trigger: state.triggerLabel,
			frequency: getFrequencySummary(form, state)
		};

		Object.keys(targets).forEach(function (key) {
			var targetList = form.querySelectorAll('[data-bellepopups-summary-target="' + key + '"]');

			targetList.forEach(function (target) {
				target.textContent = targets[key];
			});
		});
	}

	function setStylePresetState(form, preset, label) {
		var root = form.querySelector('[data-bellepopups-style-presets]');
		var value = form.querySelector('[data-bellepopups-style-preset-value]');
		var status = form.querySelector('[data-bellepopups-style-preset-status]');
		var template;

		if (!root || !value) {
			return;
		}

		value.value = preset;
		root.querySelectorAll('[data-bellepopups-style-preset]').forEach(function (button) {
			var selected = button.getAttribute('data-bellepopups-style-preset') === preset;
			button.classList.toggle('is-selected', selected);
			button.setAttribute('aria-pressed', selected ? 'true' : 'false');
		});

		if (status) {
			template = root.getAttribute('data-selected-template') || '%s style selected.';
			status.textContent = preset === 'custom' ? root.getAttribute('data-custom-label') || 'Custom appearance.' : formatString(template, label || preset);
		}
	}

	function setStyleFieldValue(form, name, value) {
		var fields = form.querySelectorAll('[name="' + name + '"]');
		var changed = null;

		fields.forEach(function (field) {
			if (field.type === 'radio') {
				field.checked = field.value === String(value);
				if (field.checked) {
					changed = field;
				}
			} else {
				field.value = String(value);
				changed = field;
			}
		});

		if (changed) {
			changed.dispatchEvent(new Event('input', { bubbles: true }));
			changed.dispatchEvent(new Event('change', { bubbles: true }));
		}
	}

	function bindStylePresets(form) {
		var root = form.querySelector('[data-bellepopups-style-presets]');
		var appearanceSelector = [
			'[name="bg_color"]',
			'[name="title_color"]',
			'[name="text_color"]',
			'[name="accent_color"]',
			'[name="button_text_color"]',
			'[name="close_color"]',
			'[name="corner_style"]',
			'[name="button_radius"]',
			'[name="typography_preset"]',
			'[name="image_overlay"]'
		].join(', ');

		if (!root || root.getAttribute('data-bellepopups-bound') === 'true') {
			return;
		}

		root.querySelectorAll('[data-bellepopups-style-preset]').forEach(function (button) {
			button.addEventListener('click', function () {
				var values = {};
				var label = button.querySelector('strong');
				var preset = button.getAttribute('data-bellepopups-style-preset') || 'custom';

				try {
					values = JSON.parse(button.getAttribute('data-bellepopups-style-values') || '{}');
				} catch (error) {
					values = {};
				}

				form.setAttribute('data-bellepopups-applying-style', 'true');
				Object.keys(values).forEach(function (name) {
					setStyleFieldValue(form, name, values[name]);
				});
				setStylePresetState(form, preset, label ? label.textContent.trim() : preset);
				form.removeAttribute('data-bellepopups-applying-style');
				syncFormExperience(form);
				notifyPersistedStateChange(form);
			});
		});

		form.addEventListener('input', function (event) {
			if (!form.hasAttribute('data-bellepopups-applying-style') && event.target && event.target.matches && event.target.matches(appearanceSelector)) {
				setStylePresetState(form, 'custom', '');
			}
		});

		root.setAttribute('data-bellepopups-bound', 'true');
	}

	function syncFormExperience(form) {
		syncButtonEnabledState(form);

		var state = getFormState(form);

		setFormPreviewVars(form, state);
		syncCampaignFormatField(form);
		syncFormSummary(form);
		syncLivePreview(form);
	}

	function resetPreviewRoot(root) {
		var overlays;
		var campaigns;
		var frame;
		var returnFocus;

		if (!root) {
			return;
		}

		returnFocus = root.bellepopupsReturnFocus || null;
		root.bellepopupsReturnFocus = null;
		frame = root.querySelector('[data-bellepopups-preview-frame]');

		if (frame && frame.bellepopupsPreviewHome) {
			setCanonicalPreviewMode(frame, 'representational');
			frame.bellepopupsPreviewHome.appendChild(frame);
			if (frame.bellepopupsPreviewForm) {
				syncCanonicalPreview(frame, getFormState(frame.bellepopupsPreviewForm));
			}
			window.requestAnimationFrame(function () {
				layoutCanonicalPreviewFrame(frame);
			});
		}

		root.hidden = true;
		root.classList.remove('is-entering');
		overlays = root.querySelectorAll('[data-bellepopups-test-overlay], [data-bellepopups-list-preview-overlay], [data-bellepopups-template-preview-overlay]');
		campaigns = root.querySelectorAll('[data-bellepopups-test-campaign], [data-bellepopups-list-preview-campaign], [data-bellepopups-template-preview-campaign]');

		overlays.forEach(function (overlay) {
			overlay.hidden = true;
		});

		campaigns.forEach(function (campaign) {
			campaign.setAttribute('aria-hidden', 'true');
			campaign.removeAttribute('role');
			campaign.removeAttribute('aria-modal');
		});

		if (returnFocus && returnFocus.isConnected) {
			returnFocus.setAttribute('aria-expanded', 'false');
			window.requestAnimationFrame(function () {
				returnFocus.focus();
			});
		}
	}

	function closeInteractivePreviews(exceptRoot) {
		document.querySelectorAll('[data-bellepopups-test-preview], [data-bellepopups-list-preview-root], [data-bellepopups-template-preview-root]').forEach(function (root) {
			if (root !== exceptRoot) {
				resetPreviewRoot(root);
			}
		});
	}

	function openTestPreview(form, returnFocus) {
		var state = getFormState(form);
		var rootId = returnFocus ? returnFocus.getAttribute('aria-controls') : '';
		var root = rootId ? document.getElementById(rootId) : document.querySelector('[data-bellepopups-test-preview]');
		var overlay = root ? root.querySelector('[data-bellepopups-test-overlay]') : null;
		var campaign = root ? root.querySelector('[data-bellepopups-test-campaign]') : null;
		var close = root ? root.querySelector('[data-bellepopups-test-close]') : null;
		var host = root ? root.querySelector('[data-bellepopups-test-frame-host]') : null;
		var frame = getCanonicalPreviewFrame(form);

		if (!root || !overlay || !campaign || !host || !frame) {
			return;
		}

		closeInteractivePreviews(root);
		host.appendChild(frame);
		syncCanonicalPreview(frame, state);
		setCanonicalPreviewMode(frame, 'functional');
		root.hidden = false;
		overlay.hidden = false;
		campaign.setAttribute('role', 'dialog');
		campaign.setAttribute('aria-modal', 'true');
		campaign.setAttribute('aria-hidden', 'false');
		root.bellepopupsReturnFocus = returnFocus || null;
		if (returnFocus) {
			returnFocus.setAttribute('aria-expanded', 'true');
		}
		root.classList.remove('is-entering');
		window.requestAnimationFrame(function () {
			root.classList.add('is-entering');
			layoutCanonicalPreviewFrame(frame);
			if (returnFocus && close) {
				close.focus();
			}
		});
	}

	function getPreviewStateFromData(data) {
		var image = data && data.image ? data.image : {};
		var rawImage = image;
		var typeClass = normalizeFromList(toTypeClass(data && data.type), typeClasses, 'modal');
		var imageLayout = getEffectiveImageLayout(typeClass, image.layout || 'none');
		var format = 'auto';
		var hasImage;
		var topLabel = normalizeSingleLineText(data && data.topLabel ? data.topLabel : '', 40);
		var highlightText = normalizeSingleLineText(data && data.highlightText ? data.highlightText : '', 6);
		var accentColor = normalizeHex(data && data.accentColor, '#d0963f');
		var highlightColor = normalizeHex(data && data.highlightColor, accentColor);

		var desktopPositionX = normalizeImagePositionX(rawImage.positionX, rawImage.position);
		var desktopPositionY = normalizePercent(rawImage.positionY, 50);
		var mobileHeightCustomized = rawImage.mobileHeight !== null && rawImage.mobileHeight !== undefined && String(rawImage.mobileHeight).trim() !== '';
		var mobilePositionXCustomized = rawImage.mobilePositionX !== null && rawImage.mobilePositionX !== undefined && String(rawImage.mobilePositionX).trim() !== '';
		var mobilePositionYCustomized = rawImage.mobilePositionY !== null && rawImage.mobilePositionY !== undefined && String(rawImage.mobilePositionY).trim() !== '';
		var mobileHeight = normalizeBoundedInteger(rawImage.mobileHeight, defaultMobileImageHeight, 38, 60);

		image = {
			id: parseInt(image.id, 10) || 0,
			url: typeof image.url === 'string' ? image.url : '',
			alt: typeof image.alt === 'string' ? image.alt : '',
			layout: imageLayout,
			positionX: desktopPositionX,
			positionY: desktopPositionY,
			framing: {
				frameSize: normalizeBoundedInteger(rawImage.frameSize, defaultImageFrameSize, 30, 55),
				mobileHeight: mobileHeight,
				mobileHeightCss: mobileHeightCustomized ? 'clamp(120px, ' + mobileHeight + 'cqi, 260px)' : '160px',
				mobilePositionX: mobilePositionXCustomized ? normalizePercent(rawImage.mobilePositionX, desktopPositionX) : desktopPositionX,
				mobilePositionY: mobilePositionYCustomized ? normalizePercent(rawImage.mobilePositionY, desktopPositionY) : desktopPositionY
			},
			overlay: Math.max(0, Math.min(80, parseInt(image.overlay, 10) || 0)),
			overlayColor: normalizeHex(image.overlayColor || '#101010', '#101010')
		};
		image.position = percentToPosition(image.positionX);

		if (image.layout !== 'background') {
			image.overlay = 0;
		}

		hasImage = image.id > 0 && image.url && image.layout !== 'none';

		if (hasImage && usesImageDerivedFormat(typeClass) && image.layout === 'side') {
			format = 'horizontal';
		} else if (hasImage && usesImageDerivedFormat(typeClass) && image.layout === 'top') {
			format = 'vertical';
		}

		return {
			typeClass: typeClass,
			message: data && data.message ? String(data.message) : strings.campaignMessage || 'Campaign message',
			topLabel: topLabel,
			showTopLabel: !!topLabel && supportsTopLabel(typeClass),
			highlightText: highlightText,
			highlightSize: getHighlightSizeValues(data && data.highlightSize),
			highlightWeight: getHighlightWeightValue(data && data.highlightWeight),
			highlightColor: highlightColor,
			showHighlight: !!highlightText && supportsTopLabel(typeClass),
			buttonText: data && data.buttonText ? String(data.buttonText) : strings.learnMore || 'Learn more',
			hasButton: !!(data && data.hasButton),
			trustText: data && data.trustText ? String(data.trustText) : '',
			bgColor: normalizeHex(data && data.bgColor, '#ffffff'),
			titleColor: normalizeHex(data && data.titleColor, normalizeHex(data && data.textColor, '#101010')),
			textColor: normalizeHex(data && data.textColor, '#101010'),
			accentColor: accentColor,
			accentHoverColor: deriveHoverColor(accentColor),
			buttonTextColor: normalizeHex(data && data.buttonTextColor, '#101010'),
			closeColor: normalizeHex(data && data.closeColor, '#101010'),
			cornerStyle: normalizeFromList(data && data.cornerStyle || 'soft', cornerClasses, 'soft'),
			format: format,
			buttonRadius: normalizeButtonRadius(data && data.buttonRadius || 'soft'),
			stylePreset: normalizeFromList(data && data.stylePreset || 'legacy', stylePresetClasses, 'legacy'),
			typographyPreset: normalizeFromList(data && data.typographyPreset || 'legacy', typographyPresetClasses, 'legacy'),
			animation: normalizeFromList(data && data.animation || 'legacy', animationClasses, 'legacy'),
			textAlignment: normalizeFromList(data && data.textAlignment || 'left', textAlignmentClasses, 'left'),
			image: image,
			hasImage: hasImage
		};
	}

	function openListPreview(root, data, returnFocus) {
		var state = getPreviewStateFromData(data);
		var overlay = root ? root.querySelector('[data-bellepopups-list-preview-overlay]') : null;
		var shell = root ? root.querySelector('[data-bellepopups-list-preview-campaign]') : null;
		var frame = root ? root.querySelector('[data-bellepopups-list-preview-frame]') : null;
		var close = root ? root.querySelector('[data-bellepopups-list-preview-close]') : null;

		if (!root || !overlay || !shell || !frame || !close) {
			return;
		}

		closeInteractivePreviews(root);
		initializeCanonicalPreviewFrame(frame);
		syncCanonicalPreview(frame, state);
		setCanonicalPreviewMode(frame, 'representational');
		root.hidden = false;
		overlay.hidden = false;
		shell.setAttribute('role', 'dialog');
		shell.setAttribute('aria-modal', 'true');
		shell.setAttribute('aria-hidden', 'false');
		root.bellepopupsReturnFocus = returnFocus || null;
		if (returnFocus) {
			returnFocus.setAttribute('aria-expanded', 'true');
		}
		root.classList.remove('is-entering');
		window.requestAnimationFrame(function () {
			root.classList.add('is-entering');
			layoutCanonicalPreviewFrame(frame);
			close.focus();
		});
	}

	function openTemplatePreview(root, data, returnFocus) {
		var state = getPreviewStateFromData(data);
		var overlay = root ? root.querySelector('[data-bellepopups-template-preview-overlay]') : null;
		var frame = root ? root.querySelector('[data-bellepopups-template-preview-frame]') : null;
		var close = root ? root.querySelector('[data-bellepopups-template-preview-close]') : null;

		if (!root || !overlay || !frame || !close) {
			return;
		}

		closeInteractivePreviews(root);
		root.hidden = false;
		overlay.hidden = false;
		root.bellepopupsReturnFocus = returnFocus || null;
		if (returnFocus) {
			returnFocus.setAttribute('aria-expanded', 'true');
		}
		initializeCanonicalPreviewFrame(frame);
		syncCanonicalPreview(frame, state);
		setCanonicalPreviewMode(frame, 'representational');
		root.classList.remove('is-entering');
		window.requestAnimationFrame(function () {
			root.classList.add('is-entering');
			layoutCanonicalPreviewFrame(frame);
			close.focus();
		});
	}

	function renderTemplateThumbnail(root, data) {
		var state = getPreviewStateFromData(data);
		var frame = root.querySelector('[data-bellepopups-template-thumbnail-frame], [data-bellepopups-type-thumbnail-frame]');

		if (!frame) {
			return;
		}

		frame.setAttribute('data-preview-device', 'desktop');
		initializeCanonicalPreviewFrame(frame);
		syncCanonicalPreview(frame, state);
		setCanonicalPreviewMode(frame, 'representational');
		root.setAttribute('data-bellepopups-thumbnail-type', state.typeClass);
		root.setAttribute('data-bellepopups-thumbnail-format', state.format);
		root.setAttribute('data-bellepopups-thumbnail-style', state.stylePreset);
		root.setAttribute('data-bellepopups-thumbnail-typography', state.typographyPreset);
		root.setAttribute('data-bellepopups-thumbnail-bg', state.bgColor);
		root.setAttribute('data-bellepopups-thumbnail-accent', state.accentColor);
		root.setAttribute('data-bellepopups-thumbnail-ready', 'true');
	}

	function updateImagePicker(form, imageData) {
		var picker = form.querySelector('[data-bellepopups-image-picker]');
		var imageId = form.querySelector('[data-bellepopups-image-id]');
		var preview = form.querySelector('[data-bellepopups-image-preview]');
		var img = form.querySelector('[data-bellepopups-image-preview-img]');
		var empty = form.querySelector('[data-bellepopups-image-empty]');
		var select = form.querySelector('[data-bellepopups-image-select]');
		var remove = form.querySelector('[data-bellepopups-image-remove]');
		var hasImage = imageData && imageData.id && imageData.url;

		if (!picker || !imageId || !preview || !img || !select || !remove) {
			return;
		}

		imageId.value = hasImage ? String(imageData.id) : '0';
		picker.setAttribute('data-bellepopups-image-url', hasImage ? imageData.url : '');
		picker.setAttribute('data-bellepopups-image-thumb', hasImage ? imageData.thumb || imageData.url : '');
		picker.setAttribute('data-bellepopups-image-alt', hasImage ? imageData.alt || '' : '');
		preview.classList.toggle('is-empty', !hasImage);
		img.hidden = !hasImage;
		img.src = hasImage ? imageData.thumb || imageData.url : '';
		img.alt = strings.imagePreviewLabel || 'Selected image for the campaign';

		if (empty) {
			empty.hidden = !!hasImage;
		}

		select.textContent = hasImage ? strings.changeImage || 'Change image' : strings.selectImage || 'Select image';
		remove.hidden = !hasImage;
		syncFormExperience(form);
		notifyPersistedStateChange(form);
	}

	function getAttachmentData(attachment) {
		var sizes = attachment.sizes || {};
		var medium = sizes.medium_large || sizes.large || sizes.medium || sizes.full || {};
		var thumb = sizes.thumbnail || medium;

		return {
			id: attachment.id,
			url: medium.url || attachment.url || '',
			thumb: thumb.url || medium.url || attachment.url || '',
			alt: attachment.alt || attachment.title || ''
		};
	}

	function bindImagePicker(form) {
		var select = form.querySelector('[data-bellepopups-image-select]');
		var remove = form.querySelector('[data-bellepopups-image-remove]');
		var frame = null;

		if (!select || !remove) {
			return;
		}

		select.addEventListener('click', function () {
			if (!window.wp || !window.wp.media) {
				return;
			}

			if (!frame) {
				frame = window.wp.media({
					title: strings.mediaTitle || 'Select campaign image',
					button: {
						text: strings.mediaButton || 'Use this image'
					},
					library: {
						type: 'image'
					},
					multiple: false
				});

				frame.on('select', function () {
					var attachment = frame.state().get('selection').first();

					if (attachment) {
						updateImagePicker(form, getAttachmentData(attachment.toJSON()));
					}
				});
			}

			frame.open();
		});

		remove.addEventListener('click', function () {
			updateImagePicker(form, null);
		});
	}

	function bindCtaSuggestions(form) {
		form.querySelectorAll('[data-bellepopups-cta-suggestion]').forEach(function (button) {
			button.addEventListener('click', function () {
				var target = getField(form, 'button_text');

				if (!target || button.disabled) {
					return;
				}

				target.value = button.getAttribute('data-bellepopups-cta-suggestion') || button.textContent.trim();
				target.dispatchEvent(new Event('input', { bubbles: true }));
				target.focus();
			});
		});
	}

	function hideOpenDatepicker() {
		if (!window.jQuery || !window.jQuery.fn || !window.jQuery.fn.datepicker) {
			return;
		}

		window.jQuery('[data-bellepopups-datepicker]').datepicker('hide');
	}

	function isDatepickerContext(target) {
		if (!target || target === document || target === window || !target.closest) {
			return false;
		}

		return Boolean(target.closest('[data-bellepopups-datepicker], .ui-datepicker'));
	}

	function bindDatepickerDismissal(form) {
		var scrollTargets = [
			form.closest('.bellepopups-admin--form'),
			form.closest('.bellepopups-editor-layout'),
			form.querySelector('.bellepopups-editor-steps'),
			form.querySelector('.bellepopups-form-sidebar')
		];

		if (!datepickerDismissalBound) {
			document.addEventListener('mousedown', function (event) {
				if (!isDatepickerContext(event.target)) {
					hideOpenDatepicker();
				}
			});

			document.addEventListener('focusin', function (event) {
				if (!isDatepickerContext(event.target)) {
					hideOpenDatepicker();
				}
			});

			document.addEventListener('keydown', function (event) {
				if (event.key === 'Escape') {
					hideOpenDatepicker();
				}
			});

			window.addEventListener('scroll', hideOpenDatepicker, { passive: true });
			datepickerDismissalBound = true;
		}

		scrollTargets.forEach(function (target) {
			if (!target || target.dataset.bellepopupsDatepickerDismissal === 'true') {
				return;
			}

			target.addEventListener('scroll', hideOpenDatepicker, { passive: true });
			target.dataset.bellepopupsDatepickerDismissal = 'true';
		});
	}

	function syncDatepickerIso(input) {
		var hiddenSelector = input.getAttribute('data-bellepopups-date-hidden') || '';
		var hidden = hiddenSelector ? document.querySelector(hiddenSelector) : null;
		var value = input.value.trim();
		var dateFormat = strings.datepickerFormat || 'MM d, yy';
		var options = {
			monthNames: strings.monthNames || null,
			monthNamesShort: strings.monthNamesShort || null,
			dayNames: strings.dayNames || null,
			dayNamesShort: strings.dayNamesShort || null,
			dayNamesMin: strings.dayNamesMin || null
		};
		var date;

		if (!hidden || !window.jQuery || !window.jQuery.datepicker) {
			return;
		}

		if (!value) {
			hidden.value = '';
			input.setCustomValidity('');
			return;
		}

		try {
			date = window.jQuery.datepicker.parseDate(dateFormat, value, options);
			hidden.value = window.jQuery.datepicker.formatDate('yy-mm-dd', date);
			input.value = window.jQuery.datepicker.formatDate(dateFormat, date, options);
			input.setCustomValidity('');
		} catch (error) {
			hidden.value = '';
			input.setCustomValidity('Introduce la fecha con el formato de WordPress configurado.');
		}
	}

	function bindDatepickers(form) {
		if (!window.jQuery || !window.jQuery.fn || !window.jQuery.fn.datepicker) {
			return;
		}

		window.jQuery(form).find('[data-bellepopups-datepicker]').datepicker({
			dateFormat: strings.datepickerFormat || 'MM d, yy',
			firstDay: 1,
			monthNames: strings.monthNames || null,
			monthNamesShort: strings.monthNamesShort || null,
			dayNames: strings.dayNames || null,
			dayNamesShort: strings.dayNamesShort || null,
			dayNamesMin: strings.dayNamesMin || null,
			prevText: '‹',
			nextText: '›',
			showButtonPanel: false,
			beforeShow: function () {
				closeOpenOverlays('datepicker');
				window.setTimeout(function () {
					window.jQuery('#ui-datepicker-div').addClass('bellepopups-datepicker');
					syncDatepickerControls();
				}, 0);
			},
			onChangeMonthYear: function () {
				window.setTimeout(syncDatepickerControls, 0);
			},
			onSelect: function () {
				syncDatepickerIso(this);
				this.dispatchEvent(new Event('input', { bubbles: true }));
				this.dispatchEvent(new Event('change', { bubbles: true }));
			}
		});

		window.jQuery(form).find('[data-bellepopups-datepicker]').each(function () {
			var input = this;

			input.addEventListener('change', function () {
				syncDatepickerIso(input);
				if (input.closest('.bellepopups-form')) {
					syncFormExperience(input.closest('.bellepopups-form'));
				}
			});
			input.addEventListener('blur', function () {
				syncDatepickerIso(input);
				if (input.closest('.bellepopups-form')) {
					syncFormExperience(input.closest('.bellepopups-form'));
				}
			});
			syncDatepickerIso(input);
		});

		bindDatepickerDismissal(form);
	}

	function syncDatepickerControls() {
		var picker = document.getElementById('ui-datepicker-div');

		if (!picker) {
			return;
		}

		var prev = picker.querySelector('.ui-datepicker-prev');
		var next = picker.querySelector('.ui-datepicker-next');
		var previousMonth = strings.previousMonth || 'Previous month';
		var nextMonth = strings.nextMonth || 'Next month';

		if (prev) {
			prev.setAttribute('aria-label', previousMonth);
			prev.setAttribute('title', previousMonth);
		}

		if (next) {
			next.setAttribute('aria-label', nextMonth);
			next.setAttribute('title', nextMonth);
		}
	}

	function clearValidationMessage(field) {
		var wrapper = field.closest('.bellepopups-field');
		var message = wrapper ? wrapper.querySelector('[data-bellepopups-validation-message]') : null;

		if (wrapper) {
			wrapper.classList.remove('bellepopups-field--invalid');
		}

		if (message) {
			message.remove();
		}
	}

	function showValidationMessage(field) {
		var wrapper = field.closest('.bellepopups-field');
		var message = wrapper ? wrapper.querySelector('[data-bellepopups-validation-message]') : null;
		var text = field.validationMessage || strings.fieldInvalid || 'Review this field before saving.';

		if (!wrapper) {
			return;
		}

		wrapper.classList.add('bellepopups-field--invalid');

		if (!message) {
			message = document.createElement('p');
			message.className = 'bellepopups-field__error';
			message.setAttribute('data-bellepopups-validation-message', '');
			wrapper.appendChild(message);
		}

		message.textContent = text;
	}

	function revealInvalidField(field) {
		var step = field.closest('.bellepopups-editor-step');
		var form = field.closest('.bellepopups-form');
		var panel = field.closest('[data-bellepopups-editor-panel]');

		showValidationMessage(field);

		if (form && panel) {
			activateEditorPanel(form, panel.getAttribute('data-bellepopups-editor-panel'), false);
		}

		if (step) {
			step.scrollIntoView({ behavior: 'smooth', block: 'start' });
		} else {
			field.scrollIntoView({ behavior: 'smooth', block: 'center' });
		}

		window.setTimeout(function () {
			field.focus({ preventScroll: true });
			field.scrollIntoView({ behavior: 'smooth', block: 'center' });
		}, 180);
	}

	function revealFirstInvalidField(form) {
		var firstInvalid = form.querySelector(':invalid');

		if (!firstInvalid) {
			return false;
		}

		revealInvalidField(firstInvalid);

		return true;
	}

	function getEditorPanelTitle(panel) {
		return panel ? panel.querySelector('.bellepopups-editor-step__title') : null;
	}

	function scrollToEditorPanelTitle(title) {
		var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;

		if (title && typeof title.scrollIntoView === 'function') {
			title.scrollIntoView({
				behavior: reduceMotion ? 'auto' : 'smooth',
				block: 'start'
			});
		}
	}

	function activateEditorPanel(form, panelKey, focusTarget) {
		var tabsRoot = form.querySelector('[data-bellepopups-editor-tabs]');
		var tabs = tabsRoot ? Array.prototype.slice.call(tabsRoot.querySelectorAll('[data-bellepopups-editor-tab]')) : [];
		var panels = Array.prototype.slice.call(form.querySelectorAll('[data-bellepopups-editor-panel]'));
		var activeTab = null;
		var activePanel = null;

		if (!panelKey || !tabs.length || !panels.length) {
			return;
		}

		tabs.forEach(function (tab) {
			var isActive = tab.getAttribute('data-bellepopups-editor-tab') === panelKey;

			tab.classList.toggle('is-active', isActive);
			tab.setAttribute('aria-selected', isActive ? 'true' : 'false');
			tab.tabIndex = isActive ? 0 : -1;

			if (isActive) {
				activeTab = tab;
			}
		});

		panels.forEach(function (panelItem) {
			var isActive = panelItem.getAttribute('data-bellepopups-editor-panel') === panelKey;

			panelItem.hidden = !isActive;

			if (isActive) {
				activePanel = panelItem;
			}
		});

		if (activePanel) {
			window.requestAnimationFrame(function () {
				activePanel.querySelectorAll('[data-bellepopups-type-thumbnail-frame]').forEach(function (frame) {
					layoutCanonicalPreviewFrame(frame);
				});
			});
		}

		if (focusTarget === true && activeTab) {
			activeTab.focus({ preventScroll: true });
		} else if (focusTarget === 'heading' && activePanel) {
			var title = getEditorPanelTitle(activePanel);

			if (title) {
				title.focus({ preventScroll: true });
				scrollToEditorPanelTitle(title);
			}
		}
	}

	function bindEditorTabs(form) {
		var tabsRoot = form.querySelector('[data-bellepopups-editor-tabs]');
		var tabs = tabsRoot ? Array.prototype.slice.call(tabsRoot.querySelectorAll('[data-bellepopups-editor-tab]')) : [];

		if (!tabs.length) {
			return;
		}

		function getCurrentIndex() {
			var selectedIndex = tabs.findIndex(function (tab) {
				return tab.getAttribute('aria-selected') === 'true';
			});

			return selectedIndex >= 0 ? selectedIndex : 0;
		}

		function activateTabAt(index) {
			var nextIndex = (index + tabs.length) % tabs.length;
			var nextTab = tabs[nextIndex];

			if (nextTab) {
				activateEditorPanel(form, nextTab.getAttribute('data-bellepopups-editor-tab'), true);
			}
		}

		tabs.forEach(function (tab) {
			tab.addEventListener('click', function () {
				activateEditorPanel(form, tab.getAttribute('data-bellepopups-editor-tab'), false);
			});

			tab.addEventListener('keydown', function (event) {
				var currentIndex = getCurrentIndex();

				if (event.key === 'ArrowRight') {
					event.preventDefault();
					activateTabAt(currentIndex + 1);
				} else if (event.key === 'ArrowLeft') {
					event.preventDefault();
					activateTabAt(currentIndex - 1);
				} else if (event.key === 'Home') {
					event.preventDefault();
					activateTabAt(0);
				} else if (event.key === 'End') {
					event.preventDefault();
					activateTabAt(tabs.length - 1);
				}
			});
		});

		activateEditorPanel(form, tabs[getCurrentIndex()].getAttribute('data-bellepopups-editor-tab'), false);
		tabsRoot.setAttribute('data-bellepopups-editor-tabs-ready', 'true');
	}

	function bindStepNavigation(form) {
		var tabsRoot = form.querySelector('[data-bellepopups-editor-tabs]');
		var tabs = tabsRoot ? Array.prototype.slice.call(tabsRoot.querySelectorAll('[data-bellepopups-editor-tab]')) : [];

		if (!tabs.length) {
			return;
		}

		function getCurrentIndex() {
			var selectedIndex = tabs.findIndex(function (tab) {
				return tab.getAttribute('aria-selected') === 'true';
			});

			return selectedIndex >= 0 ? selectedIndex : 0;
		}

		form.addEventListener('click', function (event) {
			var target = event.target;
			var button = target instanceof HTMLElement ? target.closest('[data-bellepopups-step-nav]') : null;
			var direction = button ? button.getAttribute('data-bellepopups-step-nav') : '';
			var currentIndex = getCurrentIndex();
			var nextIndex = direction === 'next' ? currentIndex + 1 : currentIndex - 1;
			var nextTab = tabs[nextIndex];

			if (!button || !form.contains(button)) {
				return;
			}

			event.preventDefault();

			if (!nextTab) {
				return;
			}

			activateEditorPanel(form, nextTab.getAttribute('data-bellepopups-editor-tab'), 'heading');
		});
	}

	function bindStepValidation(form) {
		var invalidRevealScheduled = false;

		form.addEventListener('invalid', function (event) {
			var field = event.target;

			if (!(field instanceof HTMLElement)) {
				return;
			}

			event.preventDefault();

			if (invalidRevealScheduled) {
				showValidationMessage(field);
				return;
			}

			invalidRevealScheduled = true;
			revealInvalidField(field);

			window.setTimeout(function () {
				invalidRevealScheduled = false;
			}, 800);
		}, true);

		form.querySelectorAll('input, textarea, select').forEach(function (field) {
			field.addEventListener('input', function () {
				if (field.checkValidity()) {
					clearValidationMessage(field);
				}
			});

			field.addEventListener('change', function () {
				if (field.checkValidity()) {
					clearValidationMessage(field);
				}
			});
		});

		form.querySelectorAll('[type="submit"]').forEach(function (button) {
			button.addEventListener('click', function (event) {
				if (revealFirstInvalidField(form)) {
					event.preventDefault();
				}
			});
		});
	}

	function serializeGlobalSaveState(form) {
		var ignored = [
			'action',
			'bellepopups_action',
			'bellepopups_save_campaign_nonce',
			'campaign_id',
			'global_save_token',
			'save_intent',
			'status',
			'_wp_http_referer'
		];
		var values = {};

		new FormData(form).forEach(function (value, key) {
			if (ignored.indexOf(key) !== -1) {
				return;
			}

			if (!values[key]) {
				values[key] = [];
			}

			values[key].push(value && typeof value === 'object' && 'name' in value ? value.name : String(value));
		});

		Object.keys(values).forEach(function (key) {
			values[key].sort();
		});

		return JSON.stringify(Object.keys(values).sort().map(function (key) {
			return [key, values[key]];
		}));
	}

	function getCampaignStatusValue(form) {
		var status = form.querySelector('[name="status"]');

		return status ? status.value : '';
	}

	function getPositiveCampaignId(value) {
		var parsed = Number(value);

		return Number.isSafeInteger(parsed) && parsed > 0 ? parsed : 0;
	}

	function replaceCampaignEditUrl(editUrl) {
		var currentUrl;
		var nextUrl;

		if (!editUrl || !window.history || !window.history.replaceState) {
			return;
		}

		try {
			currentUrl = new URL(window.location.href);
			nextUrl = new URL(editUrl, currentUrl);
			currentUrl.searchParams.forEach(function (value, key) {
				if (!nextUrl.searchParams.has(key)) {
					nextUrl.searchParams.append(key, value);
				}
			});
			window.history.replaceState(window.history.state, '', nextUrl.href);
		} catch (error) {
			// Keep the saved campaign ID even if an invalid URL cannot be applied.
		}
	}

	function bindGlobalSave(form) {
		var actions = form.querySelector('[data-bellepopups-editor-actions]');
		var saveButton = form.querySelector('[data-bellepopups-global-save]');
		var saveLabel = form.querySelector('[data-bellepopups-global-save-label]');
		var status = form.querySelector('[data-bellepopups-save-status]');
		var campaignId = form.querySelector('[name="campaign_id"]');
		var statusField = form.querySelector('[name="status"]');
		var baseline = '';
		var baselineStatus = '';
		var saving = false;

		if (!actions || !saveButton || !saveLabel || !campaignId) {
			return;
		}

		function isExistingCampaign() {
			return parseInt(campaignId.value || '0', 10) > 0;
		}

		function setStatus(message, type) {
			if (!status) {
				return;
			}

			status.textContent = message || '';
			status.classList.toggle('is-success', type === 'success');
			status.classList.toggle('is-error', type === 'error');
		}

		function hasGlobalChanges() {
			return serializeGlobalSaveState(form) !== baseline;
		}

		function hasAnyUnsavedChanges() {
			return hasGlobalChanges() || getCampaignStatusValue(form) !== baselineStatus;
		}

		function updateState() {
			var dirty = hasGlobalChanges();

			saveButton.disabled = saving || !dirty;
			saveButton.setAttribute('aria-disabled', saveButton.disabled ? 'true' : 'false');
			form.setAttribute('data-bellepopups-dirty', hasAnyUnsavedChanges() ? 'true' : 'false');
			if (!saving) {
				saveLabel.textContent = isExistingCampaign() ? strings.saveChanges || 'Save changes' : strings.saveDraft || 'Save draft';
			}
		}

		function save() {
			var payload;
			var intent;
			var submittedSnapshot;
			var submittedCampaignId;
			var submittedStatus;

			if (saving || !hasGlobalChanges()) {
				return;
			}

			saving = true;
			actions.setAttribute('aria-busy', 'true');
			saveButton.disabled = true;
			saveLabel.textContent = strings.saving || 'Saving...';
			setStatus('', '');
			submittedSnapshot = serializeGlobalSaveState(form);
			submittedCampaignId = getPositiveCampaignId(campaignId.value);
			submittedStatus = getCampaignStatusValue(form);
			payload = new FormData(form);
			intent = isExistingCampaign() ? 'save_changes' : 'save_draft';
			payload.delete('bellepopups_action');
			payload.set('action', 'bellepopups_save_campaign');
			payload.set('save_intent', intent);

			window.fetch(strings.ajaxUrl || window.ajaxurl || '', {
				method: 'POST',
				credentials: 'same-origin',
				body: payload
			}).then(function (response) {
				return response.json().catch(function () {
					return null;
				});
			}).then(function (result) {
				var data = result && result.data ? result.data : {};
				var savedCampaignId;

				if (!result || !result.success) {
					throw new Error(data.message || strings.saveError || 'The campaign could not be saved. Please try again.');
				}

				savedCampaignId = getPositiveCampaignId(data.campaign_id);
				if (!savedCampaignId || (submittedCampaignId && savedCampaignId !== submittedCampaignId)) {
					throw new Error(strings.saveError || 'The campaign could not be saved. Please try again.');
				}

				if (!submittedCampaignId) {
					campaignId.value = String(savedCampaignId);
					replaceCampaignEditUrl(data.edit_url);
					if (statusField && data.status !== undefined && getCampaignStatusValue(form) === submittedStatus) {
						statusField.value = String(data.status);
						statusField.dispatchEvent(new Event('change', { bubbles: true }));
					}
				}

				baseline = submittedSnapshot;
				baselineStatus = data.status !== undefined ? String(data.status) : baselineStatus;
				setStatus(data.message || (intent === 'save_draft' ? strings.draftSaved || 'Draft saved.' : strings.changesSaved || 'Changes saved.'), 'success');
			}).catch(function (error) {
				setStatus(error && error.message ? error.message : strings.saveError || 'The campaign could not be saved. Please try again.', 'error');
			}).then(function () {
				saving = false;
				actions.setAttribute('aria-busy', 'false');
				updateState();
			});
		}

		baseline = serializeGlobalSaveState(form);
		baselineStatus = getCampaignStatusValue(form);
		updateState();

		form.addEventListener('input', updateState);
		form.addEventListener('change', updateState);
		form.addEventListener('bellepopups:persisted-state-change', updateState);
		saveButton.addEventListener('click', save);

		document.addEventListener('keydown', function (event) {
			if ((event.ctrlKey || event.metaKey) && String(event.key).toLowerCase() === 's') {
				event.preventDefault();
				save();
			}
		});

		window.addEventListener('beforeunload', function (event) {
			if (!form.bellepopupsFinalSubmitting && hasAnyUnsavedChanges()) {
				event.preventDefault();
				event.returnValue = strings.unsavedChanges || 'You have unsaved campaign changes.';
				return event.returnValue;
			}
		});
	}

	document.querySelectorAll('[data-bellepopups-display-scope]').forEach(function (select) {
		syncPageRuleField(select);
		select.addEventListener('change', function () {
			syncPageRuleField(select);
		});
	});

	document.querySelectorAll('[data-bellepopups-location-picker]').forEach(function (picker) {
		bindLocationPicker(picker);
	});

	document.addEventListener('mousedown', function (event) {
		if (!isLocationPickerContext(event.target)) {
			closeLocationPickers(null, false);
		}
	});

	document.querySelectorAll('[data-bellepopups-trigger-type]').forEach(function (select) {
		syncTimingFields(select);
		select.addEventListener('change', function () {
			syncTimingFields(select);
		});
	});

	document.querySelectorAll('[data-bellepopups-frequency-type]').forEach(function (select) {
		syncFrequencyFields(select);
		select.addEventListener('change', function () {
			syncFrequencyFields(select);
		});
	});

	document.querySelectorAll('.bellepopups-form').forEach(function (form) {
		var liveInputs = form.querySelectorAll([
			'[name="title"]',
			'[name="type"]',
			'[name="status"]',
			'[name="message"]',
			'[name="top_label"]',
			'[name="highlight_text"]',
			'[name="highlight_size"]',
			'[name="highlight_weight"]',
			'[name="highlight_color"]',
			'[name="button_enabled"]',
			'[name="button_text"]',
			'[name="button_url"]',
			'[name="button_target"]',
			'[name="trust_text"]',
			'[name="bg_color"]',
			'[name="title_color"]',
			'[name="text_color"]',
			'[name="accent_color"]',
			'[name="button_text_color"]',
			'[name="close_color"]',
			'[name="corner_style"]',
			'[name="campaign_format"]',
			'[name="button_radius"]',
			'[name="style_preset"]',
			'[name="typography_preset"]',
			'[name="animation"]',
			'[name="text_alignment"]',
			'[name="image_id"]',
			'[name="image_layout"]',
			'[name="image_position_x"]',
			'[name="image_position_y"]',
			'[name="image_frame_size"]',
			'[name="mobile_image_height"]',
			'[name="mobile_image_position_x"]',
			'[name="mobile_image_position_y"]',
			'[name="image_overlay"]',
			'[name="image_overlay_color"]',
			'[name="display_scope"]',
			'[name="page_ids[]"]',
			'[name="start_date"]',
			'[name="end_date"]',
			'[data-bellepopups-datepicker]',
			'[name="trigger_type"]',
			'[name="delay_seconds"]',
			'[name="scroll_percent"]',
			'[name="frequency_type"]',
			'[name="frequency_days"]',
			'[name="device_scope"]'
		].join(', '));
		var testButton = form.querySelector('[data-bellepopups-test-trigger]');
		var testRoot = document.querySelector('[data-bellepopups-test-preview]');
		var mobilePreviewButton = document.querySelector('[data-bellepopups-mobile-preview-trigger]');

		bindImagePicker(form);
		bindImageLayoutCompatibility(form);
		bindImageDependentControls(form);
		bindImageFramingControls(form);
		bindCtaSuggestions(form);
		bindColorControls(form);
		bindStylePresets(form);
		bindDatepickers(form);
		bindPreviewDeviceSelector(form);
		bindEditorTabs(form);
		bindStepNavigation(form);
		bindStepValidation(form);
		syncButtonEnabledState(form);
		syncFormExperience(form);
		bindGlobalSave(form);
		form.querySelectorAll('[data-bellepopups-type-thumbnail]').forEach(function (thumbnail) {
			var data = {};

			try {
				data = JSON.parse(thumbnail.getAttribute('data-bellepopups-type-thumbnail-config') || '{}');
			} catch (error) {
				data = {};
			}

			renderTemplateThumbnail(thumbnail, data);
		});

		liveInputs.forEach(function (input) {
			input.addEventListener('input', function () {
				syncFormExperience(form);
			});
			input.addEventListener('change', function () {
				syncFormExperience(form);
			});
		});

		if (testButton) {
			testButton.addEventListener('click', function () {
				closeOpenOverlays('preview');
				openTestPreview(form, testButton);
			});
		}

		if (mobilePreviewButton) {
			mobilePreviewButton.addEventListener('click', function () {
				var mobilePreview = form.querySelector('[data-bellepopups-live-preview]');

				closeOpenOverlays('preview');
				setPreviewWidth(mobilePreview);
				setPreviewDevice(mobilePreview, 'mobile', false);
				openTestPreview(form, mobilePreviewButton);
			});
		}

		if (testRoot) {
			testRoot.querySelectorAll('[data-bellepopups-test-close], [data-bellepopups-test-overlay]').forEach(function (control) {
				control.addEventListener('click', function () {
					resetPreviewRoot(testRoot);
				});
			});
		}

		form.addEventListener('submit', function (event) {
			closeOpenOverlays(null);

			if (revealFirstInvalidField(form)) {
				event.preventDefault();
				return;
			}

			syncButtonEnabledState(form);
			syncCampaignFormatField(form);
			form.bellepopupsFinalSubmitting = true;
		});
	});

	document.querySelectorAll('.bellepopups-admin--campaigns').forEach(function (admin) {
		var listPreviewRoot = admin.querySelector('[data-bellepopups-list-preview-root]');

		if (!listPreviewRoot) {
			return;
		}

		admin.querySelectorAll('[data-bellepopups-list-preview-trigger]').forEach(function (trigger) {
			trigger.addEventListener('click', function () {
				var rawData = trigger.getAttribute('data-bellepopups-list-preview') || '{}';
				var data = {};

				try {
					data = JSON.parse(rawData);
				} catch (error) {
					data = {};
				}

				openListPreview(listPreviewRoot, data, trigger);
			});
		});

		admin.querySelectorAll('[data-bellepopups-campaign-action]').forEach(function (action) {
			action.addEventListener('click', function (event) {
				if (action.getAttribute('aria-disabled') === 'true') {
					event.preventDefault();
					return;
				}

				action.setAttribute('aria-disabled', 'true');
			});
		});

		listPreviewRoot.querySelectorAll('[data-bellepopups-list-preview-close], [data-bellepopups-list-preview-overlay]').forEach(function (control) {
			control.addEventListener('click', function () {
				resetPreviewRoot(listPreviewRoot);
			});
		});
	});

	window.addEventListener('resize', function () {
		document.querySelectorAll('[data-bellepopups-preview-frame], [data-bellepopups-template-thumbnail-frame], [data-bellepopups-type-thumbnail-frame]').forEach(function (frame) {
			layoutCanonicalPreviewFrame(frame);
		});
	});

	document.addEventListener('keydown', function (event) {
		if (event.key === 'Escape') {
			closeInteractivePreviews(null);
		}
	});

	document.querySelectorAll('.bellepopups-admin--presets').forEach(function (admin) {
		var filters = admin.querySelectorAll('[data-bellepopups-template-filter]');
		var cards = admin.querySelectorAll('[data-bellepopups-template-card]');
		var templatePreviewRoot = admin.querySelector('[data-bellepopups-template-preview-root]');

		admin.querySelectorAll('[data-bellepopups-template-thumbnail]').forEach(function (thumbnail) {
			var data = {};

			try {
				data = JSON.parse(thumbnail.getAttribute('data-bellepopups-template-thumbnail-config') || '{}');
			} catch (error) {
				data = {};
			}

			renderTemplateThumbnail(thumbnail, data);
		});

		if (filters.length && cards.length) {
			var getCategoryTokens = function (value) {
				return (value || '').split(/\s+/).filter(Boolean);
			};

			var applyTemplateFilter = function (activeFilter) {
				var selected = activeFilter.getAttribute('data-bellepopups-template-filter') || 'all';

				filters.forEach(function (item) {
					var isActive = item === activeFilter;
					item.classList.toggle('is-active', isActive);
					item.setAttribute('aria-pressed', isActive ? 'true' : 'false');
				});

				cards.forEach(function (card) {
					var categories = getCategoryTokens(card.getAttribute('data-bellepopups-template-category'));
					card.hidden = selected !== 'all' && categories.indexOf(selected) === -1;
				});
			};

			filters.forEach(function (filter) {
				filter.addEventListener('click', function () {
					applyTemplateFilter(filter);
				});
			});
		}

		if (templatePreviewRoot) {
			admin.querySelectorAll('[data-bellepopups-template-preview-trigger]').forEach(function (trigger) {
				trigger.addEventListener('click', function () {
					var rawData = trigger.getAttribute('data-bellepopups-template-preview') || '{}';
					var data = {};

					try {
						data = JSON.parse(rawData);
					} catch (error) {
						data = {};
					}

					openTemplatePreview(templatePreviewRoot, data, trigger);
				});
			});

			templatePreviewRoot.querySelectorAll('[data-bellepopups-template-preview-close], [data-bellepopups-template-preview-overlay]').forEach(function (control) {
				control.addEventListener('click', function () {
					resetPreviewRoot(templatePreviewRoot);
				});
			});
		}

		admin.addEventListener('keydown', function (event) {
			var action = event.target.closest ? event.target.closest('.bellepopups-template-card__button[href]') : null;
			var isActionKey = event.key === 'Enter' || event.key === ' ' || event.key === 'Spacebar' || event.code === 'Enter' || event.code === 'Space' || event.keyCode === 13 || event.keyCode === 32;

			if (!action || !admin.contains(action) || !isActionKey) {
				return;
			}

			event.preventDefault();
			window.setTimeout(function () {
				window.location.href = action.href;
			}, 0);
		}, true);
	});
})();
