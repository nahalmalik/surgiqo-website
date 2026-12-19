
<?php
$pageTitle = 'Contact Us | SurgiQo';

require_once __DIR__ . '/config/database.php';

$pdo = Database::connect();

$success = '';
$error = '';

$name = '';
$email = '';
$phone = '';
$subject = '';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $subject = trim($_POST['subject'] ?? '');
    $message = trim($_POST['message'] ?? '');

    if (
        $name === '' ||
        $email === '' ||
        $phone === '' ||
        $subject === '' ||
        $message === ''
    ) {
        $error = 'Please complete all required fields.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid email address.';
    } else {

        try {
            $stmt = $pdo->prepare("
                INSERT INTO enquiries
                    (name, email, phone, subject, message)
                VALUES
                    (:name, :email, :phone, :subject, :message)
            ");

            $stmt->execute([
                'name' => $name,
                'email' => $email,
                'phone' => $phone,
                'subject' => $subject,
                'message' => $message
            ]);

            $success = 'Thank you for contacting SurgiQo. Your enquiry has been submitted successfully.';

            $name = '';
            $email = '';
            $phone = '';
            $subject = '';
            $message = '';

        } catch (PDOException $e) {
            $error = 'Unable to submit your enquiry right now. Please try again.';
        }
    }
}

require_once __DIR__ . '/includes/header.php';
?>

