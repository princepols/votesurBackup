<?php
require_once __DIR__ . '/../config.php';
session_start();

$page_title = 'Voter Station';
$message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $student_id = trim($_POST['student_id'] ?? '');

    if ($student_id === '') {
        $message = 'Please enter or scan your Student ID.';
    } else {
        // 🔍 Check if student ID exists in the registered_voters list (admin-registered)
        $stmt = $pdo->prepare('SELECT * FROM registered_voters WHERE TRIM(student_id) = TRIM(?)');
        $stmt->execute([$student_id]);
        $reg = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$reg) {
            $message = 'This Student ID is not registered for voting. Please contact the administrator.';
        } else {
            // ✅ Student is registered — check if already in students table
            $stmt2 = $pdo->prepare('SELECT * FROM students WHERE TRIM(student_id) = TRIM(?)');
            $stmt2->execute([$student_id]);
            $student = $stmt2->fetch(PDO::FETCH_ASSOC);

            // If not found, insert student record for tracking votes
            if (!$student) {
                $ins = $pdo->prepare('INSERT INTO students (student_id, name, voted) VALUES (?, ?, 0)');
                $ins->execute([$student_id, $reg['student_name'] ?? null]);
                $student = ['student_id' => $student_id, 'voted' => 0];
            }

            // Check if already voted
            if (!empty($student['voted']) && $student['voted'] == 1) {
                $message = 'This Student ID has already voted. Access refused.';
            } else {
                $_SESSION['voter_student_id'] = $student_id;
                header('Location: vote.php');
                exit;
            }
        }
    }
}

include __DIR__ . '/../includes/header.php';
?>

<div class="row justify-content-center">
  <div class="col-md-6">
    <div class="card card-modern p-4 shadow-lg">
      <h4 class="mb-1 text-center">Voter Station</h4>
      <p class="small-muted text-center mb-3">
        Please enter your Student ID to start voting.<br>
        <span class="text-danger">Only IDs registered by the administrator are valid.</span>
      </p>

      <?php if ($message): ?>
        <div class="alert alert-danger text-center"><?php echo htmlspecialchars($message); ?></div>
      <?php endif; ?>

      <form method="post" class="row g-3" id="idForm">
        <div class="col-12">
          <label class="form-label fw-bold">Student ID</label>
          <input class="form-control form-control-lg"
                 id="student_id"
                 name="student_id"
                 autofocus
                 required
                 placeholder="Scan or type your Student ID here...">
        </div>
        <div class="col-12 text-center mt-3">
          <button class="btn btn-violet btn-lg px-5" type="submit">
            <i class="fas fa-vote-yea me-2"></i> Start Voting
          </button>
        </div>
      </form>
    </div>

    <!-- About / Purpose Section -->
    <div class="card card-modern p-4 mt-4">
      <h5 class="mb-2">About VoteSure</h5>
      <p class="small-muted">VoteSure's main objective is to prioritize the voter experience first. This is achieved by making sure the system is user-friendly and lightweight, enabling voters to cast their ballots fast and effortlessly. Because of the emphasis on usability, voters need little assistance or technical support to use the platform effectively. VoteSure promotes greater participation rates in Students Government Council and small organizational elections by streamlining the voting process. In the end, the system's ease of use reduces the entry barrier, making digital voting a sensible and alluring option for any small group.</p>

      <div class="mt-3">
        <h6>Purpose</h6>
        <p class="small-muted">To digitalized and simplify the election process for schools or organizations by allowing students to vote securely.</p>

        <h6>Introduction</h6>
        <p class="small-muted">This station lets voters authenticate using their Student ID. Once verified, voters can participate in currently active elections created by administrators. Administrators control who is allowed to vote by registering voter IDs.</p>

        <h6>Core Functionality</h6>
        <p class="small-muted">One of VoteSure's functionality serves as the secure portal where registered students cast their votes. It authenticates voters using their assigned student ID, displays candidates clearly, restrict multiple submissions, and securely records votes while maintaining voter privacy. Once submitted, the vote is final and the system marks the voter as completed to ensure fair and reliable.</p>

        <h6>How to Vote</h6>
        <ol class="small-muted">
          <li>Register your Student ID from Adminstrators.</li>
          <li>Enter or scan your Student ID in the field above and click "Start Voting".</li>
          <li>Select one candidate for each party list/position.</li>
          <li>Review your choices and submit. A confirmation screen will appear when your vote is recorded.</li>
        </ol>

        <h6>Credits</h6>
        <p class="small-muted">Group 10 Researchers:</p>
        <ul class="small-muted">
          <li>Adrian Manuel Gaspe</li>
          <li>Prince Ryan Policianos</li>
          <li>Mon Calix Lucena</li>
          <li>Nathalie Suzynne Hemelian</li>
        </ul>
        <p class="small-muted">Research Adviser: Dr. Archie S. Gonzaga, MAEDITI, LPT</p>
      </div>

      <div class="mt-3 small-muted">
        <strong>Note:</strong> If your Student ID is not registered or you encounter issues, contact the election administrator. For technical problems, report to the support team.
      </div>
    </div>


<!-- DELETE THIS IF YOU WANT THE LEGACY -->
<!-- Contact Admin card -->
    <div class="card card-modern p-4 mt-4" id="contact">
      <h5 class="mb-2">Need help? Contact us!</h5>
      <p class="small-muted">Use this form to send a message to adminstrator. Provide your Student ID and a message about your concern or questions. Please do not flood the message. Thank you!</p>

      <?php if (!empty($_SESSION['flash_message'])): 
        $fm = $_SESSION['flash_message']; 
        echo '<div class="alert alert-' . htmlspecialchars($fm['type']) . '">' . htmlspecialchars($fm['message']) . '</div>';
        unset($_SESSION['flash_message']);
      endif; ?>

      <form method="post" action="contact_submit.php" class="row g-3">
        <input type="hidden" name="contact_submit" value="1">
        <div class="col-md-6">
          <label class="form-label">Student ID</label>
          <input class="form-control" name="student_id" placeholder="Student ID (optional)">
        </div>
        <div class="col-md-6">
          <label class="form-label">Full Name</label>
          <input class="form-control" name="name" placeholder="Your full name (optional)">
        </div>
        <div class="col-md-6">
          <label class="form-label">Course</label>
          <input class="form-control" name="course" placeholder="Course (optional)">
        </div>
        <div class="col-md-6">
          <label class="form-label">Year</label>
          <input class="form-control" name="year_level" placeholder="Year level (optional)">
        </div>
        <div class="col-12">
          <label class="form-label">Message</label>
          <textarea class="form-control" name="message" rows="4" placeholder="Write your message here..." required></textarea>
        </div>
        <div class="col-12 text-end">
          <button class="btn btn-maroon">Send Message</button>
        </div>
      </form>
    </div>
  </div>


  </div>

<script>
document.getElementById('student_id').addEventListener('keyup', function(e) {
  if (e.key === 'Enter') {
    e.preventDefault();
    document.getElementById('idForm').submit();
  }
});
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>