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
                backgroundColor: ['#C99700', '#8B1E1E', '#A83C30', '#4D7C5A', '#6B7280', '#B45309', '#42586D']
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

    function dashboardUrl(path) {
        return new URL(path, new URL(window.dashboardDataEndpoint, window.location.href));
    }

    function renderTable(id, rows, cells) {
        const body = document.getElementById(id);
        body.replaceChildren();
        body.closest('.table-responsive').hidden = rows.length === 0;
        document.getElementById(id + '-empty').hidden = rows.length !== 0;
        rows.forEach(function (item) {
            const row = document.createElement('tr');
            cells(item).forEach(function (value, index) {
                const cell = document.createElement(index === 0 ? 'th' : 'td');
                if (index === 0) {
                    cell.scope = 'row';
                    const link = document.createElement('a');
                    link.textContent = value.label;
                    link.href = dashboardUrl(value.path);
                    cell.append(link);
                } else {
                    cell.textContent = value;
                }
                row.append(cell);
            });
            body.append(row);
        });
    }

    function updateFilterLinks(parameters) {
        const start = parameters.get('start_date');
        const end = parameters.get('end_date');
        const status = parameters.get('order_status');
        document.querySelectorAll('[data-dashboard-link]').forEach(function (link) {
            const kind = link.dataset.dashboardLink;
            const target = dashboardUrl(kind === 'sales' ? 'reports/index.php?report=sales' : 'orders/index.php');
            if (start) {
                target.searchParams.set(kind === 'sales' ? 'start_date' : 'from', start);
            }
            if (end) {
                target.searchParams.set(kind === 'sales' ? 'end_date' : 'to', end);
            }
            const orderStatus = { completed: 'Completed', pending: 'Pending Payment', orders: status }[kind];
            if (orderStatus) {
                target.searchParams.set('status', orderStatus);
            }
            link.href = target;
        });
    }

    function renderDashboard(data, parameters) {
        const counts = {
            totalTransactions: 'total_transactions',
            totalOrders: 'total_orders',
            pendingOrders: 'pending_orders',
            totalMembers: 'total_members',
            totalProducts: 'total_products',
            totalCategories: 'total_categories',
            lowStockProducts: 'low_stock_products',
            outOfStockProducts: 'out_of_stock_products'
        };
        document.getElementById('totalSales').textContent = formatCurrency(data.total_sales);
        Object.entries(counts).forEach(function ([id, key]) {
            document.getElementById(id).textContent = Number(data[key] || 0).toLocaleString('en-MY');
        });
        updateFilterLinks(parameters);

        renderTable('recent-orders', data.recent_orders, function (row) {
            return [{ label: row.order_number, path: 'orders/detail.php?id=' + Number(row.order_id) },
                row.created_at, row.order_status, formatCurrency(row.total_amount)];
        });
        renderTable('best-sellers', data.best_sellers, function (row) {
            return [{ label: row.name, path: 'products/index.php?mode=edit&id=' + Number(row.id) },
                row.units, formatCurrency(row.revenue)];
        });
        const stockCells = function (row) {
            return [{ label: row.product_name, path: 'inventory/index.php?id=' + Number(row.product_id) }, row.stock_quantity];
        };
        renderTable('low-stock', data.low_stock_alerts, stockCells);
        renderTable('out-of-stock', data.out_of_stock_alerts, stockCells);

        if (typeof Chart !== 'undefined') {
            renderCategoryChart(data.sales_by_category || []);
            renderTimeChart(data.sales_over_time || []);
            renderStatusChart(data.order_status_distribution || []);
        } else {
            [['categoryChart', 'categoryEmpty'], ['timeChart', 'timeEmpty'], ['statusChart', 'statusEmpty']].forEach(function ([canvas, empty]) {
                document.getElementById(empty).textContent = 'Chart unavailable. View the report for the underlying figures.';
                setChartState(canvas, empty, true);
            });
        }
    }

    async function loadDashboard() {
        if (activeRequest) {
            activeRequest.abort();
        }
        const request = new AbortController();
        activeRequest = request;
        errorBox.classList.add('d-none');
        const parameters = new URLSearchParams(new FormData(filterForm));
        setLoading(true);

        try {
            const response = await fetch(window.dashboardDataEndpoint + '?' + parameters.toString(), {
                headers: { Accept: 'application/json' },
                signal: request.signal
            });
            const payload = await response.json();
            if (!response.ok || !payload.success) {
                throw new Error(payload.message || 'Unable to load dashboard data.');
            }
            renderDashboard(payload.data, parameters);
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
