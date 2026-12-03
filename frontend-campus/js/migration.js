/**
 * Data Migration Helper
 * Helps migrate data from MySQL JSON exports to localStorage
 */

class DataMigration {
    constructor() {
        this.db = db; // Reference to the database instance
    }

    // Import users from JSON
    importUsers(usersJson) {
        try {
            const users = JSON.parse(usersJson);
            console.log(`Importing ${users.length} users...`);

            // Note: Passwords should be re-hashed for security
            // For demo purposes, we'll use them as-is
            users.forEach(user => {
                // Convert MySQL datetime to ISO string if needed
                if (user.created_at && !user.created_at.includes('T')) {
                    user.created_at = new Date(user.created_at).toISOString();
                }
                if (user.updated_at && !user.updated_at.includes('T')) {
                    user.updated_at = new Date(user.updated_at).toISOString();
                }
            });

            this.db.saveAll('users', users);
            console.log('Users imported successfully!');
            return true;
        } catch (error) {
            console.error('Error importing users:', error);
            return false;
        }
    }

    // Import events from JSON
    importEvents(eventsJson) {
        try {
            const events = JSON.parse(eventsJson);
            console.log(`Importing ${events.length} events...`);

            events.forEach(event => {
                // Convert dates
                ['created_at', 'updated_at', 'event_date', 'end_date', 'registration_deadline'].forEach(field => {
                    if (event[field] && !event[field].includes('T') && event[field] !== '0000-00-00') {
                        event[field] = new Date(event[field]).toISOString();
                    }
                });

                // Convert times
                ['event_time', 'end_time'].forEach(field => {
                    if (event[field] && event[field] !== '00:00:00') {
                        // Keep as-is, localStorage handles strings well
                    }
                });
            });

            this.db.saveAll('events', events);
            console.log('Events imported successfully!');
            return true;
        } catch (error) {
            console.error('Error importing events:', error);
            return false;
        }
    }

    // Import categories from JSON
    importCategories(categoriesJson) {
        try {
            const categories = JSON.parse(categoriesJson);
            console.log(`Importing ${categories.length} categories...`);

            this.db.saveAll('event_categories', categories);
            console.log('Categories imported successfully!');
            return true;
        } catch (error) {
            console.error('Error importing categories:', error);
            return false;
        }
    }

    // Import registrations from JSON
    importRegistrations(registrationsJson) {
        try {
            const registrations = JSON.parse(registrationsJson);
            console.log(`Importing ${registrations.length} registrations...`);

            registrations.forEach(reg => {
                if (reg.registered_at && !reg.registered_at.includes('T')) {
                    reg.registered_at = new Date(reg.registered_at).toISOString();
                }
                if (reg.updated_at && !reg.updated_at.includes('T')) {
                    reg.updated_at = new Date(reg.updated_at).toISOString();
                }
            });

            this.db.saveAll('registrations', registrations);
            console.log('Registrations imported successfully!');
            return true;
        } catch (error) {
            console.error('Error importing registrations:', error);
            return false;
        }
    }

    // Generic import function
    importTable(tableName, jsonData) {
        try {
            const data = JSON.parse(jsonData);
            console.log(`Importing ${data.length} records to ${tableName}...`);

            this.db.saveAll(tableName, data);
            console.log(`${tableName} imported successfully!`);
            return true;
        } catch (error) {
            console.error(`Error importing ${tableName}:`, error);
            return false;
        }
    }

    // Export current data as JSON (for backup/sharing)
    exportAllData() {
        const tables = ['users', 'event_categories', 'events', 'registrations', 'team_members', 'attendance', 'results', 'announcements', 'notifications', 'payments', 'feedback', 'volunteers'];

        const exportData = {};

        tables.forEach(table => {
            exportData[table] = this.db.getAll(table);
        });

        const dataStr = JSON.stringify(exportData, null, 2);
        const dataBlob = new Blob([dataStr], {type: 'application/json'});

        // Create download link
        const link = document.createElement('a');
        link.href = URL.createObjectURL(dataBlob);
        link.download = 'ems-data-export.json';
        link.click();

        console.log('Data exported successfully!');
        return exportData;
    }

    // Clear all data (reset database)
    clearAllData() {
        if (confirm('Are you sure you want to clear all data? This cannot be undone!')) {
            localStorage.clear();
            // Reinitialize with default data
            db.initializeData();
            console.log('All data cleared and reset to defaults.');
            return true;
        }
        return false;
    }

    // Validate imported data
    validateData() {
        const issues = [];

        // Check for orphaned records
        const events = this.db.getAll('events');
        const users = this.db.getAll('users');
        const registrations = this.db.getAll('registrations');

        // Check event organizers exist
        events.forEach(event => {
            if (event.organizer_id && !users.find(u => u.id === event.organizer_id)) {
                issues.push(`Event "${event.title}" has non-existent organizer_id: ${event.organizer_id}`);
            }
            if (event.faculty_id && !users.find(u => u.id === event.faculty_id)) {
                issues.push(`Event "${event.title}" has non-existent faculty_id: ${event.faculty_id}`);
            }
        });

        // Check registration users exist
        registrations.forEach(reg => {
            if (!users.find(u => u.id === reg.participant_id)) {
                issues.push(`Registration ${reg.id} has non-existent participant_id: ${reg.participant_id}`);
            }
            if (!events.find(e => e.id === reg.event_id)) {
                issues.push(`Registration ${reg.id} has non-existent event_id: ${reg.event_id}`);
            }
        });

        if (issues.length === 0) {
            console.log('Data validation passed - no issues found.');
        } else {
            console.warn('Data validation found issues:', issues);
        }

        return issues;
    }
}

// Create global migration instance
const migration = new DataMigration();

// Example usage functions (call these from browser console)
function importSampleData() {
    // This would be called with actual JSON data
    console.log('Use migration.importUsers(jsonString), migration.importEvents(jsonString), etc.');
}

function exportData() {
    migration.exportAllData();
}

function clearData() {
    migration.clearAllData();
}

function validateData() {
    return migration.validateData();
}