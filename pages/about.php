<?php
include '../config/database.php';
include '../includes/auth.php';

$database = new Database();
$db = $database->getConnection();
$auth = new Auth($db);
?>
<?php include '../includes/header.php'; ?>

<div class="container mt-4">
    <div class="row">
        <div class="col-lg-8 mx-auto">
            <!-- Page Header -->
            <div class="row mb-5">
                <div class="col-12 text-center">
                    <h1 class="display-4 fw-bold text-primary">About BEAUTIFY</h1>
                    <p class="lead">Transforming Beauty Experiences, One Home at a Time</p>
                </div>
            </div>

            <!-- Mission Section -->
            <div class="row mb-5">
                <div class="col-md-6">
                    <h2 class="fw-bold mb-4">Our Mission</h2>
                    <p class="fs-5">
                        At BEAUTIFY, we believe that everyone deserves to feel beautiful and pampered 
                        without the hassle of traveling to salons. Our mission is to bring professional 
                        beauty services directly to your doorstep, ensuring convenience, hygiene, and 
                        exceptional quality.
                    </p>
                    <p>
                        We're committed to revolutionizing the beauty industry by making premium services 
                        accessible, affordable, and convenient for everyone in Pakistan.
                    </p>
                </div>
                <div class="col-md-6">
                    <img src="https://images.unsplash.com/photo-1560066984-138dadb4c035?ixlib=rb-4.0.3&auto=format&fit=crop&w=800&q=80" 
                         alt="Our Mission" class="img-fluid rounded shadow">
                </div>
            </div>

            <!-- Why Choose Us -->
            <div class="row mb-5">
                <div class="col-12">
                    <h2 class="fw-bold text-center mb-5">Why Choose BEAUTIFY?</h2>
                    <div class="row">
                        <div class="col-md-4 text-center mb-4">
                            <div class="bg-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                                 style="width: 80px; height: 80px;">
                                <i class="fas fa-home fa-2x"></i>
                            </div>
                            <h5>At Your Convenience</h5>
                            <p class="text-muted">No more traveling to salons. Our professionals come to you at your preferred time and location.</p>
                        </div>
                        <div class="col-md-4 text-center mb-4">
                            <div class="bg-success text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                                 style="width: 80px; height: 80px;">
                                <i class="fas fa-shield-alt fa-2x"></i>
                            </div>
                            <h5>Hygienic & Safe</h5>
                            <p class="text-muted">All our equipment is sterilized, and our beauticians follow strict hygiene protocols.</p>
                        </div>
                        <div class="col-md-4 text-center mb-4">
                            <div class="bg-warning text-white rounded-circle d-inline-flex align-items-center justify-content-center mb-3" 
                                 style="width: 80px; height: 80px;">
                                <i class="fas fa-award fa-2x"></i>
                            </div>
                            <h5>Professional Experts</h5>
                            <p class="text-muted">Our team consists of certified and experienced beauty professionals.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Our Story -->
            <div class="row mb-5">
                <div class="col-12">
                    <h2 class="fw-bold mb-4">Our Story</h2>
                    <div class="card bg-light border-0">
                        <div class="card-body p-4">
                            <p class="mb-3">
                                BEAUTIFY was born from a simple observation: busy individuals, especially women, 
                                often struggle to find time for self-care amidst their hectic schedules. The traditional 
                                salon experience involves travel time, waiting, and fixed operating hours that don't 
                                always align with modern lifestyles.
                            </p>
                            <p class="mb-3">
                                Founded in 2024, we set out to create a solution that brings the salon experience 
                                to our customers' homes. What started as a small team of passionate beauty professionals 
                                has grown into a trusted platform serving hundreds of satisfied customers across 
                                major cities in Pakistan.
                            </p>
                            <p class="mb-0">
                                Today, we continue to expand our services and reach, always staying true to our 
                                core values of quality, convenience, and customer satisfaction.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Services Overview -->
            <div class="row mb-5">
                <div class="col-12">
                    <h2 class="fw-bold text-center mb-5">Our Services</h2>
                    <div class="row">
                        <div class="col-md-3 text-center mb-4">
                            <i class="fas fa-palette fa-3x text-primary mb-3"></i>
                            <h5>Makeup Services</h5>
                            <p class="text-muted small">From bridal to party makeup, we've got you covered for every occasion.</p>
                        </div>
                        <div class="col-md-3 text-center mb-4">
                            <i class="fas fa-cut fa-3x text-success mb-3"></i>
                            <h5>Hair Styling</h5>
                            <p class="text-muted small">Professional haircuts, styling, coloring, and treatments.</p>
                        </div>
                        <div class="col-md-3 text-center mb-4">
                            <i class="fas fa-spa fa-3x text-info mb-3"></i>
                            <h5>Facial Treatments</h5>
                            <p class="text-muted small">Rejuvenating facials for glowing and healthy skin.</p>
                        </div>
                        <div class="col-md-3 text-center mb-4">
                            <i class="fas fa-hand-sparkles fa-3x text-warning mb-3"></i>
                            <h5>Nail Services</h5>
                            <p class="text-muted small">Manicure, pedicure, and beautiful nail art designs.</p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Team Section -->
            <div class="row">
                <div class="col-12">
                    <h2 class="fw-bold text-center mb-5">Our Commitment</h2>
                    <div class="row text-center">
                        <div class="col-md-4 mb-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <i class="fas fa-heart fa-2x text-danger mb-3"></i>
                                    <h5>Customer First</h5>
                                    <p>Your satisfaction is our top priority. We go above and beyond to ensure you have the best experience.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <i class="fas fa-gem fa-2x text-primary mb-3"></i>
                                    <h5>Quality Assurance</h5>
                                    <p>We use only premium products and maintain the highest standards of service quality.</p>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-4 mb-4">
                            <div class="card border-0 shadow-sm h-100">
                                <div class="card-body">
                                    <i class="fas fa-clock fa-2x text-success mb-3"></i>
                                    <h5>Punctuality</h5>
                                    <p>We value your time. Our professionals arrive promptly at your scheduled appointment time.</p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>