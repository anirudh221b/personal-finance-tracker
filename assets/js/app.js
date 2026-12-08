document.addEventListener('DOMContentLoaded', () => {
    // Modal Open / Close
    document.querySelectorAll('[data-open-modal]').forEach(btn => {
        btn.addEventListener('click', () => {
            const modal = document.getElementById(btn.dataset.openModal);
            if (modal) modal.classList.remove('hidden');
        });
    });

    document.querySelectorAll('[data-close-modal]').forEach(btn => {
        btn.addEventListener('click', () => {
            btn.closest('.modal-backdrop')?.classList.add('hidden');
        });
    });

    document.querySelectorAll('.modal-backdrop').forEach(backdrop => {
        backdrop.addEventListener('click', e => {
            if (e.target === backdrop) backdrop.classList.add('hidden');
        });
    });

    // Category filter by transaction type
    function bindTypeCategoryFilter(typeSelectId, catSelectId) {
        const typeEl = document.getElementById(typeSelectId);
        const catEl = document.getElementById(catSelectId);
        if (!typeEl || !catEl) return;

        const filter = () => {
            const selectedType = typeEl.value;
            let firstVisible = null;
            Array.from(catEl.options).forEach(opt => {
                if (!opt.dataset.type) return;
                const match = opt.dataset.type === selectedType;
                opt.hidden = !match;
                if (match && !firstVisible) firstVisible = opt;
            });
            const currentOpt = catEl.selectedOptions[0];
            if (currentOpt && currentOpt.hidden && firstVisible) {
                catEl.value = firstVisible.value;
            }
        };

        typeEl.addEventListener('change', filter);
        filter();
    }

    bindTypeCategoryFilter('quickTypeSelect', 'quickCategorySelect');
    bindTypeCategoryFilter('txType', 'txCategory');

    // Transactions Page: Add / Edit Modal
    const txModal = document.getElementById('txModal');
    const openNewTxBtn = document.getElementById('openNewTxBtn');
    if (txModal && openNewTxBtn) {
        openNewTxBtn.addEventListener('click', () => {
            document.getElementById('txModalTitle').textContent = 'Add Transaction';
            document.getElementById('txId').value = '';
            document.getElementById('txType').value = 'expense';
            document.getElementById('txAmount').value = '';
            document.getElementById('txDesc').value = '';
            document.getElementById('txDate').value = new Date().toISOString().slice(0, 10);
            document.getElementById('txType').dispatchEvent(new Event('change'));
            txModal.classList.remove('hidden');
        });

        document.querySelectorAll('.edit-tx-btn').forEach(btn => {
            btn.addEventListener('click', () => {
                const tx = JSON.parse(btn.dataset.tx);
                document.getElementById('txModalTitle').textContent = 'Edit Transaction';
                document.getElementById('txId').value = tx.id;
                document.getElementById('txType').value = tx.type;
                document.getElementById('txType').dispatchEvent(new Event('change'));
                document.getElementById('txCategory').value = tx.category_id || '';
                document.getElementById('txAmount').value = tx.amount;
                document.getElementById('txDate').value = tx.transaction_date;
                document.getElementById('txMethod').value = tx.payment_method;
                document.getElementById('txDesc').value = tx.description || '';
                txModal.classList.remove('hidden');
            });
        });
    }

    // Dashboard Charts
    const chartGrid = document.querySelector('[data-chart-month]');
    if (chartGrid && typeof Chart !== 'undefined') {
        const month = chartGrid.dataset.chartMonth;
        const currency = chartGrid.dataset.currency || '₹';

        fetch(`api/chart_data.php?month=${encodeURIComponent(month)}`)
            .then(r => r.json())
            .then(data => {
                const cashCtx = document.getElementById('cashflowChart');
                if (cashCtx && data.cashflow) {
                    new Chart(cashCtx, {
                        type: 'bar',
                        data: {
                            labels: data.cashflow.labels,
                            datasets: [
                                {
                                    label: 'Income',
                                    data: data.cashflow.income,
                                    backgroundColor: '#10b981',
                                    borderRadius: 6,
                                },
                                {
                                    label: 'Expense',
                                    data: data.cashflow.expense,
                                    backgroundColor: '#ef4444',
                                    borderRadius: 6,
                                }
                            ]
                        },
                        options: {
                            responsive: true,
                            maintainAspectRatio: false,
                            plugins: {
                                legend: { labels: { color: '#94a3b8' } }
                            },
                            scales: {
                                x: { ticks: { color: '#94a3b8' }, grid: { display: false } },
                                y: {
                                    ticks: {
                                        color: '#94a3b8',
                                        callback: val => `${currency}${val}`
                                    },
                                    grid: { color: 'rgba(148,163,184,0.1)' }
                                }
                            }
                        }
                    });
                }

                const catCtx = document.getElementById('categoryChart');
                const emptyEl = document.getElementById('categoryChartEmpty');
                if (catCtx && data.categories) {
                    if (!data.categories.values.length) {
                        catCtx.classList.add('hidden');
                        emptyEl?.classList.remove('hidden');
                    } else {
                        new Chart(catCtx, {
                            type: 'doughnut',
                            data: {
                                labels: data.categories.labels,
                                datasets: [{
                                    data: data.categories.values,
                                    backgroundColor: data.categories.colors,
                                    borderWidth: 0,
                                }]
                            },
                            options: {
                                responsive: true,
                                maintainAspectRatio: false,
                                cutout: '65%',
                                plugins: {
                                    legend: {
                                        position: 'bottom',
                                        labels: { color: '#94a3b8', boxWidth: 12 }
                                    }
                                }
                            }
                        });
                    }
                }
            })
            .catch(err => console.error('Chart fetch failed:', err));
    }
});
