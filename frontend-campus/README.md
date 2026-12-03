# Campus ESAMP - Frontend Version

A complete frontend-only conversion of the PHP-based Campus ESAMP, using browser localStorage as the database.

## 🚀 Features

- **Pure Frontend**: No PHP backend required - everything runs in the browser
- **localStorage Database**: All data persists in browser localStorage
- **User Authentication**: Login/logout with session management
- **Role-based Access**: Admin, Faculty, Organizer, and Participant roles
- **Event Management**: Create, view, and register for events
- **CRUD Operations**: Full Create, Read, Update, Delete functionality
- **Responsive Design**: Works on desktop and mobile devices

## 📁 Project Structure

```
frontend-eventms/
├── index.html              # Home page
├── login.html              # Login page
├── register.html           # Registration page
├── events.html             # Events browsing page
├── event-detail.html       # Event details page (to be created)
├── css/
│   └── styles.css          # Main stylesheet
├── js/
│   ├── database.js         # localStorage database layer
│   ├── auth.js             # Authentication system
│   └── crud.js             # CRUD operations
├── admin/
│   ├── dashboard.html      # Admin dashboard
│   └── ...                 # Other admin pages
├── faculty/
│   ├── dashboard.html      # Faculty dashboard
│   └── ...
├── organizer/
│   ├── dashboard.html      # Organizer dashboard
│   └── ...
├── participant/
│   ├── dashboard.html      # Participant dashboard
│   └── ...
└── images/                 # Static images
```

## 🛠️ Setup Instructions

1. **Download/Clone the Project**
   ```bash
   # Copy the frontend-eventms folder to your web server
   # Or open directly in browser (works with file:// protocol)
   ```

2. **Open in Browser**
   - Open `index.html` in your web browser
   - No web server required!

3. **Demo Accounts**
   - **Admin**: admin@college.edu / password
   - **Faculty**: faculty@college.edu / password
   - **Organizer**: organizer@college.edu / password
   - **Participant**: participant@college.edu / password

## 🔄 Data Migration Guide

### From MySQL to localStorage

If you have existing data in your MySQL database, follow these steps to migrate it:

#### Step 1: Export MySQL Data to JSON

Create a PHP script to export your data:

```php
<?php
// export-data.php
require_once 'includes/dbconnect.php';

// Export users
$users = fetchAll("SELECT id, full_name, email, password, role, department, phone, profile_pic, is_approved, is_active, email_verified, verification_token, reset_token, reset_expires, created_at, updated_at FROM users");
file_put_contents('users.json', json_encode($users, JSON_PRETTY_PRINT));

// Export events
$events = fetchAll("SELECT * FROM events");
file_put_contents('events.json', json_encode($events, JSON_PRETTY_PRINT));

// Export other tables...
$categories = fetchAll("SELECT * FROM event_categories");
file_put_contents('categories.json', json_encode($categories, JSON_PRETTY_PRINT));

$registrations = fetchAll("SELECT * FROM registrations");
file_put_contents('registrations.json', json_encode($registrations, JSON_PRETTY_PRINT));

// Add more exports as needed...

echo "Data exported successfully!";
?>
```

#### Step 2: Import JSON Data to localStorage

Create an import script or add this to your database.js:

```javascript
// In database.js, add this function
function importFromJSON() {
    // Load JSON files (you'll need to host them or paste the data)
    const users = JSON.parse(/* paste users.json content */);
    const events = JSON.parse(/* paste events.json content */);
    const categories = JSON.parse(/* paste categories.json content */);
    // ... other data

    // Clear existing data
    localStorage.clear();

    // Import data
    this.saveAll('users', users);
    this.saveAll('events', events);
    this.saveAll('event_categories', categories);
    // ... import other tables

    console.log('Data imported successfully!');
}
```

#### Step 3: Handle Password Hashing

Since the original uses PHP's `password_hash()`, you'll need to either:

1. **Re-hash passwords**: Have users reset their passwords
2. **Update the hash function**: Modify `database.js` to use a compatible hashing method
3. **Use plain text for migration**: Temporarily store passwords as plain text (not recommended for production)

For demo purposes, the system uses simple base64 encoding. For production, implement proper password hashing.

## 🔧 JavaScript Modules

### database.js
- **LocalStorageDB class**: Handles all database operations
- **Tables**: users, events, event_categories, registrations, etc.
- **Methods**: getAll(), getById(), insert(), update(), delete(), query()

### auth.js
- **Auth class**: Manages user authentication
- **Features**: login, logout, registration, session management
- **Security**: Basic password verification (upgrade for production)

### crud.js
- **CRUD class**: Business logic for all operations
- **Methods**: getUsers(), getEvents(), createEvent(), registerForEvent(), etc.

## 🎨 Styling

The project uses a dark theme with CSS custom properties:
- **Primary**: #6c63ff (Purple)
- **Secondary**: #ff6584 (Pink)
- **Accent**: #43d9ad (Green)
- **Dark theme** with modern card-based design

## 📱 Responsive Design

- Mobile-first approach
- Collapsible sidebar on mobile
- Responsive grids and layouts
- Touch-friendly interface

## 🔒 Security Considerations

**For Production Use:**
1. **Password Security**: Implement proper password hashing (bcrypt, Argon2)
2. **Data Validation**: Add comprehensive input validation
3. **XSS Protection**: Sanitize all user inputs
4. **CSRF Protection**: Implement CSRF tokens
5. **Session Security**: Use secure session management
6. **Data Encryption**: Encrypt sensitive localStorage data

**Current Limitations:**
- Data stored in localStorage (per-browser, not shared)
- No server-side validation
- Basic authentication (demo purposes)
- No real-time updates

## 🚀 Deployment

1. **Static Hosting**: Upload to any static web host (GitHub Pages, Netlify, etc.)
2. **No Backend Required**: Works entirely in the browser
3. **Offline Capable**: Functions without internet connection

## 🐛 Known Issues & Future Improvements

1. **Data Persistence**: localStorage is browser-specific
2. **Concurrent Access**: No multi-user conflict resolution
3. **File Uploads**: No actual file storage (mock implementation)
4. **Real-time Features**: No live updates or notifications
5. **Scalability**: Limited by localStorage size (~5-10MB)

**Future Enhancements:**
- IndexedDB for larger data storage
- Service Workers for offline functionality
- WebRTC for real-time features
- PWA capabilities
- Data synchronization with backend API

## 📄 License

This project is a conversion of the original PHP-based Campus ESAMP for educational purposes.

## 🤝 Contributing

Feel free to improve the codebase by:
- Adding more features
- Improving security
- Enhancing the UI/UX
- Adding more role-specific functionality
- Implementing proper data persistence

---

**Note**: This is a demonstration of converting a PHP/MySQL application to a frontend-only application. For production use, consider security implications and implement proper authentication and data storage solutions.