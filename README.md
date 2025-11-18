# Attendance System
<img width="2157" height="1235" alt="image" src="https://github.com/user-attachments/assets/c7812e3e-c0cb-4661-94c2-adff00c50a56" />


A comprehensive employee attendance management system built with Laravel (backend) and Vue.js (frontend). This system enables organizations to track employee attendance, manage leave requests, and monitor workforce time management efficiently.

## Features

### 👤 Employee Management
- Employee registration and profile management
- Automatic employee number generation
- Role-based access control (Admin/Employee)
- Password management and security

### ⏰ Time Tracking
- Time-in/Time-out functionality
- Real-time attendance monitoring
- Daily attendance records
- Attendance history and timesheet views
- Calendar view for attendance visualization

### 📝 Leave Management
- Leave request submission
- Leave approval/rejection workflow
- Leave status tracking
- Leave statistics and analytics
- Multiple leave types support

### 📊 Dashboard & Analytics
- Admin dashboard with comprehensive statistics
- Employee dashboard for personal attendance tracking
- Today's attendance overview
- Real-time workforce monitoring
- Visual calendar representation

## Tech Stack

### Backend
- **Framework**: Laravel 12.x
- **PHP Version**: ^8.2
- **Database**: MySQL/MariaDB
- **Authentication**: Laravel Sanctum
- **API**: RESTful API architecture

### Frontend
- **Framework**: Vue.js 3.5
- **UI Components**: Admin LTE 4.0, Bootstrap 5.3
- **State Management**: Pinia
- **Routing**: Vue Router 4.6
- **HTTP Client**: Axios
- **Icons**: Bootstrap Icons, FontAwesome
- **Notifications**: SweetAlert2

## Prerequisites

Before you begin, ensure you have the following installed:
- PHP >= 8.2
- Composer
- Node.js >= 20.19.0 or >= 22.12.0
- MySQL/MariaDB
- Git

## Installation

### 1. Clone the Repository
```bash
git clone https://github.com/Hizzka/attendance-system.git
cd attendance-system
```

### 2. Backend Setup

```bash
cd backend

# Install PHP dependencies
composer install

# Copy environment file
cp .env.example .env

# Generate application key
php artisan key:generate

# Configure your database in .env file
# DB_CONNECTION=mysql
# DB_HOST=127.0.0.1
# DB_PORT=3306
# DB_DATABASE=attendance_system
# DB_USERNAME=your_username
# DB_PASSWORD=your_password

# Run migrations
php artisan migrate

# (Optional) Seed the database with sample data
php artisan db:seed

# Start the development server
php artisan serve
```

The backend API will be available at `http://localhost:8000`

### 3. Frontend Setup

Open a new terminal window:

```bash
cd frontend

# Install dependencies
npm install

# Configure API endpoint in your environment file
# Create .env.local file if needed
# VITE_API_URL=http://localhost:8000/api

# Start the development server
npm run dev
```

The frontend application will be available at `http://localhost:5173`

## API Documentation

### Authentication Endpoints
- `POST /api/login` - User login
- `POST /api/logout` - User logout
- `GET /api/user` - Get authenticated user

### User/Employee Endpoints
- `GET /api/users` - List all users
- `POST /api/users` - Create new user
- `GET /api/users/id/{id}` - Get user by ID
- `PUT /api/users/id/{id}` - Update user profile
- `POST /api/users/{id}/change-password` - Change password
- `GET /api/employees/next-emp-no` - Get next employee number

### Attendance Endpoints
- `GET /api/attendance/dashboard-stats` - Get dashboard statistics
- `GET /api/attendance/today-attendance` - Today's attendance list
- `GET /api/attendance/today` - Current user's today attendance
- `GET /api/attendance/history` - Attendance history
- `GET /api/attendance/timesheet` - Timesheet view
- `GET /api/attendance/calendar` - Calendar view
- `POST /api/attendance/time-in` - Clock in
- `POST /api/attendance/time-out` - Clock out

### Leave Endpoints
- `GET /api/leaves` - List leave requests
- `POST /api/leaves` - Submit leave request
- `GET /api/leaves/{id}` - Get leave details
- `PUT /api/leaves/{id}/status` - Update leave status
- `DELETE /api/leaves/{id}` - Cancel leave request
- `GET /api/leaves/statistics` - Leave statistics

## Database Schema

### Users Table
- Employee information
- Authentication credentials
- Role management (admin/employee)
- Personal details

### Attendance Table
- Time-in/Time-out records
- Date tracking
- Leave association
- Status management

### Leaves Table
- Leave type and reason
- Date range (start/end date)
- Status (pending/approved/rejected)
- Approval tracking

## Project Structure

```
attendance-system/
├── backend/                # Laravel backend
│   ├── app/
│   │   ├── Http/
│   │   │   └── Controllers/
│   │   └── Models/
│   ├── database/
│   │   ├── migrations/
│   │   └── seeders/
│   ├── routes/
│   │   └── api.php
│   └── ...
└── frontend/               # Vue.js frontend
    ├── src/
    │   ├── components/
    │   ├── views/
    │   ├── router/
    │   ├── services/
    │   └── stores/
    └── ...
```

## Security

- Authentication via Laravel Sanctum
- CSRF protection enabled
- Password hashing with bcrypt
- Role-based access control
- API token management

## License

This project is licensed under the MIT License.

## Support

For support, please open an issue in the GitHub repository.

## Acknowledgments

- Laravel Framework
- Vue.js
- Admin LTE
- Bootstrap
- All contributors and open-source libraries used in this project

