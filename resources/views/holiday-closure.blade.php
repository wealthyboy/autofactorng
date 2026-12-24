<style>
    html.af-holiday-closed, html.af-holiday-closed body { overflow: hidden; }
    .af-holiday-overlay {
        position: fixed;
        inset: 0;
        z-index: 2147483647;
        display: grid;
        place-items: center;
        padding: 20px;
        overflow: auto;
        background: rgba(17, 26, 42, .32);
        overscroll-behavior: contain;
    }
    .af-holiday-modal {
        box-sizing: border-box;
        width: min(100%, 540px);
        max-height: 100%;
        overflow: auto;
        padding: clamp(26px, 5vw, 48px);
        border: 1px solid #d6dfe8;
        border-radius: 20px;
        background: #fff;
        box-shadow: 0 16px 48px rgba(0, 0, 0, .2);
        color: #17243a;
        text-align: center;
        font: 16px/1.6 system-ui, sans-serif;
    }
    .af-holiday-modal:focus { outline: none; }
    .af-holiday-modal .af-holiday-brand { margin: 0 0 14px; color: #a02324; font-weight: 800; letter-spacing: .1em; text-transform: uppercase; }
    .af-holiday-modal h2 { margin: 0 0 14px; color: inherit; font: 800 clamp(28px, 5vw, 42px)/1.12 system-ui, sans-serif; }
    .af-holiday-modal #af-holiday-description { margin: 0; color: inherit; font: inherit; }
    .af-holiday-modal .af-holiday-contact { margin: 16px 0 0; color: inherit; font: inherit; }
    .af-holiday-modal .af-holiday-contact a { color: #263d69; text-decoration: underline; text-underline-offset: .15em; overflow-wrap: anywhere; }
</style>

<div class="af-holiday-overlay">
    <section id="af-holiday-modal" class="af-holiday-modal" role="dialog" aria-modal="true"
             aria-labelledby="af-holiday-title" aria-describedby="af-holiday-description" tabindex="-1">
        <p class="af-holiday-brand">AutoFactorNG</p>
        <h2 id="af-holiday-title">We’re closed for the holidays</h2>
        <p id="af-holiday-description">We’ll reopen on <strong><time datetime="{{ $reopensAt->toDateString() }}">{{ $reopensAt->format('F j, Y') }}</time></strong>. Thanks for your patience, and happy holidays!</p>
        <p class="af-holiday-contact">For further inquiries, email <a href="mailto:care@autofactorng.com">care@autofactorng.com</a>.</p>
    </section>
</div>
<script>
    (function () {
        const notice = document.getElementById('af-holiday-modal');
        const emailLink = notice.querySelector('.af-holiday-contact a');
        notice.focus({ preventScroll: true });
        notice.addEventListener('keydown', function (event) {
            if (event.key === 'Tab') {
                event.preventDefault();
                emailLink.focus();
            }
        });
    })();
</script>
