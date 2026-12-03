<?php
require_once __DIR__ . "/includes/config.php";
$pageTitle = "Contact | GREY946 Digital Solutions";
$pageDescription = "Start a project with GREY946 Digital Solutions. Tell us about your website, software or digital goals and we’ll be in touch to discuss next steps.";
$success = false; $error = '';
$name = $email = $phone = $service = $budget = $message = '';
$services = ['Web Development','Software Development','UI/UX & Graphic Design','Hosting & Domain Services','Digital Consultancy','Other'];
$budgets = ['Below TZS 500,000','TZS 500,000–1,000,000','TZS 1,000,000–3,000,000','Above TZS 3,000,000','Not sure yet'];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $service = trim($_POST['service'] ?? '');
    $budget = trim($_POST['budget'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $token = $_POST['csrf_token'] ?? '';
    $honeypot = trim($_POST['website'] ?? '');
    if ($honeypot !== '') {
        $error = 'Unable to submit this enquiry.';
    } elseif (!hash_equals($_SESSION['csrf_token'], $token)) {
        $error = 'Your session has expired. Please refresh the page and try again.';
    } elseif ($name === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || $message === '') {
        $error = 'Please enter your name, a valid email address and a project message.';
    } elseif (!in_array($service, array_merge([''], $services), true) || !in_array($budget, array_merge([''], $budgets), true)) {
        $error = 'Please choose a valid option from the lists provided.';
    } else {
        try {
            $stmt = db()->prepare('INSERT INTO enquiries (name, email, phone, service, budget, message) VALUES (:name, :email, :phone, :service, :budget, :message)');
            $stmt->execute(['name'=>$name, 'email'=>$email, 'phone'=>$phone, 'service'=>$service, 'budget'=>$budget, 'message'=>$message]);
            $success = true;

            // Notify the admin inbox (dashboard + email) about the new enquiry
            try {
                $adminName = $name; $adminEmail = $email; $adminPhone = $phone;
                $adminService = $service; $adminBudget = $budget; $adminMessage = $message;
                $adminSubject = 'New enquiry from ' . e($adminName) . ' — GREY946';
                $adminBody = "A new enquiry was submitted on the website.\r\n\r\n"
                    . "Name: {$adminName}\r\n"
                    . "Email: {$adminEmail}\r\n"
                    . "Phone: " . ($adminPhone ?: '—') . "\r\n"
                    . "Service: " . ($adminService ?: '—') . "\r\n"
                    . "Budget: " . ($adminBudget ?: '—') . "\r\n"
                    . "Message:\r\n{$adminMessage}\r\n\r\n"
                    . "Open in admin: " . SITE_URL . "/admin/?page=enquiries\r\n";
                $headers = [
                    'From: ' . SITE_NAME . ' <' . SITE_EMAIL . '>',
                    'Reply-To: ' . $adminEmail,
                    'X-Mailer: PHP/' . phpversion(),
                ];
                mail(SITE_EMAIL, $adminSubject, $adminBody, implode("\r\n", $headers));
            } catch (Throwable $ex) {
                error_log('Admin enquiry notification failed: ' . $ex->getMessage());
            }

            $name = $email = $phone = $service = $budget = $message = '';
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        } catch (Throwable $ex) {
            error_log($ex->getMessage());
            $error = 'We could not save your enquiry right now. Please try again later or contact us by email.';
        }
    }
}
// Prefill the service list from a pricing package link (?package=...)
$prefill = $_GET['package'] ?? '';
if ($prefill === 'Starter' || $prefill === 'Professional') $service = $service ?: 'Web Development';
if ($prefill === 'Custom') $service = $service ?: 'Software Development';
require_once __DIR__ . "/includes/header.php";
?>
<section class="page-hero"><div class="container"><span class="eyebrow">CONTACT GREY946</span><h1>Let's make your next idea<br><span class="gradient-text">happen.</span></h1><p>Tell us a little about your project. We will get back to you to discuss the next steps.</p></div></section>
<section class="section-pad"><div class="container contact-layout">
<div class="contact-aside"><span class="eyebrow">START A CONVERSATION</span><h2>Good projects begin with a <span class="gradient-text">clear conversation.</span></h2><p>Whether you need a website, a custom system or advice on your digital direction, send us a message.</p>
<div class="contact-detail"><span>EMAIL</span><a href="mailto:<?= e(SITE_EMAIL) ?>"><?= e(SITE_EMAIL) ?></a></div>
<div class="contact-detail"><span>WHATSAPP</span><a href="https://wa.me/<?= e(SITE_WHATSAPP_INTL) ?>" target="_blank" rel="noopener"><?= e(SITE_WHATSAPP) ?></a></div>
<div class="contact-detail"><span>LOCATION</span><a href="<?= e(SITE_MAP_URL) ?>" target="_blank" rel="noopener" style="display:inline-flex;align-items:center;gap:6px"><svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/><circle cx="12" cy="10" r="3"/></svg>Dar es Salaam, Tanzania · Working worldwide</a></div>
<div class="contact-detail"><span>NEXT STEP</span><strong>We’ll review your enquiry and get in touch to discuss your goals.</strong></div></div>
<div class="contact-form-wrap">
<?php if ($success): ?>
  <section class="form-success" role="status" aria-labelledby="success-title">
    <span class="form-success-mark" aria-hidden="true">✓</span>
    <span class="eyebrow">ENQUIRY RECEIVED</span>
    <h2 id="success-title">Thanks for reaching out.</h2>
    <p>Your message has been saved. We’ll review the details and get in touch to discuss the next step.</p>
    <div class="form-success-actions">
      <a class="btn btn-primary-custom" href="https://wa.me/<?= e(SITE_WHATSAPP_INTL) ?>?text=<?= e(rawurlencode('Hello GREY946, I have just sent a project enquiry.')) ?>" target="_blank" rel="noopener">Continue on WhatsApp <span aria-hidden="true">↗</span></a>
      <a class="text-link" href="contact.php">Send another enquiry</a>
    </div>
  </section>
<?php else: ?>
<?php if ($error): ?><div class="alert alert-danger" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" action="contact.php" class="contact-form">
<input type="hidden" name="csrf_token" value="<?= e($_SESSION['csrf_token']) ?>">
<div class="honeypot" aria-hidden="true"><label>Leave this field empty<input type="text" name="website" tabindex="-1" autocomplete="off"></label></div>
<div class="form-intro"><span class="eyebrow">PROJECT ENQUIRY</span><h2>Tell us what you’re planning.</h2><p>Share the basics and we’ll use them to understand what support would be useful.</p></div>
<div class="form-row"><div class="form-field"><label for="name">Your name *</label><input id="name" name="name" value="<?= e($name) ?>" required maxlength="120" autocomplete="name" placeholder="How should we address you?"></div><div class="form-field"><label for="email">Email address *</label><input id="email" type="email" name="email" value="<?= e($email) ?>" required maxlength="190" autocomplete="email" placeholder="you@example.com"></div></div>
<div class="form-row"><div class="form-field"><label for="phone">Phone / WhatsApp</label><input id="phone" name="phone" value="<?= e($phone) ?>" maxlength="40" autocomplete="tel"></div><div class="form-field"><label for="service">Service needed</label><select id="service" name="service"><option value="">Select a service</option><?php foreach ($services as $item): ?><option <?= $service===$item?'selected':'' ?> value="<?= e($item) ?>"><?= e($item) ?></option><?php endforeach; ?></select></div></div>
<div class="form-field"><label for="budget">Estimated budget</label><select id="budget" name="budget"><option value="">Select a range (optional)</option><?php foreach ($budgets as $item): ?><option <?= $budget===$item?'selected':'' ?> value="<?= e($item) ?>"><?= e($item) ?></option><?php endforeach; ?></select></div>
<div class="form-field"><label for="message">Project details *</label><textarea id="message" name="message" rows="5" required maxlength="5000" placeholder="What would you like to achieve? A short outline is a good start."><?= e($message) ?></textarea><small class="field-hint">You can include your goals, audience, key features or preferred timing.</small></div>
<button class="btn btn-primary-custom" type="submit">Send project enquiry <span aria-hidden="true">↗</span></button><p class="form-privacy">Your details will be used only to respond to this enquiry. See our <a href="privacy.php">privacy policy</a>.</p>
</form>
<?php endif; ?>
</div></div></section>
<?php require_once __DIR__ . "/includes/footer.php"; ?>
