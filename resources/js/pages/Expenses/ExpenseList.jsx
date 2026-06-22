import React, { useState, useEffect } from 'react';
import axios from 'axios';
import { useAuth } from '../../context/AuthContext';

const ExpenseList = () => {
    const { user } = useAuth();
    const [expenses, setExpenses] = useState([]);
    const [categories, setCategories] = useState(['Rent', 'Salaries', 'Electricity', 'Internet', 'Office Supplies', 'Advertising', 'Miscellaneous']);
    
    // Filters state
    const [search, setSearch] = useState('');
    const [categoryFilter, setCategoryFilter] = useState('');
    const [startDate, setStartDate] = useState('');
    const [endDate, setEndDate] = useState('');
    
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
    const [selectedExpense, setSelectedExpense] = useState(null);

    // Form inputs state
    const [formData, setFormData] = useState({
        category: 'Miscellaneous',
        custom_category: '',
        amount: '',
        date: new Date().toISOString().split('T')[0],
        description: '',
        receipt_photo: null
    });

    const [formErrors, setFormErrors] = useState({});
    const [saving, setSaving] = useState(false);
    const [filePreview, setFilePreview] = useState(null);

    // Permissions check
    const hasPermission = (permission) => {
        if (!user) return false;
        if (user.role === 'admin' || user.role === 'super_admin') return true;
        return user.permissions?.includes(permission) || false;
    };

    useEffect(() => {
        if (hasPermission('expenses.read')) {
            fetchExpenses(1);
        }
    }, [search, categoryFilter, startDate, endDate]);

    const fetchExpenses = async (page = 1) => {
        try {
            setLoading(true);
            const response = await axios.get('/expenses', {
                params: {
                    page,
                    search,
                    category: categoryFilter,
                    start_date: startDate,
                    end_date: endDate,
                    per_page: 10
                }
            });
            if (response.data.success) {
                setExpenses(response.data.data.data);
                setPagination({
                    current_page: response.data.data.current_page,
                    last_page: response.data.data.last_page,
                    total: response.data.data.total,
                    per_page: response.data.data.per_page
                });
                
                // Extract any custom categories logged to dynamic list
                const loggedCats = response.data.data.data.map(exp => exp.category);
                const uniqueCats = Array.from(new Set([...categories, ...loggedCats]));
                setCategories(uniqueCats);
            }
        } catch (e) {
            setError('Failed to fetch expense ledger.');
        } finally {
            setLoading(false);
        }
    };

    const handleAddClick = () => {
        setIsEditing(false);
        setSelectedExpense(null);
        setFormData({
            category: 'Miscellaneous',
            custom_category: '',
            amount: '',
            date: new Date().toISOString().split('T')[0],
            description: '',
            receipt_photo: null
        });
        setFilePreview(null);
        setFormErrors({});
        setShowFormModal(true);
    };

    const handleEditClick = (expense) => {
        setIsEditing(true);
        setSelectedExpense(expense);
        
        const isStandard = ['Rent', 'Salaries', 'Electricity', 'Internet', 'Office Supplies', 'Advertising', 'Miscellaneous'].includes(expense.category);
        
        setFormData({
            category: isStandard ? expense.category : 'Other',
            custom_category: isStandard ? '' : expense.category,
            amount: expense.amount.toString(),
            date: expense.date.split('T')[0],
            description: expense.description || '',
            receipt_photo: null
        });
        
        setFilePreview(expense.receipt_photo_url || null);
        setFormErrors({});
        setShowFormModal(true);
    };

    const handleFormInputChange = (e) => {
        const { id, value } = e.target;
        setFormData(prev => ({ ...prev, [id]: value }));
    };

    const handleFileChange = (e) => {
        const file = e.target.files[0];
        if (file) {
            setFormData(prev => ({ ...prev, receipt_photo: file }));
            
            // Create preview if it's an image
            if (file.type.startsWith('image/')) {
                const reader = new FileReader();
                reader.onloadend = () => {
                    setFilePreview(reader.result);
                };
                reader.readAsDataURL(file);
            } else {
                setFilePreview(null); // PDF/other files
            }
        }
    };

    const validateForm = () => {
        const errors = {};
        const cat = formData.category === 'Other' ? formData.custom_category.trim() : formData.category;
        if (!cat) errors.category = 'Category is required.';
        if (!formData.amount || isNaN(formData.amount) || parseFloat(formData.amount) <= 0) {
            errors.amount = 'A valid positive amount is required.';
        }
        if (!formData.date) errors.date = 'Date is required.';

        setFormErrors(errors);
        return Object.keys(errors).length === 0;
    };

    const handleSubmit = async (e) => {
        e.preventDefault();
        if (!validateForm()) return;

        setSaving(true);
        try {
            const catSelected = formData.category === 'Other' ? formData.custom_category : formData.category;
            
            const dataPayload = new FormData();
            dataPayload.append('category', catSelected);
            dataPayload.append('amount', formData.amount);
            dataPayload.append('date', formData.date);
            dataPayload.append('description', formData.description || '');
            
            if (formData.receipt_photo instanceof File) {
                dataPayload.append('receipt_photo', formData.receipt_photo);
            }

            if (isEditing) {
                // Laravel Method Spoofing: PUT requests containing files must be POST with _method = PUT
                let response;
                if (formData.receipt_photo instanceof File) {
                    dataPayload.append('_method', 'PUT');
                    response = await axios.post(`/expenses/${selectedExpense.id}`, dataPayload, {
                        headers: { 'Content-Type': 'multipart/form-data' }
                    });
                } else {
                    // Standard PUT JSON is fine when no file is uploaded
                    response = await axios.put(`/expenses/${selectedExpense.id}`, {
                        category: catSelected,
                        amount: formData.amount,
                        date: formData.date,
                        description: formData.description
                    });
                }

                if (response.data.success) {
                    setSuccessMessage('Expense details updated successfully!');
                    setShowFormModal(false);
                    fetchExpenses(pagination.current_page);
                }
            } else {
                const response = await axios.post('/expenses', dataPayload, {
                    headers: { 'Content-Type': 'multipart/form-data' }
                });
                if (response.data.success) {
                    setSuccessMessage('Expense recorded and posted successfully!');
                    setShowFormModal(false);
                    fetchExpenses(1);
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
                setError(err.response?.data?.message || 'Failed to submit expense entry.');
            }
        } finally {
            setSaving(false);
        }
    };

    const handleDeleteClick = async (id) => {
        if (!confirm('Are you sure you want to void this expense? Reversing this action is not possible.')) return;

        try {
            const response = await axios.delete(`/expenses/${id}`);
            if (response.data.success) {
                setSuccessMessage('Expense removed successfully.');
                fetchExpenses(pagination.current_page);
            }
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to delete expense.');
        }
    };

    // Calculate dynamic totals for widgets
    const totalAmount = expenses.reduce((sum, exp) => sum + parseFloat(exp.amount), 0);
    const utilityAmount = expenses.filter(e => ['Electricity', 'Internet', 'Utilities'].includes(e.category)).reduce((sum, e) => sum + parseFloat(e.amount), 0);
    const salaryAmount = expenses.filter(e => e.category === 'Salaries').reduce((sum, e) => sum + parseFloat(e.amount), 0);
    const officeAmount = expenses.filter(e => ['Office Supplies', 'Rent'].includes(e.category)).reduce((sum, e) => sum + parseFloat(e.amount), 0);

    if (!hasPermission('expenses.read')) {
        return (
            <div className="container py-5">
                <div className="card card-premium text-center p-5">
                    <i className="bi bi-shield-slash-fill text-danger mb-3" style={{ fontSize: '48px' }}></i>
                    <h3 className="fw-bold">Access Denied</h3>
                    <p className="text-muted">You do not have permission to view Business Expenses. Contact your administrator.</p>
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
                        <i className="bi bi-receipt text-warning me-2"></i> Expenses Ledger
                    </h3>
                    <small className="text-secondary">Track business operations outflows, log overhead bills, and upload receipt file proofs</small>
                </div>
                {hasPermission('expenses.create') && (
                    <button onClick={handleAddClick} className="btn btn-warning fw-semibold text-dark d-flex align-items-center gap-2">
                        <i className="bi bi-plus-circle"></i> Log Expense
                    </button>
                )}
            </div>

            {/* Metrics cards */}
            <div className="row g-3 mb-4">
                <div className="col-12 col-sm-6 col-md-3">
                    <div className="card card-premium p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span className="text-muted small">Total Outflows</span>
                            <h4 className="fw-bold mt-1 mb-0 text-danger">₹{totalAmount.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</h4>
                        </div>
                        <div className="bg-danger bg-opacity-10 text-danger rounded-circle p-2 fs-4 d-flex align-items-center justify-content-center" style={{ width: '42px', height: '42px' }}>
                            <i className="bi bi-graph-down-arrow"></i>
                        </div>
                    </div>
                </div>
                <div className="col-12 col-sm-6 col-md-3">
                    <div className="card card-premium p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span className="text-muted small">Salaries Paid</span>
                            <h4 className="fw-bold mt-1 mb-0 text-warning">₹{salaryAmount.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</h4>
                        </div>
                        <div className="bg-warning bg-opacity-10 text-warning rounded-circle p-2 fs-4 d-flex align-items-center justify-content-center" style={{ width: '42px', height: '42px' }}>
                            <i className="bi bi-people-fill"></i>
                        </div>
                    </div>
                </div>
                <div className="col-12 col-sm-6 col-md-3">
                    <div className="card card-premium p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span className="text-muted small">Rent & Office Supplies</span>
                            <h4 className="fw-bold mt-1 mb-0 text-info">₹{officeAmount.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</h4>
                        </div>
                        <div className="bg-info bg-opacity-10 text-info rounded-circle p-2 fs-4 d-flex align-items-center justify-content-center" style={{ width: '42px', height: '42px' }}>
                            <i className="bi bi-building"></i>
                        </div>
                    </div>
                </div>
                <div className="col-12 col-sm-6 col-md-3">
                    <div className="card card-premium p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span className="text-muted small">Utilities (Electricity/Net)</span>
                            <h4 className="fw-bold mt-1 mb-0 text-secondary">₹{utilityAmount.toLocaleString('en-IN', { minimumFractionDigits: 2 })}</h4>
                        </div>
                        <div className="bg-secondary bg-opacity-10 text-secondary rounded-circle p-2 fs-4 d-flex align-items-center justify-content-center" style={{ width: '42px', height: '42px' }}>
                            <i className="bi bi-lightning-charge"></i>
                        </div>
                    </div>
                </div>
            </div>

            {/* Alert banner warnings */}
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

            {/* Filters dashboard panel */}
            <div className="card card-premium p-3 mb-4">
                <div className="row g-2 align-items-center">
                    <div className="col-12 col-md-4">
                        <div className="input-group">
                            <span className="input-group-text bg-transparent border-end-0 text-muted" style={{ borderColor: 'var(--border-color)' }}>
                                <i className="bi bi-search"></i>
                            </span>
                            <input 
                                type="text" 
                                className="form-control border-start-0" 
                                placeholder="Search by category or details..." 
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

                    <div className="col-12 col-sm-6 col-md-2.5">
                        <select 
                            className="form-select" 
                            value={categoryFilter} 
                            onChange={(e) => setCategoryFilter(e.target.value)}
                        >
                            <option value="">All Categories</option>
                            {categories.filter(c => c !== 'Other').map(cat => (
                                <option key={cat} value={cat}>{cat}</option>
                            ))}
                        </select>
                    </div>

                    <div className="col-12 col-sm-6 col-md-5.5 d-flex gap-2">
                        <div className="input-group">
                            <span className="input-group-text bg-transparent text-secondary small" style={{ borderColor: 'var(--border-color)' }}>From</span>
                            <input type="date" className="form-control" value={startDate} onChange={(e) => setStartDate(e.target.value)} />
                        </div>
                        <div className="input-group">
                            <span className="input-group-text bg-transparent text-secondary small" style={{ borderColor: 'var(--border-color)' }}>To</span>
                            <input type="date" className="form-control" value={endDate} onChange={(e) => setEndDate(e.target.value)} />
                        </div>
                    </div>
                </div>
            </div>

            {/* Expenses List Table */}
            {loading ? (
                <div className="d-flex align-items-center justify-content-center py-5">
                    <div className="spinner-border text-warning" role="status">
                        <span className="visually-hidden">Loading expenses...</span>
                    </div>
                </div>
            ) : expenses.length === 0 ? (
                <div className="card card-premium text-center p-5">
                    <i className="bi bi-receipt-cutoff text-muted mb-3" style={{ fontSize: '48px' }}></i>
                    <h4>No expenses logged</h4>
                    <p className="text-muted mb-4">You have not recorded any business cash outflows under this tenant scope yet.</p>
                    {hasPermission('expenses.create') && (
                        <button onClick={handleAddClick} className="btn btn-warning fw-semibold text-dark mx-auto d-flex align-items-center gap-2" style={{ width: 'max-content' }}>
                            <i className="bi bi-plus-circle"></i> Log Your First Expense
                        </button>
                    )}
                </div>
            ) : (
                <div>
                    <div className="table-responsive card card-premium p-3 mb-4">
                        <table className="table table-hover align-middle m-0" style={{ color: 'var(--text-primary)' }}>
                            <thead>
                                <tr style={{ borderColor: 'var(--border-color)', color: 'var(--text-secondary)' }}>
                                    <th style={{ fontSize: '0.85rem' }}>Date</th>
                                    <th style={{ fontSize: '0.85rem' }}>Category</th>
                                    <th style={{ fontSize: '0.85rem' }}>Description</th>
                                    <th style={{ fontSize: '0.85rem' }}>Receipt File</th>
                                    <th style={{ fontSize: '0.85rem' }}>Amount</th>
                                    <th style={{ fontSize: '0.85rem' }} className="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {expenses.map(exp => {
                                    const date = new Date(exp.date).toLocaleDateString('en-IN', { day: 'numeric', month: 'short', year: 'numeric' });
                                    
                                    return (
                                        <tr key={exp.id} style={{ borderColor: 'var(--border-color)' }}>
                                            <td>{date}</td>
                                            <td>
                                                <span className="badge bg-secondary bg-opacity-10 text-secondary text-uppercase px-2.5 py-1.5 fw-semibold">
                                                    {exp.category}
                                                </span>
                                            </td>
                                            <td>{exp.description || '-'}</td>
                                            <td>
                                                {exp.receipt_photo_url ? (
                                                    <a href={exp.receipt_photo_url} target="_blank" rel="noreferrer" className="btn btn-sm btn-link text-warning p-0 fw-semibold text-decoration-none">
                                                        <i className="bi bi-paperclip me-1"></i> View Receipt
                                                    </a>
                                                ) : (
                                                    <span className="text-muted small">No File</span>
                                                )}
                                            </td>
                                            <td className="fw-semibold text-danger">₹{parseFloat(exp.amount).toFixed(2)}</td>
                                            <td className="text-end">
                                                <div className="d-flex justify-content-end gap-2">
                                                    {hasPermission('expenses.update') && (
                                                        <button onClick={() => handleEditClick(exp)} className="btn btn-sm btn-outline-secondary" style={{ color: 'var(--text-secondary)', borderColor: 'var(--border-color)' }}>
                                                            <i className="bi bi-pencil-fill"></i> Edit
                                                        </button>
                                                    )}
                                                    {hasPermission('expenses.delete') && (
                                                        <button onClick={() => handleDeleteClick(exp.id)} className="btn btn-sm btn-outline-danger">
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
                                        onClick={() => fetchExpenses(pagination.current_page - 1)}
                                        disabled={pagination.current_page === 1}
                                        style={{ borderColor: 'var(--border-color) !important' }}
                                    >
                                        Previous
                                    </button>
                                </li>
                                <li className={`page-item ${pagination.current_page === pagination.last_page ? 'disabled' : ''}`}>
                                    <button 
                                        className="page-link bg-transparent text-secondary border-secondary" 
                                        onClick={() => fetchExpenses(pagination.current_page + 1)}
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

            {/* ────────── RECORD / EDIT EXPENSE MODAL ────────── */}
            {showFormModal && (
                <div className="modal fade show d-block" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)', zIndex: 1060 }}>
                    <div className="modal-dialog modal-dialog-centered">
                        <div className="modal-content card-premium">
                            <div className="modal-header" style={{ borderColor: 'var(--border-color)' }}>
                                <h5 className="modal-title fw-bold">
                                    <i className="bi bi-receipt text-warning me-2"></i> 
                                    {isEditing ? 'Edit Expense Record' : 'Record Business Expense'}
                                </h5>
                                <button type="button" className="btn btn-sm text-secondary" onClick={() => setShowFormModal(false)}>
                                    <i className="bi bi-x-lg fs-5"></i>
                                </button>
                            </div>
                            <form onSubmit={handleSubmit}>
                                <div className="modal-body" style={{ maxHeight: '480px', overflowY: 'auto' }}>
                                    
                                    {/* Category Select Dropdown */}
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Expense Category *</label>
                                        <select 
                                            id="category" 
                                            className="form-select" 
                                            value={formData.category} 
                                            onChange={handleFormInputChange}
                                        >
                                            <option value="Rent">Rent</option>
                                            <option value="Salaries">Salaries</option>
                                            <option value="Electricity">Electricity</option>
                                            <option value="Internet">Internet</option>
                                            <option value="Office Supplies">Office Supplies</option>
                                            <option value="Advertising">Advertising</option>
                                            <option value="Miscellaneous">Miscellaneous</option>
                                            <option value="Other">-- Other (Type Custom Category...) --</option>
                                        </select>
                                    </div>

                                    {/* Custom Category Input (Visible only if 'Other' is chosen) */}
                                    {formData.category === 'Other' && (
                                        <div className="mb-3">
                                            <label className="form-label text-secondary small">Specify Custom Category *</label>
                                            <input 
                                                type="text" 
                                                id="custom_category" 
                                                className={`form-control ${formErrors.category ? 'is-invalid' : ''}`} 
                                                placeholder="E.g. Travel, Software tools" 
                                                value={formData.custom_category} 
                                                onChange={handleFormInputChange} 
                                            />
                                            {formErrors.category && <div className="invalid-feedback">{formErrors.category}</div>}
                                        </div>
                                    )}

                                    {/* Amount input */}
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Expense Amount (₹) *</label>
                                        <input 
                                            type="number" 
                                            step="0.01" 
                                            id="amount" 
                                            className={`form-control ${formErrors.amount ? 'is-invalid' : ''}`} 
                                            placeholder="E.g. 5000.00" 
                                            value={formData.amount} 
                                            onChange={handleFormInputChange} 
                                        />
                                        {formErrors.amount && <div className="invalid-feedback">{formErrors.amount}</div>}
                                    </div>

                                    {/* Date */}
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Expense Date *</label>
                                        <input 
                                            type="date" 
                                            id="date" 
                                            className={`form-control ${formErrors.date ? 'is-invalid' : ''}`} 
                                            value={formData.date} 
                                            onChange={handleFormInputChange} 
                                        />
                                        {formErrors.date && <div className="invalid-feedback">{formErrors.date}</div>}
                                    </div>

                                    {/* Description */}
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Expense Description / Notes</label>
                                        <textarea 
                                            id="description" 
                                            className="form-control" 
                                            rows="3" 
                                            placeholder="Details of expense (vendor name, receipt notes, etc.)" 
                                            value={formData.description} 
                                            onChange={handleFormInputChange}
                                        ></textarea>
                                    </div>

                                    {/* Receipt upload */}
                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Attach Receipt Copy (Image or PDF, max 2MB)</label>
                                        <input 
                                            type="file" 
                                            className="form-control" 
                                            accept="image/*,.pdf" 
                                            onChange={handleFileChange} 
                                        />
                                    </div>

                                    {/* Receipt Preview */}
                                    {filePreview && (
                                        <div className="mb-3 text-center border rounded p-2" style={{ borderColor: 'var(--border-color)' }}>
                                            <small className="text-secondary d-block mb-1">Receipt Attachment Preview</small>
                                            {filePreview.startsWith('data:image/') || filePreview.startsWith('http') ? (
                                                <img 
                                                    src={filePreview} 
                                                    alt="Receipt Preview" 
                                                    className="img-fluid rounded" 
                                                    style={{ maxHeight: '150px' }} 
                                                />
                                            ) : (
                                                <div className="p-3 bg-secondary bg-opacity-10 text-secondary rounded">
                                                    <i className="bi bi-file-earmark-pdf fs-3"></i>
                                                    <span className="d-block small mt-1">PDF File Attached</span>
                                                </div>
                                            )}
                                        </div>
                                    )}

                                </div>
                                <div className="modal-footer" style={{ borderColor: 'var(--border-color)' }}>
                                    <button type="button" className="btn btn-outline-secondary" onClick={() => setShowFormModal(false)}>Cancel</button>
                                    <button type="submit" className="btn btn-warning fw-semibold text-dark" disabled={saving}>
                                        {saving ? 'Saving...' : isEditing ? 'Update Record' : 'Record Expense'}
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

export default ExpenseList;
