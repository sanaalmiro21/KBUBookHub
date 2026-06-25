<?php
session_start();
$pageTitle = "KBÜ BookHub - Home";
include 'header.php';
?>

<section class="page-hero hero-main">
    <div class="container">
        <h1>Welcome to <br> KBÜ <span>BookHub</span></h1>
        <p>Your campus university library and bookstore platform. Borrow books, purchase titles, manage loans, and explore the catalog in one place.</p>
        <div class="hero-buttons">
            <a href="catalog.php" class="btn btn-primary">Browse Catalog</a>
            <a href="loans.php" class="btn btn-secondary">My Loans</a>
            <a href="orders.php" class="btn btn-secondary">Order History</a>
        </div>
    </div>
</section>

<div class="container">
    <div class="home-features">
        <div class="card">
            <span style="font-size: 3rem; margin-bottom: 1.5rem;">📚</span>
            <h3 class="card-title">Borrow Books</h3>
            <p>Borrow available books and manage return dates easily.</p>
        </div>
        <div class="card">
            <span style="font-size: 3rem; margin-bottom: 1.5rem;">🔍</span>
            <h3 class="card-title">Live Search</h3>
            <p>Search books instantly by title, author, or category.</p>
        </div>
        <div class="card">
            <span style="font-size: 3rem; margin-bottom: 1.5rem;">📅</span>
            <h3 class="card-title">Manage Loans</h3>
            <p>Renew, return, or track your borrowed books online.</p>
        </div>
        <div class="card">
            <span style="font-size: 3rem; margin-bottom: 1.5rem;">🛍️</span>
            <h3 class="card-title">Book Orders</h3>
            <p>Purchase books and review order history anytime.</p>
        </div>
    </div>
</div>
</div>

<?php include 'footer.php'; ?>