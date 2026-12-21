<?php
declare(strict_types=1);

// Required portal schema. Index and FK names can differ across compatible installs.
// Preserve additional site-specific fields and indexes.
function sp_verify_portal_schema(PDO $pdo, bool $vendorsOnly = false): string
{
    $expected = <<<'SCHEMA'
column	accounts	email:varchar(150):NO:NULL:
column	accounts	id:int(11):NO:NULL:auto_increment
column	accounts	last_seen_at:timestamp:YES:NULL:
column	accounts	name:varchar(100):NO:NULL:
column	accounts	password_hash:varchar(255):NO:NULL:
column	accounts	requested_at:date:NO:NULL:
column	accounts	role:varchar(50):NO:'Member':
column	accounts	role_description:varchar(600):YES:NULL:
column	accounts	status:enum('approved','pending','rejected','blocked'):NO:'pending':
column	announcements	body:text:NO:NULL:
column	announcements	created_at:timestamp:NO:current_timestamp():
column	announcements	created_by:varchar(100):NO:NULL:
column	announcements	id:int(11):NO:NULL:auto_increment
column	announcement_attachments	announcement_id:int(11):NO:NULL:
column	announcement_attachments	bytes:int(10) unsigned:NO:NULL:
column	announcement_attachments	filename:varchar(255):NO:NULL:
column	announcement_attachments	id:int(11):NO:NULL:auto_increment
column	announcement_attachments	storage_key:char(32):NO:NULL:
column	announcement_reads	account_id:int(11):NO:NULL:
column	announcement_reads	last_seen_at:timestamp:NO:current_timestamp():
column	attendance_sessions	account_id:bigint(20) unsigned:NO:NULL:
column	attendance_sessions	id:bigint(20) unsigned:NO:NULL:auto_increment
column	attendance_sessions	last_seen:datetime:NO:NULL:
column	attendance_sessions	punched_in:datetime:NO:NULL:
column	attendance_sessions	punched_out:datetime:YES:NULL:
column	attendance_sessions	session_key:char(32):NO:NULL:
column	calendar_holidays	color:varchar(7):YES:NULL:
column	calendar_holidays	created_at:timestamp:NO:current_timestamp():
column	calendar_holidays	created_by:varchar(100):NO:NULL:
column	calendar_holidays	holiday_date:date:NO:NULL:
column	calendar_holidays	holiday_type:enum('festival','leave','other'):NO:'leave':
column	calendar_holidays	id:int(11):NO:NULL:auto_increment
column	calendar_holidays	title:varchar(150):NO:NULL:
column	calendar_holidays	updated_at:timestamp:YES:NULL:on update current_timestamp()
column	call_notes	account_id:int(11):NO:NULL:
column	call_notes	body:text:NO:NULL:
column	call_notes	created_at:timestamp:NO:current_timestamp():
column	call_notes	id:int(11):NO:NULL:auto_increment
column	call_notes	title:varchar(200):NO:NULL:
column	call_notes	updated_at:timestamp:YES:NULL:on update current_timestamp()
column	chat_groups	created_at:timestamp:NO:current_timestamp():
column	chat_groups	created_by:int(11):NO:NULL:
column	chat_groups	id:int(11):NO:NULL:auto_increment
column	chat_groups	name:varchar(120):NO:NULL:
column	chat_group_members	account_id:int(11):NO:NULL:
column	chat_group_members	group_id:int(11):NO:NULL:
column	chat_group_members	joined_at:timestamp:NO:current_timestamp():
column	chat_group_members	last_read_message_id:int(11):NO:0:
column	companies	also_vendor:tinyint(1):NO:0:
column	companies	company_name:varchar(150):NO:NULL:
column	companies	contact_person:varchar(150):YES:NULL:
column	companies	contact_role:varchar(40):NO:'Client':
column	companies	country:varchar(100):NO:'India':
column	companies	created_at:timestamp:NO:current_timestamp():
column	companies	created_by_account_id:int(11):NO:NULL:
column	companies	handled_by_account_id:int(11):YES:NULL:
column	companies	id:int(10) unsigned:NO:NULL:auto_increment
column	companies	industry:varchar(120):YES:NULL:
column	companies	notes:text:YES:NULL:
column	companies	outreach_result:varchar(80):NO:'Not contacted':
column	companies	phone:varchar(40):YES:NULL:
column	companies	updated_at:timestamp:NO:current_timestamp():on update current_timestamp()
column	companies	website:varchar(255):YES:NULL:
column	company_emails	company_id:int(10) unsigned:NO:NULL:
column	company_emails	created_at:timestamp:NO:current_timestamp():
column	company_emails	email:varchar(150):NO:NULL:
column	company_emails	id:int(10) unsigned:NO:NULL:auto_increment
column	company_emails	sort_order:tinyint(3) unsigned:NO:0:
column	company_services	company_id:int(10) unsigned:NO:NULL:
column	company_services	created_at:timestamp:NO:current_timestamp():
column	company_services	id:int(10) unsigned:NO:NULL:auto_increment
column	company_services	service_name:varchar(120):NO:NULL:
column	deadline_repair_log	entity:varchar(12):NO:NULL:
column	deadline_repair_log	original_value:varchar(255):YES:NULL:
column	deadline_repair_log	reason:varchar(64):NO:NULL:
column	deadline_repair_log	record_id:varchar(64):NO:NULL:
column	deadline_repair_log	repaired_at:timestamp:NO:current_timestamp():
column	deadline_repair_log	replacement:varchar(255):NO:NULL:
column	drive_items	bytes:bigint(20) unsigned:NO:0:
column	drive_items	created_at:timestamp:NO:current_timestamp():
column	drive_items	id:bigint(20) unsigned:NO:NULL:auto_increment
column	drive_items	kind:enum('folder','file'):NO:NULL:
column	drive_items	name:varchar(255):NO:NULL:
column	drive_items	owner_id:bigint(20) unsigned:NO:NULL:
column	drive_items	parent_id:bigint(20) unsigned:NO:0:
column	drive_items	storage_key:char(64):YES:NULL:
column	drive_shares	item_id:bigint(20) unsigned:NO:NULL:
column	drive_shares	recipient_id:bigint(20) unsigned:NO:NULL:
column	follow_ups	assigned_to:varchar(100):NO:NULL:
column	follow_ups	completed:tinyint(1):YES:0:
column	follow_ups	completed_at:datetime:YES:NULL:
column	follow_ups	completed_by:varchar(100):YES:NULL:
column	follow_ups	created_at:datetime:YES:current_timestamp():
column	follow_ups	created_by:varchar(100):NO:NULL:
column	follow_ups	follow_up_date:date:NO:NULL:
column	follow_ups	follow_up_time:time:YES:NULL:
column	follow_ups	id:int(11):NO:NULL:auto_increment
column	follow_ups	inquiry_id:varchar(20):NO:NULL:
column	follow_ups	note:text:NO:NULL:
column	group_messages	attachment:text:YES:NULL:
column	group_messages	body:text:NO:NULL:
column	group_messages	created_at:timestamp:NO:current_timestamp():
column	group_messages	deleted_at:timestamp:YES:NULL:
column	group_messages	edited_at:timestamp:YES:NULL:
column	group_messages	group_id:int(11):NO:NULL:
column	group_messages	id:int(11):NO:NULL:auto_increment
column	group_messages	reply_to_id:int(11):YES:NULL:
column	group_messages	sender_id:int(11):NO:NULL:
column	inquiries	admin_remark:text:YES:NULL:
column	inquiries	client:varchar(150):NO:NULL:
column	inquiries	client_type:varchar(50):NO:'New':
column	inquiries	closed_at:timestamp:YES:NULL:
column	inquiries	company:varchar(150):NO:NULL:
column	inquiries	country:varchar(100):NO:'India':
column	inquiries	created_at:timestamp:NO:current_timestamp():
column	inquiries	created_by:varchar(100):NO:NULL:
column	inquiries	current_owner:varchar(100):NO:NULL:
column	inquiries	date:varchar(20):NO:NULL:
column	inquiries	delivery_date:varchar(20):YES:NULL:
column	inquiries	designation:varchar(150):YES:NULL:
column	inquiries	due_date:varchar(20):NO:'TBD':
column	inquiries	due_time:varchar(5):YES:NULL:
column	inquiries	email:varchar(150):YES:NULL:
column	inquiries	email_subject:varchar(255):YES:NULL:
column	inquiries	final_value:varchar(30):YES:NULL:
column	inquiries	follow_up_date:varchar(20):YES:NULL:
column	inquiries	id:varchar(20):NO:NULL:
column	inquiries	inquiry_type:varchar(20):NO:'Client Project':
column	inquiries	is_new:tinyint(1):NO:0:
column	inquiries	outcome:varchar(100):NO:'In Progress':
column	inquiries	outcome_reason:text:YES:NULL:
column	inquiries	phone:varchar(30):YES:NULL:
column	inquiries	project_category:varchar(100):YES:NULL:
column	inquiries	project_end_date:date:YES:NULL:
column	inquiries	project_launch_date:date:YES:NULL:
column	inquiries	project_status:varchar(20):NO:'Active':
column	inquiries	project_subcategory:varchar(100):YES:NULL:
column	inquiries	proposal_value:varchar(30):YES:NULL:
column	inquiries	requirement:text:NO:NULL:
column	inquiries	research_method:varchar(50):YES:NULL:
column	inquiries	secondary_email:varchar(150):YES:NULL:
column	inquiries	sector:varchar(50):YES:NULL:
column	inquiries	slot_date:date:YES:NULL:
column	inquiries	slot_start:varchar(5):YES:NULL:
column	inquiries	source_sales_inquiry_id:int(10) unsigned:YES:NULL:
column	inquiries	stage:varchar(100):NO:'Inquiry Received':
column	inquiries	team_remark:text:YES:NULL:
column	inquiries	team_remark_by:varchar(100):YES:NULL:
column	inquiries	website:varchar(255):YES:NULL:
column	inquiry_attachments	filename:varchar(255):NO:NULL:
column	inquiry_attachments	id:int(11):NO:NULL:auto_increment
column	inquiry_attachments	inquiry_id:varchar(20):NO:NULL:
column	inquiry_attachments	uploaded_at:timestamp:NO:current_timestamp():
column	inquiry_attachments	uploaded_by:varchar(100):NO:NULL:
column	inquiry_steps	assigned_by:varchar(100):NO:NULL:
column	inquiry_steps	assigned_to:varchar(100):NO:NULL:
column	inquiry_steps	completed_at:timestamp:YES:NULL:
column	inquiry_steps	created_at:timestamp:NO:current_timestamp():
column	inquiry_steps	due:varchar(32):NO:'TBD':
column	inquiry_steps	id:int(11):NO:NULL:auto_increment
column	inquiry_steps	inquiry_id:varchar(20):NO:NULL:
column	inquiry_steps	instruction:text:NO:NULL:
column	inquiry_steps	remark:text:YES:NULL:
column	inquiry_steps	slot_date:date:YES:NULL:
column	inquiry_steps	slot_start:varchar(5):YES:NULL:
column	inquiry_steps	status:varchar(50):NO:'New':
column	inquiry_steps	updated_at:timestamp:NO:current_timestamp():on update current_timestamp()
column	internal_tasks	created_by:varchar(100):NO:NULL:
column	internal_tasks	current_owner:varchar(100):NO:NULL:
column	internal_tasks	due_date:varchar(20):NO:NULL:
column	internal_tasks	due_time:varchar(5):YES:NULL:
column	internal_tasks	id:bigint(20) unsigned:NO:NULL:auto_increment
column	internal_tasks	legacy_inquiry_id:varchar(20):NO:NULL:
column	internal_tasks	project_status:varchar(20):YES:NULL:
column	internal_tasks	requirement:text:NO:NULL:
column	internal_tasks	source_type:varchar(20):NO:NULL:
column	internal_tasks	subject:varchar(255):YES:NULL:
column	lead_email_archive	company_id:int(10) unsigned:NO:NULL:
column	lead_email_archive	created_at:timestamp:NO:current_timestamp():
column	lead_email_archive	email:varchar(150):NO:NULL:
column	lead_email_archive	id:int(10) unsigned:NO:NULL:auto_increment
column	lead_email_archive	sort_order:tinyint(3) unsigned:NO:0:
column	leave_requests	account_id:int(11):NO:NULL:
column	leave_requests	created_at:timestamp:NO:current_timestamp():
column	leave_requests	days:decimal(4,1):NO:NULL:
column	leave_requests	end_date:date:NO:NULL:
column	leave_requests	id:int(11):NO:NULL:auto_increment
column	leave_requests	leave_type:varchar(40):NO:'Casual Leave':
column	leave_requests	reason:text:NO:NULL:
column	leave_requests	reviewed_at:timestamp:YES:NULL:
column	leave_requests	reviewed_by:varchar(100):YES:NULL:
column	leave_requests	review_note:varchar(255):YES:NULL:
column	leave_requests	start_date:date:NO:NULL:
column	leave_requests	status:enum('pending','approved','rejected','cancelled'):NO:'pending':
column	messages	attachment:text:YES:NULL:
column	messages	body:text:NO:NULL:
column	messages	created_at:timestamp:NO:current_timestamp():
column	messages	deleted_at:timestamp:YES:NULL:
column	messages	edited_at:timestamp:YES:NULL:
column	messages	id:int(11):NO:NULL:auto_increment
column	messages	is_read:tinyint(1):NO:0:
column	messages	receiver_id:int(11):NO:NULL:
column	messages	reply_to_id:int(11):YES:NULL:
column	messages	sender_id:int(11):NO:NULL:
column	notifications	account_id:int(11):NO:NULL:
column	notifications	body:text:NO:NULL:
column	notifications	created_at:timestamp:NO:current_timestamp():
column	notifications	id:int(11):NO:NULL:auto_increment
column	notifications	inquiry_id:varchar(20):YES:NULL:
column	notifications	is_read:tinyint(1):NO:0:
column	notifications	title:varchar(255):NO:NULL:
column	project_categories	created_at:timestamp:NO:current_timestamp():
column	project_categories	created_by:varchar(100):YES:NULL:
column	project_categories	id:int(11):NO:NULL:auto_increment
column	project_categories	is_default:tinyint(1):NO:0:
column	project_categories	name:varchar(100):NO:NULL:
column	project_categories	parent_id:int(11):YES:NULL:
column	resources	created_at:timestamp:NO:current_timestamp():
column	resources	filename:varchar(255):NO:NULL:
column	resources	id:int(11):NO:NULL:auto_increment
column	resources	title:varchar(200):NO:NULL:
column	resources	uploaded_by:varchar(100):NO:NULL:
column	sales_activities	activity_type:varchar(40):NO:NULL:
column	sales_activities	author_account_id:int(11):NO:NULL:
column	sales_activities	body:text:NO:NULL:
column	sales_activities	company_id:int(10) unsigned:YES:NULL:
column	sales_activities	created_at:timestamp:NO:current_timestamp():
column	sales_activities	id:int(10) unsigned:NO:NULL:auto_increment
column	sales_activities	sales_inquiry_id:int(10) unsigned:YES:NULL:
column	sales_activities	workflow_label:varchar(120):YES:NULL:
column	sales_attachments	company_id:int(10) unsigned:YES:NULL:
column	sales_attachments	created_at:timestamp:NO:current_timestamp():
column	sales_attachments	id:int(10) unsigned:NO:NULL:auto_increment
column	sales_attachments	mime_type:varchar(120):YES:NULL:
column	sales_attachments	original_name:varchar(255):NO:NULL:
column	sales_attachments	sales_activity_id:int(10) unsigned:YES:NULL:
column	sales_attachments	sales_inquiry_id:int(10) unsigned:YES:NULL:
column	sales_attachments	size_bytes:int(10) unsigned:NO:0:
column	sales_attachments	storage_path:varchar(500):NO:NULL:
column	sales_attachments	stored_name:varchar(255):NO:NULL:
column	sales_attachments	uploaded_by_account_id:int(11):NO:NULL:
column	sales_inquiries	client_request_id:varchar(64):YES:NULL:
column	sales_inquiries	company_id:int(10) unsigned:NO:NULL:
column	sales_inquiries	created_at:timestamp:NO:current_timestamp():
column	sales_inquiries	created_by_account_id:int(11):NO:NULL:
column	sales_inquiries	due_date:date:YES:NULL:
column	sales_inquiries	handled_by_account_id:int(11):YES:NULL:
column	sales_inquiries	id:int(10) unsigned:NO:NULL:auto_increment
column	sales_inquiries	received_on:date:NO:NULL:
column	sales_inquiries	requirement:mediumtext:NO:NULL:
column	sales_inquiries	result:varchar(80):NO:'Open':
column	sales_inquiries	subject:varchar(255):NO:NULL:
column	sales_inquiries	updated_at:timestamp:NO:current_timestamp():on update current_timestamp()
column	sales_inquiry_assignees	account_id:int(11):NO:NULL:
column	sales_inquiry_assignees	active_key:varchar(64):YES:NULL:STORED GENERATED
column	sales_inquiry_assignees	assigned_at:datetime:NO:current_timestamp():
column	sales_inquiry_assignees	ended_at:datetime:YES:NULL:
column	sales_inquiry_assignees	id:int(10) unsigned:NO:NULL:auto_increment
column	sales_inquiry_assignees	is_original:tinyint(1):NO:0:
column	sales_inquiry_assignees	sales_inquiry_id:int(10) unsigned:NO:NULL:
column	schema_migrations	applied_at:timestamp:NO:current_timestamp():
column	schema_migrations	version:varchar(120):NO:NULL:
column	stage_history	by_user:varchar(100):NO:NULL:
column	stage_history	date:varchar(50):NO:NULL:
column	stage_history	final_remark:text:YES:NULL:
column	stage_history	id:int(11):NO:NULL:auto_increment
column	stage_history	inquiry_id:varchar(20):NO:NULL:
column	stage_history	outcome:varchar(100):NO:NULL:
column	stage_history	outcome_reason:varchar(255):YES:NULL:
column	stage_history	remark:text:YES:NULL:
column	stage_history	stage:varchar(100):NO:NULL:
column	step_attachments	filename:varchar(255):NO:NULL:
column	step_attachments	id:int(11):NO:NULL:auto_increment
column	step_attachments	step_id:int(11):NO:NULL:
column	teams	created_at:timestamp:NO:current_timestamp():
column	teams	description:text:YES:NULL:
column	teams	id:int(11):NO:NULL:auto_increment
column	teams	lead_id:int(11):NO:NULL:
column	teams	name:varchar(100):NO:NULL:
column	team_members	account_id:int(11):NO:NULL:
column	team_members	team_id:int(11):NO:NULL:
column	team_tasks	assigned_by:varchar(100):NO:NULL:
column	team_tasks	assigned_to:int(11):NO:NULL:
column	team_tasks	completed_at:timestamp:YES:NULL:
column	team_tasks	created_at:timestamp:NO:current_timestamp():
column	team_tasks	due:varchar(32):NO:'TBD':
column	team_tasks	id:int(11):NO:NULL:auto_increment
column	team_tasks	remark:text:YES:NULL:
column	team_tasks	requirement:text:YES:NULL:
column	team_tasks	status:varchar(30):NO:'Pending':
column	team_tasks	team_id:int(11):NO:NULL:
column	team_tasks	title:varchar(200):NO:NULL:
column	user_view_grants	created_at:timestamp:NO:current_timestamp():
column	user_view_grants	granted_by:varchar(100):YES:NULL:
column	user_view_grants	id:int(11):NO:NULL:auto_increment
column	user_view_grants	subject_name:varchar(100):NO:NULL:
column	user_view_grants	viewer_name:varchar(100):NO:NULL:
column	warnings	account_id:int(11):NO:NULL:
column	warnings	created_at:timestamp:NO:current_timestamp():
column	warnings	id:int(11):NO:NULL:auto_increment
column	warnings	inquiry_id:varchar(32):YES:NULL:
column	warnings	issued_by:varchar(100):NO:NULL:
column	warnings	reason:text:NO:NULL:
foreign key	announcement_attachments	announcement_id:announcements.id:CASCADE:RESTRICT
foreign key	announcement_reads	account_id:accounts.id:CASCADE:RESTRICT
foreign key	companies	created_by_account_id:accounts.id:RESTRICT:RESTRICT
foreign key	companies	handled_by_account_id:accounts.id:RESTRICT:RESTRICT
foreign key	company_emails	company_id:companies.id:CASCADE:RESTRICT
foreign key	company_services	company_id:companies.id:CASCADE:RESTRICT
foreign key	drive_shares	item_id:drive_items.id:CASCADE:RESTRICT
foreign key	inquiries	source_sales_inquiry_id:sales_inquiries.id:SET NULL:RESTRICT
foreign key	inquiry_attachments	inquiry_id:inquiries.id:CASCADE:RESTRICT
foreign key	inquiry_steps	inquiry_id:inquiries.id:CASCADE:RESTRICT
foreign key	internal_tasks	legacy_inquiry_id:inquiries.id:CASCADE:CASCADE
foreign key	messages	receiver_id:accounts.id:CASCADE:RESTRICT
foreign key	messages	sender_id:accounts.id:CASCADE:RESTRICT
foreign key	notifications	account_id:accounts.id:CASCADE:RESTRICT
foreign key	sales_activities	author_account_id:accounts.id:RESTRICT:RESTRICT
foreign key	sales_activities	company_id:companies.id:CASCADE:RESTRICT
foreign key	sales_activities	sales_inquiry_id:sales_inquiries.id:CASCADE:RESTRICT
foreign key	sales_attachments	company_id:companies.id:CASCADE:RESTRICT
foreign key	sales_attachments	sales_activity_id:sales_activities.id:SET NULL:RESTRICT
foreign key	sales_attachments	sales_inquiry_id:sales_inquiries.id:CASCADE:RESTRICT
foreign key	sales_attachments	uploaded_by_account_id:accounts.id:RESTRICT:RESTRICT
foreign key	sales_inquiries	company_id:companies.id:RESTRICT:RESTRICT
foreign key	sales_inquiries	created_by_account_id:accounts.id:RESTRICT:RESTRICT
foreign key	sales_inquiries	handled_by_account_id:accounts.id:RESTRICT:RESTRICT
foreign key	sales_inquiry_assignees	account_id:accounts.id:RESTRICT:RESTRICT
foreign key	sales_inquiry_assignees	sales_inquiry_id:sales_inquiries.id:CASCADE:RESTRICT
foreign key	stage_history	inquiry_id:inquiries.id:CASCADE:RESTRICT
foreign key	step_attachments	step_id:inquiry_steps.id:CASCADE:RESTRICT
foreign key	teams	lead_id:accounts.id:CASCADE:RESTRICT
foreign key	team_members	account_id:accounts.id:CASCADE:RESTRICT
foreign key	team_members	team_id:teams.id:CASCADE:RESTRICT
foreign key	team_tasks	assigned_to:accounts.id:CASCADE:RESTRICT
foreign key	team_tasks	team_id:teams.id:CASCADE:RESTRICT
foreign key	warnings	account_id:accounts.id:CASCADE:RESTRICT
index	accounts	0:email
index	accounts	0:id
index	accounts	1:name
index	announcements	0:id
index	announcement_attachments	0:id
index	announcement_attachments	0:storage_key
index	announcement_attachments	1:announcement_id
index	announcement_reads	0:account_id
index	attendance_sessions	0:id
index	attendance_sessions	0:session_key
index	attendance_sessions	1:account_id,punched_in
index	calendar_holidays	0:holiday_date,title
index	calendar_holidays	0:id
index	calendar_holidays	1:holiday_date
index	call_notes	0:id
index	call_notes	1:account_id,updated_at
index	chat_groups	0:id
index	chat_group_members	0:group_id,account_id
index	chat_group_members	1:account_id
index	companies	0:id
index	companies	1:contact_role
index	companies	1:country
index	companies	1:created_by_account_id
index	companies	1:handled_by_account_id
index	companies	1:outreach_result
index	companies	1:updated_at
index	company_emails	0:company_id,email
index	company_emails	0:company_id,sort_order
index	company_emails	0:email
index	company_emails	0:id
index	company_emails	1:company_id
index	company_services	0:company_id,service_name
index	company_services	0:id
index	company_services	1:company_id
index	deadline_repair_log	0:entity,record_id
index	drive_items	0:id
index	drive_items	0:owner_id,parent_id,name
index	drive_items	0:storage_key
index	drive_items	1:parent_id,kind
index	drive_shares	0:item_id,recipient_id
index	drive_shares	1:recipient_id
index	follow_ups	0:id
index	follow_ups	1:assigned_to
index	follow_ups	1:follow_up_date
index	follow_ups	1:inquiry_id
index	group_messages	0:id
index	group_messages	1:group_id,id
index	inquiries	0:id
index	inquiries	0:slot_date,slot_start
index	inquiries	0:source_sales_inquiry_id
index	inquiries	1:created_at
index	inquiries	1:created_by
index	inquiries	1:current_owner
index	inquiry_attachments	0:id
index	inquiry_attachments	1:inquiry_id
index	inquiry_steps	0:id
index	inquiry_steps	0:slot_date,slot_start
index	inquiry_steps	1:assigned_by
index	inquiry_steps	1:assigned_to
index	inquiry_steps	1:inquiry_id
index	internal_tasks	0:id
index	internal_tasks	0:legacy_inquiry_id
index	lead_email_archive	0:company_id,email
index	lead_email_archive	0:company_id,sort_order
index	lead_email_archive	0:id
index	lead_email_archive	1:company_id
index	leave_requests	0:id
index	leave_requests	1:account_id,status
index	leave_requests	1:status
index	messages	0:id
index	messages	1:receiver_id
index	messages	1:sender_id,receiver_id,created_at
index	notifications	0:id
index	notifications	1:account_id
index	project_categories	0:id
index	project_categories	1:parent_id
index	resources	0:id
index	sales_activities	0:id
index	sales_activities	1:activity_type
index	sales_activities	1:author_account_id
index	sales_activities	1:company_id
index	sales_activities	1:created_at
index	sales_activities	1:sales_inquiry_id
index	sales_attachments	0:id
index	sales_attachments	1:company_id
index	sales_attachments	1:sales_activity_id
index	sales_attachments	1:sales_inquiry_id
index	sales_attachments	1:uploaded_by_account_id
index	sales_inquiries	0:client_request_id
index	sales_inquiries	0:id
index	sales_inquiries	1:company_id
index	sales_inquiries	1:created_by_account_id
index	sales_inquiries	1:handled_by_account_id
index	sales_inquiries	1:received_on
index	sales_inquiries	1:result
index	sales_inquiry_assignees	0:active_key
index	sales_inquiry_assignees	0:id
index	sales_inquiry_assignees	1:account_id
index	sales_inquiry_assignees	1:sales_inquiry_id
index	sales_inquiry_assignees	1:sales_inquiry_id,is_original
index	schema_migrations	0:version
index	stage_history	0:id
index	stage_history	1:inquiry_id
index	step_attachments	0:id
index	step_attachments	1:step_id
index	teams	0:id
index	teams	1:lead_id
index	team_members	0:team_id,account_id
index	team_members	1:account_id
index	team_tasks	0:id
index	team_tasks	1:assigned_to,status
index	team_tasks	1:team_id
index	user_view_grants	0:id
index	user_view_grants	0:viewer_name,subject_name
index	user_view_grants	1:subject_name
index	user_view_grants	1:viewer_name
index	warnings	0:account_id,inquiry_id
index	warnings	0:id
index	warnings	1:account_id
trigger	inquiries	sp_task_after_insert:AFTER:INSERT
trigger	inquiries	sp_task_after_update:AFTER:UPDATE
SCHEMA;
    if ($vendorsOnly) {
        // The register shares the sales schema. Keep its checks identical to the full audit.
        $vendorTables = ['companies', 'company_emails', 'company_services', 'sales_activities', 'sales_attachments'];
        $expected = implode("\n", array_filter(explode("\n", $expected), static function ($line) use ($vendorTables) {
            return in_array(explode("\t", $line)[1] ?? '', $vendorTables, true);
        }));
    }
    $sql = <<<'SQL'
SELECT 'column' AS kind,TABLE_NAME,concat(COLUMN_NAME,':',COLUMN_TYPE,':',IS_NULLABLE,':',coalesce(COLUMN_DEFAULT,'NULL'),':',EXTRA) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME!='workflow_inquiries'
UNION ALL SELECT 'index',TABLE_NAME,concat(NON_UNIQUE,':',GROUP_CONCAT(concat(COLUMN_NAME,ifnull(concat('/',SUB_PART),'')) ORDER BY SEQ_IN_INDEX)) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA=DATABASE() GROUP BY TABLE_NAME,INDEX_NAME,NON_UNIQUE
UNION ALL SELECT 'foreign key',k.TABLE_NAME,concat(k.COLUMN_NAME,':',k.REFERENCED_TABLE_NAME,'.',k.REFERENCED_COLUMN_NAME,':',r.DELETE_RULE,':',r.UPDATE_RULE) FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r USING(CONSTRAINT_SCHEMA,TABLE_NAME,CONSTRAINT_NAME) WHERE k.TABLE_SCHEMA=DATABASE()
UNION ALL SELECT 'trigger',EVENT_OBJECT_TABLE,concat(TRIGGER_NAME,':',ACTION_TIMING,':',EVENT_MANIPULATION) FROM information_schema.TRIGGERS WHERE TRIGGER_SCHEMA=DATABASE()
SQL;
    $actual = [];
    foreach ($pdo->query($sql)->fetchAll(PDO::FETCH_NUM) as $row) {
        $actual[implode("\t", $row)] = true;
    }
    $missing = [];
    foreach (explode("\n", str_replace("\r", "", $expected)) as $line) {
        if (!isset($actual[$line])) $missing[] = str_replace("\t", " ", $line);
    }
    $tables = $pdo->query("SELECT TABLE_NAME FROM information_schema.TABLES
        WHERE TABLE_SCHEMA=DATABASE() AND ENGINE='InnoDB'")->fetchAll(PDO::FETCH_COLUMN);
    preg_match_all('/^column\t([^\t]+)\t/m', $expected, $matches);
    $required = array_unique($matches[1]);
    foreach (array_diff($required, $tables) as $table) $missing[] = "InnoDB table $table";
    if ($missing) {
        throw new RuntimeException("Schema mismatch (" . count($missing) . "): " . implode("; ", array_slice($missing, 0, 15)));
    }
    if ($vendorsOnly) {
        return 'Add Vendor ready. Contact types, unique emails, services, activity and attachment tables verified.';
    }
    if (!$pdo->query("SELECT COUNT(*) FROM information_schema.VIEWS WHERE TABLE_SCHEMA=DATABASE()
        AND TABLE_NAME='workflow_inquiries' AND SECURITY_TYPE='INVOKER'")->fetchColumn()) {
        throw new RuntimeException('Missing workflow view or unexpected view privileges.');
    }
    $fields = $pdo->query('SHOW COLUMNS FROM inquiries')->fetchAll(PDO::FETCH_COLUMN);
    $view = $pdo->query('SHOW COLUMNS FROM workflow_inquiries')->fetchAll(PDO::FETCH_COLUMN);
    $absent = array_diff([...$fields, 'internal_task_code'], $view);
    if ($absent) throw new RuntimeException('Missing workflow fields: '.implode(', ', $absent));
    if ($pdo->query("SELECT 1 FROM inquiries i LEFT JOIN internal_tasks t ON t.legacy_inquiry_id=i.id
        WHERE i.inquiry_type='Internal Usage' AND t.id IS NULL LIMIT 1")->fetchColumn()) {
        throw new RuntimeException('Internal task link missing.');
    }
    return count($required).' tables, required columns, indexes, foreign keys, triggers and workflow view checked.';
}
