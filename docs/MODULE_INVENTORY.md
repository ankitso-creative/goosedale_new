# CodeIgniter module inventory

> Current source: E:\xampp\htdocs\well-known. Authoritative schema: C:\Users\pc\Downloads\goosedale_event (2).sql (confirmed). Isolated Laravel target: goosedale_laravel. No legacy records imported.

Read-only source: E:/xampp/htdocs/well-known/application. Static inventory covers all PHP controllers/views under each module. Commented methods may appear in this discovery list; active behavior and exclusions are recorded in MIGRATION_TRACKER.md. Shared booking/menu/payment dependencies were reviewed during implementation. No source code was executed, modified or imported.

## booking_places

- Files: 7; source size: 45162 bytes.
- Classification: current unsuffixed module.
- Tables/constants: tbl_booking_places, tbl_settings, tbl_order, UNRESOLVED:PURPOSES_TABLE, tbl_users.
- Features detected: ajax, uploads.
- Request input names: s, table_booking_date, price, discount, table_of_ten, table_of_twelve, category, uploaded_logo, id, val.
- Validation: table_booking_date: trim|required; price: trim|required.
- Controller: modules/booking_places/controllers/Admin.php; methods: __construct, index, filter_query, add, edit, delete, change_status, upload_website_images.
- Views: modules/booking_places/views/detail.php, modules/booking_places/views/filters.php, modules/booking_places/views/forms/add.php, modules/booking_places/views/forms/edit.php, modules/booking_places/views/reply.php.

## confirmation_email

