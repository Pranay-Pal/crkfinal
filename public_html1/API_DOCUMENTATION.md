# API Documentation

This document provides detailed information about the authentication API endpoints, their request parameters, and response structures.

## Base URL
The base URL for all endpoints is your application's root URL followed by the controller name.
Example: `http://your-school-domain.com/api_auth`

---

## 1. User Login

Authenticates a user and returns a JWT token along with user details. This endpoint supports all user types (Super Admin, Admin, Teacher, Accountant, Librarian, Parent, Student, etc.).

*   **URL:** `/login`
*   **Method:** `POST`
*   **Content-Type:** `application/json`

### Request Header
| Key | Value |
|---|---|
| Content-Type | application/json |

### Request Body
| Parameter | Type | Required | Description |
|---|---|---|---|
| `email` | string | Yes | The registered email address of the user. |
| `password` | string | Yes | The user's password. |

**Example Request:**
```json
{
    "email": "student@example.com",
    "password": "your_password"
}
```

### Success Response
**Code:** `200 OK`

The response includes a `token` (JWT) which should be used for subsequent authenticated requests (though currently not enforced on other endpoints properly without middleware, valid for 30 days).

```json
{
    "status": true,
    "message": "Login Successful",
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9.eyJpYXQiOjE3MDY1...",
    "data": {
        "user_id": "25",
        "name": "John Doe",
        "email": "student@example.com",
        "mobile_no": "+1234567890",
        "photo": "http://your-domain.com/uploads/images/student/photo.jpg",
        "role": "student",
        "role_id": "7",
        "branch_id": "1",
        "session_id": "1",
        "enroll_id": "10",       
        "student_id": "25"       
    }
}
```

### Response Field Descriptions

| Field | Type | Description |
|---|---|---|
| `status` | boolean | `true` indicates successful login. |
| `message` | string | Success message. |
| `token` | string | JWT Token valid for 30 days. |
| `data` | object | Object containing user details. |
| `data.user_id` | string | The unique ID from the `login_credential` table. |
| `data.name` | string | Full name of the user. |
| `data.email` | string | Email address of the user. |
| `data.mobile_no` | string | Contact number of the user. |
| `data.photo` | string | Full URL to the user's profile picture. |
| `data.role` | string | The generic user type. Possible values: <br> • `student` <br> • `parent` <br> • `staff` (includes Admin, Teacher, Accountant, etc.) |
| `data.role_id` | string | The specific role ID. See **Role ID Mapping** below. |
| `data.branch_id` | string | The ID of the branch/school the user belongs to. |
| `data.session_id` | string | The current academic session ID. |
| `data.enroll_id` | string | **(Student Only)** The enrollment ID for the current session. |
| `data.student_id` | string | **(Student Only)** The permanent student ID. |

### Role ID Mapping
The `role_id` corresponds to specific user roles in the system:

| Role ID | Role Name | API `role` Value |
|---|---|---|
| `1` | Super Admin | `staff` |
| `2` | Admin | `staff` |
| `3` | Teacher | `staff` |
| `4` | Accountant | `staff` |
| `5` | Librarian | `staff` |
| `6` | Parent | `parent` |
| `7` | Student | `student` |
| `8` | Receptionist | `staff` |

### Error Responses

**Invalid Credentials:**
```json
{
    "status": false,
    "message": "Username/Password Incorrect"
}
```

**Inactive Account:**
```json
{
    "status": false,
    "message": "Inactive Account"
}
```

**Inactive School (SAAS):**
```json
{
    "status": false,
    "message": "Inactive School"
}
```

**Disabled Login (Student/Parent):**
```json
{
    "status": false,
    "message": "Parent/Student login has been disabled"
}
```

**Missing Parameters:**
```json
{
    "status": false,
    "message": "Email and Password are required"
}
```

---

## 2. Forgot Password

Initiates the password reset process by sending an email with a reset link.

*   **URL:** `/forgot_password`
*   **Method:** `POST`
*   **Content-Type:** `application/json`

