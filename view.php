<?php

// import PHPMailer classes into the global namespace (file-scope — only once)
use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// --------- CONFIGURE DATABASE HERE ----------
$dbHost = 'localhost';
$dbName = 'mini_assignment';   // no spaces
$dbUser = 'root';
$dbPass = '';
// -------------------------------------------

// --------- SMTP / PHPMailer CONFIG ----------
// If you want to change SMTP user/password, edit these values.
// For Gmail use your full gmail address as username and an App Password as password.
$smtpHost = 'smtp.gmail.com';
$smtpPort = 587;
$smtpSecure = 'tls'; // or 'ssl' for 465
$smtpUser = 'suteerthkerakalamatti@gmail.com';      // <-- change to your SMTP username (usually an email)
$smtpPass = 'qwertyuiop';                // <-- change to your SMTP password or app password
$mailFrom = 'suteerthkerakalamatti@gmail.com';
$mailFromName = 'Contact Form';
// -------------------------------------------

// Try to load Composer autoload (PHPMailer). If missing, show a helpful error instead of fatal.
$composerAutoload = __DIR__ . '/vendor/autoload.php';
$phpmailer_available = false;

if (file_exists($composerAutoload)) {
    require_once $composerAutoload;

    // after autoload, check if PHPMailer class exists
    if (class_exists('PHPMailer\PHPMailer\PHPMailer')) {
        $phpmailer_available = true;
    }
    // if class doesn't exist we leave $phpmailer_available false
}

// Optionally: allow overriding credentials with environment variables (safer than editing code)
if (getenv('SMTP_USER')) $smtpUser = getenv('SMTP_USER');
if (getenv('SMTP_PASS')) $smtpPass = getenv('SMTP_PASS');
if (getenv('SMTP_HOST')) $smtpHost = getenv('SMTP_HOST');
if (getenv('SMTP_PORT')) $smtpPort = intval(getenv('SMTP_PORT'));

// If PHPMailer not available, add notice to show in UI later
$autoload_warning = null;
if (!$phpmailer_available) {
    $autoload_warning = "PHPMailer not found. Install it via Composer (run `composer require phpmailer/phpmailer` in project folder) or place PHPMailer files in vendor/. Emails will not be sent until PHPMailer is installed.";
}

session_start();
$errors = [];
$success = null;
if ($autoload_warning) {
    $errors[] = $autoload_warning;
}


