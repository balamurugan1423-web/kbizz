import React from 'react';
import { createRoot } from 'react-dom/client';
import { BrowserRouter, Routes, Route, Navigate } from 'react-router-dom';
import { AuthProvider, useAuth } from './context/AuthContext';
import Login from './pages/Auth/Login';
import Register from './pages/Auth/Register';
import Dashboard from './pages/Dashboard';
import StaffList from './pages/Staff/StaffList';
import AppLayout from './components/Layout/AppLayout';
import PlaceholderModule from './pages/PlaceholderModule';
import CustomerList from './pages/Customers/CustomerList';
import ProductList from './pages/Products/ProductList';
import InvoiceList from './pages/Invoices/InvoiceList';
import PaymentList from './pages/Payments/PaymentList';
import ExpenseList from './pages/Expenses/ExpenseList';
import ReportList from './pages/Reports/ReportList';

// Import CSS
import '../css/app.css';
import 'bootstrap/dist/css/bootstrap.min.css';
import 'bootstrap-icons/font/bootstrap-icons.css';

// Protected Route wrapper component
const ProtectedRoute = ({ children }) => {
    const { user, loading } = useAuth();

    if (loading) {
        return (
            <div className="d-flex align-items-center justify-content-center min-vh-100 bg-dark text-light">
                <div className="spinner-border text-warning" role="status">
                    <span className="visually-hidden">Loading...</span>
                </div>
            </div>
        );
    }

    if (!user) {
        return <Navigate to="/login" replace />;
    }

    return children;
};

// Public Route wrapper (redirects authenticated users to dashboard)
const PublicRoute = ({ children }) => {
    const { user, loading } = useAuth();

    if (loading) {
        return (
            <div className="d-flex align-items-center justify-content-center min-vh-100 bg-dark text-light">
                <div className="spinner-border text-warning" role="status">
                    <span className="visually-hidden">Loading...</span>
                </div>
            </div>
        );
    }

    if (user) {
        return <Navigate to="/dashboard" replace />;
    }

    return children;
};

const App = () => {
    return (
        <AuthProvider>
            <BrowserRouter>
                <Routes>
                    {/* Auth Routes */}
                    <Route 
                        path="/login" 
                        element={
                            <PublicRoute>
                                <Login />
                            </PublicRoute>
                        } 
                    />
                    <Route 
                        path="/register" 
                        element={
                            <PublicRoute>
                                <Register />
                            </PublicRoute>
                        } 
                    />

                    {/* Protected Routes nested in AppLayout */}
                    <Route 
                        element={
                            <ProtectedRoute>
                                <AppLayout />
                            </ProtectedRoute>
                        }
                    >
                        <Route path="/dashboard" element={<Dashboard />} />
                        <Route path="/staff" element={<StaffList />} />
                        <Route path="/customers" element={<CustomerList />} />
                        <Route path="/products" element={<ProductList />} />
                        <Route path="/invoices" element={<InvoiceList />} />
                        <Route path="/payments" element={<PaymentList />} />
                        <Route path="/expenses" element={<ExpenseList />} />
                        <Route path="/gold-loans" element={<PlaceholderModule title="Gold Loans" icon="bi-coin" />} />
                        <Route path="/chit-funds" element={<PlaceholderModule title="Chit Funds" icon="bi-safe2" />} />
                        <Route path="/reports" element={<ReportList />} />
                        <Route path="/settings" element={<PlaceholderModule title="Settings" icon="bi-gear" />} />
                    </Route>

                    {/* Fallback Redirect */}
                    <Route path="*" element={<Navigate to="/login" replace />} />
                </Routes>
            </BrowserRouter>
        </AuthProvider>
    );
};

// Mount application
const container = document.getElementById('root');
if (container) {
    const root = createRoot(container);
    root.render(<App />);
}
