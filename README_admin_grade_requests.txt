How to enable admin approval for grade changes:

1. Run the SQL in grade_change_requests.sql to create the grade_change_requests table.
2. Users requesting a grade change will now have their request saved and marked as pending.
3. Admins should log in and visit admin_grade_requests.php to approve or reject requests.
4. On approval, the user's grade is updated. On rejection, nothing changes.

Admin check:
- The admin_grade_requests.php file expects $_SESSION['is_admin'] to be true for admin users. Adjust your authentication logic as needed.