<main class="sq-contact-page">

    <!-- HERO -->
    <section class="sq-contact-hero">
        <div class="sq-contact-hero-inner">

            <span class="sq-contact-eyebrow">WE ARE HERE TO HELP</span>

            <h1>
                Let's Start a
                <span>Conversation.</span>
            </h1>

            <p>
                Have a question about our surgical instruments or need product
                information? Our team is ready to assist you.
            </p>

            <div class="sq-contact-hero-line"></div>

            <span class="sq-contact-hero-bottom">
                SURGIQO / CONTACT & SUPPORT
            </span>

        </div>
    </section>


    <!-- CONTACT INFORMATION -->
    <section class="sq-contact-info-section">

        <div class="sq-contact-section-heading">

            <span class="sq-section-kicker">GET IN TOUCH</span>

            <h2>We're Just a Message Away.</h2>

            <p>
                Reach out to us through any of the following channels.
            </p>

        </div>


        <div class="sq-contact-info-grid">

            <article class="sq-contact-info-card">

                <div class="sq-contact-icon">☎</div>

                <span>CALL US</span>

                <h3>Phone & WhatsApp</h3>

                <a href="tel:+923348703210">
                    +92-334 870 3210
                </a>

                <a
                    href="https://wa.me/923348703210"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="sq-contact-secondary-link"
                >
                    Chat on WhatsApp ↗
                </a>

            </article>


            <article class="sq-contact-info-card">

                <div class="sq-contact-icon">⌖</div>

                <span>VISIT US</span>

                <h3>Our Location</h3>

                <p>
                    Alfah Tower, Kohat Road,
                    Peshawar, KPK, Pakistan.
                </p>

                <a
                    href="https://www.google.com/maps/search/?api=1&query=Alfah+Tower+Kohat+Road+Peshawar+Pakistan"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="sq-contact-secondary-link"
                >
                    Get Directions ↗
                </a>

            </article>


            <article class="sq-contact-info-card">

                <div class="sq-contact-icon">✉</div>

                <span>ONLINE ENQUIRIES</span>

                <h3>Send an Enquiry</h3>

                <p>
                    Have questions about our products?
                    Send us your requirements through the form below.
                </p>

                <a href="#sq-contact-form" class="sq-contact-secondary-link">
                    Contact Our Team ↗
                </a>

            </article>

        </div>

    </section>


    <!-- CONTACT FORM -->
    <section class="sq-contact-form-section" id="sq-contact-form">

        <div class="sq-contact-form-layout">

            <div class="sq-contact-form-intro">

                <span class="sq-section-kicker">PRODUCT & GENERAL ENQUIRIES</span>

                <h2>
                    How Can We
                    <span>Assist You?</span>
                </h2>

                <p>
                    Tell us what you are looking for. Whether you need product
                    details, pricing information or assistance, send us your
                    enquiry and our team will be able to review your request.
                </p>

                <div class="sq-contact-promise">

                    <span>01</span>

                    <div>
                        <strong>Product Information</strong>
                        <p>Ask about our surgical instruments and product range.</p>
                    </div>

                </div>

                <div class="sq-contact-promise">

                    <span>02</span>

                    <div>
                        <strong>Pricing & Quotations</strong>
                        <p>Share your requirements to request pricing details.</p>
                    </div>

                </div>

                <div class="sq-contact-promise">

                    <span>03</span>

                    <div>
                        <strong>General Assistance</strong>
                        <p>Contact us for any other business-related enquiries.</p>
                    </div>

                </div>

            </div>


            <div class="sq-contact-form-card">

                <div class="sq-contact-form-heading">

                    <span>CONTACT FORM</span>

                    <h3>Send Us a Message</h3>

                    <p>Fields marked with * are required.</p>

                </div>


                <?php if ($success): ?>

                    <div class="sq-form-alert success">
                        <?= htmlspecialchars($success, ENT_QUOTES, 'UTF-8') ?>
                    </div>

                <?php endif; ?>


                <?php if ($error): ?>

                    <div class="sq-form-alert error">
                        <?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?>
                    </div>

                <?php endif; ?>


                <form method="POST" action="#sq-contact-form">

                    <div class="sq-form-row">

                        <div class="sq-form-group">

                            <label for="name">Full Name *</label>

                            <input
                                type="text"
                                id="name"
                                name="name"
                                placeholder="Enter your name"
                                value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>"
                                maxlength="150"
                                required
                            >

                        </div>


                        <div class="sq-form-group">

                            <label for="email">Email Address *</label>

                            <input
                                type="email"
                                id="email"
                                name="email"
                                placeholder="Enter your email"
                                value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>"
                                maxlength="150"
                                required
                            >

                        </div>

                    </div>


                    <div class="sq-form-row">

                        <div class="sq-form-group">

                            <label for="phone">Phone Number *</label>

                            <input
                                type="tel"
                                id="phone"
                                name="phone"
                                placeholder="+92 ..."
                                value="<?= htmlspecialchars($phone, ENT_QUOTES, 'UTF-8') ?>"
                                maxlength="30"
                                required
                            >

                        </div>


                        <div class="sq-form-group">

                            <label for="subject">Enquiry Subject *</label>

                            <select id="subject" name="subject" required>

                                <option value="">Select a subject</option>

                                <?php
                                $subjects = [
                                    'Product Information',
                                    'Request a Quotation',
                                    'Catalogue Request',
                                    'General Enquiry',
                                    'Other'
                                ];
                                ?>

                                <?php foreach ($subjects as $option): ?>

                                    <option
                                        value="<?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>"
                                        <?= $subject === $option ? 'selected' : '' ?>
                                    >
                                        <?= htmlspecialchars($option, ENT_QUOTES, 'UTF-8') ?>
                                    </option>

                                <?php endforeach; ?>

                            </select>

                        </div>

                    </div>


                    <div class="sq-form-group">

                        <label for="message">Your Message *</label>

                        <textarea
                            id="message"
                            name="message"
                            rows="6"
                            placeholder="Tell us about your enquiry..."
                            maxlength="5000"
                            required
                        ><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></textarea>

                    </div>


                    <button type="submit" class="sq-contact-submit">
                        Submit Enquiry <span>↗</span>
                    </button>

                </form>

            </div>

        </div>

    </section>


    <!-- LOCATION -->
    <section class="sq-contact-location">

        <div class="sq-contact-location-heading">

            <div>
                <span class="sq-section-kicker">FIND SURGIQO</span>
                <h2>Visit Our Location</h2>
                <p>
                    Alfah Tower, Kohat Road, Peshawar, KPK, Pakistan.
                </p>
            </div>

            <a
                href="https://www.google.com/maps/search/?api=1&query=Alfah+Tower+Kohat+Road+Peshawar+Pakistan"
                target="_blank"
                rel="noopener noreferrer"
                class="sq-location-button"
            >
                Open in Google Maps ↗
            </a>

        </div>


        <div class="sq-contact-map">

            <iframe
                src="https://maps.google.com/maps?q=Alfah%20Tower%2C%20Kohat%20Road%2C%20Peshawar%2C%20Pakistan&t=&z=15&ie=UTF8&iwloc=&output=embed"
                width="100%"
                height="400"
                style="border:0;"
                allowfullscreen=""
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                title="SurgiQo Location - Peshawar"
            ></iframe>

        </div>

    </section>

</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
