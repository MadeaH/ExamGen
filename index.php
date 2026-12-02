<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>ExamGen | Random Exam Generator</title>
<link rel="stylesheet" href="assets/css/style.css">
</head>
<body>

<nav class="navbar">
    <div class="brand">
        <div class="brand-mark">E</div>
        <div class="brand-text">
            <div class="brand-name">ExamGen</div>
            <div class="brand-tagline">Random Exam Generator</div>
        </div>
    </div>
    <div class="nav-links">
        <a href="index.php" class="active">Home</a>
        <a href="about.php">About</a>
        <a href="tools.php">Tools</a>
    </div>
    <div class="nav-actions">
        <a href="login.php" class="btn btn-outline">Login</a>
        <a href="register.php" class="btn btn-primary">Register</a>
    </div>
</nav>

<section class="hero">
    <div class="container hero-grid">
        <div>
            <div class="eyebrow-pill"><span class="dot"></span> Built for Teachers and Students</div>
            <h1>Build Exams.<br>Grade Instantly.<br>Track Progress.</h1>
            <p class="lead">ExamGen helps teachers create interactive, randomized exams — drag-and-drop, matching, ordering, and more — then share them online or print them for paper testing.</p>
            <div class="hero-actions">
                <a href="register.php" class="btn btn-primary">Get Started</a>
                <a href="tools.php" class="btn btn-outline">Explore Tools</a>
            </div>
        </div>

        <div class="panel">
            <div class="eyebrow-label">WHY EXAMGEN?</div>
            <h2>Designed Around Your Classroom.</h2>
            <p class="desc">A simple way to build, share, and grade exams — online or on paper.</p>

            <div class="card-grid">
                <div class="feature-card">
                    <div class="icon-chip mint">🛡️</div>
                    <h3>Secure Accounts</h3>
                    <p>Students and teachers each get their own login and dashboard.</p>
                </div>
                <div class="feature-card">
                    <div class="icon-chip blue">🖱️</div>
                    <h3>Interactive Questions</h3>
                    <p>Drag-and-drop matching, ordering, categorization, and more.</p>
                </div>
                <div class="feature-card">
                    <div class="icon-chip lavender">🔀</div>
                    <h3>Randomized Exams</h3>
                    <p>Every student gets a shuffled set of questions and options.</p>
                </div>
                <div class="feature-card">
                    <div class="icon-chip peach">🖨️</div>
                    <h3>Printable Copies</h3>
                    <p>Export any exam as a paper test with a matching answer key.</p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section soft">
    <div class="container">
        <div class="section-heading">
            <div class="eyebrow-label" style="text-align:center;">ABOUT EXAMGEN</div>
            <h2>Everything You Need to Run an Exam.</h2>
            <p>From building the question bank to grading the last submission, ExamGen keeps the whole process in one place.</p>
        </div>

        <div class="card-grid three">
            <div class="feature-card">
                <div class="icon-chip mint">📚</div>
                <h3>Question Bank</h3>
                <p>Store questions by subject and topic, ready to reuse across exams.</p>
            </div>
            <div class="feature-card">
                <div class="icon-chip blue">🗓️</div>
                <h3>Scheduled Access</h3>
                <p>Set an open and close window so an exam is only available when you want it to be.</p>
            </div>
            <div class="feature-card">
                <div class="icon-chip lavender">✅</div>
                <h3>Instant Grading</h3>
                <p>Objective questions grade themselves, with results ready the moment a student submits.</p>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta-banner">
            <div class="eyebrow-label">GET STARTED WITH EXAMGEN</div>
            <h2>Ready to Build Your First Exam?</h2>
            <p>Create your account and start adding questions to your bank in minutes.</p>
            <a href="register.php" class="btn btn-white">Create Your Account</a>
        </div>
    </div>
</section>

<footer class="footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <div class="brand" style="margin-bottom:14px;">
                    <div class="brand-mark">E</div>
                    <div class="brand-text">
                        <div class="brand-name">ExamGen</div>
                        <div class="brand-tagline">Random Exam Generator</div>
                    </div>
                </div>
                <p class="desc">A platform for building, sharing, and grading interactive exams online or on paper.</p>
            </div>
            <div>
                <h4>Platform</h4>
                <ul>
                    <li><a href="index.php">Home</a></li>
                    <li><a href="about.php">About</a></li>
                    <li><a href="tools.php">Tools</a></li>
                </ul>
            </div>
            <div>
                <h4>Account</h4>
                <ul>
                    <li><a href="login.php">Login</a></li>
                    <li><a href="register.php">Register</a></li>
                </ul>
            </div>
            <div>
                <h4>Information</h4>
                <ul>
                    <li><a href="about.php">About ExamGen</a></li>
                    <li><a href="tools.php">System Tools</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>&copy; 2026 ExamGen. All rights reserved.</span>
        </div>
    </div>
</footer>

</body>
</html>
