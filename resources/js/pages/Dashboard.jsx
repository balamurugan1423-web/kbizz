import React from 'react';
import { Link } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';

const Dashboard = () => {
    const { user } = useAuth();

    // Mock dashboard metrics
    const stats = [
        { label: "Today's Sales", value: "₹45,280", icon: "bi-graph-up-arrow", change: "+12.5% from yesterday", isPositive: true },
        { label: "Active Customers", value: "1,248", icon: "bi-people", change: "+24 this week", isPositive: true },
        { label: "Active Gold Loans", value: "32 Loans (₹8.4L)", icon: "bi-coin", change: "2 pending approval", isPositive: false },
        { label: "Active Chit Pools", value: "6 Pools", icon: "bi-safe2", change: "Next auction Sunday", isPositive: true },
    ];

    // Mock recent transactions/activities
    const recentActivities = [
        { id: 1, type: "Invoice", desc: "Invoice INV-0922 paid by Ramesh Kumar", amount: "₹4,250", time: "10 mins ago", status: "success" },
        { id: 2, type: "Gold Loan", desc: "New Gold Loan GL-884 registered", amount: "₹85,000", time: "45 mins ago", status: "pending" },
        { id: 3, type: "Chit Fund", desc: "Auction completed for Pool A (Staff Welfare)", amount: "₹1,50,000", time: "2 hrs ago", status: "completed" },
        { id: 4, type: "Expense", desc: "Office internet bill payment", amount: "₹999", time: "4 hrs ago", status: "danger" },
    ];

    return (
        <div className="container-fluid py-2">
            {/* Welcome banner */}
            <div className="row mb-4">
                <div className="col-12">
                    <div className="card card-premium p-4 position-relative overflow-hidden" style={{ borderLeft: '4px solid var(--accent)' }}>
                        <div className="row align-items-center">
                            <div className="col-md-8">
                                <h4 className="fw-bold mb-1">Vanakkam, {user?.name}! 👋</h4>
                                <p className="text-secondary mb-0">
                                    Here is what is happening at **{user?.company?.name || 'your business'}** today.
                                </p>
                            </div>
                            <div className="col-md-4 text-md-end mt-3 mt-md-0">
                                <span className="badge bg-warning bg-opacity-10 text-warning px-3 py-2 fs-6 border border-warning border-opacity-20">
                                    <i className="bi bi-clock-history me-1"></i> Trial Ends in 14 days
                                </span>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            {/* Metrics Grid */}
            <div className="row g-3 mb-4">
                {stats.map((stat, idx) => (
                    <div className="col-12 col-sm-6 col-xl-3" key={idx}>
                        <div className="card card-premium p-3 h-100 d-flex flex-column justify-content-between">
                            <div className="d-flex align-items-start justify-content-between">
                                <div>
                                    <span className="text-muted text-sm" style={{ fontSize: '0.85rem' }}>{stat.label}</span>
                                    <h3 className="fw-bold mt-1 mb-2">{stat.value}</h3>
                                </div>
                                <div className="bg-warning bg-opacity-10 text-warning rounded p-2 d-flex align-items-center justify-content-center" style={{ width: '40px', height: '40px' }}>
                                    <i className={`bi ${stat.icon} fs-5`}></i>
                                </div>
                            </div>
                            <div className="mt-2" style={{ fontSize: '0.78rem' }}>
                                <span className={stat.isPositive ? 'text-success' : 'text-warning'}>
                                    <i className={`bi ${stat.isPositive ? 'bi-caret-up-fill' : 'bi-info-circle-fill'} me-1`}></i>
                                    {stat.change}
                                </span>
                            </div>
                        </div>
                    </div>
                ))}
            </div>

            {/* Quick Actions & Recent Activities */}
            <div className="row g-4">
                {/* SVG Revenue Chart */}
                <div className="col-12 col-lg-8">
                    <div className="card card-premium p-4 h-100">
                        <div className="d-flex justify-content-between align-items-center mb-4">
                            <div>
                                <h5 className="fw-bold mb-0">Revenue Analytics</h5>
                                <small className="text-muted">Weekly performance view</small>
                            </div>
                            <div className="dropdown">
                                <button className="btn btn-sm btn-outline-secondary dropdown-toggle" type="button">
                                    Last 7 Days
                                </button>
                            </div>
                        </div>

                        {/* Interactive SVG Chart wrapper */}
                        <div className="d-flex align-items-end justify-content-between pb-3" style={{ height: '220px' }}>
                            <svg className="w-100 h-100" viewBox="0 0 500 200" preserveAspectRatio="none">
                                {/* Grid lines */}
                                <line x1="0" y1="50" x2="500" y2="50" stroke="rgba(255,255,255,0.03)" strokeWidth="1" />
                                <line x1="0" y1="100" x2="500" y2="100" stroke="rgba(255,255,255,0.03)" strokeWidth="1" />
                                <line x1="0" y1="150" x2="500" y2="150" stroke="rgba(255,255,255,0.03)" strokeWidth="1" />
                                
                                {/* Area gradient */}
                                <defs>
                                    <linearGradient id="chartGrad" x1="0" y1="0" x2="0" y2="1">
                                        <stop offset="0%" stopColor="var(--accent)" stopOpacity="0.4" />
                                        <stop offset="100%" stopColor="var(--accent)" stopOpacity="0.0" />
                                    </linearGradient>
                                </defs>

                                <path 
                                    d="M 10 160 Q 90 90 170 120 T 330 60 T 490 30 L 490 190 L 10 190 Z" 
                                    fill="url(#chartGrad)" 
                                />

                                {/* Smooth Line */}
                                <path 
                                    d="M 10 160 Q 90 90 170 120 T 330 60 T 490 30" 
                                    fill="none" 
                                    stroke="var(--accent)" 
                                    strokeWidth="3.5" 
                                    strokeLinecap="round"
                                />

                                {/* Interactive Dots */}
                                <circle cx="10" cy="160" r="5" fill="var(--accent)" stroke="#ffffff" strokeWidth="1.5" />
                                <circle cx="170" cy="120" r="5" fill="var(--accent)" stroke="#ffffff" strokeWidth="1.5" />
                                <circle cx="330" cy="60" r="5" fill="var(--accent)" stroke="#ffffff" strokeWidth="1.5" />
                                <circle cx="490" cy="30" r="5" fill="var(--accent)" stroke="#ffffff" strokeWidth="1.5" />
                            </svg>
                        </div>
                        <div className="d-flex justify-content-between text-muted px-2" style={{ fontSize: '0.75rem' }}>
                            <span>Mon</span>
                            <span>Tue</span>
                            <span>Wed</span>
                            <span>Thu</span>
                            <span>Fri</span>
                            <span>Sat</span>
                            <span>Sun</span>
                        </div>
                    </div>
                </div>

                {/* Quick Actions Panel */}
                <div className="col-12 col-lg-4">
                    <div className="card card-premium p-4 h-100">
                        <h5 className="fw-bold mb-3">Quick Actions</h5>
                        <div className="d-flex flex-column gap-2">
                            <Link to="/invoices" className="btn btn-warning py-2.5 fw-semibold text-start d-flex justify-content-between align-items-center">
                                <span><i className="bi bi-file-earmark-plus me-2"></i> Create Invoice</span>
                                <i className="bi bi-chevron-right"></i>
                            </Link>
                            <Link to="/gold-loans" className="btn btn-outline-secondary py-2.5 text-start d-flex justify-content-between align-items-center text-white" style={{ borderColor: 'var(--border-color)' }}>
                                <span><i className="bi bi-coin me-2 text-warning"></i> Register Gold Loan</span>
                                <i className="bi bi-chevron-right"></i>
                            </Link>
                            <Link to="/chit-funds" className="btn btn-outline-secondary py-2.5 text-start d-flex justify-content-between align-items-center text-white" style={{ borderColor: 'var(--border-color)' }}>
                                <span><i className="bi bi-safe2 me-2 text-warning"></i> Start Chit Auction</span>
                                <i className="bi bi-chevron-right"></i>
                            </Link>
                            <Link to="/staff" className="btn btn-outline-secondary py-2.5 text-start d-flex justify-content-between align-items-center text-white" style={{ borderColor: 'var(--border-color)' }}>
                                <span><i className="bi bi-person-plus me-2 text-warning"></i> Manage Staff List</span>
                                <i className="bi bi-chevron-right"></i>
                            </Link>
                        </div>
                    </div>
                </div>
            </div>

            {/* Recent Transactions List */}
            <div className="row mt-4">
                <div className="col-12">
                    <div className="card card-premium p-4">
                        <div className="d-flex justify-content-between align-items-center mb-3">
                            <h5 className="fw-bold mb-0">Recent Activities</h5>
                            <button className="btn btn-sm btn-link text-warning text-decoration-none">View History</button>
                        </div>
                        <div className="table-responsive">
                            <table className="table table-hover align-middle mb-0" style={{ color: 'var(--text-primary)' }}>
                                <thead>
                                    <tr style={{ borderColor: 'var(--border-color)', color: 'var(--text-secondary)' }}>
                                        <th style={{ fontSize: '0.85rem' }}>Type</th>
                                        <th style={{ fontSize: '0.85rem' }}>Description</th>
                                        <th style={{ fontSize: '0.85rem' }}>Amount</th>
                                        <th style={{ fontSize: '0.85rem' }}>Time</th>
                                        <th style={{ fontSize: '0.85rem' }} className="text-end">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    {recentActivities.map((act) => (
                                        <tr key={act.id} style={{ borderColor: 'var(--border-color)' }}>
                                            <td>
                                                <span className={`badge ${
                                                    act.type === 'Invoice' ? 'bg-info bg-opacity-10 text-info' :
                                                    act.type === 'Gold Loan' ? 'bg-warning bg-opacity-10 text-warning' :
                                                    act.type === 'Chit Fund' ? 'bg-success bg-opacity-10 text-success' :
                                                    'bg-danger bg-opacity-10 text-danger'
                                                }`}>
                                                    {act.type}
                                                </span>
                                            </td>
                                            <td style={{ fontSize: '0.9rem' }}>{act.desc}</td>
                                            <td className="fw-semibold">{act.amount}</td>
                                            <td className="text-muted" style={{ fontSize: '0.8rem' }}>{act.time}</td>
                                            <td className="text-end">
                                                <span className={`badge bg-${act.status} ${act.status === 'completed' || act.status === 'success' ? 'text-white' : 'text-dark'}`} style={{ fontSize: '0.75rem' }}>
                                                    {act.status}
                                                </span>
                                            </td>
                                        </tr>
                                    ))}
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    );
};

export default Dashboard;
