<?php

require_once __DIR__ . '/../send_mail/send_email.php';

function sendWoEmail(array $wo): array
{
    $cfg = require __DIR__ . '/../send_mail/mailer_config.php';

    $subject = 'Work Order Baru: ' . $wo['wo_id'] . ' — ' . ($wo['project_name'] ?: $wo['node_id'] ?: '-');

    $bodyHtml = '
    <div style="font-family: Arial, Helvetica, sans-serif; max-width: 600px; margin: 0 auto;">
        <div style="background: #0B5E58; padding: 16px 24px; border-radius: 8px 8px 0 0;">
            <h2 style="color: #fff; margin: 0; font-size: 18px;">Work Order Baru</h2>
        </div>
        <div style="border: 1px solid #DDE2E9; border-top: none; padding: 24px; border-radius: 0 0 8px 8px;">
            <table style="width: 100%; border-collapse: collapse; font-size: 13px;">
                <tr><td style="padding: 6px 12px; color: #526070; font-weight: 600; width: 140px;">Work Order ID</td>
                    <td style="padding: 6px 12px; font-weight: 700; color: #0B5E58;">' . htmlspecialchars($wo['wo_id']) . '</td></tr>
                <tr><td style="padding: 6px 12px; color: #526070; font-weight: 600;">Project Name</td>
                    <td style="padding: 6px 12px;">' . htmlspecialchars($wo['project_name'] ?: '-') . '</td></tr>
                <tr><td style="padding: 6px 12px; color: #526070; font-weight: 600;">Flagging Area</td>
                    <td style="padding: 6px 12px;">' . htmlspecialchars($wo['flagging_area_type']) . '</td></tr>
                <tr><td style="padding: 6px 12px; color: #526070; font-weight: 600;">Node ID</td>
                    <td style="padding: 6px 12px;">' . htmlspecialchars($wo['node_id'] ?: '-') . '</td></tr>
                <tr><td style="padding: 6px 12px; color: #526070; font-weight: 600;">City</td>
                    <td style="padding: 6px 12px;">' . htmlspecialchars($wo['city']) . '</td></tr>
                <tr><td style="padding: 6px 12px; color: #526070; font-weight: 600;">Region</td>
                    <td style="padding: 6px 12px;">' . htmlspecialchars($wo['region'] ?: '-') . '</td></tr>
                <tr><td style="padding: 6px 12px; color: #526070; font-weight: 600;">Vendor</td>
                    <td style="padding: 6px 12px;">' . htmlspecialchars($wo['vendor_type'] ? ($wo['vendor_type'] . ($wo['assign_vendor'] ? ' - ' . $wo['assign_vendor'] : '')) : '-') . '</td></tr>
                <tr><td style="padding: 6px 12px; color: #526070; font-weight: 600;">Timeline Finish</td>
                    <td style="padding: 6px 12px;">' . htmlspecialchars($wo['timeline_finish']) . '</td></tr>
                <tr><td style="padding: 6px 12px; color: #526070; font-weight: 600;">Request By</td>
                    <td style="padding: 6px 12px;">' . htmlspecialchars($wo['request_by']) . '</td></tr>
                <tr><td style="padding: 6px 12px; color: #526070; font-weight: 600;">Input Date</td>
                    <td style="padding: 6px 12px;">' . htmlspecialchars($wo['input_date']) . '</td></tr>
                <tr><td style="padding: 6px 12px; color: #526070; font-weight: 600; vertical-align: top;">Remarks</td>
                    <td style="padding: 6px 12px;">' . nl2br(htmlspecialchars($wo['remarks'] ?: '-')) . '</td></tr>
            </table>
            <p style="margin-top: 20px; font-size: 11px; color: #8FA0B0; border-top: 1px solid #DDE2E9; padding-top: 12px;">
                Email ini dikirim otomatis oleh Work Order System.
            </p>
        </div>
    </div>';

    return sendEmail($cfg['to_addresses'], $cfg['cc_addresses'], $subject, $bodyHtml);
}
