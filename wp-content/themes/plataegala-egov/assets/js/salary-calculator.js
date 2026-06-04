/**
 * Salary Calculator JavaScript
 */

(function($) {
	'use strict';

	const SalaryCalculator = {
		currentStep: 1,
		totalSteps: 4,
		cookiePrefix: 'salary_calc_',
		cookieExpireDays: 1,

		/**
		 * Inițializare calculator
		 */
		init: function() {
			this.bindEvents();
			this.restoreStep1Data();
			this.loadFromCookies();

			const savedStep = parseInt(this.getCookie('current_step'));
			if (savedStep && savedStep > 1) {
				this.goToStep(savedStep); // goToStep apelează deja updateProgress()
			} else {
				this.updateProgress();
			}

			const $tbody = jQuery('.function-row').closest('tbody');
			this.updateFunctionRowActions($tbody);
		},

		/**
		 * Bind evenimente
		 */
		bindEvents: function() {
			const self = this;

			// Navigare înainte
			$(document).on('click', '.btn-next', function(e) {
				e.preventDefault();
				const nextStep = parseInt($(this).data('next'));
				if (self.validateCurrentStep()) {
					self.saveStepData();
					self.goToStep(nextStep);
				}
			});

			// Navigare înapoi
			$(document).on('click', '.btn-back', function(e) {
				e.preventDefault();
				const backStep = parseInt($(this).data('back'));
				self.clearFieldErrors($('.calc-step.active'));
				self.clearProgressWarning(self.currentStep);
				self.goToStep(backStep);
			});

			// Adaugă rând funcție
			$(document).on('click', '.btn-add-row, #add-function-row', function(e) {
				e.preventDefault();
				const $tbody = $('#functions-container tbody');

				self.addFunctionRow();
				self.updateFunctionRowActions($tbody);
			});

			// Adaugă rând funcție MANUAL
			$(document).on('click', '#add-manual-function-row', function(e) {
				e.preventDefault();
				const $tbody = $('#functions-container tbody');

				self.addManualFunctionRow();
				self.updateFunctionRowActions($tbody);
			});

			// Șterge rând funcție
			$(document).on('click', '.btn-remove-row', function(e) {
				e.preventDefault();
				const $container = $('#functions-container');
				const $row = $(this).closest('.function-row');
				const visibleRows = $container.find('.function-row:visible').length;

				if (visibleRows <= 1) {
					// Ultimul rând — resetează câmpurile în loc să-l șteargă
					$row.find('select').each(function() {
						$(this).val('').trigger('change');
					});
					$row.find('input[type="text"]').val('');
				} else {
					$row.remove();
					self.updateRowNumbers();
					self.updateFunctionRowActions($container);
				}
			});

			// schimbare grupa din select in input text
			$(document).on('change', '.group-level', function() {
				let selected_level = $(this).val();
				if( selected_level === 'new-group' ){
					$(this).parent().append(`
						<div class="input-with-reset">
							<input type="text" name="group_level[]" class="group-level form-control" placeholder="" required>
							<button type="button" class="btn-reset-field" title="Reset">
								<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><path d="M183.1 137.4C170.6 124.9 150.3 124.9 137.8 137.4C125.3 149.9 125.3 170.2 137.8 182.7L275.2 320L137.9 457.4C125.4 469.9 125.4 490.2 137.9 502.7C150.4 515.2 170.7 515.2 183.2 502.7L320.5 365.3L457.9 502.6C470.4 515.1 490.7 515.1 503.2 502.6C515.7 490.1 515.7 469.8 503.2 457.3L365.8 320L503.1 182.6C515.6 170.1 515.6 149.8 503.1 137.3C490.6 124.8 470.3 124.8 457.8 137.3L320.5 274.7L183.1 137.4z"/></svg>
							</button>
						</div>
					`);
					$(this).parent().find('.select2').remove();
					$(this).parent().find('input').focus();
					$(this).remove();
				}
			});

			// schimbare nivel din select in input text
			$(document).on('change', '.education-level', function() {
				let selected_level = $(this).val();
				if( selected_level === 'new-level' ){
					$(this).parent().append(`
						<div class="input-with-reset">
							<input type="text" name="education_level[]" class="education-level form-control" placeholder="" required>
							<button type="button" class="btn-reset-field" title="Reset">
								<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><path d="M183.1 137.4C170.6 124.9 150.3 124.9 137.8 137.4C125.3 149.9 125.3 170.2 137.8 182.7L275.2 320L137.9 457.4C125.4 469.9 125.4 490.2 137.9 502.7C150.4 515.2 170.7 515.2 183.2 502.7L320.5 365.3L457.9 502.6C470.4 515.1 490.7 515.1 503.2 502.6C515.7 490.1 515.7 469.8 503.2 457.3L365.8 320L503.1 182.6C515.6 170.1 515.6 149.8 503.1 137.3C490.6 124.8 470.3 124.8 457.8 137.3L320.5 274.7L183.1 137.4z"/></svg>
							</button>
						</div>
					`);
					$(this).parent().find('.select2').remove();
					$(this).parent().find('input').focus();
					$(this).remove();
				}
			});

			// Curăță eroarea inline când user-ul selectează o funcție validă din Select2.
			// Early-return dacă nu există eroare → zero side-effect pe restul logicii.
			$(document).on('select2:select', '.function-group', function() {
				const $td = $(this).closest('td');
				if (!$td.find('.input-message.destructive').length) return;
				const val = $(this).val();
				if (val && String(val).trim() !== '') {
					self.clearFieldErrors($td);
				}
			});

			// Curăță eroarea inline când user-ul tastează într-o funcție manuală (input.input-name).
			$(document).on('input', '.input-name', function() {
				const $td = $(this).closest('td');
				if (!$td.find('.input-message.destructive').length) return;
				const val = $(this).val();
				if (val && String(val).trim() !== '') {
					self.clearFieldErrors($td);
				}
			});

			// Curăță eroarea inline pe inputurile numerice Step 3 (după ce user-ul tastează ceva valid)
			$(document).on('input', '#salary-data-tbody input[type="number"]', function() {
				const $td = $(this).closest('td');
				if (!$td.find('.input-message.destructive').length) return;
				const val = $(this).val().trim();
				if (val !== '' && !isNaN(Number(val)) && parseFloat(val) >= 0) {
					self.clearFieldErrors($td);
				}
			});

			// Reset input → select cu opțiuni implicite
			$(document).on('click', '.btn-reset-field', function() {
				const $cell = $(this).closest('.item-group, .item-level');
				const fieldClass = $cell.hasClass('item-group') ? '.group-level' : '.education-level';
				$cell.find('.input-with-reset').remove();
				const $select = $('#function-row-template').find(fieldClass).clone();
				$select.removeClass('select2-hidden-accessible').removeAttr('style').removeData();
				$cell.find('.select2-container').remove();
				$cell.append($select);
				initSelect2($cell);
			});

			// Click pe progress step
			$(document).on('click', '.progress-step', function () {
				$(this).addClass('pulse');
				setTimeout(() => $(this).removeClass('pulse'), 400);

				const targetStep = parseInt($(this).data('step'));
				const currentStep = SalaryCalculator.currentStep;

				if (targetStep === currentStep) return;

				// ⬅️ Mergem înapoi → fără validări
				if (targetStep < currentStep) {
					SalaryCalculator.goToStep(targetStep);
					return;
				}

				// ➡️ Mergem înainte → validăm TOȚI pașii intermediari
				for (let step = currentStep; step < targetStep; step++) {
					SalaryCalculator.currentStep = step;

					if (!SalaryCalculator.validateCurrentStep()) {
						// oprim dacă un pas nu e valid
						SalaryCalculator.currentStep = step;
						return;
					}

					SalaryCalculator.saveStepData();
				}

				SalaryCalculator.goToStep(targetStep);
			});


			// Restart calculator
			$(document).on('click', '#restart-calculator', function(e) {
				e.preventDefault();
				$('#restart-confirm-box').show();
			});
			$(document).on('click', '#restart-confirm-btn', function(e) {
				e.preventDefault();
				self.clearAllCookies();
				location.reload();
			});


			// Salvează progresul manual
			$(document).on('click', '.btn-save-progress', function(e) {
				e.preventDefault();
				const step = parseInt($(this).data('step'));

				if (self.validateCurrentStep()) {
					self.saveStepData();
					self.showSaveNotification();
				}
			});

			// Printeaza raport
			$(document).on('click', '#print-report', function(e) {
				e.preventDefault();
				self.printReport();
			});

			// Download raport
			$(document).on('click', '#download-report', function(e) {
				e.preventDefault();
				self.downloadReport();

				// const salaryType = self.getCookie('step2_salary_type');
			});
		},

		/**
		 * Validare step curent
		 */
		validateCurrentStep: function() {
			const step = this.currentStep;

			switch(step) {
				case 1:
					return this.validateStep1();
				case 2:
					return this.validateStep2();
				case 3:
					return this.validateStep3();
				default:
					return true;
			}
		},

		// -------------------------------------------------------------------------
		// Helpers validare
		// -------------------------------------------------------------------------

		setFieldError: function($td, message) {
			const $select2 = $td.find('.select2-container');
			const $input   = $td.find('input:not(.select2-search__field), select:not(.select2-hidden-accessible)').first();
			const icon     = '<span class="icon"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M12 2C6.477 2 2 6.477 2 12s4.477 10 10 10 10-4.477 10-10S17.523 2 12 2zm0 5a1 1 0 0 1 1 1v4a1 1 0 1 1-2 0V8a1 1 0 0 1 1-1zm0 8a1 1 0 1 1 0 2 1 1 0 0 1 0-2z" fill="currentColor"/></svg></span>';
			const $msg     = $('<div class="input-message destructive">' + icon + message + '</div>');

			$td.find('.input-message').remove();

			if ($select2.length) {
				$select2.addClass('is-invalid');
				$select2.parent().addClass('has-error');
				$select2.after($msg);
			} else if ($input.length) {
				$input.addClass('is-invalid');
				$input.after($msg);
				$input.parent().addClass('has-error');
			}
		},

		clearFieldErrors: function($container) {
			$container.find('.is-invalid').removeClass('is-invalid');
			$container.find('.input-message').remove();
			$container.find('.has-error').removeClass('has-error');
		},

		setProgressWarning: function(step, type) {
			$('.progress-step[data-step="' + step + '"]')
				.removeClass('has-warning has-info')
				.addClass('has-' + type);
		},

		clearProgressWarning: function(step) {
			$('.progress-step[data-step="' + step + '"]').removeClass('has-warning has-info');
		},

		// -------------------------------------------------------------------------

		/**
		 * Validare Step 1 - Funcții
		 */
		validateStep1: function() {
			const self = this;
			const i18n = salaryCalcData.i18n;
			const $step = $('.calc-step-1');
			const $rows = $('.function-row:visible');
			let valid = true;

			self.clearFieldErrors($step);
			self.clearProgressWarning(1);

			if (!$rows.length) {
				this.showValidationMessage(i18n.min_functions, 'error');
				return false;
			}

			if ($rows.length < 2) {
				self.setProgressWarning(1, 'info');
				self.showValidationMessage(i18n.warning_min_2_functions, 'info');
				return false;
			}

			$rows.each(function() {
				const $row       = $(this);
				const $funcTd    = $row.find('.item-name');
				const $groupTd   = $row.find('.item-group');
				const $levelTd   = $row.find('.item-level');
				const funcVal    = $row.find('.function-group, .input-name').first().val();
				const groupVal   = $row.find('.group-level').val();
				const levelVal   = $row.find('.education-level').val();

				if (!funcVal || funcVal.trim() === '') {
					self.setFieldError($funcTd, i18n.field_function_empty);
					valid = false;
				}
			});

			if (!valid) {
				self.setProgressWarning(1, 'warning');
				// Toast eliminat: erorile inline pe câmpuri sunt suficiente pentru a comunica problema
			}

			return valid;
		},

		/**
		 * Validare Step 2 - Tip salariu
		 */
		validateStep2: function() {
			const i18n = salaryCalcData.i18n;
			const salaryType = $('input[name="salary_type"]:checked').val();

			this.clearProgressWarning(2);

			if (!salaryType) {
				this.setProgressWarning(2, 'warning');
				this.showValidationMessage(i18n.warning_salary_type, 'warning');
				return false;
			}

			return true;
		},

		/**
		 * Validare Step 3 - Date salariale
		 */
		validateStep3: function() {
			const self = this;
			const i18n = salaryCalcData.i18n;
			const $tbody = $('#salary-data-tbody');
			let isValid = true;

			self.clearFieldErrors($tbody);
			self.clearProgressWarning(3);

			$tbody.find('input[type="number"]').each(function() {
				const $input    = $(this);
				const $td       = $input.closest('td');
				const fieldType = $input.data('field');
				const val       = $input.val().trim();
				const isSalary  = fieldType === 'salary_avg' || fieldType === 'salary_median';

				if (val === '') {
					const msg = isSalary ? i18n.field_salary_empty : i18n.field_number_empty;
					self.setFieldError($td, msg);
					isValid = false;
					return;
				}

				if (isNaN(Number(val)) || val === '') {
					const msg = isSalary ? i18n.field_salary_invalid : i18n.field_number_invalid;
					self.setFieldError($td, msg);
					isValid = false;
					return;
				}

				if (parseFloat(val) < 0) {
					const msg = isSalary ? i18n.field_salary_invalid : i18n.field_number_invalid;
					self.setFieldError($td, msg);
					isValid = false;
				}
			});

			if (!isValid) {
				self.setProgressWarning(3, 'warning');
				// Toast eliminat: erorile inline pe câmpuri sunt suficiente pentru a comunica problema
			}

			return isValid;
		},

		/**
		 * Navighează la un step + transition
		 */
		goToStep: function(stepNumber) {
			const $current = $('.calc-step.active');
			const $next = $('.calc-step-' + stepNumber);

			if ($current.length) {
				$current
					.removeClass('active')
					.fadeOut(200, () => {
						$next
							.fadeIn(300)
							.addClass('active');
					});
			} else {
				$next.fadeIn(300).addClass('active');
			}

			this.currentStep = stepNumber;
			this.setCookie('current_step', stepNumber);
			this.updateProgress();

			// Funnel tracking — one ping per step entry (1..4).
			if (window.plataegalaStats && stepNumber >= 1 && stepNumber <= 4) {
				window.plataegalaStats.send('funnel', 'step_' + stepNumber);
			}

			if (stepNumber === 3) {
				this.prepareStep3();
				this.showStep3Info();
			}
			else if (stepNumber === 4) {
				this.prepareStep3();
				this.generateReport();
			}

			setTimeout( () => {
				$('html, body').animate({
					scrollTop: $('#salary-calculator').offset().top - 40
				}, 250);
			}, 500);
		},


		/**
		 * Update progress indicator
		 */
		updateProgress: function() {
			// Update data-progress attribute
			$('.progress-steps-container').attr('data-progress', this.currentStep);

			// Update progress indicator
			$('.progress-step').each((index, el) => {
				const stepNum = parseInt($(el).data('step'));

				if (stepNum < this.currentStep) {
					$(el).addClass('completed').removeClass('active');
				} else if (stepNum === this.currentStep) {
					$(el).addClass('active').removeClass('completed');

					// 🔹 PASUL 4 → completed direct
					if (stepNum === 4) {
						$(el).addClass('completed');
					} else {
						$(el).addClass('active');
					}

				} else {
					$(el).removeClass('active completed');
				}
			});
		},

		/**
		 * Adaugă rând funcție
		 */
		addFunctionRow: function () {
			const $container = $('#functions-container');
			const $template  = $('#function-row-template');

			const index = $container.find('.function-row:visible').length;

			const $row = $template.clone(false).show();

			// data-row correct
			$row.attr('data-row', index).removeAttr('id').removeAttr('data-template');

			// curăță artefactele Select2 moștenite din clonare
			$row.find('.select2-container').remove();
			$row.find('select').removeClass('select2-hidden-accessible').removeAttr('style').removeData();

			// reset values — group/level default la prima opțiune reală
			$row.find('select').val('');
			$row.find('.group-level').val('fara-grupa');
			$row.find('.education-level').val('fara-nivel');

			// adaugă în DOM
			$container.append($row);

			// init select2 DOAR pe selecturile din rândul nou
			initSelect2($row);


			this.updateRowNumbers();
			this.updateFunctionRowActions($container);
		},

		/**
		 * Adaugă rând funcție manual
		 */
		addManualFunctionRow: function() {
			const $i18n = salaryCalcData.i18n;
			const $container = $('#functions-container');
			const $template = $('#function-row-template');

			const $newRow = $template.clone(false).show();
			$newRow.removeAttr('id').removeAttr('data-template');

			// curăță artefactele Select2 moștenite din clonare
			$newRow.find('.select2-container').remove();
			$newRow.find('select').removeClass('select2-hidden-accessible').removeAttr('style').removeData();

			// group manual
			$newRow.find('.item-name').empty().append(`
				<input
					type="text"
					name="function_group[]"
					class="input-name form-control"
					placeholder="${$i18n.placeholder_manual_function_name}"
					autocomplete="off"
					data-bwignore="true"
					data-1p-ignore
					data-lpignore="true"
					required
				>
			`);


			$newRow.find('.function-name').remove();

			// group/level default la prima opțiune reală
			const $group_level = $newRow.find('.group-level');
			$group_level.val('fara-grupa');

			const $level = $newRow.find('.education-level');
			$level.val('fara-nivel');

			$container.append($newRow);

			initSelect2($newRow);

			this.updateRowNumbers();
			this.updateFunctionRowActions($container);
		},

		/**
		 * Update butoane de ștergere
		 */
		updateRemoveButtons: function() {
			$('.btn-remove-row').show();
		},

		updateRowNumbers: function () {
			$('.function-row:visible').each(function (i) {
				$(this)
					.attr('data-row', i)
					.find('.item-nr span')
					.text(i + 1);
			});
		},

		updateFunctionRowActions: function($scope) {
			if (!$scope || !$scope.length) {
				$scope = $('#functions-container');
			}

			const $rows = $scope.find('.function-row:visible');

			$rows.each(function () {
				$(this).find('.btn-remove-row').show();
			});
		},


		/**
		 * Pregătește Step 3 - generează tabelul
		 */
		prepareStep3: function() {
			const functions = this.getSelectedFunctions();
			const salaryType = $('input[name="salary_type"]:checked').val();
			const $tbody = $('#salary-data-tbody');

			if( salaryType === 'ambele' ) {
				$tbody.addClass('both-comparison');
			} else {
				$tbody.removeClass('both-comparison');
			}

			// Generează rândurile
			$tbody.empty();

			functions.forEach((func, index) => {
				const row = this.createDataTableRow(func, index, salaryType);
				$tbody.append(row);
			});

			// Încarcă date salvate (dacă există)
			this.loadStep3Data();
		},

		showStep3Info: function () {
			const salaryType = $('input[name="salary_type"]:checked').val();

			if(salaryType === 'ambele' ) {
				$('.help-text__avg-info').show();
				$('.help-text__median-info').show();
			}
			if(salaryType === 'median' ) {
				$('.help-text__avg-info').hide();
				$('.help-text__median-info').show();
			}
			if(salaryType === 'mediu' ) {
				$('.help-text__avg-info').show();
				$('.help-text__median-info').hide();
			}
		},

		/**
		 * Creează rând pentru tabelul de date
		 */
		createDataTableRow: function(func, index, salaryType) {
			const rowId = 'func-' + index;
			const i18n = salaryCalcData.i18n;

			let salaryInputs = '';

			if( salaryType === 'mediu' ) {
				$('.item--median').hide();
				$('.item--mediu').show();
			} else if( salaryType === 'median' ) {
				$('.item--mediu').hide();
				$('.item--median').show();
			} else  {
				$('.item--mediu').show();
				$('.item--median').show();
			}

			const phEmp = i18n.placeholder_employees_count || '';
			const phSal = i18n.placeholder_salary_amount || '';

			if (salaryType === 'mediu') {
				// Doar salariu mediu
				salaryInputs = `
                    <td class="item item--data"><input type="number" class="form-control text-center" placeholder="${phEmp}" name="employees_f[]" data-row="${index}" data-gender="f" data-field="employees" min="0" step="1" required></td>
                    <td class="item item--data"><input type="number" class="form-control text-end" placeholder="${phSal}" name="salary_avg_f[]" data-row="${index}" data-gender="f" data-field="salary_avg" min="0" step="0.01" required></td>
                    <td class="item item--data"><input type="number" class="form-control text-center" placeholder="${phEmp}" name="employees_m[]" data-row="${index}" data-gender="m" data-field="employees" min="0" step="1" required></td>
                    <td class="item item--data"><input type="number" class="form-control text-end" placeholder="${phSal}" name="salary_avg_m[]" data-row="${index}" data-gender="m" data-field="salary_avg" min="0" step="0.01" required></td>
                `;
			} else if (salaryType === 'median') {
				// Doar salariu median
				salaryInputs = `
                    <td class="item item--data"><input type="number" class="form-control text-center" placeholder="${phEmp}" name="employees_f[]" data-row="${index}" data-gender="f" data-field="employees" min="0" step="1" required></td>
                    <td class="item item--data"><input type="number" class="form-control text-end" placeholder="${phSal}" name="salary_median_f[]" data-row="${index}" data-gender="f" data-field="salary_median" min="0" step="0.01" required></td>
                    <td class="item item--data"><input type="number" class="form-control text-center" placeholder="${phEmp}" name="employees_m[]" data-row="${index}" data-gender="m" data-field="employees" min="0" step="1" required></td>
                    <td class="item item--data"><input type="number" class="form-control text-end" placeholder="${phSal}" name="salary_median_m[]" data-row="${index}" data-gender="m" data-field="salary_median" min="0" step="0.01" required></td>
                `;
			} else if (salaryType === 'ambele') {
				// Atât mediu cât și median
				salaryInputs = `
                    <td class="item item--data"><input type="number" class="form-control text-center" placeholder="${phEmp}" name="employees_f[]" data-row="${index}" data-gender="f" data-field="employees" min="0" step="1" required></td>
                    <td class="item item--data"><input type="number" class="form-control text-end" placeholder="${phSal}" name="salary_avg_f[]" data-row="${index}" data-gender="f" data-field="salary_avg" min="0" step="0.01" required></td>
                    <td class="item item--data"><input type="number" class="form-control text-end" placeholder="${phSal}" name="salary_median_f[]" data-row="${index}" data-gender="f" data-field="salary_median" min="0" step="0.01" required></td>
                    <td class="item item--data"><input type="number" class="form-control text-center" placeholder="${phEmp}" name="employees_m[]" data-row="${index}" data-gender="m" data-field="employees" min="0" step="1" required></td>
                    <td class="item item--data"><input type="number" class="form-control text-end" placeholder="${phSal}" name="salary_avg_m[]" data-row="${index}" data-gender="m" data-field="salary_avg" min="0" step="0.01" required></td>
                    <td class="item item--data"><input type="number" class="form-control text-end" placeholder="${phSal}" name="salary_median_m[]" data-row="${index}" data-gender="m" data-field="salary_median" min="0" step="0.01" required></td>
                `;
			}

			return `
                <tr id="${rowId}" data-func-id="${func.id}">
                	<td class="item-nr"><span>${index+1}</span></td>
                    <td class="completed-name">
                    	<div class="rounded-3 bg-light px-3 py-2">
							<span class="completed-item p-0 d-block">${this.formatClearTitles( func.functionName )}</span>
							<small>${i18n.groupLabel}: ${func.levelGroup}</small> | <small>${i18n.levelLabel}: ${func.levelName}</small>
						</div>
					</td>
                    ${salaryInputs}
                </tr>
            `;
		},

		/**
		 * Obține funcțiile selectate din Step 1
		 */
		getSelectedFunctions: function() {
			const functions = [];

			$('.function-row:not([data-template])').filter(function() {
				return this.style.display !== 'none';
			}).each(function(index) {
				const $row = $(this);

				// Verifică dacă grupa este select sau input manual
				const $groupEl = $row.find('.function-group, .input-name').first();
				const isManualGroup = $groupEl.is('input');

				const groupVal = $groupEl.val();
				const groupText = isManualGroup
					? groupVal
					: $groupEl.find('option:selected').text();


				const funcVal = $row.find('.function-name').val() || '';
				const funcText = $row.find('.function-name option:selected').text() || '';

				const $levelEl = $row.find('.education-level');
				const isManualLevel = $levelEl.is('input');
				const levelVal = $levelEl.val();
				const levelText = isManualLevel
					? levelVal
					: $levelEl.find('option:selected').text();

				const $groupElM = $row.find('.group-level');
				const isManualGroupLevel = $groupElM.is('input');
				const groupLevelVal = $groupElM.val();
				const groupLevelText = isManualGroupLevel
					? groupLevelVal
					: $groupElM.find('option:selected').text();

				functions.push({
					id: index,
					group: groupVal,
					groupName: groupText,
					groupType: isManualGroup ? 'manual' : 'select',
					function: funcVal,
					functionName: funcText || groupText, // Fallback la groupText dacă funcția e goală
					level: levelVal,
					levelName: levelText,
					levelGroup: groupLevelText
				});
			});

			return functions;
		},

		/**
		 * Generează raportul final
		 */
		generateReport: function() {
			// Funnel: count this as a completed flow.
			if (window.plataegalaStats) {
				window.plataegalaStats.send('funnel', 'completed');
			}

			const data = this.collectAllData();
			const salaryType = data[0]?.salaryType;

			let html = '';

			// 🔹 CAZUL "AMBELE" → TABURI
			if (salaryType === 'ambele') {
				const i18n = salaryCalcData.i18n;

				// ===== SALARIU MEDIU =====
				const avgData = this.mapDataForReport(data, 'avg');
				const avgAnalysis = this.analyzeData(avgData);

				// ===== SALARIU MEDIAN =====
				const medianData = this.mapDataForReport(data, 'median');
				const medianAnalysis = this.analyzeData(medianData);

				html = `
					<ul class="nav nav-pills nav-fill bg-info rounded" id="salaryTabs" role="tablist">
						<li class="nav-item" role="presentation">
							<button class="nav-link d-inline-flex align-items-center justify-content-center fw-bold active"
								id="avg-tab"
								data-bs-toggle="tab"
								data-bs-target="#avg-tab-pane"
								type="button"
								role="tab"
								aria-controls="avg-tab-pane"
								aria-selected="true">
								${i18n.averageSalary}
							</button>
						</li>
						<li class="nav-item" role="presentation">
							<button class="nav-link d-inline-flex align-items-center justify-content-center fw-bold"
								id="median-tab"
								data-bs-toggle="tab"
								data-bs-target="#median-tab-pane"
								type="button"
								role="tab"
								aria-controls="median-tab-pane"
								aria-selected="false">
								${i18n.medianSalary}
							</button>
						</li>
					</ul>

					<div class="tab-content" id="salaryTabsContent">
						<div class="tab-pane fade show active"
							id="avg-tab-pane"
							role="tabpanel"
							aria-labelledby="avg-tab"
							tabindex="0">
							${this.buildReportIntro('avg')}
							${this.buildReportHTML(avgAnalysis)}
						</div>

						<div class="tab-pane fade"
							id="median-tab-pane"
							role="tabpanel"
							aria-labelledby="median-tab"
							tabindex="0">
							${this.buildReportIntro('median')}
							${this.buildReportHTML(medianAnalysis)}
						</div>
					</div>
				`;

			} else {
				// 🔹 CAZ NORMAL (mediu SAU median)
				const analysis = this.analyzeData(data);
				const salaryType = analysis.salaryType;
				if( salaryType === 'mediu' ) {
					html = this.buildReportIntro('avg');
				}
				if( salaryType === 'median' ) {
					html = this.buildReportIntro('median');
				}
				html += this.buildReportHTML(analysis);

			}

			$('#report-container').html(html);
			this.initTooltips(document.getElementById('report-container'));
		},

		/**
		 * Afișează notificare salvare
		 */
		showSaveNotification: function() {
			// Verifică dacă există deja notificare
			if ($('.save-notification').length) {
				$('.save-notification').remove();
			}

			const $i81n = salaryCalcData.i18n;

			const $notification = $(`
                <div class="save-notification alert bg-primary fixed-bottom shadow rounded-0 text-white">
                	<div class="d-flex align-items-center justify-content-center">
						<span class="notification-icon">
							<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path fill-rule="evenodd" clip-rule="evenodd" d="M15.5268 5.3979C15.8593 5.68885 15.893 6.19426 15.602 6.52677L8.60201 14.5268C8.45621 14.6934 8.24787 14.7922 8.02657 14.7995C7.80528 14.8069 7.59083 14.7222 7.43427 14.5656L4.43427 11.5656C4.12185 11.2532 4.12185 10.7467 4.43427 10.4343C4.74669 10.1219 5.25322 10.1219 5.56564 10.4343L7.96098 12.8296L14.3979 5.47316C14.6888 5.14065 15.1942 5.10696 15.5268 5.3979Z" fill="currentColor"/></svg>
						</span>
						<span class="notification-text">${$i81n.saving_progress}</span>
					</div>
                    <div class="notification-progress">
                        <div class="notification-progress-bar bg-white"></div>
                    </div>
                </div>
            `);
			$('body').append($notification);

			// Animație apariție
			setTimeout(() => {
				$notification.addClass('show');
			}, 10);

			// Start progress bar animation
			setTimeout(() => {
				$notification.find('.notification-progress-bar').addClass('animate');
			}, 100);

			// Ascunde după 2 secunde (sincronizat cu progress bar)
			setTimeout(() => {
				$notification.removeClass('show');
				setTimeout(() => {
					$notification.remove();
				}, 300);
			}, 3200);
		},

		/**
		 * Afișează mesaj de validare (info, warning, error)
		 */
		showValidationMessage: function(message, type = 'info') {
			// Verifică dacă există deja mesaj
			if ($('.validation-message').length) {
				$('.validation-message').remove();
			}

			let icon = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 2C6.48603 2 2 6.48604 2 12C2 17.514 6.48603 22 12 22C17.514 22 22 17.514 22 12C22 6.48604 17.514 2 12 2ZM12 3.5C16.7033 3.5 20.5 7.2967 20.5 12C20.5 16.7033 16.7033 20.5 12 20.5C7.29669 20.5 3.5 16.7033 3.5 12C3.5 7.2967 7.29669 3.5 12 3.5ZM12 7C11.7348 7 11.4804 7.10536 11.2929 7.29289C11.1054 7.48043 11 7.73478 11 8C11 8.26522 11.1054 8.51957 11.2929 8.70711C11.4804 8.89464 11.7348 9 12 9C12.2652 9 12.5196 8.89464 12.7071 8.70711C12.8946 8.51957 13 8.26522 13 8C13 7.73478 12.8946 7.48043 12.7071 7.29289C12.5196 7.10536 12.2652 7 12 7ZM11.9883 10.4893C11.7895 10.4924 11.6002 10.5742 11.4617 10.7169C11.3233 10.8595 11.2471 11.0513 11.25 11.25V16.75C11.2486 16.8494 11.267 16.9481 11.304 17.0403C11.3411 17.1325 11.3961 17.2164 11.4659 17.2872C11.5357 17.358 11.6188 17.4142 11.7105 17.4526C11.8022 17.4909 11.9006 17.5107 12 17.5107C12.0994 17.5107 12.1978 17.4909 12.2895 17.4526C12.3812 17.4142 12.4643 17.358 12.5341 17.2872C12.6039 17.2164 12.6589 17.1325 12.696 17.0403C12.733 16.9481 12.7514 16.8494 12.75 16.75V11.25C12.7514 11.1496 12.7327 11.05 12.6949 10.957C12.6571 10.8639 12.6011 10.7795 12.53 10.7085C12.459 10.6376 12.3745 10.5816 12.2814 10.5439C12.1883 10.5063 12.0887 10.4877 11.9883 10.4893Z" fill="currentColor"/></svg>';
			let bgClass = 'bg-success';
			let closeIcon = '<svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">\n' +
				'<path d="M16.4526 2.90777C16.2876 2.91167 16.1307 2.98071 16.0164 3.09982L9.99997 9.11626L3.98354 3.09982C3.92528 3.03983 3.85558 2.99214 3.77855 2.95957C3.70153 2.927 3.61876 2.91021 3.53513 2.91021C3.41075 2.91024 3.2892 2.94738 3.18604 3.01688C3.08289 3.08637 3.00281 3.18507 2.95606 3.30033C2.9093 3.41559 2.898 3.54218 2.9236 3.66391C2.9492 3.78563 3.01053 3.89694 3.09975 3.98361L9.11619 10.0001L3.09975 16.0165C3.03977 16.0741 2.99188 16.1431 2.95889 16.2194C2.9259 16.2957 2.90847 16.3779 2.90763 16.461C2.90678 16.5442 2.92253 16.6266 2.95396 16.7036C2.9854 16.7806 3.03187 16.8506 3.09067 16.9094C3.14947 16.9682 3.21941 17.0146 3.29639 17.0461C3.37338 17.0775 3.45586 17.0932 3.53901 17.0924C3.62216 17.0916 3.7043 17.0741 3.78063 17.0411C3.85697 17.0082 3.92595 16.9603 3.98354 16.9003L9.99997 10.8838L16.0164 16.9003C16.074 16.9603 16.143 17.0082 16.2193 17.0411C16.2956 17.0741 16.3778 17.0916 16.4609 17.0924C16.5441 17.0932 16.6266 17.0775 16.7036 17.0461C16.7805 17.0146 16.8505 16.9682 16.9093 16.9094C16.9681 16.8506 17.0146 16.7806 17.046 16.7036C17.0774 16.6266 17.0932 16.5442 17.0923 16.461C17.0915 16.3779 17.0741 16.2957 17.0411 16.2194C17.0081 16.1431 16.9602 16.0741 16.9002 16.0165L10.8838 10.0001L16.9002 3.98361C16.9911 3.89638 17.0535 3.78372 17.0792 3.6604C17.105 3.53709 17.0929 3.40887 17.0445 3.29256C16.9961 3.17625 16.9137 3.07727 16.8081 3.0086C16.7025 2.93994 16.5786 2.90479 16.4526 2.90777Z" fill="#E11A27"/>\n' +
				'</svg>\n'

			if (type === 'warning') {
				icon = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 2C6.48603 2 2 6.48604 2 12C2 17.514 6.48603 22 12 22C17.514 22 22 17.514 22 12C22 6.48604 17.514 2 12 2ZM12 3.5C16.7033 3.5 20.5 7.2967 20.5 12C20.5 16.7033 16.7033 20.5 12 20.5C7.29669 20.5 3.5 16.7033 3.5 12C3.5 7.2967 7.29669 3.5 12 3.5ZM12 7C11.7348 7 11.4804 7.10536 11.2929 7.29289C11.1054 7.48043 11 7.73478 11 8C11 8.26522 11.1054 8.51957 11.2929 8.70711C11.4804 8.89464 11.7348 9 12 9C12.2652 9 12.5196 8.89464 12.7071 8.70711C12.8946 8.51957 13 8.26522 13 8C13 7.73478 12.8946 7.48043 12.7071 7.29289C12.5196 7.10536 12.2652 7 12 7ZM11.9883 10.4893C11.7895 10.4924 11.6002 10.5742 11.4617 10.7169C11.3233 10.8595 11.2471 11.0513 11.25 11.25V16.75C11.2486 16.8494 11.267 16.9481 11.304 17.0403C11.3411 17.1325 11.3961 17.2164 11.4659 17.2872C11.5357 17.358 11.6188 17.4142 11.7105 17.4526C11.8022 17.4909 11.9006 17.5107 12 17.5107C12.0994 17.5107 12.1978 17.4909 12.2895 17.4526C12.3812 17.4142 12.4643 17.358 12.5341 17.2872C12.6039 17.2164 12.6589 17.1325 12.696 17.0403C12.733 16.9481 12.7514 16.8494 12.75 16.75V11.25C12.7514 11.1496 12.7327 11.05 12.6949 10.957C12.6571 10.8639 12.6011 10.7795 12.53 10.7085C12.459 10.6376 12.3745 10.5816 12.2814 10.5439C12.1883 10.5063 12.0887 10.4877 11.9883 10.4893Z" fill="currentColor"/></svg>';
				bgClass = 'bg-warning';
			} else if (type === 'error') {
				icon = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_1956_424)"><path d="M4.92849 4.92893C1.02953 8.8279 1.02953 15.1721 4.92849 19.0711C8.82745 22.97 15.1717 22.97 19.0706 19.0711C22.9696 15.1721 22.9696 8.82789 19.0706 4.92893C15.1717 1.02997 8.82745 1.02997 4.92849 4.92893ZM5.98915 5.98959C9.31489 2.66385 14.6842 2.66386 18.01 5.98959C21.3357 9.31533 21.3357 14.6847 18.01 18.0104C14.6842 21.3361 9.31489 21.3361 5.98915 18.0104C2.66341 14.6847 2.66341 9.31533 5.98915 5.98959ZM8.44814 8.46516C8.3098 8.60788 8.23377 8.79968 8.23675 8.99843C8.23973 9.19717 8.32147 9.38661 8.46402 9.52513L10.9389 12L8.46402 14.4749C8.39275 14.5442 8.33596 14.6269 8.29696 14.7183C8.25795 14.8097 8.2375 14.908 8.2368 15.0074C8.23609 15.1068 8.25515 15.2053 8.29286 15.2973C8.33057 15.3893 8.38619 15.4728 8.45647 15.5431C8.52675 15.6134 8.6103 15.669 8.70226 15.7067C8.79422 15.7444 8.89276 15.7635 8.99216 15.7628C9.09155 15.7621 9.18981 15.7416 9.28123 15.7026C9.37265 15.6636 9.4554 15.6068 9.52468 15.5355L11.9996 13.0607L14.4744 15.5355C14.5437 15.6068 14.6265 15.6636 14.7179 15.7026C14.8093 15.7416 14.9076 15.7621 15.007 15.7628C15.1063 15.7635 15.2049 15.7444 15.2968 15.7067C15.3888 15.669 15.4724 15.6134 15.5426 15.5431C15.6129 15.4728 15.6685 15.3893 15.7062 15.2973C15.744 15.2053 15.763 15.1068 15.7623 15.0074C15.7616 14.908 15.7412 14.8097 15.7022 14.7183C15.6631 14.6269 15.6064 14.5442 15.5351 14.4749L13.0602 12L15.5351 9.52513C15.6064 9.45584 15.6631 9.37309 15.7022 9.28167C15.7412 9.19025 15.7616 9.09199 15.7623 8.9926C15.763 8.89321 15.744 8.79467 15.7062 8.70271C15.6685 8.61075 15.6129 8.5272 15.5426 8.45691C15.4724 8.38663 15.3888 8.33102 15.2968 8.29331C15.2049 8.2556 15.1063 8.23654 15.007 8.23724C14.9076 8.23794 14.8093 8.25839 14.7179 8.2974C14.6265 8.33641 14.5437 8.3932 14.4744 8.46447L11.9996 10.9393L9.52468 8.46447C9.45472 8.39247 9.37101 8.33525 9.27853 8.29619C9.18604 8.25714 9.08666 8.23705 8.98627 8.23711C8.88587 8.23718 8.78651 8.25739 8.69408 8.29657C8.60164 8.33574 8.51801 8.39307 8.44814 8.46516Z" fill="currentColor"/></g><defs><clipPath id="clip0_1956_424"><rect width="24" height="24" fill="white"/></clipPath></defs></svg>';
				bgClass = 'bg-dark';
			} else if (type === 'info') {
				icon = '<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 2C6.48603 2 2 6.48604 2 12C2 17.514 6.48603 22 12 22C17.514 22 22 17.514 22 12C22 6.48604 17.514 2 12 2ZM12 3.5C16.7033 3.5 20.5 7.2967 20.5 12C20.5 16.7033 16.7033 20.5 12 20.5C7.29669 20.5 3.5 16.7033 3.5 12C3.5 7.2967 7.29669 3.5 12 3.5ZM12 7C11.7348 7 11.4804 7.10536 11.2929 7.29289C11.1054 7.48043 11 7.73478 11 8C11 8.26522 11.1054 8.51957 11.2929 8.70711C11.4804 8.89464 11.7348 9 12 9C12.2652 9 12.5196 8.89464 12.7071 8.70711C12.8946 8.51957 13 8.26522 13 8C13 7.73478 12.8946 7.48043 12.7071 7.29289C12.5196 7.10536 12.2652 7 12 7ZM11.9883 10.4893C11.7895 10.4924 11.6002 10.5742 11.4617 10.7169C11.3233 10.8595 11.2471 11.0513 11.25 11.25V16.75C11.2486 16.8494 11.267 16.9481 11.304 17.0403C11.3411 17.1325 11.3961 17.2164 11.4659 17.2872C11.5357 17.358 11.6188 17.4142 11.7105 17.4526C11.8022 17.4909 11.9006 17.5107 12 17.5107C12.0994 17.5107 12.1978 17.4909 12.2895 17.4526C12.3812 17.4142 12.4643 17.358 12.5341 17.2872C12.6039 17.2164 12.6589 17.1325 12.696 17.0403C12.733 16.9481 12.7514 16.8494 12.75 16.75V11.25C12.7514 11.1496 12.7327 11.05 12.6949 10.957C12.6571 10.8639 12.6011 10.7795 12.53 10.7085C12.459 10.6376 12.3745 10.5816 12.2814 10.5439C12.1883 10.5063 12.0887 10.4877 11.9883 10.4893Z" fill="currentColor"/></svg>';
				bgClass = 'bg-primary';
			}

			const $message = $(`
					<div class="validation-message save-notification align-items-center justify-content-center alert fixed-bottom shadow rounded-0 text-white ${bgClass}">
						<div class="d-flex align-items-center justify-content-center gap-1 gap-md-2">
							<span class="validation-icon">${icon}</span>
							<span class="validation-text">${message}</span>
						</div>
						<div class="notification-progress">
							<div class="notification-progress-bar bg-white"></div>
						</div>
					</div>
				`);

			$('body').append($message);

			// Animație apariție
			setTimeout(() => {
				$message.addClass('show d-flex');
			}, 10);

			setTimeout(() => {
				$message.find('.notification-progress-bar').addClass('animate');
			}, 100);

			// Click pe X pentru a închide
			$message.find('.validation-close').on('click', function() {
				$message.removeClass('show');
				setTimeout(() => {
					$message.remove();
				}, 300);
			});

			// Auto-ascundere după 2 secunde
			setTimeout(() => {
				if ($message.length) {
					$message.removeClass('show d-flex');
					setTimeout(() => {
						$message.remove();
					}, 300);
				}
			}, 4000);
		},

		/**
		 * Colectează toate datele
		 */
		collectAllData: function() {
			const functions = this.getSelectedFunctions();
			const salaryType = $('input[name="salary_type"]:checked').val();
			const data = [];

			functions.forEach((func, index) => {
				const $row = $('#func-' + index);

				const empF = parseFloat($row.find('[data-gender="f"][data-field="employees"]').val()) || 0;
				const empM = parseFloat($row.find('[data-gender="m"][data-field="employees"]').val()) || 0;

				let salary = {
					female: {},
					male: {}
				};

				if (salaryType === 'mediu') {
					salary.female.monthly = parseFloat(
						$row.find('[data-gender="f"][data-field="salary_avg"]').val()
					) || 0;

					salary.male.monthly = parseFloat(
						$row.find('[data-gender="m"][data-field="salary_avg"]').val()
					) || 0;
				}

				if (salaryType === 'median') {
					salary.female.monthly = parseFloat(
						$row.find('[data-gender="f"][data-field="salary_median"]').val()
					) || 0;

					salary.male.monthly = parseFloat(
						$row.find('[data-gender="m"][data-field="salary_median"]').val()
					) || 0;
				}

				if (salaryType === 'ambele') {
					salary.female.avg = parseFloat(
						$row.find('[data-gender="f"][data-field="salary_avg"]').val()
					) || 0;

					salary.female.median = parseFloat(
						$row.find('[data-gender="f"][data-field="salary_median"]').val()
					) || 0;

					salary.male.avg = parseFloat(
						$row.find('[data-gender="m"][data-field="salary_avg"]').val()
					) || 0;

					salary.male.median = parseFloat(
						$row.find('[data-gender="m"][data-field="salary_median"]').val()
					) || 0;
				}

				data.push({
					function: func,
					employees: {
						female: empF,
						male: empM,
						total: empF + empM
					},
					salary: salary,
					salaryType: salaryType
				});
			});

			return data;
		},

		/**
		 * Analizează datele și calculează diferențele
		 */
		analyzeData: function(data) {
			const results = [];
			const salaryType = data[0]?.salaryType || 'mediu';

			// Variabile pentru calculul global
			let totalEmployeesMale = 0;
			let totalEmployeesFemale = 0;
			let totalSalaryWeightedMale = 0;
			let totalSalaryWeightedFemale = 0;

			let maxDifference = 0;
			let minDifference = 100;
			let maxDiffFunction = [];  // ← Array pentru multiple funcții
			let minDiffFunction = [];  // ← Array pentru multiple funcții

			// Analizează fiecare funcție
			data.forEach(item => {
				let salaryM = 0;
				let salaryF = 0;

				if (item.salaryType === 'ambele') {
					salaryM = item.salary.male.avg;
					salaryF = item.salary.female.avg;
				} else {
					salaryM = item.salary.male.monthly;
					salaryF = item.salary.female.monthly;
				}

				const empM = item.employees.male;
				const empF = item.employees.female;

				const annualM = salaryM;
				const annualF = salaryF;

				const maxSalary = Math.max(salaryM, salaryF);
				const minSalary = Math.min(salaryM, salaryF);

				let difference = 0;
				if (maxSalary > 0) {
					difference = ((maxSalary - minSalary) / maxSalary) * 100;
				}

				// ✅ 1. IGNORĂM profesiile cu 0 angajați (la oricare din genuri)
				const hasValidData =
					empM > 0 &&
					empF > 0 &&
					salaryM > 0 &&
					salaryF > 0;

				let higherGender = 'egal';
				let lowerGender = 'egal';
				if (salaryM > salaryF) {
					higherGender = 'masculin';
					lowerGender = 'feminin';
				} else if (salaryF > salaryM) {
					higherGender = 'feminin';
					lowerGender = 'masculin';
				}

				// Actualizează totalurile globale
				if (empM > 0) {
					totalEmployeesMale += empM;
					totalSalaryWeightedMale += (salaryM * empM);
				}
				if (empF > 0) {
					totalEmployeesFemale += empF;
					totalSalaryWeightedFemale += (salaryF * empF);
				}

				// ✅ 3. TRACKING pentru funcția cu diferența MAXIMĂ (suportă multiple)
				if (hasValidData) {
					if (difference > maxDifference) {
						// Diferență mai mare - resetează lista
						maxDifference = difference;
						maxDiffFunction = [{
							name: item.function.functionName,
							difference: difference,
							higherGender: higherGender,
							lowerGender: lowerGender
						}];
					} else if (difference === maxDifference && maxDifference > 0) {
						// Aceeași diferență - adaugă la listă
						maxDiffFunction.push({
							name: item.function.functionName,
							difference: difference,
							higherGender: higherGender,
							lowerGender: lowerGender
						});
					}
				}

				// ✅ 2 & 3. TRACKING pentru funcția cu diferența MINIMĂ (include 0%, suportă multiple)
				if (hasValidData) {
					if (difference < minDifference) {
						// Diferență mai mică - resetează lista
						minDifference = difference;
						minDiffFunction = [{
							name: item.function.functionName,
							difference: difference,
							higherGender: higherGender,
							lowerGender: lowerGender
						}];
					} else if (difference === minDifference) {
						// Aceeași diferență - adaugă la listă
						minDiffFunction.push({
							name: item.function.functionName,
							difference: difference,
							higherGender: higherGender,
							lowerGender: lowerGender
						});
					}
				}

				results.push({
					function: item.function,
					employees: item.employees,
					salary: {
						base: item.salary,
						annual: {
							female: annualF,
							male: annualM
						}
					},
					difference: difference,
					higherGender: higherGender,
					lowerGender: lowerGender
				});
			});

			// Calculează salariul mediu ponderat global
			const avgSalaryMale = totalEmployeesMale > 0
				? totalSalaryWeightedMale / totalEmployeesMale
				: 0;
			const avgSalaryFemale = totalEmployeesFemale > 0
				? totalSalaryWeightedFemale / totalEmployeesFemale
				: 0;

			const maxAvgSalary = Math.max(avgSalaryMale, avgSalaryFemale);
			const minAvgSalary = Math.min(avgSalaryMale, avgSalaryFemale);

			let totalDifference = 0;
			let globalHigherGender = 'egal';
			let globalLowerGender = 'egal';

			if (maxAvgSalary > 0) {
				totalDifference = ((maxAvgSalary - minAvgSalary) / maxAvgSalary) * 100;

				if (avgSalaryMale > avgSalaryFemale) {
					globalHigherGender = 'masculin';
					globalLowerGender = 'feminin';
				} else if (avgSalaryFemale > avgSalaryMale) {
					globalHigherGender = 'feminin';
					globalLowerGender = 'masculin';
				}
			}

			// GPG cu semn — formulă oficială client (Pasul 4):
			// numitorul = salariul mai mare (winner). Semnul indică direcția:
			//   pozitiv → bărbații câștigă mai mult; negativ → femeile câștigă mai mult.
			let signedGPG = null;
			if (avgSalaryMale > 0 && avgSalaryFemale > 0) {
				const higherAvg = Math.max(avgSalaryMale, avgSalaryFemale);
				const lowerAvg  = Math.min(avgSalaryMale, avgSalaryFemale);
				const absGap    = (higherAvg - lowerAvg) / higherAvg * 100;

				if (avgSalaryMale > avgSalaryFemale) {
					signedGPG = absGap;
				} else if (avgSalaryFemale > avgSalaryMale) {
					signedGPG = -absGap;
				} else {
					signedGPG = 0;
				}
			}

			return {
				salaryType: salaryType,
				results: results,
				totalDifference: totalDifference,
				signedGPG: signedGPG,
				globalHigherGender: globalHigherGender,
				globalLowerGender: globalLowerGender,
				avgSalaryMale: avgSalaryMale,
				avgSalaryFemale: avgSalaryFemale,
				maxDiffFunction: maxDiffFunction,  // ← Acum e array
				minDiffFunction: minDiffFunction,  // ← Acum e array
				totalEmployees: {
					male: totalEmployeesMale,
					female: totalEmployeesFemale,
					total: totalEmployeesMale + totalEmployeesFemale
				}
			};
		},

		/**
		 * Construiește HTML-ul raportului
		 */
		buildReportHTML: function(analysis) {
			const i18n = salaryCalcData.i18n;
			const globalLowerGender = analysis.globalLowerGender;
			let maxminFuncHtml = '';

			// GPG cu semn pentru afișare în highlight.
			// Lucrăm pe valori RAW pentru calcule și threshold; .toFixed() doar pentru afișare.
			const signedGPG = analysis.signedGPG;
			const gpgAbsolute = signedGPG !== null
				? Math.abs(signedGPG)
				: analysis.totalDifference;
			const gpgDisplay = gpgAbsolute.toFixed(2).replace('.', ',') + '%';
			const gpgDisplayTooltip = gpgAbsolute.toString().replace('.', ',') + '%';

			// Iconița gen: + (bărbați câștigă mai mult) / - (femeile câștigă mai mult)
			const maleIconSvg = '<svg width=".75em" height=".75em" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle; margin-right: 0.2em;"><path d="M14.5 2.25008C14.4006 2.24867 14.3019 2.26703 14.2097 2.30409C14.1175 2.34115 14.0336 2.39617 13.9628 2.46595C13.892 2.53574 13.8358 2.61889 13.7974 2.71059C13.7591 2.80228 13.7393 2.90068 13.7393 3.00007C13.7393 3.09947 13.7591 3.19787 13.7974 3.28956C13.8358 3.38126 13.892 3.46441 13.9628 3.5342C14.0336 3.60398 14.1175 3.659 14.2097 3.69606C14.3019 3.73312 14.4006 3.75148 14.5 3.75007H19.6074L15.0117 8.3448C15.0016 8.35558 14.9919 8.36665 14.9824 8.378C13.5573 7.2055 11.7343 6.50007 9.75 6.50007C5.20253 6.50007 1.5 10.2026 1.5 14.7501C1.5 19.2975 5.20253 23.0001 9.75 23.0001C14.2975 23.0001 18 19.2975 18 14.7501C18 12.7244 17.2617 10.8695 16.0449 9.43172C16.0546 9.42317 16.064 9.41438 16.0732 9.40535L20.75 4.72859V10.0001C20.7486 10.0995 20.767 10.1981 20.804 10.2904C20.8411 10.3826 20.8961 10.4665 20.9659 10.5373C21.0357 10.6081 21.1188 10.6643 21.2105 10.7026C21.3022 10.741 21.4006 10.7608 21.5 10.7608C21.5994 10.7608 21.6978 10.741 21.7895 10.7026C21.8812 10.6643 21.9643 10.6081 22.0341 10.5373C22.1039 10.4665 22.1589 10.3826 22.196 10.2904C22.233 10.1981 22.2514 10.0995 22.25 10.0001V3.00007C22.25 2.80117 22.171 2.61041 22.0303 2.46977C21.8897 2.32912 21.6989 2.25009 21.5 2.25008H14.5ZM9.75 8.00007C13.4868 8.00007 16.5 11.0133 16.5 14.7501C16.5 18.4869 13.4868 21.5001 9.75 21.5001C6.01319 21.5001 3 18.4869 3 14.7501C3 11.0133 6.01319 8.00007 9.75 8.00007Z" fill="currentColor"/></svg>';
			const femaleIconSvg = '<svg width=".75em" height=".75em" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg" style="vertical-align: middle; margin-right: 0.2em;"><path d="M11.75 0.5C7.20253 0.5 3.5 4.20253 3.5 8.75C3.5 13.0442 6.80298 16.5809 11 16.9619V19.5H8.25C8.15062 19.4986 8.05194 19.517 7.95972 19.554C7.86749 19.5911 7.78355 19.6461 7.71277 19.7159C7.642 19.7857 7.58579 19.8688 7.54743 19.9605C7.50907 20.0522 7.48932 20.1506 7.48932 20.25C7.48932 20.3494 7.50907 20.4478 7.54743 20.5395C7.58579 20.6312 7.642 20.7143 7.71277 20.7841C7.78355 20.8539 7.86749 20.9089 7.95972 20.946C8.05194 20.983 8.15062 21.0014 8.25 21H11V23.25C10.9986 23.3494 11.017 23.4481 11.054 23.5403C11.0911 23.6325 11.1461 23.7164 11.2159 23.7872C11.2857 23.858 11.3688 23.9142 11.4605 23.9526C11.5522 23.9909 11.6506 24.0107 11.75 24.0107C11.8494 24.0107 11.9478 23.9909 12.0395 23.9526C12.1312 23.9142 12.2143 23.858 12.2841 23.7872C12.3539 23.7164 12.4089 23.6325 12.446 23.5403C12.483 23.4481 12.5014 23.3494 12.5 23.25V21H15.25C15.3494 21.0014 15.4481 20.983 15.5403 20.946C15.6325 20.9089 15.7164 20.8539 15.7872 20.7841C15.858 20.7143 15.9142 20.6312 15.9526 20.5395C15.9909 20.4478 16.0107 20.3494 16.0107 20.25C16.0107 20.1506 15.9909 20.0522 15.9526 19.9605C15.9142 19.8688 15.858 19.7857 15.7872 19.7159C15.7164 19.6461 15.6325 19.5911 15.5403 19.554C15.4481 19.517 15.3494 19.4986 15.25 19.5H12.5V16.9619C16.697 16.5809 20 13.0442 20 8.75C20 4.20253 16.2975 0.5 11.75 0.5ZM11.75 2C15.4868 2 18.5 5.01319 18.5 8.75C18.5 12.4868 15.4868 15.5 11.75 15.5C8.01319 15.5 5 12.4868 5 8.75C5 5.01319 8.01319 2 11.75 2Z" fill="currentColor"/></svg>';
			let gpgIcon = '';
			if (signedGPG !== null) {
				if (signedGPG > 0) {
					gpgIcon = maleIconSvg;
				} else if (signedGPG < 0) {
					gpgIcon = femaleIconSvg;
				}
			}

			// Determină clasa și mesajul bazat pe pragul de 5%
			const isOverThreshold = gpgAbsolute > 5;
			const hasRedFunction = !isOverThreshold && analysis.results.some(r => r.difference > 5);
			const highlightBgClass = isOverThreshold
				? 'alert-danger text-danger'
				: hasRedFunction
					? 'alert-warning text-danger'
					: 'alert-success text-success';
			const highlightTxtClass = isOverThreshold ? ' text-danger' : ' text-success';
			const highlightMinTxtClass = isOverThreshold ? ' text-success' : ' text-danger';

			// Construiește highlight-ul și selectează template-ul în funcție de scenariu
			let highlightHtml;
			let analysisText;
			const totalDiffOfText = i18n.totalDifferenceOf;

			if (signedGPG === 0) {
				// Scenariul e: egalitate perfectă
				highlightHtml = `<strong class="text-success">${i18n.noGenderGap}</strong>`;
				analysisText = i18n.companyAnalysisEqual.replace('%s', highlightHtml);
			} else if (signedGPG === null) {
				// Edge case: un gen lipsă total — text generic fără "în favoarea"
				const valueColorClass = isOverThreshold ? 'text-danger' : hasRedFunction ? 'text-warning' : 'text-success';
				highlightHtml = `<strong class="${valueColorClass}">${totalDiffOfText} ${gpgIcon}${gpgDisplay}</strong>`;
				if (isOverThreshold) {
					analysisText = i18n.companyAnalysis.replace('%s', highlightHtml);
				} else if (hasRedFunction) {
					analysisText = i18n.companyAnalysisWarning.replace('%s', highlightHtml);
				} else {
					analysisText = i18n.companyAnalysisGood.replace('%s', highlightHtml);
				}
			} else {
				// Scenarii a, b, c, d, f — avem direcție (pozitiv = bărbați câștigă, negativ = femei câștigă)
				const favorMen = signedGPG > 0;
				const winnerNoun = favorMen ? i18n.winnerMen : i18n.winnerWomen;
				const loserNoun  = favorMen ? i18n.loserWomen : i18n.loserMen;

				// Detecție scenariu f (segregare ocupațională):
				// total companie peste 5%, dar pe funcțiile cu ambele genuri prezente
				// diferențele individuale sunt aproape 0 (toleranță 0,01%).
				// Filtrăm rândurile cu un singur gen (difference artificial = 100%).
				const validResults = analysis.results.filter(
					r => r.employees.male > 0 && r.employees.female > 0
				);
				const allFunctionsEqual =
					validResults.length > 0 &&
					validResults.every(r => r.difference < 0.01);

				// Culoarea procentului în funcție de scenariu
				const diffColorClass = isOverThreshold
					? 'text-danger'
					: hasRedFunction
						? 'text-warning'
						: 'text-success';
				const diffHtml = `<strong class="${diffColorClass}">${gpgDisplay}</strong>`;

				const fillTemplate = (tpl) => tpl
					.replace('{winner}', `<strong>${winnerNoun}</strong>`)
					.replace('{loser}', `<strong>${loserNoun}</strong>`)
					.replace('{diff}', diffHtml);

				if (isOverThreshold && allFunctionsEqual) {
					// Scenariul f: peste 5% global, dar toate funcțiile cu ambele genuri sunt egale
					// → segregare ocupațională, mesaj specific (fără link „Pentru angajatori")
					analysisText = fillTemplate(i18n.companyAnalysisSegregation);
				} else if (isOverThreshold) {
					// Scenariul b: peste 5% (în afara nivelului admis)
					analysisText = fillTemplate(i18n.companyAnalysis);
				} else if (hasRedFunction) {
					// Scenariul c/d: în limita 5% global, dar funcții outlier
					analysisText = fillTemplate(i18n.companyAnalysisWarning);
				} else {
					// Scenariul a: în limita 5% și fără outlieri
					analysisText = fillTemplate(i18n.companyAnalysisGood);
				}
			}

			// ✅ ACTUALIZAT: Funcția cu diferența maximă și minimă (array-uri)
			if (analysis.maxDiffFunction && analysis.maxDiffFunction.length > 0 &&
				analysis.minDiffFunction && analysis.minDiffFunction.length > 0) {

				const maxFuncs = analysis.maxDiffFunction;
				const minFuncs = analysis.minDiffFunction;

				// Folosim primul element pentru diferență și genuri (toate au aceeași valoare)
				const maxDiff = maxFuncs[0].difference;
				const minDiff = minFuncs[0].difference;

				// Culoarea pe fiecare funcție individuală — în funcție de propria valoare,
				// nu de threshold-ul global al companiei (binar: peste 5% = roșu, ≤ 5% = verde)
				const maxColorClass = Math.abs(maxDiff) > 5 ? 'text-danger' : 'text-success';
				const minColorClass = Math.abs(minDiff) > 5 ? 'text-danger' : 'text-success';

				// Formatăm lista de funcții
				const maxFuncNames = this.formatFunctionsList(maxFuncs);
				const minFuncNames = this.formatFunctionsList(minFuncs);

				let maxText = '';
				if (maxFuncs[0].lowerGender === 'feminin') {
					maxText = `<strong>${i18n.womenEarnLess} <span class="${maxColorClass} fw-bold">${maxDiff.toFixed(2).replace('.', ',')}% ${i18n.lessThan} ${i18n.mens}</span></strong> ${i18n.fromSameFunction}`;
				} else if (maxFuncs[0].lowerGender === 'masculin') {
					maxText = `<strong>${i18n.menEarnLess} <span class="${maxColorClass} fw-bold">${maxDiff.toFixed(2).replace('.', ',')}% ${i18n.lessThan} ${i18n.womens}</span></strong> ${i18n.fromSameFunction}`;
				} else {
					// Diferență 0% (egal)
					maxText = `<strong>salariile sunt <span class="${maxColorClass} fw-bold">egale (0%)</span></strong>`;
				}

				let minText = '';
				if (minFuncs[0].lowerGender === 'feminin') {
					minText = `<strong>${i18n.womenEarnLess} <span class="${minColorClass}">${minDiff.toFixed(2).replace('.', ',')}% ${i18n.lessThan} ${i18n.mens}</span></strong> ${i18n.fromSameFunction}`;
				} else if (minFuncs[0].lowerGender === 'masculin') {
					minText = `<strong>${i18n.menEarnLess} <span class="${minColorClass}">${minDiff.toFixed(2).replace('.', ',')}% ${i18n.lessThan} ${i18n.womens}</span></strong> ${i18n.fromSameFunction}`;
				} else {
					// Diferență 0% (egal)
					minText = `${i18n.mens_womens_have} <strong class="${minColorClass}">0,00% ${i18n.salary_difference}</strong> ${i18n.same_function}`;
				}

				// Construim textul final
				if (maxFuncs.length === 1 && minFuncs.length === 1) {
					// Câte o funcție pentru fiecare
					maxminFuncHtml = `
						${i18n.maxGapIntro} ${maxFuncNames} ${i18n.where} ${maxText},
						${i18n.minGapIntro} ${minFuncNames}, ${i18n.where} ${minText}.
					`;
				} else if (maxFuncs.length > 1 && minFuncs.length === 1) {
					// Multiple funcții pentru max
					maxminFuncHtml = `
						${i18n.maxGapIntro} ${maxFuncNames} ${i18n.where} ${maxText},
						${i18n.minGapIntro} ${minFuncNames}, ${i18n.where} ${minText}.
					`;
				} else if (maxFuncs.length === 1 && minFuncs.length > 1) {
					// Multiple funcții pentru min
					maxminFuncHtml = `
						${i18n.maxGapIntro} ${maxFuncNames} ${i18n.where} ${maxText},
						${i18n.minGapIntro} ${minFuncNames}, ${i18n.where} ${minText}.
					`;
				} else {
					// Multiple funcții pentru ambele
					maxminFuncHtml = `
						${i18n.maxGapIntro} ${maxFuncNames} ${i18n.where} ${maxText},
						${i18n.minGapIntro} ${minFuncNames}, ${i18n.where} ${minText}.
					`;
				}
			}

			let html = `
                <div class="report-results">

                    <!-- Highlighted results summary -->
                    <div class="report-results__highlights border rounded-4">
                        <div class="row">
                            <div class="col-lg-4">
                                <div class="report-results__highlight rounded-4 d-flex flex-column align-items-center justify-content-center alert ${highlightBgClass}"
                                	 data-bs-toggle="tooltip"
                                	 data-bs-html="true"
                                	 data-bs-placement="top"
                                	 data-bs-original-title="Diferența totală: ${gpgDisplayTooltip}">
                                    <span class="highlight-result">${gpgIcon}${gpgDisplay}</span>
                                    <strong>${i18n.totalDifference}</strong>
                                </div>
                            </div>
                            <div class="col-lg-8 d-flex flex-column justify-content-between align-items-start">
                                <p>${analysisText}</p>
                                <p>${maxminFuncHtml}</p>
                            </div>
                        </div>
                    </div>
            `;


			const salaryType = analysis.salaryType;
			let tableHeaders = '';

			if (salaryType === 'mediu') {
				tableHeaders = `
					<th class="item-nr mediu">${i18n.nr}</th>
					<th class="item-name">${i18n.functionOrCategory}</th>
					<th class="item item--data">${i18n.numberOfWomen}</th>
					<th class="item item--data">${i18n.averageSalary} <span class="fw-normal">(${i18n.mdl})</span></th>
					<th class="item item--data">${i18n.numberOfMen}</th>
					<th class="item item--data">${i18n.averageSalary} <span class="fw-normal">(${i18n.mdl})</span></th>
					<th class="item item--data">${i18n.genderDifference}</th>
				`;
			}
			else if (salaryType === 'median') {
				tableHeaders = `
					<th class="item-nr median">${i18n.nr}</th>
					<th class="item-name">${i18n.functionOrCategory}</th>
					<th class="item item--data">${i18n.numberOfWomen}</th>
					<th class="item item--data">${i18n.medianSalary} <span class="fw-normal">(${i18n.mdl})</span></th>
					<th class="item item--data">${i18n.numberOfMen}</th>
					<th class="item item--data">${i18n.medianSalary} <span class="fw-normal">(${i18n.mdl})</span></th>
					<th class="item item--data">${i18n.genderDifference}</th>
				`;
			}
			else { // ambele
				tableHeaders = `
					<th class="item-nr ambele">${i18n.nr}</th>
					<th class="item-name">${i18n.functionOrCategory}</th>
					<th class="item item--data">${i18n.numberOfWomen}</th>
					<th class="item item--data">${i18n.averageSalary} <span class="fw-normal">(${i18n.mdl})</span></th>
					<th class="item item--data">${i18n.numberOfMen}</th>
					<th class="item item--data">${i18n.averageSalary} <span class="fw-normal">(${i18n.mdl})</span></th>
					<th class="item item--data">${i18n.genderDifference}</th>
				`;
			}

			// Tabel detaliat
			html += `
                    <div class="report-results__table table-responsive">
                        <table class="salary-data-table functions-table table table-borderless">
                            <thead>
                            	<tr>${tableHeaders}</tr>
							</thead>
                            <tbody>
            		`;

			analysis.results.forEach((result, index) => {
				const self = this;
				const diffClass = result.difference > 10 ? 'alert-danger high-diff' : (result.difference > 5 ? 'alert-danger medium-diff' : 'alert-success low-diff');

				// Indicator pentru diferența de gen
				let diffIndicator = '';
				if (result.lowerGender === 'feminin') {
					diffIndicator = `<span class="text-danger float-end"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_681_17997)"><path d="M11.75 0.5C7.20253 0.5 3.5 4.20253 3.5 8.75C3.5 13.0442 6.80298 16.5809 11 16.9619V19.5H8.25C8.15062 19.4986 8.05194 19.517 7.95972 19.554C7.86749 19.5911 7.78355 19.6461 7.71277 19.7159C7.642 19.7857 7.58579 19.8688 7.54743 19.9605C7.50907 20.0522 7.48932 20.1506 7.48932 20.25C7.48932 20.3494 7.50907 20.4478 7.54743 20.5395C7.58579 20.6312 7.642 20.7143 7.71277 20.7841C7.78355 20.8539 7.86749 20.9089 7.95972 20.946C8.05194 20.983 8.15062 21.0014 8.25 21H11V23.25C10.9986 23.3494 11.017 23.4481 11.054 23.5403C11.0911 23.6325 11.1461 23.7164 11.2159 23.7872C11.2857 23.858 11.3688 23.9142 11.4605 23.9526C11.5522 23.9909 11.6506 24.0107 11.75 24.0107C11.8494 24.0107 11.9478 23.9909 12.0395 23.9526C12.1312 23.9142 12.2143 23.858 12.2841 23.7872C12.3539 23.7164 12.4089 23.6325 12.446 23.5403C12.483 23.4481 12.5014 23.3494 12.5 23.25V21H15.25C15.3494 21.0014 15.4481 20.983 15.5403 20.946C15.6325 20.9089 15.7164 20.8539 15.7872 20.7841C15.858 20.7143 15.9142 20.6312 15.9526 20.5395C15.9909 20.4478 16.0107 20.3494 16.0107 20.25C16.0107 20.1506 15.9909 20.0522 15.9526 19.9605C15.9142 19.8688 15.858 19.7857 15.7872 19.7159C15.7164 19.6461 15.6325 19.5911 15.5403 19.554C15.4481 19.517 15.3494 19.4986 15.25 19.5H12.5V16.9619C16.697 16.5809 20 13.0442 20 8.75C20 4.20253 16.2975 0.5 11.75 0.5ZM11.75 2C15.4868 2 18.5 5.01319 18.5 8.75C18.5 12.4868 15.4868 15.5 11.75 15.5C8.01319 15.5 5 12.4868 5 8.75C5 5.01319 8.01319 2 11.75 2Z" fill="#ED6000"/></g><defs><clipPath id="clip0_681_17997"><rect width="24" height="24" fill="white"/></clipPath></defs></svg></span>`;
				} else if (result.lowerGender === 'masculin') {
					diffIndicator = `<span class="text-success float-end"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M14.5 2.25008C14.4006 2.24867 14.3019 2.26703 14.2097 2.30409C14.1175 2.34115 14.0336 2.39617 13.9628 2.46595C13.892 2.53574 13.8358 2.61889 13.7974 2.71059C13.7591 2.80228 13.7393 2.90068 13.7393 3.00007C13.7393 3.09947 13.7591 3.19787 13.7974 3.28956C13.8358 3.38126 13.892 3.46441 13.9628 3.5342C14.0336 3.60398 14.1175 3.659 14.2097 3.69606C14.3019 3.73312 14.4006 3.75148 14.5 3.75007H19.6074L15.0117 8.3448C15.0016 8.35558 14.9919 8.36665 14.9824 8.378C13.5573 7.2055 11.7343 6.50007 9.75 6.50007C5.20253 6.50007 1.5 10.2026 1.5 14.7501C1.5 19.2975 5.20253 23.0001 9.75 23.0001C14.2975 23.0001 18 19.2975 18 14.7501C18 12.7244 17.2617 10.8695 16.0449 9.43172C16.0546 9.42317 16.064 9.41438 16.0732 9.40535L20.75 4.72859V10.0001C20.7486 10.0995 20.767 10.1981 20.804 10.2904C20.8411 10.3826 20.8961 10.4665 20.9659 10.5373C21.0357 10.6081 21.1188 10.6643 21.2105 10.7026C21.3022 10.741 21.4006 10.7608 21.5 10.7608C21.5994 10.7608 21.6978 10.741 21.7895 10.7026C21.8812 10.6643 21.9643 10.6081 22.0341 10.5373C22.1039 10.4665 22.1589 10.3826 22.196 10.2904C22.233 10.1981 22.2514 10.0995 22.25 10.0001V3.00007C22.25 2.80117 22.171 2.61041 22.0303 2.46977C21.8897 2.32912 21.6989 2.25009 21.5 2.25008H14.5ZM9.75 8.00007C13.4868 8.00007 16.5 11.0133 16.5 14.7501C16.5 18.4869 13.4868 21.5001 9.75 21.5001C6.01319 21.5001 3 18.4869 3 14.7501C3 11.0133 6.01319 8.00007 9.75 8.00007Z" fill="#007B43"/></svg></span>`;
				} else {
					diffIndicator = `<span class="text-success float-end"><svg width="24" height="24" viewBox="0 0 396 391" fill="none" xmlns="http://www.w3.org/2000/svg"><g clip-path="url(#clip0_1009_274)"><path d="M181.748 50.2601C181.748 57.6258 180.676 64.3986 178.533 70.5556C176.389 76.7355 172.946 82.0489 168.203 86.5185C163.459 90.9881 157.279 94.4771 149.708 96.9627C142.138 99.4483 132.925 100.703 122.07 100.703H39.7474V147.2H0V0H122.047C132.925 0 142.138 1.23142 149.708 3.69425C157.279 6.15709 163.437 9.6233 168.203 14.0929C172.946 18.5625 176.389 23.853 178.533 30.0101C180.676 36.1444 181.748 42.8944 181.748 50.2601ZM141.567 50.8986C141.567 47.478 141.089 44.5135 140.131 42.0506C139.173 39.5878 137.577 37.5582 135.365 36.0076C133.153 34.4569 130.257 33.2711 126.676 32.5185C123.096 31.766 118.718 31.4011 113.496 31.4011H39.7474V69.3242H113.473C118.695 69.3242 123.073 69.0278 126.654 68.4121C130.234 67.7964 133.107 66.7702 135.342 65.3107C137.577 63.8513 139.15 61.9357 140.108 59.5869C141.066 57.2381 141.545 54.342 141.545 50.8986H141.567Z" fill="black"/><path d="M219.625 147.223V0H393.757V31.4011H260.445V55.733H388.193V87.1342H260.445V115.844H395.262V147.246H219.625V147.223Z" fill="black"/><path d="M395.262 207.95H0V268.654H395.262V207.95Z" fill="#5EDEED"/><path d="M395.262 329.313H0V390.017H395.262V329.313Z" fill="#5EDEED"/></g><defs><clipPath id="clip0_1009_274"><rect width="395.262" height="390.04" fill="white"/></clipPath></defs></svg></span>`;
				}

				let clearTitle = self.formatClearTitles( result.function.functionName );

				const tooltipText = this.getGenderDifferenceTooltip(result);

				if (salaryType === 'ambele') {
					html += `
						<tr>
							<td class="item-nr"><span>${index + 1}</span></td>
							<td class="completed-name">
								<div class="rounded-3 bg-light px-3 py-2">
									<span class="completed-item p-0 d-block">${clearTitle}</span>
									<small>${i18n.groupLabel}: ${result.function.levelGroup}</small>
									<small>${i18n.levelLabel}: ${result.function.levelName}</small>
								</div>
							</td>
							<td class="completed-count"><span class="completed-item d-flex align-items-center justify-content-center rounded-3 bg-light">${result.employees.female}</span></td>
							<td class="completed-count"><span class="completed-item d-flex align-items-center justify-content-end rounded-3 bg-light">${result.salary.base.female.avg}</span></td>
							<td class="completed-count"><span class="completed-item d-flex align-items-center justify-content-end rounded-3 bg-light">${result.salary.base.female.median}</span></td>

							<td class="completed-count"><span class="completed-item d-flex align-items-center justify-content-center rounded-3 bg-light">${result.employees.male}</span></td>
							<td class="completed-count"><span class="completed-item d-flex align-items-center justify-content-end rounded-3 bg-light">${result.salary.base.male.avg}</span></td>
							<td class="completed-count"><span class="completed-item d-flex align-items-center justify-content-end rounded-3 bg-light">${result.salary.base.male.median}</span></td>

							<td class="completed-count">
								<span class="completed-item d-flex align-items-center justify-content-between rounded-3 alert ${diffClass}" data-bs-toggle="tooltip" data-bs-html="true" data-bs-placement="top" title="${tooltipText}">
									${result.difference.toFixed(2).replace('.', ',')}% ${diffIndicator}
								</span>
							</td>
						</tr>
					`;
				} else {
					html += `
                    <tr>
                        <td class="item-nr"><span>${index + 1}</span></td>
                        <td class="completed-name">
                        	<div class="rounded-3 bg-light px-3 py-2">
								<span class="completed-item p-0 d-block">${clearTitle}</span>
								<small>${i18n.groupLabel}: ${result.function.levelGroup}</small> |
								<small>${i18n.levelLabel}: ${result.function.levelName}</small>
							</div>
						</td>
                        <td class="completed-count"><span class="completed-item d-flex align-items-center justify-content-center rounded-3 bg-light">${result.employees.female}</span></td>
                        <td class="completed-count"><span class="completed-item d-flex align-items-center justify-content-end rounded-3 bg-light">${result.salary.base.female.monthly}</span></td>
                        <td class="completed-count"><span class="completed-item d-flex align-items-center justify-content-center rounded-3 bg-light">${result.employees.male}</span></td>
                        <td class="completed-count"><span class="completed-item d-flex align-items-center justify-content-end rounded-3 bg-light">${result.salary.base.male.monthly}</span></td>
                        <td class="completed-count fw-bold">
                        	<span class="completed-item d-flex align-items-center justify-content-between rounded-3 alert ${diffClass}" data-bs-toggle="tooltip" data-bs-html="true" data-bs-placement="top" title="${tooltipText}">
                            	${result.difference.toFixed(2).replace('.', ',')}% ${diffIndicator}
                            </span>
                        </td>
                    </tr>
                `;
				}
			});

			html += `
                            </tbody>
                        </table>
                    </div>
            `;

			// Total angajați cu progress bar
			const femalePercent = analysis.totalEmployees.total > 0
				? ((analysis.totalEmployees.female / analysis.totalEmployees.total) * 100).toFixed(1)
				: 0;

			html += `
                    <div class="report-results__total-employees d-flex justify-content-between border position-relative rounded-4 p-3 p-md-4 my-4">
                    	<span class="icon icon--female me-3 me-md-4">
                    		<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
							<g clip-path="url(#clip0_667_17563)">
							<path d="M11.75 0.5C7.20253 0.5 3.5 4.20253 3.5 8.75C3.5 13.0442 6.80298 16.5809 11 16.9619V19.5H8.25C8.15062 19.4986 8.05194 19.517 7.95972 19.554C7.86749 19.5911 7.78355 19.6461 7.71277 19.7159C7.642 19.7857 7.58579 19.8688 7.54743 19.9605C7.50907 20.0522 7.48932 20.1506 7.48932 20.25C7.48932 20.3494 7.50907 20.4478 7.54743 20.5395C7.58579 20.6312 7.642 20.7143 7.71277 20.7841C7.78355 20.8539 7.86749 20.9089 7.95972 20.946C8.05194 20.983 8.15062 21.0014 8.25 21H11V23.25C10.9986 23.3494 11.017 23.4481 11.054 23.5403C11.0911 23.6325 11.1461 23.7164 11.2159 23.7872C11.2857 23.858 11.3688 23.9142 11.4605 23.9526C11.5522 23.9909 11.6506 24.0107 11.75 24.0107C11.8494 24.0107 11.9478 23.9909 12.0395 23.9526C12.1312 23.9142 12.2143 23.858 12.2841 23.7872C12.3539 23.7164 12.4089 23.6325 12.446 23.5403C12.483 23.4481 12.5014 23.3494 12.5 23.25V21H15.25C15.3494 21.0014 15.4481 20.983 15.5403 20.946C15.6325 20.9089 15.7164 20.8539 15.7872 20.7841C15.858 20.7143 15.9142 20.6312 15.9526 20.5395C15.9909 20.4478 16.0107 20.3494 16.0107 20.25C16.0107 20.1506 15.9909 20.0522 15.9526 19.9605C15.9142 19.8688 15.858 19.7857 15.7872 19.7159C15.7164 19.6461 15.6325 19.5911 15.5403 19.554C15.4481 19.517 15.3494 19.4986 15.25 19.5H12.5V16.9619C16.697 16.5809 20 13.0442 20 8.75C20 4.20253 16.2975 0.5 11.75 0.5ZM11.75 2C15.4868 2 18.5 5.01319 18.5 8.75C18.5 12.4868 15.4868 15.5 11.75 15.5C8.01319 15.5 5 12.4868 5 8.75C5 5.01319 8.01319 2 11.75 2Z" fill="#ED6000"/>
							</g>
							<defs>
							<clipPath id="clip0_667_17563">
							<rect width="24" height="24" fill="white"/>
							</clipPath>
							</defs>
							</svg>
						</span>
						<!-- progress bar -->
						<div class="flex-fill">
							<div class="progress mb-3" role="progressbar">
								<div class="progress-bar bg-warning" style="width: ${femalePercent}%"></div>
								<div class="progress-bar progress-bar--success" style="width: ${100 - femalePercent}%"></div>
							</div>

							<!-- info -->
							<p class="text-center mb-0">
								${i18n.totalEmployeesText}
								<strong>${analysis.totalEmployees.total} ${i18n.employees}</strong>,
								${i18n.from_which}
								<strong class="text-warning">${analysis.totalEmployees.female} ${i18n.women}</strong>
								${i18n.and}
								<strong class="text-success">${analysis.totalEmployees.male} ${i18n.men}</strong>.
							</p>
                        </div>

                        <span class="icon icon--male ms-3 ms-md-4">
                    		<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
								<path d="M14.5 2.25008C14.4006 2.24867 14.3019 2.26703 14.2097 2.30409C14.1175 2.34115 14.0336 2.39617 13.9628 2.46595C13.892 2.53574 13.8358 2.61889 13.7974 2.71059C13.7591 2.80228 13.7393 2.90068 13.7393 3.00007C13.7393 3.09947 13.7591 3.19787 13.7974 3.28956C13.8358 3.38126 13.892 3.46441 13.9628 3.5342C14.0336 3.60398 14.1175 3.659 14.2097 3.69606C14.3019 3.73312 14.4006 3.75148 14.5 3.75007H19.6074L15.0117 8.3448C15.0016 8.35558 14.9919 8.36665 14.9824 8.378C13.5573 7.2055 11.7343 6.50007 9.75 6.50007C5.20253 6.50007 1.5 10.2026 1.5 14.7501C1.5 19.2975 5.20253 23.0001 9.75 23.0001C14.2975 23.0001 18 19.2975 18 14.7501C18 12.7244 17.2617 10.8695 16.0449 9.43172C16.0546 9.42317 16.064 9.41438 16.0732 9.40535L20.75 4.72859V10.0001C20.7486 10.0995 20.767 10.1981 20.804 10.2904C20.8411 10.3826 20.8961 10.4665 20.9659 10.5373C21.0357 10.6081 21.1188 10.6643 21.2105 10.7026C21.3022 10.741 21.4006 10.7608 21.5 10.7608C21.5994 10.7608 21.6978 10.741 21.7895 10.7026C21.8812 10.6643 21.9643 10.6081 22.0341 10.5373C22.1039 10.4665 22.1589 10.3826 22.196 10.2904C22.233 10.1981 22.2514 10.0995 22.25 10.0001V3.00007C22.25 2.80117 22.171 2.61041 22.0303 2.46977C21.8897 2.32912 21.6989 2.25009 21.5 2.25008H14.5ZM9.75 8.00007C13.4868 8.00007 16.5 11.0133 16.5 14.7501C16.5 18.4869 13.4868 21.5001 9.75 21.5001C6.01319 21.5001 3 18.4869 3 14.7501C3 11.0133 6.01319 8.00007 9.75 8.00007Z" fill="#007B43"/>
							</svg>
						</span>
                    </div>

                    <!-- Rezumat statistici - Cel mai mic și cel mai mare salariu -->
                    <div class="report-results__salaries-differences my-lg-4">
                        <div class="row">
                            ${this.buildSalaryExtremeBlock(analysis, 'min', salaryType)}
                            ${this.buildSalaryExtremeBlock(analysis, 'max', salaryType)}
                        </div>
                    </div>
                </div>
            `;

			return html;
		},

		buildReportIntro: function(type) {
			const i18n = salaryCalcData.i18n;
			let html = ``

			if( type === 'avg' ) {
				html = `<div class="step-intro">
					<h2 class="fw-bold">${i18n.avgReportTitle}</h2>
					<p class="mb-0">${i18n.avgReportSubtitle}</p>
				</div>`;
			}

			if( type === 'median' ) {
				html = `<div class="step-intro">
					<h2 class="fw-bold">${i18n.medianReportTitle}</h2>
					<p class="mb-0">${i18n.medianReportSubtitle}</p>
				</div>`;
			}

			return html;
		},

		/**
		 * Construiește blocul pentru salariul minim sau maxim
		 */
		buildSalaryExtremeBlock: function(analysis, type, salaryType) {
			const i18n = salaryCalcData.i18n;
			// Folosim valoarea RAW pentru threshold (.toFixed() doar pentru afișare)
			const totalDiff = analysis.totalDifference;

			// Determină clasa și mesajul bazat pe pragul de 5%
			const isOverThreshold = totalDiff > 5;
			const highlightTxtClass = isOverThreshold ? ' text-danger' : ' text-success';

			// Găsește funcția/funcțiile cu salariul minim sau maxim (suportă multiple la egalitate)
			let targetFunctions = [];
			let extremeValue = type === 'min' ? Infinity : -Infinity;

			analysis.results.forEach(result => {
				const salaryM = result.salary.base.male.monthly;
				const salaryF = result.salary.base.female.monthly;
				const empM = result.employees.male;
				const empF = result.employees.female;

				// EXCLUDERE cazuri invalide (doar când ambele genuri lipsesc)
				if (empM === 0 && empF === 0) return;

				const avgSalary =
					(salaryM * empM + salaryF * empF) / (empM + empF);

				if (type === 'min' && avgSalary < extremeValue) {
					extremeValue = avgSalary;
					targetFunctions = [result];
				} else if (type === 'min' && avgSalary === extremeValue) {
					targetFunctions.push(result);
				}

				if (type === 'max' && avgSalary > extremeValue) {
					extremeValue = avgSalary;
					targetFunctions = [result];
				} else if (type === 'max' && avgSalary === extremeValue) {
					targetFunctions.push(result);
				}
			});

			if (targetFunctions.length === 0) {
				return '';
			}

			const targetFunction = targetFunctions[0];
			const salaryM = targetFunction.salary.base.male.monthly;
			const salaryF = targetFunction.salary.base.female.monthly;
			const annualM = targetFunction.salary.annual.male;
			const annualF = targetFunction.salary.annual.female;

			// Determină care e mai mare
			const maxSalary = Math.max(salaryM, salaryF);
			const minSalary = Math.min(salaryM, salaryF);
			const difference = maxSalary > 0 ? ((maxSalary - minSalary) / maxSalary * 100) : 0;

			const isMaleHigher = salaryM > salaryF;
			const higherGender = isMaleHigher ? 'masculin' : 'feminin';
			const lowerGender = isMaleHigher ? 'feminin' : 'masculin';

			// Calculează procentul pentru progress bar
			let malePercent = maxSalary > 0 ? (salaryM / maxSalary * 100) : 50;
			let femalePercent = maxSalary > 0 ? (salaryF / maxSalary * 100) : 50;

			const formatedFunctionName = this.formatFunctionsList(
				targetFunctions.map(r => ({ name: r.function.functionName }))
			);

			// Detectează scenariul
			const empMTarget = targetFunction.employees.male;
			const empFTarget = targetFunction.employees.female;
			const isSingleGender = empMTarget === 0 || empFTarget === 0;
			const isEqualSalary = !isSingleGender && difference === 0;
			const isMedian = salaryType === 'median';

			// Texte traduse
			const label = type === 'min'
				? ( i18n.lowestSalary )
				: ( i18n.highestSalary );

			// Selectează template în funcție de scenariu
			let descriptionTemplate;
			if (isSingleGender) {
				descriptionTemplate = isMedian
					? (type === 'min' ? i18n.medianLowestSalaryDescriptionSingleGender : i18n.medianHighestSalaryDescriptionSingleGender)
					: (type === 'min' ? i18n.lowestSalaryDescriptionSingleGender : i18n.highestSalaryDescriptionSingleGender);
			} else if (isEqualSalary) {
				descriptionTemplate = isMedian
					? (type === 'min' ? i18n.medianLowestSalaryDescriptionEqual : i18n.medianHighestSalaryDescriptionEqual)
					: (type === 'min' ? i18n.lowestSalaryDescriptionEqual : i18n.highestSalaryDescriptionEqual);
			} else {
				descriptionTemplate = isMedian
					? (type === 'min' ? i18n.medianLowestSalaryDescription : i18n.medianHighestSalaryDescription)
					: (type === 'min' ? i18n.lowestSalaryDescription : i18n.highestSalaryDescription);
			}

			// Înlocuire placeholders în funcție de scenariu
			let description;
			if (isSingleGender) {
				const onlyMale = empFTarget === 0;
				description = descriptionTemplate
					.replace('%function%', formatedFunctionName)
					.replace('%salary%', `<strong>${this.formatCurrency(onlyMale ? annualM : annualF)}</strong>`)
					.replace('%gender%', `<strong>${onlyMale ? i18n.men : i18n.women}</strong>`)
					.replace('%missing_gender_text%', `<strong>${onlyMale ? i18n.missing_women : i18n.missing_men}</strong>`);
			} else if (isEqualSalary) {
				description = descriptionTemplate
					.replace('%function%', formatedFunctionName)
					.replace('%salary%', `<strong>${this.formatCurrency(annualM)}</strong>`);
			} else {
				description = descriptionTemplate
					.replace('%function%', formatedFunctionName)
					.replace('%lower_salary%', `<strong>${this.formatCurrency(isMaleHigher ? annualF : annualM)}</strong>`)
					.replace('%higher_salary%', `<strong>${this.formatCurrency(isMaleHigher ? annualM : annualF)}</strong>`)
					.replace('%lower_gender%', lowerGender === 'feminin' ? `<strong>${i18n.women}</strong>` : `<strong>${i18n.men}</strong>`)
					.replace('%higher_gender%', higherGender === 'feminin' ? `<strong>${i18n.women}</strong>` : `<strong>${i18n.men}</strong>`)
					.replace('%lower_gender_s%', lowerGender === 'feminin' ? `<strong>${i18n.at_women_s}</strong>` : `<strong>${i18n.at_men_s}</strong>`)
					.replace('%higher_gender_s%', higherGender === 'feminin' ? `<strong>${i18n.at_women_s}</strong>` : `<strong>${i18n.at_men_s}</strong>`)
					.replace('%diff%', `<strong>${difference.toFixed(2).replace('.', ',')}</strong>`);
			}

			let labelIcon = '';
			if( type === 'min' ) {
				labelIcon = '<span class="icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 2C6.48603 2 2 6.48604 2 12C2 17.514 6.48603 22 12 22C17.514 22 22 17.514 22 12C22 6.48604 17.514 2 12 2ZM12 3.5C16.7033 3.5 20.5 7.2967 20.5 12C20.5 16.7033 16.7033 20.5 12 20.5C7.29669 20.5 3.5 16.7033 3.5 12C3.5 7.2967 7.29669 3.5 12 3.5ZM11.9883 7.48926C11.7895 7.49236 11.6002 7.57422 11.4617 7.71686C11.3233 7.8595 11.2471 8.05125 11.25 8.25V13.9395L9.53027 12.2197C9.46116 12.1477 9.37839 12.0903 9.28679 12.0507C9.1952 12.0111 9.09662 11.9902 8.99684 11.9892C8.89706 11.9882 8.79808 12.0071 8.7057 12.0448C8.61332 12.0825 8.52939 12.1383 8.45883 12.2088C8.38827 12.2794 8.3325 12.3633 8.29479 12.4557C8.25707 12.5481 8.23817 12.6471 8.23918 12.7468C8.24019 12.8466 8.26111 12.9452 8.30069 13.0368C8.34028 13.1284 8.39775 13.2112 8.46973 13.2803L11.4697 16.2803C11.6104 16.4209 11.8011 16.4999 12 16.4999C12.1989 16.4999 12.3896 16.4209 12.5303 16.2803L15.5303 13.2803C15.6023 13.2112 15.6597 13.1284 15.6993 13.0368C15.7389 12.9452 15.7598 12.8466 15.7608 12.7468C15.7618 12.6471 15.7429 12.5481 15.7052 12.4557C15.6675 12.3633 15.6117 12.2794 15.5412 12.2088C15.4706 12.1383 15.3867 12.0825 15.2943 12.0448C15.2019 12.0071 15.1029 11.9882 15.0032 11.9892C14.9034 11.9902 14.8048 12.0111 14.7132 12.0507C14.6216 12.0903 14.5388 12.1477 14.4697 12.2197L12.75 13.9395V8.25C12.7514 8.14962 12.7327 8.04997 12.6949 7.95695C12.6571 7.86394 12.6011 7.77946 12.53 7.70852C12.459 7.63757 12.3745 7.58161 12.2814 7.54395C12.1883 7.50629 12.0887 7.48769 11.9883 7.48926Z" fill="#ED0003"/></svg></span>';
			} else {
				labelIcon = '<span class="icon"><svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M12 22C6.48603 22 2 17.514 2 12C2 6.48604 6.48603 2 12 2C17.514 2 22 6.48604 22 12C22 17.514 17.514 22 12 22ZM12 20.5C16.7033 20.5 20.5 16.7033 20.5 12C20.5 7.2967 16.7033 3.5 12 3.5C7.29669 3.5 3.5 7.2967 3.5 12C3.5 16.7033 7.29669 20.5 12 20.5ZM11.9883 16.5107C11.7895 16.5076 11.6002 16.4258 11.4617 16.2831C11.3233 16.1405 11.2471 15.9487 11.25 15.75V10.0605L9.53027 11.7803C9.46116 11.8523 9.37839 11.9097 9.28679 11.9493C9.1952 11.9889 9.09662 12.0098 8.99684 12.0108C8.89706 12.0118 8.79808 11.9929 8.7057 11.9552C8.61332 11.9175 8.52939 11.8617 8.45883 11.7912C8.38827 11.7206 8.3325 11.6367 8.29479 11.5443C8.25707 11.4519 8.23817 11.3529 8.23918 11.2532C8.24019 11.1534 8.26111 11.0548 8.30069 10.9632C8.34028 10.8716 8.39775 10.7888 8.46973 10.7197L11.4697 7.71973C11.6104 7.57913 11.8011 7.50015 12 7.50015C12.1989 7.50015 12.3896 7.57913 12.5303 7.71973L15.5303 10.7197C15.6023 10.7888 15.6597 10.8716 15.6993 10.9632C15.7389 11.0548 15.7598 11.1534 15.7608 11.2532C15.7618 11.3529 15.7429 11.4519 15.7052 11.5443C15.6675 11.6367 15.6117 11.7206 15.5412 11.7912C15.4706 11.8617 15.3867 11.9175 15.2943 11.9552C15.2019 11.9929 15.1029 12.0118 15.0032 12.0108C14.9034 12.0098 14.8048 11.9889 14.7132 11.9493C14.6216 11.9097 14.5388 11.8523 14.4697 11.7803L12.75 10.0605V15.75C12.7514 15.8504 12.7327 15.95 12.6949 16.043C12.6571 16.1361 12.6011 16.2205 12.53 16.2915C12.459 16.3624 12.3745 16.4184 12.2814 16.456C12.1883 16.4937 12.0887 16.5123 11.9883 16.5107Z" fill="#0058D2"/></svg></span>';
			}


			let averageSalaryLabelM = '';
			if( salaryType === 'median' ) {
				averageSalaryLabelM = i18n.medianSalaryMen;
			} else {
				averageSalaryLabelM = i18n.averageSalaryMen;
			}
			let averageSalaryLabelF = '';
			if( salaryType === 'median' ) {
				averageSalaryLabelF = i18n.medianSalaryWomen;
			} else {
				averageSalaryLabelF = i18n.averageSalaryWomen;
			}

			let maleProgressClass = 'progress-bar--success';
			if( malePercent === 0 ) {
				malePercent = 100;
				maleProgressClass = 'bg-transparent';
			}
			let femaleProgressClass = 'bg-warning';
			if( femalePercent === 0 ) {
				femalePercent = 100;
				femaleProgressClass = 'bg-transparent';
			}

			return `
                <div class="col-lg-6">
                    <div class="salary-extreme-block border rounded-4 p-3 p-md-4">
						<div class="salary-extreme-block__heading bg-info rounded-4 px-3 px-md-4 mb-3 mb-md-4">
							<div class="salary-extreme-block__label d-inline-flex align-items-center bg-white mb-3 px-3">
								${labelIcon}
								<strong class="mb-0 position-relative d-block z-3">${label}</strong>
							</div>
							<h5 class="extreme-function-name fw-bold">
								${formatedFunctionName}
							</h5>
                        </div>

                        <!-- Progress bars -->
                        <div class="extreme-progress-bars mb-3 mb-md-4">
                            <!-- Bărbați -->
                            <div class="extreme-progress-bars__item mb-3 mb-md-4">
                                <div class="progress border border-2 border-success-subtle bg-white mb-3">
                                    <div class="progress-bar ${maleProgressClass}"
                                         role="progressbar"
                                         style="width: ${malePercent}%"
                                         aria-valuenow="${malePercent}"
                                         aria-valuemin="0"
                                         aria-valuemax="100">
                                    </div>
                                </div>
                                <div class="d-flex align-items-center justify-content-start">
                                	<span class="icon me-2">
                                		<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
											<path d="M14.5 2.25008C14.4006 2.24867 14.3019 2.26703 14.2097 2.30409C14.1175 2.34115 14.0336 2.39617 13.9628 2.46595C13.892 2.53574 13.8358 2.61889 13.7974 2.71059C13.7591 2.80228 13.7393 2.90068 13.7393 3.00007C13.7393 3.09947 13.7591 3.19787 13.7974 3.28956C13.8358 3.38126 13.892 3.46441 13.9628 3.5342C14.0336 3.60398 14.1175 3.659 14.2097 3.69606C14.3019 3.73312 14.4006 3.75148 14.5 3.75007H19.6074L15.0117 8.3448C15.0016 8.35558 14.9919 8.36665 14.9824 8.378C13.5573 7.2055 11.7343 6.50007 9.75 6.50007C5.20253 6.50007 1.5 10.2026 1.5 14.7501C1.5 19.2975 5.20253 23.0001 9.75 23.0001C14.2975 23.0001 18 19.2975 18 14.7501C18 12.7244 17.2617 10.8695 16.0449 9.43172C16.0546 9.42317 16.064 9.41438 16.0732 9.40535L20.75 4.72859V10.0001C20.7486 10.0995 20.767 10.1981 20.804 10.2904C20.8411 10.3826 20.8961 10.4665 20.9659 10.5373C21.0357 10.6081 21.1188 10.6643 21.2105 10.7026C21.3022 10.741 21.4006 10.7608 21.5 10.7608C21.5994 10.7608 21.6978 10.741 21.7895 10.7026C21.8812 10.6643 21.9643 10.6081 22.0341 10.5373C22.1039 10.4665 22.1589 10.3826 22.196 10.2904C22.233 10.1981 22.2514 10.0995 22.25 10.0001V3.00007C22.25 2.80117 22.171 2.61041 22.0303 2.46977C21.8897 2.32912 21.6989 2.25009 21.5 2.25008H14.5ZM9.75 8.00007C13.4868 8.00007 16.5 11.0133 16.5 14.7501C16.5 18.4869 13.4868 21.5001 9.75 21.5001C6.01319 21.5001 3 18.4869 3 14.7501C3 11.0133 6.01319 8.00007 9.75 8.00007Z" fill="#007B43"/>
										</svg>
									</span>
                                    <span class="text-lowercase me-1">${averageSalaryLabelM || 'Bărbați'}</span>
                                    <span class="fw-bold">
                                        ${this.formatCurrency(annualM)}
                                        ${!isMaleHigher && difference > 0 ? `<span class="${highlightTxtClass}">(-${difference.toFixed(2).replace('.', ',')}%)</span>` : ''}
                                    </span>
                                </div>
                            </div>

                            <!-- Femei -->
                            <div class="extreme-progress-bars__item">
                                <div class="progress border border-2 border-warning bg-white mb-3">
                                    <div class="progress-bar ${femaleProgressClass}"
                                         role="progressbar"
                                         style="width: ${femalePercent}%"
                                         aria-valuenow="${femalePercent}"
                                         aria-valuemin="0"
                                         aria-valuemax="100">
                                    </div>
                                </div>
                                <div class="d-flex align-items-center justify-content-start">
                                	<span class="icon me-2">
										<svg width="24" height="24" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
											<g clip-path="url(#clip0_667_17601)">
											<path d="M11.75 0.5C7.20253 0.5 3.5 4.20253 3.5 8.75C3.5 13.0442 6.80298 16.5809 11 16.9619V19.5H8.25C8.15062 19.4986 8.05194 19.517 7.95972 19.554C7.86749 19.5911 7.78355 19.6461 7.71277 19.7159C7.642 19.7857 7.58579 19.8688 7.54743 19.9605C7.50907 20.0522 7.48932 20.1506 7.48932 20.25C7.48932 20.3494 7.50907 20.4478 7.54743 20.5395C7.58579 20.6312 7.642 20.7143 7.71277 20.7841C7.78355 20.8539 7.86749 20.9089 7.95972 20.946C8.05194 20.983 8.15062 21.0014 8.25 21H11V23.25C10.9986 23.3494 11.017 23.4481 11.054 23.5403C11.0911 23.6325 11.1461 23.7164 11.2159 23.7872C11.2857 23.858 11.3688 23.9142 11.4605 23.9526C11.5522 23.9909 11.6506 24.0107 11.75 24.0107C11.8494 24.0107 11.9478 23.9909 12.0395 23.9526C12.1312 23.9142 12.2143 23.858 12.2841 23.7872C12.3539 23.7164 12.4089 23.6325 12.446 23.5403C12.483 23.4481 12.5014 23.3494 12.5 23.25V21H15.25C15.3494 21.0014 15.4481 20.983 15.5403 20.946C15.6325 20.9089 15.7164 20.8539 15.7872 20.7841C15.858 20.7143 15.9142 20.6312 15.9526 20.5395C15.9909 20.4478 16.0107 20.3494 16.0107 20.25C16.0107 20.1506 15.9909 20.0522 15.9526 19.9605C15.9142 19.8688 15.858 19.7857 15.7872 19.7159C15.7164 19.6461 15.6325 19.5911 15.5403 19.554C15.4481 19.517 15.3494 19.4986 15.25 19.5H12.5V16.9619C16.697 16.5809 20 13.0442 20 8.75C20 4.20253 16.2975 0.5 11.75 0.5ZM11.75 2C15.4868 2 18.5 5.01319 18.5 8.75C18.5 12.4868 15.4868 15.5 11.75 15.5C8.01319 15.5 5 12.4868 5 8.75C5 5.01319 8.01319 2 11.75 2Z" fill="#ED6000"/>
											</g>
											<defs>
											<clipPath id="clip0_667_17601">
											<rect width="24" height="24" fill="white"/>
											</clipPath>
											</defs>
										</svg>
									</span>
                                    <span class="text-lowercase me-1">${averageSalaryLabelF || 'Femei'}</span>
                                    <span class="fw-bold">
                                        ${this.formatCurrency(annualF)}
                                        ${isMaleHigher && difference > 0 ? `<span class="${highlightTxtClass}">(-${difference.toFixed(2).replace('.', ',')}%)</span>` : ''}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Description -->
                        <div class="extreme-description border rounded-4 p-3 p-md-4">
                            <p class="mb-0">${description}</p>
                        </div>
                    </div>
                </div>
            `;
		},

		/**
		 * Formatare valută
		 */
		formatCurrency: function(amount) {
			return new Intl.NumberFormat('ro-RO', {
				style: 'currency',
				currency: 'MDL',
				minimumFractionDigits: 0
			}).format(amount);
		},

		/**
		 * FUNCȚIE HELPER - Formatează listă de funcții separate prin virgulă
		 */
		formatFunctionsList: function(functionsArray) {
			if (!functionsArray || functionsArray.length === 0) return '';

			const names = functionsArray.map(f => this.formatClearTitles(f.name));
			const $i18n = salaryCalcData.i18n;

			if (names.length === 1) {
				return `<strong>${names[0]}</strong>`;
			} else if (names.length === 2) {
				return `<strong>${names[0]}</strong> și <strong>${names[1]}</strong>`;
			} else {
				const lastFunc = names.pop();
				return `<strong>${names.join('</strong>, <strong>')}</strong> ${$i18n.and} <strong>${lastFunc}</strong>`;
			}
		},

		/**
		 * Salvare date step în cookies
		 */
		saveStepData: function() {
			const step = this.currentStep;

			if (step === 1) {
				this.saveStep1Data();
			} else if (step === 2) {
				this.saveStep2Data();
			} else if (step === 3) {
				this.saveStep3Data();
			}
		},

		/**
		 * Salvare Step 1
		 */
		saveStep1Data: function() {
			const functions = [];

			$('.function-row:visible').each(function() {
				const $groupEl = $(this).find('.function-group, .input-name').first();

				functions.push({
					group: $groupEl.val(),
					groupType: $groupEl.is('input') ? 'manual' : 'select',
					function: $(this).find('.function-name').val() || '',
					level: $(this).find('.education-level').val(),
					group_level: $(this).find('.group-level').val(),
				});
			});

			this.setCookie('step1_functions', JSON.stringify(functions));
		},


		/**
		 * Salvare Step 2
		 */
		saveStep2Data: function() {
			const salaryType = $('input[name="salary_type"]:checked').val();
			this.setCookie('step2_salary_type', salaryType);
		},

		/**
		 * Salvare Step 3
		 */
		saveStep3Data: function() {
			const data = [];

			$('#salary-data-tbody tr').each(function() {
				const rowData = {
					funcId: $(this).data('func-id')
				};

				$(this).find('input').each(function() {
					const name = $(this).attr('name');
					const val = $(this).val();
					rowData[name] = val;
				});

				data.push(rowData);
			});

			this.setCookie('step3_data', JSON.stringify(data));
		},

		/**
		 * Încărcare Step 3 data
		 */
		loadStep3Data: function() {
			const data = this.getCookie('step3_data');

			if (data) {
				const parsed = JSON.parse(data);

				parsed.forEach(rowData => {
					const $row = $('[data-func-id="' + rowData.funcId + '"]');

					Object.keys(rowData).forEach(key => {
						if (key !== 'funcId') {
							$row.find('[name="' + key + '"]').val(rowData[key]);
						}
					});
				});
			}
		},

		/**
		 * Încărcare din cookies la start
		 */
		loadFromCookies: function() {
			// Load step 1
			const step1Data = this.getCookie('step1_functions');
			if (step1Data) {
				const functions = JSON.parse(step1Data);
				// TODO: Restore step 1 data
			}

			// Load step 2
			const step2Data = this.getCookie('step2_salary_type');
			if (step2Data) {
				$('input[name="salary_type"][value="' + step2Data + '"]').prop('checked', true);
			}
		},

		/**
		 * Set cookie
		 */
		setCookie: function(name, value) {
			const d = new Date();
			d.setTime(d.getTime() + (this.cookieExpireDays * 24 * 60 * 60 * 1000));
			const expires = "expires=" + d.toUTCString();
			document.cookie = this.cookiePrefix + name + "=" + value + ";" + expires + ";path=/";
		},

		/**
		 * Get cookie
		 */
		getCookie: function(name) {
			const cookieName = this.cookiePrefix + name + "=";
			const ca = document.cookie.split(';');

			for (let i = 0; i < ca.length; i++) {
				let c = ca[i];
				while (c.charAt(0) == ' ') {
					c = c.substring(1);
				}
				if (c.indexOf(cookieName) == 0) {
					return c.substring(cookieName.length, c.length);
				}
			}
			return null;
		},

		restoreStep1Data: function() {
			const data = this.getCookie('step1_functions');
			if (!data) return;

			const functions = JSON.parse(data);
			const $container = $('#functions-container');
			const $template = $('#function-row-template');

			// ascunde primul rând real (nu template-ul)
			$container.find('.function-row:not([data-template]):first').hide();

			functions.forEach((item, index) => {
				const $row = $template.clone().show();
				$row.removeAttr('id').removeAttr('data-template');

				// curăță artefactele Select2 moștenite din clonare
				$row.find('.select2-container').remove();
				$row.find('select').removeClass('select2-hidden-accessible').removeAttr('style').removeData();

				// Function
				if (item.groupType === 'manual') {
					$row.find('.item-name').html(`
				<input type="text"
					name="function_group[]"
					class="input-name form-control"
					autocomplete="off"
					data-bwignore="true"
					data-1p-ignore
					data-lpignore="true"
					value="${item.group}"
					required>
					`);
					$row.find('.function-name').remove();
				} else if (item.group) {
					const $groupSelect = $row.find('.function-group');
					const restoredOption = new Option(item.group, item.group, true, true);
					$groupSelect.append(restoredOption).trigger('change');
				}


				// GROUP group_level
				const $new_group = $row.find('.group-level');
				const defaultGroupOptions = ['fara-grupa', 'new-group'];
				if (defaultGroupOptions.includes(item.group_level)) {
					$new_group.val(item.group_level);
				} else {
					$row.find('.item-group .select2-container').remove();
					$new_group.replaceWith(`
						<div class="input-with-reset">
							<input type="text" name="group_level[]" class="group-level form-control" value="${item.group_level}" required>
							<button type="button" class="btn-reset-field" title="Reset">
								<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><path d="M183.1 137.4C170.6 124.9 150.3 124.9 137.8 137.4C125.3 149.9 125.3 170.2 137.8 182.7L275.2 320L137.9 457.4C125.4 469.9 125.4 490.2 137.9 502.7C150.4 515.2 170.7 515.2 183.2 502.7L320.5 365.3L457.9 502.6C470.4 515.1 490.7 515.1 503.2 502.6C515.7 490.1 515.7 469.8 503.2 457.3L365.8 320L503.1 182.6C515.6 170.1 515.6 149.8 503.1 137.3C490.6 124.8 470.3 124.8 457.8 137.3L320.5 274.7L183.1 137.4z"/></svg>
							</button>
						</div>
					`);
				}

				// LEVEL
				const $level = $row.find('.education-level');
				const defaultLevelOptions = ['fara-nivel', 'new-level'];
				if (defaultLevelOptions.includes(item.level)) {
					$level.val(item.level);
				} else {
					$row.find('.item-level .select2-container').remove();
					$level.replaceWith(`
						<div class="input-with-reset">
							<input type="text" name="education_level[]" class="education-level form-control" value="${item.level}" required>
							<button type="button" class="btn-reset-field" title="Reset">
								<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 640 640"><path d="M183.1 137.4C170.6 124.9 150.3 124.9 137.8 137.4C125.3 149.9 125.3 170.2 137.8 182.7L275.2 320L137.9 457.4C125.4 469.9 125.4 490.2 137.9 502.7C150.4 515.2 170.7 515.2 183.2 502.7L320.5 365.3L457.9 502.6C470.4 515.1 490.7 515.1 503.2 502.6C515.7 490.1 515.7 469.8 503.2 457.3L365.8 320L503.1 182.6C515.6 170.1 515.6 149.8 503.1 137.3C490.6 124.8 470.3 124.8 457.8 137.3L320.5 274.7L183.1 137.4z"/></svg>
							</button>
						</div>
					`);
				}


				$container.append($row);
				initSelect2($row);
			});

			this.updateRowNumbers();
			this.updateRemoveButtons();
		},

		/**
		 * Clear all cookies
		 */
		clearAllCookies: function() {
			this.setCookie('step1_functions', '');
			this.setCookie('step2_salary_type', '');
			this.setCookie('step3_data', '');
			this.setCookie('current_step', '');
		},

		printReport: function() {
			// Pentru moment, print
			window.print();
		},

		prepareContentForPdf: function() {

			document.querySelector('.salary-calc-wrapper__legend')?.classList.add('d-none');
			document.querySelector('.calc-step-4 .step-actions')?.classList.add('d-none');
		},

		restoreContentFromPdf: function() {

			document.querySelector('.salary-calc-wrapper__legend')?.classList.remove('d-none');
			document.querySelector('.calc-step-4 .step-actions')?.classList.remove('d-none');
		},

		// Funcție NOUĂ pentru a adăuga header/footer pe fiecare pagină
		addHeaderFooterToPdf: async function(pdf, pageNum, totalPages) {
			const pageWidth = pdf.internal.pageSize.getWidth();
			const pageHeight = pdf.internal.pageSize.getHeight();
			const margin = 10;

			// HEADER - convertim HTML la imagine și adăugăm
			const headerEl = document.querySelector('.pdf-header');
			if (headerEl) {
				headerEl.classList.remove('d-none');

				const headerCanvas = await html2canvas(headerEl, {
					scale: 2,
					useCORS: true,
					backgroundColor: '#ffffff'
				});

				const headerImgData = headerCanvas.toDataURL('image/png');
				const headerHeight = 12; // Ajustează după nevoie

				pdf.addImage(headerImgData, 'PNG', margin, 5, pageWidth - margin * 2, headerHeight);

				headerEl.classList.add('d-none');
			}

			// FOOTER - la fel
			const footerEl = document.querySelector('.pdf-footer');
			if (footerEl) {
				footerEl.classList.remove('d-none');

				const footerCanvas = await html2canvas(footerEl, {
					scale: 2,
					useCORS: true,
					backgroundColor: '#ffffff'
				});

				const footerImgData = footerCanvas.toDataURL('image/png');
				const footerHeight = 30; // Ajustează după nevoie

				pdf.addImage(
					footerImgData,
					'PNG',
					margin,
					pageHeight - footerHeight - 5,
					pageWidth - margin * 2,
					footerHeight
				);

				footerEl.classList.add('d-none');
			}

			// Număr pagină (opțional)
			pdf.setFontSize(10);
			pdf.setTextColor(128, 128, 128);
			pdf.text(
				`Pagina ${pageNum} din ${totalPages}`,
				pageWidth / 2,
				pageHeight - 5,
				{ align: 'center' }
			);
		},

		prepareTabsForPdf: function() {
			const tabPanes = document.querySelectorAll('.tab-pane');
			const salaryTabs = document.querySelector('#salaryTabs');

			// salvăm starea inițială
			const state = {
				activePaneId: document.querySelector('.tab-pane.show.active')?.id || null
			};

			tabPanes.forEach(pane => {
				pane.classList.add('show', 'active');
				pane.style.display = 'block';
			});

			salaryTabs.classList.add('d-none');

			return state;
		},

		restoreTabsAfterPdf: function(state) {
			const tabPanes = document.querySelectorAll('.tab-pane');
			const salaryTabs = document.querySelector('#salaryTabs');

			salaryTabs.classList.remove('d-none');

			tabPanes.forEach(pane => {
				pane.classList.remove('show', 'active');
				pane.style.display = '';
			});

			if (state.activePaneId) {
				const activePane = document.getElementById(state.activePaneId);
				if (activePane) {
					activePane.classList.add('show', 'active');
				}
			}
		},

		downloadReport: async function() {
			const salaryType = this.getCookie('step2_salary_type');
			const reportEl = document.getElementById('report-wrapper');
			if (!reportEl) return;

			// ✅ AFIȘEAZĂ LOADING OVERLAY
			this.showPdfLoadingOverlay();

			try {
				const { jsPDF } = window.jspdf;
				const pdf = new jsPDF('p', 'mm', 'a4');
				const margin = 15;
				const pageWidth = pdf.internal.pageSize.getWidth();
				const pageHeight = pdf.internal.pageSize.getHeight();
				const contentWidth = pageWidth - margin * 2;

				const headerFooterSpace = 30;
				const availableHeight = pageHeight - margin * 2 - headerFooterSpace;

				this.prepareContentForPdf();

				let tabState = null;

				// Array pentru a stoca imaginile paginilor
				const pageImages = [];

				// Funcție pentru a captura conținutul și împărți pe pagini
				const captureContent = async (canvas) => {
					const imgData = canvas.toDataURL('image/png');
					const imgHeight = (canvas.height * contentWidth) / canvas.width;

					let heightLeft = imgHeight;
					let yOffset = 0;

					while (heightLeft > 0) {
						pageImages.push({
							imgData: imgData,
							imgHeight: imgHeight,
							yOffset: yOffset,
							contentWidth: contentWidth
						});

						heightLeft -= availableHeight;
						yOffset += availableHeight;
					}
				};

				// PASUL 1: Capturăm tot conținutul
				if (salaryType === 'ambele') {
					tabState = this.prepareTabsForPdf();
					const tabs = reportEl.querySelectorAll('.tab-pane');

					for (const tab of tabs) {
						this.showOnlyTab(tab);

						const canvas = await html2canvas(reportEl, {
							scale: 2,
							useCORS: true,
							backgroundColor: '#ffffff',
							scrollY: -window.scrollY
						});

						await captureContent(canvas);
					}

					this.restoreTabsAfterPdf(tabState);
				} else {
					const canvas = await html2canvas(reportEl, {
						scale: 2,
						useCORS: true,
						backgroundColor: '#ffffff',
						scrollY: -window.scrollY
					});

					await captureContent(canvas);
				}

				this.restoreContentFromPdf();

				// PASUL 2: Generăm PDF-ul
				const totalPages = pageImages.length;

				// Cache pentru header/footer
				let headerImgData = null;
				let footerImgData = null;

				const headerEl = document.querySelector('.pdf-header');
				const footerEl = document.querySelector('.pdf-footer');

				if (headerEl) {
					headerEl.classList.remove('d-none');
					const headerCanvas = await html2canvas(headerEl, {
						scale: 2,
						useCORS: true,
						backgroundColor: '#ffffff'
					});
					headerImgData = headerCanvas.toDataURL('image/png');
					headerEl.classList.add('d-none');
				}

				if (footerEl) {
					footerEl.classList.remove('d-none');
					const footerCanvas = await html2canvas(footerEl, {
						scale: 2,
						useCORS: true,
						backgroundColor: '#ffffff'
					});
					footerImgData = footerCanvas.toDataURL('image/png');
					footerEl.classList.add('d-none');
				}

				// Adăugăm fiecare pagină
				for (let i = 0; i < totalPages; i++) {
					if (i > 0) {
						pdf.addPage();
					}

					const pageNum = i + 1;
					const page = pageImages[i];

					// HEADER
					if (headerImgData) {
						const headerHeight = 11;
						pdf.addImage(headerImgData, 'PNG', margin, 5, contentWidth, headerHeight);
					}

					// CONȚINUT
					const positionY = margin + 5;
					pdf.addImage(
						page.imgData,
						'PNG',
						margin,
						positionY - page.yOffset,
						page.contentWidth,
						page.imgHeight
					);

					// FOOTER - adaugam doar pe ultima pagina
					if (footerImgData && i === totalPages - 1) {
						const footerHeight = 30;
						pdf.addImage(
							footerImgData,
							'PNG',
							margin,
							pageHeight - footerHeight - 5,
							contentWidth,
							footerHeight
						);
					}

					// NUMĂR PAGINĂ
					pdf.setFontSize(10);
					pdf.setTextColor(128, 128, 128);
					pdf.text(
						`Pagina ${pageNum} din ${totalPages}`,
						pageWidth / 2,
						pageHeight - 5,
						{ align: 'center' }
					);
				}

				// ✅ GENEREAZĂ NUME FIȘIER DESCRIPTIV
				const currentDate = new Date().toISOString().split('T')[0]; // 2026-02-10
				const companyName = 'Raport-Salarial';
				const filename = `${companyName}_${currentDate}.pdf`;

				// ✅ SALVEAZĂ PDF cu nume frumos
				pdf.save(filename);

				// SAU dacă vrei să deschizi în tab nou:
				const pdfBlob = pdf.output('blob');
				const pdfUrl = URL.createObjectURL(pdfBlob);
				const newWindow = window.open(pdfUrl, '_blank');

				// Setează titlul tab-ului (nu funcționează în toate browserele)
				if (newWindow) {
				    newWindow.document.title = filename;
				}

			} catch (error) {
				console.error('Eroare la generarea PDF:', error);
				alert('A apărut o eroare la generarea raportului PDF. Vă rugăm încercați din nou.');
			} finally {
				// ✅ ASCUNDE LOADING OVERLAY
				this.hidePdfLoadingOverlay();
			}
		},


		/**
		 * ✅ AFIȘEAZĂ OVERLAY DE LOADING
		 */
		showPdfLoadingOverlay: function() {
			const $i18n = salaryCalcData.i18n;
			const overlay = document.createElement('div');
			overlay.id = 'pdf-loading-overlay';
			overlay.innerHTML = `
				<div class="pdf-loading-content">
					<div class="pdf-loading-spinner"></div>
					<p class="pdf-loading-text">${$i18n.report_generating}</p>
					<p class="pdf-loading-subtext">${$i18n.report_waiting}</p>
				</div>
			`;
			document.body.appendChild(overlay);

			// Trigger animation
			setTimeout(() => {
				overlay.classList.add('show');
			}, 10);
		},

		/**
		 * ✅ ASCUNDE OVERLAY DE LOADING
		 */
		hidePdfLoadingOverlay: function() {
			const overlay = document.getElementById('pdf-loading-overlay');
			if (overlay) {
				overlay.classList.remove('show');
				setTimeout(() => {
					overlay.remove();
				}, 300);
			}
		},


		showOnlyTab: function(activeTab) {
			document.querySelectorAll('.tab-pane').forEach(pane => {
				pane.style.display = pane === activeTab ? 'block' : 'none';
			});
		},

		/**
		 * Clear the functions title (remove the ID's)
		 *
		 * from: 333302 - Agent/agentă de recrutare => Agent/agentă de recrutare
		 *
		 */
		formatClearTitles: function(str) {
			if (typeof str !== 'string') return '';
			return str.replace(/^\d+\s*-\s*/, '');
		},

		/**
		 * Map data to table rows
		 */
		mapDataForReport: function(data, type) {
			return data.map(item => {
				const clone = JSON.parse(JSON.stringify(item));

				clone.salaryType = type;

				if (type === 'avg') {
					clone.salary.male.monthly = item.salary.male.avg;
					clone.salary.female.monthly = item.salary.female.avg;
				}

				if (type === 'median') {
					clone.salary.male.monthly = item.salary.male.median;
					clone.salary.female.monthly = item.salary.female.median;
				}

				return clone;
			});
		},

		// Verifica datele pentru tooltip
		getGenderDifferenceTooltip: function(result) {
			const i18n = salaryCalcData.i18n;
			// const diff = result.difference.toFixed(2).replace('.', ',');
			const diff = result.difference.toString().replace('.', ',');

			if (result.lowerGender === 'feminin') {
				return i18n.tooltip_women_lower.replace('{diff}', diff);
			}

			if (result.lowerGender === 'masculin') {
				return i18n.tooltip_men_lower.replace('{diff}', diff);
			}

			return i18n.tooltip_equal;
		},

		initTooltips: function(context = document) {
			const tooltipTriggerList = [].slice.call(
				context.querySelectorAll('[data-bs-toggle="tooltip"]')
			);

			tooltipTriggerList.forEach(el => {
				new bootstrap.Tooltip(el);
			});
		},

		/**
		 * Set active step number
		 *
		 * (remove in production)
		 * @param stepNumber
		 */
		setCurrentStepActive: function(stepNumber) {
			this.currentStep = stepNumber;

			// Ascunde toate
			$('.calc-step').removeClass('active').hide();

			// Activează step-ul dorit
			$('.calc-step-' + stepNumber).addClass('active').show();

			// Update progress indicator
			this.updateProgress();

			// Pregătește step-ul
			if (stepNumber === 3) {
				this.prepareStep3();
			} else if (stepNumber === 4) {
				// IMPORTANT: pregătește mai întâi step 3 pentru a popula DOM-ul
				this.prepareStep3();
				// Apoi generează raportul
				this.generateReport();
			}
		}
	};


	/**
	 * Check if a value exists in a select element
	 */
	function optionExists($select, value) {
		return $select.find('option[value="' + value + '"]').length > 0;
	}

	// Inițializare la document ready
	$(document).ready(function() {

		if (!$('#salary-calculator').length) {
			return;
		}

		if (!isMobileOrTablet()) {
			SalaryCalculator.init();
			// SalaryCalculator.setCurrentStepActive(4);
		} else {
			showMobileNotice();
		}

		// forceSelect2DropdownBelow();  // dezactivat — buggy pe rânduri clonate; folosim dropdownParent pe td

		initSelect2($(document));
	});

	/**
	 * Hack: forțează dropdown-ul Select2 să apară mereu sub input,
	 * chiar dacă suntem la finalul paginii (Select2 by default îl pune deasupra
	 * când nu are spațiu jos). Override `_positionDropdown` din adapterul AttachBody.
	 * Rulează o singură dată, înainte de prima inițializare Select2.
	 */
	function forceSelect2DropdownBelow() {
		if (!$.fn.select2 || !$.fn.select2.amd) return;
		if (window.__select2DropdownBelowPatched) return;
		window.__select2DropdownBelowPatched = true;

		$.fn.select2.amd.require(['select2/dropdown/attachBody'], function (AttachBody) {
			const original = AttachBody.prototype._positionDropdown;
			AttachBody.prototype._positionDropdown = function () {
				original.apply(this, arguments);

				const $container = this.$container;
				const $dropdown = this.$dropdown;
				if (!$container || !$dropdown) return;

				$container
					.removeClass('select2-container--above')
					.addClass('select2-container--below');
				$dropdown
					.removeClass('select2-dropdown--above')
					.addClass('select2-dropdown--below');

				const offset = $container.offset();
				$dropdown.css({
					top: offset.top + $container.outerHeight(false)
				});
			};
		});
	}

	function initSelect2($context) {
		const $i18nEl = salaryCalcData.i18n;

		$context.find('.function-group').each(function () {
			const $sel = $(this);
			// Cleanup orice instanță anterioară (chiar fără clasa marker), apoi orfanele Select2 din parent
			try {
				if ($sel.hasClass('select2-hidden-accessible') || $sel.data('select2')) {
					$sel.select2('destroy');
				}
			} catch (e) { /* ignore */ }
			$sel.parent().find('.select2-container').remove();
			$sel.select2({
				width: '100%',
				placeholder: $i18nEl.placeholder_function_group,
				minimumInputLength: 2,
				delay: 300,
				ajax: {
					url: salaryCalcData.ajaxUrl,
					dataType: 'json',
					data: function(params) {
						return {
							action: 'plataegala_search_functions',
							q: params.term || '',
							page: params.page || 1,
							nonce: salaryCalcData.nonce
						};
					},
					processResults: function(data, params) {
						params.page = params.page || 1;
						return {
							results: data.results,
							pagination: { more: data.pagination.more }
						};
					},
					cache: true
				},
				language: {
					noResults: function() { return $i18nEl.no_results_found; },
					inputTooShort: function() { return $i18nEl.input_too_short; },
					searching: function() { return $i18nEl.searching; }
				}
			});
		});

		$context.find('.group-level').each(function () {
			const $sel = $(this);
			if ($sel.is('input')) return;
			try {
				if ($sel.hasClass('select2-hidden-accessible') || $sel.data('select2')) {
					$sel.select2('destroy');
				}
			} catch (e) { /* ignore */ }
			$sel.parent().find('.select2-container').remove();
			$sel.select2({
				width: '100%',
				placeholder: $i18nEl.placeholder_group_level,
				dropdownCssClass: 'no-search-input',
				language: {
					noResults: function () {
						return $i18nEl.no_levels_found;
					}
				},
			});
		});

		$context.find('.education-level').each(function () {
			const $sel = $(this);
			if ($sel.is('input')) return;
			try {
				if ($sel.hasClass('select2-hidden-accessible') || $sel.data('select2')) {
					$sel.select2('destroy');
				}
			} catch (e) { /* ignore */ }
			$sel.parent().find('.select2-container').remove();
			$sel.select2({
				width: '100%',
				placeholder: $i18nEl.placeholder_education_level,
				dropdownCssClass: 'no-search-input',
				language: {
					noResults: function () {
						return $i18nEl.no_levels_found;
					}
				}
			});
		});

	}

	// Rulează o singură dată — în afara initSelect2 pentru a evita duplicate
	$(document).off('select2:opening').on('select2:opening', function() {
		const searchField = document.querySelector('.select2-search__field');
		if (searchField) {
			searchField.blur();
		}
	});

	// Forțează dropdown-ul Select2 mereu sub input, indiferent de spațiul disponibil.
	// Repoziționează HELPER container-ul (cel cu width/height 0 din body) — dropdown-ul îl urmează.
	$(document).off('select2:open.forceBelow').on('select2:open.forceBelow', '.function-group, .group-level, .education-level', function () {
		const $sel = $(this);
		requestAnimationFrame(function () {
			const $triggerContainer = $sel.next('.select2-container');
			if (!$triggerContainer.length) return;
			// Helper container: cel ultim appendat la <body>, are select2-container--open
			const $helper = $('body > .select2-container.select2-container--open').last();
			if (!$helper.length) return;
			const $dropdown = $helper.find('.select2-dropdown');
			if (!$dropdown.length) return;

			const rect = $triggerContainer[0].getBoundingClientRect();
			const top = rect.bottom + window.pageYOffset;
			const left = rect.left + window.pageXOffset;

			// Setează helper-ul EXACT la bottom-ul input-ului trigger
			$helper.css({
				top: top + 'px',
				left: left + 'px'
			});
			$helper.removeClass('select2-container--above').addClass('select2-container--below');
			$dropdown.removeClass('select2-dropdown--above').addClass('select2-dropdown--below');
			// Dropdown e în helper → top:0 înseamnă chiar sub trigger
			$dropdown.css({ top: '0px', left: '0px', width: rect.width + 'px' });
		});
	});

})(jQuery);


