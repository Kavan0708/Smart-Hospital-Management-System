import React, { useState, useEffect, useRef } from 'react';
import { Link, useNavigate } from 'react-router-dom';
import { useAuth } from '../context/AuthContext';
import { Search, Bell, Menu, User, Settings, LogOut, Calendar, Users, Stethoscope, Compass, Loader2 } from 'lucide-react';
import { api } from '../services/api';
import { motion, AnimatePresence } from 'framer-motion';
import NotificationDropdown from './NotificationDropdown';

const Navbar = ({ toggleSidebar, collapsed }) => {
    const { user, logout } = useAuth();
    const navigate = useNavigate();
    const [searchTerm, setSearchTerm] = useState('');
    const [results, setResults] = useState([]);
    const [isSearching, setIsSearching] = useState(false);
    const [showResults, setShowResults] = useState(false);
    const searchRef = useRef(null);

    // Close results when clicking outside
    useEffect(() => {
        const handleClickOutside = (event) => {
            if (searchRef.current && !searchRef.current.contains(event.target)) {
                setShowResults(false);
            }
        };
        document.addEventListener('mousedown', handleClickOutside);
        return () => document.removeEventListener('mousedown', handleClickOutside);
    }, []);

    // Perform Global Search
    useEffect(() => {
        const delayDebounce = setTimeout(async () => {
            if (searchTerm.trim().length > 1) {
                setIsSearching(true);
                try {
                    const res = await api.get(`public/global_search.php?q=${searchTerm}`);
                    if (res.status === 'success') {
                        setResults(res.data);
                        setShowResults(true);
                    }
                } catch (error) {
                    console.error("Search Error", error);
                } finally {
                    setIsSearching(false);
                }
            } else {
                setResults([]);
                setShowResults(false);
            }
        }, 300); // 300ms debounce

        return () => clearTimeout(delayDebounce);
    }, [searchTerm]);

    const handleResultClick = (result) => {
        setSearchTerm('');
        setShowResults(false);
        
        switch (result.type) {
            case 'patient': navigate(`/patients`); break; // Navigate to list, could be specific profile later
            case 'doctor': navigate(`/staff`); break;
            case 'appointment': navigate(`/appointments`); break;
            case 'module': navigate(result.id); break;
            default: break;
        }
    };

    const getIcon = (type) => {
        switch (type) {
            case 'patient': return <Users size={16} className="text-primary" />;
            case 'doctor': return <Stethoscope size={16} className="text-success" />;
            case 'appointment': return <Calendar size={16} className="text-warning" />;
            case 'module': return <Compass size={16} className="text-info" />;
            default: return <Search size={16} />;
        }
    };

    return (
        <nav className="navbar navbar-expand bg-white border-bottom shadow-sm sticky-top px-4" style={{ height: '70px', zIndex: 1000 }}>
            <div className="d-flex align-items-center flex-grow-1">
                {/* Global Search Bar */}
                <div ref={searchRef} className="position-relative d-none d-md-block ms-3" style={{ minWidth: '450px' }}>
                    <div className="position-relative">
                        <Search className={`position-absolute ms-3 ${isSearching ? 'opacity-0' : 'text-muted'}`} size={18} style={{ top: '50%', transform: 'translateY(-50%)', transition: '0.2s' }} />
                        {isSearching && <Loader2 className="position-absolute ms-3 text-primary animate-spin" size={18} style={{ top: '50%', transform: 'translateY(-50%)' }} />}
                        <input
                            type="search"
                            className="form-control ps-5 bg-light border-0 py-2"
                            placeholder="Universal search: Patients, Doctors, Tools..."
                            style={{ borderRadius: '24px', fontSize: '0.9rem', border: showResults ? '1px solid #3b82f6' : 'none' }}
                            value={searchTerm}
                            onChange={(e) => setSearchTerm(e.target.value)}
                            onFocus={() => searchTerm.length > 1 && setShowResults(true)}
                        />
                    </div>

                    {/* Premium Results Dropdown */}
                    <AnimatePresence>
                        {showResults && (
                            <motion.div
                                initial={{ opacity: 0, y: 10 }}
                                animate={{ opacity: 1, y: 0 }}
                                exit={{ opacity: 0, y: 10 }}
                                className="position-absolute w-100 bg-white shadow-lg mt-2 border-0 rounded-4 overflow-hidden"
                                style={{ zIndex: 1100, boxShadow: '0 20px 40px rgba(0,0,0,0.1)' }}
                            >
                                <div className="p-2">
                                    {results.length > 0 ? (
                                        results.map((res, idx) => (
                                            <button
                                                key={idx}
                                                className="btn btn-link w-100 text-start text-decoration-none d-flex align-items-center gap-3 p-3 border-0 rounded-3 result-item"
                                                onClick={() => handleResultClick(res)}
                                            >
                                                <div className="bg-light p-2 rounded-3">{getIcon(res.type)}</div>
                                                <div className="flex-grow-1">
                                                    <div className="fw-bold text-dark small">{res.title}</div>
                                                    <div className="text-muted" style={{ fontSize: '0.75rem' }}>{res.subtitle}</div>
                                                </div>
                                                <span className="badge bg-light text-muted fw-normal text-uppercase" style={{ fontSize: '0.6rem' }}>{res.type}</span>
                                            </button>
                                        ))
                                    ) : (
                                        <div className="p-5 text-center text-muted">
                                            <Search size={24} className="mb-2 opacity-25" />
                                            <div className="small">No records found for "{searchTerm}"</div>
                                        </div>
                                    )}
                                </div>
                                <div className="bg-light p-2 text-center border-top">
                                    <small className="text-secondary opacity-75" style={{ fontSize: '0.65rem' }}>Search results are limited to 15 records</small>
                                </div>
                            </motion.div>
                        )}
                    </AnimatePresence>
                </div>
            </div>

            {/* Right Side Actions */}
            <ul className="navbar-nav ms-auto align-items-center gap-3">
                <li className="nav-item"><NotificationDropdown /></li>
                <li className="nav-item dropdown">
                    <a className="nav-link dropdown-toggle d-flex align-items-center gap-2" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown" aria-expanded="false">
                        <div className="rounded-circle bg-primary bg-opacity-10 text-primary d-flex align-items-center justify-content-center fw-bold" style={{ width: 36, height: 36 }}>{user?.name?.charAt(0) || 'U'}</div>
                        <span className="d-none d-lg-block fw-medium text-dark">{user?.name}</span>
                    </a>
                    <ul className="dropdown-menu dropdown-menu-end border-0 shadow-lg p-2 rounded-4" aria-labelledby="navbarDropdown">
                        <li><h6 className="dropdown-header text-uppercase fs-7 fw-bold text-muted">Account</h6></li>
                        <li><Link to="/profile" className="dropdown-item d-flex align-items-center gap-2 rounded-3 py-2"><User size={16} /> Profile</Link></li>
                        <li><hr className="dropdown-divider mx-2" /></li>
                        <li><button className="dropdown-item d-flex align-items-center gap-2 rounded-3 py-2 text-danger" onClick={logout}><LogOut size={16} /> Sign Out</button></li>
                    </ul>
                </li>
            </ul>

            <style>
                {`
                .result-item:hover { background-color: #f8fafc !important; }
                .animate-spin { animation: spin 1s linear infinite; }
                @keyframes spin { from { transform: rotate(0deg) translateY(-50%); } to { transform: rotate(360deg) translateY(-50%); } }
                /* Override transform for spin to handle absolute positioning */
                .navbar .animate-spin { 
                    top: 50% !important;
                    transform-origin: center center;
                    animation: spin-navbar 1s linear infinite;
                }
                @keyframes spin-navbar { 
                    from { transform: translateY(-50%) rotate(0deg); } 
                    to { transform: translateY(-50%) rotate(360deg); } 
                }
                `}
            </style>
        </nav>
    );
};

export default Navbar;
