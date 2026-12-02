<?php
session_start();
$pageTitle = 'About';
$activePage = 'about';
require __DIR__ . '/includes/public_header.php';
?>

<section class="section">
    <div class="container">
        <div class="section-heading">
            <div class="eyebrow-label" style="text-align:center;">ABOUT EXAMGEN</div>
            <h2>Exams That Work for Teachers and Students.</h2>
            <p>ExamGen is a local exam platform. Teachers build a bank of questions, assemble randomized exams from it, and share them by link or print them for the classroom.</p>
        </div>

        <div class="card-grid three">
            <div class="feature-card">
                <div class="icon-chip mint">👩‍🏫</div>
                <h3>For Teachers</h3>
                <p>Write questions once, reuse them across exams, schedule when each exam opens and closes, and review or adjust every grade.</p>
            </div>
            <div class="feature-card">
                <div class="icon-chip blue">🎓</div>
                <h3>For Students</h3>
                <p>Open the link your teacher shares, take the exam with drag-and-drop and other interactive questions, and see your results right away.</p>
            </div>
            <div class="feature-card">
                <div class="icon-chip lavender">🔒</div>
                <h3>Fair by Design</h3>
                <p>Questions and answer options are shuffled for each student, so no two students see the exam in quite the same order.</p>
            </div>
        </div>
    </div>
</section>

<section class="section soft">
    <div class="container">
        <div class="hero-grid">
            <div>
                <div class="eyebrow-label">HOW IT WORKS</div>
                <h2 style="font-size:34px; font-weight:800; color:var(--green-dark); margin:0 0 16px;">From Question Bank to Result in Four Steps.</h2>
                <p style="color:var(--text-body); font-size:15px; max-width:460px;">Everything runs on your own computer or network, so your questions and your students' results stay with you.</p>
                <div style="margin-top:28px;">
                    <a href="register.php" class="btn btn-primary">Create Your Account</a>
                </div>
            </div>
            <div class="panel">
                <ul class="steps">
                    <li><span class="step-num">1</span><div><strong>Build the bank</strong><p>Add questions by form or import many at once from a spreadsheet.</p></div></li>
                    <li><span class="step-num">2</span><div><strong>Create an exam</strong><p>Pick questions, set a timer and schedule, and get a shareable link.</p></div></li>
                    <li><span class="step-num">3</span><div><strong>Students take it</strong><p>They log in, open the link, and answer within the time window.</p></div></li>
                    <li><span class="step-num">4</span><div><strong>Review the results</strong><p>Auto-graded on submit, with teacher review and optional retakes.</p></div></li>
                </ul>
            </div>
        </div>
    </div>
</section>

<style>
.steps li { display: flex; gap: 16px; margin-bottom: 22px; }
.steps li:last-child { margin-bottom: 0; }
.steps p { margin: 4px 0 0; font-size: 14px; color: var(--text-body); }
.step-num {
    width: 34px; height: 34px; border-radius: 10px; flex-shrink: 0;
    background: var(--mint-icon); color: var(--green-dark);
    display: flex; align-items: center; justify-content: center; font-weight: 700;
}
</style>

<?php require __DIR__ . '/includes/public_footer.php'; ?>
