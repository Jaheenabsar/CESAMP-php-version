/**
 * LocalStorage Database Layer for Event Management System
 * Replaces MySQL database with browser localStorage
 */

class LocalStorageDB {
    constructor() {
        this.tables = {
            users: 'ems_users',
            event_categories: 'ems_event_categories',
            events: 'ems_events',
            event_judges: 'ems_event_judges',
            registrations: 'ems_registrations',
            team_members: 'ems_team_members',
            attendance: 'ems_attendance',
            results: 'ems_results',
            announcements: 'ems_announcements',
            notifications: 'ems_notifications',
            payments: 'ems_payments',
            feedback: 'ems_feedback',
            volunteers: 'ems_volunteers'
        };
        this.initializeData();
    }

    // Initialize default data if not exists
    initializeData() {
        // Initialize users table with demo data
        if (!this.getAll('users').length) {
            const defaultUsers = [
                {
                    id: 1,
                    full_name: 'Super Admin',
                    email: 'admin@college.edu',
                    password: this.hashPassword('password'),
                    role: 'admin',
                    department: 'Administration',
                    phone: '',
                    profile_pic: 'default.png',
                    is_approved: 1,
                    is_active: 1,
                    email_verified: 1,
                    verification_token: null,
                    reset_token: null,
                    reset_expires: null,
                    created_at: new Date().toISOString(),
                    updated_at: new Date().toISOString()
                },
                {
                    id: 2,
                    full_name: 'Dr. Ramesh Kumar',
                    email: 'faculty@college.edu',
                    password: this.hashPassword('password'),
                    role: 'faculty',
                    department: 'Computer Science',
                    phone: '',
                    profile_pic: 'default.png',
                    is_approved: 1,
                    is_active: 1,
                    email_verified: 1,
                    verification_token: null,
                    reset_token: null,
                    reset_expires: null,
                    created_at: new Date().toISOString(),
                    updated_at: new Date().toISOString()
                },
                {
                    id: 3,
                    full_name: 'Arjun Sharma',
                    email: 'organizer@college.edu',
                    password: this.hashPassword('password'),
                    role: 'organizer',
                    department: 'Computer Science',
                    phone: '',
                    profile_pic: 'default.png',
                    is_approved: 1,
                    is_active: 1,
                    email_verified: 1,
                    verification_token: null,
                    reset_token: null,
                    reset_expires: null,
                    created_at: new Date().toISOString(),
                    updated_at: new Date().toISOString()
                },
                {
                    id: 4,
                    full_name: 'Priya Patel',
                    email: 'participant@college.edu',
                    password: this.hashPassword('password'),
                    role: 'participant',
                    department: 'Electronics',
                    phone: '',
                    profile_pic: 'default.png',
                    is_approved: 1,
                    is_active: 1,
                    email_verified: 1,
                    verification_token: null,
                    reset_token: null,
                    reset_expires: null,
                    created_at: new Date().toISOString(),
                    updated_at: new Date().toISOString()
                }
            ];
            this.saveAll('users', defaultUsers);
        }

        // Initialize event categories
        if (!this.getAll('event_categories').length) {
            const categories = [
                { id: 1, name: 'Technical', icon: 'fa-laptop-code', color: '#4cc9f0', description: 'Coding, hackathons, tech competitions' },
                { id: 2, name: 'Cultural', icon: 'fa-music', color: '#f72585', description: 'Dance, drama, music, art events' },
                { id: 3, name: 'Sports', icon: 'fa-running', color: '#06d6a0', description: 'Athletic and sports competitions' },
                { id: 4, name: 'Workshop', icon: 'fa-tools', color: '#ffd166', description: 'Skill-building workshops' },
                { id: 5, name: 'Seminar', icon: 'fa-chalkboard-teacher', color: '#a8dadc', description: 'Educational seminars and talks' },
                { id: 6, name: 'Hackathon', icon: 'fa-code', color: '#c77dff', description: 'Coding marathons and innovation challenges' }
            ];
            this.saveAll('event_categories', categories);
        }

        // Initialize sample events
        if (!this.getAll('events').length) {
            const events = [
                {
                    id: 1,
                    title: 'National Hackathon 2026',
                    slug: 'national-hackathon-2026',
                    description: 'A 24-hour coding marathon to solve real-world problems',
                    category_id: 6,
                    event_type: 'hackathon',
                    organizer_id: 3,
                    faculty_id: 2,
                    venue: 'Main Auditorium',
                    event_date: '2026-04-15',
                    event_time: '09:00:00',
                    end_date: null,
                    end_time: null,
                    registration_deadline: '2026-04-10T23:59:59',
                    max_participants: 200,
                    team_event: 1,
                    min_team_size: 2,
                    max_team_size: 4,
                    fees: 0.00,
                    poster: null,
                    rules: 'Standard hackathon rules apply',
                    prizes: '1st: ₹50,000, 2nd: ₹30,000, 3rd: ₹20,000',
                    status: 'active',
                    is_featured: 1,
                    created_at: new Date().toISOString(),
                    updated_at: new Date().toISOString()
                },
                {
                    id: 2,
                    title: 'Cultural Fiesta 2026',
                    slug: 'cultural-fiesta-2026',
                    description: 'Annual cultural extravaganza with dance, music and drama',
                    category_id: 2,
                    event_type: 'cultural',
                    organizer_id: 3,
                    faculty_id: 2,
                    venue: 'Open Air Theatre',
                    event_date: '2026-04-20',
                    event_time: '18:00:00',
                    end_date: null,
                    end_time: null,
                    registration_deadline: '2026-04-18T23:59:59',
                    max_participants: 500,
                    team_event: 0,
                    min_team_size: 1,
                    max_team_size: 1,
                    fees: 50.00,
                    poster: null,
                    rules: 'Cultural event guidelines',
                    prizes: 'Various prizes for winners',
                    status: 'active',
                    is_featured: 1,
                    created_at: new Date().toISOString(),
                    updated_at: new Date().toISOString()
                }
            ];
            this.saveAll('events', events);
        }
    }

