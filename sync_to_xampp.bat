@echo off
echo Copying files to XAMPP...
xcopy /E /I /Y "." "C:\xampp\htdocs\dormitory-management-system" /EXCLUDE:sync_to_xampp.bat
echo Done! Open http://localhost/dormitory-management-system/
pause
