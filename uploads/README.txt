UPLOADS FOLDER - BDU Dormitory Management System
=================================================

This folder stores user-uploaded files.

STRUCTURE:
----------
uploads/
├── profile_pictures/    ← Student profile photos (jpg, png, gif, webp)
├── complaints/          ← Complaint attachment images
└── .htaccess            ← Security: blocks PHP execution, prevents directory listing

PERMISSIONS REQUIRED (Linux/Mac):
----------------------------------
chmod 755 uploads/
chmod 755 uploads/profile_pictures/
chmod 755 uploads/complaints/

Or for XAMPP on Windows, these folders just need to be writable.

SECURITY:
---------
- PHP execution is blocked via .htaccess
- Only image files are allowed
- Max file size: 5MB (configured in config/config.php)
- Allowed types: jpg, jpeg, png, gif, webp

NOTE:
-----
These folders must exist and be writable by the web server.
If uploads fail, check folder permissions.
