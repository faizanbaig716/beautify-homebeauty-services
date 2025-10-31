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
                    <h1 class="display-4 fw-bold text-primary">Frequently Asked Questions</h1>
                    <p class="lead">Find answers to common questions about our services</p>
                </div>
            </div>

            <!-- Search FAQ -->
            <div class="card mb-4">
                <div class="card-body">
                    <div class="input-group">
                        <span class="input-group-text bg-light border-end-0">
                            <i class="fas fa-search text-muted"></i>
                        </span>
                        <input type="text" id="faqSearch" class="form-control border-start-0" placeholder="Search FAQs...">
                    </div>
                </div>
            </div>

            <!-- FAQ Categories -->
            <div class="row mb-4">
                <div class="col-12">
                    <div class="d-flex flex-wrap gap-2 justify-content-center">
                        <button class="btn btn-outline-primary active" data-category="all">All Questions</button>
                        <button class="btn btn-outline-primary" data-category="booking">Booking</button>
                        <button class="btn btn-outline-primary" data-category="services">Services</button>
                        <button class="btn btn-outline-primary" data-category="payment">Payment</button>
                        <button class="btn btn-outline-primary" data-category="cancellation">Cancellation</button>
                    </div>
                </div>
            </div>

            <!-- FAQ List -->
            <div class="accordion" id="faqAccordion">
                <!-- Booking Questions -->
                <div class="faq-item" data-category="booking">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button" type="button" data-bs-toggle="collapse" data-bs-target="#faq1">
                                How do I book a service?
                            </button>
                        </h2>
                        <div id="faq1" class="accordion-collapse collapse show" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                <p>Booking a service is simple:</p>
                                <ol>
                                    <li>Create an account or login to your existing account</li>
                                    <li>Browse our services and select the one you want</li>
                                    <li>Choose your preferred date and time</li>
                                    <li>Provide your address and contact information</li>
                                    <li>Select your payment method and confirm booking</li>
                                </ol>
                                <p>You'll receive a confirmation email and SMS with your appointment details.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="faq-item" data-category="booking">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq2">
                                What areas do you serve?
                            </button>
                        </h2>
                        <div id="faq2" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                We currently serve all major areas in Karachi including:
                                <ul>
                                    <li>Defence & Clifton</li>
                                    <li>Gulshan & Johar</li>
                                    <li>North Nazimabad</li>
                                    <li>Gulistan-e-Johar</li>
                                    <li>Bahadurabad</li>
                                    <li>And other surrounding areas</li>
                                </ul>
                                During the booking process, you can enter your complete address to check availability in your specific area.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Services Questions -->
                <div class="faq-item" data-category="services">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq3">
                                What beauty services do you offer?
                            </button>
                        </h2>
                        <div id="faq3" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                We offer a comprehensive range of beauty services including:
                                <ul>
                                    <li><strong>Makeup Services:</strong> Bridal, Party, Engagement, Nikkah, Mehndi makeup</li>
                                    <li><strong>Hair Services:</strong> Haircuts, Styling, Blowdry, Hair coloring, Bridal hairstyles</li>
                                    <li><strong>Facial Treatments:</strong> Cleansing, Whitening, Hydrating, and Specialized facials</li>
                                    <li><strong>Nail Services:</strong> Manicure, Pedicure, Nail art, Gel polish</li>
                                </ul>
                                All services are performed by certified professionals using premium products.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="faq-item" data-category="services">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq4">
                                Are your products hygienic and safe?
                            </button>
                        </h2>
                        <div id="faq4" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Yes, absolutely! We take hygiene very seriously:
                                <ul>
                                    <li>All tools and equipment are sterilized before each use</li>
                                    <li>We use disposable tools wherever possible</li>
                                    <li>Our beauticians follow strict hygiene protocols</li>
                                    <li>We use only premium, certified beauty products</li>
                                    <li>All products are sealed and fresh</li>
                                </ul>
                                Your safety and satisfaction are our top priorities.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Payment Questions -->
                <div class="faq-item" data-category="payment">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq5">
                                What payment methods do you accept?
                            </button>
                        </h2>
                        <div id="faq5" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                We offer multiple convenient payment options:
                                <ul>
                                    <li><strong>Cash on Delivery:</strong> Pay cash when the beautician arrives</li>
                                    <li><strong>Credit/Debit Cards:</strong> Visa, MasterCard, and UnionPay</li>
                                    <li><strong>Mobile Wallets:</strong> EasyPaisa and JazzCash</li>
                                    <li><strong>Bank Transfer:</strong> Direct bank transfer (advance payment)</li>
                                </ul>
                                You can choose your preferred payment method during the booking process.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="faq-item" data-category="payment">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq6">
                                When do I need to pay for the service?
                            </button>
                        </h2>
                        <div id="faq6" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Payment timing depends on your chosen payment method:
                                <ul>
                                    <li><strong>Cash on Delivery:</strong> Pay after service completion</li>
                                    <li><strong>Online Payments:</strong> Pay at the time of booking</li>
                                    <li><strong>Mobile Wallets:</strong> Pay at the time of booking or on delivery</li>
                                </ul>
                                For cash payments, our beautician will collect payment after completing the service to your satisfaction.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Cancellation Questions -->
                <div class="faq-item" data-category="cancellation">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq7">
                                What is your cancellation policy?
                            </button>
                        </h2>
                        <div id="faq7" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Our cancellation policy is customer-friendly:
                                <ul>
                                    <li>You can cancel your appointment <strong>within 5 minutes</strong> of booking without any charges</li>
                                    <li>After 5 minutes, cancellations may be subject to a small fee</li>
                                    <li>For emergencies, please contact our support team</li>
                                    <li>No-shows may affect your future booking privileges</li>
                                </ul>
                                We understand that plans can change, and we try to be as flexible as possible while being fair to our beauticians.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="faq-item" data-category="cancellation">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq8">
                                Can I reschedule my appointment?
                            </button>
                        </h2>
                        <div id="faq8" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Yes, you can reschedule your appointment:
                                <ul>
                                    <li>Reschedule at least 2 hours before your appointment time</li>
                                    <li>Use the "My Appointments" section in your dashboard</li>
                                    <li>Contact our support team for immediate assistance</li>
                                    <li>Multiple reschedules for the same booking may not be possible</li>
                                </ul>
                                We recommend rescheduling as early as possible to ensure availability of your preferred time slot.
                            </div>
                        </div>
                    </div>
                </div>

                <!-- General Questions -->
                <div class="faq-item" data-category="services">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq9">
                                How experienced are your beauticians?
                            </button>
                        </h2>
                        <div id="faq9" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                Our beauticians are highly qualified and experienced:
                                <ul>
                                    <li>Minimum 3 years of professional experience</li>
                                    <li>Certified from recognized beauty institutes</li>
                                    <li>Regular training on latest trends and techniques</li>
                                    <li>Background verified and reference checked</li>
                                    <li>Specialized in their respective service areas</li>
                                </ul>
                                We maintain high standards to ensure you receive professional and quality service every time.
                            </div>
                        </div>
                    </div>
                </div>

                <div class="faq-item" data-category="services">
                    <div class="accordion-item">
                        <h2 class="accordion-header">
                            <button class="accordion-button collapsed" type="button" data-bs-toggle="collapse" data-bs-target="#faq10">
                                What should I prepare before the service?
                            </button>
                        </h2>
                        <div id="faq10" class="accordion-collapse collapse" data-bs-parent="#faqAccordion">
                            <div class="accordion-body">
                                To ensure the best experience, we recommend:
                                <ul>
                                    <li>Have a clean, well-lit area ready for the service</li>
                                    <li>Ensure access to electricity and water</li>
                                    <li>Have a mirror available if needed</li>
                                    <li>Keep reference images ready for hairstyles or makeup</li>
                                    <li>Inform us of any allergies or skin conditions in advance</li>
                                    <li>Be ready at the scheduled time to avoid delays</li>
                                </ul>
                                Our beautician will bring all necessary equipment and products.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Still Have Questions -->
            <div class="card mt-5 bg-light border-0">
                <div class="card-body text-center p-5">
                    <h3 class="fw-bold mb-3">Still have questions?</h3>
                    <p class="text-muted mb-4">We're here to help! Contact our support team for personalized assistance.</p>
                    <a href="contact.php" class="btn btn-primary btn-lg">
                        <i class="fas fa-headset me-2"></i>Contact Support
                    </a>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // FAQ Search functionality
    const faqSearch = document.getElementById('faqSearch');
    const faqItems = document.querySelectorAll('.faq-item');
    
    faqSearch.addEventListener('input', function() {
        const searchTerm = this.value.toLowerCase();
        
        faqItems.forEach(item => {
            const question = item.querySelector('.accordion-button').textContent.toLowerCase();
            const answer = item.querySelector('.accordion-body').textContent.toLowerCase();
            
            if (question.includes(searchTerm) || answer.includes(searchTerm)) {
                item.style.display = 'block';
            } else {
                item.style.display = 'none';
            }
        });
    });

    // FAQ Category filtering
    const categoryButtons = document.querySelectorAll('[data-category]');
    
    categoryButtons.forEach(button => {
        button.addEventListener('click', function() {
            const category = this.getAttribute('data-category');
            
            // Update active button
            categoryButtons.forEach(btn => btn.classList.remove('active'));
            this.classList.add('active');
            
            // Filter items
            faqItems.forEach(item => {
                const itemCategory = item.getAttribute('data-category');
                
                if (category === 'all' || itemCategory === category) {
                    item.style.display = 'block';
                } else {
                    item.style.display = 'none';
                }
            });
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>