function sprintf(str, ...args) {
	return str.replace(/%s/g, () => args.shift());
}

// init bootstrap tooltips
const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]')
const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl))


// check if is a mobile device
function isDesktopDevice() {
	const minDesktopWidth = 961;
	const isTouch = 'ontouchstart' in window || navigator.maxTouchPoints > 0;

	return window.innerWidth >= minDesktopWidth && !isTouch;
}
function isMobileOrTablet() {
	const ua = navigator.userAgent.toLowerCase();

	const isMobile = /android|iphone|ipod|blackberry|windows phone/.test(ua);
	const isTablet = /ipad|android(?!.*mobile)|tablet|kindle|silk/.test(ua);

	// iPadOS (care se dă drept Mac)
	const isIpadOS = navigator.platform === 'MacIntel' && navigator.maxTouchPoints > 1;

	return isMobile || isTablet || isIpadOS;
}


// display a notice
function showMobileNotice() {
	const previewImg = salaryCalcData.preview_img;
	const noticeHtml = `
        <div id="mobile-notice">
        	<h2 class="fw-bold">Calculatorul diferenței salariale este optimizat pentru desktop</h2>

            <div class="mobile-notice__box alert alert-info">
				<div class="row align-items-center flex-column-reverse flex-md-row">
					<div class="col-md-8">
						<h4 class="mb-3 mb-md-4">
							Navigare ușoară și claritate maximă pe un ecran mai mare
						</h4>
						<p>
							Ne dorim să explorați toate datele cu ușurință și să aveți o imagine de ansamblu cât mai clară.
							De aceea, am optimizat acest instrument special pentru laptop sau calculator, unde interfața devine mai spațioasă,
							iar informațiile sunt mult mai ușor de urmărit și de gestionat de către dumneavoastră.
						</p>
						<p class="mobile-notice__small fw-bold mb-0">
							<strong>Notă privind dispozitivele mobile:</strong> Deoarece acest instrument conține tabele și date complexe, pagina nu este adaptată pentru ecranele mici ale telefoanelor mobile sau tabletelor. Pentru a vă asigura că toate calculele sunt afișate corect și că puteți utiliza toate funcționalitățile, vă rugăm să reveniți pe această pagină de pe un desktop sau laptop.
						</p>
					</div>
					<div class="col-md-4 mb-3 mb-md-0">
						<img src="${previewImg}" alt="calculator salarial" class="img-fluid">
					</div>
				</div>
            </div>
        </div>
    `;
	jQuery('.page-heading').remove();
	jQuery('#salary-calculator').html('');
	jQuery('#salary-calculator').append(noticeHtml);
}

