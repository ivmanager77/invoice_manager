<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
redirect_if_logged_in();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Welcome to Invoice Manager</title>
    <link rel="stylesheet" href="assets/css/output.css">
</head>
<body class="min-h-screen bg-bg text-text flex flex-col">
    <main class="mx-auto w-full max-w-6xl flex-1 px-6 py-10 space-y-14">
        <section class="py-8 text-center sm:py-12">
            <img src="assets/images/logo.png" alt="Invoice Manager" class="mx-auto mb-5 h-25 w-25 rounded-2xl object-contain">

            <p class="mb-2 text-xs font-semibold uppercase tracking-[0.25em] text-primary">
                Personal Invoice &amp; Warranty Organizer
            </p>

            <h1 class="mb-4 text-3xl font-bold tracking-tight text-text sm:text-5xl">
                Keep Every Invoice &amp; Warranty Organized
            </h1>

            <p class="mx-auto mb-8 max-w-2xl leading-7 text-text-muted">
                Save your purchase invoices (PDF, images, or manual entries), generate and scan QR codes for instant access, track warranty expiration dates, and ask our built-in AI Chatbot about your records anytime.
            </p>

            <div class="flex flex-col justify-center gap-3 sm:flex-row">
                <a href="register.php"
                   class="rounded-lg bg-primary px-7 py-3 font-semibold text-white transition hover:bg-primary-hover">
                    Get Started Free
                </a>
                <a href="login.php"
                   class="rounded-lg border border-slate-300 bg-surface px-7 py-3 font-semibold text-slate-700 transition hover:bg-bg">
                    Sign In
                </a>
            </div>
        </section>

        <section>
            <h2 class="mb-5 text-center text-xl font-bold text-text">How It Works</h2>
            <div class="grid gap-5 md:grid-cols-3">
                <div class="rounded-2xl border border-border bg-surface p-6 shadow-sm">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-primary-soft text-sm font-bold text-primary">1</span>
                    <h3 class="mt-3 text-base font-semibold text-text">Add Your Stores</h3>
                    <p class="mt-1.5 text-sm text-text-muted">Save the stores you shop from with their logo, website link, and address.</p>
                </div>

                <div class="rounded-2xl border border-border bg-surface p-6 shadow-sm">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-primary-soft text-sm font-bold text-primary">2</span>
                    <h3 class="mt-3 text-base font-semibold text-text">Upload Invoices &amp; QR</h3>
                    <p class="mt-1.5 text-sm text-text-muted">Upload a PDF, JPG/PNG image, or enter a manual invoice. Every invoice gets a unique QR code you can scan anytime.</p>
                </div>

                <div class="rounded-2xl border border-border bg-surface p-6 shadow-sm">
                    <span class="inline-flex h-8 w-8 items-center justify-center rounded-lg bg-primary-soft text-sm font-bold text-primary">3</span>
                    <h3 class="mt-3 text-base font-semibold text-text">Track Warranties &amp; AI Chat</h3>
                    <p class="mt-1.5 text-sm text-text-muted">Link warranties to your invoices, monitor expiration status, and chat with our AI Assistant to query your data.</p>
                </div>
            </div>
        </section>

        <section class="rounded-2xl border border-border bg-surface p-6 shadow-sm">
            <h2 class="mb-4 text-lg font-bold text-text">Frequently Asked Questions</h2>
            <div class="divide-y divide-border">
                <details class="group py-3" open>
                    <summary class="flex cursor-pointer items-center justify-between text-sm font-semibold text-text">
                        <span>How do I upload invoices and warranties?</span>
                        <span class="text-primary transition group-open:rotate-180">&#9662;</span>
                    </summary>
                    <p class="mt-2 text-sm text-text-muted">
                        After signing in, add your stores, then go to <strong>Add Invoice</strong> to upload a PDF, JPG/PNG image, or manual record. You can then link a warranty directly to any saved invoice.
                    </p>
                </details>

                <details class="group py-3">
                    <summary class="flex cursor-pointer items-center justify-between text-sm font-semibold text-text">
                        <span>How does warranty tracking work?</span>
                        <span class="text-primary transition group-open:rotate-180">&#9662;</span>
                    </summary>
                    <p class="mt-2 text-sm text-text-muted">
                        The system automatically calculates the expiration date from your start date and duration, and labels each warranty as <strong>Active</strong>, <strong>Expiring Soon</strong> (within 30 days), or <strong>Expired</strong>.
                    </p>
                </details>

                <details class="group py-3">
                    <summary class="flex cursor-pointer items-center justify-between text-sm font-semibold text-text">
                        <span>What does the AI Chatbot Assistant do?</span>
                        <span class="text-primary transition group-open:rotate-180">&#9662;</span>
                    </summary>
                    <p class="mt-2 text-sm text-text-muted">
                        Once logged in, a floating AI Assistant appears at the bottom-right of every page. You can ask it in Arabic or English about your stores, recent invoices, or upcoming warranty expirations.
                    </p>
                </details>
            </div>
        </section>
    </main>

    <footer class="border-t border-border bg-surface px-6 py-5 text-center text-xs text-text-muted">
        Invoice Manager &copy; <?= date('Y') ?>
    </footer>
</body>
</html>
