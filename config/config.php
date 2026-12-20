<?php
/**
 * DormiBase settings. This is the only project file to edit when moving
 * the project to another computer.
 */

// Database connection. XAMPP normally uses port 3306. The port here is 3307
// because the development computer has another MySQL server on 3306.
const DB_HOST = '127.0.0.1';
const DB_PORT = 3307;
const DB_NAME = 'dormibase';
const DB_USER = 'dormibase_app';
const DB_PASS = 'dormibase_local';

// Branding
const APP_NAME  = 'DormiBase';
const DORM_NAME = 'De La Misericordia Residences';

// Receipt uploads
const RECEIPT_FOLDER   = __DIR__ . '/../uploads/receipts/';
const RECEIPT_MAX_SIZE = 5 * 1024 * 1024; // 5 MB
const RECEIPT_TYPES    = [                // allowed file type => saved extension
    'image/jpeg'      => 'jpg',
    'image/png'       => 'png',
    'application/pdf' => 'pdf',
];

// Tenant profile pictures
const PHOTO_FOLDER   = __DIR__ . '/../uploads/photos/';
const PHOTO_MAX_SIZE = 2 * 1024 * 1024;   // 2 MB

const PAYMENT_METHODS = ['Cash', 'GCash', 'Bank Transfer', 'Other'];

date_default_timezone_set('Asia/Manila');
