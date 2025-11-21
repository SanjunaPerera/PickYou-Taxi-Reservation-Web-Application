<?php
include 'config.php';
// Homepage doesn't require authentication
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>PickYou - Your Reliable Ride Partner</title>

    <!-- Favicon -->
    <link rel="icon" href="https://www.codewithfaraz.com/tools/placeholder?size=32x32&bgColor=005a9c&textColor=f8f9fa&text=PY" type="image/png">

    <!-- Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&family=Inter:wght@300;400;500&display=swap"
        rel="stylesheet">

    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css" />

    <!-- Plugin CSS -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    <link rel="stylesheet" href="https://unpkg.com/aos@2.3.1/dist/aos.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="css/style.css">
</head>

<body data-bs-spy="scroll" data-bs-target="#mainNavbar" data-bs-offset="100">

    <!-- 1. Navbar -->
    <nav id="mainNavbar" class="navbar navbar-expand-lg navbar-dark fixed-top">
        <div class="container">
            <a class="navbar-brand" href="#"><i class="fas fa-car"></i> PickYou</a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
                aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
                <span></span><span></span><span></span><span></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item"><a class="nav-link active" href="#hero">Home</a></li>
                    <li class="nav-item"><a class="nav-link" href="#services">Services</a></li>
                    <li class="nav-item"><a class="nav-link" href="#how-it-works">How It Works</a></li>
                    <li class="nav-item"><a class="nav-link" href="#testimonials">Testimonials</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
                    <li class="nav-item"><a class="nav-link" href="login.php">Login</a></li>
                </ul>
                <a href="register.php" class="btn btn-premium d-none d-lg-inline-block ms-lg-3">Sign Up</a>
            </div>
        </div>
    </nav>

    <!-- 2. Hero Section -->
    <section id="hero">
        <video autoplay muted loop id="hero-video"
            poster="https://images.unsplash.com/photo-1628947733273-cdae71c9bfd3?ixlib=rb-4.1.0&ixid=M3wxMjA3fDB8MHxwaG90by1wYWdlfHx8fGVufDB8fHx8fA%3D%3D&auto=format&fit=crop&q=80&w=1470">
            <source src="https://github.com/farazc60/Project-Images/raw/refs/heads/main/taxi-drive.mp4" type="video/mp4">
            Your browser does not support the video tag.
        </video>
        <div class="container hero-content" data-aos="fade-up">
            <h1 class="display-3"><span id="typed-hero"></span></h1>
            <p class="lead">Your trusted partner for safe, reliable, and affordable rides anytime, anywhere.</p>
            <div>
                <a href="#booking" class="btn btn-premium btn-lg">Book a Ride</a>
                <a href="#services" class="btn btn-premium-outline btn-lg ms-3">Learn More</a>
            </div>
        </div>
    </section>

    <!-- Ride Booking Form -->
    <section id="booking" class="section-padding">
        <div class="container">
            <div class="booking-form" data-aos="fade-up">
                <h3 class="text-center mb-4">Book Your Ride</h3>
                <form id="rideBookingForm">
                    <div class="row">
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="pickup">Pickup Location</label>
                                <input type="text" class="form-control" id="pickup" placeholder="Enter pickup location" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="dropoff">Drop-off Location</label>
                                <input type="text" class="form-control" id="dropoff" placeholder="Enter drop-off location" required>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-group">
                                <label for="rideType">Ride Type</label>
                                <select class="form-control" id="rideType" required>
                                    <option value="">Select ride type</option>
                                    <option value="economy">Economy</option>
                                    <option value="comfort">Comfort</option>
                                    <option value="premium">Premium</option>
                                    <option value="suv">SUV</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="row mt-3">
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="date">Date</label>
                                <input type="date" class="form-control" id="date" required>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group">
                                <label for="time">Time</label>
                                <input type="time" class="form-control" id="time" required>
                            </div>
                        </div>
                    </div>
                    <div class="text-center mt-4">
                        <button type="submit" class="btn btn-premium btn-lg">Book Now</button>
                    </div>
                </form>
            </div>
        </div>
    </section>

    <!-- 3. Services Section -->
    <section id="services" class="section-padding section-bg">
        <div class="container">
            <div class="section-title text-center" data-aos="fade-up">
                <p>OUR SERVICES</p>
                <h2>Ride Options for Every Need</h2>
            </div>
            <div class="row g-4">
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="service-card" data-tilt>
                        <div class="service-img-container">
                            <div class="service-img"
                                style="background-image: url('https://images.unsplash.com/photo-1549317661-bd32c8ce0db2?q=80&w=2070&auto=format&fit=crop');">
                            </div>
                        </div>
                        <div class="service-content">
                            <h4>Economy</h4>
                            <p>Affordable rides for everyday travel with comfortable seating for up to 4 passengers.</p>
                            <p class="price">Starting at Rs.500</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="service-card" data-tilt>
                        <div class="service-img-container">
                            <div class="service-img"
                                style="background-image: url('https://images.unsplash.com/photo-1552519507-da3b142c6e3d?q=80&w=2070&auto=format&fit=crop');">
                            </div>
                        </div>
                        <div class="service-content">
                            <h4>Comfort</h4>
                            <p>Extra legroom and premium vehicles for a more comfortable ride experience.</p>
                            <p class="price">Starting at Rs.1000</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="300">
                    <div class="service-card" data-tilt>
                        <div class="service-img-container">
                            <div class="service-img"
                                style="background-image: url('https://images.unsplash.com/photo-1549399542-7e3f8b79c341?q=80&w=2132&auto=format&fit=crop');">
                            </div>
                        </div>
                        <div class="service-content">
                            <h4>Premium</h4>
                            <p>Luxury vehicles with professional drivers for special occasions and business travel.</p>
                            <p class="price">Starting at Rs.1500</p>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="400">
                    <div class="service-card" data-tilt>
                        <div class="service-img-container">
                            <div class="service-img"
                                style="background-image: url('https://images.unsplash.com/photo-1519641471654-76ce0107ad1b?q=80&w=2071&auto=format&fit=crop');">
                            </div>
                        </div>
                        <div class="service-content">
                            <h4>SUV</h4>
                            <p>Spacious vehicles perfect for groups, airport transfers, and extra luggage.</p>
                            <p class="price">Starting at Rs.2000</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 4. How It Works Section -->
    <section id="how-it-works" class="section-padding">
        <div class="container">
            <div class="section-title text-center" data-aos="fade-up">
                <p>HOW IT WORKS</p>
                <h2>Book a Ride in 4 Easy Steps</h2>
            </div>
            <div class="row text-center">
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="step-box">
                        <div class="step-icon">
                            <i class="fas fa-map-marker-alt fa-3x text-primary"></i>
                        </div>
                        <h4 class="mt-4">1. Set Pickup</h4>
                        <p>Enter your pickup location or allow us to detect it automatically.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="step-box">
                        <div class="step-icon">
                            <i class="fas fa-route fa-3x text-primary"></i>
                        </div>
                        <h4 class="mt-4">2. Choose Destination</h4>
                        <p>Enter your drop-off location and select your preferred ride type.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="300">
                    <div class="step-box">
                        <div class="step-icon">
                            <i class="fas fa-car fa-3x text-primary"></i>
                        </div>
                        <h4 class="mt-4">3. Confirm Ride</h4>
                        <p>Review the fare estimate and confirm your booking with one tap.</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="400">
                    <div class="step-box">
                        <div class="step-icon">
                            <i class="fas fa-credit-card fa-3x text-primary"></i>
                        </div>
                        <h4 class="mt-4">4. Enjoy Your Ride</h4>
                        <p>Pay securely through the app and rate your driver after the trip.</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 5. Statistics Section -->
    <section id="stats" class="section-padding">
        <div class="container">
            <div class="row text-center">
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="100">
                    <div class="counter-box">
                        <div class="icon">
                            <i class="fas fa-users"></i>
                        </div>
                        <div class="counter" data-count="500000">0</div>
                        <p>Happy Customers</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="200">
                    <div class="counter-box">
                        <div class="icon">
                            <i class="fas fa-car"></i>
                        </div>
                        <div class="counter" data-count="15000">0</div>
                        <p>Registered Drivers</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="300">
                    <div class="counter-box">
                        <div class="icon">
                            <i class="fas fa-map-marked-alt"></i>
                        </div>
                        <div class="counter" data-count="120">0</div>
                        <p>Cities Covered</p>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6" data-aos="fade-up" data-aos-delay="400">
                    <div class="counter-box">
                        <div class="icon">
                            <i class="fas fa-star"></i>
                        </div>
                        <div class="counter" data-count="4.8">0</div>
                        <p>Average Rating</p>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 6. Testimonials Section -->
    <section id="testimonials" class="section-padding section-bg">
        <div class="container">
            <div class="section-title text-center" data-aos="fade-up">
                <p>TESTIMONIALS</p>
                <h2>What Our Customers Say</h2>
            </div>
            <div class="swiper testimonials-slider" data-aos="fade-up">
                <div class="swiper-wrapper">
                    <div class="swiper-slide">
                        <div class="testimonial-card">
                            <img src="https://randomuser.me/api/portraits/women/43.jpg" alt="Customer">
                            <div class="quote">"PickYou has completely transformed how I commute. The drivers are always
                                professional, and the app is so easy to use. I've been using it for over a year now and
                                couldn't be happier!"</div>
                            <div class="name">Dinakshi Perera</div>
                            <div class="position">Marketing Manager</div>
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="testimonial-card">
                            <img src="https://randomuser.me/api/portraits/men/32.jpg" alt="Customer">
                            <div class="quote">"As a frequent business traveler, I rely on PickYou for airport transfers.
                                The service is consistently excellent, and the premium option makes me feel like a VIP
                                every time."</div>
                            <div class="name">Kasun Nirmal</div>
                            <div class="position">Business Consultant</div>
                        </div>
                    </div>
                    <div class="swiper-slide">
                        <div class="testimonial-card">
                            <img src="https://randomuser.me/api/portraits/women/65.jpg" alt="Customer">
                            <div class="quote">"I started driving with PickYou six months ago, and it's been life-changing.
                                The flexibility and earnings potential are fantastic. The support team is always there when
                                I need help."</div>
                            <div class="name">Amasaha Nethmini</div>
                            <div class="position">PickYou Driver</div>
                        </div>
                    </div>
                </div>
                <div class="swiper-pagination"></div>
            </div>
        </div>
    </section>

    <!-- 7. CTA Section -->
    <section id="cta" class="section-padding">
        <div class="container">
            <div class="row justify-content-center text-center">
                <div class="col-lg-8" data-aos="fade-up">
                    <h2>Ready to Ride with PickYou?</h2>
                    <p>Download our app now and get $10 off your first ride. Experience the convenience of reliable
                        transportation at your fingertips.</p>
                    <div class="mt-5">
                        <a href="#" class="btn btn-premium btn-lg me-3"><i class="fab fa-apple me-2"></i> App Store</a>
                        <a href="#" class="btn btn-secondary-premium btn-lg"><i class="fab fa-google-play me-2"></i> Google
                            Play</a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 8. Contact Section -->
    <section id="contact" class="section-padding">
        <div class="container">
            <div class="section-title text-center" data-aos="fade-up">
                <p>CONTACT US</p>
                <h2>Get In Touch</h2>
            </div>
            <div class="row">
                <div class="col-lg-4" data-aos="fade-up" data-aos-delay="100">
                    <div class="contact-info">
                        <h3>Contact Information</h3>
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-map-marker-alt"></i></div>
                            <div>
                                <h5>Address</h5>
                                <p>814/1 Ethgala, Gampola</p>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-phone"></i></div>
                            <div>
                                <h5>Phone</h5>
                                <p>+94 776 219 511</p>
                            </div>
                        </div>
                        <div class="info-item">
                            <div class="icon"><i class="fas fa-envelope"></i></div>
                            <div>
                                <h5>Email</h5>
                                <p>support@pickyou.com</p>
                            </div>
                        </div>
                        <div class="social-icons mt-4">
                            <a href="#"><i class="fab fa-facebook-f"></i></a>
                            <a href="#"><i class="fab fa-twitter"></i></a>
                            <a href="#"><i class="fab fa-instagram"></i></a>
                            <a href="#"><i class="fab fa-linkedin-in"></i></a>
                        </div>
                    </div>
                </div>
                <div class="col-lg-8" data-aos="fade-up" data-aos-delay="200">
                    <div class="contact-form">
                        <form id="contactForm">
                            <div class="row">
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="name">Your Name</label>
                                        <input type="text" class="form-control" id="name" required>
                                    </div>
                                </div>
                                <div class="col-md-6">
                                    <div class="form-group mb-3">
                                        <label for="email">Your Email</label>
                                        <input type="email" class="form-control" id="email" required>
                                    </div>
                                </div>
                            </div>
                            <div class="form-group mb-3">
                                <label for="subject">Subject</label>
                                <input type="text" class="form-control" id="subject" required>
                            </div>
                            <div class="form-group mb-3">
                                <label for="message">Message</label>
                                <textarea class="form-control" id="message" rows="5" required></textarea>
                            </div>
                            <button type="submit" class="btn btn-premium">Send Message</button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 9. Footer -->
    <footer>
        <div class="container">
            <div class="row">
                <div class="col-lg-3 col-md-6 mb-4 mb-md-0">
                    <h5><i class="fas fa-car"></i> PickYou</h5>
                    <p>Your trusted partner for safe, reliable, and affordable rides anytime, anywhere.</p>
                </div>
                <div class="col-lg-3 col-md-6 mb-4 mb-md-0">
                    <h5>Quick Links</h5>
                    <ul class="list-unstyled">
                        <li><a href="#hero">Home</a></li>
                        <li><a href="#services">Services</a></li>
                        <li><a href="#how-it-works">How It Works</a></li>
                        <li><a href="#testimonials">Testimonials</a></li>
                        <li><a href="#contact">Contact</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6 mb-4 mb-md-0">
                    <h5>Services</h5>
                    <ul class="list-unstyled">
                        <li><a href="#">Economy Rides</a></li>
                        <li><a href="#">Comfort Rides</a></li>
                        <li><a href="#">Premium Rides</a></li>
                        <li><a href="#">SUV Rides</a></li>
                        <li><a href="#">Airport Transfers</a></li>
                    </ul>
                </div>
                <div class="col-lg-3 col-md-6">
                    <h5>Legal</h5>
                    <ul class="list-unstyled">
                        <li><a href="#">Terms of Service</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Cookie Policy</a></li>
                        <li><a href="#">Driver Agreement</a></li>
                        <li><a href="#">Safety</a></li>
                    </ul>
                </div>
            </div>
            <div class="footer-bottom text-center">
                <p>&copy; 2025 PickYou. All rights reserved.</p>
            </div>
        </div>
    </footer>

    <!-- Scroll to Top Button -->
    <button id="scrollTopBtn" title="Go to top"><i class="fas fa-chevron-up"></i></button>

    <!-- Ride Booking Modal -->
    <div class="ride-modal" id="rideModal">
        <div class="ride-modal-content">
            <h3 class="text-center mb-4">Confirm Your Ride</h3>
            <div class="driver-card">
                <img src="https://randomuser.me/api/portraits/men/46.jpg" alt="Driver">
                <div class="driver-info">
                    <h5>Michael Johnson</h5>
                    <p class="rating"><i class="fas fa-star"></i> 4.9 (245 reviews)</p>
                    <p><i class="fas fa-car"></i> Toyota Camry • ABC-123</p>
                </div>
            </div>
            <div class="ride-details mb-4">
                <div class="d-flex justify-content-between mb-2">
                    <span><i class="fas fa-map-marker-alt text-primary"></i> Pickup</span>
                    <span id="modalPickup">123 Main Street</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span><i class="fas fa-flag-checkered text-success"></i> Drop-off</span>
                    <span id="modalDropoff">456 Oak Avenue</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span><i class="fas fa-route text-info"></i> Distance</span>
                    <span id="modalDistance">5.2 miles</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span><i class="fas fa-clock text-warning"></i> Estimated Time</span>
                    <span id="modalTime">15 min</span>
                </div>
                <div class="d-flex justify-content-between mb-2">
                    <span><i class="fas fa-car text-secondary"></i> Ride Type</span>
                    <span id="modalRideType">Economy</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between">
                    <strong>Total Fare</strong>
                    <strong id="modalFare">$13.50</strong>
                </div>
            </div>
            <div class="text-center">
                <button class="btn btn-premium me-3" id="confirmRide">Confirm Ride</button>
                <button class="btn btn-outline-secondary" id="cancelRide">Cancel</button>
            </div>
        </div>
    </div>

    <!-- JavaScript Libraries -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
    <script src="https://unpkg.com/aos@2.3.1/dist/aos.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/typed.js@2.0.12"></script>
    <script src="https://cdn.jsdelivr.net/npm/vanilla-tilt@1.8.1/dist/vanilla-tilt.min.js"></script>

    <!-- Custom JavaScript -->
    <script src="js/main.js"></script>
    <script src="js/booking.js"></script>
</body>

</html>