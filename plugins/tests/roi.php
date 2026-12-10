<?php
// P3.1 — `labor_rate` blev registreret i 7.15.0 og laest af intet. Den bruges nu i ROI-kortet
// som "Labour equivalent": hvad omsaetningen er vaerd i ejerens egne arbejdstimer.
SGAP_Settings::set('labor_rate', 250);
check('roi: hours divide the amount by the hourly rate', SGAP_ROI::hours(1000, 250) === 4.0 && SGAP_ROI::hours(250, 250) === 1.0);
check('roi: a zero rate gives null instead of infinity', SGAP_ROI::hours(1000, 0) === null && SGAP_ROI::hours(0, 0) === null);
check('roi: the result is rounded to one decimal', SGAP_ROI::hours(100, 300) === 0.3);
$wpdb->row = (object) ['clicks' => 42, 'published' => 7];
ob_start(); do_action('page_sgap-reports'); $reports_html = ob_get_clean();
$wpdb->row = null;
check('reports: renders 30-day clicks and published totals',
    str_contains($reports_html, '30-Day Clicks:</strong> 42')
    && str_contains($reports_html, '30-Day Published:</strong> 7')
    && str_contains($reports_html, 'Clicks by Channel (30 days)')
    && str_contains($reports_html, 'Recent Clicks')
);
check('reports: contains no order, revenue, ROI, or labour equivalent copy',
    !str_contains(strtolower($reports_html), 'revenue')
    && !str_contains(strtolower($reports_html), 'orders')
    && !str_contains($reports_html, 'ROAS')
    && !str_contains($reports_html, 'Labour equivalent')
);
ob_start(); do_action('page_sgap-campaigns'); $campaigns_html = ob_get_clean();
check('campaigns: renders click tables without order or revenue copy',
    str_contains($campaigns_html, 'Learning Matrix')
    && str_contains($campaigns_html, 'Top Posts')
    && str_contains($campaigns_html, 'Quiet Posts')
    && !str_contains(strtolower($campaigns_html), 'orders')
    && !str_contains(strtolower($campaigns_html), 'revenue')
);
SGAP_Settings::set('labor_rate', 250);
