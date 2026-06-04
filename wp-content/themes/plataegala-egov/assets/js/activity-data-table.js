(function() {
    'use strict';

    // Check if chart data exists
    if (typeof plataegala_activity_chart === 'undefined' || !plataegala_activity_chart.chart_data) {
        console.error('Chart data not found');
        return;
    }

    const activities = plataegala_activity_chart.chart_data;
    const years = activities.length > 0 ? Object.keys(activities[0].data) : [];

    // Function to get cell color based on value
    function getCellColor(value) {
        const val = parseFloat(value);

		if (val <= 5.0 && val >= -5.0) return '#D3F3CD';
		if (val >= 5.1) return '#E0F8FB';
        return '#E0F8FB';
    }

    // Generate table HTML
    function generateTable() {
        const tableContainer = document.getElementById('activityDataTable');
        if (!tableContainer) {
            console.error('Table container not found');
            return;
        }

        let html = '<div class="activity-table-wrapper table-responsive">';
        html += '<table class="activity-data-table table mb-3 mb-md-4">';

        // Header row
        html += '<thead><tr>';
        html += '<th class="activity-name">'+plataegala_activity_chart.table_title+'</th>';
        years.forEach(year => {
            html += '<th class="text-center">' + year + '</th>';
        });
        html += '</tr></thead>';

        // Body rows
        html += '<tbody>';
        activities.forEach(activity => {
            html += '<tr>';
            html += '<td class="activity-name">' + activity.id + ' - ' + activity.label + '</td>';

            years.forEach(year => {
                const value = activity.data[year] || '0';
                const color = getCellColor(value);
				const tooltipData =  generateColumnTooltip(activity.label, value);
                html += '<td class="rounded-1" data-bs-toggle="tooltip" data-bs-placement="top"\n' +
					'        data-bs-custom-class="table-tooltip"\n' +
					'        data-bs-html="true"\n' +
					'        data-bs-title="'+ tooltipData +'" style="background-color: ' + color + ';">' + value + '</td>';
            });

            html += '</tr>';
        });
        html += '</tbody>';

        html += '</table>';
        html += '</div>';

        tableContainer.innerHTML = html;
    }

	function generateColumnTooltip(domain, value) {

		const womenLowerData = plataegala_activity_chart.tooltip_women_lower
			                   .replace('%domain%', `<strong>${domain}</strong>`)
							   .replace('%s%', `<strong>${value}%</strong>`);
		const menLowerData = plataegala_activity_chart.tooltip_men_lower
							   .replace('%domain%', `<strong>${domain}</strong>`)
							   .replace('%s%', `<strong>${value}%</strong>`);

		let $tooltip_data = '';
		if (value >= 0 ) {
			$tooltip_data = womenLowerData;
		} else {
			$tooltip_data = menLowerData;
		}

		return $tooltip_data;
	}

	function initTooltips() {
		const tooltipTriggerList = document.querySelectorAll('[data-bs-toggle="tooltip"]')
		const tooltipList = [...tooltipTriggerList].map(tooltipTriggerEl => new bootstrap.Tooltip(tooltipTriggerEl))
	}


    // Initialize on DOM ready
    function init() {
        generateTable();
		initTooltips();
    }

    // Wait for DOM to be ready
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', init);
    } else {
        init();
    }
})();