### Request Body
| Parameter | Type | Required | Description |
|---|---|---|---|
| `username` | string | Yes | The registered email address of the user. |

**Example Request:**
```json
{
    "username": "student@example.com"
}
```

### Success Response
```json
{
    "status": true,
    "message": "Password reset link sent to your email"
}
```

### Error Response
```json
{
    "status": false,
    "message": "Username/Email not found"
}
```

---

## 3. Logout

Destroys the current user session on the server side. Note that usually with JWT, stateless logout is handled on the client, but this endpoint clears CodeIgniter session data if used.

*   **URL:** `/logout`
*   **Method:** `POST`

### Success Response
```json
{
    "status": true,
    "message": "Logged out successfully"
}
```

---

## 4. User Registration & Management

This section details the endpoints for registering new users. The process uses a **Dual-Table** structure:
1. **Profile Table** (`staff`, `student`, `parent`) stores personal details.
2. **Credential Table** (`login_credential`) stores authentication details.

### 4.1. Register Employee (Staff)
Creates administrative users, teachers, and other staff.

*   **URL:** `api/employee/create`
*   **Method:** `POST`
*   **Auth Required:** Yes (Super Admin or Admin)
*   **Headers:**
    *   `Authorization`: `Bearer <token>`

*   **Request Body:**

| Field | Type | Required | Description |
| :--- | :--- | :--- | :--- |
| `name` | String | Yes | Full name of the employee |
| `role_id` | Integer | Yes | 1-5, 8, etc. (See Roles table) |
| `email` | String | Yes | Must be unique (used as username) |
| `mobileno` | String | Yes | Mobile number |
| `designation_id` | Integer | Yes | ID from `designation` table |
| `department_id` | Integer | Yes | ID from `department` table |
| `joining_date` | Date | Yes | YYYY-MM-DD |
| `qualification` | String | No | e.g., "PhD", "Masters" |
| `password` | String | Yes | Min 4 chars |
| `branch_id` | Integer | Conditional | Required if Super Admin |
| `gender` | String | Yes | 'male', 'female' |

*   **Success Response:**

```json
{
    "status": true,
    "message": "Employee created successfully",
    "staff_id": 45,
    "user_id": 45
}
```

### 4.2. Register Student
Creates a student profile, an enrollment record, and links to a parent.

*   **URL:** `api/student/create`
*   **Method:** `POST`
*   **Auth Required:** Yes (Admin, Teacher, Staff)
*   **Headers:**
    *   `Authorization`: `Bearer <token>`

*   **Request Body:**

| Field | Type | Required | Description |
| :--- | :--- | :--- | :--- |
| `first_name` | String | Yes | |
| `last_name` | String | Yes | |
| `class_id` | Integer | Yes | ID of the class |
| `section_id` | Integer | Yes | ID of the section |
| `register_no` | String | Yes | Unique registration number |
| `roll` | Integer | Yes | Roll number in class |
| `admission_date` | Date | Yes | YYYY-MM-DD |
| `parent_id` | Integer | No | ID of existing parent. If null, provide guardian details. |
| `year_id` | Integer | Yes | Academic Year ID |
| `branch_id` | Integer | Conditional | Required if Super Admin |
| *Guardian Fields* | | | *Required if `parent_id` is null* |
| `grd_name` | String | No | Guardian Name |
| `grd_relation` | String | No | e.g., "Father", "Mother" |
| `grd_mobileno` | String | No | |
| `grd_username` | String | No | For parent login |
| `grd_password` | String | No | For parent login |

*   **Success Response:**

```json
{
    "status": true,
    "message": "Student created successfully",
    "student_id": 102,
    "enroll_id": 560
}
```

### 4.3. Register Parent
Creates a standalone parent user (Role 6).

*   **URL:** `api/parent/create`
*   **Method:** `POST`
*   **Auth Required:** Yes (Admin, Staff)
*   **Headers:**
    *   `Authorization`: `Bearer <token>`

