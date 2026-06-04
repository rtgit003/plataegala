(function() {
	'use strict';

	// Check if chart data exists
	if (typeof plataegala_activity_chart === 'undefined' || !plataegala_activity_chart.chart_data) {
		console.error('Chart data not found');
		return;
	}

	const activities = plataegala_activity_chart.chart_data;

	// Extract years from first activity's data
	const years = activities.length > 0 ? Object.keys(activities[0].data) : [];

	// Color palette for different activities
	const colorPalette = [
		'#989EA4', '#69C17D', '#A7D962', '#63D9B6', '#5DBECD',
		'#4DDEF5', '#4DA3FF', '#B287F9', '#B7A0E0', '#EF78AF',
		'#E7727D', '#FF8964', '#FFC107', '#F4EE3F', '#DEA18C',
		'#D0DE8B', '#C4C2B9', '#C4D2D8', '#D2D2D2', '#BFBCC0',
	];

	let chart;
	let activeActivities = new Set(['0']); // Start with TOTAL active

	// Custom plugin for vertical line on hover
	const verticalLinePlugin = {
		id: 'verticalLineOnHover',
		afterDraw: function(chart) {
			if (chart.tooltip._active && chart.tooltip._active.length) {
				const ctx = chart.ctx;
				const activePoint = chart.tooltip._active[0];
				const x = activePoint.element.x;
				const topY = chart.scales.y.top;
				const bottomY = chart.scales.y.bottom;

				// Draw vertical line
				ctx.save();
				ctx.beginPath();
				ctx.moveTo(x, topY);
				ctx.lineTo(x, bottomY);
				ctx.lineWidth = 1;
				ctx.strokeStyle = 'rgba(255, 182, 195, 1)';
				ctx.setLineDash([5, 5]);
				ctx.stroke();
				ctx.restore();
			}
		}
	};

	// Initialize chart
	function initChart() {
		const ctx = document.getElementById('economicChart');
		if (!ctx) {
			console.error('Canvas element not found');
			return;
		}

		chart = new Chart(ctx.getContext('2d'), {
			type: 'line',
			data: {
				labels: years,
				datasets: []
			},
			options: {
				responsive: true,
				maintainAspectRatio: false,

				plugins: {
					legend: {
						display: false,
					},
					tooltip: {
						enabled: false,

						external: function(context) {
							// Tooltip Element
							let tooltipEl = document.getElementById('chartjs-tooltip');

							// Create element on first render
							if (!tooltipEl) {
								tooltipEl = document.createElement('div');
								tooltipEl.id = 'chartjs-tooltip';
								tooltipEl.classList.add('chartjs-tooltip');
								tooltipEl.style.background = 'rgba(255, 255, 255, 1)';
								tooltipEl.style.borderRadius = '10px';
								tooltipEl.style.color = 'rgba(0,0,0, 1)';
								tooltipEl.style.opacity = 1;
								tooltipEl.style.pointerEvents = 'none';
								tooltipEl.style.position = 'absolute';
								tooltipEl.style.transform = 'translate(-50%, 0)';
								tooltipEl.style.transition = 'all .1s ease';
								tooltipEl.style.padding = '16px';
								tooltipEl.style.fontSize = '14px';
								tooltipEl.style.zIndex = '1000';
								document.body.appendChild(tooltipEl);
							}

							// Hide if no tooltip
							const tooltipModel = context.tooltip;
							if (tooltipModel.opacity === 0) {
								tooltipEl.style.opacity = 0;
								return;
							}


							// Set Text
							if (tooltipModel.body) {
								const titleLines = tooltipModel.title || [];
								const bodyLines = tooltipModel.body.map(b => b.lines);

								let innerHtml = '';

								// Title (year)
								titleLines.forEach(function(title) {
									innerHtml += '<div class="item-year fw-bold">' + title + '</div>';
								});

								// Body (activities with icons)
								bodyLines.forEach(function(body, i) {
									const datasetIndex = tooltipModel.dataPoints[i].datasetIndex;
									const dataset = context.chart.data.datasets[datasetIndex];
									const activity = activities.find(a => a.label === dataset.label);
									const icon = activity && activity.icon ? activity.icon : '';
									const color = dataset.borderColor;

									const value = tooltipModel.dataPoints[i].parsed.y;

									innerHtml += '<div class="item-data d-flex align-items-center justify-content-between">';

									if (icon) {
										innerHtml += '<div class="item-icon rounded p-1" style="background-color: '+color+' ">';
										innerHtml += '<img src="' + icon + '" style="width: 24px; height: 24px; object-fit: contain;">';
										innerHtml += '</div>';
									}
									innerHtml += '<p class="mb-0">' + dataset.label + ':</p>';
									innerHtml += '<strong class="item-value">' + value + '%</strong>';
									innerHtml += '</div>';
								});

								tooltipEl.innerHTML = innerHtml;
							}

							// Position
							const position = context.chart.canvas.getBoundingClientRect();
							tooltipEl.style.opacity = 1;
							tooltipEl.style.left = position.left + window.pageXOffset + tooltipModel.caretX + 'px';
							tooltipEl.style.top = position.top + window.pageYOffset + tooltipModel.caretY + 'px';
						}
					}
				},
				scales: {
					y: {
						beginAtZero: false,
						ticks: {
							color: '#000',
							font: {
								size: 16,
							},
							callback: function(value) {
								return value + '%';
							}
						},
						grid: {
							color: '#FFB6C3'
						}
					},
					x: {
						grid: {
							display: false
						},
						ticks: {
							color: '#000',
							font: {
								size: 16,
							},
						}
					}
				},
				interaction: {
					mode: 'nearest',
					axis: 'x',
					intersect: false
				}
			},
			plugins: [verticalLinePlugin]
		});
	}

	// Render activity cards
	function renderActivityCards() {
		const grid = document.getElementById('activitiesGrid');
		if (!grid) {
			console.error('Activities grid element not found');
			return;
		}

		grid.innerHTML = ''; // Clear existing cards

		activities.forEach((activity, index) => {
			const color = colorPalette[index % colorPalette.length];
			const card = document.createElement('div');
			card.className = `activity-card ${activeActivities.has(activity.id) ? 'active' : ''}`;
			// card.style.color = color;

			const iconHtml = activity.icon
				? `<div class="icon"><img src="${activity.icon}" alt="${activity.label}"></div>`
				: `<div class="icon">📊</div>`;

			card.innerHTML = `
               ${iconHtml}
               <div class="name">${activity.label}</div>
           `;

			// data title
			card.setAttribute('title', activity.label);

			// for first item
			if( card.classList.contains('active') ) {
				// card.style.borderColor = 'transparent';
				card.style.backgroundColor = color;
			};

			card.addEventListener('click', () => {
				toggleActivity(activity.id, color, card);
			});

			grid.appendChild(card);
		});
	}

	function ___renderActivityCards() {
		const grid = document.getElementById('activitiesGrid');
		if (!grid) {
			console.error('Activities grid element not found');
			return;
		}

		grid.innerHTML = '';

		// Separăm active de inactive
		const activeList   = activities.filter(a => activeActivities.has(a.id));
		const inactiveList = activities.filter(a => !activeActivities.has(a.id));

		// Sortăm doar inactivele după lungimea labelului
		const sortedInactive = inactiveList.sort((a, b) => a.label.length - b.label.length);

		// Active primul, apoi restul sortate
		const sorted = [...activeList, ...sortedInactive];

		sorted.forEach((activity) => {
			const originalIndex = activities.indexOf(activity);
			const color = colorPalette[originalIndex % colorPalette.length];

			const card = document.createElement('div');
			const isActive = activeActivities.has(activity.id);
			card.className = `activity-card ${isActive ? 'active' : ''}`;

			const iconHtml = activity.icon
				? `<div class="icon"><img src="${activity.icon}" alt="${activity.label}"></div>`
				: `<div class="icon">📊</div>`;

			card.innerHTML = `
            ${iconHtml}
            <div class="name">${activity.label}</div>
        `;

			card.setAttribute('title', activity.label);

			if (isActive) {
				card.style.borderColor = color;
				card.style.backgroundColor = color;
			}

			card.addEventListener('click', () => {
				toggleActivity(activity.id, color, card);
			});

			grid.appendChild(card);
		});
	}

	// Toggle activity on/off
	function toggleActivity(activityId, color, item) {
		if (activeActivities.has(activityId)) {
			activeActivities.delete(activityId);
			item.style.borderColor = 'inherit';
			item.style.backgroundColor = 'inherit';
		} else {
			activeActivities.add(activityId);
			item.style.borderColor = color;
			item.style.backgroundColor = color;
		}

		updateChart();
		updateCardStates();
	}

	// Update chart with active datasets
	function updateChart() {
		chart.data.datasets = [];

		activities.forEach((activity, index) => {
			if (activeActivities.has(activity.id)) {
				const color = colorPalette[index % colorPalette.length];
				const dataValues = years.map(year => parseFloat(activity.data[year]) || 0);

				chart.data.datasets.push({
					label: activity.label,
					icon: activity.icon,
					data: dataValues,
					borderColor: color,
					backgroundColor: 'transparent',
					borderWidth: 3,
					tension: 0.3,
					pointRadius: 4,
					pointHoverRadius: 6,
					pointBackgroundColor: color,
					pointBorderColor: '#fff',
					pointBorderWidth: 2
				});
			}
		});

		chart.update('active');
	}

	// Update active states on cards
	function updateCardStates() {
		const cards = document.querySelectorAll('.activity-card');
		cards.forEach((card, index) => {
			if (activities[index] && activeActivities.has(activities[index].id)) {
				card.classList.add('active');
			} else {
				card.classList.remove('active');
			}
		});
	}

	// Initialize on DOM ready
	function init() {
		initChart();
		renderActivityCards();
		// Load initial chart with TOTAL activity
		updateChart();
	}

	// Wait for DOM to be ready
	if (document.readyState === 'loading') {
		document.addEventListener('DOMContentLoaded', init);
	} else {
		init();
	}

})();
