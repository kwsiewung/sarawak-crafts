(function () {
    'use strict';

    const filterForm = document.getElementById('dashboardFilters');
    const resetButton = document.getElementById('resetFilters');
    const loading = document.getElementById('dashboardLoading');
    const errorBox = document.getElementById('dashboardError');
    const errorText = document.getElementById('dashboardErrorText');
    const retryButton = document.getElementById('retryDashboard');

    let categoryChart;
    let timeChart;
    let statusChart;
    let activeRequest;

    function formatCurrency(value) {
        return 'RM ' + Number(value || 0).toLocaleString('en-MY', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function setLoading(isLoading) {
        loading.classList.toggle('d-none', !isLoading);
        filterForm.querySelectorAll('button, input, select').forEach(function (control) {
            control.disabled = isLoading;
        });
    }

    function setChartState(canvasId, emptyId, isEmpty) {
        document.getElementById(canvasId).classList.toggle('d-none', isEmpty);
        document.getElementById(emptyId).classList.toggle('d-none', !isEmpty);
    }

    function showError(message) {
        errorText.textContent = message;
        errorBox.classList.remove('d-none');
    }

    function renderCategoryChart(items) {
        const empty = !items.length;
        setChartState('categoryChart', 'categoryEmpty', empty);
        if (empty) {
            if (categoryChart) {
                categoryChart.destroy();
                categoryChart = null;
            }
            return;
        }

        const data = {
            labels: items.map(function (item) { return item.category; }),
            datasets: [{
                label: 'Sales (RM)',
                data: items.map(function (item) { return item.sales; }),
                backgroundColor: '#8B1E1E',
                borderRadius: 6
            }]
        };
        if (categoryChart) {
            categoryChart.data = data;
            categoryChart.update();
            return;
        }
        categoryChart = new Chart(document.getElementById('categoryChart'), {
            type: 'bar',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: function (value) { return 'RM ' + value; } }
                    }
                }
            }
        });
    }

    function renderTimeChart(items) {
        const empty = !items.length;
        setChartState('timeChart', 'timeEmpty', empty);
        if (empty) {
            if (timeChart) {
                timeChart.destroy();
                timeChart = null;
            }
            return;
        }

        const data = {
            labels: items.map(function (item) { return item.date; }),
            datasets: [{
                label: 'Sales (RM)',
                data: items.map(function (item) { return item.sales; }),
                borderColor: '#8B1E1E',
                backgroundColor: 'rgba(139, 30, 30, 0.12)',
                fill: true,
                tension: 0.25
            }]
        };
        if (timeChart) {
            timeChart.data = data;
            timeChart.update();
            return;
        }
        timeChart = new Chart(document.getElementById('timeChart'), {
            type: 'line',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { callback: function (value) { return 'RM ' + value; } }
                    }
                }
            }
        });
    }

    function renderStatusChart(items) {
        const empty = !items.length;
        setChartState('statusChart', 'statusEmpty', empty);
        if (empty) {
            if (statusChart) {
                statusChart.destroy();
                statusChart = null;
            }
            return;
        }

        const data = {
            labels: items.map(function (item) { return item.status; }),
            datasets: [{
                data: items.map(function (item) { return item.count; }),
                backgroundColor: ['#C99700', '#8B1E1E', '#A83C30', '#4D7C5A', '#6B7280', '#B45309']
            }]
        };
        if (statusChart) {
            statusChart.data = data;
            statusChart.update();
            return;
        }
        statusChart = new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: data,
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'bottom' } }
            }
        });
    }

    function renderDashboard(data) {
        document.getElementById('totalSales').textContent = formatCurrency(data.total_sales);
        document.getElementById('totalTransactions').textContent =
            Number(data.total_transactions || 0).toLocaleString('en-MY');
        document.getElementById('totalMembers').textContent =
            Number(data.total_members || 0).toLocaleString('en-MY');
        document.getElementById('totalProducts').textContent =
            Number(data.total_products || 0).toLocaleString('en-MY');
        document.getElementById('lowStockProducts').textContent =
            Number(data.low_stock_products || 0).toLocaleString('en-MY');
        renderCategoryChart(data.sales_by_category || []);
        renderTimeChart(data.sales_over_time || []);
        renderStatusChart(data.order_status_distribution || []);
    }

    async function loadDashboard() {
        if (typeof Chart === 'undefined') {
            showError('The chart library did not load. Check your connection and retry.');
            setLoading(false);
            return;
        }

        if (activeRequest) {
            activeRequest.abort();
        }
        const request = new AbortController();
        activeRequest = request;
        errorBox.classList.add('d-none');
        setLoading(true);

        const parameters = new URLSearchParams(new FormData(filterForm));
        try {
            const response = await fetch(window.dashboardDataEndpoint + '?' + parameters.toString(), {
                headers: { Accept: 'application/json' },
                signal: request.signal
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'Unable to load dashboard data.');
            }
            renderDashboard(payload.data);
        } catch (error) {
            if (error.name !== 'AbortError') {
                showError(error.message || 'Unable to load dashboard data.');
            }
        } finally {
            if (activeRequest === request) {
                activeRequest = null;
                setLoading(false);
            }
        }
    }

    filterForm.addEventListener('submit', function (event) {
        event.preventDefault();
        loadDashboard();
    });

    resetButton.addEventListener('click', function () {
        filterForm.reset();
        loadDashboard();
    });

    retryButton.addEventListener('click', loadDashboard);
    loadDashboard();
}());
