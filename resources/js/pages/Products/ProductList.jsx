import React, { useState, useEffect } from 'react';
import axios from 'axios';
import { useAuth } from '../../context/AuthContext';

const ProductList = () => {
    const { user } = useAuth();
    const [products, setProducts] = useState([]);
    const [categories, setCategories] = useState([]);
    const [selectedCategory, setSelectedCategory] = useState('');
    const [search, setSearch] = useState('');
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
    const [showEditModal, setShowEditModal] = useState(false);
    const [showAdjustModal, setShowAdjustModal] = useState(false);
    const [showViewModal, setShowViewModal] = useState(false);

    const [selectedProduct, setSelectedProduct] = useState(null);
    const [productMovements, setProductMovements] = useState([]);

    // Form inputs state
    const [formData, setFormData] = useState({
        name: '',
        category: '',
        unit: 'pcs',
        purchase_price: '0',
        sale_price: '',
        gst_rate: '18',
        min_stock: '5',
        barcode: '',
        initial_stock: '0'
    });

    const [adjustData, setAdjustData] = useState({
        type: 'in',
        quantity: '',
        date: new Date().toISOString().split('T')[0],
        reference: '',
        notes: ''
    });

    const [formErrors, setFormErrors] = useState({});
    const [saving, setSaving] = useState(false);

    // Permission check helper
    const hasPermission = (permission) => {
        if (!user) return false;
        if (user.role === 'admin' || user.role === 'super_admin') return true;
        return user.permissions?.includes(permission) || false;
    };

    useEffect(() => {
        if (hasPermission('products.read')) {
            fetchProducts(1);
        }
    }, [search, selectedCategory]);

    const fetchProducts = async (page = 1) => {
        try {
            setLoading(true);
            const response = await axios.get('/products', {
                params: {
                    page,
                    search,
                    category: selectedCategory,
                    per_page: 10
                }
            });
            if (response.data.success) {
                setProducts(response.data.data.data);
                setCategories(response.data.categories || []);
                setPagination({
                    current_page: response.data.data.current_page,
                    last_page: response.data.data.last_page,
                    total: response.data.data.total,
                    per_page: response.data.data.per_page
                });
            }
        } catch (e) {
            setError(e.response?.data?.message || 'Failed to fetch inventory catalog.');
        } finally {
            setLoading(false);
        }
    };

    const fetchProductDetails = async (id) => {
        try {
            const response = await axios.get(`/products/${id}`);
            if (response.data.success) {
                setSelectedProduct(response.data.data);
                setProductMovements(response.data.movements || []);
            }
        } catch (e) {
            console.error('Failed to load product movements.', e);
        }
    };

    const handleInputChange = (e) => {
        const { id, value } = e.target;
        setFormData(prev => ({ ...prev, [id]: value }));
    };

    const handleAdjustInputChange = (e) => {
        const { id, value } = e.target;
        setAdjustData(prev => ({ ...prev, [id]: value }));
    };

    const resetForm = () => {
        setFormData({
            name: '',
            category: '',
            unit: 'pcs',
            purchase_price: '0',
            sale_price: '',
            gst_rate: '18',
            min_stock: '5',
            barcode: '',
            initial_stock: '0'
        });
        setFormErrors({});
    };

    const handleAddClick = () => {
        resetForm();
        setShowAddModal(true);
    };

    const handleEditClick = (prod) => {
        setSelectedProduct(prod);
        setFormData({
            name: prod.name,
            category: prod.category || '',
            unit: prod.unit,
            purchase_price: prod.purchase_price.toString(),
            sale_price: prod.sale_price.toString(),
            gst_rate: prod.gst_rate.toString().split('.')[0], // strip trailing decimals
            min_stock: prod.min_stock.toString(),
            barcode: prod.barcode || '',
            initial_stock: '0'
        });
        setFormErrors({});
        setShowEditModal(true);
    };

    const handleAdjustClick = (prod) => {
        setSelectedProduct(prod);
        setAdjustData({
            type: 'in',
            quantity: '',
            date: new Date().toISOString().split('T')[0],
            reference: 'Manual adjustment',
            notes: ''
        });
        setFormErrors({});
        setShowAdjustModal(true);
    };

    const handleViewClick = (prod) => {
        setSelectedProduct(prod);
        setProductMovements([]);
        fetchProductDetails(prod.id);
        setShowViewModal(true);
    };

    const validateForm = (isEdit = false) => {
        const errors = {};
        if (!formData.name.trim()) errors.name = 'Product name is required.';
        if (!formData.unit.trim()) errors.unit = 'Unit type is required.';
        if (isNaN(formData.purchase_price) || parseFloat(formData.purchase_price) < 0) {
            errors.purchase_price = 'Purchase price must be a valid positive number.';
        }
        if (!formData.sale_price || isNaN(formData.sale_price) || parseFloat(formData.sale_price) < 0) {
            errors.sale_price = 'Sale price must be a valid positive number.';
        }
        if (isNaN(formData.min_stock) || parseFloat(formData.min_stock) < 0) {
            errors.min_stock = 'Minimum stock alert must be a valid positive number.';
        }
        if (!isEdit && (isNaN(formData.initial_stock) || parseFloat(formData.initial_stock) < 0)) {
            errors.initial_stock = 'Initial stock must be a valid positive number.';
        }
        setFormErrors(errors);
        return Object.keys(errors).length === 0;
    };

    const validateAdjustment = () => {
        const errors = {};
        if (!adjustData.quantity || isNaN(adjustData.quantity) || parseFloat(adjustData.quantity) <= 0) {
            errors.quantity = 'Quantity must be a valid positive number.';
        }
        if (!adjustData.date) {
            errors.date = 'Date is required.';
        }
        setFormErrors(errors);
        return Object.keys(errors).length === 0;
    };

    const handleSubmitAdd = async (e) => {
        e.preventDefault();
        if (!validateForm(false)) return;

        setSaving(true);
        try {
            const response = await axios.post('/products', formData);
            if (response.data.success) {
                setSuccessMessage('Product registered in inventory catalog successfully!');
                setShowAddModal(false);
                fetchProducts(1);
            }
        } catch (err) {
            if (err.response?.data?.errors) {
                const errors = {};
                Object.keys(err.response.data.errors).forEach(key => {
                    errors[key] = err.response.data.errors[key][0];
                });
                setFormErrors(errors);
            } else {
                setError(err.response?.data?.message || 'Failed to add product.');
            }
        } finally {
            setSaving(false);
        }
    };

    const handleSubmitEdit = async (e) => {
        e.preventDefault();
        if (!validateForm(true)) return;

        setSaving(true);
        try {
            const response = await axios.put(`/products/${selectedProduct.id}`, formData);
            if (response.data.success) {
                setSuccessMessage('Product details updated successfully!');
                setShowEditModal(false);
                fetchProducts(pagination.current_page);
            }
        } catch (err) {
            if (err.response?.data?.errors) {
                const errors = {};
                Object.keys(err.response.data.errors).forEach(key => {
                    errors[key] = err.response.data.errors[key][0];
                });
                setFormErrors(errors);
            } else {
                setError(err.response?.data?.message || 'Failed to update product details.');
            }
        } finally {
            setSaving(false);
        }
    };

    const handleSubmitAdjustment = async (e) => {
        e.preventDefault();
        if (!validateAdjustment()) return;

        setSaving(true);
        try {
            const response = await axios.post(`/products/${selectedProduct.id}/adjust-stock`, adjustData);
            if (response.data.success) {
                setSuccessMessage('Inventory stock level adjusted successfully.');
                setShowAdjustModal(false);
                fetchProducts(pagination.current_page);
            }
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to adjust product stock.');
        } finally {
            setSaving(false);
        }
    };

    const handleDeleteClick = async (id) => {
        if (!confirm('Are you sure you want to delete this product? All stock movement audit logs will be permanently deleted.')) return;

        try {
            const response = await axios.delete(`/products/${id}`);
            if (response.data.success) {
                setSuccessMessage('Product deleted from inventory catalog.');
                fetchProducts(pagination.current_page);
            }
        } catch (err) {
            setError(err.response?.data?.message || 'Failed to delete product.');
        }
    };

    // Calculate Summary Metrics
    const totalItems = pagination.total;
    const outOfStockItems = products.filter(p => parseFloat(p.stock_quantity) <= 0).length;
    const lowStockItems = products.filter(p => parseFloat(p.stock_quantity) > 0 && parseFloat(p.stock_quantity) <= parseFloat(p.min_stock)).length;

    // Render Access Denied if user lacks permission
    if (!hasPermission('products.read')) {
        return (
            <div className="container py-5">
                <div className="card card-premium text-center p-5">
                    <i className="bi bi-shield-slash-fill text-danger mb-3" style={{ fontSize: '48px' }}></i>
                    <h3 className="fw-bold">Access Denied</h3>
                    <p className="text-muted">You do not have permission to view the Inventory Stock Catalog. Contact your administrator.</p>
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
                        <i className="bi bi-box-seam text-warning me-2"></i> Products & Inventory
                    </h3>
                    <small className="text-secondary">Monitor stock levels, GST tax compliance, purchase/sale valuations, and log audit adjustments</small>
                </div>
                {hasPermission('products.create') && (
                    <button onClick={handleAddClick} className="btn btn-warning fw-semibold text-dark d-flex align-items-center gap-2">
                        <i className="bi bi-plus-circle-fill"></i> Add Product
                    </button>
                )}
            </div>

            {/* Summary counters */}
            <div className="row g-3 mb-4">
                <div className="col-12 col-sm-4">
                    <div className="card card-premium p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span className="text-muted small">Total Catalog Items</span>
                            <h4 className="fw-bold mt-1 mb-0">{totalItems}</h4>
                        </div>
                        <div className="bg-warning bg-opacity-10 text-warning rounded-circle p-2 fs-4 d-flex align-items-center justify-content-center" style={{ width: '42px', height: '42px' }}>
                            <i className="bi bi-grid-fill"></i>
                        </div>
                    </div>
                </div>
                <div className="col-12 col-sm-4">
                    <div className="card card-premium p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span className="text-muted small">Out of Stock</span>
                            <h4 className={`fw-bold mt-1 mb-0 ${outOfStockItems > 0 ? 'text-danger' : ''}`}>{outOfStockItems}</h4>
                        </div>
                        <div className={`rounded-circle p-2 fs-4 d-flex align-items-center justify-content-center ${outOfStockItems > 0 ? 'bg-danger bg-opacity-10 text-danger' : 'bg-secondary bg-opacity-10 text-secondary'}`} style={{ width: '42px', height: '42px' }}>
                            <i className="bi bi-exclamation-octagon-fill"></i>
                        </div>
                    </div>
                </div>
                <div className="col-12 col-sm-4">
                    <div className="card card-premium p-3 d-flex flex-row align-items-center justify-content-between">
                        <div>
                            <span className="text-muted small">Low Stock Warning</span>
                            <h4 className={`fw-bold mt-1 mb-0 ${lowStockItems > 0 ? 'text-warning' : ''}`}>{lowStockItems}</h4>
                        </div>
                        <div className={`rounded-circle p-2 fs-4 d-flex align-items-center justify-content-center ${lowStockItems > 0 ? 'bg-warning bg-opacity-10 text-warning' : 'bg-secondary bg-opacity-10 text-secondary'}`} style={{ width: '42px', height: '42px' }}>
                            <i className="bi bi-alert-triangle-fill"></i>
                        </div>
                    </div>
                </div>
            </div>

            {/* Alerts */}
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

            {/* Filters bar */}
            <div className="card card-premium p-3 mb-4">
                <div className="row g-2 align-items-center">
                    <div className="col-12 col-md-5">
                        <div className="input-group">
                            <span className="input-group-text bg-transparent border-end-0 text-muted" style={{ borderColor: 'var(--border-color)' }}>
                                <i className="bi bi-search"></i>
                            </span>
                            <input 
                                type="text" 
                                className="form-control border-start-0" 
                                placeholder="Search by product name or barcode..." 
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
                            value={selectedCategory} 
                            onChange={(e) => setSelectedCategory(e.target.value)}
                        >
                            <option value="">All Categories</option>
                            {categories.map((cat, idx) => (
                                <option key={idx} value={cat}>{cat}</option>
                            ))}
                        </select>
                    </div>
                </div>
            </div>

            {/* Catalog Table */}
            {loading ? (
                <div className="d-flex align-items-center justify-content-center py-5">
                    <div className="spinner-border text-warning" role="status">
                        <span className="visually-hidden">Loading stock...</span>
                    </div>
                </div>
            ) : products.length === 0 ? (
                <div className="card card-premium text-center p-5">
                    <i className="bi bi-box text-muted mb-3" style={{ fontSize: '48px' }}></i>
                    <h4>No products found</h4>
                    <p className="text-muted mb-4">No records match your query or you haven't populated the catalog yet.</p>
                    {hasPermission('products.create') && (
                        <button onClick={handleAddClick} className="btn btn-warning fw-semibold text-dark mx-auto d-flex align-items-center gap-2" style={{ width: 'max-content' }}>
                            <i className="bi bi-plus-circle-fill"></i> Add First Product
                        </button>
                    )}
                </div>
            ) : (
                <>
                    <div className="table-responsive card card-premium p-3 mb-4">
                        <table className="table table-hover align-middle m-0" style={{ color: 'var(--text-primary)' }}>
                            <thead>
                                <tr style={{ borderColor: 'var(--border-color)', color: 'var(--text-secondary)' }}>
                                    <th style={{ fontSize: '0.85rem' }}>Product Name</th>
                                    <th style={{ fontSize: '0.85rem' }}>Category</th>
                                    <th style={{ fontSize: '0.85rem' }}>Barcode / SKU</th>
                                    <th style={{ fontSize: '0.85rem' }}>Purchase Price</th>
                                    <th style={{ fontSize: '0.85rem' }}>Sale Price</th>
                                    <th style={{ fontSize: '0.85rem' }}>GST %</th>
                                    <th style={{ fontSize: '0.85rem' }}>Stock Level</th>
                                    <th style={{ fontSize: '0.85rem' }} className="text-end">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                {products.map(prod => {
                                    const qty = parseFloat(prod.stock_quantity);
                                    const min = parseFloat(prod.min_stock);
                                    
                                    let stockBadgeClass = 'bg-success bg-opacity-10 text-success border border-success border-opacity-10';
                                    let stockLabel = `${qty} ${prod.unit}`;
                                    
                                    if (qty <= 0) {
                                        stockBadgeClass = 'bg-danger bg-opacity-10 text-danger border border-danger border-opacity-10';
                                        stockLabel = 'Out of Stock';
                                    } else if (qty <= min) {
                                        stockBadgeClass = 'bg-warning bg-opacity-10 text-warning border border-warning border-opacity-10';
                                        stockLabel = `Low Stock (${qty} ${prod.unit})`;
                                    }

                                    return (
                                        <tr key={prod.id} style={{ borderColor: 'var(--border-color)' }}>
                                            <td>
                                                <strong className="text-white" style={{ color: 'var(--text-primary) !important' }}>{prod.name}</strong>
                                            </td>
                                            <td>
                                                <span className="badge bg-secondary bg-opacity-20 text-secondary text-capitalize" style={{ fontSize: '0.78rem' }}>
                                                    {prod.category || 'General'}
                                                </span>
                                            </td>
                                            <td className="text-muted font-monospace">{prod.barcode || '-'}</td>
                                            <td>₹{parseFloat(prod.purchase_price).toFixed(2)}</td>
                                            <td className="fw-semibold">₹{parseFloat(prod.sale_price).toFixed(2)}</td>
                                            <td className="text-secondary font-monospace">{prod.gst_rate.split('.')[0]}%</td>
                                            <td>
                                                <span className={`badge px-2.5 py-1.5 fw-semibold ${stockBadgeClass}`}>
                                                    {stockLabel}
                                                </span>
                                            </td>
                                            <td className="text-end">
                                                <div className="d-flex justify-content-end gap-2">
                                                    <button onClick={() => handleViewClick(prod)} className="btn btn-sm btn-outline-secondary" style={{ color: 'var(--text-secondary)', borderColor: 'var(--border-color)' }}>
                                                        <i className="bi bi-eye"></i> View
                                                    </button>
                                                    {hasPermission('products.update') && (
                                                        <>
                                                            <button onClick={() => handleAdjustClick(prod)} className="btn btn-sm btn-outline-warning d-flex align-items-center gap-1">
                                                                <i className="bi bi-arrow-left-right"></i> Adjust Stock
                                                            </button>
                                                            <button onClick={() => handleEditClick(prod)} className="btn btn-sm btn-outline-secondary" style={{ color: 'var(--text-secondary)', borderColor: 'var(--border-color)' }}>
                                                                <i className="bi bi-pencil-square"></i>
                                                            </button>
                                                        </>
                                                    )}
                                                    {hasPermission('products.delete') && (
                                                        <button onClick={() => handleDeleteClick(prod.id)} className="btn btn-sm btn-outline-danger">
                                                            <i className="bi bi-trash3-fill"></i>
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
                                        onClick={() => fetchProducts(pagination.current_page - 1)}
                                        disabled={pagination.current_page === 1}
                                        style={{ borderColor: 'var(--border-color) !important' }}
                                    >
                                        Previous
                                    </button>
                                </li>
                                <li className={`page-item ${pagination.current_page === pagination.last_page ? 'disabled' : ''}`}>
                                    <button 
                                        className="page-link bg-transparent text-secondary border-secondary" 
                                        onClick={() => fetchProducts(pagination.current_page + 1)}
                                        disabled={pagination.current_page === pagination.last_page}
                                        style={{ borderColor: 'var(--border-color) !important' }}
                                    >
                                        Next
                                    </button>
                                </li>
                            </ul>
                        </nav>
                    )}
                </>
            )}

            {/* ────────── ADD PRODUCT MODAL ────────── */}
            {showAddModal && (
                <div className="modal fade show d-block" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)', zIndex: 1060 }}>
                    <div className="modal-dialog modal-dialog-centered modal-lg">
                        <div className="modal-content card-premium">
                            <div className="modal-header" style={{ borderColor: 'var(--border-color)' }}>
                                <h5 className="modal-title fw-bold"><i className="bi bi-plus-circle-fill text-warning me-2"></i> Register Product</h5>
                                <button type="button" className="btn btn-sm text-secondary" onClick={() => setShowAddModal(false)}>
                                    <i className="bi bi-x-lg fs-5"></i>
                                </button>
                            </div>
                            <form onSubmit={handleSubmitAdd}>
                                <div className="modal-body" style={{ maxHeight: '450px', overflowY: 'auto' }}>
                                    <div className="row g-3">
                                        <div className="col-md-6">
                                            <label className="form-label text-secondary small">Product Name *</label>
                                            <input type="text" id="name" className={`form-control ${formErrors.name ? 'is-invalid' : ''}`} placeholder="E.g. Ponni Rice" value={formData.name} onChange={handleInputChange} />
                                            {formErrors.name && <div className="invalid-feedback">{formErrors.name}</div>}
                                        </div>
                                        <div className="col-md-6">
                                            <label className="form-label text-secondary small">Category</label>
                                            <input type="text" id="category" className="form-control" placeholder="E.g. Grocery" value={formData.category} onChange={handleInputChange} list="category-datalist" />
                                            <datalist id="category-datalist">
                                                {categories.map((c, i) => <option key={i} value={c} />)}
                                            </datalist>
                                        </div>
                                        <div className="col-md-4">
                                            <label className="form-label text-secondary small">Measurement Unit *</label>
                                            <select id="unit" className="form-select" value={formData.unit} onChange={handleInputChange}>
                                                <option value="pcs">pcs (Pieces)</option>
                                                <option value="kg">kg (Kilograms)</option>
                                                <option value="gm">gm (Grams)</option>
                                                <option value="litre">litre (Litres)</option>
                                                <option value="box">box (Boxes)</option>
                                                <option value="meter">meter (Meters)</option>
                                            </select>
                                        </div>
                                        <div className="col-md-4">
                                            <label className="form-label text-secondary small">GST Tax Rate (%) *</label>
                                            <select id="gst_rate" className="form-select" value={formData.gst_rate} onChange={handleInputChange}>
                                                <option value="0">0% Exempt</option>
                                                <option value="5">5% SGST + CGST</option>
                                                <option value="12">12% standard GST</option>
                                                <option value="18">18% standard GST</option>
                                                <option value="28">28% luxury tax</option>
                                            </select>
                                        </div>
                                        <div className="col-md-4">
                                            <label className="form-label text-secondary small">Barcode / SKU</label>
                                            <input type="text" id="barcode" className={`form-control ${formErrors.barcode ? 'is-invalid' : ''}`} placeholder="E.g. 8901030751912" value={formData.barcode} onChange={handleInputChange} />
                                            {formErrors.barcode && <div className="invalid-feedback">{formErrors.barcode}</div>}
                                        </div>
                                        <div className="col-md-6">
                                            <label className="form-label text-secondary small">Purchase Cost Price (₹) *</label>
                                            <input type="number" step="0.01" id="purchase_price" className={`form-control ${formErrors.purchase_price ? 'is-invalid' : ''}`} value={formData.purchase_price} onChange={handleInputChange} />
                                            {formErrors.purchase_price && <div className="invalid-feedback">{formErrors.purchase_price}</div>}
                                        </div>
                                        <div className="col-md-6">
                                            <label className="form-label text-secondary small">Selling Retail Price (₹) *</label>
                                            <input type="number" step="0.01" id="sale_price" className={`form-control ${formErrors.sale_price ? 'is-invalid' : ''}`} value={formData.sale_price} onChange={handleInputChange} />
                                            {formErrors.sale_price && <div className="invalid-feedback">{formErrors.sale_price}</div>}
                                        </div>
                                        <div className="col-md-6">
                                            <label className="form-label text-secondary small">Initial Stock Quantity</label>
                                            <input type="number" step="0.001" id="initial_stock" className={`form-control ${formErrors.initial_stock ? 'is-invalid' : ''}`} value={formData.initial_stock} onChange={handleInputChange} />
                                            {formErrors.initial_stock && <div className="invalid-feedback">{formErrors.initial_stock}</div>}
                                        </div>
                                        <div className="col-md-6">
                                            <label className="form-label text-secondary small">Low Stock Warning Threshold *</label>
                                            <input type="number" step="0.001" id="min_stock" className={`form-control ${formErrors.min_stock ? 'is-invalid' : ''}`} value={formData.min_stock} onChange={handleInputChange} />
                                            {formErrors.min_stock && <div className="invalid-feedback">{formErrors.min_stock}</div>}
                                        </div>
                                    </div>
                                </div>
                                <div className="modal-footer" style={{ borderColor: 'var(--border-color)' }}>
                                    <button type="button" className="btn btn-outline-secondary" onClick={() => setShowAddModal(false)}>Cancel</button>
                                    <button type="submit" className="btn btn-warning fw-semibold text-dark" disabled={saving}>
                                        {saving ? 'Creating...' : 'Register Item'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            )}

            {/* ────────── EDIT PRODUCT MODAL ────────── */}
            {showEditModal && (
                <div className="modal fade show d-block" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)', zIndex: 1060 }}>
                    <div className="modal-dialog modal-dialog-centered modal-lg">
                        <div className="modal-content card-premium">
                            <div className="modal-header" style={{ borderColor: 'var(--border-color)' }}>
                                <h5 className="modal-title fw-bold"><i className="bi bi-pencil-square text-warning me-2"></i> Edit Product details</h5>
                                <button type="button" className="btn btn-sm text-secondary" onClick={() => setShowEditModal(false)}>
                                    <i className="bi bi-x-lg fs-5"></i>
                                </button>
                            </div>
                            <form onSubmit={handleSubmitEdit}>
                                <div className="modal-body" style={{ maxHeight: '450px', overflowY: 'auto' }}>
                                    <div className="row g-3">
                                        <div className="col-md-6">
                                            <label className="form-label text-secondary small">Product Name *</label>
                                            <input type="text" id="name" className={`form-control ${formErrors.name ? 'is-invalid' : ''}`} value={formData.name} onChange={handleInputChange} />
                                            {formErrors.name && <div className="invalid-feedback">{formErrors.name}</div>}
                                        </div>
                                        <div className="col-md-6">
                                            <label className="form-label text-secondary small">Category</label>
                                            <input type="text" id="category" className="form-control" value={formData.category} onChange={handleInputChange} list="category-datalist" />
                                        </div>
                                        <div className="col-md-4">
                                            <label className="form-label text-secondary small">Measurement Unit *</label>
                                            <select id="unit" className="form-select" value={formData.unit} onChange={handleInputChange}>
                                                <option value="pcs">pcs</option>
                                                <option value="kg">kg</option>
                                                <option value="gm">gm</option>
                                                <option value="litre">litre</option>
                                                <option value="box">box</option>
                                                <option value="meter">meter</option>
                                            </select>
                                        </div>
                                        <div className="col-md-4">
                                            <label className="form-label text-secondary small">GST Tax Rate (%) *</label>
                                            <select id="gst_rate" className="form-select" value={formData.gst_rate} onChange={handleInputChange}>
                                                <option value="0">0%</option>
                                                <option value="5">5%</option>
                                                <option value="12">12%</option>
                                                <option value="18">18%</option>
                                                <option value="28">28%</option>
                                            </select>
                                        </div>
                                        <div className="col-md-4">
                                            <label className="form-label text-secondary small">Barcode / SKU</label>
                                            <input type="text" id="barcode" className={`form-control ${formErrors.barcode ? 'is-invalid' : ''}`} value={formData.barcode} onChange={handleInputChange} />
                                            {formErrors.barcode && <div className="invalid-feedback">{formErrors.barcode}</div>}
                                        </div>
                                        <div className="col-md-6">
                                            <label className="form-label text-secondary small">Purchase Cost Price (₹) *</label>
                                            <input type="number" step="0.01" id="purchase_price" className={`form-control ${formErrors.purchase_price ? 'is-invalid' : ''}`} value={formData.purchase_price} onChange={handleInputChange} />
                                            {formErrors.purchase_price && <div className="invalid-feedback">{formErrors.purchase_price}</div>}
                                        </div>
                                        <div className="col-md-6">
                                            <label className="form-label text-secondary small">Selling Retail Price (₹) *</label>
                                            <input type="number" step="0.01" id="sale_price" className={`form-control ${formErrors.sale_price ? 'is-invalid' : ''}`} value={formData.sale_price} onChange={handleInputChange} />
                                            {formErrors.sale_price && <div className="invalid-feedback">{formErrors.sale_price}</div>}
                                        </div>
                                        <div className="col-md-6">
                                            <label className="form-label text-secondary small">Low Stock Warning Threshold *</label>
                                            <input type="number" step="0.001" id="min_stock" className={`form-control ${formErrors.min_stock ? 'is-invalid' : ''}`} value={formData.min_stock} onChange={handleInputChange} />
                                            {formErrors.min_stock && <div className="invalid-feedback">{formErrors.min_stock}</div>}
                                        </div>
                                    </div>
                                </div>
                                <div className="modal-footer" style={{ borderColor: 'var(--border-color)' }}>
                                    <button type="button" className="btn btn-outline-secondary" onClick={() => setShowEditModal(false)}>Cancel</button>
                                    <button type="submit" className="btn btn-warning fw-semibold text-dark" disabled={saving}>
                                        {saving ? 'Saving...' : 'Save Changes'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            )}

            {/* ────────── ADJUST STOCK MODAL ────────── */}
            {showAdjustModal && selectedProduct && (
                <div className="modal fade show d-block" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)', zIndex: 1060 }}>
                    <div className="modal-dialog modal-dialog-centered">
                        <div className="modal-content card-premium">
                            <div className="modal-header" style={{ borderColor: 'var(--border-color)' }}>
                                <h5 className="modal-title fw-bold"><i className="bi bi-arrow-left-right text-warning me-2"></i> Inventory Adjustment</h5>
                                <button type="button" className="btn btn-sm text-secondary" onClick={() => setShowAdjustModal(false)}>
                                    <i className="bi bi-x-lg fs-5"></i>
                                </button>
                            </div>
                            <form onSubmit={handleSubmitAdjustment}>
                                <div className="modal-body">
                                    <div className="p-3 rounded mb-3" style={{ backgroundColor: 'rgba(255,255,255,0.02)', border: '1px solid var(--border-color)' }}>
                                        <div className="d-flex justify-content-between mb-1.5">
                                            <span className="text-secondary small">Product Name</span>
                                            <span className="text-white fw-bold">{selectedProduct.name}</span>
                                        </div>
                                        <div className="d-flex justify-content-between">
                                            <span className="text-secondary small">Current Stock Level</span>
                                            <span className="badge bg-warning bg-opacity-10 text-warning">{selectedProduct.stock_quantity} {selectedProduct.unit}</span>
                                        </div>
                                    </div>

                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Adjustment Type *</label>
                                        <select id="type" className="form-select" value={adjustData.type} onChange={handleAdjustInputChange}>
                                            <option value="in">Add Stock (Stock Inflow)</option>
                                            <option value="out">Reduce Stock (Stock Outflow / Scrap)</option>
                                            <option value="adjustment">Manual Overwrite (Target Physical Audit Count)</option>
                                        </select>
                                    </div>

                                    <div className="row g-2 mb-3">
                                        <div className="col-md-6">
                                            <label className="form-label text-secondary small">Quantity *</label>
                                            <input type="number" step="0.001" id="quantity" className={`form-control ${formErrors.quantity ? 'is-invalid' : ''}`} placeholder="E.g. 15" value={adjustData.quantity} onChange={handleAdjustInputChange} />
                                            {formErrors.quantity && <div className="invalid-feedback">{formErrors.quantity}</div>}
                                        </div>
                                        <div className="col-md-6">
                                            <label className="form-label text-secondary small">Adjustment Date *</label>
                                            <input type="date" id="date" className={`form-control ${formErrors.date ? 'is-invalid' : ''}`} value={adjustData.date} onChange={handleAdjustInputChange} />
                                            {formErrors.date && <div className="invalid-feedback">{formErrors.date}</div>}
                                        </div>
                                    </div>

                                    <div className="mb-3">
                                        <label className="form-label text-secondary small">Reference Document / Memo</label>
                                        <input type="text" id="reference" className="form-control" placeholder="E.g. Purchase Invoice PI-992" value={adjustData.reference} onChange={handleAdjustInputChange} />
                                    </div>

                                    <div>
                                        <label className="form-label text-secondary small">Adjustment Reason / Notes</label>
                                        <textarea id="notes" className="form-control" rows="2" placeholder="Describe the reason for physical stock correction..." value={adjustData.notes} onChange={handleAdjustInputChange}></textarea>
                                    </div>
                                </div>
                                <div className="modal-footer" style={{ borderColor: 'var(--border-color)' }}>
                                    <button type="button" className="btn btn-outline-secondary" onClick={() => setShowAdjustModal(false)}>Cancel</button>
                                    <button type="submit" className="btn btn-warning fw-semibold text-dark" disabled={saving}>
                                        {saving ? 'Processing...' : 'Apply Stock Correction'}
                                    </button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
            )}

            {/* ────────── PRODUCT DETAILS DRAWER / VIEW MODAL ────────── */}
            {showViewModal && selectedProduct && (
                <div className="modal fade show d-block" tabIndex="-1" style={{ backgroundColor: 'rgba(0,0,0,0.6)', backdropFilter: 'blur(4px)', zIndex: 1060 }}>
                    <div className="modal-dialog modal-dialog-centered modal-lg">
                        <div className="modal-content card-premium">
                            <div className="modal-header border-0 pb-0">
                                <h5 className="modal-title fw-bold">Inventory Product Sheet</h5>
                                <button type="button" className="btn btn-sm text-secondary" onClick={() => setShowViewModal(false)}>
                                    <i className="bi bi-x-lg fs-5"></i>
                                </button>
                            </div>
                            <div className="modal-body">
                                <div className="row g-4">
                                    {/* General details */}
                                    <div className="col-md-5 border-end" style={{ borderColor: 'var(--border-color) !important' }}>
                                        <h4 className="fw-bold mb-1 text-white">{selectedProduct.name}</h4>
                                        <span className="badge bg-secondary bg-opacity-20 text-warning mb-4">SKU: #PROD-{selectedProduct.id}</span>
                                        
                                        <div className="d-flex flex-column gap-3">
                                            <div>
                                                <small className="text-secondary d-block">Category</small>
                                                <span className="text-white text-capitalize">{selectedProduct.category || 'General'}</span>
                                            </div>
                                            <div>
                                                <small className="text-secondary d-block">Barcode / UPC</small>
                                                <span className="text-white font-monospace">{selectedProduct.barcode || 'None Registered'}</span>
                                            </div>
                                            <div>
                                                <small className="text-secondary d-block">Tax Rates</small>
                                                <span className="text-white">{parseFloat(selectedProduct.gst_rate).toFixed(0)}% GST compliant</span>
                                            </div>
                                            <hr style={{ borderColor: 'var(--border-color)' }} className="my-1" />
                                            <div>
                                                <small className="text-secondary d-block">Cost Purchase Price</small>
                                                <span className="text-white fw-bold">₹{parseFloat(selectedProduct.purchase_price).toFixed(2)}</span>
                                            </div>
                                            <div>
                                                <small className="text-secondary d-block">Retail Selling Price</small>
                                                <span className="text-warning fw-bold fs-5">₹{parseFloat(selectedProduct.sale_price).toFixed(2)}</span>
                                            </div>
                                            <div>
                                                <small className="text-secondary d-block">Current Stock Count</small>
                                                <span className="badge bg-success bg-opacity-10 text-success fw-bold px-2 py-1 fs-6 mt-1">
                                                    {selectedProduct.stock_quantity} {selectedProduct.unit}
                                                </span>
                                            </div>
                                        </div>
                                    </div>

                                    {/* Stock Movements Timeline */}
                                    <div className="col-md-7">
                                        <h6 className="fw-bold text-white mb-3">Inventory Audit Ledger (Timeline)</h6>
                                        {productMovements.length === 0 ? (
                                            <div className="p-4 text-center rounded border border-dashed border-secondary text-muted" style={{ borderColor: 'var(--border-color) !important' }}>
                                                No stock movements logged for this product.
                                            </div>
                                        ) : (
                                            <div className="timeline-container" style={{ maxHeight: '320px', overflowY: 'auto', paddingRight: '4px' }}>
                                                {productMovements.map((move) => {
                                                    const qty = parseFloat(move.quantity);
                                                    const dateStr = new Date(move.date).toLocaleDateString('en-IN', {
                                                        day: 'numeric', month: 'short', year: 'numeric'
                                                    });

                                                    let badgeBg = 'bg-success bg-opacity-15 text-success';
                                                    let typeLabel = 'Stock In';
                                                    let prefix = '+';

                                                    if (move.type === 'out') {
                                                        badgeBg = 'bg-danger bg-opacity-15 text-danger';
                                                        typeLabel = 'Stock Out';
                                                        prefix = '-';
                                                    } else if (move.type === 'adjustment') {
                                                        badgeBg = 'bg-warning bg-opacity-15 text-warning';
                                                        typeLabel = 'Audit Corr';
                                                        prefix = qty >= 0 ? '+' : '';
                                                    }

                                                    return (
                                                        <div key={move.id} className="pb-3 mb-3 border-bottom" style={{ borderColor: 'var(--border-color)' }}>
                                                            <div className="d-flex justify-content-between align-items-center mb-1">
                                                                <span className={`badge ${badgeBg}`} style={{ fontSize: '0.7rem' }}>{typeLabel}</span>
                                                                <span className="text-muted" style={{ fontSize: '0.75rem' }}>{dateStr}</span>
                                                            </div>
                                                            <div className="d-flex justify-content-between mt-1">
                                                                <span className="text-white text-sm" style={{ fontSize: '0.85rem' }}>
                                                                    {move.reference || 'Manual Change'}
                                                                </span>
                                                                <span className={`fw-bold ${qty >= 0 ? 'text-success' : 'text-danger'}`} style={{ fontSize: '0.9rem' }}>
                                                                    {prefix}{qty} {selectedProduct.unit}
                                                                </span>
                                                            </div>
                                                            {move.notes && (
                                                                <p className="text-secondary mb-0 mt-1 small" style={{ fontSize: '0.78rem' }}>
                                                                    {move.notes}
                                                                </p>
                                                            )}
                                                        </div>
                                                    );
                                                })}
                                            </div>
                                        )}
                                    </div>
                                </div>
                            </div>
                            <div className="modal-footer border-0">
                                <button type="button" className="btn btn-warning w-100 fw-semibold text-dark" onClick={() => setShowViewModal(false)}>
                                    Close Sheet
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            )}

        </div>
    );
};

export default ProductList;