// Create PDO connection
try {
    $dsn = "mysql:host=$dbHost;dbname=$dbName;charset=utf8mb4";
    $pdo = new PDO($dsn, $dbUser, $dbPass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (Exception $e) {
    // Stop render with database error message
    die("Database connection failed: " . htmlspecialchars($e->getMessage()));
}

// Helper to sanitize output
function e($v) {
    return htmlspecialchars($v ?? '', ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

// Determine view mode: 'form' or 'ledger' or 'record'
$viewMode = 'form';
if (isset($_GET['view']) && $_GET['view'] === 'ledger') $viewMode = 'ledger';
if (isset($_GET['view']) && $_GET['view'] === 'record') $viewMode = 'record';

// Process delete (GET)
if (isset($_GET['delete'])) {
    $id = intval($_GET['delete']);
    if ($id > 0) {
        $stmt = $pdo->prepare("DELETE FROM contact_form WHERE id = ?");
        $stmt->execute([$id]);
        $success = "Record deleted successfully.";
        $viewMode = 'ledger';
    }
}

// Load edit record if requested
$editRecord = null;
if (isset($_GET['edit'])) {
    $id = intval($_GET['edit']);
    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM contact_form WHERE id = ?");
        $stmt->execute([$id]);
        $editRecord = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($editRecord) {
            $viewMode = 'form';
        } else {
            $errors[] = "Edit record not found.";
        }
    }
}

// Process form submission (create or update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $message = trim($_POST['message'] ?? '');
    $edit_id = isset($_POST['edit_id']) ? intval($_POST['edit_id']) : -1;

    if ($name === '') $errors[] = "Name is required.";
    if ($email === '') {
        $errors[] = "Email is required.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Email format is invalid.";
    }
    if ($phone === '') $errors[] = "Phone number is required.";
    if ($message === '') $errors[] = "Message is required.";

    if (empty($errors)) {
        try {
            if ($edit_id >= 0) {
                $stmt = $pdo->prepare("UPDATE contact_form SET name = ?, email = ?, phone = ?, message = ? WHERE id = ?");
                $result = $stmt->execute([$name, $email, $phone, $message, $edit_id]);
                $success = "Record updated successfully.";
                $viewMode = 'ledger';

                // PHPMailer block (send to submitter)
                if ($result) {
                    $mail = new PHPMailer(true);
                    try {
                        $mail->isSMTP();
                        $mail->Host = 'smtp.gmail.com';
                        $mail->SMTPAuth = true;

                        $mail->Username = 'hemanthraojamena@gmail.com';
                        $mail->Password = 'kqagnagpahrdjgxv';

                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port = 587;

                        $mail->setFrom('hemanthraojamena@gmail.com', 'Contact Form');
                        $mail->addAddress($email);

                        $mail->isHTML(true);

                        $mail->Subject = "Contact Form Updated";
                        $mail->Body = "
                            <h3>Your Contact Form Entry Was Updated</h3>
                            <p>Hi " . e($name) . ",</p>
                            <p>Your form entry has been updated successfully.</p>
                            <p><strong>Message:</strong><br>" . nl2br(e($message)) . "</p>
                        ";

                        $mail->send();
                        $success .= " Notification email sent.";
                    } catch (Exception $e) {
                        $errors[] = "Email failed: {$mail->ErrorInfo}";
                    }
                }
            } else {
                $stmt = $pdo->prepare("INSERT INTO contact_form (name, email, phone, message) VALUES (?, ?, ?, ?)");
                $result = $stmt->execute([$name, $email, $phone, $message]);
                $success = "Record submitted successfully.";
                $viewMode = 'ledger';

                // PHPMailer block (send to submitter)
                if ($result) {
                    $mail = new PHPMailer(true);
                    try {
                        $mail->isSMTP();
                        $mail->Host = 'smtp.gmail.com';
                        $mail->SMTPAuth = true;

                        $mail->Username = 'hemanthraojamena@gmail.com';
                        $mail->Password = 'kqagnagpahrdjgxv';

                        $mail->SMTPSecure = PHPMailer::ENCRYPTION_STARTTLS;
                        $mail->Port = 587;

                        $mail->setFrom('hemanthraojamena@gmail.com', 'Contact Form');
                        $mail->addAddress($email);

                        $mail->isHTML(true);

                        $mail->Subject = "New Contact Form Submission";
                        $mail->Body = "
                            <h3>New Contact Form Message</h3>
                            <p>Your Form is Submitted Successfully</p>
                        ";

                        $mail->send();
                        $success .= " Notification email sent.";
                    } catch (Exception $e) {
                        $errors[] = "Email failed: {$mail->ErrorInfo}";
                    }
                }
            }
        } catch (Exception $e) {
            $errors[] = "Database error: " . e($e->getMessage());
        }
    } else {
        $viewMode = 'form';
    }
}

// Fetch records
$records = [];
if ($viewMode === 'ledger' || $viewMode === 'form' || $viewMode === 'record') {
    $stmt = $pdo->query("SELECT * FROM contact_form ORDER BY created_at DESC");
    $records = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Single record view
$singleRecord = null;
if ($viewMode === 'record' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    if ($id > 0) {
        $stmt = $pdo->prepare("SELECT * FROM contact_form WHERE id = ?");
        $stmt->execute([$id]);
        $singleRecord = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$singleRecord) {
            $errors[] = "Record not found.";
            $viewMode = 'ledger';
        }
    } else {
        $errors[] = "Invalid record id.";
        $viewMode = 'ledger';
    }
}

// Form prefill values
$formValues = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'message' => '',
    'edit_id' => -1
];
if ($editRecord) {
    $formValues['name'] = $editRecord['name'];
    $formValues['email'] = $editRecord['email'];
    $formValues['phone'] = $editRecord['phone'];
    $formValues['message'] = $editRecord['message'];
    $formValues['edit_id'] = $editRecord['id'];
} elseif ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $formValues['name'] = $_POST['name'] ?? '';
    $formValues['email'] = $_POST['email'] ?? '';
    $formValues['phone'] = $_POST['phone'] ?? '';
    $formValues['message'] = $_POST['message'] ?? '';
    $formValues['edit_id'] = isset($_POST['edit_id']) ? intval($_POST['edit_id']) : -1;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="utf-8" />
<meta name="viewport" content="width=device-width,initial-scale=1" />
<title>PHP Mini Assignment </title>
<link href="https://fonts.googleapis.com/css2?family=Crimson+Text:ital,wght@0,600;0,700;1,400&family=Rye&family=Special+Elite&display=swap" rel="stylesheet">
<link rel="stylesheet" href="rdr.css">
<style>
    :root {
        --paper: #f4e4bc;
        --ledger-paper: #e6dfc8;
        --ink: #2a1a10;
        --blood: #8a0303;
        --ember: #ff4500;
        --charcoal: #1a1a1a;
        --gold: #d4af37;
    }

    body {
        margin: 0;
        padding: 50px 0;
        background: 
            linear-gradient(rgba(0,0,0,0.3), rgba(0,0,0,0.3)),
            url('https://wallpapercave.com/wp/wp15639918.jpg'),
            #3b2716;
        min-height: 100vh;
        display: flex;
        flex-direction: column;
        align-items: center;
        font-family: 'Crimson Text', serif;
        overflow-y: auto; 
        perspective: 1200px;
    }

    /* --- NAVIGATION BUTTON --- */
    .nav-plank {
        margin-bottom: 20px;
        z-index: 100;
        cursor: pointer;
        transition: transform 0.2s;
    }
    
    .nav-plank button {
        background: #5c3a21;
        color: #d4af37;
        border: 3px solid #2a1a10;
        padding: 12px 30px;
        font-family: 'Rye', serif;
        font-size: 18px;
        text-transform: uppercase;
        border-radius: 4px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.5);
        background-image: url('https://wallpapercave.com/wp/wp11229742.jpg');
        cursor: pointer;
    }

    .nav-plank:hover { transform: translateY(-3px); }

    /* --- CONTAINER WRAPPER --- */
    .container-wrapper {
        position: relative;
        width: 95%;
        max-width: 600px; 
        height: 700px;
        transform-style: preserve-3d;
    }

    .view-panel {
        width: 100%;
        height: 100%;
        position: absolute;
        top: 0; left: 0;
        background-color: var(--paper);
        background-image: url('https://www.transparenttextures.com/patterns/aged-paper.png');
        box-shadow: 0 10px 30px var(--charcoal);
        backface-visibility: hidden;
        transition: transform 0.8s cubic-bezier(0.68, -0.55, 0.265, 1.55);
        display: flex;
        flex-direction: column;
        border-radius: 5px;
    }

    .poster {
        z-index: 2;
        transform: rotateY(0deg);
        border: 1px solid rgba(0,0,0,0.2); 
    }

    .ledger {
        background-color: var(--ledger-paper);
        border: 8px solid var(--ink);
        transform: rotateY(180deg);
        z-index: 1;
    }

    .show-ledger .poster { transform: rotateY(-180deg); }
    .show-ledger .ledger { transform: rotateY(0deg); }

    .content-area {
        padding: 40px;
        height: 100%;
        box-sizing: border-box;
        overflow-y: auto;
        scrollbar-width: thin;
        scrollbar-color: var(--gold) var(--ink);
    }
    .content-area::-webkit-scrollbar { width: 8px; }
    .content-area::-webkit-scrollbar-track { background: rgba(0,0,0,0.1); }
    .content-area::-webkit-scrollbar-thumb { background: var(--gold); border: 1px solid var(--ink); }

    h1 { font-family: 'Rye', serif; font-size: 42px; margin: 0; color: var(--ink); text-transform: uppercase; border-bottom: 3px solid var(--ink); text-align: center; }
    h2 { font-family: 'Rye', serif; font-size: 16px; color: var(--blood); text-transform: uppercase; margin-bottom: 20px; text-align: center; }

    .input-group { margin-bottom: 15px; text-align: left; }
    label { font-family: 'Rye', serif; color: var(--ink); display: block; margin-bottom: 5px; }
    input, textarea {
        width: 100%; padding: 10px; box-sizing: border-box;
        font-family: 'Crimson Text', serif; font-weight: bold; font-size: 18px;
        color: var(--ink); background: transparent; border: none;
        border-bottom: 2px solid var(--ink); transition: 0.2s;
    }
    input:focus, textarea:focus { outline: none; border-bottom-color: var(--blood); background-color: rgba(0,0,0,0.05); }

    .btn-main {
        width: 100%; padding: 15px; background: var(--ink); color: var(--paper);
        font-family: 'Rye', serif; font-size: 18px; border: 2px solid var(--ink);
        cursor: pointer; text-transform: uppercase; margin-top: 10px; transition: 0.3s;
    }
    .btn-main:hover { background: var(--blood); border-color: var(--gold); }

    /* Go Back button styling (kept decorative) */
    .btn-back {
        width: auto;
        display: inline-block;
        padding: 12px 30px;
        background: #5c3a21;
        color: #d4af37;
        border: 3px solid #2a1a10;
        font-family: 'Rye', serif;
        font-size: 18px;
        text-transform: uppercase;
        border-radius: 4px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.5);
        background-image: url('https://wallpapercave.com/wp/wp11229742.jpg');
        text-decoration: none;
        cursor: pointer;
        float: none;
        margin-top: 20px;
    }
    .btn-back:hover { transform: translateY(-3px); }

    table { width: 100%; border-collapse: collapse; font-family: 'Special Elite', cursive; font-size: 14px; margin-top: 10px; }
    thead { position: sticky; top: 0; background: var(--ink); color: var(--paper); }
    th { padding: 10px; font-family: 'Rye', serif; }
    
    td { 
        padding: 10px; 
        border-bottom: 1px solid rgba(42, 26, 16, 0.3); 
    }
    tr:hover { background-color: rgba(138, 3, 3, 0.1); }
    
    .action-btn { padding: 4px 8px; margin: 0 2px; font-family: 'Rye', serif; cursor: pointer; border: 1px solid var(--ink); text-decoration: none; color: inherit;}
    .edit-btn { background: var(--gold); }
    .del-btn { background: var(--blood); color: white; }

    .stamp-wrapper {
        position: absolute; top:0; left:0; right:0; bottom:0; pointer-events:none; 
        display:flex; align-items:center; justify-content:center; z-index:10;
    }
    .stamp-text {
        font-family: 'Rye', serif; font-size: 60px; color: rgba(138, 3, 3, 0.9);
        border: 8px solid rgba(138, 3, 3, 0.9); padding: 10px 30px;
        transform: scale(3) rotate(-15deg); opacity: 0;
        transition: all 0.3s cubic-bezier(0.175, 0.885, 0.32, 1.275);
        mask-image: url('https://www.transparenttextures.com/patterns/black-scales.png');
        -webkit-mask-image: url('https://www.transparenttextures.com/patterns/black-scales.png');
    }
    .stamp-active { opacity: 1 !important; transform: scale(1) rotate(-15deg) !important; }

    /* Modal overlay (server toggled) */
    .modal-overlay {
        position: fixed; top: 0; left: 0; width: 100%; height: 100%;
        background: rgba(0,0,0,0.8); z-index: 2000;
        display: none; justify-content: center; align-items: center;
    }
    .modal-overlay.show {
        display: flex;
    }
    .modal-content {
        background: var(--paper);
        background-image: url('https://www.transparenttextures.com/patterns/aged-paper.png');
        padding: 30px;
        width: 90%; max-width: 400px;
        border: 4px solid var(--ink);
        border-radius: 4px;
        text-align: left;
        position: relative;
        box-shadow: 0 0 50px rgba(0,0,0,0.9);
        animation: fadeIn 0.3s ease;
    }
    @keyframes fadeIn { from { opacity: 0; transform: scale(0.9); } to { opacity: 1; transform: scale(1); } }

    .modal-row { margin-bottom: 15px; border-bottom: 1px dashed rgba(0,0,0,0.3); padding-bottom: 5px; }
    .modal-label { font-family: 'Rye', serif; font-size: 14px; color: var(--ink); display: block; }
    .modal-value { font-family: 'Crimson Text', serif; font-size: 20px; color: var(--blood); font-weight: bold; }
    
    /* CHANGED: make CLOSE decorative & lighter (matches Go Back / nav) */
    .close-modal {
        display: block;
        text-align: center;
        text-decoration: none;
        padding: 12px 30px;
        background: #5c3a21;
        color: #d4af37;
        border: 3px solid #2a1a10;
        font-family: 'Rye', serif;
        font-size: 18px;
        text-transform: uppercase;
        border-radius: 4px;
        box-shadow: 0 5px 15px rgba(0,0,0,0.5);
        background-image: url('https://wallpapercave.com/wp/wp11229742.jpg');
        cursor: pointer;
        width: auto;
        margin-top: 20px;
    }
    .close-modal:hover { transform: translateY(-3px); }

    #modal-message {
        font-size: 16px; 
        font-weight: normal; 
        display: block; 
        margin-top: 10px;
        white-space: pre-wrap;
        word-wrap: break-word;
        overflow-wrap: break-word;
        max-height: 300px; 
        overflow-y: auto;
        padding: 10px;
        background: rgba(0,0,0,0.03);
        border-radius: 4px;
    }

    #bountyTable td { max-width: 150px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    #bountyTable td:nth-child(4) { max-width: 100px; }
    a.link-reset { color: inherit; text-decoration: none; }
