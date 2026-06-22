import React, { useState, useEffect } from 'react';
import axios from 'axios';
import { useAuth } from '../../context/AuthContext';

const ReportList = () => {
    const { user } = useAuth();
    
    // Global Date Filters
    const [startDate, setStartDate] = useState(dateToString(new Date(new Date().getFullYear(), new Date().getMonth(), 1))); // 1st of current month
    const [endDate, setEndDate] = useState(dateToString(new Date(new Date().getFullYear(), new Date().getMonth() + 1, 0)));    // last of current month
    
    // Active Tab state
    const [activeTab, setActiveTab] = useState('profit-loss'); // profit-loss, sales, expenses, inventory
    
    // Reports data states
    const [plData, setPlData] = useState(null);
    const [salesData, setSalesData] = useState(null);
    const [expensesData, setExpensesData] = useState(null);
    const [inventoryData, setInventoryData] = useState(null);
    
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');

    function dateToString(date) {
        return date.toISOString().split('T')[0];
    }

    // Permissions check
    const hasPermission = (permission) => {
        if (!user) return false;
        if (user.role === 'admin' || user.role === 'super_admin') return true;
        return user.permissions?.includes(permission) || false;
    };

    useEffect(() => {
        if (hasPermission('reports.read')) {
            loadReportData();
        }
    }, [activeTab, startDate, endDate]);

    const loadReportData = async () => {
        try {
            setLoading(true);
            setError('');
            const params = { start_date: startDate, end_date: endDate };
            
            if (activeTab === 'profit-loss') {
                const response = await axios.get('/reports/profit-loss', { params });
                if (response.data.success) setPlData(response.data.data);
            } else if (activeTab === 'sales') {
                const response = await axios.get('/reports/sales', { params });
                if (response.data.success) setSalesData(response.data.data);
            } else if (activeTab === 'expenses') {
                const response = await axios.get('/reports/expenses', { params });
                if (response.data.success) setExpensesData(response.data.data);
            } else if (activeTab === 'inventory') {
                const response = await axios.get('/reports/inventory');
                if (response.data.success) setInventoryData(response.data.data);
            }
        } catch (e) {
            setError('Failed to fetch reporting analytics.');
        } finally {
            setLoading(false);
        }
    };

    const handlePrint = () => {
        window.print();
    };

    if (!hasPermission('reports.read')) {
        return (
            <div className="container py-5">
                <div className="card card-premium text-center p-5">
                    <i className="bi bi-shield-slash-fill text-danger mb-3" style={{ fontSize: '48px' }}></i>
                    <h3 className="fw-bold">Access Denied</h3>
                    <p className="text-muted">You do not have permission to view Business Intelligence Reports. Contact your administrator.</p>
                </div>
            </div>
        );
    }

    return (
        <div className="container-fluid py-2 printable-section">
            
            {/* Header section (Hide when printing) */}
            <div className="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 pb-3 border-bottom gap-3 no-print" style={{ borderColor: 'var(--border-color)' }}>
                <div>
                    <h3 className="fw-bold mb-1">
                        <i className="bi bi-bar-chart-line text-warning me-2"></i> Reports & Analytics
                    </h3>
                    <small className="text-secondary">Generate Profit & Loss statements, Tax sheets, top sales leaderboards, and catalog valuations</small>
                </div>
                <button onClick={handlePrint} className="btn btn-warning fw-semibold text-dark d-flex align-items-center gap-2">
                    <i className="bi bi-printer-fill"></i> Print / PDF Summary
                </button>
            </div>

            {/* Print style overrides */}
            <style>
                {`
                @media print {
                    .no-print, header, aside, .sidebar-overlay, .btn, .top-header, .app-sidebar, .nav-tabs {
                        display: none !important;
                    }
                    body {
                        background-color: #ffffff !important;
                        color: #000000 !important;
                    }
                    .printable-section {
                        width: 100% !important;
                        margin: 0 !important;
                        padding: 0 !important;
                    }
                    .card-premium {
                        background-color: transparent !important;
                        color: #000000 !important;
                        box-shadow: none !important;
                        border: 1px solid #ddd !important;
                        margin-bottom: 20px !important;
                    }
                    .text-white, h3, h4, h5, th {
                        color: #000000 !important;
                    }
                    .text-muted, .text-secondary {
                        color: #444444 !important;
                    }
                    .progress {
                        background-color: #eee !important;
                        border: 1px solid #ccc !important;
                    }
                    .progress-bar {
                        background-color: #555 !important;
                    }
                }
                `}
            </style>

            {/* Global Date Filters Panel (Hide when printing) */}
            <div className="card card-premium p-3 mb-4 no-print">
                <div className="row g-2 align-items-center">
                    <div className="col-12 col-md-3">
                        <span className="fw-semibold text-white small d-block mb-1">Choose Date Range:</span>
                        <small className="text-secondary">Filters Profit & Loss, Sales, and Expense reports</small>
                    </div>
                    <div className="col-12 col-sm-6 col-md-4">
                        <div className="input-group">
                            <span className="input-group-text bg-transparent text-secondary small" style={{ borderColor: 'var(--border-color)' }}>Start Date</span>
                            <input type="date" className="form-control" value={startDate} onChange={(e) => setStartDate(e.target.value)} disabled={activeTab === 'inventory'} />
                        </div>
                    </div>
                    <div className="col-12 col-sm-6 col-md-4">
                        <div className="input-group">
                            <span className="input-group-text bg-transparent text-secondary small" style={{ borderColor: 'var(--border-color)' }}>End Date</span>
                            <input type="date" className="form-control" value={endDate} onChange={(e) => setEndDate(e.target.value)} disabled={activeTab === 'inventory'} />
                        </div>
                    </div>
                </div>
            </div>

            {/* Error alerts */}
            {error && (
                <div className="alert alert-danger border-0 bg-danger bg-opacity-10 text-danger rounded-3 mb-4 no-print" role="alert">
                    <i className="bi bi-exclamation-triangle-fill me-2"></i> {error}
                </div>
            )}

            {/* Tabs Navigation (Hide when printing) */}
            <ul className="nav nav-tabs mb-4 border-bottom no-print" style={{ borderColor: 'var(--border-color)' }}>
                <li className="nav-item">
                    <button 
                        className={`nav-link bg-transparent fw-semibold px-4 py-2.5 ${activeTab === 'profit-loss' ? 'active text-warning border-0 border-bottom border-warning border-3' : 'text-secondary border-0'}`}
                        onClick={() => setActiveTab('profit-loss')}
                    >
                        <i className="bi bi-calculator-fill me-2"></i> Profit & Loss
                    </button>
                </li>
                <li className="nav-item">
                    <button 
                        className={`nav-link bg-transparent fw-semibold px-4 py-2.5 ${activeTab === 'sales' ? 'active text-warning border-0 border-bottom border-warning border-3' : 'text-secondary border-0'}`}
                        onClick={() => setActiveTab('sales')}
                    >
                        <i className="bi bi-wallet2 me-2"></i> Sales & Tax Ledger
                    </button>
                </li>
                <li className="nav-item">
                    <button 
                        className={`nav-link bg-transparent fw-semibold px-4 py-2.5 ${activeTab === 'expenses' ? 'active text-warning border-0 border-bottom border-warning border-3' : 'text-secondary border-0'}`}
                        onClick={() => setActiveTab('expenses')}
                    >
                        <i className="bi bi-receipt me-2"></i> Operating Expenses
                    </button>
                </li>
                <li className="nav-item">
                    <button 
                        className={`nav-link bg-transparent fw-semibold px-4 py-2.5 ${activeTab === 'inventory' ? 'active text-warning border-0 border-bottom border-warning border-3' : 'text-secondary border-0'}`}
                        onClick={() => setActiveTab('inventory')}
                    >
                        <i className="bi bi-box-seam-fill me-2"></i> Inventory Valuation
                    </button>
                </li>
            </ul>

            {/* Report Content Panels */}
            {loading ? (
                <div className="d-flex align-items-center justify-content-center py-5">
                    <div className="spinner-border text-warning" role="status">
                        <span className="visually-hidden">Calculating report data...</span>
                    </div>
                </div>
            ) : (
                <div>
                    {/* ────────── PROFIT & LOSS TAB ────────── */}
                    {activeTab === 'profit-loss' && plData && (
                        <div>
                            <div className="no-print mb-2 text-secondary small">
                                Showing financial metrics from <strong>{new Date(plData.start_date).toLocaleDateString('en-IN')}</strong> to <strong>{new Date(plData.end_date).toLocaleDateString('en-IN')}</strong>
                            </div>
                            
                            <div className="row g-4 mb-4">
                                <div className="col-12 col-md-6">
                                    <div className="card card-premium p-4 h-100">
                                        <h5 className="fw-bold mb-3 border-bottom pb-2 text-info" style={{ borderColor: 'var(--border-color)' }}>
                                            <i className="bi bi-file-earmark-spreadsheet me-2"></i> Accrual Basis (Invoiced Revenue)
                                        </h5>
                                        <div className="d-flex justify-content-between mb-3">
                                            <span className="text-secondary">Total Billed Invoices</span>
                                            <span className="text-white fw-bold">₹{plData.accrual_revenue.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</span>
                                        </div>
                                        <div className="d-flex justify-content-between mb-3 text-danger">
                                            <span>Less: Operating Expenses</span>
                                            <span>-₹{plData.total_expenses.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</span>
                                        </div>
                                        <hr style={{ borderColor: 'var(--border-color)' }} />
                                        <div className="d-flex justify-content-between pt-2">
                                            <span className="fw-bold text-white fs-5">Net Accrual Profit</span>
                                            <span className={`fw-bold fs-4 ${plData.net_profit_accrual >= 0 ? 'text-success' : 'text-danger'}`}>
                                                ₹{plData.net_profit_accrual.toLocaleString('en-IN', { minimumFractionDigits: 2 })}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                                <div className="col-12 col-md-6">
                                    <div className="card card-premium p-4 h-100">
                                        <h5 className="fw-bold mb-3 border-bottom pb-2 text-warning" style={{ borderColor: 'var(--border-color)' }}>
                                            <i className="bi bi-cash me-2"></i> Cash Basis (Collected Revenue)
                                        </h5>
                                        <div className="d-flex justify-content-between mb-3">
                                            <span className="text-secondary">Total Cash Collected</span>
                                            <span className="text-white fw-bold">₹{plData.cash_revenue.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</span>
                                        </div>
                                        <div className="d-flex justify-content-between mb-3 text-danger">
                                            <span>Less: Operating Expenses</span>
                                            <span>-₹{plData.total_expenses.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</span>
                                        </div>
                                        <hr style={{ borderColor: 'var(--border-color)' }} />
                                        <div className="d-flex justify-content-between pt-2">
                                            <span className="fw-bold text-white fs-5">Net Cash Flow Profit</span>
                                            <span className={`fw-bold fs-4 ${plData.net_profit_cash >= 0 ? 'text-success' : 'text-danger'}`}>
                                                ₹{plData.net_profit_cash.toLocaleString('en-IN', { minimumFractionDigits: 2 })}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    )}

                    {/* ────────── SALES & TAX TAB ────────── */}
                    {activeTab === 'sales' && salesData && (
                        <div>
                            {/* Billing counters */}
                            <div className="row g-3 mb-4">
                                <div className="col-6 col-md-3">
                                    <div className="card card-premium p-3 text-center">
                                        <span className="text-muted small">Invoices Billed</span>
                                        <h3 className="fw-bold mt-1 text-white">{salesData.invoice_count}</h3>
                                    </div>
                                </div>
                                <div className="col-6 col-md-3">
                                    <div className="card card-premium p-3 text-center">
                                        <span className="text-muted small">Discounts Granted</span>
                                        <h3 className="fw-bold mt-1 text-danger">₹{salesData.discount.toFixed(2)}</h3>
                                    </div>
                                </div>
                                <div className="col-6 col-md-3">
                                    <div className="card card-premium p-3 text-center">
                                        <span className="text-muted small">GST Tax Collected</span>
                                        <h3 className="fw-bold mt-1 text-info">₹{salesData.gst_amount.toFixed(2)}</h3>
                                    </div>
                                </div>
                                <div className="col-6 col-md-3">
                                    <div className="card card-premium p-3 text-center">
                                        <span className="text-muted small">Net Sales Value</span>
                                        <h3 className="fw-bold mt-1 text-success">₹{salesData.total.toFixed(2)}</h3>
                                    </div>
                                </div>
                            </div>

                            {/* Product sales leaderboard */}
                            <div className="card card-premium p-4 mb-4">
                                <h5 className="fw-bold mb-3 border-bottom pb-2" style={{ borderColor: 'var(--border-color)' }}>
                                    <i className="bi bi-award-fill text-warning me-2"></i> Top Selling Products
                                </h5>
                                {salesData.leaderboard.length === 0 ? (
                                    <p className="text-muted text-center py-4 mb-0">No product items were sold during this period.</p>
                                ) : (
                                    <div className="table-responsive">
                                        <table className="table table-hover align-middle m-0" style={{ color: 'var(--text-primary)' }}>
                                            <thead>
                                                <tr style={{ borderColor: 'var(--border-color)', color: 'var(--text-secondary)' }}>
                                                    <th>Product Catalog Item</th>
                                                    <th className="text-end">Units Sold</th>
                                                    <th className="text-end">Revenue Generated</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {salesData.leaderboard.map((item, idx) => (
                                                    <tr key={idx} style={{ borderColor: 'var(--border-color)' }}>
                                                        <td className="text-white fw-bold">{item.description}</td>
                                                        <td className="text-end font-monospace">{parseFloat(item.qty_sold)}</td>
                                                        <td className="text-end font-monospace text-success fw-semibold">₹{parseFloat(item.revenue).toFixed(2)}</td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                            </div>
                        </div>
                    )}

                    {/* ────────── OPERATING EXPENSES TAB ────────── */}
                    {activeTab === 'expenses' && expensesData && (
                        <div>
                            <div className="row g-4 mb-4">
                                {/* Totals card */}
                                <div className="col-md-4">
                                    <div className="card card-premium p-4 h-100 d-flex flex-column justify-content-center text-center">
                                        <span className="text-muted small">Total Operating Outflow</span>
                                        <h2 className="fw-bold text-danger mt-2 mb-0">₹{expensesData.total_expenses.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</h2>
                                        <span className="text-secondary small mt-1">across {expensesData.breakdown.reduce((sum, b) => sum + parseInt(b.txn_count), 0)} transactions</span>
                                    </div>
                                </div>
                                
                                {/* Category aggregates list */}
                                <div className="col-md-8">
                                    <div className="card card-premium p-4 h-100">
                                        <h5 className="fw-bold mb-3 border-bottom pb-2" style={{ borderColor: 'var(--border-color)' }}>
                                            <i className="bi bi-pie-chart-fill text-warning me-2"></i> Category Breakdown
                                        </h5>
                                        {expensesData.breakdown.length === 0 ? (
                                            <p className="text-muted text-center py-4 mb-0">No expenses logged during this period.</p>
                                        ) : (
                                            <div className="d-flex flex-column gap-3">
                                                {expensesData.breakdown.map((item, idx) => {
                                                    const pct = expensesData.total_expenses > 0 ? (parseFloat(item.total_amount) / expensesData.total_expenses * 100).toFixed(1) : 0;
                                                    return (
                                                        <div key={idx}>
                                                            <div className="d-flex justify-content-between mb-1 small text-secondary">
                                                                <span className="text-white fw-semibold">{item.category} ({item.txn_count} bills)</span>
                                                                <span>₹{parseFloat(item.total_amount).toFixed(2)} ({pct}%)</span>
                                                            </div>
                                                            <div className="progress" style={{ height: '8px', backgroundColor: 'rgba(255,255,255,0.05)' }}>
                                                                <div 
                                                                    className="progress-bar bg-warning" 
                                                                    role="progressbar" 
                                                                    style={{ width: `${pct}%` }}
                                                                    aria-valuenow={pct} 
                                                                    aria-valuemin="0" 
                                                                    aria-valuemax="100"
                                                                ></div>
                                                            </div>
                                                        </div>
                                                    );
                                                })}
                                            </div>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </div>
                    )}

                    {/* ────────── INVENTORY VALUATION TAB ────────── */}
                    {activeTab === 'inventory' && inventoryData && (
                        <div>
                            {/* Asset counters */}
                            <div className="row g-3 mb-4">
                                <div className="col-6 col-md-3">
                                    <div className="card card-premium p-3 text-center">
                                        <span className="text-muted small">Catalog SKUs</span>
                                        <h3 className="fw-bold mt-1 text-white">{inventoryData.product_count}</h3>
                                    </div>
                                </div>
                                <div className="col-6 col-md-3">
                                    <div className="card card-premium p-3 text-center">
                                        <span className="text-muted small">Asset Value (Cost)</span>
                                        <h3 className="fw-bold mt-1 text-info">₹{inventoryData.cost_valuation.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</h3>
                                    </div>
                                </div>
                                <div className="col-6 col-md-3">
                                    <div className="card card-premium p-3 text-center">
                                        <span className="text-muted small">Asset Value (Retail)</span>
                                        <h3 className="fw-bold mt-1 text-success">₹{inventoryData.retail_valuation.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</h3>
                                    </div>
                                </div>
                                <div className="col-6 col-md-3">
                                    <div className="card card-premium p-3 text-center">
                                        <span className="text-muted small">Low/Out Stock Alarms</span>
                                        <h3 className="fw-bold mt-1 text-danger">{inventoryData.low_stock + inventoryData.out_of_stock} Items</h3>
                                    </div>
                                </div>
                            </div>

                            {/* Low stock products warnings */}
                            <div className="card card-premium p-4 mb-4">
                                <h5 className="fw-bold mb-3 border-bottom pb-2 text-danger" style={{ borderColor: 'var(--border-color)' }}>
                                    <i className="bi bi-exclamation-octagon-fill me-2"></i> Low Stock Warning list
                                </h5>
                                {inventoryData.low_stock_list.length === 0 ? (
                                    <p className="text-muted text-center py-4 mb-0">All inventory items satisfy minimum safe stock level thresholds.</p>
                                ) : (
                                    <div className="table-responsive">
                                        <table className="table table-hover align-middle m-0" style={{ color: 'var(--text-primary)' }}>
                                            <thead>
                                                <tr style={{ borderColor: 'var(--border-color)', color: 'var(--text-secondary)' }}>
                                                    <th>Product Catalog SKU</th>
                                                    <th className="text-end">Current Stock</th>
                                                    <th className="text-end">Min Safety stock</th>
                                                    <th className="text-end">Status</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {inventoryData.low_stock_list.map((item, idx) => (
                                                    <tr key={idx} style={{ borderColor: 'var(--border-color)' }}>
                                                        <td className="text-white fw-bold">{item.name}</td>
                                                        <td className="text-end font-monospace text-danger fw-semibold">{parseFloat(item.stock_quantity)} {item.unit}</td>
                                                        <td className="text-end font-monospace text-secondary">{parseFloat(item.min_stock)} {item.unit}</td>
                                                        <td className="text-end">
                                                            <span className={`badge ${parseFloat(item.stock_quantity) <= 0 ? 'bg-danger bg-opacity-10 text-danger' : 'bg-warning bg-opacity-10 text-warning'}`}>
                                                                {parseFloat(item.stock_quantity) <= 0 ? 'Out of Stock' : 'Low Stock'}
                                                            </span>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                )}
                            </div>
                        </div>
                    )}
                </div>
            )}

        </div>
    );
};

export default ReportList;
