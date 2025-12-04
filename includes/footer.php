<?php
/**
 * Footer include
 * Used across pages to render the footer and include common JS
 */
if (!defined('SITE_NAME')) {
    // minimal guard: define SITE_NAME if not defined to avoid warnings
    define('SITE_NAME', 'SACCO Management System');
}
?>

    <footer style="background:#f5f5f5; padding:20px 0; margin-top:40px;">
        <div style="max-width:1100px; margin:0 auto; display:flex; justify-content:space-between; align-items:center; gap:10px; padding:0 15px;">
            <div style="color:#333; font-size:14px;">&copy; <?php echo date('Y'); ?> <?php echo SITE_NAME; ?>. All rights reserved.</div>
            <div style="color:#666; font-size:13px;">Logged in as: <?php echo isset($_SESSION['full_name']) ? htmlspecialchars($_SESSION['full_name']) : 'Guest'; ?></div>
        </div>
    </footer>

    <!-- Common JS libraries (loaded at end for better performance) -->
    <script>
    // Minimal DOM helper loader: try to use CDN first, fallback to local if available.
    (function(){
        // Load jQuery from CDN with local fallback
        var jq = document.createElement('script');
        jq.src = 'https://code.jquery.com/jquery-3.6.0.min.js';
        jq.crossOrigin = 'anonymous';
        jq.onload = function(){
            // enable bootstrap tooltips if bootstrap exists
            if (typeof jQuery !== 'undefined' && typeof jQuery.fn.tooltip === 'function') {
                jQuery(function(){ jQuery('[data-toggle="tooltip"]').tooltip(); });
            }
        };
        jq.onerror = function(){
            // try loading local copy if CDN fails
            var local = document.createElement('script');
            local.src = 'assets/js/jquery-3.6.0.min.js';
            document.head.appendChild(local);
        };
        document.head.appendChild(jq);

        // Optionally load Bootstrap JS if file exists on CDN
        var bs = document.createElement('script');
        bs.src = 'https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js';
        bs.crossOrigin = 'anonymous';
        bs.onerror = function(){
            var localbs = document.createElement('script');
            localbs.src = 'assets/js/bootstrap.bundle.min.js';
            document.head.appendChild(localbs);
        };
        document.head.appendChild(bs);
    })();
    </script>

</body>
</html>