</style>
</head>
<body>

    <div class="nav-plank">
        <?php if ($viewMode === 'ledger'): ?>
            <a href="<?php echo e($_SERVER['PHP_SELF']); ?>" class="link-reset"><button id="navBtn">Return to Form</button></a>
        <?php else: ?>
            <a href="<?php echo e($_SERVER['PHP_SELF']); ?>?view=ledger" class="link-reset"><button id="navBtn">View Records</button></a>
        <?php endif; ?>
    </div>

    <div class="container-wrapper <?php echo ($viewMode === 'ledger') ? 'show-ledger' : ''; ?>" id="mainContainer">
        
        <div class="view-panel poster">
            <div class="content-area">
                <h1 id="form-title"><?php echo ($formValues['edit_id'] >= 0) ? 'EDIT ENTRY' : 'Form Submission'; ?></h1>

                <?php if (!empty($errors)): ?>
                    <div style="background:#ffe6e6;border:1px solid #e0b4b4;padding:12px;margin-bottom:10px;color:#800;">
                        <?php foreach ($errors as $err) echo '<div>' . e($err) . '</div>'; ?>
                    </div>
                <?php endif; ?>
                <?php if ($success): ?>
                    <div style="background:#e6ffea;border:1px solid #b4e0c4;padding:12px;margin-bottom:10px;color:#064;">
                        <?php echo e($success); ?>
                    </div>
                <?php endif; ?>

                <form id="bountyForm" method="post" action="<?php echo e($_SERVER['PHP_SELF']); ?>">
                    <input type="hidden" id="edit-index" name="edit_id" value="<?php echo e($formValues['edit_id']); ?>">
                    
                    <div class="input-group">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" required placeholder=" " value="<?php echo e($formValues['name']); ?>">
                    </div>

                    <div class="input-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" required placeholder=" " value="<?php echo e($formValues['email']); ?>">
                    </div>

                    <div class="input-group">
                        <label for="phone">Phone Number</label>
                        <input type="tel" id="phone" name="phone" required placeholder=" " value="<?php echo e($formValues['phone']); ?>">
                    </div>

                    <div class="input-group">
                        <label for="message">Message</label>
                        <textarea id="message" name="message" required placeholder=" " style="min-height: 80px;"><?php echo e($formValues['message']); ?></textarea>
                    </div>

                    <button type="submit" id="submitBtn" class="btn-main"><?php echo ($formValues['edit_id'] >= 0) ? 'UPDATE RECORD' : 'Submit'; ?></button>
                </form>
            </div>
            <div class="stamp-wrapper">
                <div class="stamp-text" id="stamp">RECORDED</div>
            </div>
        </div>

        <div class="view-panel ledger">
            <div class="content-area">
                <h1 style="border:none; font-size:32px;">Submitted Data</h1>
                <div style="border-bottom: 2px double var(--ink); margin-bottom: 10px;"></div>
                <div style="font-size: 12px; text-align: center; margin-bottom: 10px; opacity: 0.7; font-style: italic;">* Click any row to view full details</div>

                <div id="tableContainer">
                    <table id="bountyTable">
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email</th>
                                <th>Phone</th>
                                <th>Msg</th>
                                <th>Act</th>
                            </tr>
                        </thead>
                        <tbody id="tableBody">
                        <?php if (empty($records)): ?>
                            <tr><td colspan="5" style="text-align:center;padding:20px;color:var(--ink);font-style:italic;">No records found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($records as $row): ?>
                                <?php
                                    $shortMsg = mb_strlen($row['message']) > 8 ? mb_substr($row['message'], 0, 8) . '...' : $row['message'];
                                ?>
                                <tr>
                                    <td><a class="link-reset" href="<?php echo e($_SERVER['PHP_SELF']); ?>?view=record&id=<?php echo e($row['id']); ?>"><?php echo e($row['name']); ?></a></td>
                                    <td><a class="link-reset" href="<?php echo e($_SERVER['PHP_SELF']); ?>?view=record&id=<?php echo e($row['id']); ?>" title="<?php echo e($row['email']); ?>"><?php echo e($row['email']); ?></a></td>
                                    <td><a class="link-reset" href="<?php echo e($_SERVER['PHP_SELF']); ?>?view=record&id=<?php echo e($row['id']); ?>"><?php echo e($row['phone']); ?></a></td>
                                    <td><a class="link-reset" href="<?php echo e($_SERVER['PHP_SELF']); ?>?view=record&id=<?php echo e($row['id']); ?>" title="Click to read full message"><?php echo e($shortMsg); ?></a></td>
                                    <td style="white-space:nowrap;">
                                        <a class="action-btn edit-btn" href="<?php echo e($_SERVER['PHP_SELF']); ?>?edit=<?php echo e($row['id']); ?>">✎</a>
                                        <a class="action-btn del-btn" href="<?php echo e($_SERVER['PHP_SELF']); ?>?delete=<?php echo e($row['id']); ?>" onclick="return confirm('Delete this record?');">✕</a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <!-- Updated Go Back button (uses .btn-back styling above) -->
                <a href="<?php echo e($_SERVER['PHP_SELF']); ?>" class="btn-back">Go Back</a>
            </div>
        </div>
    </div>

    <div id="viewModal" class="modal-overlay <?php echo ($viewMode === 'record' && $singleRecord) ? 'show' : ''; ?>">
        <?php if ($singleRecord): ?>
        <div class="modal-content">
            <h2 style="margin-top:0; border-bottom: 2px solid var(--ink); padding-bottom:10px;">Full Record</h2>
            
            <div class="modal-row">
                <span class="modal-label">NAME:</span>
                <span class="modal-value" id="modal-name"><?php echo e($singleRecord['name']); ?></span>
            </div>
            <div class="modal-row">
                <span class="modal-label">EMAIL:</span>
                <span class="modal-value" id="modal-email" style="word-break: break-all;"><?php echo e($singleRecord['email']); ?></span>
            </div>
            <div class="modal-row">
                <span class="modal-label">PHONE:</span>
                <span class="modal-value" id="modal-phone"><?php echo e($singleRecord['phone']); ?></span>
            </div>
            <div class="modal-row" style="border:none; display: block;">
                <span class="modal-label">MESSAGE:</span>
                <div id="modal-message"><?php echo nl2br(e($singleRecord['message'])); ?></div>
            </div>

            <!-- CLOSE uses the decorative .close-modal styling (changed) -->
            <a href="<?php echo e($_SERVER['PHP_SELF']); ?>?view=ledger" class="close-modal">CLOSE</a>
        </div>
        <?php endif; ?>
    </div>

</body>
</html>
