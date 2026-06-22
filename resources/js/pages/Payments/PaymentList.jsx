import React, { useState, useEffect } from 'react';
import axios from 'axios';
import { useAuth } from '../../context/AuthContext';

const PaymentList = () => {
    const { user } = useAuth();
    const [payments, setPayments] = useState([]);
    const [invoices, setInvoices] = useState([]);
    const [search, setSearch] = useState('');
    const [methodFilter, setMethodFilter] = useState('');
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
    const [showFormModal, setShowFormModal] = useState(false);
    const [isEditing, setIsEditing] = useState(false);
    const [selectedPayment, setSelectedPayment] = useState(null);

    // Form inputs state
    const [formData, setFormData] = useState({
        invoice_id: '',
        amount: '',
        payment_date: new Date().toISOString().split('T')[0],
        method: 'cash',
        reference_no: '',
        notes: ''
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
        if (hasPermission('payments.read')) {
            fetchPayments(1);
            loadUnpaidInvoices();
        }
    }, [search, methodFilter]);

    const fetchPayments = async (page = 1) => {
        try {
            setLoading(true);
            const response = await axios.get('/payments', {
                params: {
                    page,
                    search,
                    method: methodFilter,
                    per_page: 10
                }
            });
            if (response.data.success) {
                setPayments(response.data.data.data);
                setPagination({
                    current_page: response.data.data.current_page,
                    last_page: response.data.data.last_page,
                    total: response.data.data.total,
                    per_page: response.data.data.per_page
                });
            }
        } catch (e) {
            setError('Failed to fetch payment history.');
        } finally {
            setLoading(false);
        }
    };

    const loadUnpaidInvoices = async () => {
        try {
            // Fetch invoices that are sent or overdue (outstanding balances)
            const response = await axios.get('/invoices', { params: { per_page: 100 } });
            if (response.data.success) {
                // Filter invoices on client side to get items with remaining balances
                const activeBills = response.data.data.data.filter(inv => {
                    const total = parseFloat(inv.total);
                    const paid = parseFloat(inv.paid_amount);
                    return total > paid && inv.status !== 'draft' && inv.status !== 'cancelled';
                });
                setInvoices(activeBills);
            }
        } catch (e) {
            console.error('Failed to load outstanding invoices list.', e);
        }
    };

    const handleAddClick = () => {
        setIsEditing(false);
        setSelectedPayment(null);
        setFormData({
            invoice_id: '',
            amount: '',
            payment_date: new Date().toISOString().split('T')[0],
            method: 'cash',
            reference_no: '',
            notes: ''
        });
        setFormErrors({});
        setShowFormModal(true);
    };

    const handleEditClick = (payment) => {
        setIsEditing(true);
        setSelectedPayment(payment);
        setFormData({
            invoice_id: payment.invoice_id.toString(),
            amount: payment.amount.toString(),
            payment_date: payment.payment_date.split('T')[0],
            method: payment.method,
            reference_no: payment.reference_no || '',
            notes: payment.notes || ''
        });
        setFormErrors({});
        setShowFormModal(true);
    };

    const handleInvoiceChange = (e) => {
        const invId = e.target.value;
        const invoice = invoices.find(inv => inv.id.toString() === invId);
        
        setFormData(prev => ({
            ...prev,
            invoice_id: invId,
            amount: invoice ? (parseFloat(invoice.total) - parseFloat(invoice.paid_amount)).toFixed(2) : ''
        }));
    };

    const handleFormInputChange = (e) => {
        const { id, value } = e.target;
        setFormData(prev => ({ ...prev, [id]: value }));
    };

    const validateForm = () => {
        const errors = {};
        if (!isEditing && !formData.invoice_id) errors.invoice_id = 'Invoice selection is required.';
        if (!formData.amount || isNaN(formData.amount) || parseFloat(formData.amount) <= 0) {
            errors.amount = 'A valid positive amount is required.';
        }
        if (!formData.payment_date) errors.payment_date = 'Payment date is required.';
        if (!formData.method) errors.method = 'Payment method is required.';

        // Validation against remaining due balance
        if (!isEditing && formData.invoice_id) {
            const invoice = invoices.find(inv => inv.id.toString() === formData.invoice_id);
            if (invoice) {
                const outstanding = parseFloat(invoice.total) - parseFloat(invoice.paid_amount);
                if (parseFloat(formData.amount) > outstanding + 0.01) {
                    errors.amount = `Amount cannot exceed the remaining balance of ₹${outstanding.toFixed(2)}.`;
                }
            }
        }

        if (isEditing && selectedPayment) {
            const invoice = selectedPayment.invoice;
            if (invoice) {
                const currentPaidAmount = parseFloat(invoice.paid_amount);
                const oldAmount = parseFloat(selectedPayment.amount);
                const maxAllowed = parseFloat(invoice.total) - (currentPaidAmount - oldAmount);
                if (parseFloat(formData.amount) > maxAllowed + 0.01) {
                    errors.amount = `Amount cannot exceed the recalculated outstanding balance of ₹${maxAllowed.toFixed(2)}.`;
                }
            }
        }

        setFormErrors(errors);
        return Object.keys(errors).length === 0;
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        if (!validateForm()) return;

        setSaving(true);
        try {
            if (isEditing) {
                const response = await axios.put(`/payments/${selectedPayment.id}`, formData);
                if (response.data.success) {
                    setSuccessMessage('Payment record updated successfully!');
                    setShowFormModal(false);
                    fetchPayments(pagination.current_page);
                    loadUnpaidInvoices();
                }
            } else {
                const response = await axios.post('/payments', formData);
                if (response.data.success) {
                    setSuccessMessage('Payment logged and processed successfully!');
                    setShowFormModal(false);
                    fetchPayments(1);
                    loadUnpaidInvoices();
                }
            }
        } catch (err) {
            if (err.response?.data?.errors) {
                const errors = {};
                Object.keys(err.response.data.errors).forEach(key => {
                    errors[key] = err.response.data.errors[key][0];
                });
                setFormErrors(errors);
            } else {
                setError(err.response?.data?.message || 'Failed to submit payment transaction.');
            }
        } finally {
            setSaving(false);
        }
    };

    const handleDeleteClick = async (id) => {
        if (!confirm('Are you sure you want to void this payment? This will decrease the invoice\'s recorded paid amount and possibly revert its status.')) return;

        try {
            const response = await axios.delete(`/payments/${id}`);
            if (response.data.success) {
                setSuccessMessage('Payment voided and deleted successfully.');
                fetchPayments(pagination.current_page);
                loadUnpaidInvoices();
            }
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to delete payment.');
        }
    };

    // Calculations for metrics
    const totalCollected = payments.reduce((sum, pay) => sum + parseFloat(pay.amount), 0);
    const upiCollected = payments.filter(p => p.method === 'upi').reduce((sum, p) => sum + parseFloat(p.amount), 0);
    const cashCollected = payments.filter(p => p.method === 'cash').reduce((sum, p) => sum + parseFloat(p.amount), 0);
    const otherCollected = payments.filter(p => p.method !== 'upi' && p.method !== 'cash').reduce((sum, p) => sum + parseFloat(p.amount), 0);

    if (!hasPermission('payments.read')) {
        return (
            <div className="container py-5">
                <div className="card card-premium text-center p-5">
                    <i className="bi bi-shield-slash-fill text-danger mb-3" style={{ fontSize: '48px' }}></i>
                    <h3 className="fw-bold">Access Denied</h3>
                    <p className="text-muted">You do not have permission to view Payment Transactions. Contact your administrator.</p>
                </div>
            </div>
        );
    }

    return (
        <div className="container-fluid py-2">
            
            {/* Header section */}
            <div className="d-flex flex-column flex-sm-row justify-content-between align-items-start align-items-sm-center mb-4 pb-3 border-bottom gap-3" style={{ borderColor: 'var(--border-color)' }}>
                <div>
                    <h3 className="fw-bold mb-1">
                        <i className="bi bi-credit-card text-warning me-2"></i> Payments Received
                    </h3>
                    <small className="text-secondary">Track customer payment receipts, log UPI/cash transactions, and manage invoice settlement history</small>
                </div>
                {hasPermission('payments.create') && (
                    <button onClick={handleAddClick} className="btn btn-warning fw-semibold text-dark d-flex align-items-center gap-2">
                        <i className="bi bi-plus-circle"></i> Record Payment
                    </button>
                )}
            </div>

            {/* Summary Counters */}
            <div className="row g-3 mb-4">
                <div className="col-12 col-sm-6 col-md-3">
                    <div className="card card-premium p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span className="text-muted small">Total Collected</span>
                            <h4 className="fw-bold mt-1 mb-0 text-success">₹{totalCollected.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</h4>
                        </div>
                        <div className="bg-success bg-opacity-10 text-success rounded-circle p-2 fs-4 d-flex align-items-center justify-content-center" style={{ width: '42px', height: '42px' }}>
                            <i className="bi bi-cash-stack"></i>
                        </div>
                    </div>
                </div>
                <div className="col-12 col-sm-6 col-md-3">
                    <div className="card card-premium p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span className="text-muted small">UPI Collection</span>
                            <h4 className="fw-bold mt-1 mb-0 text-info">₹{upiCollected.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</h4>
                        </div>
                        <div className="bg-info bg-opacity-10 text-info rounded-circle p-2 fs-4 d-flex align-items-center justify-content-center" style={{ width: '42px', height: '42px' }}>
                            <i className="bi bi-qr-code"></i>
                        </div>
                    </div>
                </div>
                <div className="col-12 col-sm-6 col-md-3">
                    <div className="card card-premium p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span className="text-muted small">Cash Collection</span>
                            <h4 className="fw-bold mt-1 mb-0 text-warning">₹{cashCollected.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</h4>
                        </div>
                        <div className="bg-warning bg-opacity-10 text-warning rounded-circle p-2 fs-4 d-flex align-items-center justify-content-center" style={{ width: '42px', height: '42px' }}>
                            <i className="bi bi-wallet2"></i>
                        </div>
                    </div>
                </div>
                <div className="col-12 col-sm-6 col-md-3">
                    <div className="card card-premium p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span className="text-muted small">Other Channels</span>
                            <h4 className="fw-bold mt-1 mb-0 text-secondary">₹{otherCollected.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</h4>
                        </div>
                        <div className="bg-secondary bg-opacity-10 text-secondary rounded-circle p-2 fs-4 d-flex align-items-center justify-content-center" style={{ width: '42px', height: '42px' }}>
                            <i className="bi bi-bank"></i>
                        </div>
                    </div>
                </div>
            </div>

            {/* Alert banners */}
            {successMessage && (
                <div className="alert alert-success alert-dismissible fade show border-0 bg-success bg-opacity-10 text-success rounded-3 mb-4" role="alert">
                    <i className="bi bi-check-circle-fill me-2"></i> {successMessage}
                    <button type="button" className="btn-close" style={{ filter: 'var(--theme-filter, none)' }} onClick={() => setSuccessMessage('')}></button>
                </div>
            )}

            {error && (
                <div className="alert alert-danger alert-dismissible fade show border-0 bg-danger bg-opacity-10 text-danger rounded-3 mb-4" role="alert">
                    <i className="bi bi-exclamation-triangle-fill me-2"></i> {error}
                    <button type="button" className="btn-close" style={{ filter: 'var(--theme-filter, none)' }} onClick={() => setError('')}></button>
                </div>
            )}

            {/* Filters panel */}
            <div className="card card-premium p-3 mb-4">
                <div className="row g-2 align-items-center">
                    <div className="col-12 col-md-6">
                        <div className="input-group">
                            <span className="input-group-text bg-transparent border-end-0 text-muted" style={{ borderColor: 'var(--border-color)' }}>
                                <i className="bi bi-search"></i>
                            </span>
                            <input 
                                type="text" 
                                className="form-control border-start-0" 
                                placeholder="Search by customer name, invoice no, or reference..." 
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
                            value={methodFilter} 
                            onChange={(e) => setMethodFilter(e.target.value)}
                        >
                            <option value="">All Payment Modes</option>
                            <option value="cash">Cash</option>
                            <option value="upi">UPI</option>
                            <option value="card">Card Payment</option>
                            <option value="bank">Bank Transfer</option>
                            <option value="cheque">Cheque</option>
                        </select>
                    </div>
                </div>
            </div>

            {/* Payments List Table */}
            {loading ? (
                <div className="d-flex align-items-center justify-content-center py-5">
                    <div className="spinner-border text-warning" role="status">
                        <span className="visually-hidden">Loading payments...</span>
                    </div>
                </div>
            ) : payments.length === 0 ? (
                <div className="card card-premium text-center p-5">
                    <i className="bi bi-credit-card-2-back text-muted mb-3" style={{ fontSize: '48px' }}></i>
                    <h4>No payments recorded</h4>
                    <p className="text-muted mb-4">You have not registered any customer bill payments under this tenant scope yet.</p>
                    {hasPermission('payments.create') && (
                        <button onClick={handleAddClick} className="btn btn-warning fw-semibold text-dark mx-auto d-flex align-items-center gap-2" style={{ width: 'max-content' }}>
                            <i className="bi bi-plus-circle"></i> Log Your First Payment
                        </button>
                    )}
                </div>
            ) : (
                <div>
                    <div className="table-responsive card card-premium p-3 mb-4">
                        <table className="table table-hover align-middle m-0" style={{ color: 'var(--text-primary)' }}>
                            <thead>
                                <tr style={{ borderColor: 'var(--border-color)', color: 'var(--text-secondary)' }}>
                                    <th style={{ fontSize: '0.85rem' }}>Receipt Date</th>
                                    <th style={{ fontSize: '0.85rem' }}>Invoice No</th>
                                    <th style={{ fontSize: '0.85rem' }}>Customer Name</th>
                                    <th style={{ fontSize: '0.85rem' }}>Method</th>
                                    <th style={{ fontSize: '0.85rem' }}>Reference No</th>
                                    <th style={{ fontSize: '0.85rem' }}>Amount</th>
                                    <th style={{ fontSize: '0.85rem' }} className="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {payments.map(pay => {
                                    const date = new Date(pay.payment_date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
                                    
                                    let badgeBg = 'bg-secondary bg-opacity-10 text-secondary';
                                    if (pay.method === 'upi') badgeBg = 'bg-info bg-opacity-10 text-info';
                                    if (pay.method === 'cash') badgeBg = 'bg-success bg-opacity-10 text-success';
                                    if (pay.method === 'card') badgeBg = 'bg-warning bg-opacity-10 text-warning';
                                    if (pay.method === 'bank') badgeBg = 'bg-primary bg-opacity-10 text-primary';

                                    return (
                                        <tr key={pay.id} style={{ borderColor: 'var(--border-color)' }}>
                                            <td>{date}</td>
                                            <td>
                                                <span className="fw-semibold text-warning">{pay.invoice?.invoice_no}</span>
                                            </td>
                                            <td>
                                                <strong className="text-white" style={{ color: 'var(--text-primary) !important' }}>{pay.invoice?.customer?.name}</strong>
                                            </td>
                                            <td>
                                                <span className={`badge text-uppercase px-2.5 py-1.5 ${badgeBg}`}>
                                                    {pay.method}
                                                </span>
                                            </td>
                                            <td className="font-monospace text-secondary">{pay.reference_no || '-'}</td>
                                            <td className="fw-semibold text-success">₹{parseFloat(pay.amount).toFixed(2)}</td>
                                            <td className="text-end">
                                                <div className="d-flex justify-content-end gap-2">
                                                    {hasPermission('payments.update') && (
                                                        <button onClick={() => handleEditClick(pay)} className="btn btn-sm btn-outline-secondary" style={{ color: 'var(--text-secondary)', borderColor: 'var(--border-color)' }}>
                                                            <i className="bi bi-pencil-fill"></i> Edit
                                                        </button>
                                                    )}
                                                    {hasPermission('payments.delete') && (
                                                        <button onClick={() => handleDeleteClick(pay.id)} className="btn btn-sm btn-outline-danger">
                                                            <i className="bi bi-trash-fill"></i> Void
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

                    {/* Pagination controls */}
                    {pagination.last_page > 1 && (
                        <nav className="d-flex justify-content-between align-items-center px-2">
                            <span className="text-secondary small">
                                Page <strong>{pagination.current_page}</strong> of <strong>{pagination.last_page}</strong>
                            </span>
                            <ul className="pagination mb-0 gap-1">
                                <li className={`page-item ${pagination.current_page === 1 ? 'disabled' : ''}`}>
                                    <button 
                                        className="page-link bg-transparent text-secondary border-secondary" 
                                        onClick={() => fetchPayments(pagination.current_page - 1)}
                                        disabled={pagination.current_page === 1}
                                        style={{ borderColor: 'var(--border-color) !important' }}
                                    >
                                        Previous
                                    </button>
                                </li>
                                <li className={`page-item ${pagination.current_page === pagination.last_page ? 'disabled' : ''}`}>
                                    <button 
                                        className="page-link bg-transparent text-secondary border-secondary" 
                                        onClick={() => fetchPayments(pagination.current_page + 1)}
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

            {/* ────────── RECORD / EDIT PAYMENT MODAL ────────── */}
            {showFormModal && (
                <div className="modal fade show d-block" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)', zIndex: 1060 }}>
                    <div className="modal-dialog modal-dialog-centered">
                        <div className="modal-content card-premium">
                            <div className="modal-header" style={{ borderColor: 'var(--border-color)' }}>
                                <h5 className="modal-title fw-bold">
                                    <i className="bi bi-credit-card text-warning me-2"></i> 
                                    {isEditing ? 'Edit Payment Record' : 'Record Payment Receipt'}
                                </h5>
                                <button type="button" className="btn btn-sm text-secondary" onClick={() => setShowFormModal(false)}>
                                    <i className="bi bi-x-lg fs-5"></i>
                                </button>
                            </div>
                            <form onSubmit={handleSubmit}>
                                <div className="modal-body">
                                    
                                    {/* Invoice selection (Visible on creation only) */}
                                    {!isEditing ? (
                                        <div className="mb-3">
                                            <label className="form-label text-secondary small">Invoice / Outstanding Bill *</label>
                                            <select 
                                                id="invoice_id" 
                                                className={`form-select ${formErrors.invoice_id ? 'is-invalid' : ''}`} 
                                                value={formData.invoice_id} 
                                                onChange={handleInvoiceChange}
                                            >
                                                <option value="">-- Select Invoice --</option>
                                                {invoices.map(inv => {
                                                    const outstanding = parseFloat(inv.total) - parseFloat(inv.paid_amount);
                                                    return (
                                                        <option key={inv.id} value={inv.id}>
                                                            {inv.invoice_no} - {inv.customer?.name} (Owed: ₹{outstanding.toFixed(2)})
                                                        </option>
                                                    );
                                                })}
                                            </select>
                                            {formErrors.invoice_id && <div className="invalid-feedback">{formErrors.invoice_id}</div>}
                                        </div>
                                    ) : (
                                        <div className="mb-3">
                                            <label className="form-label text-secondary small">Invoice Reference</label>
                                            <input 
                                                type="text" 
                                                className="form-control" 
                                                value={`${selectedPayment?.invoice?.invoice_no} - ${selectedPayment?.invoice?.customer?.name}`} 
                                                disabled 
                                            />
                                        </div>
                                    )}

                                    {/* Amount input */}
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Payment Amount (₹) *</label>
                                        <input 
                                            type="number" 
                                            step="0.01" 
                                            id="amount" 
                                            className={`form-control ${formErrors.amount ? 'is-invalid' : ''}`} 
                                            placeholder="E.g. 1500.00" 
                                            value={formData.amount} 
                                            onChange={handleFormInputChange} 
                                        />
                                        {formErrors.amount && <div className="invalid-feedback">{formErrors.amount}</div>}
                                    </div>

                                    {/* Date and Method */}
                                    <div className="row g-3 mb-3">
                                        <div className="col-6">
                                            <label className="form-label text-secondary small">Payment Date *</label>
                                            <input 
                                                type="date" 
                                                id="payment_date" 
                                                className={`form-control ${formErrors.payment_date ? 'is-invalid' : ''}`} 
                                                value={formData.payment_date} 
                                                onChange={handleFormInputChange} 
                                            />
                                            {formErrors.payment_date && <div className="invalid-feedback">{formErrors.payment_date}</div>}
                                        </div>
                                        <div className="col-6">
                                            <label className="form-label text-secondary small">Payment Mode *</label>
                                            <select 
                                                id="method" 
                                                className={`form-select ${formErrors.method ? 'is-invalid' : ''}`} 
                                                value={formData.method} 
                                                onChange={handleFormInputChange}
                                            >
                                                <option value="cash">Cash</option>
                                                <option value="upi">UPI (GPay/PhonePe/Paytm)</option>
                                                <option value="card">Card Payment</option>
                                                <option value="bank">Bank Transfer</option>
                                                <option value="cheque">Cheque</option>
                                            </select>
                                            {formErrors.method && <div className="invalid-feedback">{formErrors.method}</div>}
                                        </div>
                                    </div>

                                    {/* Reference No */}
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Transaction Reference / Cheque No</label>
                                        <input 
                                            type="text" 
                                            id="reference_no" 
                                            className="form-control" 
                                            placeholder="E.g. UPI Ref, Bank Txn ID, Cheque number" 
                                            value={formData.reference_no} 
                                            onChange={handleFormInputChange} 
                                        />
                                    </div>

                                    {/* Notes */}
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Transaction Notes</label>
                                        <textarea 
                                            id="notes" 
                                            className="form-control" 
                                            rows="3" 
                                            placeholder="Add transaction records or comments..." 
                                            value={formData.notes} 
                                            onChange={handleFormInputChange}
                                        ></textarea>
                                    </div>

                                </div>
                                <div className="modal-footer" style={{ borderColor: 'var(--border-color)' }}>
                                    <button type="button" className="btn btn-outline-secondary" onClick={() => setShowFormModal(false)}>Cancel</button>
                                    <button type="submit" className="btn btn-warning fw-semibold text-dark" disabled={saving}>
                                        {saving ? 'Processing...' : isEditing ? 'Update Receipt' : 'Log Payment'}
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

export default PaymentList;