*   **Request Body:**

| Field | Type | Required | Description |
| :--- | :--- | :--- | :--- |
| `name` | String | Yes | |
| `relation` | String | Yes | Father, Mother, etc. |
| `occupation` | String | Yes | |
| `income` | Number | No | |
| `mobileno` | String | Yes | |
| `email` | String | No | |
| `username` | String | Yes | Unique login username |
| `password` | String | Yes | |
| `branch_id` | Integer | Conditional | Required if Super Admin |

*   **Success Response:**

```json
{
    "status": true,
    "message": "Parent created successfully",
    "parent_id": 88
}
```


---

## 5. Parent APIs

These APIs are designed for the Parent Application to fetch child-related information.

*   **Auth Required:** Yes (Role 6 - Parent)
*   **Headers:**
    *   `Authorization`: `Bearer <token>`

### 5.1. Get My Children
Retrieves a list of children associated with the logged-in parent.

*   **URL:** `api_parent/my_children`
*   **Method:** `GET`

*   **Success Response:**
```json
{
    "status": true,
    "data": [
        {
            "id": "1",
            "photo": "http://domain.com/uploads/images/student/student_1.jpg",
            "fullname": "John Doe",
            "class_name": "Class 1",
            "section_name": "A"
        }
    ]
}
```

### 5.2. Child Dashboard
Retrieves dashboard information for a specific child, including attendance, fee progress, and recent homework.

*   **URL:** `api_parent/dashboard`
*   **Method:** `GET` or `POST`

*   **Parameters:**

| Parameter | Type | Required | Description |
|---|---|---|---|
| `student_id` | int | Yes | The ID of the student (child) to fetch data for. |

*   **Success Response:**
```json
{
    "status": true,
    "data": {
        "student": {
            "id": "1",
            "fullname": "John Doe",
            "class_name": "Class 1",
            "section_name": "A",
            "photo": "http://domain.com/uploads/images/student/student_1.jpg"
        },
        "attendance": {
            "present": 45,
            "absent": 2,
            "late": 1,
            "half_day": 0,
            "percentage": "95.50"
        },
        "fees": {
            "percentage": "60",
            "total_amount": 5000,
            "total_paid": 3000,
            "total_discount": 0,
            "total_due": 2000
        },
        "homework": [
            {
                "id": "101",
                "subject_name": "Mathematics",
                "date_of_homework": "2023-10-25",
                "date_of_submission": "2023-10-27",
                "description": "Solve exercise 5.1"
            }
        ]
    }
}
```

### 5.3. Get Teachers List
**Endpoint:** `GET /api_parent/teachers`
**Description:** Retrieves a list of teachers assigned to the student's class and section.

### Parameters
| Parameter | Type | Required | Description |
| :--- | :--- | :--- | :--- |
| student_id | int | Yes | The ID of the student. |

### Response (Success 200)
```json
{
    "status": true,
    "data": [
        {
            "id": "1",
            "name": "Teacher Name",
            "department": "Department Name",
            "designation": "Designation Name",
            "photo": "http://domain.com/uploads/images/staff/photo.jpg",
            "email": "teacher@email.com",   // Optional: Hidden based on school settings
            "mobile_no": "1234567890",       // Optional: Hidden based on school settings
            "subject_name": "Mathematics"
        }
    ]
}
```

### 5.4. Get Subjects List
**Endpoint:** `GET /api_parent/subjects`
**Description:** Retrieves a list of subjects assigned to the student's class and section.

### Parameters
| Parameter | Type | Required | Description |
| :--- | :--- | :--- | :--- |
| student_id | int | Yes | The ID of the student. |

### Response (Success 200)
```json
{
    "status": true,
    "data": [
        {
            "subject_id": "1",
            "name": "Mathematics",
            "code": "MATH101"
        },
        {
            "subject_id": "2",
            "name": "Physics",
            "code": "PHY101"
        }
    ]
}
```

