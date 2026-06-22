import React, { createContext, useState, useEffect, useContext } from 'react';
import axios from 'axios';

const AuthContext = createContext(null);

export const AuthProvider = ({ children }) => {
    const [user, setUser] = useState(null);
    const [token, setToken] = useState(localStorage.getItem('kbizz_token') || null);
    const [loading, setLoading] = useState(true);

    // Set axios auth header helper
    const setAuthHeader = (authToken) => {
        if (authToken) {
            axios.defaults.headers.common['Authorization'] = `Bearer ${authToken}`;
        } else {
            delete axios.defaults.headers.common['Authorization'];
        }
    };

    // Configure initial axios settings
    useEffect(() => {
        // Base API configuration
        axios.defaults.baseURL = '/api';
        axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

        if (token) {
            setAuthHeader(token);
            // Fetch current user to verify token validity
            axios.get('/auth/me')
                .then(response => {
                    if (response.data.success) {
                        setUser(response.data.user);
                    } else {
                        handleAuthFailure();
                    }
                })
                .catch(() => {
                    handleAuthFailure();
                })
                .finally(() => {
                    setLoading(false);
                });
        } else {
            setLoading(false);
        }
    }, [token]);

    const handleAuthFailure = () => {
        localStorage.removeItem('kbizz_token');
        setUser(null);
        setToken(null);
        setAuthHeader(null);
    };

    // Login function
    const login = async (email, password) => {
        try {
            const response = await axios.post('/auth/login', { email, password });
            if (response.data.success) {
                const newToken = response.data.token;
                const newUser = response.data.user;
                
                localStorage.setItem('kbizz_token', newToken);
                setToken(newToken);
                setUser(newUser);
                setAuthHeader(newToken);
                return { success: true };
            }
            return { success: false, message: response.data.message || 'Login failed.' };
        } catch (error) {
            return { 
                success: false, 
                message: error.response?.data?.message || 'Invalid email or password.',
                errors: error.response?.data?.errors || null
            };
        }
    };

    // Register function (creates company + admin user)
    const register = async (formData) => {
        try {
            const response = await axios.post('/auth/register', formData);
            if (response.data.success) {
                const newToken = response.data.token;
                const newUser = response.data.user;
                
                localStorage.setItem('kbizz_token', newToken);
                setToken(newToken);
                setUser(newUser);
                setAuthHeader(newToken);
                return { success: true, message: response.data.message };
            }
            return { success: false, message: response.data.message || 'Registration failed.' };
        } catch (error) {
            return {
                success: false,
                message: error.response?.data?.message || 'Registration failed.',
                errors: error.response?.data?.errors || null
            };
        }
    };

    // Logout function
    const logout = async () => {
        try {
            await axios.post('/auth/logout');
        } catch (e) {
            // Proceed to clear state regardless of API failure
        } finally {
            handleAuthFailure();
        }
    };

    return (
        <AuthContext.Provider value={{ user, token, loading, login, register, logout }}>
            {children}
        </AuthContext.Provider>
    );
};

export const useAuth = () => useContext(AuthContext);
