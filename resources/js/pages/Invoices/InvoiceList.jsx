import React, { useState, useEffect } from 'react';
import axios from 'axios';
import { useAuth } from '../../context/AuthContext';

const InvoiceList = () => {
    const { user } = useAuth();
    const [invoices, setInvoices] = useState([]);
    const [customers, setCustomers] = useState([]);
    const [products, setProducts] = useState([]);
    const [search, setSearch] = useState('');
    const [statusFilter, setStatusFilter] = useState('');
    const [loading, setLoading] = useState(true);
    const [error, setError] = useState('');
    const [successMessage, setSuccessMessage] = useState('');

    const [pagination, setPagination] = useState({
        current_page: 1,
        last_page: 1,
        total: 0,
        per_page: 10
    });

    // Modals visibility
    const [showAddModal, setShowAddModal] = useState(false);
    const [showViewModal, setShowViewModal] = useState(false);

    const [selectedInvoice, setSelectedInvoice] = useState(null);

    // Quick Record Payment state
    const [showPaymentModal, setShowPaymentModal] = useState(false);
    const [paymentInvoice, setPaymentInvoice] = useState(null);
    const [paymentFormData, setPaymentFormData] = useState({
        amount: '',
        payment_date: new Date().toISOString().split('T')[0],
        method: 'cash',
        reference_no: '',
        notes: ''
    });
    const [paymentFormErrors, setPaymentFormErrors] = useState({});
    const [paymentSaving, setPaymentSaving] = useState(false);

    // Form inputs state
    const [formData, setFormData] = useState({
        customer_id: '',
        invoice_no: '',
        date: new Date().toISOString().split('T')[0],
        due_date: new Date(Date.now() + 15 * 24 * 60 * 60 * 1000).toISOString().split('T')[0], // +15 days
        discount: '0',
        status: 'draft',
        notes: '',
        items: [
            { product_id: '', description: '', quantity: '1', unit_price: '0', gst_rate: '18' }
        ]
    });

    const [formErrors, setFormErrors] = useState({});
    const [saving, setSaving] = useState(false);

    // Permissions check
    const hasPermission = (permission) => {
        if (!user) return false;
        if (user.role === 'admin' || user.role === 'super_admin') return true;
        return user.permissions?.includes(permission) || false;
    };

    useEffect(() => {
        if (hasPermission('invoices.read')) {
            fetchInvoices(1);
            loadCustomers();
            loadProducts();
        }
    }, [search, statusFilter]);

    const fetchInvoices = async (page = 1) => {
        try {
            setLoading(true);
            const response = await axios.get('/invoices', {
                params: {
                    page,
                    search,
                    status: statusFilter,
                    per_page: 10
                }
            });
            if (response.data.success) {
                setInvoices(response.data.data.data);
                setPagination({
                    current_page: response.data.data.current_page,
                    last_page: response.data.data.last_page,
                    total: response.data.data.total,
                    per_page: response.data.data.per_page
                });
            }
        } catch (e) {
            setError('Failed to fetch invoice history.');
        } finally {
            setLoading(false);
        }
    };

    const loadCustomers = async () => {
        try {
            const response = await axios.get('/customers', { params: { per_page: 100 } });
            if (response.data.success) {
                setCustomers(response.data.data.data);
            }
        } catch (e) {
            console.error('Failed to load customer list.', e);
        }
    };

    const loadProducts = async () => {
        try {
            const response = await axios.get('/products', { params: { per_page: 100 } });
            if (response.data.success) {
                setProducts(response.data.data.data);
            }
        } catch (e) {
            console.error('Failed to load products list.', e);
        }
    };

    const fetchInvoiceDetails = async (id) => {
        try {
            const response = await axios.get(`/invoices/${id}`);
            if (response.data.success) {
                setSelectedInvoice(response.data.data);
            }
        } catch (e) {
            console.error('Failed to load invoice items.', e);
        }
    };

    const handleViewClick = (invoice) => {
        setSelectedInvoice(invoice);
        fetchInvoiceDetails(invoice.id);
        setShowViewModal(true);
    };

    const handleAddClick = () => {
        setFormData({
            customer_id: '',
            invoice_no: '',
            date: new Date().toISOString().split('T')[0],
            due_date: new Date(Date.now() + 15 * 24 * 60 * 60 * 1000).toISOString().split('T')[0],
            discount: '0',
            status: 'draft',
            notes: '',
            items: [
                { product_id: '', description: '', quantity: '1', unit_price: '0', gst_rate: '18' }
            ]
        });
        setFormErrors({});
        setShowAddModal(true);
    };

    const handleFormInputChange = (e) => {
        const { id, value } = e.target;
        setFormData(prev => ({ ...prev, [id]: value }));
    };

    // Line Item Changes
    const handleLineItemChange = (index, field, value) => {
        const updatedItems = [...formData.items];
        
        if (field === 'product_id') {
            const product = products.find(p => p.id.toString() === value);
            if (product) {
                updatedItems[index].product_id = value;
                updatedItems[index].description = product.name;
                updatedItems[index].unit_price = product.sale_price.toString();
                updatedItems[index].gst_rate = product.gst_rate.split('.')[0];
            } else {
                updatedItems[index].product_id = '';
                updatedItems[index].description = '';
                updatedItems[index].unit_price = '0';
            }
        } else {
            updatedItems[index][field] = value;
        }

        setFormData(prev => ({ ...prev, items: updatedItems }));
    };

    const addLineItemRow = () => {
        setFormData(prev => ({
            ...prev,
            items: [...prev.items, { product_id: '', description: '', quantity: '1', unit_price: '0', gst_rate: '18' }]
        }));
    };

    const removeLineItemRow = (index) => {
        if (formData.items.length === 1) return;
        setFormData(prev => ({
            ...prev,
            items: prev.items.filter((_, i) => i !== index)
        }));
    };

    // Calculate real-time totals on creation form
    const calculateTotals = () => {
        let subtotal = 0;
        let taxSum = 0;

        formData.items.forEach(item => {
            const qty = parseFloat(item.quantity) || 0;
            const price = parseFloat(item.unit_price) || 0;
            const rate = parseFloat(item.gst_rate) || 0;

            const lineSub = qty * price;
            const lineTax = lineSub * rate / 100;

            subtotal += lineSub;
            taxSum += lineTax;
        });

        const discount = parseFloat(formData.discount) || 0;
        const grandTotal = Math.max(0, subtotal + taxSum - discount);

        return {
            subtotal: subtotal.toFixed(2),
            tax: taxSum.toFixed(2),
            total: grandTotal.toFixed(2)
        };
    };

    const formTotals = calculateTotals();

    const validateForm = () => {
        const errors = {};
        if (!formData.customer_id) errors.customer_id = 'Customer selection is required.';
        if (!formData.date) errors.date = 'Invoice date is required.';
        if (isNaN(formData.discount) || parseFloat(formData.discount) < 0) {
            errors.discount = 'Discount must be a valid positive amount.';
        }

        const itemErrors = [];
        formData.items.forEach((item, index) => {
            const errs = {};
            if (!item.description.trim()) errs.description = 'Required.';
            if (isNaN(item.quantity) || parseFloat(item.quantity) <= 0) errs.quantity = 'Invalid qty.';
            if (isNaN(item.unit_price) || parseFloat(item.unit_price) < 0) errs.unit_price = 'Invalid rate.';
            if (Object.keys(errs).length > 0) {
                itemErrors[index] = errs;
            }
        });

        if (itemErrors.length > 0) {
            errors.items = itemErrors;
        }

        setFormErrors(errors);
        return Object.keys(errors).length === 0;
    };

    const handleSubmitAdd = async (e) => {
        e.preventDefault();
        if (!validateForm()) return;

        setSaving(true);
        try {
            const response = await axios.post('/invoices', formData);
            if (response.data.success) {
                setSuccessMessage('Invoice generated and posted successfully!');
                setShowAddModal(false);
                fetchInvoices(1);
            }
        } catch (err) {
            if (err.response?.data?.errors) {
                const errors = {};
                Object.keys(err.response.data.errors).forEach(key => {
                    errors[key] = err.response.data.errors[key][0];
                });
                setFormErrors(errors);
            } else {
                setError(err.response?.data?.message || 'Failed to submit invoice.');
            }
        } finally {
            setSaving(false);
        }
    };

    const handleUpdateStatus = async (id, newStatus) => {
        try {
            // Find current details, toggle status, and repost
            const detailsRes = await axios.get(`/invoices/${id}`);
            if (detailsRes.data.success) {
                const invoice = detailsRes.data.data;
                const payload = {
                    customer_id: invoice.customer_id,
                    invoice_no: invoice.invoice_no,
                    date: invoice.date.split('T')[0],
                    due_date: invoice.due_date ? invoice.due_date.split('T')[0] : null,
                    discount: invoice.discount.toString(),
                    status: newStatus,
                    notes: invoice.notes || '',
                    items: invoice.items.map(item => ({
                        product_id: item.product_id || '',
                        description: item.description,
                        quantity: item.quantity.toString(),
                        unit_price: item.unit_price.toString(),
                        gst_rate: item.gst_rate.split('.')[0]
                    }))
                };

                const response = await axios.put(`/invoices/${id}`, payload);
                if (response.data.success) {
                    setSuccessMessage(`Invoice status updated to ${newStatus}.`);
                    fetchInvoices(pagination.current_page);
                    if (selectedInvoice && selectedInvoice.id === id) {
                        fetchInvoiceDetails(id);
                    }
                }
            }
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to update status.');
        }
    };

    const handleDeleteClick = async (id) => {
        if (!confirm('Are you sure you want to delete this invoice? Reverting this action will restore any deducted stock counts.')) return;

        try {
            const response = await axios.delete(`/invoices/${id}`);
            if (response.data.success) {
                setSuccessMessage('Invoice voided and deleted successfully.');
                fetchInvoices(pagination.current_page);
            }
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to delete invoice.');
        }
    };

    const handleRecordPaymentClick = (invoice) => {
        setPaymentInvoice(invoice);
        const outstanding = parseFloat(invoice.total) - parseFloat(invoice.paid_amount);
        setPaymentFormData({
            amount: outstanding.toFixed(2),
            payment_date: new Date().toISOString().split('T')[0],
            method: 'cash',
            reference_no: '',
            notes: ''
        });
        setPaymentFormErrors({});
        setShowPaymentModal(true);
    };

    const handlePaymentFormInputChange = (e) => {
        const { id, value } = e.target;
        setPaymentFormData(prev => ({ ...prev, [id]: value }));
    };

    const handleSubmitPayment = async (e) => {
        e.preventDefault();
        
        const errors = {};
        if (!paymentFormData.amount || isNaN(paymentFormData.amount) || parseFloat(paymentFormData.amount) <= 0) {
            errors.amount = 'A valid positive amount is required.';
        }
        if (!paymentFormData.payment_date) {
            errors.payment_date = 'Payment date is required.';
        }
        
        const outstanding = parseFloat(paymentInvoice.total) - parseFloat(paymentInvoice.paid_amount);
        if (parseFloat(paymentFormData.amount) > outstanding + 0.01) {
            errors.amount = `Amount cannot exceed the remaining balance of ₹${outstanding.toFixed(2)}.`;
        }

        if (Object.keys(errors).length > 0) {
            setPaymentFormErrors(errors);
            return;
        }

        setPaymentSaving(true);
        try {
            const payload = {
                invoice_id: paymentInvoice.id,
                amount: paymentFormData.amount,
                payment_date: paymentFormData.payment_date,
                method: paymentFormData.method,
                reference_no: paymentFormData.reference_no,
                notes: paymentFormData.notes
            };

            const response = await axios.post('/payments', payload);
            if (response.data.success) {
                setSuccessMessage('Payment logged successfully!');
                setShowPaymentModal(false);
                fetchInvoices(pagination.current_page);
                if (selectedInvoice && selectedInvoice.id === paymentInvoice.id) {
                    fetchInvoiceDetails(paymentInvoice.id);
                }
            }
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to submit payment.');
        } finally {
            setPaymentSaving(false);
        }
    };

    const handlePrint = () => {
        window.print();
    };

    // Calculate Summary Balances from loaded invoices
    const totalInvoiced = invoices.reduce((sum, inv) => sum + parseFloat(inv.total), 0);
    const totalCollected = invoices.reduce((sum, inv) => sum + parseFloat(inv.paid_amount), 0);
    const totalDue = totalInvoiced - totalCollected;

    // Render Access Denied if user lacks permission
    if (!hasPermission('invoices.read')) {
        return (
            <div className="container py-5">
                <div className="card card-premium text-center p-5">
                    <i className="bi bi-shield-slash-fill text-danger mb-3" style={{ fontSize: '48px' }}></i>
                    <h3 className="fw-bold">Access Denied</h3>
                    <p className="text-muted">You do not have permission to view Invoicing and Billing details. Contact your administrator.</p>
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
                        <i className="bi bi-file-earmark-text text-warning me-2"></i> Invoices & Billing
                    </h3>
                    <small className="text-secondary">Generate sequential bills, manage payments, record custom line items, and print receipts</small>
                </div>
                {hasPermission('invoices.create') && (
                    <button onClick={handleAddClick} className="btn btn-warning fw-semibold text-dark d-flex align-items-center gap-2">
                        <i className="bi bi-file-earmark-plus"></i> Create Invoice
                    </button>
                )}
            </div>

            {/* Print style injection */}
            <style>
                {`
                @media print {
                    .no-print, header, aside, .sidebar-overlay, .modal-header, .modal-footer, .btn, .top-header, .app-sidebar {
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
                    .modal {
                        position: relative !important;
                        display: block !important;
                        background-color: transparent !important;
                        box-shadow: none !important;
                        border: none !important;
                    }
                    .modal-dialog {
                        max-width: 100% !important;
                        margin: 0 !important;
                    }
                    .card-premium {
                        background-color: transparent !important;
                        color: #000000 !important;
                        box-shadow: none !important;
                        border: none !important;
                    }
                    .text-white {
                        color: #000000 !important;
                    }
                    .text-muted, .text-secondary {
                        color: #555555 !important;
                    }
                    table {
                        border-collapse: collapse !important;
                        width: 100% !important;
                    }
                    th, td {
                        border: 1px solid #ddd !important;
                        padding: 8px !important;
                        color: #000000 !important;
                    }
                }
                `}
            </style>

            {/* Summary counters (Hide when printing) */}
            <div className="row g-3 mb-4 no-print">
                <div className="col-12 col-sm-4">
                    <div className="card card-premium p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span className="text-muted small">Total Billed</span>
                            <h4 className="fw-bold mt-1 mb-0">₹{totalInvoiced.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</h4>
                        </div>
                        <div className="bg-warning bg-opacity-10 text-warning rounded-circle p-2 fs-4 d-flex align-items-center justify-content-center" style={{ width: '42px', height: '42px' }}>
                            <i className="bi bi-file-earmark-spreadsheet-fill"></i>
                        </div>
                    </div>
                </div>
                <div className="col-12 col-sm-4">
                    <div className="card card-premium p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span className="text-muted small">Collected Revenue</span>
                            <h4 className="fw-bold mt-1 mb-0 text-success">₹{totalCollected.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</h4>
                        </div>
                        <div className="bg-success bg-opacity-10 text-success rounded-circle p-2 fs-4 d-flex align-items-center justify-content-center" style={{ width: '42px', height: '42px' }}>
                            <i className="bi bi-cash-stack"></i>
                        </div>
                    </div>
                </div>
                <div className="col-12 col-sm-4">
                    <div className="card card-premium p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span className="text-muted small">Outstanding Balance</span>
                            <h4 className="fw-bold mt-1 mb-0 text-danger">₹{totalDue.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 })}</h4>
                        </div>
                        <div className="bg-danger bg-opacity-10 text-danger rounded-circle p-2 fs-4 d-flex align-items-center justify-content-center" style={{ width: '42px', height: '42px' }}>
                            <i className="bi bi-clock-fill"></i>
                        </div>
                    </div>
                </div>
            </div>

            {/* Alerts (Hide when printing) */}
            {successMessage && (
                <div className="alert alert-success alert-dismissible fade show border-0 bg-success bg-opacity-10 text-success rounded-3 mb-4 no-print" role="alert">
                    <i className="bi bi-check-circle-fill me-2"></i> {successMessage}
                    <button type="button" className="btn-close" style={{ filter: 'var(--theme-filter, none)' }} onClick={() => setSuccessMessage('')}></button>
                </div>
            )}

            {error && (
                <div className="alert alert-danger alert-dismissible fade show border-0 bg-danger bg-opacity-10 text-danger rounded-3 mb-4 no-print" role="alert">
                    <i className="bi bi-exclamation-triangle-fill me-2"></i> {error}
                    <button type="button" className="btn-close" style={{ filter: 'var(--theme-filter, none)' }} onClick={() => setError('')}></button>
                </div>
            )}

            {/* Filters Bar (Hide when printing) */}
            <div className="card card-premium p-3 mb-4 no-print">
                <div className="row g-2 align-items-center">
                    <div className="col-12 col-md-5">
                        <div className="input-group">
                            <span className="input-group-text bg-transparent border-end-0 text-muted" style={{ borderColor: 'var(--border-color)' }}>
                                <i className="bi bi-search"></i>
                            </span>
                            <input 
                                type="text" 
                                className="form-control border-start-0" 
                                placeholder="Search by invoice number or customer name..." 
                                value={search}
                                onChange={(e) => setSearch(e.target.value)}
                            />
                            {search && (
                                <button className="btn btn-outline-secondary border-start-0 border-end-0" type="button" onClick={() => setSearch('')} style={{ borderColor: 'var(--border-color)' }}>
                                    <i className="bi bi-x"></i>
                                </button>
                            )}
                        </div>
                    </div>

                    <div className="col-12 col-md-4">
                        <select 
                            className="form-select" 
                            value={statusFilter} 
                            onChange={(e) => setStatusFilter(e.target.value)}
                        >
                            <option value="">All Statuses</option>
                            <option value="draft">Draft</option>
                            <option value="sent">Sent (Unpaid)</option>
                            <option value="paid">Paid</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                </div>
            </div>

            {/* Invoices List Table (Hide when printing) */}
            {loading ? (
                <div className="d-flex align-items-center justify-content-center py-5 no-print">
                    <div className="spinner-border text-warning" role="status">
                        <span className="visually-hidden">Loading invoices...</span>
                    </div>
                </div>
            ) : invoices.length === 0 ? (
                <div className="card card-premium text-center p-5 no-print">
                    <i className="bi bi-file-earmark-bar-graph text-muted mb-3" style={{ fontSize: '48px' }}></i>
                    <h4>No invoices logged</h4>
                    <p className="text-muted mb-4">You have not posted any customer bills under this tenant scope yet.</p>
                    {hasPermission('invoices.create') && (
                        <button onClick={handleAddClick} className="btn btn-warning fw-semibold text-dark mx-auto d-flex align-items-center gap-2" style={{ width: 'max-content' }}>
                            <i className="bi bi-file-earmark-plus"></i> Draft First Invoice
                        </button>
                    )}
                </div>
            ) : (
                <div className="no-print">
                    <div className="table-responsive card card-premium p-3 mb-4">
                        <table className="table table-hover align-middle m-0" style={{ color: 'var(--text-primary)' }}>
                            <thead>
                                <tr style={{ borderColor: 'var(--border-color)', color: 'var(--text-secondary)' }}>
                                    <th style={{ fontSize: '0.85rem' }}>Invoice No</th>
                                    <th style={{ fontSize: '0.85rem' }}>Customer Name</th>
                                    <th style={{ fontSize: '0.85rem' }}>Date</th>
                                    <th style={{ fontSize: '0.85rem' }}>Due Date</th>
                                    <th style={{ fontSize: '0.85rem' }}>Total</th>
                                    <th style={{ fontSize: '0.85rem' }}>Status</th>
                                    <th style={{ fontSize: '0.85rem' }} className="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {invoices.map(inv => {
                                    const date = new Date(inv.date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
                                    const due = inv.due_date ? new Date(inv.due_date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' }) : '-';
                                    
                                    let badgeBg = 'bg-secondary bg-opacity-10 text-secondary';
                                    if (inv.status === 'sent') badgeBg = 'bg-info bg-opacity-10 text-info';
                                    if (inv.status === 'paid') badgeBg = 'bg-success bg-opacity-10 text-success';
                                    if (inv.status === 'cancelled') badgeBg = 'bg-dark bg-opacity-20 text-muted';
                                    if (inv.status === 'overdue') badgeBg = 'bg-danger bg-opacity-10 text-danger';

                                    return (
                                        <tr key={inv.id} style={{ borderColor: 'var(--border-color)' }}>
                                            <td>
                                                <button onClick={() => handleViewClick(inv)} className="btn btn-link text-warning p-0 fw-semibold text-decoration-none">
                                                    {inv.invoice_no}
                                                </button>
                                            </td>
                                            <td>
                                                <strong className="text-white" style={{ color: 'var(--text-primary) !important' }}>{inv.customer?.name}</strong>
                                            </td>
                                            <td>{date}</td>
                                            <td>{due}</td>
                                            <td className="fw-semibold">₹{parseFloat(inv.total).toFixed(2)}</td>
                                            <td>
                                                <span className={`badge text-uppercase px-2.5 py-1.5 ${badgeBg}`}>
                                                    {inv.status}
                                                </span>
                                            </td>
                                            <td className="text-end">
                                                <div className="d-flex justify-content-end gap-2">
                                                    <button onClick={() => handleViewClick(inv)} className="btn btn-sm btn-outline-secondary" style={{ color: 'var(--text-secondary)', borderColor: 'var(--border-color)' }}>
                                                        <i className="bi bi-eye"></i> View
                                                    </button>
                                                    {hasPermission('invoices.update') && inv.status !== 'paid' && inv.status !== 'cancelled' && (
                                                         <>
                                                             {inv.status === 'draft' ? (
                                                                 <button onClick={() => handleUpdateStatus(inv.id, 'sent')} className="btn btn-sm btn-outline-info">
                                                                     Mark Sent
                                                                 </button>
                                                             ) : (
                                                                 <button onClick={() => handleRecordPaymentClick(inv)} className="btn btn-sm btn-outline-success">
                                                                     Record Payment
                                                                 </button>
                                                             )}
                                                         </>
                                                     )}
                                                    {hasPermission('invoices.delete') && (
                                                        <button onClick={() => handleDeleteClick(inv.id)} className="btn btn-sm btn-outline-danger">
                                                            <i className="bi bi-trash-fill"></i>
                                                        </button>
                                                    )}
                                                </div>
                                            </td>
                                        </tr>
                                    );
                                })}
                            </tbody>
                        </table>
                    </div>

                    {/* Pagination */}
                    {pagination.last_page > 1 && (
                        <nav className="d-flex justify-content-between align-items-center px-2">
                            <span className="text-secondary small">
                                Page <strong>{pagination.current_page}</strong> of <strong>{pagination.last_page}</strong>
                            </span>
                            <ul className="pagination mb-0 gap-1">
                                <li className={`page-item ${pagination.current_page === 1 ? 'disabled' : ''}`}>
                                    <button 
                                        className="page-link bg-transparent text-secondary border-secondary" 
                                        onClick={() => fetchInvoices(pagination.current_page - 1)}
                                        disabled={pagination.current_page === 1}
                                        style={{ borderColor: 'var(--border-color) !important' }}
                                    >
                                        Previous
                                    </button>
                                </li>
                                <li className={`page-item ${pagination.current_page === pagination.last_page ? 'disabled' : ''}`}>
                                    <button 
                                        className="page-link bg-transparent text-secondary border-secondary" 
                                        onClick={() => fetchInvoices(pagination.current_page + 1)}
                                        disabled={pagination.current_page === pagination.last_page}
                                        style={{ borderColor: 'var(--border-color) !important' }}
                                    >
                                        Next
                                    </button>
                                </li>
                            </ul>
                        </nav>
                    )}
                </div>
            )}

            {/* ────────── CREATE INVOICE MODAL ────────── */}
            {showAddModal && (
                <div className="modal fade show d-block no-print" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)', zIndex: 1060 }}>
                    <div className="modal-dialog modal-dialog-centered modal-xl">
                        <div className="modal-content card-premium">
                            <div className="modal-header" style={{ borderColor: 'var(--border-color)' }}>
                                <h5 className="modal-title fw-bold"><i className="bi bi-file-earmark-plus text-warning me-2"></i> Create Invoice</h5>
                                <button type="button" className="btn btn-sm text-secondary" onClick={() => setShowAddModal(false)}>
                                    <i className="bi bi-x-lg fs-5"></i>
                                </button>
                            </div>
                            <form onSubmit={handleSubmitAdd}>
                                <div className="modal-body" style={{ maxHeight: '480px', overflowY: 'auto' }}>
                                    <div className="row g-3 mb-4">
                                        <div className="col-md-4">
                                            <label className="form-label text-secondary small">Customer *</label>
                                            <select id="customer_id" className={`form-select ${formErrors.customer_id ? 'is-invalid' : ''}`} value={formData.customer_id} onChange={handleFormInputChange}>
                                                <option value="">-- Select Customer --</option>
                                                {customers.map(c => <option key={c.id} value={c.id}>{c.name} ({c.phone})</option>)}
                                            </select>
                                            {formErrors.customer_id && <div className="invalid-feedback">{formErrors.customer_id}</div>}
                                        </div>
                                        <div className="col-md-3">
                                            <label className="form-label text-secondary small">Invoice No (Auto-generated if blank)</label>
                                            <input type="text" id="invoice_no" className="form-control" placeholder="E.g. INV-2026-004" value={formData.invoice_no} onChange={handleFormInputChange} />
                                        </div>
                                        <div className="col-md-2.5">
                                            <label className="form-label text-secondary small">Invoice Date *</label>
                                            <input type="date" id="date" className={`form-control ${formErrors.date ? 'is-invalid' : ''}`} value={formData.date} onChange={handleFormInputChange} />
                                            {formErrors.date && <div className="invalid-feedback">{formErrors.date}</div>}
                                        </div>
                                        <div className="col-md-2.5">
                                            <label className="form-label text-secondary small">Due Date</label>
                                            <input type="date" id="due_date" className="form-control" value={formData.due_date} onChange={handleFormInputChange} />
                                        </div>
                                    </div>

                                    {/* Line Items Table */}
                                    <h6 className="fw-bold text-white mb-2">Invoice Line Items</h6>
                                    <div className="table-responsive border rounded p-1 mb-4" style={{ borderColor: 'var(--border-color) !important' }}>
                                        <table className="table table-hover align-middle m-0" style={{ color: 'var(--text-primary)' }}>
                                            <thead>
                                                <tr style={{ borderColor: 'var(--border-color)', color: 'var(--text-secondary)' }}>
                                                    <th style={{ width: '30%', fontSize: '0.8rem' }}>Link Product Catalog</th>
                                                    <th style={{ width: '30%', fontSize: '0.8rem' }}>Description / Label *</th>
                                                    <th style={{ width: '10%', fontSize: '0.8rem' }}>Qty *</th>
                                                    <th style={{ width: '15%', fontSize: '0.8rem' }}>Unit Price (₹) *</th>
                                                    <th style={{ width: '10%', fontSize: '0.8rem' }}>GST % *</th>
                                                    <th style={{ width: '5%', fontSize: '0.8rem' }} className="text-end">Actions</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                {formData.items.map((item, index) => (
                                                    <tr key={index} style={{ borderColor: 'var(--border-color)' }}>
                                                        <td>
                                                            <select 
                                                                className="form-select form-select-sm" 
                                                                value={item.product_id}
                                                                onChange={(e) => handleLineItemChange(index, 'product_id', e.target.value)}
                                                            >
                                                                <option value="">-- Custom (No SKU Link) --</option>
                                                                {products.map(p => <option key={p.id} value={p.id}>{p.name} (Stock: {p.stock_quantity} {p.unit})</option>)}
                                                            </select>
                                                        </td>
                                                        <td>
                                                            <input 
                                                                type="text" 
                                                                className={`form-control form-control-sm ${formErrors.items?.[index]?.description ? 'is-invalid' : ''}`}
                                                                value={item.description}
                                                                placeholder="Line description"
                                                                onChange={(e) => handleLineItemChange(index, 'description', e.target.value)}
                                                            />
                                                        </td>
                                                        <td>
                                                            <input 
                                                                type="number" 
                                                                step="0.001"
                                                                className={`form-control form-control-sm ${formErrors.items?.[index]?.quantity ? 'is-invalid' : ''}`}
                                                                value={item.quantity}
                                                                onChange={(e) => handleLineItemChange(index, 'quantity', e.target.value)}
                                                            />
                                                        </td>
                                                        <td>
                                                            <input 
                                                                type="number" 
                                                                step="0.01"
                                                                className={`form-control form-control-sm ${formErrors.items?.[index]?.unit_price ? 'is-invalid' : ''}`}
                                                                value={item.unit_price}
                                                                onChange={(e) => handleLineItemChange(index, 'unit_price', e.target.value)}
                                                            />
                                                        </td>
                                                        <td>
                                                            <select 
                                                                className="form-select form-select-sm"
                                                                value={item.gst_rate}
                                                                onChange={(e) => handleLineItemChange(index, 'gst_rate', e.target.value)}
                                                            >
                                                                <option value="0">0%</option>
                                                                <option value="5">5%</option>
                                                                <option value="12">12%</option>
                                                                <option value="18">18%</option>
                                                                <option value="28">28%</option>
                                                            </select>
                                                        </td>
                                                        <td className="text-end">
                                                            <button type="button" className="btn btn-sm btn-outline-danger" onClick={() => removeLineItemRow(index)}>
                                                                <i className="bi bi-trash"></i>
                                                            </button>
                                                        </td>
                                                    </tr>
                                                ))}
                                            </tbody>
                                        </table>
                                    </div>
                                    <button type="button" className="btn btn-sm btn-outline-warning mb-4 fw-semibold" onClick={addLineItemRow}>
                                        <i className="bi bi-plus-circle me-1"></i> Add Another Line
                                    </button>

                                    {/* Footer Details: Notes & Subtotals */}
                                    <div className="row g-4 border-top pt-3" style={{ borderColor: 'var(--border-color) !important' }}>
                                        <div className="col-md-7">
                                            <div className="mb-3">
                                                <label className="form-label text-secondary small">Notes / Customer Terms</label>
                                                <textarea id="notes" className="form-control" rows="3" placeholder="Thank you for your business. Please remit payments within 15 days." value={formData.notes} onChange={handleFormInputChange}></textarea>
                                            </div>
                                            <div className="mb-3">
                                                <label className="form-label text-secondary small">Initial Invoice Status</label>
                                                <select id="status" className="form-select" value={formData.status} onChange={handleFormInputChange}>
                                                    <option value="draft">Draft (Does not affect stock levels)</option>
                                                    <option value="sent">Sent (Unpaid - Deducts Catalog Stock)</option>
                                                    <option value="paid">Paid (Fully Cleared - Deducts Catalog Stock)</option>
                                                </select>
                                            </div>
                                        </div>
                                        <div className="col-md-5">
                                            <div className="card bg-secondary bg-opacity-10 p-3" style={{ border: '1px solid var(--border-color)' }}>
                                                <div className="d-flex justify-content-between mb-2 pb-2 border-bottom" style={{ borderColor: 'var(--border-color)' }}>
                                                    <span className="text-secondary small">Items Subtotal</span>
                                                    <span className="text-white">₹{formTotals.subtotal}</span>
                                                </div>
                                                <div className="d-flex justify-content-between mb-2 pb-2 border-bottom" style={{ borderColor: 'var(--border-color)' }}>
                                                    <span className="text-secondary small">Total GST Tax Amount</span>
                                                    <span className="text-white">₹{formTotals.tax}</span>
                                                </div>
                                                <div className="d-flex justify-content-between align-items-center mb-3">
                                                    <span className="text-secondary small">Flat Discount Amount (₹)</span>
                                                    <input type="number" step="0.01" id="discount" className="form-control form-control-sm text-end" style={{ width: '100px' }} value={formData.discount} onChange={handleFormInputChange} />
                                                </div>
                                                <div className="d-flex justify-content-between pt-2 border-top" style={{ borderColor: 'var(--accent)' }}>
                                                    <span className="text-white fw-bold">Grand Total Owed</span>
                                                    <span className="text-warning fw-bold fs-5">₹{formTotals.total}</span>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                                <div className="modal-footer" style={{ borderColor: 'var(--border-color)' }}>
                                    <button type="button" className="btn btn-outline-secondary" onClick={() => setShowAddModal(false)}>Cancel</button>
                                    <button type="submit" className="btn btn-warning fw-semibold text-dark" disabled={saving}>
                                        {saving ? 'Posting...' : 'Save & Publish Invoice'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            )}

            {/* ────────── VIEW INVOICE (RECEIPT DRAWER) ────────── */}
            {showViewModal && selectedInvoice && (
                <div className="modal fade show d-block" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)', zIndex: 1060 }}>
                    <div className="modal-dialog modal-dialog-centered modal-lg">
                        <div className="modal-content card-premium">
                            
                            {/* Modal Header controls (Hide when printing) */}
                            <div className="modal-header border-0 pb-0 no-print">
                                <h5 className="modal-title fw-bold">Invoice receipt</h5>
                                <div className="d-flex gap-2">
                                    <button onClick={handlePrint} className="btn btn-sm btn-warning fw-semibold text-dark">
                                        <i className="bi bi-printer-fill me-1"></i> Print / PDF
                                    </button>
                                    {selectedInvoice.status === 'draft' && (
                                        <button onClick={() => handleUpdateStatus(selectedInvoice.id, 'sent')} className="btn btn-sm btn-outline-info">
                                            Send Bill
                                        </button>
                                    )}
                                    {selectedInvoice.status !== 'paid' && selectedInvoice.status !== 'cancelled' && selectedInvoice.status !== 'draft' && (
                                         <button onClick={() => handleRecordPaymentClick(selectedInvoice)} className="btn btn-sm btn-outline-success">
                                             <i className="bi bi-cash-stack me-1"></i> Record Payment
                                         </button>
                                     )}
                                    <button type="button" className="btn btn-sm text-secondary" onClick={() => setShowViewModal(false)}>
                                        <i className="bi bi-x-lg fs-5"></i>
                                    </button>
                                </div>
                            </div>

                            {/* Print-friendly Invoice Body */}
                            <div className="modal-body p-4" id="invoice-bill-sheet">
                                {/* Brand Header */}
                                <div className="d-flex justify-content-between align-items-start mb-4 pb-4 border-bottom" style={{ borderColor: 'var(--border-color)' }}>
                                    <div>
                                        <div className="d-flex align-items-center gap-2 mb-2">
                                            <div className="bg-warning rounded p-1.5 fw-bold text-dark d-flex align-items-center justify-content-center" style={{ width: '32px', height: '32px' }}>K</div>
                                            <h4 className="fw-bold mb-0 text-white" style={{ letterSpacing: '0.5px' }}>{user?.company?.name || 'KBizz ERP'}</h4>
                                        </div>
                                        <span className="text-secondary text-sm d-block">{user?.company?.type?.replace('_', ' ').toUpperCase()} business</span>
                                        <span className="text-secondary text-sm d-block">Tamil Nadu, India</span>
                                    </div>
                                    <div className="text-end">
                                        <h2 className="fw-bold text-warning mb-1">INVOICE</h2>
                                        <span className="font-monospace text-white fw-bold fs-5">{selectedInvoice.invoice_no}</span>
                                    </div>
                                </div>

                                {/* Billed To details */}
                                <div className="row mb-4">
                                    <div className="col-6">
                                        <h6 className="text-secondary text-uppercase fw-bold mb-2" style={{ fontSize: '11px' }}>Billed To:</h6>
                                        <h5 className="fw-bold text-white mb-1">{selectedInvoice.customer?.name}</h5>
                                        <span className="text-secondary text-sm d-block"><i className="bi bi-phone me-1.5"></i>{selectedInvoice.customer?.phone}</span>
                                        {selectedInvoice.customer?.email && (
                                            <span className="text-secondary text-sm d-block"><i className="bi bi-envelope me-1.5"></i>{selectedInvoice.customer?.email}</span>
                                        )}
                                        {selectedInvoice.customer?.address && (
                                            <span className="text-secondary text-sm d-block mt-1"><i className="bi bi-geo-alt me-1.5"></i>{selectedInvoice.customer?.address}</span>
                                        )}
                                    </div>
                                    <div className="col-6 text-end">
                                        <div className="mb-2">
                                            <small className="text-secondary d-block">Invoice Date:</small>
                                            <span className="text-white fw-semibold">
                                                {new Date(selectedInvoice.date).toLocaleDateString('en-IN', { day: 'numeric', month: 'long', year: 'numeric' })}
                                            </span>
                                        </div>
                                        {selectedInvoice.due_date && (
                                            <div className="mb-2">
                                                <small className="text-secondary d-block">Due Date:</small>
                                                <span className="text-white fw-semibold">
                                                    {new Date(selectedInvoice.due_date).toLocaleDateString('en-IN', { day: 'numeric', month: 'long', year: 'numeric' })}
                                                </span>
                                            </div>
                                        )}
                                        <div>
                                            <small className="text-secondary d-block">Billing Status:</small>
                                            <span className={`badge text-uppercase mt-1 py-1.5 px-2.5 ${
                                                selectedInvoice.status === 'paid' ? 'bg-success bg-opacity-15 text-success' :
                                                selectedInvoice.status === 'sent' ? 'bg-info bg-opacity-15 text-info' :
                                                'bg-secondary bg-opacity-15 text-secondary'
                                            }`}>{selectedInvoice.status}</span>
                                        </div>
                                    </div>
                                </div>

                                {/* Table of items */}
                                <div className="table-responsive border rounded p-1 mb-4" style={{ borderColor: 'var(--border-color) !important' }}>
                                    <table className="table table-hover align-middle m-0" style={{ color: 'var(--text-primary)' }}>
                                        <thead>
                                            <tr style={{ borderColor: 'var(--border-color)', color: 'var(--text-secondary)' }}>
                                                <th style={{ fontSize: '0.8rem' }}>Description</th>
                                                <th style={{ fontSize: '0.8rem' }} className="text-end">Qty</th>
                                                <th style={{ fontSize: '0.8rem' }} className="text-end">Unit Rate (₹)</th>
                                                <th style={{ fontSize: '0.8rem' }} className="text-end">GST Rate</th>
                                                <th style={{ fontSize: '0.8rem' }} className="text-end">GST Amt (₹)</th>
                                                <th style={{ fontSize: '0.8rem' }} className="text-end">Total (₹)</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            {selectedInvoice.items?.map((item) => (
                                                <tr key={item.id} style={{ borderColor: 'var(--border-color)' }}>
                                                    <td>
                                                        <strong className="text-white" style={{ color: 'var(--text-primary) !important' }}>{item.description}</strong>
                                                    </td>
                                                    <td className="text-end font-monospace">{parseFloat(item.quantity)}</td>
                                                    <td className="text-end font-monospace">₹{parseFloat(item.unit_price).toFixed(2)}</td>
                                                    <td className="text-end font-monospace text-secondary">{parseFloat(item.gst_rate).toFixed(0)}%</td>
                                                    <td className="text-end font-monospace text-secondary">₹{parseFloat(item.gst_amount).toFixed(2)}</td>
                                                    <td className="text-end font-monospace fw-semibold text-white">₹{parseFloat(item.total).toFixed(2)}</td>
                                                </tr>
                                            ))}
                                        </tbody>
                                    </table>
                                </div>

                                {/* Totals summaries */}
                                <div className="row">
                                    <div className="col-md-6 text-secondary" style={{ fontSize: '0.85rem' }}>
                                        {selectedInvoice.notes && (
                                            <div className="p-3 rounded" style={{ backgroundColor: 'rgba(255,255,255,0.01)', border: '1px solid var(--border-color)' }}>
                                                <small className="fw-bold d-block text-white mb-1">Customer Terms & Notes:</small>
                                                <p className="mb-0">{selectedInvoice.notes}</p>
                                            </div>
                                        )}
                                    </div>
                                    <div className="col-md-5 ms-auto">
                                        <div className="d-flex justify-content-between mb-2">
                                            <span className="text-secondary small">Items Subtotal</span>
                                            <span className="text-white font-monospace">₹{parseFloat(selectedInvoice.subtotal).toFixed(2)}</span>
                                        </div>
                                        <div className="d-flex justify-content-between mb-2">
                                            <span className="text-secondary small">Total GST Tax</span>
                                            <span className="text-white font-monospace">₹{parseFloat(selectedInvoice.gst_amount).toFixed(2)}</span>
                                        </div>
                                        <div className="d-flex justify-content-between mb-2">
                                            <span className="text-secondary small">Discount Deducted</span>
                                            <span className="text-danger font-monospace">-₹{parseFloat(selectedInvoice.discount).toFixed(2)}</span>
                                        </div>
                                        <hr style={{ borderColor: 'var(--border-color)' }} />
                                        <div className="d-flex justify-content-between mb-2">
                                            <span className="text-white fw-bold">Grand Total Owed</span>
                                            <span className="text-warning fw-bold fs-5 font-monospace">₹{parseFloat(selectedInvoice.total).toFixed(2)}</span>
                                        </div>
                                        <div className="d-flex justify-content-between">
                                            <span className="text-secondary small">Total Paid Amount</span>
                                            <span className="text-success font-monospace">₹{parseFloat(selectedInvoice.paid_amount).toFixed(2)}</span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            {/* Modal Footer (Hide when printing) */}
                            <div className="modal-footer border-0 no-print">
                                <button type="button" className="btn btn-warning w-100 fw-semibold text-dark" onClick={() => setShowViewModal(false)}>
                                    Close Receipt
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}

            {/* ────────── RECORD PAYMENT MODAL ────────── */}
            {showPaymentModal && paymentInvoice && (
                <div className="modal fade show d-block no-print" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)', zIndex: 1070 }}>
                    <div className="modal-dialog modal-dialog-centered">
                        <div className="modal-content card-premium">
                            <div className="modal-header" style={{ borderColor: 'var(--border-color)' }}>
                                <h5 className="modal-title fw-bold">
                                    <i className="bi bi-credit-card text-warning me-2"></i> Record Payment Receipt
                                </h5>
                                <button type="button" className="btn btn-sm text-secondary" onClick={() => setShowPaymentModal(false)}>
                                    <i className="bi bi-x-lg fs-5"></i>
                                </button>
                            </div>
                            <form onSubmit={handleSubmitPayment}>
                                <div className="modal-body">
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Invoice / Customer</label>
                                        <input 
                                            type="text" 
                                            className="form-control" 
                                            value={`${paymentInvoice.invoice_no} - ${paymentInvoice.customer?.name}`} 
                                            disabled 
                                        />
                                    </div>
                                    
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Payment Amount (₹) *</label>
                                        <input 
                                            type="number" 
                                            step="0.01" 
                                            id="amount" 
                                            className={`form-control ${paymentFormErrors.amount ? 'is-invalid' : ''}`} 
                                            value={paymentFormData.amount} 
                                            onChange={handlePaymentFormInputChange} 
                                        />
                                        {paymentFormErrors.amount && <div className="invalid-feedback">{paymentFormErrors.amount}</div>}
                                    </div>

                                    <div className="row g-3 mb-3">
                                        <div className="col-6">
                                            <label className="form-label text-secondary small">Payment Date *</label>
                                            <input 
                                                type="date" 
                                                id="payment_date" 
                                                className={`form-control ${paymentFormErrors.payment_date ? 'is-invalid' : ''}`} 
                                                value={paymentFormData.payment_date} 
                                                onChange={handlePaymentFormInputChange} 
                                            />
                                            {paymentFormErrors.payment_date && <div className="invalid-feedback">{paymentFormErrors.payment_date}</div>}
                                        </div>
                                        <div className="col-6">
                                            <label className="form-label text-secondary small">Payment Mode *</label>
                                            <select 
                                                id="method" 
                                                className="form-select" 
                                                value={paymentFormData.method} 
                                                onChange={handlePaymentFormInputChange}
                                            >
                                                <option value="cash">Cash</option>
                                                <option value="upi">UPI (GPay/PhonePe/Paytm)</option>
                                                <option value="card">Card Payment</option>
                                                <option value="bank">Bank Transfer</option>
                                                <option value="cheque">Cheque</option>
                                            </select>
                                        </div>
                                    </div>

                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Transaction Reference / Cheque No</label>
                                        <input 
                                            type="text" 
                                            id="reference_no" 
                                            className="form-control" 
                                            placeholder="E.g. UPI Ref, Bank Txn ID, Cheque number" 
                                            value={paymentFormData.reference_no} 
                                            onChange={handlePaymentFormInputChange} 
                                        />
                                    </div>

                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Transaction Notes</label>
                                        <textarea 
                                            id="notes" 
                                            className="form-control" 
                                            rows="3" 
                                            placeholder="Add transaction records or comments..." 
                                            value={paymentFormData.notes} 
                                            onChange={handlePaymentFormInputChange}
                                        ></textarea>
                                    </div>
                                </div>
                                <div className="modal-footer" style={{ borderColor: 'var(--border-color)' }}>
                                    <button type="button" className="btn btn-outline-secondary" onClick={() => setShowPaymentModal(false)}>Cancel</button>
                                    <button type="submit" className="btn btn-warning fw-semibold text-dark" disabled={paymentSaving}>
                                        {paymentSaving ? 'Logging...' : 'Record Payment'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            )}

        </div>
    );
};

export default InvoiceList;
