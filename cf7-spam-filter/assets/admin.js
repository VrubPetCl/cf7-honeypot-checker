document.addEventListener('DOMContentLoaded', () => {

	// Init toast container
	const toastContainer = document.createElement('div');
	toastContainer.id = 'cf7sf-toast-container';
	document.body.appendChild(toastContainer);

	function showToast(message, type = 'info') {
		const toast = document.createElement('div');
		toast.className = `cf7sf-toast ${type}`;
		toast.innerHTML = `<span>${message}</span> <span style="cursor:pointer;" onclick="this.parentElement.remove()">&times;</span>`;
		toastContainer.appendChild(toast);
		setTimeout(() => {
			if (document.body.contains(toast)) toast.remove();
		}, 3000);
	}

	function doAjax(action, data, onSuccess, onError) {
		const formData = new FormData();
		formData.append('action', action);
		// Find correct nonce for action
		let nonceKey = 'nonce';
		if (action.startsWith('cf7sf_')) {
			nonceKey = 'nonce_' + action.replace('cf7sf_', '');
		}
		formData.append('nonce', cf7sf[nonceKey] || cf7sf.nonce);

		for (const key in data) {
			formData.append(key, data[key]);
		}

		fetch(cf7sf.ajax_url, {
			method: 'POST',
			body: formData
		})
		.then(res => res.json())
		.then(res => {
			if (res.success) {
				if(onSuccess) onSuccess(res.data);
			} else {
				if(onError) onError(res.data);
				else showToast(res.data || 'Error', 'error');
			}
		})
		.catch(err => {
			console.error(err);
			if(onError) onError(err);
			else showToast('Network error', 'error');
		});
	}

	// debounce helper
	function debounce(func, wait) {
		let timeout;
		return function(...args) {
			clearTimeout(timeout);
			timeout = setTimeout(() => func.apply(this, args), wait);
		};
	}

	// Add Rule
	const rulesList = document.getElementById('cf7sf-rules-list');
	const template = document.getElementById('cf7sf-rule-template');

	document.getElementById('cf7sf-add-rule-btn').addEventListener('click', () => {
		const clone = template.content.cloneNode(true);

		const emptyState = document.getElementById('cf7sf-empty-state');
		if(emptyState) emptyState.remove();

		rulesList.appendChild(clone);
		const newRule = rulesList.lastElementChild;
		newRule.scrollIntoView({ behavior: 'smooth', block: 'center' });
		newRule.querySelector('.cf7sf-label-input').focus();
		initRuleEvents(newRule);
	});

	// Field Selector Logic
	function renderFieldsDropdown(card) {
		const dropdown = card.querySelector('.cf7sf-fields-dropdown');
		const currentFields = JSON.parse(card.querySelector('.cf7sf-fields-data').value || '["*"]');
		const hasAll = currentFields.includes('*');

		let html = `
			<div class="cf7sf-dropdown-item" data-val="*">
				<input type="checkbox" ${hasAll ? 'checked' : ''}>
				<span>All Fields (*)</span>
			</div>
			<div class="cf7sf-dropdown-divider"></div>
		`;

		const fieldsData = window.cf7sfFieldsData || {};
		const keys = Object.keys(fieldsData);

		if (keys.length === 0) {
			html += `<div style="padding:10px; font-size:12px; color:#666;">No fields found.</div>`;
		} else {
			keys.forEach(key => {
				const forms = fieldsData[key].join(', ');
				const isChecked = !hasAll && currentFields.includes(key);
				html += `
					<div class="cf7sf-dropdown-item" data-val="${key}">
						<input type="checkbox" ${isChecked ? 'checked' : ''}>
						<span>${key}</span>
						<span class="cf7sf-dropdown-meta">${forms}</span>
					</div>
				`;
			});
		}

		dropdown.innerHTML = html;

		// Bind click events on dropdown items
		dropdown.querySelectorAll('.cf7sf-dropdown-item').forEach(item => {
			item.addEventListener('click', (e) => {
				e.preventDefault();
				const val = item.getAttribute('data-val');
				updateRuleFields(card, val);
			});
		});
	}

	function updateRuleFields(card, clickedVal) {
		let currentFields = JSON.parse(card.querySelector('.cf7sf-fields-data').value || '["*"]');

		if (clickedVal === '*') {
			currentFields = ['*'];
		} else {
			// Remove * if present
			currentFields = currentFields.filter(f => f !== '*');

			if (currentFields.includes(clickedVal)) {
				// remove
				currentFields = currentFields.filter(f => f !== clickedVal);
			} else {
				// add
				currentFields.push(clickedVal);
			}

			if (currentFields.length === 0) {
				currentFields = ['*'];
			}
		}

		card.querySelector('.cf7sf-fields-data').value = JSON.stringify(currentFields);

		// Update chips UI
		const chipsWrap = card.querySelector('.cf7sf-fields-chips');
		if (currentFields.includes('*')) {
			chipsWrap.innerHTML = `<span class="cf7sf-chip cf7sf-chip-all" data-val="*">&times; all fields</span>`;
		} else {
			chipsWrap.innerHTML = currentFields.map(f => `<span class="cf7sf-chip" data-val="${f}">&times; ${f}</span>`).join('');
		}

		// Re-render dropdown checkboxes to reflect new state
		renderFieldsDropdown(card);
	}

	// Document level click to close dropdowns & handle chip removal
	document.addEventListener('click', (e) => {
		// Close dropdowns
		if (!e.target.closest('.cf7sf-fields-selector')) {
			document.querySelectorAll('.cf7sf-fields-selector').forEach(sel => sel.classList.remove('is-open'));
		}

		// Remove chip
		if (e.target.closest('.cf7sf-chip')) {
			const chip = e.target.closest('.cf7sf-chip');
			const val = chip.getAttribute('data-val');
			const card = chip.closest('.cf7sf-rule-card');
			if (card && val !== '*') {
				updateRuleFields(card, val);
			}
		}
	});

	let lastFocusedRule = null;

	function initRuleEvents(card) {
		const ruleId = card.dataset.ruleId;

		// Focus tracking for sidebar
		card.addEventListener('click', () => lastFocusedRule = card);
		card.addEventListener('focusin', () => lastFocusedRule = card);

		// Toggle Enable
		const toggle = card.querySelector('.cf7sf-enabled-toggle');
		toggle.addEventListener('change', () => {
			if (toggle.checked) {
				card.classList.remove('is-disabled');
			} else {
				card.classList.add('is-disabled');
			}

			if (card.dataset.ruleId) {
				doAjax('cf7sf_toggle_rule', { id: card.dataset.ruleId, enabled: toggle.checked }, () => {
					// showToast(toggle.checked ? 'Rule enabled' : 'Rule disabled', 'success');
				});
			}
		});

		// Fields Selector
		const fieldsSelector = card.querySelector('.cf7sf-fields-selector');
		fieldsSelector.addEventListener('click', (e) => {
			if (e.target.closest('.cf7sf-chip') || e.target.closest('.cf7sf-fields-dropdown')) return;

			// Close others
			document.querySelectorAll('.cf7sf-fields-selector').forEach(sel => {
				if (sel !== fieldsSelector) sel.classList.remove('is-open');
			});

			fieldsSelector.classList.toggle('is-open');
			if (fieldsSelector.classList.contains('is-open')) {
				renderFieldsDropdown(card);
			}
		});

		// Match Type placeholder
		const matchType = card.querySelector('.cf7sf-match-type');
		const patternInput = card.querySelector('.cf7sf-pattern-input');

		const updatePlaceholder = () => {
			const placeholders = {
				'regex': '[\\x{0400}-\\x{04FF}]',
				'contains': 'casino',
				'starts_with': '[FREE]',
				'ends_with': '.ru',
				'exact': 'spammer@domain.com',
				'domain': '.ru'
			};
			patternInput.placeholder = placeholders[matchType.value] || '';
		};
		matchType.addEventListener('change', updatePlaceholder);
		updatePlaceholder(); // init

		// Regex validation
		const validateRegex = debounce((val) => {
			if (matchType.value !== 'regex' || val.trim() === '') {
				card.querySelector('.cf7sf-regex-indicator').innerHTML = '';
				card.classList.remove('is-error');
				return;
			}

			doAjax('cf7sf_validate_regex', { pattern: val }, (data) => {
				const ind = card.querySelector('.cf7sf-regex-indicator');
				if (data.valid) {
					ind.innerHTML = '<span class="dashicons dashicons-yes-alt" style="color:var(--cf7sf-success)"></span>';
					card.classList.remove('is-error');
				} else {
					ind.innerHTML = `<span class="dashicons dashicons-warning" style="color:var(--cf7sf-danger)" title="${data.error}"></span>`;
					card.classList.add('is-error');
				}
			});
		}, 400);

		patternInput.addEventListener('input', () => validateRegex(patternInput.value));
		matchType.addEventListener('change', () => validateRegex(patternInput.value));

		// Test Rule
		const testBtn = card.querySelector('.cf7sf-test-btn');
		const testPanel = card.querySelector('.cf7sf-tester-panel');
		const testInput = card.querySelector('.cf7sf-tester-input');
		const testResult = card.querySelector('.cf7sf-result-badge');

		testBtn.addEventListener('click', () => {
			testPanel.style.display = testPanel.style.display === 'none' ? 'block' : 'none';
			if (testPanel.style.display === 'block') {
				testInput.focus();
			}
		});

		const runTest = debounce(() => {
			const val = testInput.value;
			if (!val) {
				testResult.textContent = 'Waiting for input...';
				testResult.className = 'cf7sf-result-badge';
				return;
			}

			if (matchType.value === 'regex') {
				doAjax('cf7sf_test_rule', { match_type: 'regex', pattern: patternInput.value, test_value: val }, (res) => {
					if (res.matched) {
						testResult.innerHTML = '✓ MATCH';
						testResult.className = 'cf7sf-result-badge cf7sf-result-match';
					} else {
						testResult.innerHTML = '✗ NO MATCH';
						testResult.className = 'cf7sf-result-badge cf7sf-result-no-match';
					}
				});
			} else {
				// Client side test for non-regex
				let matched = false;
				const v = val.toLowerCase();
				const p = patternInput.value.toLowerCase();
				switch (matchType.value) {
					case 'contains': matched = v.includes(p); break;
					case 'starts_with': matched = v.startsWith(p); break;
					case 'ends_with': matched = v.endsWith(p); break;
					case 'exact': matched = (v === p); break;
					case 'domain':
						const extracted = v.split('@').pop().trim();
						matched = extracted.endsWith(p.trim()) || extracted === p.trim().replace(/^\./, '');
						break;
				}
				if (matched) {
					testResult.innerHTML = '✓ MATCH';
					testResult.className = 'cf7sf-result-badge cf7sf-result-match';
				} else {
					testResult.innerHTML = '✗ NO MATCH';
					testResult.className = 'cf7sf-result-badge cf7sf-result-no-match';
				}
			}
		}, 300);

		testInput.addEventListener('input', runTest);
		patternInput.addEventListener('input', runTest);
		matchType.addEventListener('change', runTest);

		// Delete
		const deleteInit = card.querySelector('.cf7sf-delete-init');
		const deleteConfirm = card.querySelector('.cf7sf-delete-confirm-wrap');
		const deleteYes = card.querySelector('.cf7sf-delete-yes');
		const deleteNo = card.querySelector('.cf7sf-delete-no');

		deleteInit.addEventListener('click', () => {
			deleteInit.style.display = 'none';
			deleteConfirm.style.display = 'flex';
		});
		deleteNo.addEventListener('click', () => {
			deleteConfirm.style.display = 'none';
			deleteInit.style.display = 'inline-block';
		});
		deleteYes.addEventListener('click', () => {
			const id = card.dataset.ruleId;
			if (id) {
				doAjax('cf7sf_delete_rule', { id }, () => {
					card.remove();
					showToast('Rule deleted', 'success');
					if (rulesList.children.length === 0) {
						// could show empty state again
					}
				});
			} else {
				card.remove(); // just unsaved
			}
		});

		// Save
		const saveBtn = card.querySelector('.cf7sf-save-rule-btn');
		saveBtn.addEventListener('click', () => {
			if (card.classList.contains('is-error')) {
				showToast('Fix errors before saving', 'error');
				return;
			}

			const ruleData = {
				id: card.dataset.ruleId,
				enabled: toggle.checked,
				fields: JSON.parse(card.querySelector('.cf7sf-fields-data').value),
				match_type: matchType.value,
				pattern: patternInput.value,
				label: card.querySelector('.cf7sf-label-input').value,
				created_at: card.querySelector('.cf7sf-created-at-data') ? card.querySelector('.cf7sf-created-at-data').value : ''
			};

			saveBtn.textContent = 'Saving...';
			saveBtn.disabled = true;

			doAjax('cf7sf_save_rule', { rule: JSON.stringify(ruleData) }, (res) => {
				card.dataset.ruleId = res.rule.id;
				card.classList.remove('is-new');
				const newBadge = card.querySelector('.cf7sf-badge-new');
				if (newBadge) newBadge.remove();

				showToast('Rule saved', 'success');
			}, () => {
				showToast('Save failed. Try again.', 'error');
			});

			setTimeout(() => {
				saveBtn.textContent = 'Save Rule';
				saveBtn.disabled = false;
			}, 500);
		});

		// Duplicate
		const dupBtn = card.querySelector('.cf7sf-duplicate-btn');
		dupBtn.addEventListener('click', () => {
			const clone = card.cloneNode(true);
			clone.dataset.ruleId = ''; // clear ID
			clone.classList.add('is-new');

			// append New badge
			if (!clone.querySelector('.cf7sf-badge-new')) {
				const badge = document.createElement('span');
				badge.className = 'cf7sf-badge cf7sf-badge-new';
				badge.textContent = 'New — not saved yet';
				clone.querySelector('.cf7sf-label-wrap').appendChild(badge);
			}

			// Clear created at timestamp for duplicates so they get a new one
			if (clone.querySelector('.cf7sf-created-at-data')) {
				clone.querySelector('.cf7sf-created-at-data').value = '';
			}

			// fix inputs states that cloneNode might not catch perfectly
			clone.querySelector('.cf7sf-enabled-toggle').checked = toggle.checked;
			clone.querySelector('.cf7sf-label-input').value = card.querySelector('.cf7sf-label-input').value + ' (Copy)';
			clone.querySelector('.cf7sf-match-type').value = matchType.value;
			clone.querySelector('.cf7sf-pattern-input').value = patternInput.value;
			clone.querySelector('.cf7sf-fields-data').value = card.querySelector('.cf7sf-fields-data').value;

			// reset tester
			clone.querySelector('.cf7sf-tester-panel').style.display = 'none';
			clone.querySelector('.cf7sf-tester-input').value = '';
			clone.querySelector('.cf7sf-result-badge').textContent = 'Waiting for input...';
			clone.querySelector('.cf7sf-result-badge').className = 'cf7sf-result-badge';

			rulesList.appendChild(clone);
			clone.scrollIntoView({ behavior: 'smooth', block: 'center' });
			initRuleEvents(clone);
		});

		// Drag and Drop
		const handle = card.querySelector('.cf7sf-rule-drag-handle');

		handle.addEventListener('mousedown', () => {
			card.draggable = true;
		});
		handle.addEventListener('mouseup', () => {
			card.draggable = false;
		});

		card.addEventListener('dragstart', (e) => {
			card.classList.add('is-dragging');
			e.dataTransfer.effectAllowed = 'move';
			// Firefox requires data to be set
			e.dataTransfer.setData('text/plain', card.dataset.ruleId);
		});

		card.addEventListener('dragend', () => {
			card.classList.remove('is-dragging');
			card.draggable = false;

			// Save order
			const ids = Array.from(rulesList.querySelectorAll('.cf7sf-rule-card')).map(c => c.dataset.ruleId).filter(id => id);
			doAjax('cf7sf_reorder_rules', { ids: JSON.stringify(ids) }, () => {
				showToast('Order saved', 'success');
			});
		});

		card.addEventListener('dragover', (e) => {
			e.preventDefault();
			const draggingCard = rulesList.querySelector('.is-dragging');
			if (!draggingCard || draggingCard === card) return;

			const box = card.getBoundingClientRect();
			const offset = e.clientY - box.top - box.height / 2;

			if (offset < 0) {
				rulesList.insertBefore(draggingCard, card);
			} else {
				rulesList.insertBefore(draggingCard, card.nextSibling);
			}
		});
	}

	// Init existing rules
	document.querySelectorAll('.cf7sf-rule-card').forEach(initRuleEvents);

	// Honeypot Save
	document.getElementById('cf7sf-save-honeypot').addEventListener('click', () => {
		const msg = document.getElementById('cf7sf-honeypot-msg').value;
		const url = document.getElementById('cf7sf-honeypot-url').value;

		doAjax('cf7sf_save_honeypot', { msg, url }, () => {
			showToast('Honeypot settings saved', 'success');
		});
	});

	// Sidebar field chips click
	document.getElementById('cf7sf-scraped-fields-container').addEventListener('click', (e) => {
		if (e.target.classList.contains('cf7sf-field-chip')) {
			if (!lastFocusedRule) {
				showToast('Click a rule first to add fields to it.', 'info');
				return;
			}
			const val = e.target.getAttribute('data-field');
			updateRuleFields(lastFocusedRule, val);
			// Blink effect
			const wrap = lastFocusedRule.querySelector('.cf7sf-fields-selector');
			wrap.style.borderColor = 'var(--cf7sf-accent)';
			setTimeout(() => wrap.style.borderColor = '', 500);
		}
	});

	// Rescan Forms
	document.getElementById('cf7sf-rescan-btn').addEventListener('click', () => {
		doAjax('cf7sf_rescan_fields', {}, (data) => {
			window.cf7sfFieldsData = data.fields;

			const container = document.getElementById('cf7sf-scraped-fields-container');
			const keys = Object.keys(data.fields);

			if (keys.length === 0) {
				container.innerHTML = '<p>No fields found.</p>';
			} else {
				container.innerHTML = keys.map(k => `<span class="cf7sf-field-chip" data-field="${k}" title="Used in: ${data.fields[k].join(', ')}">${k}</span>`).join('');
			}

			showToast(`${keys.length} fields found across ${data.form_count} forms.`, 'success');
		});
	});

	// Clear Log
	const clearLogInit = document.getElementById('cf7sf-clear-log-init');
	const clearLogConfirmWrap = document.getElementById('cf7sf-clear-log-confirm-wrap');
	const clearLogYes = document.getElementById('cf7sf-clear-log-yes');
	const clearLogNo = document.getElementById('cf7sf-clear-log-no');

	if (clearLogInit && clearLogConfirmWrap) {
		clearLogInit.addEventListener('click', () => {
			clearLogInit.style.display = 'none';
			clearLogConfirmWrap.style.display = 'inline-flex';
		});

		clearLogNo.addEventListener('click', () => {
			clearLogConfirmWrap.style.display = 'none';
			clearLogInit.style.display = 'inline-block';
		});

		clearLogYes.addEventListener('click', () => {
			doAjax('cf7sf_clear_log', {}, () => {
				document.getElementById('cf7sf-log-tbody').innerHTML = '<tr><td colspan="6" class="cf7sf-log-empty">Nothing blocked yet.</td></tr>';
				showToast('Log cleared', 'success');
				clearLogConfirmWrap.style.display = 'none';
				clearLogInit.style.display = 'inline-block';
			});
		});
	}

});
