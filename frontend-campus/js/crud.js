/**
 * CRUD Operations Module for Event Management System
 * Provides functions for Create, Read, Update, Delete operations on all entities
 */

class CRUD {
    constructor() {
        // Initialize any required data
    }

    // =================== USERS ===================

    // Get all users
    getUsers(filters = {}) {
        let users = db.getAll('users');

        if (filters.role) {
            users = users.filter(u => u.role === filters.role);
        }
        if (filters.is_approved !== undefined) {
            users = users.filter(u => u.is_approved === filters.is_approved);
        }
        if (filters.is_active !== undefined) {
            users = users.filter(u => u.is_active === filters.is_active);
        }

        return users.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
    }

    // Get user by ID
    getUserById(id) {
        return db.getById('users', id);
    }

    // Create user
    createUser(userData) {
        return db.insert('users', userData);
    }

    // Update user
    updateUser(id, userData) {
        return db.update('users', id, userData);
    }

    // Delete user
    deleteUser(id) {
        return db.delete('users', id);
    }

    // =================== EVENTS ===================

    // Get all events
    getEvents(filters = {}) {
        let events = db.getAll('events');

        if (filters.status) {
            events = events.filter(e => e.status === filters.status);
        }
        if (filters.category_id) {
            events = events.filter(e => e.category_id === filters.category_id);
        }
        if (filters.organizer_id) {
            events = events.filter(e => e.organizer_id === filters.organizer_id);
        }
        if (filters.is_featured !== undefined) {
            events = events.filter(e => e.is_featured === filters.is_featured);
        }

        return events.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
    }

    // Get event by ID
    getEventById(id) {
        return db.getById('events', id);
    }

    // Get event with related data
    getEventWithDetails(id) {
        const event = this.getEventById(id);
        if (!event) return null;

        const category = db.getById('event_categories', event.category_id);
        const organizer = db.getById('users', event.organizer_id);
        const faculty = db.getById('users', event.faculty_id);

        return {
            ...event,
            category_name: category ? category.name : '',
            category_color: category ? category.color : '',
            organizer_name: organizer ? organizer.full_name : '',
            faculty_name: faculty ? faculty.full_name : ''
        };
    }