    // Simple password hashing (in production, use proper hashing)
    hashPassword(password) {
        return btoa(password); // Base64 encoding for demo
    }

    verifyPassword(password, hash) {
        return btoa(password) === hash;
    }

    // Get all records from a table
    getAll(table) {
        const data = localStorage.getItem(this.tables[table]);
        return data ? JSON.parse(data) : [];
    }

    // Get a single record by ID
    getById(table, id) {
        const records = this.getAll(table);
        return records.find(record => record.id === id) || null;
    }

    // Get records by condition
    getWhere(table, condition) {
        const records = this.getAll(table);
        return records.filter(record => {
            for (let key in condition) {
                if (record[key] !== condition[key]) return false;
            }
            return true;
        });
    }

    // Insert a new record
    insert(table, data) {
        const records = this.getAll(table);
        const newId = records.length > 0 ? Math.max(...records.map(r => r.id)) + 1 : 1;
        data.id = newId;
        data.created_at = data.created_at || new Date().toISOString();
        data.updated_at = new Date().toISOString();
        records.push(data);
        this.saveAll(table, records);
        return newId;
    }

    // Update a record
    update(table, id, data) {
        const records = this.getAll(table);
        const index = records.findIndex(record => record.id === id);
        if (index !== -1) {
            data.updated_at = new Date().toISOString();
            records[index] = { ...records[index], ...data };
            this.saveAll(table, records);
            return true;
        }
        return false;
    }

    // Delete a record
    delete(table, id) {
        const records = this.getAll(table);
        const filtered = records.filter(record => record.id !== id);
        if (filtered.length !== records.length) {
            this.saveAll(table, filtered);
            return true;
        }
        return false;
    }

    // Save all records to localStorage
    saveAll(table, records) {
        localStorage.setItem(this.tables[table], JSON.stringify(records));
    }

    // Generate unique registration number
    generateRegNumber(eventId, userId) {
        return 'EMS-' + new Date().getFullYear() + '-E' + eventId + '-P' + userId + '-' + Math.floor(Math.random() * 9000 + 1000);
    }

    // Query with SQL-like syntax (simplified)
    query(table, conditions = {}, orderBy = null, limit = null) {
        let records = this.getAll(table);

        // Apply conditions
        if (conditions.where) {
            records = records.filter(record => {
                for (let key in conditions.where) {
                    if (record[key] !== conditions.where[key]) return false;
                }
                return true;
            });
        }

        // Order by
        if (orderBy) {
            records.sort((a, b) => {
                const aVal = a[orderBy.field];
                const bVal = b[orderBy.field];
                if (orderBy.direction === 'desc') {
                    return bVal > aVal ? 1 : -1;
                }
                return aVal > bVal ? 1 : -1;
            });
        }

        // Limit
        if (limit) {
            records = records.slice(0, limit);
        }

        return records;
    }

    // Count records
    count(table, conditions = {}) {
        return this.query(table, conditions).length;
    }

    // Join tables (simplified)
    join(table1, table2, joinKey, conditions = {}) {
        const records1 = this.getAll(table1);
        const records2 = this.getAll(table2);

        return records1.map(record1 => {
            const joined = records2.find(record2 => record2[joinKey] === record1[joinKey]);
            return { ...record1, ...joined };
        }).filter(record => {
            if (!conditions.where) return true;
            for (let key in conditions.where) {
                if (record[key] !== conditions.where[key]) return false;
            }
            return true;
        });
    }
}

// Create global database instance
const db = new LocalStorageDB();