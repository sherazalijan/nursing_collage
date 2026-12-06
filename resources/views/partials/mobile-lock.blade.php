<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no, viewport-fit=cover">
<style>
    html, body {
        max-width: 100%;
        overflow-x: hidden;
        touch-action: manipulation;
        -webkit-text-size-adjust: 100%;
        -ms-touch-action: manipulation;
    }
    .layout, .main, .content, .container, .panel, .card {
        min-width: 0;
        max-width: 100%;
    }
    .table-wrap {
        max-width: 100%;
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
    }
    a, button, input, select, textarea, label, summary {
        touch-action: manipulation;
    }
    @media (max-width: 900px) {
        /* Keep inputs >= 16px on mobile so iOS Safari never auto-zooms on focus */
        input:not([type="checkbox"]):not([type="radio"]):not([type="file"]),
        select,
        textarea {
            font-size: 16px !important;
            max-width: 100%;
        }
        .inline-assign {
            flex-wrap: wrap !important;
        }
        .inline-assign select {
            min-width: 0 !important;
            width: 100% !important;
        }
    }
    @media print {
        html, body {
            overflow-x: visible !important;
            max-width: none !important;
        }
    }
</style>
<script>
    (function () {
        document.addEventListener('gesturestart', function (e) { e.preventDefault(); }, { passive: false });
        document.addEventListener('gesturechange', function (e) { e.preventDefault(); }, { passive: false });
        document.addEventListener('gestureend', function (e) { e.preventDefault(); }, { passive: false });
        document.addEventListener('touchmove', function (e) {
            if (e.touches && e.touches.length > 1) {
                e.preventDefault();
            }
        }, { passive: false });
    })();
</script>