### 5.5. Get Class Schedule
**Endpoint:** `GET /api_parent/class_schedule`
**Description:** Retrieves the weekly class schedule (timetable) for the student.

### Parameters
| Parameter | Type | Required | Description |
| :--- | :--- | :--- | :--- |
| student_id | int | Yes | The ID of the student. |

### Response (Success 200)
```json
{
    "status": true,
    "data": {
        "Monday": [
            {
                "subject_name": "Mathematics",
                "time_start": "09:00:00",
                "time_end": "10:00:00",
                "room_no": "101",
                "teacher_name": "Prof. Charles Xavier"
            }
        ],
        "Tuesday": [
            {
                 "subject_name": "Physics",
                 "time_start": "09:00:00",
                 "time_end": "10:00:00",
                 "room_no": "102",
                 "teacher_name": "Dr. Strings"
            }
        ]
    }
}
```

### 5.6. Attachments
**Endpoint**: `GET /api_parent/attachments`
**Description:** Retrieves a list of attachments uploaded for the student's class.

**Parameters**: `student_id` (Query Param)

**Response**:
```json
{
    "status": true,
    "data": [
        {
            "id": "1",
            "title": "Module 1 Notes",
            "type_name": "PDF",
            "subject_name": "Mathematics",
            "uploader_name": "Teacher Name",
            "remarks": "Read carefully",
            "date": "2023-10-01",
            "file_url": "http://domain.com/uploads/attachments/encrypted_name.pdf"
        }
    ]
}
```

### 5.7. Library Books List
**Endpoint**: `GET /api_parent/book_list`
**Description:** Retrieves a list of all books available in the library.

**Parameters**: `student_id` (Query Param)

**Response**:
```json
{
    "status": true,
    "data": [
        {
            "id": "101",
            "title": "Harry Potter",
            "author": "J.K. Rowling",
            "isbn_no": "978-3-16-148410-0",
            "total_stock": "10",
            "cover_url": "http://domain.com/uploads/book_cover/HP.jpg"
        }
    ]
}
```

### 5.8. Issued Books
**Endpoint**: `GET /api_parent/book_issued`
**Description:** Retrieves a list of books currently issued to the student.

**Parameters**: `student_id` (Query Param)

**Response**:
```json
{
    "status": true,
    "data": [
        {
            "id": "5",
            "book_id": "101",
            "title": "Harry Potter",
            "date_of_issue": "2023-10-01",
            "date_of_expiry": "2023-10-15",
            "status": "0" 
        }
    ]
}
```

### 5.9. Leave Request
**Endpoint**: `/api_parent/leave_request`
**Description:** Manage student leave requests.
**Method**: `GET` (List) | `POST` (Create)

**Parameters (GET)**: `student_id` (Query Param)
**Parameters (POST Body)**:
- `student_id`: Integer (Required)
- `leave_category`: Integer (Reason ID, Required)
- `start_date`: Date (YYYY-MM-DD, Required)
- `end_date`: Date (YYYY-MM-DD, Required)
- `reason`: String (Optional)
- `attachment_file`: File (Optional)

**Response (GET)**:
```json
{
    "status": true,
    "data": [
        {
            "id": "10",
            "category_name": "Medical",
            "start_date": "2023-10-10",
            "end_date": "2023-10-12",
            "reason": "Fever",
            "status": "1" // 1: Pending, 2: Approved, 3: Rejected
        }
    ]
}
```

### 5.10. Homework List
**Endpoint**: `GET /api_parent/homework`
**Description:** Retrieves a comprehensive list of homework with status.

**Parameters**: `student_id` (Query Param)

**Response**:
```json
{
    "status": true,
    "data": [
        {
            "id": "202",
            "subject_name": "English",
            "date_of_homework": "2023-10-25",
            "date_of_submission": "2023-10-28",
            "status": "Pending", // Pending, Submitted, Evaluated
            "label": "danger"    // UI hint
        }
    ]
}
```