- Files: 7; source size: 35829 bytes.
- Classification: current unsuffixed module.
- Tables/constants: tbl_confirmation_mail, tbl_settings, UNRESOLVED:PURPOSES_TABLE, tbl_users.
- Features detected: ajax, exports.
- Request input names: s, email, status, id, val, name, city.
- Validation: email: trim|required|is_unique[; email: trim|required.
- Controller: modules/confirmation_email/controllers/Admin.php; methods: __construct, index, filter_query, add, edit, delete, change_status, all_exportCSV.
- Views: modules/confirmation_email/views/detail.php, modules/confirmation_email/views/filters.php, modules/confirmation_email/views/forms/add.php, modules/confirmation_email/views/forms/edit.php, modules/confirmation_email/views/reply.php.

## dashboard

- Files: 4; source size: 10915 bytes.
- Classification: current unsuffixed module.
- Tables/constants: tbl_users, tbl_order, tbl_booking_places, tbl_pages, tbl_order_menu.
- Features detected: exports.
- Request input names: tbl_drinks_orders.
- Validation: no literal CI rules found; review required.
- Controller: modules/dashboard/controllers/Admin.php; methods: __construct, logout, index, financial_report.
- Views: modules/dashboard/views/detail.php, modules/dashboard/views/filters.php.

## emails_logs

- Files: 7; source size: 20329 bytes.
- Classification: current unsuffixed module.
- Tables/constants: tbl_email_logs, tbl_settings, tbl_order.
- Features detected: ajax, email.
- Request input names: id, type, value, pid, email_to, subject.
- Validation: no literal CI rules found; review required.
- Controller: modules/emails_logs/controllers/Admin.php; methods: __construct, index, filter_query, view_content, delete, change_status, resend_email.
- Views: modules/emails_logs/views/detail.php, modules/emails_logs/views/filters.php, modules/emails_logs/views/forms/add.php, modules/emails_logs/views/forms/edit.php, modules/emails_logs/views/view_content.php.

## manage_blog

- Files: 7; source size: 32307 bytes.
- Classification: current unsuffixed module.
- Tables/constants: UNRESOLVED:BLOGS_TABLE, tbl_settings, UNRESOLVED:SETTLEMENT_TABLE, UNRESOLVED:PURPOSES_TABLE, tbl_users.
- Features detected: ajax.
- Request input names: s, title, description, id.
- Validation: title: trim|required|xss_clean; description: trim|required|xss_clean.
- Controller: modules/manage_blog/controllers/Admin.php; methods: __construct, index, filter_query, add, edit, delete.
- Views: modules/manage_blog/views/detail.php, modules/manage_blog/views/filters.php, modules/manage_blog/views/forms/add.php, modules/manage_blog/views/forms/edit.php, modules/manage_blog/views/reply.php.

## manage_condition_report

- Files: 7; source size: 44339 bytes.
- Classification: current unsuffixed module.
- Tables/constants: UNRESOLVED:CONDITIONS_REPORT_TABLE, tbl_settings, UNRESOLVED:PROJECTS_NAME_TABLE, UNRESOLVED:EMAILS_TABLE, UNRESOLVED:EMPLOYEE_NAME_TABLE, UNRESOLVED:SUPERINTENDENT_NAME_TABLE.
- Features detected: ajax, uploads, email.
- Request input names: project_name, s, foreman, project_information, date, weather, work, incident_person_name, name_person_contact_involve, description, additional_work, estimated_number_months, estimated_cost_of_materials, uploaded_images[], employees, id, from, to.
- Validation: project_name: trim|required|xss_clean; project_information: trim|required|xss_clean; foreman: trim|required|xss_clean; date: trim|required|xss_clean.
- Controller: modules/manage_condition_report/controllers/Admin.php; methods: __construct, index, filter_query, view_detail, edit, delete, upload_documents.
- Views: modules/manage_condition_report/views/detail.php, modules/manage_condition_report/views/filters.php, modules/manage_condition_report/views/forms/add.php, modules/manage_condition_report/views/forms/edit.php, modules/manage_condition_report/views/view_detail.php.

## manage_emails

- Files: 8; source size: 38456 bytes.
- Classification: current unsuffixed module.
- Tables/constants: tbl_mails, tbl_settings, UNRESOLVED:SETTLEMENT_TABLE, UNRESOLVED:PURPOSES_TABLE, tbl_users.
- Features detected: ajax.
- Request input names: s, title, subject, description, who_receive, other, id.
- Validation: title: trim|required; subject: trim|required; who_receive: trim|required; other: trim|required; description: trim|required.
- Controller: modules/manage_emails/controllers/Admin.php; methods: __construct, index, filter_query, add, edit, view_content, delete.
- Views: modules/manage_emails/views/detail.php, modules/manage_emails/views/filters.php, modules/manage_emails/views/forms/add.php, modules/manage_emails/views/forms/edit.php, modules/manage_emails/views/reply.php, modules/manage_emails/views/view_content.php.

## manage_manu_choices

- Files: 7; source size: 40086 bytes.
- Classification: current unsuffixed module.
- Tables/constants: tbl_manu_choices, tbl_settings, UNRESOLVED:PURPOSES_TABLE, tbl_users.
- Features detected: ajax.
- Request input names: s, menu_name, category, event_type, id, val.
- Validation: menu_name: trim|required; category: trim|required; event_type: trim|required|in_list[0,1].
- Controller: modules/manage_manu_choices/controllers/Admin.php; methods: __construct, index, filter_query, add, edit, delete, change_status.
- Views: modules/manage_manu_choices/views/detail.php, modules/manage_manu_choices/views/filters.php, modules/manage_manu_choices/views/forms/add.php, modules/manage_manu_choices/views/forms/edit.php, modules/manage_manu_choices/views/reply.php.

## manage_media

- Files: 7; source size: 33540 bytes.
- Classification: current unsuffixed module.
- Tables/constants: tbl_media_images, tbl_settings, UNRESOLVED:PURPOSES_TABLE, tbl_users.
- Features detected: ajax, uploads.
- Request input names: s, title, description, uploaded_logo, id.
- Validation: title: trim|required.
- Controller: modules/manage_media/controllers/Admin.php; methods: __construct, index, filter_query, add, edit, delete, upload_website_images.
- Views: modules/manage_media/views/detail.php, modules/manage_media/views/filters.php, modules/manage_media/views/forms/add.php, modules/manage_media/views/forms/edit.php, modules/manage_media/views/reply.php.

## manage_orders

- Files: 15; source size: 497437 bytes.
- Classification: current unsuffixed module.
- Tables/constants: tbl_order, tbl_settings, tbl_users, tbl_booking_places, tbl_mails, tbl_email_logs, tbl_order_menu, UNRESOLVED:PURPOSES_TABLE.
- Features detected: ajax, exports, email, payments.
- Request input names: user_id, s, first_name, booking_date, last_name, email, password, post_code, address, address_two, city, phone, deposit_amount, pending_amount, total_amount, request, comments, discount, payment_Status, tickets, table_size_of_ten, table_size_of_ten_people, table_size_of_twelve, table_size_of_twelve_people, transaction_id, drinks, id, val, pid, payment_status, menu_added, table_booking_date, created_on_date.
- Validation: first_name: trim|required; booking_date: trim|required; last_name: trim|required; email: trim|required|is_unique[; address: trim|required; phone: trim|required; post_code: trim|required; city: trim|required; email: trim|required|valid_email; total_amount: trim; email: trim|required.
- Controller: modules/manage_orders/controllers/Admin.php; methods: __construct, ensure_comments_column, index, refunded_oders, overdue, cancel_order, filter_query, add, manual_booking, edit, view_details, refund_amount, delete, change_status, payment_Status, sendmail_customer, reminder_email, get_table_size, callucation, all_exportCSV, all_exportCSV_refund, dounload_csv_single, create_qr_code.
- Views: modules/manage_orders/views/detail.php, modules/manage_orders/views/filters.php, modules/manage_orders/views/forms/add.php, modules/manage_orders/views/forms/edit.php, modules/manage_orders/views/forms/manual_booking.php, modules/manage_orders/views/overdue.php, modules/manage_orders/views/reply.php, modules/manage_orders/views/view_details.php.

## manage_users

- Files: 7; source size: 49239 bytes.
- Classification: current unsuffixed module.
- Tables/constants: tbl_users, tbl_settings, tbl_forget_password, tbl_email_logs, tbl_order, UNRESOLVED:PURPOSES_TABLE.
- Features detected: ajax, exports, email.
- Request input names: s, first_name, last_name, email, password, post_code, address, address_two, city, phone, id, val, name.
- Validation: first_name: trim|required; last_name: trim|required; email: trim|required|is_unique[; password: trim|required; address: trim|required; phone: trim|required; post_code: trim|required; email: trim|required.
- Controller: modules/manage_users/controllers/Admin.php; methods: __construct, index, filter_query, add, edit, send_password_email, delete, change_status, all_exportCSV.
- Views: modules/manage_users/views/detail.php, modules/manage_users/views/filters.php, modules/manage_users/views/forms/add.php, modules/manage_users/views/forms/edit.php, modules/manage_users/views/reply.php.

## menu_submissions

- Files: 22; source size: 650018 bytes.
- Classification: current unsuffixed module.
- Tables/constants: tbl_order_menu, tbl_settings, tbl_order, tbl_users, tbl_manu_choices, tbl_email_logs, UNRESOLVED:PURPOSES_TABLE.
- Features detected: ajax, exports, email, payments.
- Request input names: tbl_cheese_board_checkout, drinks_amount_paid, s, user_id, email, phone, date, number_of_guest, menu, dietary, description, drinks, cheese_board_quantity, id, val, event_date, company_name, booking_contact, contact_email, contact_mobile, total_guests, items, numbers, length, name, payment_status, table_booking_date.
- Validation: user_id: trim|required; email: trim|required; phone: trim|required; number_of_guest: trim|required; user_id: trim|required|integer; event_date: trim|required; booking_contact: trim|required; contact_email: trim|required|valid_email; contact_mobile: trim|required; total_guests: trim|required.
- Controller: modules/menu_submissions/controllers/Admin.php; methods: __construct, index, food, food_cheese_board_status, drinks, ensure_drinks_amount_columns, update_drinks_paid, drink_filter_query, filter_query, add, edit, update_admin_cheese_board_amount, delete, change_status, download_csv_single, all_exportCSV, drinks_exportCSV, get_ordered_users, add_drinks, edit_drinks, send_drinks_order_confirmation, create_drinks_pdf, menu_form, menu_added.
- Views: modules/menu_submissions/views/detail.php, modules/menu_submissions/views/drinks_detail.php, modules/menu_submissions/views/filters.php, modules/menu_submissions/views/forms/add.php, modules/menu_submissions/views/forms/drinks_edit.php, modules/menu_submissions/views/forms/edit.php, modules/menu_submissions/views/forms-0ld/add.php, modules/menu_submissions/views/forms-0ld/drinks_edit.php, modules/menu_submissions/views/forms-0ld/edit.php, modules/menu_submissions/views/reply.php.

## pages

- Files: 7; source size: 32113 bytes.
- Classification: current unsuffixed module.
- Tables/constants: tbl_pages, tbl_settings, UNRESOLVED:SETTLEMENT_TABLE, UNRESOLVED:PURPOSES_TABLE, tbl_users.
- Features detected: ajax.
- Request input names: s, title, description, id.
- Validation: title: trim|required; description: trim|required.
- Controller: modules/pages/controllers/Admin.php; methods: __construct, index, filter_query, add, edit, delete.
- Views: modules/pages/views/detail.php, modules/pages/views/filters.php, modules/pages/views/forms/add.php, modules/pages/views/forms/edit.php, modules/pages/views/reply.php.

## profile

- Files: 14; source size: 108410 bytes.
- Classification: current unsuffixed module.
- Tables/constants: tbl_admin, UNRESOLVED:LEADS_TABLE, tbl_settings, tbl_users, UNRESOLVED:PURPOSES_TABLE, UNRESOLVED:LEADS_REPLY_TABLE.
- Features detected: ajax, uploads, email.
- Request input names: name, email, password, user_id, s, product_name, phone, purpose, price, remark, activated_for, uploaded_images[], id, type, value, pid, hold_date, lead_id, message, status.
- Validation: name: trim|required; user_id: trim|required|xss_clean.
- Controller: modules/profile/controllers/Admin.php; methods: __construct, index, update_admin_profile.
- Controller: modules/profile/leads/controllers/Admin.php; methods: __construct, index, hold_leads, close_leads, filter_query, add, upload_documents, edit, delete, change_status, lead_reply, add_reply.
- Views: modules/profile/leads/views/detail.php, modules/profile/leads/views/filters.php, modules/profile/leads/views/forms/add.php, modules/profile/leads/views/forms/edit.php, modules/profile/leads/views/reply.php, modules/profile/views/admin.php, modules/profile/views/center.php, modules/profile/views/master_franchise.php, modules/profile/views/student.php, modules/profile/views/teacher.php.

## settings

- Files: 3; source size: 12784 bytes.
- Classification: current unsuffixed module.
- Tables/constants: tbl_settings.
- Features detected: uploads.
- Request input names: result_per_page, website_title, phone, footer_text, meta_description, meta_title, befor_date, befor_discount, days, uploaded_logo.
- Validation: no literal CI rules found; review required.
- Controller: modules/settings/controllers/Admin.php; methods: __construct, index, edit, upload_website_logo.
- Views: modules/settings/views/detail.php.

## Shared dependencies requiring review

- application/models/Common_model.php: authentication, generic database methods, notifications, financial computations.
- application/config/constants.php: legacy table mapping.
- application/config/routes.php, core/MY_Router.php and third_party/MX: HMVC routing.
- application/views/common/{sidebar,mobile_sidebar,header,footer}.php: navigation, assets and shared JavaScript.
- application/controllers/{Ajax,Order,Jot_form,Drinks_order,Stripe,Cybercource,Cheese_board_payment,Cron,Christmas_booking_email}.php: cross-module workflows.
- application/libraries/Financial_report_xlsx.php and Google.php; Google_____ is a bundled historical SDK.
- application/config/{email,google,cheese_board_payment,hooks}.php, helpers/security_helper.php and hooks/ssl.php: integrations/security. Secrets must not be copied to docs or runtime source.
- The user confirmed Downloads/goosedale_event (2).sql as the authoritative schema. Its 17 CREATE/ALTER table definitions were implemented without importing INSERT records. Laravel now uses the isolated goosedale_laravel database.