    // Create event
    createEvent(eventData) {
        // Generate slug if not provided
        if (!eventData.slug) {
            eventData.slug = eventData.title.toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '');
        }
        return db.insert('events', eventData);
    }

    // Update event
    updateEvent(id, eventData) {
        return db.update('events', id, eventData);
    }

    // Delete event
    deleteEvent(id) {
        return db.delete('events', id);
    }

    // =================== EVENT CATEGORIES ===================

    // Get all categories
    getCategories() {
        return db.getAll('event_categories');
    }

    // Get category by ID
    getCategoryById(id) {
        return db.getById('event_categories', id);
    }

    // =================== REGISTRATIONS ===================

    // Get registrations for an event
    getEventRegistrations(eventId) {
        return db.getWhere('registrations', { event_id: eventId });
    }

    // Get user registrations
    getUserRegistrations(userId) {
        return db.getWhere('registrations', { participant_id: userId });
    }

    // Check if user is registered for event
    isUserRegistered(eventId, userId) {
        const registrations = db.getWhere('registrations', { event_id: eventId, participant_id: userId });
        return registrations.length > 0;
    }

    // Register for event
    registerForEvent(eventId, userId, registrationData = {}) {
        if (this.isUserRegistered(eventId, userId)) {
            throw new Error('Already registered for this event');
        }

        const event = this.getEventById(eventId);
        if (!event) {
            throw new Error('Event not found');
        }

        // Check registration deadline
        if (new Date() > new Date(event.registration_deadline)) {
            throw new Error('Registration deadline has passed');
        }

        // Check max participants
        const currentRegistrations = this.getEventRegistrations(eventId).length;
        if (currentRegistrations >= event.max_participants) {
            throw new Error('Event is full');
        }

        const registration = {
            event_id: eventId,
            participant_id: userId,
            team_name: registrationData.team_name || null,
            team_leader_id: registrationData.team_leader_id || userId,
            reg_number: db.generateRegNumber(eventId, userId),
            status: 'pending',
            payment_status: event.fees > 0 ? 'pending' : 'free',
            payment_amount: event.fees,
            ...registrationData
        };

        const regId = db.insert('registrations', registration);

        // Add notification
        auth.addNotification(userId, 'Registration Successful', `You have successfully registered for ${event.title}`, 'success');

        return regId;
    }

    // Update registration
    updateRegistration(id, data) {
        return db.update('registrations', id, data);
    }

    // Cancel registration
    cancelRegistration(id) {
        return db.update('registrations', id, { status: 'cancelled' });
    }

    // =================== ATTENDANCE ===================

    // Mark attendance
    markAttendance(eventId, participantId, attendanceData = {}) {
        const existing = db.getWhere('attendance', { event_id: eventId, participant_id: participantId });
        if (existing.length > 0) {
            return db.update('attendance', existing[0].id, {
                check_out_time: attendanceData.check_out_time || new Date().toISOString(),
                ...attendanceData
            });
        } else {
            const attendance = {
                event_id: eventId,
                participant_id: participantId,
                check_in_time: new Date().toISOString(),
                is_late: attendanceData.is_late || false,
                method: attendanceData.method || 'manual',
                ...attendanceData
            };
            return db.insert('attendance', attendance);
        }
    }

    // Get event attendance
    getEventAttendance(eventId) {
        return db.getWhere('attendance', { event_id: eventId });
    }

    // =================== RESULTS ===================

    // Add/update result
    setResult(eventId, participantId, resultData) {
        const existing = db.getWhere('results', { event_id: eventId, participant_id: participantId });
        if (existing.length > 0) {
            return db.update('results', existing[0].id, resultData);
        } else {
            const result = {
                event_id: eventId,
                participant_id: participantId,
                ...resultData
            };
            return db.insert('results', result);
        }
    }

    // Get event results
    getEventResults(eventId) {
        return db.getWhere('results', { event_id: eventId })
            .sort((a, b) => (a.rank || 999) - (b.rank || 999));
    }

    // =================== ANNOUNCEMENTS ===================

    // Get announcements
    getAnnouncements(filters = {}) {
        let announcements = db.getAll('announcements');

        if (filters.event_id) {
            announcements = announcements.filter(a => a.event_id === filters.event_id);
        }
        if (filters.target_role) {
            announcements = announcements.filter(a => a.target_role === 'all' || a.target_role === filters.target_role);
        }
        if (filters.is_active !== undefined) {
            announcements = announcements.filter(a => a.is_active === filters.is_active);
        }

        return announcements.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
    }

    // Create announcement
    createAnnouncement(announcementData) {
        return db.insert('announcements', announcementData);
    }

    // =================== NOTIFICATIONS ===================

    // Get user notifications
    getUserNotifications(userId, filters = {}) {
        let notifications = db.getWhere('notifications', { user_id: userId });

        if (filters.is_read !== undefined) {
            notifications = notifications.filter(n => n.is_read === filters.is_read);
        }

        return notifications.sort((a, b) => new Date(b.created_at) - new Date(a.created_at));
    }

    // =================== PAYMENTS ===================

    // Get payments for registration
    getRegistrationPayments(registrationId) {
        return db.getWhere('payments', { registration_id: registrationId });
    }

    // Add payment
    addPayment(paymentData) {
        return db.insert('payments', paymentData);
    }

    // =================== FEEDBACK ===================

    // Get event feedback
    getEventFeedback(eventId) {
        return db.getWhere('feedback', { event_id: eventId });
    }

    // Add feedback
    addFeedback(eventId, participantId, feedbackData) {
        const existing = db.getWhere('feedback', { event_id: eventId, participant_id: participantId });
        if (existing.length > 0) {
            return db.update('feedback', existing[0].id, feedbackData);
        } else {
            const feedback = {
                event_id: eventId,
                participant_id: participantId,
                ...feedbackData
            };
            return db.insert('feedback', feedback);
        }
    }

    // =================== VOLUNTEERS ===================

    // Get event volunteers
    getEventVolunteers(eventId) {
        return db.getWhere('volunteers', { event_id: eventId });
    }

    // Apply as volunteer
    applyAsVolunteer(eventId, participantId, volunteerData) {
        const existing = db.getWhere('volunteers', { event_id: eventId, participant_id: participantId });
        if (existing.length > 0) {
            throw new Error('Already applied as volunteer for this event');
        }

        const volunteer = {
            event_id: eventId,
            participant_id: participantId,
            status: 'pending',
            ...volunteerData
        };

        return db.insert('volunteers', volunteer);
    }

    // Update volunteer status
    updateVolunteerStatus(volunteerId, status) {
        return db.update('volunteers', volunteerId, { status });
    }

    // =================== UTILITY FUNCTIONS ===================

    // Get dashboard stats
    getDashboardStats(userRole, userId) {
        const stats = {};

        switch (userRole) {
            case 'admin':
                stats.total_users = db.count('users');
                stats.total_events = db.count('events');
                stats.active_events = db.count('events', { where: { status: 'active' } });
                stats.pending_registrations = db.count('registrations', { where: { status: 'pending' } });
                break;

            case 'organizer':
                stats.my_events = db.count('events', { where: { organizer_id: userId } });
                stats.total_registrations = db.query('registrations', {
                    where: { event_id: db.getWhere('events', { organizer_id: userId }).map(e => e.id) }
                }).length;
                stats.pending_volunteers = db.count('volunteers', { where: { status: 'pending' } });
                break;

            case 'faculty':
                stats.assigned_events = db.count('events', { where: { faculty_id: userId } });
                stats.pending_approvals = db.count('events', { where: { faculty_id: userId, status: 'pending' } });
                break;

            case 'participant':
                stats.my_registrations = db.count('registrations', { where: { participant_id: userId } });
                stats.upcoming_events = db.query('events', {
                    where: { status: 'active' }
                }).filter(e => new Date(e.event_date) >= new Date()).length;
                stats.my_certificates = db.count('results', { where: { participant_id: userId, certificate_generated: 1 } });
                break;
        }

        return stats;
    }

    // Search events
    searchEvents(query, filters = {}) {
        let events = this.getEvents(filters);

        if (query) {
            const searchTerm = query.toLowerCase();
            events = events.filter(event =>
                event.title.toLowerCase().includes(searchTerm) ||
                event.description.toLowerCase().includes(searchTerm) ||
                event.venue.toLowerCase().includes(searchTerm)
            );
        }

        return events;
    }
}

// Create global CRUD instance
const crud = new CRUD();