<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const OPTIONS = 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci';

    public function up(): void
    {
        // Parents first, children after. `users` is created in the users migration.
        $this->createIfMissing('department', <<<'SQL'
            CREATE TABLE `department` (
              `department_Code` char(4) NOT NULL,
              `department_Name` varchar(64) NOT NULL,
              PRIMARY KEY (`department_Code`),
              UNIQUE KEY `uq_department_name` (`department_Name`),
              CONSTRAINT `chk_department_code` CHECK ((`department_Code` like 'D%'))
            )
        SQL);

        $this->createIfMissing('category', <<<'SQL'
            CREATE TABLE `category` (
              `category_Code` char(4) NOT NULL,
              `category_Name` varchar(32) NOT NULL,
              PRIMARY KEY (`category_Code`),
              UNIQUE KEY `uq_category_name` (`category_Name`),
              CONSTRAINT `chk_category_code` CHECK ((`category_Code` like 'C%'))
            )
        SQL);

        $this->createIfMissing('responders', <<<'SQL'
            CREATE TABLE `responders` (
              `responderID` char(4) NOT NULL,
              `department_Code` char(4) DEFAULT 'D001',
              `responder_Name` varchar(64) NOT NULL,
              `position` varchar(32) NOT NULL,
              `contactNo` varchar(13) DEFAULT NULL,
              PRIMARY KEY (`responderID`),
              KEY `responders_department_fk` (`department_Code`),
              CONSTRAINT `responders_department_fk` FOREIGN KEY (`department_Code`) REFERENCES `department` (`department_Code`) ON DELETE SET NULL ON UPDATE CASCADE,
              CONSTRAINT `chk_responderID` CHECK ((`responderID` like 'R%'))
            )
        SQL);

        $this->createIfMissing('complaint', <<<'SQL'
            CREATE TABLE `complaint` (
              `complaintID` varchar(7) NOT NULL,
              `userID` varchar(7) NOT NULL,
              `category_Code` char(4) NOT NULL,
              `description` text NOT NULL,
              `resolution` text,
              `date_submit` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `date_resolved` datetime DEFAULT NULL,
              `status` enum('Submitted','Under Review','Approved','Action in Progress','Resolved') NOT NULL DEFAULT 'Submitted',
              `location` varchar(128) NOT NULL,
              `landmark` varchar(64) DEFAULT NULL,
              `rating` tinyint unsigned DEFAULT NULL,
              PRIMARY KEY (`complaintID`),
              KEY `complaint_user_fk` (`userID`),
              KEY `complaint_category_fk` (`category_Code`),
              KEY `idx_complaint_status_date` (`status`,`date_submit`),
              CONSTRAINT `complaint_category_fk` FOREIGN KEY (`category_Code`) REFERENCES `category` (`category_Code`) ON DELETE RESTRICT ON UPDATE CASCADE,
              CONSTRAINT `complaint_user_fk` FOREIGN KEY (`userID`) REFERENCES `users` (`userID`) ON DELETE RESTRICT ON UPDATE CASCADE,
              CONSTRAINT `chk_complaint_dates` CHECK (((`date_resolved` is null) or (`date_resolved` >= `date_submit`))),
              CONSTRAINT `chk_complaintid` CHECK ((`complaintID` like 'CMP%')),
              CONSTRAINT `chk_rating` CHECK (((`rating` is null) or (`rating` between 1 and 10)))
            )
        SQL);

        $this->createIfMissing('attachment', <<<'SQL'
            CREATE TABLE `attachment` (
              `attachment_Code` varchar(7) NOT NULL,
              `complaintID` varchar(7) NOT NULL,
              `attachment_Name` varchar(64) NOT NULL,
              `attachment_Path` varchar(255) NOT NULL,
              `uploaded_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              PRIMARY KEY (`attachment_Code`),
              KEY `attachment_complaint_fk` (`complaintID`),
              CONSTRAINT `attachment_complaint_fk` FOREIGN KEY (`complaintID`) REFERENCES `complaint` (`complaintID`) ON DELETE CASCADE ON UPDATE CASCADE,
              CONSTRAINT `chk_attachment_code` CHECK ((`attachment_Code` like 'ATT%'))
            )
        SQL);

        $this->createIfMissing('complaint_responder', <<<'SQL'
            CREATE TABLE `complaint_responder` (
              `complaintID` varchar(7) NOT NULL,
              `responderID` varchar(7) NOT NULL,
              `role` varchar(32) NOT NULL DEFAULT 'Member',
              `assigned_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
              `assignment_status` enum('Assigned','Accepted','Active','Completed','Cancelled') NOT NULL DEFAULT 'Active',
              `active_lock` tinyint GENERATED ALWAYS AS (if((`assignment_status` in ('Assigned','Accepted','Active')),1,0)) VIRTUAL,
              PRIMARY KEY (`complaintID`,`responderID`),
              UNIQUE KEY `uq_one_active_complaint_per_responder` (`responderID`,(if((`active_lock` = 1),1,NULL))),
              CONSTRAINT `cr_complaint_fk` FOREIGN KEY (`complaintID`) REFERENCES `complaint` (`complaintID`) ON DELETE CASCADE ON UPDATE CASCADE,
              CONSTRAINT `cr_responder_fk` FOREIGN KEY (`responderID`) REFERENCES `responders` (`responderID`) ON DELETE RESTRICT ON UPDATE CASCADE
            )
        SQL);
    }

    public function down(): void
    {
        // Intentionally empty: these tables hold real data, so a rollback must never drop them.
    }

    private function createIfMissing(string $table, string $sql): void
    {
        if (! Schema::hasTable($table)) {
            DB::unprepared($sql . ' ' . self::OPTIONS);
        }
    }
};