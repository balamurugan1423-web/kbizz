import React, { useState, useEffect } from 'react';
import { NavLink, Link, useLocation, Outlet } from 'react-router-dom';
import { useAuth } from '../../context/AuthContext';

const AppLayout = () => {
    const { user, logout } = useAuth();
    const location = useLocation();
    const [sidebarOpen, setSidebarOpen] = useState(false);
    const [theme, setTheme] = useState(localStorage.getItem('kbizz_theme') || 'dark');
    const [showNotifications, setShowNotifications] = useState(false);
    const [showProfile, setShowProfile] = useState(false);

    // Sync theme with HTML class
    useEffect(() => {
        const rootElement = document.documentElement;
        if (theme === 'light') {
            rootElement.classList.add('light-theme');
        } else {
            rootElement.classList.remove('light-theme');
        }
        localStorage.setItem('kbizz_theme', theme);
    }, [theme]);

    const toggleTheme = () => {
        setTheme(prevTheme => (prevTheme === 'dark' ? 'light' : 'dark'));
    };

    const toggleSidebar = () => {
        setSidebarOpen(!sidebarOpen);
    };

    // Close dropdowns on clicking outside
    useEffect(() => {
        const handleOutsideClick = (e) => {
            if (!e.target.closest('.notification-dropdown-container')) {
                setShowNotifications(false);
            }
            if (!e.target.closest('.profile-dropdown-container')) {
                setShowProfile(false);
            }
        };
        document.addEventListener('click', handleOutsideClick);
        return () => document.removeEventListener('click', handleOutsideClick);
    }, []);

    // Close sidebar on mobile navigation
    useEffect(() => {
        setSidebarOpen(false);
    }, [location.pathname]);

    const navigationItems = [
        { path: '/dashboard', label: 'Dashboard', icon: 'bi bi-speedometer2' },
        { path: '/customers', label: 'Customers', icon: 'bi bi-people' },
        { path: '/products', label: 'Products & Inventory', icon: 'bi bi-box-seam' },
        { path: '/invoices', label: 'Invoices & Billing', icon: 'bi bi-file-earmark-text' },
        { path: '/payments', label: 'Payments', icon: 'bi bi-credit-card' },
        { path: '/expenses', label: 'Expenses', icon: 'bi bi-receipt' },
        { path: '/gold-loans', label: 'Gold Loans', icon: 'bi bi-coin' },
        { path: '/chit-funds', label: 'Chit Funds', icon: 'bi bi-safe2' },
        { path: '/staff', label: 'Staff Management', icon: 'bi bi-person-badge' },
        { path: '/reports', label: 'Reports & Analytics', icon: 'bi bi-bar-chart-line' },
        { path: '/settings', label: 'Settings', icon: 'bi bi-gear' },
    ];

    const mockNotifications = [
        { id: 1, text: 'New Gold Loan application pending approval', time: '5 mins ago', read: false },
        { id: 2, text: 'Chit auction scheduled for Sunday 4 PM', time: '1 hr ago', read: false },
        { id: 3, text: 'Low stock warning: Gold testing acid kit', time: '3 hrs ago', read: true },
    ];

    return (
        <div className="app-wrapper">
            {/* Sidebar Overlay (Mobile) */}
            {sidebarOpen && (
                <div 
                    className="sidebar-overlay d-lg-none" 
                    style={{
                        position: 'fixed',
                        top: 0,
                        left: 0,
                        right: 0,
                        bottom: 0,
                        backgroundColor: 'rgba(0,0,0,0.5)',
                        zIndex: 99,
                        backdropFilter: 'blur(4px)',
                        transition: 'opacity 0.25s'
                    }}
                    onClick={() => setSidebarOpen(false)}
                />
            )}

            {/* Sidebar */}
            <aside className={`app-sidebar ${sidebarOpen ? 'show' : ''}`}>
                <div className="sidebar-brand d-flex align-items-center justify-content-between">
                    <Link to="/dashboard" className="text-decoration-none d-flex align-items-center gap-2">
                        <div className="d-flex align-items-center justify-content-center bg-warning rounded-3" style={{ width: '36px', height: '36px' }}>
                            <span className="fw-bold text-dark fs-5">K</span>
                        </div>
                        <div>
                            <span className="fw-bold fs-4 text-white" style={{ letterSpacing: '0.5px' }}>
                                KBizz<span className="text-warning">.</span>
                            </span>
                        </div>
                    </Link>
                    <button 
                        className="btn btn-sm text-secondary d-lg-none" 
                        onClick={() => setSidebarOpen(false)}
                    >
                        <i className="bi bi-x-lg fs-5"></i>
                    </button>
                </div>

                <div className="sidebar-menu">
                    {navigationItems.map((item) => (
                        <NavLink
                            key={item.path}
                            to={item.path}
                            className={({ isActive }) => 
                                `sidebar-item ${isActive ? 'active' : ''}`
                            }
                        >
                            <i className={`${item.icon} fs-5`}></i>
                            <span>{item.label}</span>
                        </NavLink>
                    ))}
                </div>

                {/* Sidebar Footer / Current Company */}
                {user?.company && (
                    <div className="p-3 border-top border-secondary border-opacity-10" style={{ backgroundColor: 'rgba(0,0,0,0.05)' }}>
                        <div className="d-flex align-items-center gap-2">
                            {user.company.logo ? (
                                <img 
                                    src={user.company.logo} 
                                    alt={user.company.name} 
                                    className="rounded" 
                                    style={{ width: '32px', height: '32px', objectFit: 'cover' }}
                                />
                            ) : (
                                <div className="bg-secondary bg-opacity-20 text-warning rounded d-flex align-items-center justify-content-center fw-bold" style={{ width: '32px', height: '32px', fontSize: '12px' }}>
                                    {user.company.name.substring(0, 2).toUpperCase()}
                                </div>
                            )}
                            <div className="overflow-hidden">
                                <h6 className="mb-0 text-white text-truncate text-sm" style={{ fontSize: '0.85rem' }}>{user.company.name}</h6>
                                <span className="badge bg-warning bg-opacity-10 text-warning px-1.5 py-0.5" style={{ fontSize: '0.65rem', textTransform: 'capitalize' }}>
                                    {user.company.plan} Plan
                                </span>
                            </div>
                        </div>
                    </div>
                )}
            </aside>

            {/* Main Content Area */}
            <div className="main-content">
                {/* Header */}
                <header className="top-header">
                    <div className="d-flex align-items-center gap-3">
                        <button 
                            className="btn btn-link text-secondary p-0 d-lg-none"
                            onClick={toggleSidebar}
                            aria-label="Toggle Sidebar"
                        >
                            <i className="bi bi-list fs-3"></i>
                        </button>
                        
                        {/* Search bar */}
                        <div className="header-search d-none d-md-block">
                            <div className="input-group">
                                <span className="input-group-text bg-transparent border-end-0 text-muted" style={{ borderColor: 'var(--border-color)' }}>
                                    <i className="bi bi-search"></i>
                                </span>
                                <input 
                                    type="text" 
                                    className="form-control border-start-0" 
                                    placeholder="Search customers, invoices, loans..." 
                                    style={{ paddingLeft: '0' }}
                                />
                            </div>
                        </div>
                    </div>

                    {/* Header Controls */}
                    <div className="d-flex align-items-center gap-3">
                        {/* Theme Toggle */}
                        <button 
                            className="btn btn-link text-secondary p-0" 
                            onClick={toggleTheme}
                            title={`Switch to ${theme === 'dark' ? 'Light' : 'Dark'} Mode`}
                        >
                            {theme === 'dark' ? (
                                <i className="bi bi-sun fs-4 text-warning"></i>
                            ) : (
                                <i className="bi bi-moon-stars fs-4 text-secondary"></i>
                            )}
                        </button>

                        {/* Notifications Dropdown */}
                        <div className="position-relative notification-dropdown-container">
                            <button 
                                className="btn btn-link text-secondary p-0 position-relative"
                                onClick={() => setShowNotifications(!showNotifications)}
                            >
                                <i className="bi bi-bell fs-4"></i>
                                <span className="position-absolute top-0 start-100 translate-middle p-1 bg-danger border border-light rounded-circle" style={{ marginTop: '2px', marginLeft: '-2px' }}>
                                    <span className="visually-hidden">New alerts</span>
                                </span>
                            </button>

                            {showNotifications && (
                                <div className="dropdown-menu dropdown-menu-end show shadow p-0 card-premium" style={{ position: 'absolute', right: 0, top: '40px', width: '320px', zIndex: 1050 }}>
                                    <div className="p-3 border-bottom d-flex justify-content-between align-items-center" style={{ borderColor: 'var(--border-color)' }}>
                                        <h6 className="mb-0 fw-bold">Notifications</h6>
                                        <span className="badge bg-warning text-dark font-monospace" style={{ fontSize: '0.75rem' }}>2 New</span>
                                    </div>
                                    <div style={{ maxHeight: '250px', overflowY: 'auto' }}>
                                        {mockNotifications.map((notif) => (
                                            <div 
                                                key={notif.id} 
                                                className={`p-3 border-bottom d-flex align-items-start gap-2 ${notif.read ? 'opacity-75' : ''}`}
                                                style={{ borderColor: 'var(--border-color)', backgroundColor: notif.read ? 'transparent' : 'rgba(212, 134, 10, 0.03)' }}
                                            >
                                                <div className="flex-grow-1">
                                                    <p className="mb-1 text-sm" style={{ fontSize: '0.85rem', lineHeight: '1.3' }}>{notif.text}</p>
                                                    <span className="text-muted" style={{ fontSize: '0.75rem' }}>{notif.time}</span>
                                                </div>
                                                {!notif.read && (
                                                    <span className="p-1 bg-warning rounded-circle mt-1.5" />
                                                )}
                                            </div>
                                        ))}
                                    </div>
                                    <div className="p-2 border-top text-center" style={{ borderColor: 'var(--border-color)' }}>
                                        <button className="btn btn-link btn-sm text-warning text-decoration-none">
                                            View All Notifications
                                        </button>
                                    </div>
                                </div>
                            )}
                        </div>

                        {/* Profile Dropdown */}
                        <div className="position-relative profile-dropdown-container">
                            <button 
                                className="btn btn-link text-secondary p-0 d-flex align-items-center gap-2 text-decoration-none"
                                onClick={() => setShowProfile(!showProfile)}
                            >
                                <div className="bg-warning text-dark rounded-circle d-flex align-items-center justify-content-center fw-bold" style={{ width: '36px', height: '36px' }}>
                                    {user?.name?.substring(0, 1).toUpperCase()}
                                </div>
                                <span className="d-none d-md-inline fw-semibold text-secondary" style={{ fontSize: '0.9rem' }}>
                                    {user?.name}
                                </span>
                            </button>

                            {showProfile && (
                                <div className="dropdown-menu dropdown-menu-end show shadow p-0 card-premium" style={{ position: 'absolute', right: 0, top: '45px', width: '220px', zIndex: 1050 }}>
                                    <div className="p-3 border-bottom" style={{ borderColor: 'var(--border-color)' }}>
                                        <h6 className="mb-0 fw-bold">{user?.name}</h6>
                                        <span className="text-muted text-sm" style={{ fontSize: '0.8rem' }}>{user?.email}</span>
                                        <div className="mt-1">
                                            <span className="badge bg-secondary bg-opacity-20 text-secondary" style={{ fontSize: '0.75rem', textTransform: 'capitalize' }}>
                                                {user?.role}
                                            </span>
                                        </div>
                                    </div>
                                    <div className="p-2">
                                        <Link to="/settings" className="dropdown-item rounded py-2 px-3 text-secondary d-flex align-items-center gap-2">
                                            <i className="bi bi-gear"></i> Account Settings
                                        </Link>
                                        <button 
                                            className="dropdown-item rounded py-2 px-3 text-danger d-flex align-items-center gap-2"
                                            onClick={logout}
                                        >
                                            <i className="bi bi-box-arrow-right"></i> Sign Out
                                        </button>
                                    </div>
                                </div>
                            )}
                        </div>
                    </div>
                </header>

                {/* Dashboard Page Content Container */}
                <main className="p-4 flex-grow-1" style={{ backgroundColor: 'var(--bg-primary)' }}>
                    <Outlet />
                </main>
            </div>
        </div>
    );
};

export default AppLayout;
