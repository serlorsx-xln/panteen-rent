<?php
declare(strict_types=1);

/**
 * A one-message SMTP server for tests/unit.php (plain connection, AUTH LOGIN).
 *   php tests/fake-smtp.php <transcript-file>
 * Prints the port it listens on, takes one connection, answers like a mail server
 * and writes every line the client sent to the transcript file.
 */
$out = $argv[1] ?? exit("usage: fake-smtp.php <transcript-file>\n");
$server = stream_socket_server('tcp://127.0.0.1:0', $errno, $errstr);
if (!$server) {
    exit("listen failed: $errstr\n");
}
echo explode(':', stream_socket_get_name($server, false))[1], "\n";
fflush(STDOUT);

$c = @stream_socket_accept($server, 20);
if (!$c) {
    exit(1);
}
stream_set_timeout($c, 10);
$log = '';
$say = function (string $line) use ($c): void {
    fwrite($c, $line . "\r\n");
};
$say('220 fake.smtp ready');
$auth = 0;
while (($line = fgets($c)) !== false) {
    $log .= $line;
    $cmd = strtoupper(substr(trim($line), 0, 4));
    if ($auth === 1) {
        $auth = 2;
        $say('334 UGFzc3dvcmQ6');
    } elseif ($auth === 2) {
        $auth = 0;
        $say('235 2.7.0 Accepted');
    } elseif ($cmd === 'EHLO') {
        $say('250-fake.smtp');
        $say('250 AUTH LOGIN');
    } elseif ($cmd === 'AUTH') {
        $auth = 1;
        $say('334 VXNlcm5hbWU6');
    } elseif ($cmd === 'MAIL' || $cmd === 'RCPT') {
        $say('250 OK');
    } elseif ($cmd === 'DATA') {
        $say('354 Go ahead');
        while (($l = fgets($c)) !== false) {
            $log .= $l;
            if ($l === ".\r\n") {
                break;
            }
        }
        $say('250 2.0.0 Queued');
    } elseif ($cmd === 'QUIT') {
        $say('221 Bye');
        break;
    } else {
        $say('502 Not implemented');
    }
}
file_put_contents($out, $log);
