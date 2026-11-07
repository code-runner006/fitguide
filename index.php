<?php
require "includes/bootstrap.php";

// Logged-in users go straight to their dashboard
if (is_logged_in()) {
    redirect("home.php");
}

$pageTitle = "Eat smart, train better";
$layout = "public";
require "includes/header.php";
?>
<section class="hero">
    <div class="container">
        <div>
            <span class="eyebrow">Made for Pakistani meals</span>
            <h1>Know exactly what to eat to reach <em>your</em> goal</h1>
            <p class="lead">
                FitGuide turns your height, weight and activity into daily calorie and macro targets,
                then helps you track roti, daal, karahi and everything in between.
            </p>
            <div class="cta">
                <a class="btn btn-primary btn-lg" href="signup.php">Get started free</a>
                <a class="btn btn-outline btn-lg" href="login.php">I have an account</a>
            </div>
            <div class="hero-stats">
                <div><strong>Free to use</strong>No payment needed</div>
                <div><strong>Pakistani foods</strong>Desi macros included</div>
                <div><strong>Mobile friendly</strong>Works on any screen</div>
            </div>
        </div>

        <div class="preview">
            <div class="preview-head">
                <strong>Today</strong>
                <span class="badge">Sample</span>
            </div>
            <div class="ring" style="--p:68">
                <div class="ring-center"><strong>1,424</strong><span>of 2,094 kcal</span></div>
            </div>
            <div class="macro-row">
                <div class="top"><span>Protein</span><span>96 / 140 g</span></div>
                <div class="bar"><span style="width:69%; background:var(--c-pro)"></span></div>
            </div>
            <div class="macro-row">
                <div class="top"><span>Carbs</span><span>168 / 253 g</span></div>
                <div class="bar"><span style="width:66%; background:var(--c-carb)"></span></div>
            </div>
            <div class="macro-row">
                <div class="top"><span>Fat</span><span>38 / 58 g</span></div>
                <div class="bar"><span style="width:66%; background:var(--c-fat)"></span></div>
            </div>
        </div>
    </div>
</section>

<section class="section" id="features">
    <div class="container">
        <div class="section-head">
            <h2>Everything you need in one place</h2>
            <p class="muted">Simple tools that work together, from setting a target to tracking your progress.</p>
        </div>
        <div class="grid grid-3">
            <div class="card feature">
                <div class="ico"><svg class="icon"><use href="#i-target"/></svg></div>
                <h3>Personal targets</h3>
                <p>Daily calories, protein, carbs and fat worked out from your body and your goal.</p>
            </div>
            <div class="card feature">
                <div class="ico"><svg class="icon"><use href="#i-foods"/></svg></div>
                <h3>Pakistani food database</h3>
                <p>Search desi dishes and see their approximate macros per serving.</p>
            </div>
            <div class="card feature">
                <div class="ico"><svg class="icon"><use href="#i-diary"/></svg></div>
                <h3>Daily food diary</h3>
                <p>Log breakfast, lunch, dinner and snacks, and see how you compare with your targets.</p>
            </div>
            <div class="card feature">
                <div class="ico"><svg class="icon"><use href="#i-exercises"/></svg></div>
                <h3>Exercise guide</h3>
                <p>Browse exercises by muscle group and difficulty, with simple instructions.</p>
            </div>
            <div class="card feature">
                <div class="ico"><svg class="icon"><use href="#i-progress"/></svg></div>
                <h3>Progress tracking</h3>
                <p>Log your weight over time and watch the trend on a chart.</p>
            </div>
            <div class="card feature">
                <div class="ico"><svg class="icon"><use href="#i-shield"/></svg></div>
                <h3>Secure accounts</h3>
                <p>Passwords are hashed and sessions are protected, so your data stays yours.</p>
            </div>
        </div>
    </div>
</section>

<section class="section alt" id="how">
    <div class="container">
        <div class="section-head">
            <h2>How it works</h2>
            <p class="muted">Three steps and you are on your way.</p>
        </div>
        <div class="grid grid-3">
            <div class="card">
                <div class="num">1</div>
                <h3>Create your account</h3>
                <p class="muted">Tell us your age, height, weight, activity level and goal.</p>
            </div>
            <div class="card">
                <div class="num">2</div>
                <h3>Get your targets</h3>
                <p class="muted">We calculate your daily calories and macros automatically.</p>
            </div>
            <div class="card">
                <div class="num">3</div>
                <h3>Track and improve</h3>
                <p class="muted">Log what you eat, train smart and watch your progress.</p>
            </div>
        </div>
    </div>
</section>

<section class="section" id="foods">
    <div class="container">
        <div class="section-head">
            <h2>Your food, your macros</h2>
            <p class="muted">Everyday Pakistani meals, not just foreign foods you never eat.</p>
        </div>
        <div class="chips">
            <span class="chip">Roti</span><span class="chip">Daal chawal</span>
            <span class="chip">Chicken karahi</span><span class="chip">Seekh kabab</span>
            <span class="chip">Biryani</span><span class="chip">Nihari</span>
            <span class="chip">Halwa puri</span><span class="chip">Aloo paratha</span>
            <span class="chip">Lassi</span><span class="chip">Chana chaat</span>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <div class="cta-band">
            <h2>Ready to start?</h2>
            <p>Create your free account in about a minute.</p>
            <a class="btn btn-lg" href="signup.php">Create my account</a>
        </div>
    </div>
</section>
<?php require "includes/footer.php"; ?>