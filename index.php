<?php
session_start();
require_once 'config.php';

// If user is already logged in, redirect to home page
if (isset($_SESSION['user_id'])) {
    header('Location: home.php');
    exit();
}

// Fetch featured courses for the landing page
$featured_courses = $conn->query("SELECT * FROM courses ORDER BY RAND() LIMIT 6");
$stats = $conn->query("
    SELECT 
        (SELECT COUNT(*) FROM users) as total_users,
        (SELECT COUNT(*) FROM courses) as total_courses,
        (SELECT COUNT(*) FROM user_courses) as total_enrollments,
        (SELECT AVG(rating) FROM reviews WHERE rating > 0) as avg_rating
")->fetch_assoc();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Learning Platform - Learn Anything, Anytime, Anywhere</title>
    <meta name="description" content="Learn new skills with our comprehensive e-learning platform. Browse thousands of courses in technology, business, design, and more.">
    <meta name="keywords" content="e-learning, online courses, learn online, education, skills development">
    
    <!-- Open Graph Meta Tags for Social Media -->
    <meta property="og:title" content="E-Learning Platform">
    <meta property="og:description" content="Learn new skills with our comprehensive e-learning platform.">
    <meta property="og:image" content="https://example.com/images/og-image.jpg">
    <meta property="og:url" content="https://example.com">
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="assets/favicon.ico">
    
    <!-- CSS -->

    <link rel="stylesheet" href="css/css/style_index.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&family=Open+Sans:wght@400;600&display=swap" rel="stylesheet">
</head>
<body>
    <!-- Header for Landing Page -->
    <header class="landing-header">
        <nav class="landing-nav">
            <div class="nav-container">
                <div class="nav-brand">
                    <a href="index.php">
                        <i class="fas fa-graduation-cap"></i>
                        <span>E-Learn</span>
                    </a>
                </div>
                
                <div class="nav-toggle" id="landingNavToggle">
                    <i class="fas fa-bars"></i>
                </div>
                
                <ul class="nav-menu" id="landingNavMenu">
                    <li><a href="#home">Home</a></li>
                    <li><a href="#courses">Courses</a></li>
                    <li><a href="#features">Features</a></li>
                    <li><a href="#testimonials">Testimonials</a></li>
                    <li><a href="#about">About</a></li>
                    <li class="nav-cta">
                        <a href="login.php" class="btn btn-outline">Login</a>
                        <a href="register.php" class="btn btn-primary">Get Started</a>
                    </li>
                </ul>
            </div>
        </nav>
    </header>

    <!-- Hero Section -->
    <section class="hero" id="home">
        <div class="hero-container">
            <div class="hero-content">
                <div class="hero-badge">
                    <i class="fas fa-star"></i>
                    <span>Trusted by <?php echo number_format($stats['total_users']); ?>+ learners</span>
                </div>
                
                <h1 class="hero-title">
                    Learn <span class="highlight">New Skills</span> Online With Our E-Learning Platform
                </h1>
                
                <p class="hero-description">
                    Access thousands of courses in technology, business, design, and more. 
                    Learn at your own pace, from anywhere in the world.
                </p>
                
                <div class="hero-actions">
                    <a href="register.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-rocket"></i> Start Learning Free
                    </a>
                    <a href="#courses" class="btn btn-outline btn-lg">
                        <i class="fas fa-play-circle"></i> View Courses
                    </a>
                </div>
                
                <div class="hero-stats">
                    <div class="stat-item">
                        <div class="stat-number"><?php echo number_format($stats['total_courses']); ?>+</div>
                        <div class="stat-label">Courses</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo number_format($stats['total_users']); ?>+</div>
                        <div class="stat-label">Students</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo number_format($stats['total_enrollments']); ?>+</div>
                        <div class="stat-label">Enrollments</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number"><?php echo number_format($stats['avg_rating'], 1); ?>/5</div>
                        <div class="stat-label">Avg Rating</div>
                    </div>
                </div>
            </div>
            
            <div class="hero-image">
                <div class="image-container">
                    <div class="floating-card card-1">
                        <i class="fas fa-video"></i>
                        <span>Video Lessons</span>
                    </div>
                    <div class="floating-card card-2">
                        <i class="fas fa-certificate"></i>
                        <span>Certificates</span>
                    </div>
                    <div class="floating-card card-3">
                        <i class="fas fa-users"></i>
                        <span>Community</span>
                    </div>
                    <img src="https://images.unsplash.com/photo-1522202176988-66273c2fd55f?ixlib=rb-4.0.3&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&w=1471&q=80" alt="Students learning online">
                </div>
            </div>
        </div>
    </section>

    <!-- Trusted By Section -->
    <section class="trusted-by">
        <div class="container">
            <p class="trusted-label">Trusted by companies worldwide</p>
            <div class="company-logos">
                <div class="logo-item"><i class="fab fa-google"></i> Google</div>
                <div class="logo-item"><i class="fab fa-microsoft"></i> Microsoft</div>
                <div class="logo-item"><i class="fab fa-amazon"></i> Amazon</div>
                <div class="logo-item"><i class="fab fa-apple"></i> Apple</div>
                <div class="logo-item"><i class="fab fa-spotify"></i> Spotify</div>
            </div>
        </div>
    </section>

    <!-- Featured Courses Section -->
    <section class="featured-courses" id="courses">
        <div class="container">
            <div class="section-header">
                <h2 class="section-title">Featured Courses</h2>
                <p class="section-subtitle">Discover our most popular courses</p>
                <a href="register.php" class="view-all">View All Courses <i class="fas fa-arrow-right"></i></a>
            </div>
            
            <div class="courses-grid">
                <?php while($course = $featured_courses->fetch_assoc()): ?>
                <div class="course-card">
                    <div class="course-badge">Featured</div>
                    <div class="course-image" style="background-color: <?php echo getRandomColor(); ?>;">
                        <i class="fas <?php echo getCourseIcon($course['category']); ?>"></i>
                    </div>
                    <div class="course-content">
                        <div class="course-category"><?php echo $course['category']; ?></div>
                        <h3 class="course-title"><?php echo htmlspecialchars($course['title']); ?></h3>
                        <p class="course-description"><?php echo truncateText(htmlspecialchars($course['description']), 100); ?></p>
                        
                        <div class="course-meta">
                            <span><i class="fas fa-user"></i> <?php echo $course['instructor']; ?></span>
                            <span><i class="fas fa-clock"></i> <?php echo $course['duration']; ?>h</span>
                        </div>
                        
                        <div class="course-rating">
                            <div class="stars">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                <i class="fas fa-star <?php echo $i <= 4 ? 'filled' : ''; ?>"></i>
                                <?php endfor; ?>
                            </div>
                            <span class="rating-value">4.5</span>
                            <span class="reviews">(128 reviews)</span>
                        </div>
                        
                        <div class="course-footer">
                            <div class="course-price">
                                <?php if($course['price'] > 0): ?>
                                <span class="current-price">$<?php echo number_format($course['price'], 2); ?></span>
                                <?php else: ?>
                                <span class="free">Free</span>
                                <?php endif; ?>
                            </div>
                            <a href="register.php" class="btn-enroll">Enroll Now</a>
                        </div>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features" id="features">
        <div class="container">
            <div class="section-header center">
                <h2 class="section-title">Why Choose Our Platform?</h2>
                <p class="section-subtitle">Experience the best in online learning</p>
            </div>
            
            <div class="features-grid">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-laptop-code"></i>
                    </div>
                    <h3>Learn Anywhere</h3>
                    <p>Access courses from any device - desktop, tablet, or mobile. Learn at your convenience.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-certificate"></i>
                    </div>
                    <h3>Certificates</h3>
                    <p>Earn recognized certificates upon course completion to boost your career.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-chalkboard-teacher"></i>
                    </div>
                    <h3>Expert Instructors</h3>
                    <p>Learn from industry experts with years of practical experience.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-comments"></i>
                    </div>
                    <h3>Community Support</h3>
                    <p>Join discussion forums and connect with fellow learners worldwide.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-clock"></i>
                    </div>
                    <h3>Lifetime Access</h3>
                    <p>Get lifetime access to course materials and future updates.</p>
                </div>
                
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="fas fa-headset"></i>
                    </div>
                    <h3>24/7 Support</h3>
                    <p>Get help whenever you need it with our round-the-clock support team.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works Section -->
    <section class="how-it-works">
        <div class="container">
            <div class="section-header center">
                <h2 class="section-title">How It Works</h2>
                <p class="section-subtitle">Start learning in 3 easy steps</p>
            </div>
            
            <div class="steps">
                <div class="step">
                    <div class="step-number">1</div>
                    <div class="step-icon">
                        <i class="fas fa-user-plus"></i>
                    </div>
                    <h3>Create Account</h3>
                    <p>Sign up for free in just 30 seconds</p>
                </div>
                
                <div class="step-connector"></div>
                
                <div class="step">
                    <div class="step-number">2</div>
                    <div class="step-icon">
                        <i class="fas fa-book-open"></i>
                    </div>
                    <h3>Choose Course</h3>
                    <p>Browse our catalog and pick your course</p>
                </div>
                
                <div class="step-connector"></div>
                
                <div class="step">
                    <div class="step-number">3</div>
                    <div class="step-icon">
                        <i class="fas fa-graduation-cap"></i>
                    </div>
                    <h3>Start Learning</h3>
                    <p>Begin your learning journey immediately</p>
                </div>
            </div>
            
            <div class="cta-center">
                <a href="register.php" class="btn btn-primary btn-lg">
                    <i class="fas fa-play"></i> Start Learning Now
                </a>
            </div>
        </div>
    </section>

    <!-- Testimonials Section -->
    <section class="testimonials" id="testimonials">
        <div class="container">
            <div class="section-header center">
                <h2 class="section-title">What Our Students Say</h2>
                <p class="section-subtitle">Hear from our successful learners</p>
            </div>
            
            <div class="testimonials-slider">
                <div class="testimonial-card">
                    <div class="testimonial-content">
                        <p>"This platform changed my career. I went from a junior developer to a senior position in just 6 months!"</p>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">
                            <img src="https://randomuser.me/api/portraits/men/32.jpg" alt="Alex Johnson">
                        </div>
                        <div class="author-info">
                            <h4>Alex Johnson</h4>
                            <p>Software Developer at Google</p>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-card">
                    <div class="testimonial-content">
                        <p>"The quality of courses is outstanding. The instructors are knowledgeable and the content is always up-to-date."</p>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">
                            <img src="https://randomuser.me/api/portraits/women/44.jpg" alt="Sarah Wilson">
                        </div>
                        <div class="author-info">
                            <h4>Sarah Wilson</h4>
                            <p>UX Designer at Apple</p>
                        </div>
                    </div>
                </div>
                
                <div class="testimonial-card">
                    <div class="testimonial-content">
                        <p>"Flexible learning schedule and excellent support. Perfect for working professionals!"</p>
                    </div>
                    <div class="testimonial-author">
                        <div class="author-avatar">
                            <img src="https://randomuser.me/api/portraits/men/67.jpg" alt="Michael Chen">
                        </div>
                        <div class="author-info">
                            <h4>Michael Chen</h4>
                            <p>Data Scientist at Amazon</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Pricing Section -->
    <section class="pricing">
        <div class="container">
            <div class="section-header center">
                <h2 class="section-title">Simple, Transparent Pricing</h2>
                <p class="section-subtitle">Choose the plan that's right for you</p>
            </div>
            
            <div class="pricing-cards">
                <div class="pricing-card">
                    <div class="pricing-header">
                        <h3>Free</h3>
                        <div class="price">
                            <span class="currency">$</span>
                            <span class="amount">0</span>
                            <span class="period">/month</span>
                        </div>
                        <p>Perfect for getting started</p>
                    </div>
                    
                    <div class="pricing-features">
                        <ul>
                            <li><i class="fas fa-check"></i> Access to 50+ free courses</li>
                            <li><i class="fas fa-check"></i> Community support</li>
                            <li><i class="fas fa-check"></i> Basic learning materials</li>
                            <li><i class="fas fa-times"></i> Certificates</li>
                            <li><i class="fas fa-times"></i> Premium courses</li>
                            <li><i class="fas fa-times"></i> 1-on-1 support</li>
                        </ul>
                    </div>
                    
                    <div class="pricing-footer">
                        <a href="register.php" class="btn btn-outline">Get Started</a>
                    </div>
                </div>
                
                <div class="pricing-card popular">
                    <div class="popular-badge">Most Popular</div>
                    <div class="pricing-header">
                        <h3>Pro</h3>
                        <div class="price">
                            <span class="currency">$</span>
                            <span class="amount">19</span>
                            <span class="period">/month</span>
                        </div>
                        <p>Best for serious learners</p>
                    </div>
                    
                    <div class="pricing-features">
                        <ul>
                            <li><i class="fas fa-check"></i> All free features</li>
                            <li><i class="fas fa-check"></i> Access to all courses</li>
                            <li><i class="fas fa-check"></i> Downloadable certificates</li>
                            <li><i class="fas fa-check"></i> Project files & resources</li>
                            <li><i class="fas fa-check"></i> Priority support</li>
                            <li><i class="fas fa-times"></i> 1-on-1 mentoring</li>
                        </ul>
                    </div>
                    
                    <div class="pricing-footer">
                        <a href="register.php" class="btn btn-primary">Get Started</a>
                    </div>
                </div>
                
                <div class="pricing-card">
                    <div class="pricing-header">
                        <h3>Enterprise</h3>
                        <div class="price">
                            <span class="currency">$</span>
                            <span class="amount">49</span>
                            <span class="period">/month</span>
                        </div>
                        <p>For teams and organizations</p>
                    </div>
                    
                    <div class="pricing-features">
                        <ul>
                            <li><i class="fas fa-check"></i> All Pro features</li>
                            <li><i class="fas fa-check"></i> 1-on-1 mentoring</li>
                            <li><i class="fas fa-check"></i> Custom learning paths</li>
                            <li><i class="fas fa-check"></i> Team analytics</li>
                            <li><i class="fas fa-check"></i> Dedicated account manager</li>
                            <li><i class="fas fa-check"></i> Custom integration</li>
                        </ul>
                    </div>
                    
                    <div class="pricing-footer">
                        <a href="register.php" class="btn btn-outline">Contact Sales</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="faq" id="about">
        <div class="container">
            <div class="section-header center">
                <h2 class="section-title">Frequently Asked Questions</h2>
                <p class="section-subtitle">Find answers to common questions</p>
            </div>
            
            <div class="faq-grid">
                <div class="faq-item">
                    <div class="faq-question">
                        <h3>How do I get started?</h3>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Simply click the "Get Started" button and create your free account. You'll have immediate access to our free courses.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <h3>Are the certificates recognized?</h3>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Yes, our certificates are recognized by thousands of companies worldwide and can be shared on LinkedIn and other professional networks.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <h3>Can I learn at my own pace?</h3>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Absolutely! All courses are self-paced. You can learn whenever and wherever you want.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <h3>What if I need help?</h3>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>We offer 24/7 support through our help center, community forums, and dedicated support team for premium members.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <h3>Can I cancel my subscription?</h3>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Yes, you can cancel your subscription at any time. You'll continue to have access until the end of your billing period.</p>
                    </div>
                </div>
                
                <div class="faq-item">
                    <div class="faq-question">
                        <h3>Do you offer team discounts?</h3>
                        <i class="fas fa-chevron-down"></i>
                    </div>
                    <div class="faq-answer">
                        <p>Yes, we offer special pricing for teams and organizations. Contact our sales team for customized plans.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="cta-section">
        <div class="container">
            <div class="cta-content">
                <h2>Ready to Start Your Learning Journey?</h2>
                <p>Join thousands of learners who have transformed their careers with our platform.</p>
                <div class="cta-buttons">
                    <a href="register.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-user-plus"></i> Sign Up Free
                    </a>
                    <a href="#courses" class="btn btn-outline btn-lg">
                        <i class="fas fa-play-circle"></i> Browse Courses
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="landing-footer">
        <div class="footer-container">
            <div class="footer-main">
                <div class="footer-col">
                    <div class="footer-brand">
                        <a href="index.php">
                            <i class="fas fa-graduation-cap"></i>
                            <span>E-Learn</span>
                        </a>
                    </div>
                    <p>Learn new skills with our comprehensive e-learning platform. Access thousands of courses anywhere, anytime.</p>
                    <div class="social-links">
                        <a href="#"><i class="fab fa-facebook"></i></a>
                        <a href="#"><i class="fab fa-twitter"></i></a>
                        <a href="#"><i class="fab fa-instagram"></i></a>
                        <a href="#"><i class="fab fa-linkedin"></i></a>
                        <a href="#"><i class="fab fa-youtube"></i></a>
                    </div>
                </div>
                
                <div class="footer-col">
                    <h3>Platform</h3>
                    <ul>
                        <li><a href="#home">Home</a></li>
                        <li><a href="#courses">Courses</a></li>
                        <li><a href="#features">Features</a></li>
                        <li><a href="#testimonials">Testimonials</a></li>
                        <li><a href="#about">About Us</a></li>
                    </ul>
                </div>
                
                <div class="footer-col">
                    <h3>Resources</h3>
                    <ul>
                        <li><a href="#">Blog</a></li>
                        <li><a href="#">Help Center</a></li>
                        <li><a href="#">Careers</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Terms of Service</a></li>
                    </ul>
                </div>
                
                <div class="footer-col">
                    <h3>Contact Us</h3>
                    <ul class="contact-info">
                        <li><i class="fas fa-envelope"></i> support@elearning.com</li>
                        <li><i class="fas fa-phone"></i> (123) 456-7890</li>
                        <li><i class="fas fa-map-marker-alt"></i> 123 Learning Street, Education City</li>
                    </ul>
                    <div class="newsletter">
                        <h4>Stay Updated</h4>
                        <form class="newsletter-form">
                            <input type="email" placeholder="Enter your email">
                            <button type="submit"><i class="fas fa-paper-plane"></i></button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; 2024 E-Learning Platform. All rights reserved.</p>
                <div class="footer-links">
                    <a href="#">Privacy Policy</a>
                    <a href="#">Terms of Service</a>
                    <a href="#">Cookie Policy</a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Back to Top Button -->
    <button id="backToTop" class="back-to-top">
        <i class="fas fa-chevron-up"></i>
    </button>

    <!-- JavaScript -->
    <script src="js/script.js"></script>
    <script src="js/index.js"></script>
</body>
</html>

<?php
// Helper functions
function getRandomColor() {
    $colors = ['#4a6fa5', '#166088', '#4fc3a1', '#ff9800', '#9c27b0', '#673ab7'];
    return $colors[array_rand($colors)];
}

function getCourseIcon($category) {
    $icons = [
        'Technology' => 'fa-laptop-code',
        'Business' => 'fa-chart-line',
        'Design' => 'fa-paint-brush',
        'Science' => 'fa-flask',
        'Data Science' => 'fa-database',
        'Marketing' => 'fa-bullhorn',
        'Finance' => 'fa-chart-pie'
    ];
    return $icons[$category] ?? 'fa-book';
}

function truncateText($text, $length) {
    if (strlen($text) > $length) {
        return substr($text, 0, $length) . '...';
    }
    return $text;
}
?>