<?php
// ──────────────────────────────────────────────
//  index.php — Entry point
//  Redirect to login if not authenticated,
//  or to the correct dashboard if already logged in
// ──────────────────────────────────────────────
session_start();

// Already logged in → redirect to correct page
if (!empty($_SESSION['user_id']) && !empty($_SESSION['access'])) {
    switch ($_SESSION['access']) {
        case 'BAUT (B2S)':
            // BAUT needs cluster selection first
            if (!empty($_SESSION['cluster_id']) && !empty($_SESSION['fdt_id']) && !empty($_SESSION['pid'])) {
                header('Location: pages/baut_page.php'
                    . '?cluster_id=' . urlencode($_SESSION['cluster_id'])
                    . '&fdt_id='     . urlencode($_SESSION['fdt_id'])
                    . '&pid='        . urlencode($_SESSION['pid'])
                );
            } else {
                // Session exists but no cluster selected yet → back to login cluster panel
                header('Location: login.php');
            }
            break;
        case 'WO_ID':
            header('Location: pages/wo/wo_status.php');
            break;
        case 'fiber':
            header('Location: pages/fiber.php');
            break;
        case 'Super Admin':
        case 'Admin':
        case 'Admin(Closure)':
        case 'PM (Closure)':
        case 'Vendor (Closure)':
            header('Location: pages/admin/admin_page.php');
            break;
        case 'admin(WO)':
        case 'Admin (OLT)':
        case 'Admin (NR)':
        case 'admin(LLD)':
        case 'admin(HLD)':
            header('Location: pages/admin_wo/admin_wo_page.php');
            break;
        case 'BII':
            header('Location: pages/bii/bii_page.php');
            break;
        default:
            header('Location: login.php');
    }
    exit;
}

// Not logged in → go to login
header('Location: login.php');
exit;