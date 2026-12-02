<?php
session_start();
$pageTitle = 'Tools';
$activePage = 'tools';
require __DIR__ . '/includes/public_header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-heading" style="text-align:left; margin-left:0; max-width:760px;">
            <div class="eyebrow-label">SYSTEM TOOLS</div>
            <h2>Everything You Need to Run an Exam.</h2>
            <p>Manage the whole exam cycle, from writing questions to reviewing results, in one organized platform.</p>
        </div>

        <div class="card-grid">
            <div class="feature-card">
                <div class="icon-chip mint">📚</div>
                <h3>Question Bank</h3>
                <p>Tag questions by subject and topic. Add them one at a time or import many from a CSV file.</p>
            </div>
            <div class="feature-card">
                <div class="icon-chip blue">📝</div>
                <h3>Exam Builder</h3>
                <p>Pick questions from the bank, set a time limit, choose shuffle options, and generate a shareable link.</p>
            </div>
            <div class="feature-card">
                <div class="icon-chip lavender">🗓️</div>
                <h3>Scheduling</h3>
                <p>Set optional open and close times so an exam is only available when you want it to be.</p>
            </div>
            <div class="feature-card">
                <div class="icon-chip peach">✅</div>
                <h3>Auto-Grading with Review</h3>
                <p>Answers are graded on submit. Teachers can open any attempt and adjust points question by question.</p>
            </div>
            <div class="feature-card">
                <div class="icon-chip mint">🔁</div>
                <h3>Retake Requests</h3>
                <p>Students can request a retake at any time, and teachers approve or deny each request.</p>
            </div>
            <div class="feature-card">
                <div class="icon-chip blue">🖨️</div>
                <h3>Printable Exams</h3>
                <p>Print a paper copy with an answer key. Interactive questions switch to numbered blanks and lettered matching.</p>
            </div>
        </div>
    </div>
</section>

<section class="section soft">
    <div class="container">
        <div class="section-heading">
            <div class="eyebrow-label" style="text-align:center;">QUESTION TYPES</div>
            <h2>Seven Ways to Ask a Question.</h2>
            <p>Mix interactive and traditional formats in the same exam.</p>
        </div>

        <div class="card-grid">
            <div class="feature-card">
                <h3>Drag and Drop</h3>
                <p>Matching, ordering, and categorization questions that students answer by dragging items into place.</p>
            </div>
            <div class="feature-card">
                <h3>Choice Questions</h3>
                <p>Multiple choice, multi-select, and true or false.</p>
            </div>
            <div class="feature-card">
                <h3>Typed Answers</h3>
                <p>Fill-in-the-blank questions with one or more blanks, graded case-insensitively.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta-banner">
            <div class="eyebrow-label">GET STARTED WITH EXAMGEN</div>
            <h2>Ready to Build Your First Exam?</h2>
            <p>Create your account and start adding questions to your bank.</p>
            <a href="register.php" class="btn btn-white">Create Your Account</a>
        </div>
    </div>
</section>

<?php require __DIR__ . '/includes/public_footer.php'; ?>
