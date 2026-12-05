<?php
/**
 * Panteen Rent: configuration
 *
 * Copy this file to config/config.php and edit the values.
 * The default values work with XAMPP on Windows: MySQL user "root", no password.
 */
return [
    'app' => [
        'name'     => 'Panteen Rent',
        // 'dev' opens the simulated mailbox (/dev/mailbox) and detailed errors to this computer only;
        // use 'production' when deployed (admins can still open the mailbox).
        'env'      => 'dev',
        // Address used in e-mailed links, e.g. https://rent.example.com. Leave empty on your own computer:
        // links then use the address you browse with, but only localhost / 127.0.0.1 or a host listed below.
        // Set it (or list the host) for any other address, such as a phone testing over Wi-Fi on 192.168.1.20:8080.
        'url'      => '',
        'hosts'    => [],
        'timezone' => 'Asia/Bangkok',
        // Random secret used for signing tokens. Change it on a real deployment.
        'key'      => 'change-me-to-a-long-random-string',
    ],

    'db' => [
        'host'     => '127.0.0.1',
        'port'     => 3306,
        'name'     => 'panteen_rent',
        'user'     => 'root',
        'pass'     => '',
        'charset'  => 'utf8mb4',
    ],

    'mail' => [
        // 'log'  = store every email in the simulated mailbox only (no internet needed: good for demos)
        // 'smtp' = really send via SMTP (a copy also stays in mail_outbox)
        // This project ships with the shop's Gmail account below already set up (the owner's choice), so a fresh
        // download sends real email straight away. Anyone who can read this repository can use this App Password:
        // to stop that, revoke it at https://myaccount.google.com/apppasswords and put a new one in config.php only.
        // Switch to 'log' for an offline demo.
        'driver'     => 'smtp',
        'from_email' => 'no-reply@panteenrent.local',
        'from_name'  => 'Panteen Rent',
        'smtp' => [
            // Example for Gmail: host smtp.gmail.com, port 587, encryption tls,
            // username = your Gmail address, password = a 16-character App Password.
            'host'       => 'smtp.gmail.com',
            'port'       => 587,
            'encryption' => 'tls', // 'tls' (STARTTLS), 'ssl' or ''
            'username'   => '665051000255@mail.rmutk.ac.th',
            'password'   => 'nuvs clkz aoyq uuvt', // Gmail App Password (spaces are ignored)
            'timeout'    => 15,
        ],
    ],

    'uploads' => [
        'max_bytes' => 5 * 1024 * 1024, // 5 MB per image
    ],
];
