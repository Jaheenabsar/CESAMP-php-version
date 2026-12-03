/**
 * Authentication Module for Event Management System
 * Handles user login, logout, session management using localStorage/sessionStorage
 */

class Auth {
    constructor() {
        this.currentUser = null;
        this.sessionKey = 'ems_current_session';
        this.loadSession();
    }

    // Load current session from sessionStorage
    loadSession() {
        const session = sessionStorage.getItem(this.sessionKey);
        if (session) {
            this.currentUser = JSON.parse(session);
        }
    }

    // Save session to sessionStorage
    saveSession() {
        if (this.currentUser) {
            sessionStorage.setItem(this.sessionKey, JSON.stringify(this.currentUser));
        } else {
            sessionStorage.removeItem(this.sessionKey);
        }
    }

    // Login user
    async login(email, password) {
        const users = db.getAll('users');
        const user = users.find(u => u.email === email && u.is_active === 1);

        if (!user) {
            throw new Error('No account found with this email.');
        }

        if (!user.is_approved && user.role !== 'admin') {
            throw new Error('Your account is pending admin approval. Please wait for admin to approve your account.');
        }

        if (!db.verifyPassword(password, user.password)) {
            throw new Error('Invalid password. Please try again.');
        }

        // Set current user
        this.currentUser = {
            id: user.id,
            full_name: user.full_name,
            email: user.email,
            role: user.role,
            profile_pic: user.profile_pic
        };

        this.saveSession();

        // Add login notification
        this.addNotification(user.id, 'Login Successful', `Welcome back, ${user.full_name}!`, 'success');

        return this.currentUser;
    }

    // Register new user
    async register(userData) {
        const { full_name, email, password, role = 'participant', department = '', phone = '' } = userData;

        // Check if email already exists
        const existingUser = db.getWhere('users', { email });
        if (existingUser.length > 0) {
            throw new Error('Email already registered.');
        }

        // Create new user
        const newUser = {
            full_name,
            email,
            password: db.hashPassword(password),
            role,
            department,
            phone,
            profile_pic: 'default.png',
            is_approved: role === 'admin' ? 1 : 0, // Auto-approve admin
            is_active: 1,
            email_verified: 0,
            verification_token: null,
            reset_token: null,
            reset_expires: null
        };

        const userId = db.insert('users', newUser);

        // Add notification
        this.addNotification(userId, 'Registration Successful', 'Your account has been created successfully!', 'success');

        return userId;
    }

    // Logout user
    logout() {
        this.currentUser = null;
        this.saveSession();
        // Clear any other session data if needed
    }

    // Check if user is logged in
    isLoggedIn() {
        return this.currentUser !== null;
    }

    // Get current user
    getCurrentUser() {
        return this.currentUser;
    }

    // Require login (redirect if not logged in)
    requireLogin() {
        if (!this.isLoggedIn()) {
            window.location.href = 'login.html?msg=Please login first';
            return false;
        }
        return true;
    }

    // Require specific role
    requireRole(roles) {
        if (!this.requireLogin()) return false;

        const allowedRoles = Array.isArray(roles) ? roles : [roles];
        if (!allowedRoles.includes(this.currentUser.role)) {
            window.location.href = 'index.html?error=Access denied';
            return false;
        }
        return true;
    }

    // Check if current user has role
    hasRole(role) {
        return this.currentUser && this.currentUser.role === role;
    }

    // Get user dashboard URL based on role
    getDashboardUrl() {
        if (!this.currentUser) return 'index.html';

        switch (this.currentUser.role) {
            case 'admin': return 'admin/dashboard.html';
            case 'organizer': return 'organizer/dashboard.html';
            case 'faculty': return 'faculty/dashboard.html';
            default: return 'participant/dashboard.html';
        }
    }

    // Add notification for user
    addNotification(userId, title, message, type = 'info', link = '') {
        const notification = {
            user_id: userId,
            title,
            message,
            type,
            link,
            is_read: 0
        };
        db.insert('notifications', notification);
    }

    // Get unread notifications for current user
    getUnreadNotifications() {
        if (!this.currentUser) return [];
        return db.getWhere('notifications', { user_id: this.currentUser.id, is_read: 0 })
            .sort((a, b) => new Date(b.created_at) - new Date(a.created_at))
            .slice(0, 10);
    }

    // Count unread notifications
    countUnreadNotifications() {
        if (!this.currentUser) return 0;
        return db.getWhere('notifications', { user_id: this.currentUser.id, is_read: 0 }).length;
    }

    // Mark notification as read
    markNotificationRead(notificationId) {
        db.update('notifications', notificationId, { is_read: 1 });
    }

    // Update user profile
    updateProfile(userData) {
        if (!this.currentUser) return false;

        const success = db.update('users', this.currentUser.id, userData);
        if (success) {
            // Update current session
            this.currentUser = { ...this.currentUser, ...userData };
            this.saveSession();
        }
        return success;
    }

    // Change password
    changePassword(currentPassword, newPassword) {
        if (!this.currentUser) return false;

        const user = db.getById('users', this.currentUser.id);
        if (!db.verifyPassword(currentPassword, user.password)) {
            throw new Error('Current password is incorrect.');
        }

        return db.update('users', this.currentUser.id, {
            password: db.hashPassword(newPassword)
        });
    }

    // Get user by ID
    getUserById(id) {
        return db.getById('users', id);
    }

    // Get all users (admin only)
    getAllUsers() {
        return db.getAll('users');
    }

    // Approve user (admin only)
    approveUser(userId) {
        return db.update('users', userId, { is_approved: 1 });
    }

    // Deactivate user (admin only)
    deactivateUser(userId) {
        return db.update('users', userId, { is_active: 0 });
    }
}

// Create global auth instance
const auth = new Auth();