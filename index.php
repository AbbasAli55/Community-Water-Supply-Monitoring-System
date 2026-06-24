<?php
require_once 'includes/header.php';
?>

<style>
    .hero-section {
        background: url('https://images.unsplash.com/photo-1550505095-81378a675095?ixlib=rb-4.0.3&auto=format&fit=crop&w=1920&q=80') repeat-x center center;
        background-size: 120%;
        padding: 100px 0;
        color: white;
        position: relative;
        border-radius: 15px;
        overflow: hidden;
        box-shadow: 0 10px 30px  rgba(0,0,0,0.2);
        margin-top: 20px;
        transition: background-position 8s ease-in-out, background-size 8s ease-in-out;
    }
    .hero-section:hover {
        background-position: right center;
        background-size: 130%;
    }
    .hero-overlay {
        position: absolute;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: linear-gradient(to right, rgba(18, 18, 18, 0.6), rgba(0, 59, 92, 0.3));
        backdrop-filter: blur(6px);
    }
    .hero-content {
        position: relative;
        z-index: 1;
    }
    /* Water Wave Animation CSS */
    .waves {
        position: absolute;
        bottom: 0;
        left: 0;
        width: 100%;
        height: 80px;
        z-index: 2;
    }
    .parallax > use {
        animation: move-forever 12s cubic-bezier(.55,.5,.45,.5) infinite;
    }
    .parallax > use:nth-child(1) {
        animation-delay: -2s;
        animation-duration: 4s;
    }
    .parallax > use:nth-child(2) {
        animation-delay: -3s;
        animation-duration: 5s;
    }
    .parallax > use:nth-child(3) {
        animation-delay: -4s;
        animation-duration: 7s;
    }
    @keyframes move-forever {
        0% { transform: translate3d(-90px,0,0); }
        100% { transform: translate3d(85px,0,0); }
    }
</style>

<div class="container mb-5">
    <div class="hero-section text-center">
        <div class="hero-overlay"></div>
        <div class="hero-content py-5">
            <h1 class="display-3 fw-bold mb-4">Community Water Supply</h1>
            <p class="lead mb-5 fs-4 px-3">A community-driven platform to report water shortages, track maintenance issues, and view tanker delivery schedules.</p>
            <?php if (!isset($_SESSION['user_id'])): ?>
                <a href="register.php" class="btn btn-primary btn-lg fw-bold px-4 py-2 me-2 mb-2">Join the Community</a>
                <a href="login.php" class="btn btn-outline-light btn-lg px-4 py-2 mb-2">Login</a>
            <?php else: ?>
                <a href="<?= $_SESSION['role'] === 'Admin' ? 'admin_dashboard.php' : 'user_dashboard.php' ?>" class="btn btn-primary btn-lg fw-bold px-5 py-3">Go to Dashboard</a>
            <?php endif; ?>
        </div>
        
        <!-- Animated Water Waves -->
        <svg class="waves" xmlns="http://www.w3.org/2000/svg" xmlns:xlink="http://www.w3.org/1999/xlink" viewBox="0 24 150 28" preserveAspectRatio="none" shape-rendering="auto">
            <defs>
                <path id="gentle-wave" d="M-160 44c30 0 58-18 88-18s 58 18 88 18 58-18 88-18 58 18 88 18 v44h-352z" />
            </defs>
            <g class="parallax">
                <use xlink:href="#gentle-wave" x="48" y="0" fill="rgba(255, 255, 255, 0.6)" />
                <use xlink:href="#gentle-wave" x="48" y="3" fill="rgba(255, 255, 255, 0.4)" />
                <use xlink:href="#gentle-wave" x="48" y="5" fill="rgba(255, 255, 255, 0.2)" />
                <use xlink:href="#gentle-wave" x="48" y="7" fill="rgba(255, 255, 255, 0.8)" />
            </g>
        </svg>
    </div>
</div>

<div class="container mb-5 mt-4">
    <div class="row g-4 text-center">
        <div class="col-md-4">
            <div class="card h-100 p-4 shadow-sm border-0">
                <div class="card-body">
                    <div class="display-4 text-primary mb-3">💧</div>
                    <h4 class="fw-bold text-primary">Report Shortages</h4>
                    <p class="text-muted">Quickly alert the community and authorities about water scarcity in your area.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 p-4 shadow-sm border-0">
                <div class="card-body">
                    <div class="display-4 text-warning mb-3">🔧</div>
                    <h4 class="fw-bold text-primary">Track Maintenance</h4>
                    <p class="text-muted">Report broken pipes or leaks and track the repair progress in real-time.</p>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card h-100 p-4 shadow-sm border-0">
                <div class="card-body">
                    <div class="display-4 text-success mb-3">🚚</div>
                    <h4 class="fw-bold text-primary">Tanker Schedules</h4>
                    <p class="text-muted">Stay informed about upcoming water tanker deliveries to your neighborhood.</p>
                </div>
            </div>
        </div>
    </div>
</div>
<?php require_once 'includes/footer.php'; ?>