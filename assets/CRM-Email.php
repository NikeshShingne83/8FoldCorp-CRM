<?php
header('Content-Type: application/json');

// Turn OFF display of errors to avoid corrupting JSON
ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// Determine which mailbox to use
$mailboxParam = isset($_GET['mailbox']) ? trim($_GET['mailbox']) : 'info@8foldcorp.com';

// Default values (info)
$EMAIL_USER   = 'info@8foldcorp.com';
$EMAIL_PASS   = '8foldcorp@2025';
$INBOX_SERVER = '{8foldcorp.com:993/imap/ssl/novalidate-cert}INBOX';

// Switch credentials based on requested mailbox
if (strcasecmp($mailboxParam, 'hr@8foldcorp.com') === 0) {
    // TODO: change to real HR credentials
    $EMAIL_USER   = 'hr@8foldcorp.com';
    $EMAIL_PASS   = '8foldcorp@2025'; // replace with real password
    $INBOX_SERVER = '{8foldcorp.com:993/imap/ssl/novalidate-cert}INBOX';
}

// Response array
$resp = [];

// Connect to IMAP
$inbox = @imap_open($INBOX_SERVER, $EMAIL_USER, $EMAIL_PASS);
if ($inbox === false) {
    $resp = ['error' => 'IMAP connection failed: ' . imap_last_error()];
    echo json_encode($resp);
    exit;
}

$num_msgs    = imap_num_msg($inbox);
$recent_msgs = imap_num_recent($inbox);

$totalEmails = $num_msgs;
$opened      = 0;
$bounced     = 0;

for ($i = 1; $i <= $num_msgs; $i++) {
    $header = imap_headerinfo($inbox, $i);

    // Check unseen status: if not Unseen, treat as opened
    if (isset($header->Unseen) && $header->Unseen == 1) {
        // unopened, do nothing
    } else {
        $opened++;
    }

    $subject = isset($header->subject) ? imap_utf8($header->subject) : '';
    if (
        stripos($subject, 'undelivered') !== false ||
        stripos($subject, 'delivery status notification') !== false ||
        stripos($subject, 'mail delivery failed') !== false ||
        stripos($subject, 'returned mail') !== false
    ) {
        $bounced++;
    }
}

imap_close($inbox);

$delivered = $totalEmails - $bounced;
$clicked   = 0;
$sent      = 0; // for now

$resp = [
    'metrics' => [
        'totalEmails' => $totalEmails,
        'sent'        => $sent,
        'delivered'   => $delivered,
        'opened'      => $opened,
        'clicked'     => $clicked,
        'bounced'     => $bounced
    ],
    'meta' => [
        'mailbox'    => $mailboxParam,
        'inboxTotal' => $num_msgs,
        'recent'     => $recent_msgs
    ]
];

echo json_encode($resp);
exit;
?>
