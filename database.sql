CREATE DATABASE IF NOT EXISTS elearning_db;
USE elearning_db;

-- Users table
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    full_name VARCHAR(100),
    role ENUM('student', 'admin') DEFAULT 'student',
    profile_image VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- Courses table
CREATE TABLE courses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    title VARCHAR(200) NOT NULL,
    description TEXT,
    instructor VARCHAR(100),
    category VARCHAR(50),
    price DECIMAL(10,2) DEFAULT 0,
    duration INT,
    image_url VARCHAR(255),
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- User courses (enrollment)
CREATE TABLE user_courses (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    course_id INT,
    progress INT DEFAULT 0,
    enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id),
    FOREIGN KEY (course_id) REFERENCES courses(id)
);

-- Chart data (for analytics)
CREATE TABLE chart_data (
    id INT PRIMARY KEY AUTO_INCREMENT,
    month VARCHAR(20),
    enrollments INT,
    revenue DECIMAL(10,2)
);

-- Insert sample data
INSERT INTO users (username, email, password, full_name, role) VALUES
('admin', 'admin@elearning.com', '$2y$10$YourHashedPasswordHere', 'Admin User', 'admin'),
('student1', 'student1@email.com', '$2y$10$YourHashedPasswordHere', 'John Doe', 'student');

INSERT INTO courses (title, description, instructor, category, price, duration) VALUES
('Web Development', 'Learn HTML, CSS, JavaScript and PHP', 'Jane Smith', 'Technology', 49.99, 40),
('Data Science', 'Python, Machine Learning and AI', 'Dr. Alex Johnson', 'Data Science', 79.99, 60),
('Graphic Design', 'Adobe Photoshop and Illustrator', 'Sarah Wilson', 'Design', 39.99, 30),
('Business Marketing', 'Digital Marketing Strategies', 'Mike Brown', 'Business', 59.99, 45);

INSERT INTO chart_data (month, enrollments, revenue) VALUES
('Jan', 120, 4500.00),
('Feb', 150, 5200.00),
('Mar', 180, 6100.00),
('Apr', 200, 6800.00),
('May', 230, 7500.00),
('Jun', 250, 8200.00);

-- Reviews table
CREATE TABLE reviews (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    course_id INT,
    rating INT CHECK (rating >= 1 AND rating <= 5),
    comment TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
    INDEX idx_course_rating (course_id, rating)
);

-- Activity logs table
CREATE TABLE activity_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    activity_type VARCHAR(50) NOT NULL,
    ip_address VARCHAR(45),
    user_agent TEXT,
    timestamp TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_user_activity (user_id, activity_type, timestamp)
);

-- Keep-alive table for session management
CREATE TABLE keepalive_logs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT,
    session_id VARCHAR(255),
    last_active TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    INDEX idx_session_keepalive (session_id, last_active)
);